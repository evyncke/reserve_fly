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

// Added to debug a few things
// Notably the INSERT IGNORE for duplicate keys
// ini_set('display_errors', 1) ; // extensive error reporting for debugging

include_once 'dbi.php' ;

// TODO add some authentication...

// All values are bound with prepared statements (no string interpolation in SQL)
// and validated first: an invalid request is rejected with HTTP 400 and nothing is stored.

// Reject the request; only the name of the faulty field is logged (never its value)
function rejectRequest(string $field): void {
	http_response_code(400) ;
	journalise(0, 'W', "add_to_tracks: invalid parameter '$field'") ;
	exit("Invalid parameter: $field") ;
}

// Request parameter as a trimmed string ('' when missing); arrays are refused
function requestParam(string $name): string {
	$value = $_REQUEST[$name] ?? '' ;
	if (! is_string($value)) rejectRequest($name) ;
	return trim($value) ;
}

// Optional numeric parameter within [$min, $max]: '', 'None' => null, other garbage or out of range => rejected
// $aliases maps accepted non-numeric keywords (case-insensitive) to the number they stand for, e.g. ['ground' => 0]
// $nullValues lists numeric sentinels meaning "no value given" (checked before the range), e.g. [-32805] => null
function optionalNumber(string $name, float $min, float $max, array $aliases = [], array $nullValues = []): ?string {
	$value = requestParam($name) ;
	if ($value === '' or $value == 'None') return null ;
	$alias = strtolower($value) ;
	if (isset($aliases[$alias])) $value = (string) $aliases[$alias] ;
	if (is_numeric($value) and in_array((float) $value, $nullValues)) return null ;
	if (! is_numeric($value) or $value < $min or $value > $max) rejectRequest($name) ;
	return $value ;
}

// Mandatory coordinate within [$min, $max]
function requiredCoordinate(string $name, float $min, float $max): float {
	$value = requestParam($name) ;
	if (! is_numeric($value) or $value < $min or $value > $max) rejectRequest($name) ;
	return (float) $value ;
}

// Text parameter that must fully match $pattern (empty string allowed by the pattern when optional)
function patternParam(string $name, string $pattern): string {
	$value = requestParam($name) ;
	if (! preg_match($pattern, $value)) rejectRequest($name) ;
	return $value ;
}

$source = patternParam('source', '/^[A-Za-z0-9._-]{0,32}$/') ;
// SafeSky identifiers (call sign or beacon id) are free text supplied by a third party: they are never rejected, only
// reduced to plain alphanumeric characters (SQL is safe anyway as all values are bound). Other sources must be well-formed.
$isSafeSky = (strcasecmp($source, 'SafeSky') == 0) ;

// Aircraft identifier: hex code or, for gliders, the OGN/FLARM id
function identifierParam(string $name, string $value, bool $lenient): string {
	if ($lenient)
		return substr(preg_replace('/[^A-Za-z0-9]/', '', $value), 0, 12) ;
	if (! preg_match('/^[A-Za-z0-9]{0,12}$/', $value)) rejectRequest($name) ;
	return $value ;
}

$icao24 = requestParam('icao24') ;
if ($icao24 == 'None') $icao24 = "" ;
$icao24 = identifierParam('icao24', $icao24, $isSafeSky) ;
if (isset($_REQUEST['tail_number']))
	$tail_number = identifierParam('tail_number', str_replace('-', '', requestParam('tail_number')), $isSafeSky) ;
else
	$tail_number = $icao24 ;

$daytime = requestParam('daytime') ; // UTC, strictly 'YYYY-MM-DD HH:MM:SS' and a real date
$parsedTime = DateTime::createFromFormat('!Y-m-d H:i:s', $daytime) ;
if ($parsedTime === false or $parsedTime->format('Y-m-d H:i:s') !== $daytime) rejectRequest('daytime') ;

$longitude = requiredCoordinate('longitude', -180, 180) ;
$latitude = requiredCoordinate('latitude', -90, 90) ;
$altitude = optionalNumber('altitude', -2000, 100000, ['ground' => 0], $isSafeSky ? [-32805] : []) ; // feet, -1 is used when unknown, 'ground' (aircraft on the ground) is stored as 0, SafeSky sends -32805 when it has no altitude
$velocity = optionalNumber('velocity', -1, 2000) ; // knots
$track = optionalNumber('track', -1, $isSafeSky ? 361 : 360) ; // degrees, -1 when unknown; SafeSky may also send 361
$sensor = optionalNumber('sensor', 0, 1000) ;
$squawk = patternParam('squawk', '/^[0-9A-Za-z-]{0,8}$/') ; // '----' when unknown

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

// SafeSky beacons without altitude (sentinel value converted to null above) are ignored: nothing is stored, but this is not an error
if ($isSafeSky and $altitude === null)
	exit(0) ;

if (isset($_REQUEST['latest']) and $_REQUEST['latest'] == 'yes') {
	if ($icao24 === '') rejectRequest('icao24') ; // cannot update an unknown plane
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
