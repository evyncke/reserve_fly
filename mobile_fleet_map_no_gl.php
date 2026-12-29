<?php
/*
   Copyright 2021-2026 Eric Vyncke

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
/** @var string $favicon */

require_once "dbi.php" ;

if ($userId == 0 and !isset($_REQUEST['kiosk'])) {
	header("Location: " . SITE_URL . "mobile_login.php?cb=" . urlencode($_SERVER['SCRIPT_NAME'] . '?' . $_SERVER['QUERY_STRING']) , TRUE, 307) ;
	exit ;
}

if ($userId != 62 and ! isset($_REQUEST['kiosk'])) journalise($userId, 'I', "Fleet map displayed") ;

$latest = (isset($_REQUEST['latest'])) ? '?latest=y' : '' ;
$zoom_level = 11 ;

$header_postamble = "
<link rel='stylesheet' href='https://unpkg.com/leaflet@1.9.4/dist/leaflet.css' />
<script type='text/javascript' src='https://unpkg.com/leaflet@1.9.4/dist/leaflet.js'></script>
<script type='text/javascript' src='https://cdn.jsdelivr.net/npm/leaflet-rotatedmarker@0.2.0/leaflet.rotatedMarker.min.js'></script>
<script type='text/javascript' src='js/fleet_map_no_gl.js?v=" . filemtime(__DIR__ . '/js/fleet_map_no_gl.js') . "'></script>
" ;
$body_attributes = "onload=\"init();initFleet($apt_longitude, $apt_latitude, '$mapbox_token', $zoom_level, 'get_tracks.php$latest');\"" ;

require_once 'mobile_header5.php' ;
?> 
<div class="container-fluid">

<div class="page-header">
<h2><?=($latest)? "Dernières positions connues de nos avions" :"Vols de nos avions ces dernières 24 heures"?></h2>
</div> <!-- row -->

<div class="row">
<div id='mapContainer' style='position: relative;'>
	<div id='map' style='width: 100%; height: 800px;'></div>
<?php
if (! $latest) {
?>
	<div id='flightLegend' style='display: block; position: relative; right: 5px; margin: 0px auto; padding: 10px; text-align: left; opacity: 0.8;'></div>
<?php
}
?>
</div> <!-- mapContainer -->

<div id='flightInfo' style='display: none; position: absolute; margin: 0px auto; padding: 10px; text-align: left; opacity: 0.7;'></div>

</div><!-- row -->

</div> <!-- container-->

</body>
</html>