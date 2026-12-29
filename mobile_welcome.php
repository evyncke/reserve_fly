<?php
/*
   Copyright 2026 Patrick Reginster (and Eric Vyncke for hardening)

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

require_once "dbi.php" ;
# HTTP/2 push of some JS scripts via header()
$additional_preload = '</' . SITE_PATH . '/js/mobile_metar_tools.js>;rel=preload;as=script,' .
	'</' . SITE_PATH . '/images/metar_rose.png>;rel=preload;as=image' ;
require_once 'mobile_header5.php' ;
require_once "mobile_metar_tools.php";
// require_once 'dto.class.php' ;
$currentUserId=$userId;
if($userIsInstructor || $userIsBoardMember) {
	$currentUserId = intval(trim($_REQUEST['user'] ?? $userId));
}
//print("currentUserId=$currentUserId<br>");
$station = strtoupper(trim($_REQUEST['station'] ?? ''));
$default_metar_station="EBLG"; //EBSP no more available
if (!preg_match('/^[A-Z0-9]{4}$/', $station)) $station = $default_metar_station; // Check for XSS attack

$style1='class="border border-3 border-secondary rounded-3 shadow p-2 m-1 text-dark" style="background-color:PowderBlue;"';
$style2='class="border border-3 border-secondary rounded-3 shadow p-2 m-1 text-dark" style="background-color:PowderBlue;"';
$style3='class="border border-3 border-secondary rounded-3 bg-muted shadow p-2 m-1 text-light"';

?> 
<div class="container-fluid">
<h2 class="border border-3 border-secondary rounded-3 shadow mx-auto text-center text-light" style="background-color:Teal;">Bienvenue dans l'espace membre du RAPCS</h2>
<?php
if($currentUserId==0) {
	print("<h1 class=\"text-center\" style=\"color: red;\">Vous devez d'abord vous connecter pour accéder à l'espace membre du RAPCS</h1>");
	displayButtonLink("Se Connecter", "mobile_login.php?cb=" . urlencode('/' . SITE_PATH . '/mobile_welcome.php'));
}
else {
?>
	<div class="row">
		<div class="col-xs-12 col-sm-12 col-md-12 col-lg-6">
			<div <?= $style1 ?>>
				<div>
					<?php displayProfile($currentUserId); ?>
					<?php displayButtonLink("Profile", "mobile_profile.php");?>
				</div>
			</div>
		</div>
		<div class="col-xs-12 col-sm-12 col-md-12 col-lg-6">
			<div <?= $style2 ?>>
				<div>
					<?php displayFolio($currentUserId); ?>
					<?php displayButtonLink("Folio", "mobile_folio.php?user=$currentUserId");?>
				</div>
			</div>
		</div>
	</div>

	<div class="row">
		<div class="col-xs-12 col-sm-12 col-md-12 col-lg-6" >
			<div <?= $style2 ?>>
				<div>
					<?php displayMETAR($station); ?>
				</div>
			</div>
		</div>
		<div class="col-xs-12 col-sm-12 col-md-12 col-lg-6" >
			<div <?= $style1 ?>>
				<div>
					<?php displayMeteo(); ?>
				</div>
			</div>
		</div>
	</div>
	<!--
	<div class="row">
		<div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
			<div <?= $style1 ?>>
				<div>
					<?php displayWebcam("EBSP"); ?>
				</div>
			</div>
		</div>
	</div>
	-->
	<div class="row">
		<div class="col-xs-12 col-sm-12 col-md-12 col-lg-4">
			<div <?= $style1 ?>>
				<div>
					<?php displayWebcam("EBSP"); ?>
					<?php displayButtonLink("Display", "mobile_webcam.php?cam=1");?>
				</div>
			</div>
		</div>
		<div class="col-xs-12 col-sm-12 col-md-12 col-lg-4">
			<div <?= $style2 ?>>
				<div>
					<?php displayWebcam("apron"); ?>
					<?php displayButtonLink("Display", "mobile_webcam.php?cam=0");?>
				</div>
			</div>
		</div>
		<div class="col-xs-12 col-sm-12 col-md-12 col-lg-4">
			<div <?= $style1 ?>>
				<div>
					<?php displayWebcam("hangar"); ?>
					<?php displayButtonLink("Display", "mobile_webcam.php?cam=2");?>
				</div>
			</div>
		</div>
	</div>
	<div class="row">
		<div class="col-xs-12 col-sm-12 col-md-12 col-lg-6">
			<div <?= $style1 ?>>
				<div>
					<?php displayRAPCSNotam(); ?>
				</div>
			</div>
		</div>
		<div class="col-xs-12 col-sm-12 col-md-12 col-lg-6">
			<div <?= $style2 ?>>
				<div>
					<?php displayEphemeride(); ?>
				</div>
			</div>
		</div>
	</div>

<div class="row">
		<div class="col-xs-12 col-sm-12 col-md-12 col-lg-6">
			<div <?= $style1 ?>>
				<div>
					<?php displayMesReservations(); ?>
					<?php displayButtonLink("Reservation", "mobile_reservation.php");?>
				</div>
			</div>
		</div>
		<div class="col-xs-12 col-sm-12 col-md-12 col-lg-6">
			<div <?= $style2 ?>>
				<div>
					<?php displayTodayReservation(); ?>
					<?php displayButtonLink("Reservation", "mobile_resa_by_plane.php");?>
				</div>
			</div>
		</div>
	</div>

	<div class="row">
		<div class="col-12">
			<div <?= $style3?>>
				<div id="metarMessage"> ... fetching data over the Internet ...</div> 
			</div>
		</div>
	</div> <!-- row -->


	<script>
		displayMobileMETAR('<?=$station?>', 'picture') ;
	</script>
	<h5>(<?= SITE_HOST ?><?=  SITE_ICON ?>)</h5>
	</div> <!-- container-->
<?php
}
?>
</body>
</html>

<?php
//==============================================
// Function: displayProfile
// Purpose: 
//==============================================
function displayButtonLink($buttonName, $URL)
{
	$styleButton='class="btn btn-info text-light border border-1 border-secondary"';
	print('<div class="d-flex justify-content-center"><a href="'.$URL.'" '.$styleButton.' role="button">'.$buttonName.'</a></div>');
}

//==============================================
// Function: displayProfile
// Purpose: 
//==============================================
function displayProfile($currentUserId)
{
	global $userId;
	print('<h4 class="text-center">Mon Profil</h4>');
	global $mysqli_link,$table_person,$table_blocked,$table_user_usergroup_map;
	if($currentUserId!=0) {
		$result = mysqli_query($mysqli_link, "SELECT * 
		FROM $table_person LEFT JOIN $table_blocked on jom_id=b_jom_id
		WHERE jom_id = $currentUserId")
		or journalise($userId, 'F', "Impossible de lire le pilote $currentUserId: " . mysqli_error($mysqli_link)) ;
		$pilot = mysqli_fetch_array($result) or journalise($userId, 'F', "Pilote $currentUserId inconnu") ;

		//var_dump($pilot);
		//print("<br>");
		print('<p class="lead">');
		$userName = db2web("$pilot[first_name] $pilot[last_name]") ;
		print('<b>Nom : </b>'.$userName.'<br>');
		$email=db2web("$pilot[email]") ;
		print('<b>Email : </b>'.$email.'<br>');
		$cell_phone=db2web("$pilot[cell_phone]") ;
		print('<b>GSM : </b>'.$cell_phone.'<br>');
		$contact_name=db2web("$pilot[contact_name]") ;
		print('<b>Nom contact : </b>'.$contact_name.'<br>');
		print('</p>');

		if(displayUserStatus($currentUserId)) {
			print('<p class="lead"><b>Statut : <span class="bg-light text-success">OK</span></b></p>');
		}
		else {
			print('<p class="lead"><b>Status : </b><i class="bi bi-sign-stop-fill text-danger"></i><b><span style="color:red;")> Bloqué</span></b>.</p>');
		}
		

	// Find all groups
		$sql = "SELECT * FROM  $table_user_usergroup_map WHERE user_id= $currentUserId ";
		//print("SQL=$sql<br>");
		$result = mysqli_query($mysqli_link, $sql);
		print('<p class="lead"><b>Rôle:</b> ');
		$count=0;
		$roles="";
		while ($row = mysqli_fetch_array($result)) {
			$groupId=$row['group_id'];
			if($groupId!="") {
				$role=getGroupName($groupId);
				if($role!="") {
					if($role != "Membre" || $count==0)  {
						$count++;
						if($count>1) {
							$roles.="/";
						}
						$roles.=$role;
						//print("role=$role groupId=$groupId - $roles<br>");
					}
				}
			}
		}
		print($roles);
		print("</p>");
/*
	// Afficher les limit medical, sep, ...
		$member=new DTOMember();
		$member->getById($currentUserId);
		var_dump($member);
		print("<br>");
*/
	}
}
//==============================================
// Function: getGroupName
// Purpose: 
//==============================================
function getGroupName($groupId)
{
	// Group ids are defined in dbi.php (must follow jom_usergroups)
	global $joomla_sysadmin_group, $joomla_admin_group, $joomla_superuser_group, $joomla_pilot_group,
		$joomla_instructor_group, $joomla_instructor_group2, $joomla_student_group, $joomla_mechanic_group,
		$joomla_member_group, $joomla_flight_pilot_group, $joomla_flight_manager_group, $joomla_board_group,
		$joomla_effectif_group, $joomla_theory_student_group ;

	$groups = array(
		$joomla_sysadmin_group => "Gestionnaire Site",
		$joomla_admin_group => "Administrateur Web",
		$joomla_superuser_group => "Super Utilisateur",
		$joomla_pilot_group => "Pilote",
		$joomla_instructor_group => "Instructeur Vol",
		$joomla_instructor_group2 => "Instructeur Théorique",
		$joomla_student_group => "Elève",
		$joomla_mechanic_group => "Mecano",
		$joomla_member_group => "Membre",
		$joomla_flight_pilot_group => "Pilote Vol Découverte",
		$joomla_flight_manager_group => "Gestion Vol Découverte",
		$joomla_board_group => "Membre de l'OA",
		24 => "Développeur Site", // No $joomla_*_group variable in dbi.php for this group
		$joomla_effectif_group => "Membre Effectif",
		$joomla_theory_student_group => "Elève Cours Théorique"
	);

	return $groups[$groupId] ?? "";
}

//==============================================
// Function: displayFolio
// Purpose: 
//==============================================
function displayFolio($currentUserId)
{
	global $odoo_host, $odoo_db, $odoo_username, $odoo_password;
	global $mysqli_link,$table_person,$table_blocked,$userId;
	print('<h4 class="text-center">Mon Folio</h4>');
	if($currentUserId!=0) {
		$result = mysqli_query($mysqli_link, "SELECT * 
		FROM $table_person LEFT JOIN $table_blocked on jom_id=b_jom_id
		WHERE jom_id = $currentUserId")
		or journalise($userId, 'F', "Impossible de lire le pilote $currentUserId: " . mysqli_error($mysqli_link)) ;
		$pilot = mysqli_fetch_array($result) or journalise($userId, 'F', "Pilote $currentUserId inconnu") ;
		//$userName = db2web("$pilot[first_name] $pilot[last_name]") ;
		//$userLastName = db2web($pilot['last_name'] ?? '') ;
		$odooId = $pilot['odoo_id'] ;

		if ($odooId != '') {
			$balance_text="?????";
			require_once 'odoo.class.php' ;
			$odooClient = new OdooClient($odoo_host, $odoo_db, $odoo_username, $odoo_password, FALSE) ;
			if($odooClient==NULL) {
				print('<p class="lead">Solde Compte Pilote: <b class="text-danger bg-light">'.$balance_text.'&euro;</b></p>');
			}
			else {
				$accounts = $odooClient->SearchRead('res.partner', array(array(
							array('id', '=', intval($odooId))
						)), 
						array('fields' => array('id', 'total_due'))) ;
				$balance = -1.0 * $accounts[0]['total_due'] ;
				if ($balance < 0) {
					$balance_text = number_format($balance,2,",",".");
				} 
				else {
					$balance_text = "+".number_format($balance,2,",",".");
				}
				print('<p class="lead">Solde Compte Pilote: <b class="text-danger bg-light">'.$balance_text.'&euro;</b></p>');
			}
		} 
		else { // Odoo account does not exist
			$balance = 0 ;
			journalise($userId, "E", "No Odoo id associated to $currentUserId") ;
			print("<p class=\"text-danger\">Vous n'avez pas encore de compte dans la comptabilité.</p>\n") ;
		}
		//displayUserStatus();
	}
}

//==============================================
// Function: displayMETAR
// Purpose: 
//==============================================
function displayMETAR($station)
{
	print('<h4 class="text-center">Metar EBSP: <a href="https://ops.skeyes.be/oper-meteo-info" target="_blank">See on Skeyes</a></h4>');
	print('<h4 class="text-center">Metar '.$station.'</h4>');
	?>
	<div class="row bg-light text-dark m-2 p-2">
		<?php rapcs_display_metar($station, 'picture'); ?>
	</div> <!-- row -->

	<div class="row text-dark d-sm-none d-md-block">
		<footer class="blockquote-footer">Source <cite title="Source du METAR" id="sourceId"></cite></footer>
	</div> <!-- row -->
	<div class="row">
		<form class="form-inline" action="<?=$_SERVER['SCRIPT_NAME']?>" method="GET">
			<div class="form-group">
				<label class="control-label col-4 col-md-4" for="stationMETARInput">Station METAR:</label>
				<div class="col-3 col-md-4">
					<input type="text" size="5" maxlength="4" class="form-control" id="stationMETARInput" placeholder="<?=$station?>" name="station">
				</div>
			</div>
			<div class="form-group">
				<div class="col-3 col-md-4">
	      			<input type="submit" class="btn btn-primary" value="Changer">
   				</div>
			</div><!-- formgroup-->
		</form>
	</div> <!-- row -->
	<?php
}

//==============================================
// Function: displayRAPCSNotam
// Purpose: 
//==============================================
function displayRAPCSNotam() 
{
	global $userId;
	global $mysqli_link,$table_news;
	print('<h4 class="text-center">Notam RAPCS</h4>');
	if($userId!=0) {
		$result_news = mysqli_query($mysqli_link, "SELECT * FROM $table_news
		WHERE n_stop >= CURRENT_DATE() and n_start <= CURRENT_DATE()
		ORDER BY n_id DESC
		LIMIT 0,3") or journalise($userId, "F", "Cannot fetch news: " . mysqli_error($mysqli_link)) ;
		
		if (mysqli_num_rows($result_news)) {
			print('<ul>') ;
			while ($row_news = mysqli_fetch_array($result_news)) {
				$subject = htmlspecialchars(db2web($row_news['n_subject'])) ;
				$text = nl2br(htmlspecialchars(db2web($row_news['n_text']))) ;
				print("<li><b>$subject</b>: $text</li>\n") ;
			}
			print('</ul>') ;
		}
	mysqli_free_result($result_news) ;
	}
}

//==============================================
// Function: displayWebcam
// Purpose: 
//==============================================
function displayWebcam($webcam)
{
	print('<h4 class="text-center">Webcam '.$webcam.'</h4>');
    if($webcam=="EBSP") {
?>
        <div style="text-align: center;">
 			<iframe 
				style="aspect-ratio: 6 / 4; object-fit: cover;width: 100%;" 
				src="https://g0.ipcamlive.com/player/player.php?alias=camebspairside&autoplay=1&mute=1&disableautofullscreen=1&disablezoombutton=1&disableframecapture=1&disabletimelapseplayer=1&disablestorageplayer=1&disabledownloadbutton=1&disableplaybackspeedbutton=1&disablenavigation=1&disableuserpause=1"  				frameborder="0" 
				loading="lazy"
				title="Webcam aire à signaux"
 				allowfullscreen="allowfullscreen">
 			</iframe> 
		</div>
<?php
    }
    else if($webcam=="hangar") {
?>
        <div style="text-align: center;">
            <img style="aspect-ratio: 6/ 4; object-fit: cover;width: 100%;" src="https://nav.vyncke.org/rapcs/snapshot-hangars.jpg" />
        </div>
<?php
    }
    else {
		// Apron
?>
        <div style="text-align: center;">
            <img style="aspect-ratio: 6/ 4; object-fit: cover;width: 100%;" src="https://nav.vyncke.org/rapcs/snapshot-apron.jpg"/>
        </div>
<?php
    }
}
//==============================================
// Function: displayMesReservations
// Purpose: 
//==============================================
function displayMesReservations()
{
	global $mysqli_link,$table_person,$table_blocked,$table_bookings,$table_users;
	global $userId;
	print('<h4 class="text-center">Mes Réservations</h4>');
	if($userId!=0) {
		$id=$userId;
		//$sql="SELECT * FROM $table_bookings WHERE r_pilot=$userId and r_start>=sysdate() and r_cancel_date is null";
	    $sql="SELECT * FROM $table_bookings b
        JOIN $table_person pi ON pi.jom_id = r_pilot
        LEFT JOIN $table_person i ON i.jom_id = r_instructor
		WHERE r_pilot=$userId and r_start>=sysdate() and r_cancel_date is null
		ORDER BY r_start";	
		//print("SQL=$sql<br>");
		$result = mysqli_query($mysqli_link, $sql ) or journalise($userId, "F", "Cannot access the booking #$id: " . mysqli_error($mysqli_link)) ;
	?>

		<div class="row d-flex justify-content-center">
		<table class="col-sm-12 table table-responsive table-striped p-2 m-2" style="width:95%;">
			<thead>
				<tr><th>De</th><th>À</th><th>Avion</th><th>DC</th><th>Commentaire</th></tr>
			</thead>
			<tbody class="table-group-divider">
	<?php
				$count=0;
				while ($row = mysqli_fetch_array($result)) {
						$count++;
						$date=$row['r_start'];
						$plane=$row['r_plane'];
						$instructor=$row['r_instructor'];
						if($instructor!="") {$instructor= "DC";}
						$comment=$row['r_comment'];
						$class = ($row['r_type'] == BOOKING_MAINTENANCE) ? ' class="text-danger"' : '' ;
						//$class = ' class="text-warning"' ;
						$dateDe=displayFlyDate($row['r_start']) ;
						$dateA=displayFlyDate($row['r_stop']) ;
						print("<tr><td>$dateDe</td><td>$dateA</td><td>$plane</td><td>$instructor</td><td$class>". nl2br(htmlspecialchars(db2web($comment))) . "</td></tr>") ;
				}
				if($count==0) {
						print('<tr><td colspan="5" class="text-warning" >Aucune réservation prévue</td></tr>') ;
				}
	?>
			</tbody>
		</table>
		</div><!-- row -->
	<?php
	}

}
//==============================================
// Function: displayFlyDate
// Purpose: 
//==============================================
function displayFlyDate($date)
{
	$flyDate=substr($date,8,2)."-".substr($date,5,2)."-".substr($date,2,2)." ".substr($date,11,5);
	return $flyDate;
}

//==============================================
// Function: displayTodayReservation
// Purpose: 
//==============================================
function displayTodayReservation()
{
	global $userId;
	global $mysqli_link,$table_person,$table_blocked,$table_bookings,$table_users;
	print('<h4 class="text-center">Réservations du jour</h4>');

	if($userId!=0) {
		$id=$userId;
		$today = date('Y-m-d') ;

		$sql="SELECT * FROM $table_bookings b
        JOIN $table_person pi ON pi.jom_id = r_pilot
		WHERE r_start > '$today'  and r_start < '$today' + INTERVAL 1 DAY and r_cancel_date is null
		ORDER BY r_start";

		//print("SQL=$sql<br>");
		$result = mysqli_query($mysqli_link, $sql ) or journalise($userId, "F", "Cannot access the booking #$id: " . mysqli_error($mysqli_link)) ;
	?>

		<div class="row d-flex justify-content-center">
		<table class="col-sm-12 table table-responsive table-striped p-2 m-2" style="width:95%;">
			<thead>
				<tr><th>Nom</th><th>De</th><th>À</th><th>Avion</th><th>DC</th><th width="40%">Commentaire</th></tr>
			</thead>
			<tbody class="table-group-divider">
	<?php
				$count=0;
				while ($row = mysqli_fetch_array($result)) {
						$count++;
						if($count==8) {
							//var_dump($row );
							//print("<br>");
						}
						$plane=$row['r_plane'];
						$nom=htmlspecialchars(db2web($row['first_name']." ".$row['last_name']));
						$instructor=$row['r_instructor'];
						if($instructor!="") {$instructor= "DC";}
	
						$comment=nl2br(htmlspecialchars(db2web($row['r_comment'])));
						$class = ($row['r_type'] == BOOKING_MAINTENANCE) ? ' class="text-danger"' : '' ;
						$class = ' class="text-warning"' ;
						$dateDe=substr($row['r_start'], 11,5) ;
						$dateA=substr($row['r_stop'], 11,5) ;
						print("<tr><td>$nom</td><td>$dateDe</td><td>$dateA</td><td>$plane</td><td>$instructor</td><td$class>". $comment . "</td></tr>\n") ;
				}
				if($count==0) {
						print('<tr><td colspan="6" class="text-warning" >Aucune réservation prévue</td></tr>') ;
				}
	?>
			</tbody>
		</table>
		</div><!-- row -->
	<?php

	}
}

//==============================================
// Function: displayMeteo
// Purpose: 
//==============================================
function displayMeteo()
{
	global $apt_latitude,$apt_longitude;
	print('<h4 class="text-center">Météo Windy</h4>');
?>
	<iframe 
		src="https://embed.windy.com/embed2.html?lat=<?=$apt_latitude?>&lon=<?=$apt_longitude?>&zoom=9&level=surface&overlay=radar&menu=false&theme=dark" 
		width="100%" 
		frameborder="0"
		loading="lazy" title="Windy"
		style="aspect-ratio: 6/ 4; object-fit: cover;width: 100%;">
	</iframe><?php
	}

//==============================================
// Function: function displayEphemeride()
// Purpose: 
//==============================================
function displayEphemeride()
{
	global $default_metar_station;
	$fontSize = '1em' ;
	$default_airport=$default_metar_station;
?> 
		<h4 class="text-center">Ephémérides du <time id="displayDate"></time></h4>

		<section class="row" style="font-size: <?=$fontSize?>">
			<dl class="row m-0 w-100">
				<dt class="col-md-4 col-8">Jour aéronautique:</dt>
				<dd id="aeroDay" class="col-md-2 col-4"></dd>
				
				<dt class="col-md-4 col-8">Nuit aéronautique:</dt>
				<dd id="aeroNight" class="col-md-2 col-4"></dd>
				
				<dt class="col-md-4 col-8">Lever du soleil:</dt>
				<dd id="civilDay" class="col-md-2 col-4"></dd>
				
				<dt class="col-md-4 col-8">Coucher du soleil:</dt>
				<dd id="civilNight" class="col-md-2 col-4"></dd>
				
				<dt class="col-md-4 col-8">Ouverture aéroport:</dt>
				<dd id="airportDay" class="col-md-2 col-4"></dd>
				
				<dt class="col-md-4 col-8">Fermeture aéroport:</dt>
				<dd id="airportNight" class="col-md-2 col-4"></dd>
			</dl>

			<aside class="col-sm-12">
				<em><strong>En heure locale de <?=$default_airport?> et pour info seulement.</strong></em>
			</aside>

			<dl class="row m-0 w-100">
				<dt class="col-md-4 col-8">Heure locale à <?=$default_airport?>:</dt>
				<dd class="col-md-2 col-4"><time id="hhmmLocal"></time></dd>
				
				<dt class="col-md-4 col-8">Heure universelle:</dt>
				<dd class="col-md-2 col-4"><time id="hhmmUTC"></time></dd>
			</dl>
		</section>

	<script>
		refreshEphemerides(<?=date('Y')?>, <?=date('n')?>, <?=date('j')?>) ;
		displayClock() ;
	</script>

<?php
}
//==============================================
// Function: function displayUserStatus()
// Purpose: 
//==============================================
function displayUserStatus($currentUserId) {
	global $userId,$odoo_host, $odoo_db, $odoo_username, $odoo_password;
    global $mysqli_link,$table_membership_fees;
    global $table_blocked,$table_users,$table_person, $membership_year,$row_fee,$userIsInstructor,$userNoFlight;

	$returnValue=true;

	// Check for profile settings
	$result = mysqli_query($mysqli_link, "select * from $table_users u left join $table_person p on u.id = p.jom_id where u.id = $currentUserId")
		or die("Erreur systeme lors de la lecture de votre profil: " . mysqli_error($mysqli_link)) ;
	$row = mysqli_fetch_array($result) ;	

	// Check whether the user is blocked
	$result_blocked = mysqli_query($mysqli_link, "SELECT * FROM $table_blocked WHERE b_jom_id=$currentUserId")
		or journalise($userId, 'E', "Cannot checked whether user is blocked: " . mysqli_error($mysqli_link)) ;
	$row_blocked = mysqli_fetch_array($result_blocked) ;
	if ($row_blocked) {
		$returnValue=false;
		journalise($userId, "W", "This user is blocked: " . db2web($row_blocked['b_reason'])) ;
		$userNoFlight = true ;
		print("<div class=\"text-bg-danger\">Vous êtes interdit(e) de vol (Blocage manuel)<br>Raison:<b>\"" . db2web($row_blocked['b_reason']) . "\"</b>.<br>
			Contactez <a class=\"link-light\" href=\"mailto:info@spa-aviation.be\">l'aéroclub info@spa-aviation.be</a>.<br>
			Vous pouvez visualiser votre situation comptable en cliquant sur le bouton MonFolio.
			<p class=\"text-center\">
				<a href=\"mobile_folio.php?user=$currentUserId\" class=\"btn btn-primary\">Mon Folio</a></p></div>
			<p></p>") ;
	}
	// Check whether users have paid theirs membership fees
	//
	$result_fee = mysqli_query($mysqli_link, "SELECT * FROM $table_membership_fees 
		WHERE bkf_user=$currentUserId AND bkf_year = '$membership_year'")
		or journalise($userId, 'E', "Cannot check whether user has paid membership fee: " . mysqli_error($mysqli_link)) ;
	$currentRow_fee = mysqli_fetch_array($result_fee) ;

	if ((! $currentRow_fee and ! $userIsInstructor and $currentUserId != 294)) { // 294 = SPW
		if ($membership_year == date('Y')) {
			$returnValue=false;
			print("<div class=\"text-bg-danger\">Vous n'êtes pas en ordre de cotisation pour $membership_year (nécessaire pour payer les assurances pilotes).<br>
				Il vous est donc impossible de réserver un avion.<br>
				Vous pouvez visualiser votre situation comptable en cliquant sur votre nom en haut à droite.
				<p class=\"text-center\"><a href=\"mobile_folio.php?user=$currentUserId\" class=\"btn btn-primary\">Mon Folio</a></p></div><p></p>") ;
			journalise($userId, "W", "The user $currentUserId has yet to pay their membership fee") ;
		} 
		else {
			print("<div class=\"text-bg-warning\">Vous n'êtes pas en ordre de cotisation pour $membership_year.
				Il vous sera donc impossible de réserver un avion dès le 1er janvier $membership_year.<br>
				<p class=\"text-center\">
				<a href=\"mobile_membership.php?cb=$_SERVER[SCRIPT_NAME]\" class=\"btn btn-primary\">Payer votre cotisation</a></p></div>") ;
			journalise($userId, "I", "Rappel cotisation $membership_year affiché. pour $currentUserId") ;
		}
	}
	require_once "odoo.class.php" ;
	$odooClient = new OdooClient($odoo_host, $odoo_db, $odoo_username, $odoo_password, FALSE) ;

	// Check whether there are unpaid due invoices
	// TODO added by evyncke 2025-06-04 only check unpaid due balance if balance is < 0, else if balance >= 0, then all is good
	$due_invoices = $odooClient->SearchRead('account.move', 
		array(array(
			array('partner_id.id', '=', intval($row['odoo_id'])),
			array('invoice_date_due', '<', date('Y-m-d')),
			array('move_type', '=', 'out_invoice'),
			array('state', '=', 'posted'),
			'|', array('payment_state', '=', 'not_paid'), array('payment_state', '=', 'partial'),
	)),  
		array('fields'=>array('partner_id', 'invoice_date_due', 'amount_total'))); 

	if ((isset($due_invoices) and count($due_invoices) > 0)) {
		$returnValue=false;
		$userNoFlight = true ;
		journalise($userId, "W", "This user $currentUserId has unpaid due invoices") ;
		print("<div class=\"text-bg-danger\">Vous avez des factures échues et non payées.<br>Par conséquent, vous ne pouvez pas réserver un avion.<br>
		Vous pouvez visualiser factures en cliquant sur le bouton \"Mes Factures\".
			<p class=\"text-center\"><a href=\"mobile_invoices.php?user=$currentUserId\" class=\"btn btn-primary\">Mes Factures</a></p></div><p></p>") ;
	}

	if ($userNoFlight) {
		$returnValue=false;
		print("<div class=\"text-bg-danger\">Vous êtes interdit(e) de vol.
			Contactez <a class=\"link-light\" href=\"mailto:info@spa-aviation.be\">info@spa-aviation.be</a>.<br>
			Vous pouvez visualiser votre situation comptable en cliquant sur le bouton \"Mon Folio\".
			<p class=\"text-center\"><a href=\"mobile_folio.php?user=$currentUserId\" class=\"btn btn-primary\">Mon Folio</a></p></div><p></p>") ;
	}
	return $returnValue;
}
?>