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

/* Reference is https://tools.ietf.org/html/rfc5545
Charset is UTF-8
https://icalendar.org/validator.html
TODO
Should the organizer be the booker ?
The "charset" Content-Type parameter MUST be used in MIME transports
   to specify the charset being used. */


$eol = "\r\n" ;

// Escape a TEXT value (RFC 5545 section 3.3.11). This is also a security measure: booking comments, names, etc.
// are user-controlled and a raw CR/LF would allow to inject arbitrary properties (ATTENDEE, VALARM, ATTACH...) in the calendar.
function ics_escape(?string $s): string {
	$s = str_replace(["\r\n", "\r"], "\n", (string) $s) ;
	$s = preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/', '', $s) ?? '' ; // Control characters except the line feed
	return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\\;', '\\,', '\\n'], $s) ;
}

// Returns a quoted parameter value (e.g., for CN=), without any control character nor double quote
function ics_param(?string $s): string {
	return '"' . trim(preg_replace('/[\x00-\x1F\x7F"]+/', ' ', (string) $s)) . '"' ;
}

// Fold a content line to 75 octets maximum per RFC 5545 section 3.1 (CRLF followed by a space), never inside a UTF-8 character.
// Returns the folded line terminated by CRLF.
function ics_fold(string $line): string {
	$line = mb_scrub(rtrim($line, "\r\n"), 'UTF-8') ;
	$line = preg_replace('/[\x00-\x08\x0A-\x1F\x7F]/', '', $line) ?? '' ; // A raw line break would end the content line
	$out = '' ;
	$len = 0 ;
	foreach (mb_str_split($line, 1, 'UTF-8') as $char) {
		$char_len = strlen($char) ;
		if ($len + $char_len > 75) {
			$out .= "\r\n " ;
			$len = 1 ;
		}
		$out .= $char ;
		$len += $char_len ;
	}
	return $out . "\r\n" ;
}

// Emit a single/multiple line(s), the caller is responsible for the content (use emit_folded() for user-controlled values)
function emit($line) {
	global $content, $eol ;

	if (substr($line, -strlen($eol)) != $eol)
		$line .= $eol ;
	$content .= $line ;
}

// Emit a single content line, folded in pieces of at most 75 octets
function emit_folded($line) {
	global $content ;

	$content .= ics_fold($line) ;
}

// Kept for compatibility
function emit_long($line) {
	emit_folded($line) ;
}

function emit_header($headers) {
	global $eol, $test_mode, $favicon, $ical_name, $ical_organizer ;

	emit("BEGIN:VCALENDAR" . $eol .
		"PRODID:-//" . SITE_HOST . "//Fly-Reserve//FR" . $eol .
		"VERSION:2.0" . $eol .
		"CALSCALE:GREGORIAN" . $eol .
		"METHOD:PUBLISH" . $eol .
		"X-WR-CALNAME:" . ics_escape($ical_name . (($test_mode) ? ' test' : '')) . $eol .
		"X-WR-CALDESC:" . ics_escape($ical_name) . $eol .
		"IMAGE;VALUE=URI;DISPLAY=BADGE:$favicon" . $eol .
//		"X-WR-TIMEZONE:Europe/Brussels" . $eol .
	// If this iCalendar is being automatically published to a remote location at regular intervals,
	// this property SHOULD<33> be set to that interval with a minimum granularity of minutes.
	// X-PUBLISHED-TTL::PT15M for a 15- minute refresh
		$headers) ;
}

function emit_booking($booking) {
	global $eol, $default_timezone, $shared_secret, $mysqli_link, $ical_name, $ical_organizer, $table_users, $userId ;
	global $default_airport, $apt_latitude, $apt_longitude ;

	if (!$booking) {
		journalise($userId ?? 0, 'W', 'emit_booking has received an empty booking') ;
		return ;
	}
	$booking_id = intval($booking['r_id']) ;
	$date_flight_start = gmdate('Ymd\THis\Z', strtotime("$booking[r_start] $default_timezone")) ;
	$date_flight_end =   gmdate('Ymd\THis\Z', strtotime("$booking[r_stop] $default_timezone")) ;
	$date_time_booking = gmdate('Ymd\THis\Z', strtotime("$booking[r_date] $default_timezone")) ;
	$date_alert =        gmdate('Ymd\THis\Z', strtotime("$booking[alert] $default_timezone")) ;
	if ($booking['r_cancel_date'])
		$date_cancel = gmdate('Ymd\THis\Z', strtotime("$booking[r_cancel_date] $default_timezone")) ;
	$auth = md5($booking_id . $shared_secret) ;
	// The details are in the DESCRIPTION, the "\n" are line feeds that are escaped by ics_escape()
	$description = "Réservation du $booking[r_plane] du $booking[r_start] au $booking[r_stop].\nPilote: " . db2web($booking['full_name']) . ".\n" ;
	if ($booking['r_instructor'] > 0) {
		$result = mysqli_query($mysqli_link, "select name, email from $table_users where id = " . intval($booking['r_instructor']))
			or journalise($userId ?? 0, 'E', 'emit_booking: cannot fetch instructor: ' . mysqli_error($mysqli_link)) ;
		$instructor = mysqli_fetch_array($result) ;
		$description .= "Instructeur: " . db2web($instructor['name'] ?? '') . ".\n" ;
	}
	if ($booking['r_comment'] != '')
		$description .= "Commentaire: " . db2web($booking['r_comment']) . ".\n" ;

	emit("BEGIN:VEVENT" . $eol) ;
	emit("METHOD:PUBLISH" . $eol .
		"STATUS:CONFIRMED" . $eol .
		"X-MICROSOFT-CDO-BUSYSTATUS:BUSY" . $eol .
		"DTSTAMP:$date_time_booking" . $eol .
	    	"DTSTART:$date_flight_start" . $eol .
		"DTEND:$date_flight_end" . $eol .
		"ORGANIZER;CN=" . ics_param($ical_organizer) . ":mailto:info@spa-aviation.be" . $eol .
		"UID:booking-$booking_id@" . SITE_HOST . $eol) ;
	emit_folded('DESCRIPTION:' . ics_escape($description)) ;
	emit("SEQUENCE:" . intval($booking['r_sequence']) . $eol) ;
	emit_folded("URL:" . SITE_URL . "mobile_booking.php?id=$booking_id&auth=$auth") ;
	emit_folded("SUMMARY:" . ics_escape("Vol sur $booking[r_plane]")) ; // SUMMARY is the main visible thing in the calendar
	emit('TRANSP:OPAQUE' . $eol .
//		'CLASS:PRIVATE' . $eol .
		'X-MICROSOFT-CDO-ALLDAYEVENT:FALSE' . $eol .
		'X-MICROSOFT-CDO-IMPORTANCE:1' . $eol .
		'X-MICROSOFT-CDO-INTENDEDSTATUS:BUSY' . $eol .
		'X-MICROSOFT-DONOTFORWARDMEETING:FALSE' . $eol .
		'X-MICROSOFT-LOCATIONCITY:Spa' . $eol .
		'X-MICROSOFT-LOCATIONCOUNTRY:Belgium' . $eol .
		'X-MICROSOFT-LATITUDE:' . $apt_latitude . $eol .
		'X-MICROSOFT-LONGITUDE:' . $apt_longitude . $eol ) ;
	emit_folded('LOCATION:' . ics_escape($default_airport . ' airport')) ;
	emit_folded('X-MICROSOFT-LOCATIONDISPLAYNAME:' . ics_escape($default_airport . ' airport')) ;
// generate also an alarm one hour before, per RFC 5545 it MUST be included in the VEVENT
// it MUST also include ACTION & TRIGGER
	emit("BEGIN:VALARM" . $eol .
		"ACTION:DISPLAY" . $eol) ; // ACTION is mandatory... ACTION:DISPLAY MUST include a DESCRIPTION
	emit_folded("DESCRIPTION:" . ics_escape("REMINDER Vol sur $booking[r_plane]")) ;
	emit("TRIGGER;RELATED=START:-PT01H00M00S" . $eol .
		"X-WR-ALARMUID:alert-$booking_id@" . SITE_HOST . $eol .
		"UID:alert-$booking_id@" . SITE_HOST . $eol .
//		"TRIGGER:$date_alert" . $eol .
		"X-APPLE-DEFAULT-ALARM:TRUE" . $eol .
		"END:VALARM" . $eol);
// End of event
	emit("END:VEVENT" . $eol ) ;
}

function emit_agenda($event) {
	global $eol, $default_timezone, $mysqli_link, $ical_name, $ical_organizer ;

	$date_event_start = gmdate('Ymd\THis\Z', strtotime("$event[ag_start] $default_timezone")) ;
	$date_event_end = gmdate('Ymd\THis\Z', strtotime("$event[ag_end] $default_timezone")) ;
	$date_event_created = gmdate('Ymd\THis\Z', strtotime("$event[ag_date] $default_timezone")) ;
	$date_alert = gmdate('Ymd\THis\Z', strtotime("$event[alert] $default_timezone")) ;
	emit("BEGIN:VEVENT" . $eol) ;
	emit("METHOD:PUBLISH" . $eol .
		"STATUS:TENTATIVE" . $eol .
		"X-MICROSOFT-CDO-BUSYSTATUS:TENTATIVE" . $eol .
		"DTSTAMP:$date_event_created" . $eol .
		"DTSTART:$date_event_start" . $eol .
		"DTEND:$date_event_end" . $eol .
		"ORGANIZER;CN=" . ics_param($ical_organizer) . ":mailto:no-reply@spa-aviation.be" . $eol .
		"UID:event-" . intval($event['ag_id']) . "@" . SITE_HOST . $eol) ;
	emit_folded("SUMMARY:" . ics_escape(db2web($event['ag_summary']))) ;
	emit_folded("DESCRIPTION:" . ics_escape(db2web($event['ag_description']))) ;
	if ($event['ag_location'] != '')
		emit_folded("LOCATION:" . ics_escape(db2web($event['ag_location']))) ;
	emit("SEQUENCE:" . intval($event['ag_sequence']) . $eol) ;
	if ($event['ag_url'] != '')
		emit_folded("URL:$event[ag_url]") ;
	emit('TRANSP:OPAQUE' . $eol) ;
// End of event
	emit("END:VEVENT" . $eol ) ;
}

function emit_trailer() {
	global $eol ;

	emit("END:VCALENDAR" . $eol) ;
}
?>