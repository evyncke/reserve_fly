<?php
error_reporting(E_ERROR | E_WARNING | E_PARSE | E_NOTICE);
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

// Alas need to block some addresses...
$client_ip = (isset($_SERVER['REMOTE_ADDR'])) ? $_SERVER['REMOTE_ADDR'] : '::1' ;
// Would probably need to use the X-Forwarded-For header if behind a proxy

// The blocked prefix and subnet mask length should probably be an array with mix IPv4/IPv6 addresses
$blocked_prefix = '2a03:cfc0:8000::';
$subnet_length = 33;

// Convert an IPv6 address to a binary string
function ipv6ToBinary(string $ip): false|string {
    $packed = inet_pton($ip);
    return $packed ? unpack('A16', $packed)[1] : false;
}

// Check if an IPv6 address is in a given subnet
function isInIPv6Subnet(string $ip, string $subnet, int $subnet_length): bool {
    $ip_bin = ipv6ToBinary($ip);
    $subnet_bin = ipv6ToBinary($subnet);
    if ($ip_bin === false || $subnet_bin === false) return false;
    $bytes = intdiv($subnet_length, 8);
    $bits = $subnet_length % 8;
    // Compare full bytes
    if (substr($ip_bin, 0, $bytes) !== substr($subnet_bin, 0, $bytes)) {
        return false;
    }
    // Compare the remaining bits, if any
    if ($bits > 0) {
        $ip_byte = ord($ip_bin[$bytes]);
        $subnet_byte = ord($subnet_bin[$bytes]);
        $mask = 0xFF << (8 - $bits) & 0xFF;
        return ($ip_byte & $mask) === ($subnet_byte & $mask);
    }
    return true;
}

if (filter_var($client_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
    if (isInIPv6Subnet($client_ip, $blocked_prefix, $subnet_length)) {
        // Block the connection
        header('HTTP/1.1 403 Forbidden');
        exit('Access denied.');
    }
}

// End of paranoid address blocking

require_once('auth.php') ;

// MySQL Credentials & configuration are in auth.php
// Some common initializations

global $mysqli_link ; // Ensure to be global even if file was included in a function (like with Wordpress)
$mysqli_link = mysqli_connect(DB_HOST, DB_USER, DB_PASSWORD) ; 
if (! $mysqli_link) die("Impossible de se connecter a MySQL:" . mysqli_connect_error()) ;
if (! mysqli_select_db($mysqli_link, DB_NAME)) die("Impossible d'ouvrir la base de donnees:" . mysqli_error($mysqli_link)) ;
// Trying to restore the right character set after PHP upgrade from 8.1 to 8.4
// Eric Vyncke 2025-01-08
$mysqli_link->set_charset('utf8mb4') ;
$convertToUtf8 = false ;

$test_mode = false ;
$managerEmail = "info@spa-aviation.be" ;
$managerName = "Réservation " . SITE_SHORT_NAME  ;
$fleetEmail = "fleet@spa-aviation.be" ;
$fleetName = "Fleet Management" ;

// CBC
$iban = "BE64732038421852" ;
$bic = "CREGBEBB" ;

$bank_account_name = "Royal Aero Para Club Spa" ;

// Some costs
$cost_fi_minute = 0.83 ;
$revenue_fi_minute = 0.75 ;
$revenue_fi_initiation = 60.0 ; // Initiation flight when shareCode = -3
$code_initiation = -3 ; // Hard coded :-(
$tax_per_pax = 10.0 ;

// Odoo integration
// Analytic accounts and products are harcoded
$non_nav_membership_product = 7 ;//product.product == cotisation club
$nav_membership_product = 8 ;
$non_nav_membership_price = 70.0 ; //2025
$nav_membership_price = 200.0 ; //2025
$nav_casual_membership_price = 20.0 ; //2026 (Then 70+20=90)
$membership_analytic_account = 25  ;//account.analytic.account == cotication club

$theoretical_tuition_price = 700;
$theoretical_tuition_product = 108; //product.product == Minerval Théorique 
$ecole_analytic_account=43; //account.analytic.account == aeroclub ecole

// Whether to send emails to the manager when a booking is created or modified
$send_no_recent_flight_email = false ; // Whether to send an email to the manager when a booking is created or modified and the pilot has no recent flight
$send_missing_validity_email = false ; // Whether to send an email to the manager when a booking is created or modified and the pilot has no valid medical or license

$tracked_planes = array('OOALD', 'OOALE', 'OOAPV', 'OOFUN', 'OOJRB', 'OOFMX', 'OOSPQ') ;
array_push($tracked_planes, 'FGOUF', 'FJXRL','OOD35', 'OOG85', 'OOVMS') ; // For Air Spa Rallye
// array_push($tracked_planes, 'OOCEK', 'FAZMX', 'FAYAC', 'GIIIG') ; // For 75 ans avions externes

$bccTo = "eric.vyncke@edpnet.be" ;
//	$bccTo = "evyncke@gmail.com" ;
$bccTo = "" ;
$cache_directory = getcwd() ;
$rapcs_metar = 'rapcs_metar' ;

// The shared secret for direct access to booking is in auth.php
//$shared_secret = "XXX" ;

// Credential for email account sending invoices is in auth.php
//$invoice_imap = "xxx" ;
//$invoice_folder = "xxx" ;
//$invoice_user = "xxxx" ;
//$invoice_psw = "xxx" ;

// OVH credentials for (in auth.php)
//$finances_smtp_user = 'xxx@spa-aviation.be' ;
//$finances_smtp_password = 'xxx' ;

// Need to change when jom_usergroups content changes!!!!!
//$joomla_member_group = 2 ; // "enregistrés"
$joomla_member_group = 18 ; // "membres"
$joomla_admin_group = 7 ; // Web admin
$joomla_board_group = 22 ; // Board member
$joomla_sysadmin_group = 6 ;
$joomla_superuser_group = 8 ;
$joomla_pilot_group = 13 ;
$joomla_student_group = 16 ;
$joomla_flying_student_group = 16 ; // Flying students
$joomla_flying_casual_group = 27 ; // Naviguant occasionnel
$joomla_theory_student_group = 26 ; // Theory only students
$joomla_instructor_group = 14 ;
$joomla_instructor_group2 = 15 ;
$joomla_mechanic_group = 17 ;
$joomla_flight_group = 21 ;
$joomla_flight_pilot_group = 19 ;
$joomla_flight_manager_group = 20 ;
$joomla_no_flight = 23 ;
$joomla_effectif_group = 25 ;

$use_joomla_authentication = false ; // Test by eric 2026/10/02 0740 LT

require_once 'no_joomla.php' ;
global $userId, $userName, $userFullName, $joomla_user ; // Ensure these are global variable even if dbi.php is included in a function
$joomla_user = getJoomlaSessionUser() ;
if ($joomla_user === false) {
	$userId = 0 ;
	$joomla_user = (object) [
		'id' => 0,
		'username' => 'guest',
		'name' => 'invité',
		'groups' => [],
		'guest' => true,
	] ;
} else {
	$userId = $joomla_user->id ?? 0;
	$joomla_user->groups = (array) $joomla_user->groups ;
}
$originUserId = $userId;

CheckJoomlaUser($joomla_user) ;
if ($userId == 62 or $userId == 66) // IT Guys
	ini_set('display_errors', 1) ; // extensive error reporting for debugging
else if (SITE_MAINTENANCE) {
	header("Location: " . SITE_URL . "maintenance.html", TRUE, 307) ;
	exit ;
}

function CheckJoomlaUser(object $joomla_user) {
	global $userIsPilot, $userIsAdmin, $userIsBoardMember, $userIsInstructor, $userIsMechanic,$userIsStudent, $userIsTheoryStudent, $userIsFlyingStudent,
		$userIsFlightPilot, $userIsFlightManager, $userNoFlight, $userIsManualManager,$userIsFlyingCasual ;
	global $userName, $userFullName, $userId, $originUserId, $use_joomla_authentication ;
	global $joomla_admin_group, $joomla_sysadmin_group, $joomla_superuser_group, $joomla_board_group ;
	global $joomla_pilot_group, $joomla_flying_student_group, $joomla_theory_student_group, $joomla_instructor_group, $joomla_instructor_group2, $joomla_mechanic_group ;
	global $joomla_flight_group, $joomla_flight_pilot_group, $joomla_flight_manager_group, $joomla_no_flight,$joomla_flying_casual_group; ;

	// And now use this information
	if ($joomla_user->guest) {
		$userName = 'guest' ;
		$userFullName = 'invité' ;
		$userId = 0 ;
		$originUserId = $userId ;
	} else {
		$userId = $joomla_user->id ;
		$originUserId = $userId ;
		$userFullName = $joomla_user->name ;
		$userName = $joomla_user->username ;
		if ($use_joomla_authentication) {
			$joomla_user->setLastVisit() ; // TODO update one field in $table_users ?
		}
//		if ($userId == 62) { $userId = 296 ; print("Forcing userId = $userId") ; }
	}
	$joomla_groups = $joomla_user->groups ;
	// User privileges
	$userIsPilot = array_key_exists($joomla_pilot_group, $joomla_groups)  ;
	$userIsAdmin = array_key_exists($joomla_admin_group, $joomla_groups) 
		|| array_key_exists($joomla_sysadmin_group, $joomla_groups) 
		|| array_key_exists($joomla_superuser_group, $joomla_groups) ;
	$userIsInstructor = array_key_exists($joomla_instructor_group, $joomla_groups) ;
	$userIsBoardMember = array_key_exists($joomla_board_group, $joomla_groups) ;
	$userIsMechanic = array_key_exists($joomla_mechanic_group, $joomla_groups) ;
	$userIsFlyingStudent = array_key_exists($joomla_flying_student_group, $joomla_groups) ;
	$userIsTheoryStudent = array_key_exists($joomla_theory_student_group, $joomla_groups) ;
	$userIsStudent = $userIsFlyingStudent || $userIsTheoryStudent ;
	$userIsFlightPilot = array_key_exists($joomla_flight_pilot_group, $joomla_groups) 
		|| array_key_exists($joomla_flight_group, $joomla_groups);
	$userIsFlightManager = array_key_exists($joomla_flight_manager_group, $joomla_groups) ;
	$userNoFlight = array_key_exists($joomla_no_flight, $joomla_groups) ;
	$userIsManualManager = ($userId==429) ; // Daniel Albrech manage manuals
	$userIsFlyingCasual = array_key_exists($joomla_flying_casual_group, $joomla_groups) ;
}

function MustBeLoggedIn() {
	global $userId ;

	if ($userId == 0) {
		header("Location: " . SITE_URL . "mobile_login.php?cb=" . urlencode($_SERVER['SCRIPT_NAME'] . '?' . $_SERVER['QUERY_STRING']) , TRUE, 307) ;
		exit ;
	}
}

function fullDebug() {
    // Clear any existing exception handlers to show the raw PHP backtrace
    restore_exception_handler();
    restore_error_handler();

    // Enable all possible errors, warnings, and notices
    error_reporting(E_ALL);

    // Force errors to be printed to the browser
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');

    // Optional: Ensure errors are also written to a log file in your directory
    ini_set('log_errors', '1');
    ini_set('error_log', __DIR__ . '/php_error.log');
}

// Opening / closing hour of airports vary... hence the use of a PHP function
// From AIP in UTC as Unix time stamp
// 01 FEB - 31 OCT: every day: 0800 - SS + 30 without exceeding 1900
// 01 NOV - 31 JAN: every day: 0800 - 1600
//
// Tricky stuff for daylight saving and AIP:
// The times specified in the AIP and AICs are expressed in UTC and relate to the wintertime period.
// In summertime period, one HR is to be substracted from the published UTC times. The new obtained UTC time + two HR gives the local time.
function airport_opening_local_time(int $year, int $month, int $day): string {
	$today = new Datetime("$year-$month-$day 08:00:00 GMT") ;
	$today_local = new Datetime("$year-$month-$day 08:00:00") ;
	if ($today_local->format('O') == '+0200')
		return $today->format('U') -3600 ;
	else
		return $today->format('U') ;
}

// Pfttt... A partir de ce dimanche 25 octobre 2026 et jusqu’au dimanche 31 janvier 2027, l’aérodrome de Spa – la Sauvenière vous accueillera de 09h00 à 17h00LT.

function airport_closing_local_time(int $year, int $month, int $day): string {
	if ($month >= 2 and $month <= 10)
		$today = new Datetime("$year-$month-$day 19:00:00 GMT") ; // Summer
	else
		$today = new Datetime("$year-$month-$day 16:00:00 GMT") ; // Winter
	$today_local = new Datetime("$year-$month-$day 08:00:00") ;
	if ($today_local->format('O') == '+0200')
		return $today->format('U') -3600 ;
	else
		return $today->format('U') ;
}

$validity_warning = 30 ; // Number of days before validity expiration to flag as warning

// List of webcam to display... should be at least two (can repeat one of course)
//$webcam_uris = array("https://www.skydivespa.be/webcam/cam2/image.jpg", "https://www.spa-aviation.be/webcam.php") ;
// $webcam_uris = array("https://www.spa-aviation.be/webcam.php", "https://s24.ipcamlive.com/streams/18rerbje6iohwnfjw/snapshot.jpg") ; 2025-01-04
// $webcam_uris = array("https://www.spa-aviation.be/webcam.php", "https://g0.ipcamlive.com/player/player.php?alias=camebspairside&autoplay=1") ;
$webcam_uris = array("https://nav.vyncke.org/rapcs/snapshot-apron.jpg?uid=$userId",
	"https://ipcamlive.com/player/snapshot.php?alias=camebspairside", 
	"https://nav.vyncke.org/rapcs/snapshot-hangars.jpg?uid=$userId",
//	"https://www.spa-aviation.be/webcam.php",
	) ;
$favicon = "https://" . SITE_HOST . "/favicon32x32.ico" ;// The usual web browser favicon + also used in Calendar
$ical_name = "Calendrier réservations et événements " . SITE_LONG_NAME  ; // Name of the iCAL calendar
$ical_organizer = SITE_LONG_NAME ; // Name of the organizer of the iCAL calendar

// More Joomla dependencies
$avatar_root_resized_uri = SITE_URL . "images/members/resized/size144" ;
$avatar_root_resized_directory = SITE_PATH . "/images/members/resized/size144" ;
$avatar_root_uri = SITE_URL . "images/members" ;
$avatar_root_directory = SITE_PATH . "/images/members" ;

// Aircraft Technical Log variables
$atl_uploadfiles_path = "ATL/upload";
$atl_maxFileSize = 1024*1024*10; // 10 Mb
$atl_maxNumberOfPixels = 2000; // Max number of pixels in a picture (Used to resize)

// Table names

// Application specific table names
$table_agenda = 'rapcs_agenda' ;
$table_airports = 'rapcs_airports' ;
$table_bk_balance = 'rapcs_bk_balance' ;
$table_bk_invoices = 'rapcs_bk_invoices' ;
$table_bk_ledger = 'rapcs_bk_ledger' ;
$table_blocked = 'rapcs_blocked' ;
$table_bookings = 'rapcs_bookings' ;
$table_company = 'rapcs_company' ;
$table_company_member = 'rapcs_company_member' ;
$table_device = 'rapcs_device' ;
$table_device_doc = 'rapcs_device_doc' ;
$table_dto_attachment = 'rapcs_dto_attachment' ;
$table_dto_exercice = 'rapcs_dto_exercice' ;
$table_dto_flight = 'rapcs_dto_flight' ;
$table_dto_student = 'rapcs_dto_student' ;
$table_dto_student_exercice = 'rapcs_dto_student_exercice' ;
$table_fi_agenda = 'rapcs_fi_agenda' ;
$table_flight = 'rapcs_flight' ;
$table_flights = 'rapcs_flight' ;
$table_flights_ledger = 'rapcs_flights_ledger' ;
$table_flights_pilots = 'rapcs_flights_pilots' ;
$table_incident = 'rapcs_incident' ;
$table_incident_history = 'rapcs_incident_history' ;
$table_journal = 'rapcs_journal' ;
$table_local_tracks = 'rapcs_local_tracks' ;
$table_logbook = 'rapcs_logbook' ;
$table_membership_fees = 'rapcs_bk_fees' ;
$table_metar = 'rapcs_metar' ;
$table_metar_history = 'rapcs_metar_history' ;
$table_news = 'rapcs_news' ;
$table_oauth = 'rapcs_oauth' ;
$table_passkey = 'rapcs_passkey' ;
$table_pax = 'rapcs_pax' ;
$table_pax_role = 'rapcs_pax_role' ;
$table_payconiq = 'rapcs_payconiq' ;
$table_person = 'rapcs_person' ;
$table_plane_device = 'rapcs_plane_device' ;
$table_planes = 'rapcs_planes' ;
$table_planes_history = 'rapcs_planes_history' ;
$table_planes_pics = 'rapcs_planes_pics' ;
$table_planes_topup = 'rapcs_planes_topup' ;
$table_planes_validity = 'rapcs_planes_validity' ;
$table_social = 'rapcs_social' ;
$table_tracks = 'rapcs_tracks' ;
$table_validity = 'rapcs_validity' ;
$table_validity_type = 'rapcs_validity_type' ;

// Joomla specific table names
$table_user_usergroup_map = 'jom_user_usergroup_map' ;
$table_users = 'jom_users' ;
$table_session = 'jom_session' ;

// Some constants

define('DB_MAX_UINT', 4294967295) ;

// type of booking
define('BOOKING_PILOT', 1) ;
define('BOOKING_INSTRUCTOR', 2) ;
define('BOOKING_ADMIN', 3) ;
define('BOOKING_MAINTENANCE', 4) ;
define('BOOKING_CUSTOMER', 5) ;
define('BOOKING_ON_HOLD', 6) ;
// type of plane engine/Hobbs meter
define('METER_TENTH', 6) ; // 1 'tick' means one tenth of hour == 6 minutes
define('METER_MINUTE', 1) ; // 1 'tick' means one minute

$default_airport = 'EBSP' ;
$default_metar_station = 'EBSP' ;
$default_metar_altitude = 1542 ; // in feet AMSL for EBSP
$default_timezone = 'Europe/Brussels' ;
$apt_latitude = 50.47851 ;
$apt_longitude = 5.90990 ;
$runways_qfu = array(48, 228) ;
$local_altimeter_bound = 10000 ; // Local flight is up to this AMSL
$local_longitude_bound = 0.375 ; // +/- degree from $apt_longitude
$local_latitude_bound = 0.25 ; // +/- degree from $apt_longitude
$local_delay = 5 ; // Maximum duration in minutes

//$local_longitude_bound = 1.5 ; // +/- degree from $apt_longitude
//$local_latitude_bound = 1.0 ; // +/- degree from $apt_longitude

// Used to compute the Sunset/Sunrise
// IRM, Uccle, Belgique
$latitude = 50.798015 ;
$longitude = 4.358991 ;
// `Zenith' is the angle that the centre of the Sun makes to a line perpendicular to the Earth's surface. 
// The best Overall figure for zenith is 90+(50/60) degrees for true sunrise/sunset
// Civil twilight 96 degrees - Conventionally used to signify twilight
// Nautical twilight 102 degrees - the point at which the horizon stops being visible at sea.
// Astronical twilight at 108 degrees - the point when Sun stops being a source of any illumination.
$zenith = 90.5 ;


// Get HTTP referer
$http_referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
if ($http_referer != '') {
	$referer_name = basename(parse_url($http_referer, PHP_URL_PATH));   
} else {
	$referer_name = '';
}

// Do we need to redirect to the membership renewal page ?
$membership_year = date('Y') ;
if (date('m') == 12 && date('d') >= 15)
	$membership_year ++ ; // ask for renewal from 15th of December on
if ($userId > 0 and $userId != 294) { // Only for logged-in users and not for SPW
	$result_fee = mysqli_query($mysqli_link, "SELECT * FROM $table_membership_fees 
		WHERE bkf_user=$userId AND bkf_year = '$membership_year'")
		or journalise($userId, 'E', "Cannot check whether user has paid membership fee: " . mysqli_error($mysqli_link)) ;
	$row_fee = mysqli_fetch_array($result_fee) ;
	if (!$row_fee) {
		$cb = $_SERVER['SCRIPT_NAME'] ;
		if (isset($_SERVER['QUERY_STRING']) and $_SERVER['QUERY_STRING'] != '')
			$cb .= '?' . $_SERVER['QUERY_STRING'] ;
		$cb = urlencode($cb) ;
		$exempt = ['mobile_journal.php', 'mobile_membership.php', 'mobile_login.php', 'mobile_ephemerides.php',
			'mobile_help.php', 'mobile_ledger.php', 'mobile_folio.php', 'mobile_webcam.php',
			'get_bookings.php', 'get_fi_agenda.php', 'get_ephemerides.php',
			'get_local_tracks.php', 'get_tracks.php', 'get_sunset.php', 'get_airports.php', 'metar.php'];
		if (!in_array(basename($_SERVER['SCRIPT_NAME']), $exempt, true)) {
			if (!isset($_COOKIE['membership'])) {
					journalise($userId, "I", "Unpaid membership, redirecting to membership page (from $referer_name)") ;
					header("Location: " . SITE_URL . "mobile_membership.php?cb=$cb", TRUE, 307) ;
					exit ;
			}
		}
	}
} else // not logged in
	$row_fee = NULL ;

// Canonicalize a phone number by removing spaces, dashes, dots, parentheses
// and add a +32 if starts with 0

function canonicalizePhone(?string $phone): string {
	if ($phone == null or $phone == '') return '' ;
	$phone = preg_replace('/\s+/', '', $phone) ; // Remove spaces
	$phone = str_replace('-', '', $phone) ; // Remove dashes
	$phone = str_replace('.', '', $phone) ; // Remove dots
	$phone = str_replace('(', '', $phone) ; // Remove (
	$phone = str_replace(')', '', $phone) ; // Remove )
	if (substr($phone, 0, 2) == '00')
		$phone = '+' . substr($phone, 2) ;	
	else if (substr($phone, 0, 1) == '0')
		$phone = '+32' . substr($phone, 1) ;	
	return $phone ;
}

// IP addresses are fetched from the X-Forwarded-For HTTP header
// The headers are client-controlled: only a syntactically valid IP address is ever returned (callers put it in SQL and HTML),
// anything else falls back to the TCP peer address.
function getClientAddress(): string {
	global $client_ip ;

	$remote_address = (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) ? $_SERVER['HTTP_X_FORWARDED_FOR'] : $client_ip  ;
	$remote_address = (isset($_SERVER['HTTP_CF_CONNECTING_IP'])) ? $_SERVER['HTTP_CF_CONNECTING_IP'] : $remote_address ;
	// X-Forwarded-For may be a comma-separated list: keep the first (left-most) entry
	$remote_address = trim(explode(',', (string) $remote_address)[0]) ;
	if (filter_var($remote_address, FILTER_VALIDATE_IP) === false)
		return filter_var($client_ip, FILTER_VALIDATE_IP) !== false ? $client_ip : '::1' ;
	return $remote_address ;
}

// $message must be UTF-8
function journalise(int $userId, string $severity, string $message) {
	global $table_journal, $mysqli_link ;
	
	if ($table_journal == '') $table_journal = 'rapcs_journal' ;

	if (! ($mysqli_link instanceof mysqli)) { // Naive ? attempt to reconnect in case of lost connection... or Wordpress wpcode 'non-global'
		require __DIR__ . '/auth.php' ; // Not require_once: it may have been loaded in another function scope, leaving the globals ($db_*) unset
		$mysqli_link = mysqli_connect(DB_HOST, DB_USER, DB_PASSWORD) ;
		if (! $mysqli_link) die("Impossible de se connecter a MySQL: " . mysqli_connect_error()) ;
		if (! mysqli_select_db($mysqli_link, DB_NAME)) die("Impossible d'ouvrir la base de donnees: " . mysqli_error($mysqli_link)) ;
	}
	
	$remote_address = mysqli_real_escape_string($mysqli_link, getClientAddress()) ; // Already validated as an IP address, escaped as defense in depth
	$message = web2db($message) ;
	$message = mysqli_real_escape_string($mysqli_link, $message) ;
	// Clean the request URI by removing sensitive query parameters (username, password)
	$raw_uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '' ;
	$uri_parts = parse_url($raw_uri);
	$path = isset($uri_parts['path']) ? $uri_parts['path'] : '';
	$query = isset($uri_parts['query']) ? $uri_parts['query'] : '';
	parse_str($query, $query_params);
	// Remove sensitive keys if present
	if (isset($query_params['username'])) unset($query_params['username']);
	if (isset($query_params['password'])) unset($query_params['password']);
	$new_query = http_build_query($query_params);
	$uri = $path . ($new_query !== '' ? '?' . $new_query : '');
	$uri = mysqli_real_escape_string($mysqli_link, $uri) ;
	$trusted_booker = (isset($_COOKIE['trusted_booker']) and $_COOKIE['trusted_booker'] == 1) ? 1 : 0 ;
	$params = '' ;
	foreach($_POST as $var => $value) {
		if ($var != "password")	$params .= "$var=$value," ;
	}
	$params =  mysqli_real_escape_string($mysqli_link, web2db($params)) ;
	$result = mysqli_query($mysqli_link, "INSERT INTO $table_journal(j_datetime, j_address, j_jom_id, j_trusted_booker, j_severity, j_message, j_uri)
		VALUES(SYSDATE(),'$remote_address', $userId, $trusted_booker, '$severity', '$message', '$uri $params')") ;
	if (! $result) {
		$sql_error_message = mysqli_error($mysqli_link) ;
		print("Cannot journalise($userId, $severity, $message): $sql_error_message for table $table_journal\n\n") ;
		@mail('eric@vyncke.org', "Cannot journalise in $table_journal", "Error message: $sql_error_message\nremote address = '$remote_address'\nuserId='$userId'\nserverity=$severity\nmessage=$message\nuri=$uri\nparams=$params") ;
	}
	if ($severity == 'F') // Fatal
		die("Une erreur fatale a eu lieu. Impossible de continuer l'execution de $_SERVER[SCRIPT_NAME]. Veuillez contacter eric@vyncke.org avec ce message:\n <b>$message</b>\n") ;
}

// ---- Consent to the optional cookies (Matomo). The functional cookies (session) do not require any consent.
// The choice is kept in the cookie 'rapcs_consent' (visitors) and in $table_person (members), the most recent one wins.
// Columns of $table_person: cookie_analytics TINYINT NULL (1 accepted, 0 refused, NULL not asked), cookie_consent_at DATETIME NULL, cookie_consent_ver SMALLINT NULL
if (! defined('COOKIE_CONSENT_VERSION')) define('COOKIE_CONSENT_VERSION', 1) ; // Increase it when the text of the banner changes: everybody is asked again
if (! defined('COOKIE_CONSENT_COOKIE')) define('COOKIE_CONSENT_COOKIE', 'rapcs_consent') ;

// Choice stored in the cookie 'rapcs_consent' (format: version:analytics:timestamp) or null
function cookie_consent_from_cookie(): ?array {
	$raw = $_COOKIE[COOKIE_CONSENT_COOKIE] ?? '' ;
	if (! is_string($raw) or ! preg_match('/^(\d{1,3}):([01]):(\d{10})$/D', $raw, $m)) return null ;
	return ['version' => (int) $m[1], 'analytics' => (int) $m[2], 'time' => (int) $m[3]] ;
}

function cookie_consent_set_cookie(int $analytics, int $time): void {
	if (headers_sent()) return ;
	$value = COOKIE_CONSENT_VERSION . ":$analytics:$time" ;
	setcookie(COOKIE_CONSENT_COOKIE, $value, [
		'expires' => $time + 396 * 86400, // 13 months
		'path' => '/',
		'secure' => ! empty($_SERVER['HTTPS']),
		'httponly' => true,
		'samesite' => 'Lax']) ;
	$_COOKIE[COOKIE_CONSENT_COOKIE] = $value ;
}

// Choice stored in $table_person for a member or null (also null when the columns do not exist yet)
function cookie_consent_from_db(int $userId): ?array {
	global $mysqli_link, $table_person ;

	if ($userId <= 0) return null ;
	try {
		$result = mysqli_query($mysqli_link, "SELECT cookie_analytics, UNIX_TIMESTAMP(cookie_consent_at) AS t, cookie_consent_ver
			FROM $table_person WHERE jom_id = " . $userId) ;
		if (! $result) return null ;
		$row = mysqli_fetch_assoc($result) ;
		mysqli_free_result($result) ;
	} catch (Throwable $e) {
		return null ;
	}
	if (! $row or $row['cookie_analytics'] === null or $row['t'] === null) return null ;
	return ['version' => (int) $row['cookie_consent_ver'], 'analytics' => (int) $row['cookie_analytics'], 'time' => (int) $row['t']] ;
}

function cookie_consent_save_to_db(int $userId, int $analytics, int $time): bool {
	global $mysqli_link, $table_person ;

	if ($userId <= 0) return false ;
	try {
		$stmt = mysqli_prepare($mysqli_link, "UPDATE $table_person SET cookie_analytics = ?, cookie_consent_at = FROM_UNIXTIME(?), cookie_consent_ver = ? WHERE jom_id = ?") ;
		if (! $stmt) return false ;
		$version = COOKIE_CONSENT_VERSION ;
		mysqli_stmt_bind_param($stmt, 'iiii', $analytics, $time, $version, $userId) ;
		$ok = mysqli_stmt_execute($stmt) ;
		mysqli_stmt_close($stmt) ;
		return $ok ;
	} catch (Throwable $e) {
		journalise($userId, 'E', 'Cookie consent: cannot save in the database: ' . $e->getMessage()) ;
		return false ;
	}
}

// Current choice about the optional cookies: ['version', 'analytics' (0/1), 'time'] or null when the user must be asked (never asked, or text of the banner changed)
function cookie_consent_state(): ?array {
	global $userId ;

	$cookie = cookie_consent_from_cookie() ;
	$db = cookie_consent_from_db((int) $userId) ;
	$best = $cookie ;
	if ($db and (! $best or $db['time'] > $best['time'])) $best = $db ;
	if (! $best or $best['version'] < COOKIE_CONSENT_VERSION) return null ;
	// Both storages are kept in line: the choice made as a visitor reaches the member profile, and a new device gets the choice of the member
	if ($userId > 0 and $best === $cookie and (! $db or $db['time'] < $cookie['time']))
		cookie_consent_save_to_db((int) $userId, $cookie['analytics'], $cookie['time']) ;
	elseif ($best === $db and (! $cookie or $cookie['time'] < $db['time']))
		cookie_consent_set_cookie($db['analytics'], $db['time']) ;
	return $best ;
}

// same function exists in js/reservation.js
function planeClassIsMember(string $member, string $group): bool {
        if ($member == $group) return true ;
        switch ($group) {
        case 'C182':
                return $member == 'C150' || $member == 'C172' || $member == 'C172VP' ;
                break ;
        case 'C172VP':
                return $member == 'C150' || $member == 'C172' ;
                break ;
        case 'C172':
                return $member == 'C150' ;
                break ;
        }
        return false ;
}

function web2db(?string $msg): string|null {
	global $convertToUtf8 ;
	if (false & $convertToUtf8 )
		return mb_convert_encoding($msg, "ISO-8859-15", mb_detect_encoding($msg, "UTF-8, ISO-8859-15, ISO-8859-1", false)) ;
	else
		return $msg ;
}

function db2web(?string $msg): string|null {
	global $convertToUtf8 ;
	if ($convertToUtf8 ) {
		return mb_convert_encoding($msg, "UTF-8", mb_detect_encoding($msg, "ISO-8859-15, UTF-8, ISO-8859-1", false)) ;
	} else
		return $msg ;
}

// This function is used to clean HTML content before displaying it in the browser. 
// It converts special characters to HTML entities, preventing XSS attacks and ensuring that the content is displayed correctly.
// Should be used after db2web() to ensure that the string is in UTF-8 encoding before cleaning it for HTML output.
// Sanitise free-text user input BEFORE storing it in the DB (stored XSS defence): returns plain text without
// control characters nor HTML tags. Output must still be escaped (cleanHTML) when displayed.
function cleanInput(string|null $s): string {
	if ($s === null)
		return '' ;
	$s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $s) ?? '' ;
	$s = strip_tags($s) ;
	$s = str_replace(array('<', '>'), '', $s) ; // Leftovers such as an unterminated '<script'
	return trim($s) ;
}

function cleanHTML(string|null $s): string {
	if ($s === null) 
		return '';
	else
		return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Function IsAllowedUpload : returns true when an uploaded file is a picture, a PDF, a MP3 or a MP4 file, whatever its name pretends
// =====================
// $theTmpName: the temporary file, $theFileName: the original file name (kept unchanged by the callers)
// The extension must be in the allow-list, the content (libmagic) must match it, and no inner extension such as
// 'x.php.png' is accepted (Apache may execute any file whose name has a .php part).
function IsAllowedUpload(string $theTmpName, string $theFileName): bool
{
	$allowed = array(
		'jpg' => array('image/jpeg'), 'jpeg' => array('image/jpeg'), 'jpe' => array('image/jpeg'),
		'png' => array('image/png'), 'gif' => array('image/gif'), 'webp' => array('image/webp'),
		'bmp' => array('image/bmp', 'image/x-ms-bmp'), 'tif' => array('image/tiff'), 'tiff' => array('image/tiff'),
		'heic' => array('image/heic', 'image/heif', 'image/heic-sequence', 'image/heif-sequence'),
		'heif' => array('image/heic', 'image/heif', 'image/heic-sequence', 'image/heif-sequence'),
		'pdf' => array('application/pdf'),
		'mp3' => array('audio/mpeg'), 'mp4' => array('video/mp4', 'audio/mp4', 'application/mp4')) ;
	$parts = explode('.', strtolower($theFileName)) ;
	if (count($parts) < 2 or $parts[0] === '' and count($parts) < 3) return false ; // No extension
	$extension = array_pop($parts) ;
	if (! isset($allowed[$extension])) return false ;
	foreach ($parts as $part) // Executable (or server side include) extension anywhere in the name
		if (preg_match('/^(php\d*|phtml|pht|phar|phps|shtml?|cgi|pl|py|sh|asp|aspx|jsp|htaccess)$/', $part)) return false ;
	if (strpbrk($theFileName, "\0/\\") !== false) return false ;
	$finfo = finfo_open(FILEINFO_MIME_TYPE) ;
	if ($finfo === false) return false ;
	$mime = finfo_file($finfo, $theTmpName) ; // The finfo object is freed automatically
	return in_array($mime, $allowed[$extension], true) ;
}

$smtp_from_included = $smtp_from ?? null ; // auth.php may have set it as a local variable (dbi.php included in a function), 'global' below would hide it
global $smtp_info, $smtp_from, $mime_preferences, $mail ; // Ensure that this variable is really global even when dbi.php was included in a function... (e.g, wpcode in Wordpress)

if ($smtp_from_included !== null) $smtp_from = $smtp_from_included ;

// SMTP server name, port, user/passwd
$smtp_info['host'] = $smtp_host ;
$smtp_info['localhost'] = $smtp_localhost ;
$smtp_info['port'] = $smtp_port ;
$smtp_info['auth'] = True;
$smtp_info['username'] = $smtp_user ;
$smtp_info['secure'] = $smtp_secure ;
$smtp_info['password'] = $smtp_password ;
$smtp_info['debug'] = False;
$smtp_info['persist'] = True;

$mail = NULL ;

$mime_preferences = array(
    "input-charset" => "UTF-8",
    "output-charset" => "UTF-8",
    "scheme" => "Q",
    "line-length" => 76,
    "line-break-chars" => "\n"
);

// RFC 2047: encode only what must be (non-ASCII), and never inside structured headers
// (e.g., the charset/boundary parameters of Content-Type or the <addr-spec> of address headers)
function smtp_encode_header(string $name, string $value): string {
	if (mb_check_encoding($value, 'ASCII')) return $value ;
	if (in_array($name, ['From', 'To', 'Cc', 'Reply-To', 'Sender'])) { // Encode only the display names
		$result = [] ;
		foreach (preg_split('/,(?=(?:[^"]*"[^"]*")*[^"]*$)/', $value) as $address) {
			$address = trim($address) ;
			if (!mb_check_encoding($address, 'ASCII') and preg_match('/^(.*?)\s*<([^>]*)>$/s', $address, $matches))
				$address = trim(mb_encode_mimeheader(trim($matches[1], " \t\""), 'UTF-8', 'Q') . " <$matches[2]>") ;
			$result[] = $address ;
		}
		return implode(', ', $result) ;
	}
	if (in_array($name, ['Content-Type', 'Content-Disposition', 'Content-Transfer-Encoding', 'Return-Path', 'Message-Id',
			'References', 'In-Reply-To', 'Mime-Version', 'Date', 'Auto-Submitted'])) return $value ;
	return mb_encode_mimeheader($value, 'UTF-8', 'Q') ;
}

// Returns the e-mail address when it is syntactically valid (so, without any CR/LF or space), '' otherwise
function valid_email(?string $email): string {
	$email = trim((string) $email) ;
	return (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) ? $email : '' ;
}

// Builds a safe '"Display Name" <addr-spec>' mailbox for a mail header, display names come from the DB and are user-controlled:
// control characters, quotes, backslashes and angle brackets are removed; '' is returned if the address is invalid.
function mail_mailbox(?string $name, ?string $email): string {
	$email = valid_email($email) ;
	if ($email === '') return '' ;
	$name = trim(preg_replace('/[\x00-\x1F\x7F"\\\\<>]+/', ' ', (string) $name)) ;
	return ($name === '') ? $email : "\"$name\" <$email>" ;
}

// ---- Helpers shared by create_booking.php and modify_booking.php ----
// Abort early with the usual JSON answer
function bookingFail(string $message) {
	header('Content-type: application/json') ;
	print(json_encode(['error' => $message])) ;
	exit ;
}
// String parameter, an array (e.g., plane[]=x) is ignored
function requestString(string $name, string $default = ''): string {
	$value = $_REQUEST[$name] ?? null ;
	return is_string($value) ? $value : $default ;
}
// Strict integer parameter, journalise('F') stops the script when it is not an integer
function requestInt(string $name, int $default = 0): int {
	global $userId ;
	$value = trim(requestString($name)) ;
	if ($value === '') return $default ;
	if (!preg_match('/^-?\d{1,10}$/', $value)) {
		journalise($userId, "F", "Bien essayé... $name: " . substr($value, 0, 50)) ;
		bookingFail("Paramètre invalide: $name") ; // Should never be reached
	}
	return intval($value) ;
}

// Basic checks on dates: strict format, the values used in SQL and e-mails are re-generated by DateTime (never the raw input)
function parseBookingDate(string $value): ?DateTime {
	$value = trim($value) ;
	if (!preg_match('/^\d{4}-\d{1,2}-\d{1,2}[ T]\d{1,2}:\d{1,2}(:\d{1,2})?$/', $value)) return null ;
	try {
		return new DateTime($value) ;
	} catch (Exception $e) {
		return null ;
	}
}

function safePerson(array $person): array {
	return [
		'name' => trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string) ($person['name'] ?? ''))),
		'email' => valid_email($person['email'] ?? '') // '' when not valid
	] ;
}

function smtp_mail(string $smtp_to, string $smtp_subject, string $smtp_body, ?string $str_headers = null) {
	require_once 'PEAR.php';
	require_once 'Mail.php';

	global $smtp_from, $smtp_info ;
	global $mail, $userId, $originUserId ;
	
	$str_headers = $str_headers ?? '';
	$headers = [] ;

	if (! isset($mail) or $mail == NULL or $smtp_info['persist'] == False) {
		$mail = Mail::factory('smtp', $smtp_info) ;
		if (PEAR::isError($mail)) {
			journalise($userId ?? 0, 'E', "Mail::factory() failed: " . $mail->getMessage()) ;
			$mail = NULL ; // otherwise the persisted error object would be reused on the next call
			return false ;
		}
	}
	PEAR::setErrorHandling(PEAR_ERROR_EXCEPTION) ; // Force an exception to be trapped

	// Prevent header/recipient injection: no line break is allowed in those values
	$smtp_to = trim(preg_replace('/[\r\n]+/', ' ', $smtp_to)) ;
	$smtp_subject = trim(preg_replace('/[\r\n]+/', ' ', $smtp_subject)) ;
	// Let's build the default SMTP headers, they could be overwritten by $str_headers
	if (isset($smtp_from) and $smtp_from != '') $headers['From'] = smtp_encode_header('From', trim(preg_replace('/[\r\n]+/', ' ', $smtp_from))) ;
	$headers['To'] = smtp_encode_header('To', $smtp_to) ;
	$headers['Subject'] = smtp_encode_header('Subject', $smtp_subject) ;
	$headers['Mime-Version'] = '1.0' ;
	$headers['Message-Id'] = '<' . sha1(microtime()) . '@' . $smtp_info['localhost'] . '>' ;
	$headers['Date'] = date('r') ;
	$headers['Auto-Submitted'] = 'auto-generated' ;
	// Override the default headers generated above by the ones passed as parameters
	// Header names are normalized (e.g., 'MIME-version' => 'Mime-Version') to avoid duplicates
	$header_lines = [] ;
	foreach (preg_split('/\r\n|\r|\n/', $str_headers) as $header_line) {
		if ($header_line === '') continue ;
		if (($header_line[0] === ' ' or $header_line[0] === "\t") and $header_lines) // Folded header line
			$header_lines[count($header_lines) - 1] .= ' ' . trim($header_line) ;
		else
			$header_lines[] = $header_line ;
	}
	$seen_headers = [] ;
	foreach ($header_lines as $header_line) {
		$token = explode(':', $header_line, 2) ;
		if (count($token) < 2) continue ;
		$name = ucwords(strtolower(trim($token[0])), '-') ;
		$value = trim($token[1]) ;
		if ($name === '' or $value === '' or $name === 'Bcc') continue ; // Bcc must never appear in the headers, recipients are in $smtp_to
		$value = smtp_encode_header($name, $value) ;
		if (isset($seen_headers[$name]) and in_array($name, ['To', 'Cc', 'Reply-To'])) // Several lines for the same address header
			$headers[$name] .= ', ' . $value ;
		else
			$headers[$name] = $value ;
		$seen_headers[$name] = true ;
	}
	// This handling must be done after processing headers as parameters as guessing MIME type is just a 2nd guess and we should change the HTML content only when unsure
	if (!isset($headers['Content-Type']) or $headers['Content-Type'] == '') {
		// Ensure the body and its type are canonical
		$plain_text_body = strip_tags($smtp_body) ;
		$is_HTML = $smtp_body != $plain_text_body ;
		$MIME_subtype = ($is_HTML) ? 'html' : 'plain' ;
		$headers['Content-Type'] = "text/$MIME_subtype; charset=UTF-8" ;
	}
	$is_multipart = preg_match('~^\s*multipart/~i', $headers['Content-Type']) === 1 ; // The body is then already MIME-structured
	if (!$is_multipart and stripos($headers['Content-Type'], 'html') !== false) { // Let's even be more canonical for HTML
		if (stripos($smtp_body, '<body') === FALSE)
			$smtp_body = "<body lang=\"fr\">\n$smtp_body\n</body>" ;
		if (stripos($smtp_body, '<html') === FALSE)
			$smtp_body = "<html>\n$smtp_body\n</html>" ;
	}
	if (stripos($headers['Content-Type'], 'utf-8') !== false) { // Let's ensure that the characters are in UTF-8
	    // Make sure the input is valid UTF-8
		if (!mb_check_encoding($smtp_body, 'UTF-8')) {
			$smtp_body = mb_convert_encoding($smtp_body, 'UTF-8', 'UTF-8, ISO-8859-1'); // Guessing that it is in the good old Windows charset
    	}
	}
	// Canonical CRLF line endings, and end with one (also needed for multipart bodies)
	$smtp_body = preg_replace('/\r\n|\r|\n/', "\r\n", $smtp_body);
	if (!str_ends_with($smtp_body, "\r\n")) {
		$smtp_body .= "\r\n";
	}
	if (!$is_multipart and !isset($headers['Content-Transfer-Encoding'])) { // Use quoted printable is no transfer encoding is set
		$headers['Content-Transfer-Encoding'] = 'quoted-printable' ;
		$smtp_body = quoted_printable_encode($smtp_body) ;
	}
	if ($smtp_info['debug']) {
			print("Debug information in smtp_mail()\n") ;
			print_r($headers) ;
			print("Enveloppe To: $smtp_to\n") ;
			print("End of debug information in smtp_mail()\n") ;
	}

	try {
		# $smtp_to an array or a string with comma separated recipients.
		$mail->send($smtp_to, $headers, $smtp_body);
	} 
	catch(Exception $e) {
		journalise(0, 'D', 'Cannot send mail') ;
  		journalise($originUserId ?? 0, 'E', "Cannot send mail to '$smtp_to': " . $e->getMessage() . '(' . $e->getCode() . ')');
		$mail = NULL ;
  		return False ;
	}
	journalise($userId ?? 0, "D", "Email sent to '$smtp_to' with subject: '$smtp_subject'") ;
	return True ;
}

// ISO 3166 country code of an IP address, '' when unknown (private addresses, no library, ...)
function ip_country_code(?string $ip): string {
	static $cache = [] ; // The journal repeats the same addresses a lot
	static $reader = null ; // One reader (opened once) for all the addresses of the request
	static $no_library_logged = false ;
	$ip = trim((string) $ip) ;
	if (isset($cache[$ip])) return $cache[$ip] ;
	$code = '' ;
	if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
		try {
			$mmdb = __DIR__ . '/data/GeoLite2-Country.mmdb' ;
			if (function_exists('geoip_country_code_by_name')) {
				$code = (string) @geoip_country_code_by_name($ip) ;
			} else {
				// Composer autoloader is not loaded by dbi.php: only do it when the MaxMind reader is installed
				if (!class_exists('GeoIp2\\Database\\Reader', false) and is_readable(__DIR__ . '/vendor/autoload.php'))
					require_once __DIR__ . '/vendor/autoload.php' ;
				if (class_exists('GeoIp2\\Database\\Reader') and is_readable($mmdb)) {
					$reader = $reader ?? new GeoIp2\Database\Reader($mmdb) ;
					$code = (string) $reader->country($ip)->country->isoCode ;
				} elseif (!$no_library_logged) { // Log it once per request, not once per address (this is called for each journal row)
					$no_library_logged = true ;
					error_log("No geolocation library or database (GeoIp2 + GeoLite2-Country.mmdb) available") ;
				}
			}
		} catch (Throwable $e) { // Address not in the database
			$code = '' ;
		}
	}
	return $cache[$ip] = (preg_match('/^[A-Z]{2}$/', $code)) ? $code : '' ;
}

// Flag emoji from the country code (two "regional indicator" characters)
function country_flag(string $code): string {
	if (!preg_match('/^[A-Z]{2}$/', $code)) return '' ;
	return '<span title="' . $code . '">' . mb_chr(0x1F1E6 + ord($code[0]) - 65) . mb_chr(0x1F1E6 + ord($code[1]) - 65) . '</span>';
}

function check_ad_markers() {
    // Exact marker names
    $markers = [ 'fbclid', 'gclid', 'wbraid', 'gbraid', 'dclid', 'msclkid', 'ttclid' ];
    // Prefix markers (any utm_* parameter)
    //$prefixes = [ 'utm_' ];
	$prefixes = [] ;

    foreach ( $_GET as $key => $value ) {
	    $is_marker = in_array( $key, $markers, true );
        if ( ! $is_marker ) {
            foreach ( $prefixes as $prefix ) {
                if ( strpos( $key, $prefix ) === 0 ) {
                    $is_marker = true;
                    break;
                }
            }
        }
        if ( ! $is_marker || is_array( $value ) ) {
            continue;
        }
        // Clean the values so they can't inject line breaks or huge strings into the log
        $clean_key   = preg_replace( '/[^a-z0-9_]/i', '', $key );
        $clean_value = substr( preg_replace( '/[\x00-\x1F\x7F]/', '', $value), 0, 200 );
        // journalise(0, "I", "Ad campaign marker $clean_key=$clean_value" );
		// When called from Wordpress, it seems that DB connection is lost...
		//return ;
		journalise(0, "I", "Ad campaign marker seen $clean_key=$clean_value") ;
    }
}

//Try to sanitize input
foreach($_REQUEST as $key=>$value)
        if (!is_array($_REQUEST[$key]))
		$_REQUEST[$key] = cleanInput($value) ;
	else
		foreach($_REQUEST[$key] as $sub_key => $sub_value)
			$_REQUEST[$key][$sub_key] = cleanInput($sub_value) ;
foreach($_GET as $key=>$value)
        if (!is_array($_GET[$key]))
		$_GET[$key] = cleanInput($value) ;
	else
		foreach($_GET[$key] as $sub_key => $sub_value)
			$_GET[$key][$sub_key] = cleanInput($sub_value) ;
foreach($_POST as $key=>$value)
        if (!is_array($_POST[$key]))
		$_POST[$key] = strip_tags($value) ;
	else
		foreach($_POST[$key] as $sub_key => $sub_value)
			$_POST[$key][$sub_key] = strip_tags($sub_value) ;

// Refresh session table & co, as long as this file is included (by Ajax requests or plain pages)
if ($userId > 0) {
	mysqli_query($mysqli_link, "UPDATE $table_users SET lastvisitDate = utc_timestamp() WHERE id = $userId") 
		or journalise($userId, 'E', "Cannot update $table_users: " . mysqli_error($mysqli_link)) ;
}
?>