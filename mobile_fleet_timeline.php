<?php
/*
   Copyright 2026 Bernard Penders (and ChatGPT) (and partly Eric Vyncke)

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
/** @var int $userId */
/** @var mysqli $mysqli_link */
/** @var bool $userIsAdmin */
/** @var bool $userIsInstructor */
/** @var bool $userIsBoardMember */
/** @var bool $userIsAdmin */
/** @var bool $userIsStudent */
/** @var bool $userIsPilot */
/** @var bool $userIsMechanic */
/** @var bool $userIsManualManager */
/** @var bool $userIsFlightManager */
/** @var bool $userIsFlightPilot */
/** @var bool $userIsAdministrator */
/** @var bool $userNoFlight */
/** @var string $userName  */
/** @var string $userFullName  */

require_once __DIR__ . '/dbi.php';
MustBeLoggedIn();
if (!($userIsAdmin || $userIsBoardMember || $userIsInstructor || $userIsMechanic)) {
    http_response_code(403);
    exit('Accès réservé aux responsables autorisés.');
}
if (! in_array($userId, [53, 62, 66, 306])) {
    http_response_code(403);
    exit('Accès réservé aux responsables autorisés.');
}

if ($userId != 62) journalise($userId, "I", "Use of pilotage flotte") ;
header('Cache-Control: private, no-store');
//$body_attributes='' ;
// The modification time in the URL defeats the 1-day browser cache set in .htaccess; the preload URL must be identical to the one in the page to be used
$fleet_js_version = filemtime(__DIR__ . '/js/mobile_fleet_timeline.js') ;
$fleet_css_version = filemtime(__DIR__ . '/css/mobile_fleet_timeline.css') ;
$additional_preload = '</' . SITE_PATH . '/js/mobile_fleet_timeline.js?v=' . $fleet_js_version . '>;rel=preload;as=script,</' . 
  SITE_PATH . '/css/mobile_fleet_timeline.css?v=' . $fleet_css_version . '>;rel=preload;as=style' ;
$header_postamble = '<link rel="stylesheet" href="css/mobile_fleet_timeline.css?v=' . $fleet_css_version . '">';
require_once __DIR__ . '/mobile_header5.php';
?>
<main id="pf-root" class="container-fluid pf-root" data-api="mobile_fleet_timeline_data.php">
  <header>
    <div><h2>Pilotage flotte <button id="pf-print" type="button" class="btn btn-link text-reset p-0 ms-2 align-baseline" title="Imprimer / PDF" aria-label="Imprimer / PDF"><i class="bi bi-printer"></i></button></h2><p>Calendrier, carnets et maintenance · prototype en lecture seule</p></div>
  </header>
  <div class="pf-controls">
    <label>Exercice <select id="pf-year" class="form-select form-select-sm"></select></label>
    <button type="button" data-view="year" class="btn btn-outline-primary active">Année</button>
    <button type="button" data-view="quarter" class="btn btn-outline-primary">Trimestre</button>
    <button type="button" data-view="month" class="btn btn-outline-primary">Mois</button>
    <select id="pf-period" class="form-select form-select-sm" aria-label="Période" hidden></select>
    <label><input id="pf-gaps" type="checkbox" checked> Absences ≥ 14 j</label>
    <button id="pf-refresh" type="button" class="btn btn-outline-primary"><i class="bi bi-arrow-clockwise"></i> Actualiser</button>
    <button id="pf-new" type="button" class="btn btn-outline-primary" hidden>＋ Simulation</button>
  </div>
  <p id="pf-state" role="status" class="pf-small"></p>
  <div class="pf-legend" id="pf-legend"></div>
  <div class="pf-scroll"><div id="pf-grid" class="pf-grid"></div></div>
  <p class="pf-small" id="pf-note"></p>
  <section id="pf-detail" aria-live="polite"></section>
</main>
<script src="js/mobile_fleet_timeline.js?v=<?=$fleet_js_version?>" defer></script>
</body>
</html>
