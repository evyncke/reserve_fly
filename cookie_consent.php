<?php
/*
   Copyright 2026 Eric Vyncke & Claude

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

// Records the choice of the user about the optional cookies (Matomo): cookie 'rapcs_consent', $table_person for a member and the journal.
// POST choice=accept|refuse ; answers in JSON.

require_once __DIR__ . '/dbi.php' ;

header('Content-Type: application/json; charset=utf-8') ;
header('Cache-Control: no-store') ;

function cookie_consent_answer(int $status, array $body): void {
	http_response_code($status) ;
	print(json_encode($body)) ;
	exit ;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST')
	cookie_consent_answer(405, ['ok' => false, 'error' => 'POST only']) ;
// Same origin only (a foreign page must not be able to change the choice of a visitor)
$origin = $_SERVER['HTTP_ORIGIN'] ?? '' ;
if ($origin !== '') {
	$origin_host = parse_url($origin, PHP_URL_HOST) ;
	$my_host = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '') ;
	if (! is_string($origin_host) or strcasecmp($origin_host, $my_host) !== 0)
		cookie_consent_answer(403, ['ok' => false, 'error' => 'Forbidden']) ;
}
$choice = $_POST['choice'] ?? '' ;
if (! is_string($choice) or ! in_array($choice, ['accept', 'refuse'], true))
	cookie_consent_answer(400, ['ok' => false, 'error' => 'Invalid choice']) ;

$analytics = ($choice === 'accept') ? 1 : 0 ;
$now = time() ;
cookie_consent_set_cookie($analytics, $now) ;
$stored = ($userId > 0) ? cookie_consent_save_to_db((int) $userId, $analytics, $now) : false ;
// The journal records the date, the address and the user: proof of the consent (or of its refusal/withdrawal)
journalise((int) $userId, 'I', 'Cookie consent: analytics=' . ($analytics ? 'accepted' : 'refused') .
	', version=' . COOKIE_CONSENT_VERSION . (($userId > 0) ? ($stored ? ', stored in profile' : ', NOT stored in profile') : ', visitor not logged in')) ;
cookie_consent_answer(200, ['ok' => true, 'analytics' => $analytics]) ;
?>