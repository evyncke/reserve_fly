<?php
// TODO
// warn the bookers/pilots just before/after
// add pilot/booker's name in error messages...

/*
   Copyright 2013-2024 Eric Vyncke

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

$response = array() ;
$response['error'] = '' ; // Until now: no error :-)
$response['message'] = '' ; // Until now: no error :-)

// Parameter sanitization: same strict validation as in create_booking.php (helpers are in dbi.php)
$id = requestInt('id', 0) ;
if ($id <= 0) bookingFail("Missing parameter: id") ;
$auth = trim(requestString('auth')) ; // Token from the e-mail link, allows to cancel without being logged in
if ($auth != '' and !hash_equals(md5($id . $shared_secret), $auth)) {
	journalise($userId, "E", "Invalid cancellation code for booking $id") ;
	bookingFail("Le code n'est pas valide pour la réservation $id.") ;
}
$reason_raw = trim(requestString('reason')) ; // Not SQL-escaped, must be escaped (cleanHTML()) when displayed in HTML
$reason = mysqli_real_escape_string($mysqli_link, web2db($reason_raw)) ;

$response['id'] = $id ;

$result = mysqli_query($mysqli_link, "select * from $table_bookings where r_id = $id and r_cancel_date is null") ;
$booking = ($result) ? mysqli_fetch_array($result) : null ;
if (!$booking) {
	journalise($userId, "E", "Booking $id to cancel does not exist or is already cancelled: " . mysqli_error($mysqli_link)) ;
	bookingFail("Cette réservation, $id, n'existe pas ou est déjà annulée.") ;
}
$pilot_id = intval($booking['r_pilot']) ;
$instructor_id = $booking['r_instructor'] ;
$booking_type = intval($booking['r_type']) ;
$plane = $booking['r_plane'] ;
$booking_start = $booking['r_start'] ;
$booking_end = $booking['r_stop'] ;
$response['pilot_id'] = $pilot_id ;
$response['instructor_id'] = $instructor_id ;
$response['plane'] = $plane ;
$response['booking_start'] = $booking_start ;
$response['booking_end'] = $booking_end ;
if ($userId == 0 and $auth == '')
	$response['error'] .= "Vous devez être connecté pour annuler une réservation.<br/>" ;
elseif (!($userIsAdmin || $userIsMechanic || $userIsInstructor || ($auth != ''))) {
	if (($pilot_id != $userId) && ($booking['r_who'] != $userId))
		$response['error'] .= "Cette réservation, $id, ne peut pas être modifiée par vous ($userId), uniquement par le pilote $pilot_id ou l'instructeur/admin $booking[r_who]<br/>" ;
}

// Get information about pilot, booker and instructor (before the update; names and e-mail addresses come from the DB: make them safe)
$result = mysqli_query($mysqli_link, "select name, email from $table_users where id = $pilot_id") ;
$pilot = ($result) ? mysqli_fetch_array($result) : null ;
if (!$pilot) $pilot = ['name' => '', 'email' => ''] ;
$pilot['name'] = db2web($pilot['name']) ; // SQL DB is latin1 and the rest is in UTF-8
if (($auth != '') or ($pilot_id == $userId))
	$booker = $pilot ;
else {
	$result = mysqli_query($mysqli_link, "select name, email from $table_users where id = $userId") ;
	$booker = ($result) ? mysqli_fetch_array($result) : null ;
	if (!$booker) $booker = ['name' => '', 'email' => ''] ;
	$booker['name'] = db2web($booker['name']) ; // SQL DB is latin1 and the rest is in UTF-8
}
$instructor = ['name' => '', 'email' => ''] ;
if ($instructor_id) {
	$result = mysqli_query($mysqli_link, "select name, email from $table_users where id = " . intval($instructor_id)) ;
	$instructor_row = ($result) ? mysqli_fetch_array($result) : null ;
	if ($instructor_row) {
		$instructor = $instructor_row ;
		$instructor['name'] = db2web($instructor['name']) ; // SQL DB is latin1 and the rest is in UTF-8
	}
}
$pilot = safePerson($pilot) ;
$booker = safePerson($booker) ;
$instructor = safePerson($instructor) ;
$pilot_h = cleanHTML($pilot['name']) ;
$booker_h = cleanHTML($booker['name']) ;
$reason_h = cleanHTML($reason_raw) ;

if ($response['error'] == '') {
	$result = mysqli_query($mysqli_link, "update $table_bookings set r_cancel_date = sysdate(), r_cancel_reason = '$reason', 
		r_cancel_who = $userId, r_cancel_address = '" . getClientAddress() . "', r_sequence = r_sequence + 1 where r_id = $id") ;
	if ($result && mysqli_affected_rows($mysqli_link) == 1) {
		if ($booking_type == BOOKING_CUSTOMER) {
			mysqli_query($mysqli_link, "UPDATE $table_flights SET f_booking = NULL, f_date_linked = NULL WHERE f_booking = $id")
				or $response['error'] .= "Cannot delete customer booking: " . mysqli_error($mysqli_link) ;
		}
		$mime_preferences = array(
			"input-charset" => "UTF-8",
			"output-charset" => "UTF-8",
			"scheme" => "Q") ;
		if ($booking_type == BOOKING_MAINTENANCE) {
			$response['message'] = "La maintenance de $plane du $booking_start au $booking_end: est annulée" ;
			$email_subject =  "✈ Annulation de la mise en maintenance de $plane par $booker[name] [#$id]" ;
			$email_message = "<p>La maintenance du $booking_start au $booking_end sur le $plane " ;
			$email_message .= "est annulée.<br/>" ;
		} else {
			$response['message'] = "La réservation de $plane du $booking_start au $booking_end: est annulée" ;
			$email_subject = "✈ Annulation d'une réservation de $plane par $booker[name] pour $pilot[name]  [#$id]" ;
			$email_message = "<p>La réservation du $booking_start au $booking_end sur le $plane " ;
			$email_message .= "avec " . $pilot_h . " en pilote est annulée.<br/>\n" ;
		}
		$email_message .= "Cette opération a été effectuéz par " . $booker_h . ". \n" ;
		if ($reason) $email_message .= "La raison donnée est: <i>" . $reason_h . "</i>.\n" ;
		$email_message .= "</p>\n" ;
		if ($test_mode) $email_message .= "<hr><p><font color=red><B>Ceci est une version de test</b></font></p>\n" ;
		// Same sender and organizer as the invitation sent by create_booking.php, else the mail clients ignore the cancellation
		$invitation_sender = 'no-reply@spa-aviation.be' ;
		$email_header = "From: " . mail_mailbox($managerName, $invitation_sender) . "\r\n" ;
		if (!$test_mode) {
			$email_header .= "To: " . mail_mailbox($pilot['name'], $pilot['email']) . "\r\n" ;
			$recipients = array_filter([$pilot['email']]) ;
			if ($pilot_id != $userId and $booker['email'] != '' and !$userIsInstructor) { // Don't send warning to FI
				$email_header .= "Cc: " . mail_mailbox($booker['name'], $booker['email']) . "\r\n" ;
				$recipients[] = $booker['email'] ;
			}
			if (!$userIsInstructor and $booking['r_instructor'] and $instructor['email'] != '') { // Only warns FI when cancelled by the student
				$email_header .= "Cc: " . mail_mailbox($instructor['name'], $instructor['email']) . "\r\n" ;
				$recipients[] = $instructor['email'] ;
			}
			if ($booking_type == BOOKING_MAINTENANCE) {
				$email_header .= "Cc: $fleetName <$fleetEmail>\r\n" ;
				$recipients[] = $fleetEmail ;
			}
			if ($bccTo != '') {
				$recipients[] = $bccTo ;
			}
			$email_recipients = implode(', ', $recipients) ;
		}
		$email_header .= "X-Comment: reservation is $id\r\n" ;
		$email_header .= "References: <booking-$id@$smtp_localhost>\r\n" ;
		$email_header .= "In-Reply-To: <booking-$id@$smtp_localhost>\r\n" ;
		$email_header .= "Thread-Topic: Réservation " . SITE_SHORT_NAME . "#$id\r\n" ; 
		// The cancellation is also sent as a METHOD:CANCEL calendar (same UID and the incremented SEQUENCE as the invitation) so that
		// Outlook/Gmail remove the event from the calendar of the attendees (the pilot and the instructor, as in create_booking.php)
		require_once 'ics_utils.php' ;
		$cancel_attendees = [$pilot] ;
		if ($booking['r_instructor'] and isset($instructor)) $cancel_attendees[] = $instructor ;
		$cancel_attendees = array_values(array_filter($cancel_attendees, fn($attendee) => $attendee['email'] != '')) ;
		$result_ics = mysqli_query($mysqli_link, "SELECT *, u.name AS full_name, DATE_SUB(r_start, INTERVAL 1 HOUR) AS alert
			FROM $table_bookings b JOIN $table_users u ON b.r_pilot = u.id
			WHERE r_id = " . intval($id)) ; // Read again as r_sequence and r_cancel_date have just been updated
		$booking_ics = ($result_ics) ? mysqli_fetch_array($result_ics) : null ;
		if ($booking_ics and $cancel_attendees) {
			$content = '' ;
			emit_header('', 'CANCEL') ;
			emit_booking($booking_ics, $cancel_attendees, $invitation_sender, true) ;
			emit_trailer() ;
			// Outlook (e.g., IMAP/POP accounts) keeps the event and its reminder until the cancellation is processed
			$email_message .= "<p><small>Si la réservation reste dans votre calendrier, cliquez sur «&nbsp;Supprimer du calendrier&nbsp;» dans ce message.</small></p>\n" ;
			$mime = ics_mime_invitation($email_message, $content, "booking-$id-cancel.ics", 'CANCEL') ;
			$email_header .= "MIME-Version: 1.0\r\n" ;
			$email_header .= "Content-Type: " . $mime['Content-Type'] . "\r\n" ;
			$email_message = $mime['body'] ;
		} else
			$email_header .= "Content-Type: text/html; charset=UTF-8\r\n" ;
		if ($test_mode)
			smtp_mail("eric.vyncke@ulg.ac.be", $email_subject, $email_message, $email_header) ;
		else
			@smtp_mail($email_recipients, $email_subject, $email_message, $email_header) ;
		if ($booking_type == BOOKING_MAINTENANCE)
			journalise($userId, 'W', "Cancellation of maintenance #$id of $plane. $booking_start => $booking_end") ;
		else
			journalise($userId, 'W', "Cancellation of booking #$id of $plane done by $referer_name for $pilot[name] by $booker[name]. $booking_start => $booking_end. Reason: " . $reason_raw) ;
	} else
		$response['error'] .= "Un problème technique s'est produit, annulation non effectuée..." . mysqli_error($mysqli_link) . "<br/>" ;
}

// Let's send the data back
header('Content-type: application/json');
print(json_encode($response)) ;

if ($response['error'])
	journalise($userId, 'E', "Error ($response[error]) while $referer_name tried to cancel booking #$id of $plane done for $pilot[name] by $booker[name]. $booking_start => $booking_end") ;
else {
	// Warn by email the previous and next bookings if any
	$result = mysqli_query($mysqli_link, "select * from $table_bookings, $table_users
		where r_plane = '$plane' and r_cancel_date is null and r_start = '$booking_end' and (id = r_pilot or id = r_instructor)") 
		or die("Cannot fetch previous booking: " . mysqli_error($mysqli_link)) ;
	email_adjacent($result, $booking, $booker) ;
	$result = mysqli_query($mysqli_link, "select * from $table_bookings, $table_users
		where r_plane = '$plane' and r_cancel_date is null and r_stop = '$booking_start' and (id = r_pilot or id = r_instructor)") 
		or die("Cannot fetch previous booking: " . mysqli_error($mysqli_link)) ;
	email_adjacent($result, $booking, $booker) ;
}

function email_adjacent($result, $booking, $booker) {
	global $managerName, $userId, $smtp_localhost, $smtp_from ;

	$row = mysqli_fetch_array($result) ;
	if (!$row) return ;
	// No need to warn if next is the same
	if ($row['r_instructor'] == $booking['r_instructor']) return ;
	if ($row['r_pilot'] == $booking['r_pilot']) return ;
	$row['name'] = db2web($row['name']) ; // SQL DB is latin1 and the rest is in UTF-8
	$adjacent = safePerson($row) ;
	if ($adjacent['email'] == '') return ; // Nobody to warn
	$booker_h = cleanHTML($booker['name']) ;
	$id = $row['r_id'] ; // Get back the adjacent booking ID
	$email_header = "From: " . mail_mailbox($managerName, $smtp_from) . "\r\n" ;
	$email_header .= "To: " . mail_mailbox($adjacent['name'], $adjacent['email']) . "\r\n" ;
	$email_header .= "X-Comment: reservation is $id\r\n" ;
	$email_header .= "References: <booking-$id@$smtp_localhost>\r\n" ;
	$email_header .= "In-Reply-To: <booking-$id@$smtp_localhost>\r\n" ;
	$email_header .= "Thread-Topic: Réservation " . SITE_SHORT_NAME . "#$id\r\n" ; 
	$email_header .= "Content-Type: text/html; charset=UTF-8\r\n" ;
	$email_message = "<p>Bonjour,</p><p>Pour votre information, suite à une annulation d'une autre réservation par $booker_h, le $row[r_plane] 
		est maintenant disponible du $booking[r_start] au $booking[r_stop]. N'hésitez donc pas à étendre votre
		réservation.</p>" ;
	@smtp_mail($adjacent['email'], "$row[r_plane] est disponible du $booking[r_start] au $booking[r_stop]", $email_message, $email_header) ;
	journalise($userId, 'I', "Warning $adjacent[name] by email that booking can be extended") ;
}
?>
