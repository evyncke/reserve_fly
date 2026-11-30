<?php
/*
   Copyright 2014-2024 Eric Vyncke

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

// Added to debug a few things
// Notably the INSERT IGNORE for duplicate kets
ini_set('display_errors', 1) ; // extensive error reporting for debugging

include_once 'dbi.php' ;

// TODO add some authentication...

// All values are bound with prepared statements (no string interpolation in SQL)
$numericOrNull = function($value) {
	$value = trim((string) $value) ;
	return (is_numeric($value)) ? $value : null ; // 'None', '' or garbage => NULL
} ;

$icao24 = trim($_REQUEST['icao24'] ?? '') ;
if ($icao24 == 'None') $icao24 = "" ;
if (isset($_REQUEST['tail_number']))
	$tail_number = str_replace('-', '', trim($_REQUEST['tail_number'])) ;
else
	$tail_number = $icao24 ;
$daytime = trim($_REQUEST['daytime'] ?? '') ;
$longitude = floatval(trim($_REQUEST['longitude'] ?? '')) ;
$latitude = floatval(trim($_REQUEST['latitude'] ?? '')) ;
$altitude = $numericOrNull($_REQUEST['altitude'] ?? '') ;
$velocity = $numericOrNull($_REQUEST['velocity'] ?? '') ;
$track = $numericOrNull($_REQUEST['track'] ?? '') ;
$squawk = trim($_REQUEST['squawk'] ?? '') ;
$sensor = $numericOrNull($_REQUEST['sensor'] ?? '') ;
$source = trim($_REQUEST['source'] ?? '') ;

// Run a prepared statement; returns the MySQL error number (0 = success)
function executePrepared(mysqli $link, string $sql, string $types, array $params): int {
	try {
		$stmt = mysqli_prepare($link, $sql) ;
		if ($stmt === false) return mysqli_errno($link) ?: -1 ;
		mysqli_stmt_bind_param($stmt, $types, ...$params) ;
		$ok = mysqli_stmt_execute($stmt) ;
		$errno = $ok ? 0 : mysqli_stmt_errno($stmt) ;
		mysqli_stmt_close($stmt) ;
		return $errno ;
	} catch (mysqli_sql_exception $e) {
		return $e->getCode() ?: -1 ;
	}
}

if (isset($_REQUEST['latest']) and $_REQUEST['latest'] == 'yes') {
	$errno = executePrepared($mysqli_link, "UPDATE $table_planes SET last_seen = ?, last_longitude = ?, last_latitude = ? WHERE icao24 = ?",
		'sdds', [$daytime, $longitude, $latitude, $icao24]) ;
	if ($errno != 0)
		journalise(0, 'E', "Cannot update latest position for $icao24 (RC=$errno): " . mysqli_error($mysqli_link)) ; 
	exit(0) ;
}

if (! isset($_REQUEST['local']) or $_REQUEST['local'] != 'yes') {
	$errno = executePrepared($mysqli_link, "INSERT IGNORE INTO $table_tracks (t_icao24, t_time, t_longitude, t_latitude, t_altitude, t_velocity, t_squawk, t_sensor, t_source)
			VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?)",
		'ssddsssss', [$icao24, $daytime, $longitude, $latitude, $altitude, $velocity, $squawk, $sensor, $source]) ;
	if ($errno != 0 and $errno != 1062) # Ignore duplicate entries
		journalise(0, 'E', "Cannot insert track for $icao24 (RC=$errno): " . mysqli_error($mysqli_link)) ; 
}

// If flight is near the default airport, then add the track to $table_local_tracks

$local_sql = "INSERT IGNORE INTO $table_local_tracks (lt_timestamp, lt_longitude, lt_latitude, lt_altitude, lt_velocity, lt_track, lt_icao24, lt_tail_number, lt_source)
		VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?)" ;
$local_params = [$daytime, $longitude, $latitude, $altitude, $velocity, $track, $icao24, $tail_number, $source] ;

if (abs($longitude - $apt_longitude) <= $local_longitude_bound*2.0 and abs($latitude - $apt_latitude) <= $local_latitude_bound*2.0 and $altitude !== null and $altitude <= $local_altimeter_bound) {
	$errno = executePrepared($mysqli_link, $local_sql, 'sddssssss', $local_params) ;
	if ($errno != 0 and $errno != 1062) # Ignore duplicate entries
		journalise(0, 'E', "Cannot insert local track for $icao24/$tail_number (RC=$errno): " . mysqli_error($mysqli_link)) ; 
} else if (in_array($tail_number, $tracked_planes)) { // Mainly for rallye Air Spa
	$errno = executePrepared($mysqli_link, $local_sql, 'sddssssss', $local_params) ;
	if ($errno != 0 and $errno != 1062) # Ignore duplicate entries
		journalise(0, 'E', "Cannot insert local track for tracked $icao24/$tail_number (RC=$errno): " . mysqli_error($mysqli_link)) ; 
}
?>
