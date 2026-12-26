<?php
/*
   Copyright 2014-2026 Eric Vyncke

   Licensed under the Apache License, Version 2.0 (the "License");
   you may not use this file except in compliance with the License.
   You may obtain a copy of the License at

       http://www.apache.org/licenses/LICENSE-2.0

   Unless required by applicable law or agreed to in writing, software
   distributed under the License is distributed on an "AS IS" BASIS,
   WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
   See the License for the specific language governing permissions and
   limitations under the License.

*/
ob_start("ob_gzhandler");

require_once 'dbi.php' ;

$error_message = '' ;
$log = '' ;
$tracks = array() ;

// Parameter validation (the values are later bound with prepared statements)
const MAX_TRACK_HOURS = 24 * 7 ; // oldest data that can be requested with 'since'

function badRequest(string $field): never {
	http_response_code(400) ;
	header('Content-type: application/json') ;
	exit(json_encode(['errorMessage' => "Invalid parameter: $field"])) ;
}

// Optional request parameter as a trimmed string ('' when missing); arrays are refused
function optionalParam(string $name): string {
	$value = $_REQUEST[$name] ?? '' ;
	if (! is_string($value)) badRequest($name) ;
	return trim(urldecode($value)) ;
}

$plane = optionalParam('plane') ;
if ($plane !== '' and ! preg_match('/^[A-Za-z0-9-]{1,12}$/', $plane)) badRequest('plane') ;

$latestParam = optionalParam('latest') ;
$latest = ($latestParam !== '' and $latestParam !== '0') ;

// 'since' is a UTC date-time 'YYYY-MM-DD HH:MM:SS', never older than MAX_TRACK_HOURS
$since = optionalParam('since') ;
if ($since !== '') {
	$parsedSince = DateTime::createFromFormat('!Y-m-d H:i:s', $since) ;
	if ($parsedSince === false or $parsedSince->format('Y-m-d H:i:s') !== $since) badRequest('since') ;
	$earliest = gmdate('Y-m-d H:i:s', time() - MAX_TRACK_HOURS * 3600) ;
	if ($since < $earliest) $since = $earliest ;
}

function pilot(string $plane, string $start, string $end): string|null {
	global $mysqli_link, $table_logbook, $table_users, $userId ;

		try {
		$stmt = mysqli_prepare($mysqli_link, "SELECT p.name
				FROM $table_logbook JOIN $table_users AS p ON l_pilot = p.id
				WHERE l_plane = ? AND l_start <= ? AND l_end >= ?
				LIMIT 1") ;
		mysqli_stmt_bind_param($stmt, 'sss', $plane, $start, $end) ;
		mysqli_stmt_execute($stmt) ;
		$result_pilot = mysqli_stmt_get_result($stmt) ;
		$row_pilot = mysqli_fetch_assoc($result_pilot) ;
		mysqli_free_result($result_pilot) ;
		mysqli_stmt_close($stmt) ;
	} catch (mysqli_sql_exception $e) {
		journalise($userId, 'E', 'Cannot find the pilot for a track: ' . $e->getMessage()) ;
		return '' ;
	}
	return ($row_pilot) ? db2web($row_pilot['name']) : '' ;
}

// Handle the specific case where only the latest flight location is requested
$sql_params = array() ; // values bound to the '?' of $sql
$sql_types = '' ;
if ($latest) {
	$sql = "SELECT *, last_seen as t_time, last_seen AS ts, last_longitude as t_longitude, last_latitude as t_latitude
		FROM $table_planes
		WHERE ressource = 0 AND actif = 1 AND last_seen IS NOT NULL" ;
} else {// SQL filters
	$sql_filters = array() ;
	if ($plane !== '') {
		$sql_filters[] = "id = ?" ;
		$sql_types .= 's' ;
		$sql_params[] = $plane ;
	}
	if ($since !== '') {
		$sql_filters[] = "t_time >= ?" ;
		$sql_types .= 's' ;
		$sql_params[] = $since ;
	} else
		$sql_filters[] = "t_time >= DATE_SUB(CONVERT_TZ(SYSDATE(), 'Europe/Brussels', 'UTC'), INTERVAL 24 HOUR)" ;
	$sql_filters = "WHERE " . implode(' AND ', $sql_filters) ;

	// TODO check whether user could select the source of data ? AND t_source = 'FA-evyncke' or 'FlightAware' ?

	$sql = "SELECT *, UNIX_TIMESTAMP(t_time) AS ts
		FROM $table_planes AS p JOIN $table_tracks ON t_icao24 = p.icao24
		$sql_filters
		ORDER BY id, t_time" ;
}

$tracks['sql'] = $sql ;

if ($sql_params) {
	$stmt = mysqli_prepare($mysqli_link, $sql) ;
	mysqli_stmt_bind_param($stmt, $sql_types, ...$sql_params) ;
	mysqli_stmt_execute($stmt) ;
	$result = mysqli_stmt_get_result($stmt) ;
} else
	$result = mysqli_query($mysqli_link, $sql) ;
if (! $result) {
	journalise($userId, "E", "Erreur systeme a propos de l'access aux traces: " . mysqli_error($mysqli_link) . " $sql") ;
	$tracks['error'] = mysqli_error($mysqli_link) ;
}

$current_plane = '' ;
$current_track = array() ;
$current_ts = -1 ;
$log .= "starting, " ;
while ($row = mysqli_fetch_array($result)) {
	$plane = db2web(strtoupper($row['id'])) ;
	// Should the previous flight be emitted ?
	if ($plane != $current_plane or $row['ts'] > $current_ts + 60 * 15) {
		if ($current_plane != '') {
			$flight = array() ;
			$flight['plane'] = $current_plane ;
			$flight['track'] = $current_track ;
			$flight['first'] = $first_seen ;
			$flight['last'] = $last_seen ;
			$flight['pilot'] = pilot($current_plane, $first_seen, $last_seen) ;
			$tracks["$current_plane/$last_seen"] = $flight ;
			$log .= "$current_plane/$last_seen/$flight[pilot] " ;
		} 
		$current_plane = $plane ;
		$current_track = array() ;
		$first_seen = $row['t_time'] ;
	}
	$current_track[] = [$row['t_longitude'], $row['t_latitude']] ;
	$last_seen = $row['t_time'] ;
	$current_ts = $row['ts'] ;
}

$log .= 'end of loop, ' ;

if ($current_plane != '') {
		$flight = array() ;
		$flight['plane'] = $current_plane ;
		$flight['track'] = $current_track ;
		$flight['first'] = $first_seen ;
		$flight['last'] = $last_seen ;
		$flight['pilot'] = pilot($current_plane, $first_seen, $last_seen) ;
		$tracks["$current_plane/$last_seen"] = $flight ;
		$log .= "$current_plane/$last_seen/$flight[pilot] " ;
}

// Let's send the data back
@header('Content-type: application/json');

$tracks['log'] = $log ;

$json_encoded = json_encode($tracks) ;
if ($json_encoded === FALSE) {
	journalise($userId, 'E', "Cannot JSON_ENCODE(), error code: " . json_last_error_msg()) ;
	http_response_code(500) ;
	// Still valid JSON, and substitute invalid UTF-8 so that this answer itself cannot fail
	print(json_encode(['errorMessage' => 'cannot json_encode(): ' . json_last_error_msg(), 'log' => $log], JSON_INVALID_UTF8_SUBSTITUTE)) ;
} else
	print($json_encoded) ;
?>
