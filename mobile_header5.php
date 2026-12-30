<?php
/*
   Copyright 2013-2026 Eric Vyncke, Patrick Reginster & Claude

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
/** @var array $runways_qfu */

ob_start("ob_gzhandler");

// Cache-busting: '?v=<file modification time>' so that browsers always load the current version
// The very same URL must be used in the preload header and in the HTML element, else the preload is wasted
function header_asset_version(string $relativePath): string {
  $mtime = @filemtime(__DIR__ . '/' . $relativePath) ;
  return $mtime ? '?v=' . $mtime : '' ;
}
$v_mobile_js = header_asset_version('js/mobile.js') ;
$v_members_js = header_asset_version('data/members.js') ;
$v_planes_js = header_asset_version('data/planes.js') ;
$v_swiped_js = header_asset_version('js/swiped-events.js') ;
$v_logo_white = header_asset_version('../logo_rapcs_256x256_white.png') ;
$v_cookie_js = header_asset_version('js/cookie_consent.js') ;

if (!isset($additional_preload))
  $additional_preload = '' ;
elseif (! str_starts_with($additional_preload, ',')) // Ensure it starts with a comma
  $additional_preload = ',' . $additional_preload ; 

if (isset($need_swiped_events) and $need_swiped_events) {
    $additional_preload .= ',</' . SITE_PATH . '/js/swiped-events.js' . $v_swiped_js . '>;rel=preload;as=script' ;
}

# HTTP/2 push of some JS scripts via header()
header('Link: </' . SITE_PATH . '/js/mobile.js' . $v_mobile_js . '>;rel=preload;as=script,' . 
  '</'. SITE_PATH . '/data/members.js' . $v_members_js . '>;rel=preload;as=script,' . 
  '</' . SITE_PATH . '/data/planes.js' . $v_planes_js . '>;rel=preload;as=script,' .
  '</logo_rapcs_256x256_white.png' . $v_logo_white . '>;rel=preload;as=image' . 
  $additional_preload) ;

# Handle the toggle between dark/light themes
if (isset($_GET['theme']) and $_GET['theme'] != '') {
  $theme = $_GET['theme'] ;
  if (! in_array($theme, ['light', 'dark'], true)) $theme = 'light' ;
  journalise($userId, "D", "Switching to theme $theme") ;
} else
  $theme = (isset($_COOKIE['theme']) and in_array($_COOKIE['theme'], ['light', 'dark'], true)) ? $_COOKIE['theme'] : 'light' ;
setcookie('theme', $theme, time()+60*60*24*30, '/', SITE_HOST, true) ;

# Check the value of user
if (isset($_REQUEST['user']) and $_REQUEST['user'] != '') {
  $_REQUEST['user'] = intval($_REQUEST['user']) ;
} 

$today_month = date('m') ;
$today_day = date('d') ;

$base_url = cleanHTML('https://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . '/') ; // Both come from the request: escaped as $base_url is only printed into HTML attributes

$christmas_theme = ( ! isset($_REQUEST['kiosk']) and (($today_month == '12' && $today_day >= '20') || ($today_month == '01' && $today_day <= '02'))) ;
if($userId==66) $christmas_theme=false;

?><!DOCTYPE html>
<html lang="fr" data-bs-theme="<?=$theme?>">
<head>
<meta http-equiv="content-type" content="text/html; charset=utf-8"/>
<meta charset="utf-8">
<!-- Facebook Open graph data -->
<meta property="og:url"           content="<?= SITE_URL ?>mobile.php" />
<meta property="og:type"          content="website" />
<meta property="og:title"         content="<?=  SITE_LONG_NAME ?>" />
<meta property="og:description"   content="Page réservée aux membres <?= SITE_SHORT_NAME ?>" />
<meta property="og:image"         content="https://<?= SITE_HOST ?>/logo_rapcs_256x256.png" />
<meta property="og:image:width"	  content="256" />
<meta property="og:image:height"  content="256" />
<meta property="og:image:type"    content="image/png" />

<meta name="viewport" content="width=device-width, initial-scale=1">
<!-- http://www.alsacreations.com/article/lire/1490-comprendre-le-viewport-dans-le-web-mobile.html -->
<link href="<?=$favicon?>" rel="shortcut icon" type="image/vnd.microsoft.icon" />
<link rel="apple-touch-icon" sizes="32x32" href="<?=$favicon?>">
<link rel="manifest" href="<?= SITE_URL ?>manifest.webmanifest">
<title>Mobile <?= SITE_SHORT_NAME ?> ASBL</title>

<!-- Using latest bootstrap 5 -->
<!-- Latest compiled and minified CSS add media="screen" would reserve it only for screen and not printers -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Latest compiled JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- Glyphicon equivalent -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

<?php
if ($christmas_theme) {
?>
<!-- Christmas theme -->
<link rel="stylesheet" href="css/mobile_christmas.css">
<?php
} // $christmas theme
if (isset($need_swiped_events) and $need_swiped_events) {
?>
<!-- Allow the swipe events on phones & tablets -->
<!-- only be loaded when required -->
<script src="js/swiped-events.js<?= $v_swiped_js ?>" defer></script>
<script>
  var swipeMinWidth = 0 ; // Default Minimum width to activate swipe events, i.e., by default always
</script>
<?php
} // $need_swiped_events
if (isset($need_swiped_events) and is_numeric($need_swiped_events)) {
?>
<script>
  swipeMinWidth = <?=$need_swiped_events?> ; // Minimum width to activate swipe events
</script>
<?php
} /// $need_swiped_events is numeric
?>  
<script>
var
		runwaysQFU = [ <?php print(implode(', ', $runways_qfu)) ; ?> ],
    siteURL = '<?= SITE_URL ?>',
    siteHost = '<?= SITE_HOST ?>',
    sitePath = '<?= SITE_PATH ?>',
		nowTimestamp = <?=time()?>,
		utcOffset = Number(<?=date('Z')/3600?>),
		userId = <?=$userId?>,
		selectedUserId = <?=(isset($_REQUEST['user']) and $_REQUEST['user'] != '' and ctype_digit($_REQUEST['user'])) ? intval($_REQUEST['user']) : $userId?>,
		userName = <?=json_encode($userName)?>,
		userFullName = <?=json_encode($userFullName)?>,
		userIsPilot = <?= ($userIsPilot) ? 'true' : 'false' ?>,
		userIsInstructor = <?= ($userIsInstructor) ? 'true' : 'false' ?>,
		userIsAdmin = <?= ($userIsAdmin) ? 'true' : 'false' ?>,
		userIsBoardMember = <?= ($userIsBoardMember) ? 'true' : 'false' ?>,
		userIsMechanic = <?=($userIsMechanic)? 'true' : 'false'?>,
		userIsStudent = <?=($userIsStudent)? 'true' : 'false'?>,
		userIsNoFlight = <?=($userNoFlight)? 'true' : 'false'?> ,
		bookingTypePilot = <?= BOOKING_PILOT?>,
		bookingTypeInstructor = <?= BOOKING_INSTRUCTOR?>,
		bookingTypeAdmin = <?= BOOKING_ADMIN?>,
		bookingTypeMaintenance = <?= BOOKING_MAINTENANCE ?>,
		bookingTypeCustomer = <?= BOOKING_CUSTOMER ?> ,
		bookingTypeOnHold = <?= BOOKING_ON_HOLD ?> ;

function pilotSelectChanged() {
        window.location.href = '<?=$_SERVER['SCRIPT_NAME']?>?user=' + document.getElementById('pilotSelect').value + 
			'<?= ((isset($_REQUEST['previous'])) ? '&previous' : '')?>' ;
}
</script>
<script src="js/mobile.js<?= $v_mobile_js ?>"></script>
<script src="data/planes.js<?= $v_planes_js ?>"></script>
<script src="data/members.js<?= $v_members_js ?>"></script> <!-- TODO load only if pilotSelect is active -->
<?php
// Consent to the optional cookies (Matomo): null = the user must be asked; no banner and no analytics in kiosk mode
$cookie_consent = isset($_REQUEST['kiosk']) ? null : cookie_consent_state() ;
if (!isset($_REQUEST['kiosk'])) {
?>
<script src="js/cookie_consent.js<?= $v_cookie_js ?>" defer></script>
<?php
}
if (!isset($_REQUEST['kiosk']) and $cookie_consent !== null and $cookie_consent['analytics'] === 1) { // No matomo analytics in kiosk mode nor without the consent of the user
?>
<!-- Matomo -->
<script type="text/javascript">
  var _paq = window._paq = window._paq || [];
<?php
// If user is logged-in then call 'setUserId'
// $userId variable must be set by the server when the user has successfully authenticated to your app.
	if (isset($userId) and $userId > 0) {
     print("  _paq.push(['setUserId', " . json_encode($userName) . "]);\n");
}
?>
  /* tracker methods like "setCustomDimension" should be called before "trackPageView" */
  _paq.push(["setDocumentTitle", document.domain + "/" + document.title]);
/*  _paq.push(["setCookieDomain", "*.spa-aviation.be"]); */
  _paq.push(["setCookieDomain", document.domain]);
  _paq.push(["setDomains", ["*.spa-aviation.be","*.ebsp.be","*.m.ebsp.be","*.m.spa-aviation.be","*.resa.spa-aviation.be","*.spa-aviation.ovh"]]);
  _paq.push(['enableHeartBeatTimer']);
  _paq.push(['setCustomVariable', 1, "userID", <?=$userId?>, "visit"]);
  _paq.push(['trackPageView']);
  _paq.push(['enableLinkTracking']);
  (function() {
    var u="//spa-aviation.be/matomo/";
    _paq.push(['setTrackerUrl', u+'matomo.php']);
    _paq.push(['setSiteId', '2']);
    var d=document, g=d.createElement('script'), s=d.getElementsByTagName('script')[0];
    g.type='text/javascript'; g.async=true; g.src=u+'matomo.js'; s.parentNode.insertBefore(g,s);
  })();
</script>
<!-- End Matomo Code -->
<?php
 } // No matomo code if in kiosk mode or without consent
?>
<?php  // Output any page specific header
if (isset($header_postamble))
	print($header_postamble) ;
	
$body_attributes = (isset($body_attributes)) ? $body_attributes : 'onload="init();"' ; 
?>
</head>
<body <?=$body_attributes?>>
<?php
if (isset($_REQUEST['user']) and ($_REQUEST['user'] != '') and (ctype_digit($_REQUEST['user']))) // Let's try to keep this value
  print("<input type=\"hidden\" name=\"user\" value=\"$_REQUEST[user]\">\n") ;
// Add a black overlay box on the top to mimick a screen saving when airport is closed to save power
  if (isset($_REQUEST['kiosk'])) {
    if (time() <= airport_opening_local_time(date('Y'), date('n'), date('j')) or airport_closing_local_time(date('Y'), date('n'), date('j')) <= time()) {
      print('<div style="background: black; position: absolute; top: 0px; bottom: 0px; left: 0px; right: 0px; height: 100vh; width: 100vw; z-index: 99;"></div>') ;
      $_REQUEST['kiosk'] = 'powersave' ;
    } else 
      $_REQUEST['kiosk'] = 'display active' ;
}
?>
<div class="d-none d-print-block"><!-- Show a header on printed documents TODO use js to have the current print date and not the first display date-->
<div class="row"> 
<div class="col-sm-3">
    <img class="img-fluid" src="https://<?= SITE_HOST ?>/logo_rapcs_256x256.png">
  </div><!-- col -->
  <div class="col-sm-9">
    <h2>Royal Aéro Para Club de Spa ASBL</h2>
    <p class="fw-light">N° entreprise: BE 0406 620 535  E-mail: info@spa-aviation.be<br/>
      Aérodrome de la Spa-La Sauvenière (ICAO: EBSP)<br/>
      Rue de la Sauvenière, 122<br/>
      B-4900 SPA</p>
    <p class="fw-light">This page was printed by <?="$userFullName ($userName)"?> on <?=date('l jS \o\f F Y')?>.</p>
    <p class="fw-light">URL: <?=cleanHTML("https://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]")?></p>
  </div><!-- col -->
  <hr/>
</div><!-- row -->
</div><!-- print only -->
<?php
if ($christmas_theme and strpos($_SERVER['SCRIPT_NAME'], 'mobile_webcam') === false and strpos($_SERVER['SCRIPT_NAME'], 'mobile_streaming') === false) {
?>
<!-- Christmas theme to be removed outside of season of course -->
<div class="snowflakes" aria-hidden="true">
		<div class="snowflake">
			❅
		</div>
		<div class="snowflake">
			❆
		</div>
		<div class="snowflake">
			❅
		</div>
		<div class="snowflake">
			❆
		</div>
		<div class="snowflake">
			❅
		</div>
		<div class="snowflake">
			❆
		</div>
		<div class="snowflake">
			❅
		</div>
		<div class="snowflake">
			❆
		</div>
		<div class="snowflake">
			❅
		</div>
		<div class="snowflake">
			❆
		</div>
		<div class="snowflake">
			❅
		</div>
		<div class="snowflake">
			❆
		</div>
	</div>
<!-- end of Christmas theme -->
<?php
} // $christmas theme
?>
<nav class="navbar navbar-expand-lg text-bg-success d-print-none" id="navBarId"><!-- do not print the menu... 
   TODO:  add 'fixed-top' w/o destroying the layout, e.g., do not eat METAR box -->
  <div class="container-fluid">
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target=".multi-collapse">
        <i class="navbar-toggler-icon"></i>
      </button>
      <!-- below in the <a the navbar-collapse widen the space by adding right margin !!! -->
      <a class="navbar-brand multi-collapse collapse navbar-collapse" href="https://www.spa-aviation.be" style="max-width: 40px;">
        <img src="/logo_rapcs_256x256_white.png<?= $v_logo_white ?>" width="24px" height="24px">
        <?= SITE_ICON ?>
      </a>
      <ul class="navbar-nav multi-collapse collapse navbar-collapse"><!-- nav-bar left with most of the dropdown -->
        <li class="nav-item me-auto me-md-0">
          <a class="nav-link text-white" href="mobile_welcome.php">Home</a>
        </li> <!-- dropdown Home-->
<?php
if ($userIsAdmin or $userIsInstructor or $userIsBoardMember) {
?>
  <li class="nav-item dropdown me-auto me-md-0">
    <a class="nav-link dropdown-toggle text-warning" href="#" role="button" data-bs-toggle="dropdown">Administration</a>
    <ul class="dropdown-menu">
      <li><h6 class="dropdown-header">Réservé aux administrateurs/comptables</h6></li>
      <li><a class="dropdown-item" href="mobile_journal.php">Journal système</a></li>
      <li><a class="dropdown-item" href="gestionMembres.php">Gestion membres</a></li>
      <li><a class="dropdown-item" href="odoo_inscription.php">Introduction d'un nouveau membre</a></li>
      <li><a class="dropdown-item" href="mobile_members_map.php">Localisation de nos membres</a></li>
      <li><a class="dropdown-item" href="mobile_email_lists.php">Adresses emails des membres</a></li>
      <li><a class="dropdown-item" href="mobile_members_list.php">Listes spécifiques des membres</a></li>
      <li><a class="dropdown-item" href="mobile_tilea.php">Taxe TILEA</a></li>
      <li><a class="dropdown-item" href="flight_home.php">Vols découvertes <i class="bi bi-box-arrow-up-right"></i></a></li>
      <li><a class="dropdown-item" href="/matomo/index.php?module=ResaLogin" target="_blank" >Statistiques Matomo <i class="bi bi-box-arrow-up-right"></i></a></li>
      <li><a class="dropdown-item" href="http://old.spa-aviation.be" target="_blank" rel="noopener noreferrer">Ancien site <i class="bi bi-box-arrow-up-right"></i></a></li>
<?php
  if ($userId == 62 or $userId == 66 or $userId == 46) { // IT Speciaslits
?>
      <li><hr class="dropdown-divider"/></li>
      <li><h6 class="dropdown-header">Réservé aux gars IT</h6></li>
      <li><a class="dropdown-item" href="check_hacks.php">Info piratage éventuel</a></li>
      <li><a class="dropdown-item" href="mobile_admin_export.php">Export de la base de données</a></li>
      <li><a class="dropdown-item" href="mobile_admin_import.php">Import de la base de données</a></li>
      <li><a class="dropdown-item" href="mobile_admin_phpinfo.php">PHP info</a></li>
      <li><a class="dropdown-item" href="mobile_test_email.php">Test envoi email</a></li>
      <li><a class="dropdown-item" href="http://kiosk.spa-aviation.be:8001/screenshot.png">Kiosque screenshot</a></li>
      <!-- <li><a class="dropdown-item" href="mobile_admin_sql.php">Exécution SQL</a></li> -->

<?php
  } // IT Specialists
?>    
    </ul>
    </li> <!-- dropdown administration-->

<?php
  if ($userIsBoardMember or $userId == 92 or $userId == 348 or $userId == 306) { // Odoo users
?>
  <li class="nav-item dropdown me-auto me-md-0">
    <a class="nav-link dropdown-toggle text-warning" href="#" role="button" data-bs-toggle="dropdown">Compta</a>
    <ul class="dropdown-menu">
      <li><h6 class="dropdown-header">Intégration Odoo</h6></li>
      <li><a class="dropdown-item" href="https://<?=$odoo_host?>/">Connexion au site Odoo <i class="bi bi-box-arrow-up-right"></i></a></li>
      <li><a class="dropdown-item" href="odoo_customers.php">Liaison membres<->clients Odoo</a></li>
      <li><a class="dropdown-item" href="odoo_company.php">Sociétés des membres</a></li>
      <li><a class="dropdown-item" href="odoo_gen_invoices.php">Génération des factures vols membres</a></li>
      <li><a class="dropdown-item" href="odoo_gen_membership.php">Cotisations des membres</a></li>
      <li><a class="dropdown-item" href="odoo_checkboncadeau.php">Bons cadeaux payés</a></li>
      <li><h6 class="dropdown-header">Réservé aux gars IT</h6></li>
      <li><a class="dropdown-item fst-italic" href="odoo_model.php">Exploration des modèles</a></li>
      <li><a class="dropdown-item" href="odoo_config.php">Configuration (choix DB)</a></li>
    </ul>
  </li> <!-- dropdown compta-->
<?php    
  }// Odoo users
?> 
<?php
} // $userIsAdmin or $userIsInstructor or $userIsBoardMember
if ($userIsAdmin or $userIsInstructor or $userIsBoardMember) {
?>
  <li class="nav-item dropdown me-auto me-md-0">
    <a class="nav-link dropdown-toggle text-warning" href="#" role="button" data-bs-toggle="dropdown">École</a>
    <ul class="dropdown-menu">
      <li><h6 class="dropdown-header">Réservé aux FIs & admins</h6></li>
      <li><a class="dropdown-item" href="dto.students.php">Liste des élèves</a></li>
      <li><a class="dropdown-item" href="dto.students_previous.php">Liste des anciens élèves</a></li>
      <li><a class="dropdown-item" href="dto.exercices.php">Liste des exercices</a></li>
      <li><a class="dropdown-item" href="dto.safetyday.php">Participation au Safety Day</a></li>
      <li><hr class="dropdown-divider"/></li>
      <li><a class="dropdown-item" href="dto.pilots.php">Liste des pilotes</a></li>
<?php
  if ($userIsInstructor) {
?>
      <li><hr class="dropdown-divider"/></li>
      <li><h6 class="dropdown-header">Réservé aux FIs</h6></li>
      <li><a class="dropdown-item fst-italic" href="dto.students.php?fi=<?=$userId?>">Mes élèves</a></li>
      <li><a class="dropdown-item fst-italic" href="dto.flights.php?fi=<?=$userId?>">Mes derniers vols</a></li>
<?php
}
?>
    </ul>
  </li> <!-- dropdown Ecole-->
<?php
}

if ($userIsFlightManager || $userIsFlightPilot || $userIsInstructor || $userIsBoardMember) {
?>
  <li class="nav-item dropdown me-auto me-md-0"> <!-- dropdown vol IF/INI -->
    <a class="nav-link dropdown-toggle text-warning" href="#" role="button" data-bs-toggle="dropdown">Vols IF/INIT</a>
    <ul class="dropdown-menu">
    <li><h6 class="dropdown-header">Réservé aux pilotes vols IF/INIT</h6></li>
    <li><a class="dropdown-item" href="flight_list.php?completed=false">Menus Vol IF/INIT</a></li>
    <li><a class="dropdown-item" href="flight_list.php?completed=false">Vols prévus</a></li>
    <li><a class="dropdown-item" href="https://1drv.ms/x/c/73f33d534cbe15a0/IQBlgaCC_BVWRpkyNHbASYcvAQ3-d5xOuQ8R5TxUvYeqL0c?e=Q28nGb" target="_blank" rel="noopener noreferrer">Planning Vols IF <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a></li>
    <li><a class="dropdown-item" href="https://1drv.ms/x/c/73f33d534cbe15a0/IQCgFb5MUz3zIIBz3mkAAAAAAfdhUQTfOQarOpmG73a6NIM?e=BlrYk5" target="_blank" rel="noopener noreferrer">Membres invités DHF <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a></li> 
<?php
if ($userIsFlightManager || $userIsInstructor || $userIsBoardMember) {
 ?>
    <li><h6 class="dropdown-header">Réservé aux pilotes vols INIT</h6></li>
    <!--Fichier onedrive dans Vols_INI_IF_SHARED Panning_Vols_INIT.xlsx-->
    <li><a class="dropdown-item" href="https://1drv.ms/x/c/73f33d534cbe15a0/IQCgFb5MUz3zIIBzmVgAAAAAAc9yRjPJoW-oJJTozJGxBTI?e=bqbtMk" target="_blank" rel="noopener noreferrer">Planning vols INIT <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a></li> 
<?php
}
?>
<?php
if ($userIsFlightManager ||  $userIsBoardMember) {
 ?>
    <li><h6 class="dropdown-header">Réservé aux administrateurs</h6></li>
    <li><a class="dropdown-item" href="flight_create.php">Nouveau vol IF/INIT</a></li>
    <li><a class="dropdown-item" href="odoo_checkboncadeau.php">Bons cadeaux payés</a></li>
    <li><a class="dropdown-item" href="if_init_folio.php">Folio vols IF-INIT</a></li>
    <li><a class="dropdown-item" href="flight_bon_management.php">Désactiver bons</a></li>
    <li><a class="dropdown-item" href="flight_odoo.php">Export des bons vers Odoo</a></li>
    <li><a class="dropdown-item" href="flight_stats.php">Statistiques mensuelles</a></li>
<?php
}
?>
    <li><a class="dropdown-item" href="https://www.tripadvisor.fr/Attraction_Review-g230026-d26689532-Reviews-Spa_Aviation-Spa_Liege_Province_The_Ardennes_Wallonia.html"><img src="https://static.tacdn.com/img2/brand_refresh/Tripadvisor_lockup_horizontal_secondary_registered.svg" height="15px"> &boxbox;</a></li>
   </ul>
  </li> <!-- dropdown vols IF/INIT-->
<?php  
}
?>
        <li class="nav-item dropdown me-auto me-md-0">
          <a class="nav-link dropdown-toggle text-white" href="#" role="button" data-bs-toggle="dropdown">Réservations</a>
          <ul class="dropdown-menu">
<?php
if ($userId > 0) {
?>
            <li><a class="dropdown-item" href="mobile_reservation.php"><i class="bi bi-display"></i> Toutes les réservations (calendrier)</a></li>
            <li><a class="dropdown-item" href="mobile_today.php">&#128241; Toutes les réservations par heure (smartphone)</a></li>
            <li><a class="dropdown-item" href="mobile_resa_by_plane.php"><i class="bi bi-airplane"></i> Toutes les réservations par avion (smartphone)</a></li>
            <li><a class="dropdown-item" href="mobile.php"><i class="bi bi-file-person-fill"></i> Mes réservations</a></li>
            <li><a class="dropdown-item" href="mobile_book.php"><i class="bi bi-plus-square-fill"></i> Nouvelle réservation</a></li>
            <li><a class="dropdown-item" href="webcal://<?=SITE_HOST?>/<?=SITE_PATH?>/ics.php?user=<?=$userId?>&auth=<?=md5($userId . $shared_secret)?>"><i class="bi bi-calendar3"></i> lier à mon calendrier (iCal)</a></li>
<?php
}
?>
            <li><a class="dropdown-item" href="mobile_top.php"><i class="bi bi-award-fill"></i> Top-10 des vols</a></li>
          </ul>
        </li>
        <li class="nav-item dropdown me-auto me-md-0">
          <a class="nav-link dropdown-toggle text-white" href="#" role="button" data-bs-toggle="dropdown">Avions</a>
          <ul class="dropdown-menu" id="planesDropdown">
            <li><a class="dropdown-item" href="mobile_wnb.php">Masse et centrage</a></li>
            <li><a class="dropdown-item" href="mobile_performance.php">Performances</a></li>
<?php
  if ($userId == 66) { // Glider menus
?>
           <li><a class="dropdown-item fst-italic" href="mobile_planeur.php">Glider</a></li>
<?php
}
?>
<?php
if ($userIsAdmin or $userIsInstructor or $userIsBoardMember) {
?>
          <li><h6 class="dropdown-header">Disponible pour les FIs et administrateurs</h6></li>
<?php
if (in_array($userId, [53, 62, 66, 306])) {
?>
          <li><a class="dropdown-item text-warning fst-italic" href="mobile_fleet_timeline.php">Pilotage de la flotte&nbsp;(accès retreint)</a></li>
<?php
}
?>
          <li><a class="dropdown-item text-warning fst-italic" href="mobile_plane_planning.php">Echéances des avions</a></li>
          <li><a class="dropdown-item text-warning fst-italic" href="mobile_plane_4_camo.php">Rapport hebdomadaire des avions pour CAMO</a></li>
          <li><a class="dropdown-item text-warning fst-italic" href="mobile_shared_flights.php">Vols en codes partagés</a></li>
<?php
}
if ($userId > 0) {
?>
            <li><h6 class="dropdown-header">Disponible pour tous les membres</h6></li>
            <li><a class="dropdown-item" href="mobile_planelog.php?plane=OO-FMX">Carnets de routes</a></li>
            <li><a class="dropdown-item" href="mobile_incidents.php">Aircraft Tech Logs</a></li>
            <li><a class="dropdown-item" href="IntroCarnetVol.php">Encodage compteurs <i class="bi bi-box-arrow-up-right"></i></a></li>
            <li><a class="dropdown-item" href="mobile_logbook_summary.php">Résumé vols club</a></li>
            <li><a class="dropdown-item" href="mobile_fleet_map.php">Ces dernières 24 heures</a></li>
            <li><a class="dropdown-item" href="mobile_fleet_map.php?latest">Dernières localisations</a></li>
            <!-- init() in js/mobile.js will insert all active planes -->
<?php
}
?>
            </ul>
        </li>
        <li class="nav-item dropdown me-auto me-md-0">
          <a class="nav-link dropdown-toggle text-white" href="#" role="button" data-bs-toggle="dropdown">Aéroport</a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="mobile_ephemerides.php">Ephémérides</a></li>
<?php
if ($userId > 0) {
?> 
            <li><a class="dropdown-item" href="mobile_dept_board.php">Départs</a></li> 
<?php
}
?>
            <li><a class="dropdown-item" href="mobile_local_flights.php">Vols proches</a></li>
            <!-- li><a class="dropdown-item" href="mobile_metar.php">METAR</a></li-->
            <li><a class="dropdown-item" href="mobile_wx_map.php">Météo des environs</a></li>
            <li><a class="dropdown-item" href="mobile_webcam.php?cam=0">Webcam <?= SITE_SHORT_NAME ?> (Apron)</a></li>
            <li><a class="dropdown-item" href="mobile_webcam.php?cam=1">Webcam SOWAER (station météo)</a></li>
<?php
if ($userId > 0) {
?>
            <li><hr class="dropdown-divider"/></li>
            <li><h6 class="dropdown-header">Réservé aux membres</h6></li>
            <li><a class="dropdown-item" href="mobile_streaming.php?webcam=apron">Webcam <?= SITE_SHORT_NAME ?> (Apron) streaming</a></li>
            <li><a class="dropdown-item" href="mobile_streaming.php?webcam=sowaer">Webcam SOWAER (station météo) streaming</a></li>
            <li><a class="dropdown-item" href="mobile_webcam.php?cam=2">Webcam <?= SITE_SHORT_NAME ?> (Hangars)</a></li>
            <li><a class="dropdown-item" href="mobile_streaming.php?webcam=hangars">Webcam <?= SITE_SHORT_NAME ?> (Hangars) streaming</a></li>
<?php
}
if ($userIsAdmin or $userIsInstructor) {
?>
            <li><hr class="dropdown-divider"/></li>
            <li><h6 class="dropdown-header">Pour les admins & FI</h6></li>
            <li><a class="dropdown-item text-warning" href="mobile_streaming.php?webcam=both">Webcams <?= SITE_SHORT_NAME ?> (Apron and hangars) streaming</a></li>
            <li><a class="dropdown-item text-warning" href="http://kiosk.spa-aviation.be:8001/hls/index-lowres.html" target="_blank" rel="noopener noreferrer">Webcams <?= SITE_SHORT_NAME ?> 72 heures basse résolution <i class="bi bi-box-arrow-up-right"></i></a></li>
            <li><a class="dropdown-item text-warning" href="http://192.168.129.3:8001/hls/index-highres.html" target="_blank" rel="noopener noreferrer">Webcams <?= SITE_SHORT_NAME ?> 72 heures depuis le club <i class="bi bi-box-arrow-up-right"></i></a></li>
<?php
}
if ($userId > 0) {
?>
            <li><hr class="dropdown-divider"/></li>
            <li><h6 class="dropdown-header">Cartes Jeppessen</h6></li>
            <li><a class="dropdown-item" href="<?= DOCUMENTS_DIRECTORY ?>/Navigation/JeppesenBelgium_31-08-2025.pdf">Jeppessen Charts</a></li>
            <li><a class="dropdown-item" href="mobile_airports.php">Résumé airports</a></li>
<?php
}
?>

          </ul>
        </li>
<?php
if ($userId > 0) {
?>
        <li class="nav-item me-auto me-md-0"><a class="nav-link text-white" href="mobile_documents.php">Documents<span class="bi bi-download"></span></a></li>
<?php
}
?>
        <li class="nav-item dropdown me-auto">
            <a class="nav-link dropdown-toggle text-white" href="#" role="button" data-bs-toggle="dropdown">À propos</a>
            <ul class="dropdown-menu">
              <li>
                <a class="dropdown-item" href="mobile_help.php"> 
                  <i class="bi bi-question-circle"></i> Aide</a>
              </li>
              <li>
                <a class="dropdown-item" href="mobile_help.php?topic=news"> 
                  <i class="bi bi-newspaper"></i> Nouveautés</a>
              </li>
              <li>
                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#dynamicModal" 
                  data-modal-title="Rapporter un Bug" data-content-url="<?=$base_url?>mobile_modal_bug_report.html">
                   <i class="bi bi-bug me-2"></i> Bug</a>
              </li>
              <li>
                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#dynamicModal" 
                  data-modal-title="Politique de confidentialité" data-content-url="<?=$base_url?>mobile_modal_privacy_policy.html">
                  <i class="bi bi-lock me-2"></i> Vie privée</a>
              </li>
            </ul>
        </li>
      </ul><!-- navbar left-->
  <!-- Single Dynamic Modal -->
  <div class="modal fade" id="dynamicModal" tabindex="-1" aria-labelledby="dynamicModalLabel" aria-hidden="true">
      <div class="modal-dialog">
          <div class="modal-content text-body">
              <div class="modal-header">
                  <h5 class="modal-title" id="dynamicModalLabel"></h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body">
                  <p>Chargement du contenu...</p> <!-- Initial loading message -->
              </div>
              <div class="modal-footer">
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
              </div>
          </div>
      </div>
  </div>
<!-- navbar right -->
<ul class="navbar-nav">
<?php
if ($userId <= 0) {
?>
        <li class="nav-item" id="loginElem">
          <a class="nav-link text-white" href="mobile_login.php?news"><i class="bi bi-box-arrow-in-right"></i> Se connecter</a>
        </li>
<?php
} else {
?>  
        <li class="nav-item dropdown multi-collapse collapse navbar-collapse">
          <a class="nav-link dropdown-toggle text-white" href="#" role="button" data-bs-toggle="dropdown"><i class="bi bi-person"></i> <span id="userNameSpan"><?="$userFullName ($userName)"?></span></a>
          <ul class="dropdown-menu">
              <li id="logoutElem"><a class="dropdown-item text-danger" href="mobile_logout.php"><i class="bi bi-box-arrow-right"></i> Se déconnecter</a></li>
              <li><a class="dropdown-item" href="mobile_web_o_auth.php"><i class="bi bi-shield"></i> Mes connexions</a></li>
              <li><a class="dropdown-item" href="#" data-cookie-manage><i class="bi bi-shield-check"></i> Gérer mes cookies</a></li>
              <li><a class="dropdown-item" href="?theme=dark"><i class="bi bi-moon-stars-fill"></i> Mode nuit</a></li>
              <li><a class="dropdown-item" href="?theme=light"><i class="bi bi-sun-fill"></i> Mode jour</a></li>
              <li><a class="dropdown-item" href="mobile_mylog.php"><i class="bi bi-journals"></i> Mon carnet de vols</a></li>
              <li><a class="dropdown-item" href="mobile_mymap.php"><i class="bi bi-globe-europe-africa"></i> Mes vols sur une carte</a></li>
              <li><hr class="dropdown-divider"/></li>
              <li><h6 class="dropdown-header">Situation comptable</h6></li>
              <li><a class="dropdown-item" href="mobile_folio.php">Mon folio</a></li>
              <li><a class="dropdown-item" href="mobile_invoices.php">Mes factures</a></li>
              <li><a class="dropdown-item" href="mobile_ledger.php">Mes opérations comptables</a></li>
              <li><a class="dropdown-item" href="notedefrais.php">Note de frais</a></li>
<?php
if ($userIsBoardMember or $userIsInstructor or $userIsManualManager) {
?>
              <li><a class="dropdown-item text-warning" href="bondecommande.php"><i class="bi bi-bag-fill"></i> Bon de Commande</a></li>
<?php
}
?>
              <li><hr class="dropdown-divider"/></li>
              <li><h6 class="dropdown-header">Données personnelles</h6></li>
              <li><a class="dropdown-item" href="mobile_groups.php"><i class="bi bi-people-fill"></i> Mes groupes</a></li>
              <li><a class="dropdown-item" href="mobile_profile.php"><i class="bi bi-person-circle"></i> Mon profil</a></li>
<?php
  if ($userIsStudent)
      print("<li><a class=\"dropdown-item\" href=\"dto.student.php?student=$userId\"><i class=\"bi bi-clipboard2-pulse-fill\"></i> Ma progression</a></li>") ;
?>
          </ul>
        </li> <!-- dropdown -->
<?php
}
?>
        <li class="nav-item d-none d-md-block">
          <a class="nav-link text-white" href="mobile_dept_board.php?kiosk" title="Lancer un kiosque des pages publiques"><i class="bi bi-file-slides"></i></a>
        </li>
      </ul><!-- navbar right -->
  </div>
</nav>
<?php
if (!isset($_REQUEST['kiosk'])) { // Banner about the cookies: displayed while there is no (valid) choice, can be displayed again with "Gérer mes cookies"
?>
<div id="cookieBanner" class="position-fixed bottom-0 start-0 end-0 p-3<?= ($cookie_consent === null) ? '' : ' d-none' ?>" style="z-index: 1080;"
	role="dialog" aria-labelledby="cookieBannerTitle" data-analytics="<?= ($cookie_consent === null) ? '' : $cookie_consent['analytics'] ?>">
  <div class="card shadow mx-auto" style="max-width: 680px;">
    <div class="card-body">
      <h5 class="card-title" id="cookieBannerTitle"><i class="bi bi-shield-check"></i> Cookies</h5>
      <p class="card-text small mb-2"><strong>Cookies fonctionnels (obligatoires)</strong> : le cookie de session
        (<code>PHPSESSID</code>), celui de la connexion au site et les cookies mémorisant vos préférences (par exemple le mode jour/nuit)
        sont indispensables au fonctionnement du site et n'ont pas besoin de votre accord.</p>
      <p class="card-text small mb-3"><strong>Statistiques de fréquentation (facultatif mais important pour la gestion de notre club)</strong> : avec votre accord, nous mesurons l'usage du site avec
        <em>Matomo</em>, hébergé sur spa-aviation.be (cookies <code>_pk_*</code>). Si vous êtes connecté, votre identifiant de membre est associé à ces statistiques.
        Votre choix est enregistré (date, adresse IP et version du texte) et vous pouvez le changer à tout moment via l'icône <i class="bi bi-shield-check"></i> dans
        le menu sous votre nom en haut à droite
        dans la barre de menu.</p>
      <p id="cookieBannerError" class="text-danger small d-none">Votre choix n'a pas pu être enregistré. Veuillez réessayer.</p>
      <div class="d-flex flex-wrap gap-2 justify-content-end">
        <button type="button" class="btn btn-primary" data-cookie-choice="refuse">Refuser les cookies facultatifs</button>
        <button type="button" class="btn btn-primary" data-cookie-choice="accept">Accepter les statistiques</button>
      </div>
    </div>
  </div>
</div>
<?php
} // Banner about the cookies
?>
