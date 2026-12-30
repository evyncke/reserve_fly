<?php
/*
   Copyright 2022-2025 Patrick Reginster (and partially Eric Vyncke)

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

require_once 'dbi.php';
require_once 'odooFlight.class.php';
require_once 'mobile_tools.php';

// Cotisation computed for year 
$cotisationYear=$membership_year; // Set in dbi.php
if (! $userIsAdmin and ! $userIsBoardMember and !$userIsInstructor) 
	journalise($userId, "F", "Vous n'avez pas le droit de consulter cette page") ; // journalise with Fatal error class also stop execution

// In the mobile_header.php, $additional_preload is use to force a HTTP/2 preload of specific resources (faster load time)
$additional_preload = '</' . SITE_PATH . '/js/gestionMembres.js>;rel=preload;as=script,</' . SITE_PATH . '/css/gestionMembres.css>;rel=preload;as=style' ;
// In the mobile_header.php, $header_postamble will be inserted in the actual <head>...</head> section
$header_postamble ='
<script type="text/javascript" src="' . SITE_URL . 'js/gestionMembres.js"></script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.1/jquery.min.js"></script>
<link rel="stylesheet" type="text/css" href="' . SITE_URL . 'css/gestionMembres.css">
' ;
require_once 'mobile_header5.php' ;

// Display or not Web deActicated member (Must be managed by a toggle button)
$displayWebDeactivated=true;
$searchText=""; 	
if (isset($_REQUEST['search']) and $_REQUEST['search'] != '') {
	$searchText=$_REQUEST['search'];
}

if (isset($_REQUEST['deletemember']) && $_REQUEST['deletemember']=="true") {
	$personid="";
	if (isset($_REQUEST['personid']) and $_REQUEST['personid'] != '') {
		$personid=(int) $_REQUEST['personid'];
	}
	if(!$userIsBoardMember) {
		print("<p class=\"text-danger\"><b>Vous n'êtes pas autorisés à supprimer un membre.<br/>Seuls les membres de l'OA peuvent supprimer un membre !</b></p>");
		journalise($userId, "I", "One FI try to delete a member $personid. Not allowed") ;
	}
	else {
		mysqli_query($mysqli_link, "UPDATE $table_users SET block=1 WHERE id=$personid")
    	or 
		journalise($userId, "F", "Impossible de supprimer le membre $personid: " . mysqli_error($mysqli_link)) ;
		$personName= MT_getName($personid);
		print("<p class=\"text-danger\"><b>Le membre $personName ($personid) a été supprimé</b></p>");
		$mailTo="vintens.ch@gmail.com,benoitmendes@hotmail.com,pendersbernard@gmail.com,patrick.reginster@me.com"; // Eric: this should be in dbi.php as $boardMailTo or similar
		$subject="Suppression d'un membre du RAPCS";
		$object="Bonjour,\n\nLe membre $personName a ete supprime de la liste des membres du RAPCS\n\n".MT_getName($userId);
		MT_smtp_mail($mailTo,$subject,$object);
	}
}
if (isset($_REQUEST['block']) or isset($_REQUEST['unblock'])) {
	if(!$userIsBoardMember) {
		print("<p class=\"text-danger\"><b>Vous n'êtes pas autorisés à débloquer un membre.<br/>Seuls les membres de l'OA peuvent débloquer un membre !</b></p>");
		journalise($userId, "I", "One FI try to unblock a member. Not allowed") ;
	}
	else {
		if (isset($_REQUEST['personid']) and $_REQUEST['personid'] != '') {
			$listpersonid=(int) $_REQUEST['personid'];
		}
		else if (isset($_REQUEST['listpersonid']) and $_REQUEST['listpersonid'] != '') {
			$listpersonid=(int) $_REQUEST['listpersonid'];
		}
		else {
			journalise($userId, "F", "No member selected wile trying to block/unblock a member") ;
			exit ; // Useless except to appease some syntax checkers
		}
		$personids=explode(",",$listpersonid);
		
		if (isset($_REQUEST['unblock']) and $_REQUEST['unblock'] == 'true') {
			for($i = 0; $i < sizeof($personids) ; $i++) {
				$personid=(int) $personids[$i];
				$result = mysqli_query($mysqli_link, "select * from $table_blocked where b_jom_id=$personid")
					or journalise($userId, 'F', "Impossible to know whether a person $personid is already blocked: " . mysqli_error($mysqli_link)) ;

				$row = mysqli_fetch_array($result);
				if($row) {
					//print("Unblock person $personids[$i]</br>\n");
					//print("delete from $table_blocked where b_jom_id=$personid</br>\n");
					mysqli_query($mysqli_link, "delete from $table_blocked where b_jom_id=$personid") 
						or journalise($userId, 'F', "Cannot delete $personid from $table_blocked: " . mysqli_error($mysqli_link)) ;
					if (mysqli_affected_rows($mysqli_link) > 0) {
						journalise($userId, 'I', "$table_blocked entry deleted for person $personid.") ;
					} else {
						journalise($userId, 'E', "Error (" . mysqli_error($mysqli_link). ") while deleting person entry for person $personid.") ;
					}			
					print("<b>Le membre $personid a été débloqué</b></br>");
					journalise($userId, "I", "Member $personid is now unblocked ('$row[b_reason]' since $row[b_when])") ;
				}
				else {
				    print("<b>Le membre $personid n'est pas bloqué !</b></br>");	
				}
			}
		}
		if (isset($_REQUEST['block']) and $_REQUEST['block'] == 'true') {
			$reason=urldecode($_REQUEST['reason']);
			$reason=mysqli_real_escape_string($mysqli_link, web2db($reason));
			$reasonWeb=cleanHTML(db2web($reason));
			for($i = 0; $i < sizeof($personids) ; $i++) {
				$personid=$personids[$i];
				
				// Check if already blocked
				//print("select b_jom_id from $table_blocked where b_jom_id=$personid</br>");

				$result = mysqli_query($mysqli_link, "select b_jom_id from $table_blocked where b_jom_id=$personid")
					or journalise($userId, 'F', "Impossible to know is a persom is already blocked: " . mysqli_error($mysqli_link)) ;

				$row = mysqli_fetch_array($result);
				if(!$row) {
					print("Block person $personids[$i]</br>\n");
					mysqli_query($mysqli_link, "insert into $table_blocked (b_jom_id, b_reason, b_who, b_when)
							values ('$personid', \"$reason\", '$userId', sysdate())")
						or journalise($userId, 'F', "Impossible d'ajouter dans les blocked: " . mysqli_error($mysqli_link)) ;

					print("<b>Le membre $personid a été bloqué :</b> Raison \"$reasonWeb\"</br>");
					journalise($userId, "W", "Member $personid is now blocked, $reasonWeb") ;
				}
				else {
				    print("<p class=\"text-danger\"><b>Le membre $personid est déjà bloqué !</b></p>");	
				}
			}
		}
	}
}

//Create Cotisation invoice
if (isset($_REQUEST['createcotisation'])) {
	$personid="";
	if (isset($_REQUEST['personid']) and $_REQUEST['personid'] != '') {
		$personid=$_REQUEST['personid'];
		if (isset($_REQUEST['cotisationtype']) and $_REQUEST['cotisationtype'] != '') {
			$cotisationtype=$_REQUEST['cotisationtype'];
			if(OF_CreateFactureCotisation($personid, $cotisationtype, $membership_year)) {
				print("<div class=\"alert alert-info\" role=\"alert\"><b>La facture de cotisation pour $personid de type $cotisationtype pour $membership_year a été créée dans ODOO!</b></div>");	
			}
			else {
				print("<div class=\"alert alert-warning\" role=\"alert\"><b style='color: red;'>La facture de cotisation pour $personid de type $cotisationtype pour $membership_year  n'a pas été créée dans ODOO!</b></div>");	
				journalise($userId, "E", "La facture de cotisation pour $personid de type $cotisationtype pour $membership_year  n'a pas été créée dans ODOO!") ;
			}
		}
		else {
			print("<div class=\"alert alert-warning\" role=\"alert\"><b style='color: red;'>Impossible de créer une cotisation: Pas de cotisation type sélectionné!</b></div>");	
		}
	}
	else  {
		print("<div class=\"alert alert-warning\" role=\"alert\"><b style='color: red;'>Impossible de créer une cotisation: Personne n'est sélectionné!</b></div>");	
	}
}

//Create Cours theorique invoice
if (isset($_REQUEST['createcourstheorique'])) {
	$facture="0";
	if (isset($_REQUEST['facture']) and $_REQUEST['facture'] != '') {
		$facture=$_REQUEST['facture'];
	}
	$personid="";
	if (isset($_REQUEST['personid']) and $_REQUEST['personid'] != '') {
		$personid=$_REQUEST['personid'];
		if(OF_CreateFactureCoursTheorique($personid, $membership_year, $facture)) {
			if($facture=="1") {
				print("<div class=\"alert alert-info\" role=\"alert\"><b>La facture pour cours theorique pour $personid pour $membership_year a été créée dans ODOO et les tables " . SITE_SHORT_NAME . ".</b></div>");	
			}
			else {
				print("<div class=\"alert alert-info\" role=\"alert\"><b>L'élève a été intruit dans la liste des élèves $membership_year (Table " . SITE_SHORT_NAME . ")</b></div>");	
			}
		}
		else {
			print("<div class=\"alert alert-warning\" role=\"alert\"><b style='color: red;'>La facture des cours theorique pour $personid  pour $membership_year  n'a pas été créée dans ODOO!</b></div>");	
			journalise($userId, "E", "La facture de cotisation pour $personid  pour $membership_year  n'a pas été créée dans ODOO!") ;
		}
	}
	else  {
		print("<div class=\"alert alert-warning\" role=\"alert\"><b style='color: red;'>Impossible de créer une facture cours theorique: Personne n'est sélectionné!</b></div>");	
	}
}

// Handle checkboxes toggling, i.e., add or remove from group
if (isset($_REQUEST['checkboxId']) and $_REQUEST['checkboxId'] != '' and strpos($_REQUEST['checkboxId'], '-') !== false and isset($_REQUEST['checked']) and $_REQUEST['checked'] != '') {
	$checked=$_REQUEST['checked'];
	$parts = explode('-', $_REQUEST['checkboxId']);
	$personId = $parts[1];
	if (! is_numeric($personId))
		journalise($userId, "F", "Strange personId for checkbox toggling: " . $personId) ;
	GM_SetMemberGroup($personId, $parts[2], $checked) ;
	
}
$displayWebDeactivated=false;
if (isset($_REQUEST['unactivated']) and $_REQUEST['unactivated'] != '') {
	if($_REQUEST['unactivated']=="true") {
		$displayWebDeactivated=true;
	}
}
?>
<script type="text/javascript">

var dirSort="asc";
var columnSort=-1;
// Manage Search when keyup

// Manage Search when document loaded
$(document).ready(function() {
   $("#id_SearchInput").on("keyup", function() {
      var value = $(this).val().toLowerCase();
      $("#myTable tr").filter(function() {
        $(this).toggle($(this).text().toLowerCase().normalize('NFD').replace(/([\u0300-\u036f]|[^0-9a-zA-Z])/g, '').indexOf(value) > -1)
     });
    });
    var value = $("#id_SearchInput").val().toLowerCase();
      $("#myTable tr").filter(function() {
      $(this).toggle($(this).text().toLowerCase().normalize('NFD').replace(/([\u0300-\u036f]|[^0-9a-zA-Z])/g, '').indexOf(value) > -1)
      });
});

// Add onclick event to checkboxes after DOM loaded
// Could possible be included (or include) the above code
document.addEventListener("DOMContentLoaded", function () {
    // Select all checkboxes with an id starting with "check-"
    const checkboxes = document.querySelectorAll('input[type="checkbox"][id^="check-"]');

    // Add the onclick event to each checkbox whose id starts with "check-"
    checkboxes.forEach(function (checkbox) {
        checkbox.onclick = function () {
			var values=this.id.split("-");
			if(confirm("Confirmez que vous voulez changer le statut \""+values[2]+"\" de ce membre." +
				"\nRappel: le membre doit être élève ou pilote sinon il est non-navigant." +
				"\nNe pas oublier de prévenir les personnes responsables et de mettre à jour le fichier membres.xls sur OneDrive (Toujours utilisé - Seul endroit ou on gere l'historique des membres).")) {
				var aSearchText=document.getElementById("id_SearchInput").value;
				// Reload the same page, keeping the current query string (e.g., unactivated=true)
				// and adding/replacing the checkbox ID, its state and the search text (URLSearchParams encodes them)
				var aParams = new URLSearchParams(window.location.search);
				aParams.set('checkboxId', this.id);
				aParams.set('checked', this.checked);
				if (aSearchText != "")
					aParams.set('search', aSearchText);
				else
					aParams.delete('search');
				// Only change the query string: the host and path stay as they are (a path starting with '//' would be taken as a host name)
				window.location.search = aParams.toString();
			}
			else { // Revert to previous checked state
				// TODO can probably simply do this.checked = !this.checked; ;-)
				if(this.checked){
					this.checked=false;
				} else {
					this.checked=true;
				}
			}
        };
    });
});
</script>
<?php
// Let's get some data from Odoo
require_once 'odoo.class.php' ;
$odooClient = new OdooClient($odoo_host, $odoo_db, $odoo_username, $odoo_password) ;
// Find all Odoo IDs
$sql = "SELECT odoo_id FROM $table_person" ;
$result = mysqli_query($mysqli_link, $sql)
	or journalise($userId, "F", "Cannot retrieve all Odoo ids: " . mysqli_error($mysqli_link)) ;
$ids = array() ;
while ($row = mysqli_fetch_array($result)) {
	$ids[] = intval($row['odoo_id']) ;
}
mysqli_free_result($result) ;
$members = $odooClient->Read('res.partner', 
	[$ids], 
	['fields' => ['email', 'total_due']]) ;
$odoo_customers = array() ;
foreach($members as $memberOdoo) {
	$email =  strtolower($memberOdoo['email']) ;
	$odoo_customers[$email] = $memberOdoo ; // Let's build a dict indexed by the email addresses
}
?>
<h2>Gestion des membres</h2>
<?php
print("<b>Cotisation pour l'année $cotisationYear</b><br>");
?>
  <p>&nbsp;&nbsp;Type something to search the table for first names, last names , ref, ...</p>  
<?php	
  print("<input class=\"form-control\" id=\"id_SearchInput\" type=\"text\" placeholder=\"Search..\" value=\"$searchText\">");
?>
  <br>&nbsp;&nbsp;Display only:
  &nbsp;&nbsp;<input type="checkbox" class="form-check-input" id="id_FilterSelected" name="name_FilterSelected" value="Selected" onclick="filterSelected();" ><label for="id_FilterSelected">&nbsp;Selected</label>
  &nbsp;&nbsp;<input type="checkbox" class="form-check-input" id="id_FilterRows1" name="name_FilterRows1" value="Blocked" onclick="filterRows(1,'Blocked','');" ><label for="id_FilterRows1">&nbsp;Blocked</label>
  &nbsp;&nbsp;<input type="checkbox" class="form-check-input" id="id_FilterRows2" name="name_FilterRows2" value="negativeValue" onclick="filterRows(2,'','<');" ><label for="id_FilterRows2">&nbsp;Negative Value</label>
  &nbsp;&nbsp;<input type="checkbox" class="form-check-input" id="id_FilterRows3" name="name_FilterRows3" value="negativeValue" onclick="filterRows(3,'NotBlocked','<');" ><label for="id_FilterRows3">&nbsp;Negative Value & Not Blocked</label>
  &nbsp;&nbsp;<input type="checkbox" class="form-check-input" id="id_FilterRows4" name="name_FilterRows4" value="negativeValue" onclick="filterRows(4,'Blocked','>');" ><label for="id_FilterRows4">&nbsp;Positive Value & Blocked</label>
  <br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
  &nbsp;&nbsp;<input type="checkbox" class="form-check-input" id="id_FilterRows5" name="name_FilterRows5" value="sanscotisation" onclick="filterRows(5,'membre','sanscotisation');" ><label for="id_FilterRows5">&nbsp;Sans Cotisation</label>
  &nbsp;&nbsp;<input type="checkbox" class="form-check-input" id="id_FilterRows6" name="name_FilterRows6" value="membre" onclick="filterRows(6,'membre','nonnaviguant');" ><label for="id_FilterRows6">&nbsp;Membres non naviguant</label>
  &nbsp;&nbsp;<input type="checkbox" class="form-check-input" id="id_FilterRows7" name="name_FilterRows7" value="membre" onclick="filterRows(7,'membre','eleve');" ><label for="id_FilterRows7">&nbsp;Elèves</label>
  &nbsp;&nbsp;<input type="checkbox" class="form-check-input" id="id_FilterRows8" name="name_FilterRows8" value="membre" onclick="filterRows(8,'membre','pilote');" ><label for="id_FilterRows8">&nbsp;Pilotes</label>
  &nbsp;&nbsp;<input type="checkbox" class="form-check-input" id="id_FilterRows9" name="name_FilterRows9" value="membre" onclick="filterRows(9,'membre','effectif');" ><label for="id_FilterRows9">&nbsp;Membres effectifs</label>
  <br>
<?php
print("&nbsp;&nbsp;Actions:&nbsp;&nbsp;
	<button type=\"button\" class=\"btn btn-info btn-sm\" id=\"id_SubmitSelect\" onclick=\"submitSelect('SelectVisible')\">Select all visible</button> &nbsp;&nbsp;
	<button type=\"button\" class=\"btn btn-info btn-sm\" id=\"id_SubmitSelect\" onclick=\"submitSelect('Unselect')\">Unselect all</button> &nbsp;&nbsp;
	<button type=\"button\" class=\"btn btn-info btn-sm\" id=\"id_SubmitBlocked\" onclick=\"submitBlocked('$_SERVER[SCRIPT_NAME]','Block')\">Block</button> &nbsp;&nbsp;
    <button type=\"button\" class=\"btn btn-info btn-sm\" id=\"id_SubmitBlocked\" onclick=\"submitBlocked('$_SERVER[SCRIPT_NAME]', 'NotBlock')\">Unblock</button>&nbsp;&nbsp;
	<button type=\"button\" class=\"btn btn-info btn-sm\" id=\"id_SubmitDownloadMail\" onclick=\"submitDownloadMail('$_SERVER[SCRIPT_NAME]', 'CopyMail')\">Copy mails</button>&nbsp;&nbsp;");
	if(!$displayWebDeactivated) {
		print("<button type=\"button\" class=\"btn btn-info btn-sm\" id=\"id_SubmitUnactivated\" onclick=\"submitUnactivated('$_SERVER[SCRIPT_NAME]', 'Unactivated')\">Display Unactivated</button>&nbsp;&nbsp;");
	}
	else {
		print("<button type=\"button\" class=\"btn btn-info btn-sm\" id=\"id_SubmitUnactivated\" onclick=\"submitUnactivated('$_SERVER[SCRIPT_NAME]', 'Activated')\">Display Activated</button>&nbsp;&nbsp;");
	}
	print("<button type=\"button\" class=\"btn btn-info btn-sm\" id=\"id_SubmitExport\" onclick=\"submitExport('$_SERVER[SCRIPT_NAME]')\">Export</button>&nbsp;&nbsp;");
	print("<p></p>");
	print('<button type="button" class="btn btn-info btn-sm" onclick="window.location.href=\'gestionMembres_removed.php\'">Display Removed Members</button>');
?>
</br>
	<p></p>
<div class="table-responsive">
<table class="table table-striped table-hover table-bordered"> 
	<thead class="sticky-top">
<tr class="text-center">
<th class="select-checkbox text-end" onclick="sortTable(0, true)">#</th>
<th onclick="sortTable(1, true)">Jom Id</th>
<th onclick="sortTable(2, true)">Réf. Odoo</th>
<th onclick="sortTable(3, false)">Nom</th>
<th onclick="sortTable(4, false)">Prénom</th>
<th onclick="sortTable(5, false)">Photo</th>
<th onclick="sortTable(6, false)">Adresse</th>
<th onclick="sortTable(7, false)">Code</th>
<th onclick="sortTable(8, false)">Ville</th>
<th onclick="sortTable(9, false)">Pays</th>
<th onclick="sortTable(10, false)">Email</th>
<th onclick="sortTable(11, false)">Membre non-navigant</th>
<th onclick="sortTable(12, false)">Élève</th>
<th onclick="sortTable(13, false)">Pilote</th>
<th onclick="sortTable(14, false)">Occasionnel</th>
<th onclick="sortTable(15, false)">Membre Effectif</th>
<th onclick="sortTable(16, true)">Cotisation</th>
<th onclick="sortTable(17, true)">Solde</th>
<th onclick="sortTable(18, false)">Status</th>
<th onclick="sortTable(19, false)">Raison</th>
</tr>
</thead>
<tbody id="myTable">
<?php

// The subquery should retrieve the max date for this specific user...but it burns time
// TODO as now Odoo is well in full force, probably need to only process Odoo balance
$sql = "select distinct u.id as id, u.name as name, first_name, last_name, address, zipcode, city, country, avatar,
odoo_id, block, b_reason, u.email as email, 
bkf_amount, bkf_payment_date, bkf_invoice_date, ds_year, cm_company,
group_concat(group_id) as allGroups,
datediff(current_date(), b_when) as days_blocked
	from $table_users as u 
	join $table_user_usergroup_map on u.id=user_id 
	join $table_person as p on u.id=p.jom_id
    left join $table_dto_student on u.id=ds_jom_id
	left join $table_membership_fees on bkf_user = p.jom_id and bkf_year = $cotisationYear
	left join $table_blocked on u.id = b_jom_id
    left join $table_company_member on u.id=cm_member
	where group_id in ($joomla_member_group, $joomla_theory_student_group, $joomla_student_group, $joomla_pilot_group, $joomla_effectif_group, $joomla_flying_casual_group)
	group by user_id
	order by last_name, first_name" ;
//print("$sql<br>");
//print("<br>");
	$count=0;
	$result = mysqli_query($mysqli_link, $sql)
		or journalise(0, "F", "Cannot read members: " . mysqli_error($mysqli_link)) ;
	
	$memberCount=0;
	$studentCount=0;
	$effectifCount=0;
	$pilotCount=0;
	$occasionnelCount=0;
	$blockedCount=0;
	$soldeTotalPositif=0.0;
	$soldeTotalNegatif=0.0;
	$odooCount=0;
	$cotisationNonPayeCount=0; // TODO: this value is never used
	$cotisationPayeCount=0; // TODO: this value is never used
	$cotisationNonRenouveleeCount=0;
	$cotisationRenouveleeCount=0;
	
	while ($row = mysqli_fetch_array($result)) {
		$personid=$row['id'];
		$row['name'] = cleanHTML(db2web($row['name'])) ;
		if ($row['name'] === FALSE) 
			journalise($userId, 'E', "There was an error while converting \$row[name]") ; 
		$row['first_name'] = cleanHTML(db2web($row['first_name'])) ;
		$row['last_name'] = cleanHTML(db2web($row['last_name'])) ;
		$address=cleanHTML(db2web($row['address']));
		$code=cleanHTML(db2web($row['zipcode']));
		$ville=cleanHTML(db2web($row['city']));
		$pays=cleanHTML(db2web($row['country']));
		$email=cleanHTML(db2web($row['email']));		
		$nom=cleanHTML($row['last_name']);
		if($nom == "") $nom=cleanHTML($row['name']);
		$prenom=cleanHTML($row['first_name']);	
		if($row['last_name']=="") {
			$row['last_name']="xxxxx";
		}
		$photo="images/avatar.jpg";
		if (isset($row['avatar'])) {
			if (file_exists("../$avatar_root_directory/$row[avatar]"))
				$photo=$avatar_root_uri."/".$row['avatar'];
			else
				journalise($personid, "W", "Photo for $nom ($row[avatar]) does not exist") ;
		}
		$photo='<a href="'.$photo.'"><img style="object-fit: cover;" src="'.$photo.'" alt="photo" width="50" height="66"></a>';
		$groups = explode(',', $row['allGroups']) ;
		$effectif = (in_array($joomla_effectif_group, $groups)) ? 
			'<input class="form-check-input" type="checkbox" id="check-' . $personid . '-Effectif" checked>' 
			: '<input class="form-check-input" type="checkbox" id="check-' . $personid . '-Effectif">'  ;
		$pilot = (in_array($joomla_pilot_group, $groups)) ? 
			'<input class="form-check-input" type="checkbox" id="check-' . $personid . '-Pilot" checked>' 
			: '<input class="form-check-input" type="checkbox" id="check-' . $personid . '-Pilot">'  ;
		$student = (in_array($joomla_student_group, $groups)) ? 
			'<input class="form-check-input" type="checkbox" id="check-' . $personid . '-Student" checked>' 
			: '<input class="form-check-input" type="checkbox" id="check-' . $personid . '-Student">'  ;
		$occasionnel = (in_array($joomla_flying_casual_group, $groups)) ? 
			'<input class="form-check-input" type="checkbox" id="check-' . $personid . '-Occasionnel" checked><br>('.OF_getRegisterDate($personid).')'
			: '<input class="form-check-input" type="checkbox" id="check-' . $personid . '-Occasionnel">'  ;
		$status=db2web($row['b_reason']);
		$blocked=$row['block'];
		$promotionEleve="";
		$theoryStudent="";
		if(in_array($joomla_student_group, $groups) || in_array($joomla_theory_student_group, $groups)) {
			//print("personid=$personid: is a student or theory<br>");
			if(isset($row['ds_year']) && $row['ds_year']>2000) {
				$promotionEleve="<br>P".$row['ds_year'];
			}
			else {
				// TODO: replace 2026 with $membership_year (or $cotisationYear) ???
				$promotionEleve="<a class=\"tooltip\" href=\"javascript:void(0);\" 
					onclick=\"createCoursTheoriqueFunction('$_SERVER[SCRIPT_NAME]','CoursTheorique','" .
					str_replace("'", "\\'","$nom $prenom") . "','$personid',
					'2026')\">
					[2026?]<span class='tooltiptext'>Click pour facturer un cours theorique 2026</span>
				</a>";
			}
		}
		$company="";
		if(isset($row['cm_company'])) {
			$sqlCompany="SELECT * FROM $table_company WHERE c_id=".$row['cm_company'];
			//print("sqlCompany=$sqlCompany<br>");
			$resultCompany = mysqli_query($mysqli_link, $sqlCompany)
    			or journalise($userId, "E", "Cannot read $table_company: " . mysqli_error($mysqli_link)) ;
    		while ($rowCompany= mysqli_fetch_array($resultCompany)) {
				$company="<br>Company=".cleanHTML(db2web($rowCompany['c_name']));
				break;
			}
		}
		$odoo = (isset($odoo_customers[strtolower($row['email'])])) ? $odoo_customers[strtolower($row['email'])] : null ;
		if($blocked==1) {
			$status="Web désactivé";
			$pilot="";
			$student="";
			$occasionnel="";
			$effectif="";
		}
		else if($status!="") {
			//$blocked='&#x26D4;';
			$blocked=2;
		}
		else {
			/*
			if($blocked!=0) {
				$blocked=1;
			}
			else {
				//$blocked='&#x2714;';
				$blocked=0;
			}
			*/
		}
		if($status=="") $status="OK";
		if($blocked==1 || strpos($pilot, "checked") !== false || strpos($student, "checked") !== false || strpos($occasionnel, "checked") !== false) {
			$member='';
		}
		else {
			$member='<input class="form-check-input" type="checkbox" id="check-' . $personid . '-Member" checked disabled>' ;
			if(GM_IsMemberType($personid, "TheoryStudent")) {
				$member.="<br>TheoryStudent$promotionEleve";
			}
		}
		$solde=0.;
		if($odoo) {
			$solde=-$odoo['total_due'];
		}
		if(abs($solde)<0.01) $solde=0.0;
		
		//Don't display webdeactivated member 
		if(!$displayWebDeactivated && $blocked == 1) {
		   continue;
		}
		else if($displayWebDeactivated && $blocked != 1) {
		   continue;
		}
		$count++;
		$odooReference=$row['odoo_id'];
		if ($odooReference == "") {
			$odooReference="xxxxx";
		}
		else {
			$odooCount+=1;			
		}
		// If solde <0, number of day after the last invoice due date
		$dueDays=-1;
		$invoiceDueDate="";
		$dueDaysText="";
	
		if($solde<0.0) {
			$dueDays=OF_InvoiceDueDays($odooReference);	// TODO; this can be optimized by retrieving all due days in one query instead of one per member as well as te last invoice due date
			if($dueDays>0) {
				$dueDaysText="<span class=\"badge bg-danger\">$dueDays</span>";
				$invoiceDueDate="&#10071;Echéance facture dépassée: ".OF_LastInvoiceDueDate($odooReference)."$dueDaysText<br>";
			}
			else {
				$dueDaysText="<span class=\"badge bg-warning text-dark\">$dueDays</span>";
				$invoiceDueDate="Echéance facture: ".OF_LastInvoiceDueDate($odooReference)."$dueDaysText<br>";
			}

			//print("nom=$nom odooReference=$odooReference dueDayTime=$dueDays<br>");
		}

		$cotisation=$row['bkf_amount'];
		//if($personid==328) print("personid=$personid, cotisation=$cotisation<br>");
		$cotisationInvoiceDate="";
		if(isset($row['bkf_invoice_date'])) $cotisationInvoiceDate=$row['bkf_invoice_date'];
		$cotisationPaymentDate="";
		if(isset($row['bkf_payment_date'])) $cotisationPaymentDate=$row['bkf_payment_date'];
		if($cotisation!="") {
			if($cotisationPaymentDate!="") {
				$cotisationPayeCount+=1;	
			}
			else {
				$cotisationNonPayeCount+=1;
				$status.=" (&#10071;Cotisation non payée)";
			}
			$cotisation=$cotisation." €";
			$cotisationRenouveleeCount+=1;
		}
		else {
			if($blocked!=1) {
				// Web non désactivé
				$cotisation="?";
				$status.=" (&#10071;Cotisation non renouvelée)";
				$cotisationNonRenouveleeCount+=1;
			}
		}
		if($solde < 0.0) {
			$soldeTotalNegatif+=$solde;
		}
		else {
			$soldeTotalPositif+=$solde;
		}
		$rowStyle="";
		if($solde<0.0) {
			$rowStyle="class='text-warning'";
		}
		if($blocked==2) {
			$rowStyle="class='text-danger'";	
		}
		else if($blocked==1) {
			$rowStyle="class='text-info'";	
		}
		if($blocked!=1) {
			if(strpos($member, "checked") !== false) $memberCount++;
			if(strpos($student, "checked") !== false) $studentCount++;
			if(strpos($pilot, "checked") !== false) $pilotCount++;
			if(strpos($occasionnel, "checked") !== false) $occasionnelCount++;
			if(strpos($effectif, "checked") !== false) $effectifCount++;
		}
		if($blocked == 2) $blockedCount++;
		print("<tr style='text-align: right' $rowStyle>
			<td><input type=\"checkbox\"> $count</td>
		    <td style='text-align: right;'>$personid&nbsp;
				<a class=\"tooltip\" href=\"javascript:void(0);\" 
					onclick=\"deactivateMemberFunction('$_SERVER[SCRIPT_NAME]','deactivate','" .
					str_replace("'", "\\'","$nom $prenom") . "','$personid')\">
					<i class=\"bi bi-trash text-danger\"></i><span class='tooltiptext'>Click pour supprimer le membre</span>
					</a></td>");
		print("<td style='text-align: left;'><a class=\"tooltip\" href=\"mobile_ledger.php?user=$personid\">$odooReference<span class='tooltiptext'>Click pour afficher les opérations comptables</span></a></td>
			<td style='text-align: left;'><a class=\"tooltip\" href=\"mobile_profile.php?displayed_id=$personid\">$row[last_name]<span class='tooltiptext'>Click pour editer le profile</span></a></td>
			<td style='text-align: left;'>$row[first_name]</td>
			<td style='text-align: left;'>$photo</td>
			<td style='text-align: left;'>$address</td>
			<td style='text-align: left;'>$code</td>
			<td style='text-align: left;'>$ville</td>
			<td style='text-align: left;'>$pays</td>
			<td style='text-align: left;'>$email</td>
			<td style='text-align: center;'>$member</td>
			<td style='text-align: center;'>$student$promotionEleve</td>
			<td style='text-align: center;'>$pilot</td>
			<td style='text-align: center;'>$occasionnel</td>
			<td style='text-align: center;'>$effectif</td>");

		// Cotisation column. Nothing if web déactivé
		if($blocked!=1) {
			if($cotisationInvoiceDate!="") {
				print("<td style='text-align: center;'>$cotisation</td>");
			}
			else {
				if($cotisation!="") {
					$cotisation="[".$cotisation."]";
				}
				$isMember = (strpos($member, "checked") !== false) ? 'true' : 'false';
				print("<td style=\"text-align: center;\" class=\"text-danger\">
				<a class=\"tooltip\" href=\"javascript:void(0);\" 
					onclick=\"createCotisationFunction('$_SERVER[SCRIPT_NAME]','Cotisation','" .
					str_replace("'", "\\'","$nom $prenom") . "','$personid',
					$isMember)\">
					$cotisation<span class='tooltiptext'>Click pour facturer une cotisation</span>
				</a>
				</td>");			
			}
		}
		else {
			// Nothing if web déactivé
			print("<td></td>");
		}
		$soldeText="";
		$soldeStyle="";
	
		if($solde<0.0) {
			$soldeStyle=' class="text-danger" ';
		}
		if($odoo) {
			$soldeText=number_format($solde,2,",",".")." €";
		}
		print("<td $soldeStyle>$soldeText</td>");				
		if($blocked==2) {
			print("<td style='text-align: center;font-size: 17px;' class='text-danger'>
			<a class=\"tooltip\" href=\"javascript:void(0);\" onclick=\"blockFunction('$_SERVER[SCRIPT_NAME]','Unblock','" .
				str_replace("'", "\\'","$nom $prenom") . "','$personid','$solde')\">&#x26D4;<span class='tooltiptext'>Click pour DEBLOQUER</span>
				<span class=\"badge text-bg-info\"><i class=\"bi bi-calendar3\"></i>&nbsp;$row[days_blocked]</span></a></td>");
		}
		else if($blocked==1){
			// X rouge
			print("<td style='text-align: center;font-size: 15px;' class='text-danger'>&#10060;</td>");		
		}
		else {
			print("<td style='text-align: center;font-size: 17px;' class='text-success'>
				<a class=\"tooltip\" href=\"javascript:void(0);\" onclick=\"blockFunction('$_SERVER[SCRIPT_NAME]','Block','" .
				str_replace("'", "\\'","$nom $prenom") . "','$personid','$solde')\">&#x2714;<span class='tooltiptext'>Click pour BLOQUER</span></a></td>");
		}
		print("<td style='text-align: left;'>$invoiceDueDate$status$company</td>");
		/*
		print("<td style='text-align: left;'><select id='id_blocked_$personid' name='blocked_$personid'>
			<option value='OK'>$status</option>
		<option value='B1'>Solde trop négatif</option>
		<option value='B2'>Cotisation non payée</option>
		</select></td>");
		*/
		print("</tr>\n");
	}
	print("<tr style='text-align: center;' class='text-bg-info'>
		<td>Total</td>
	    <td></td>");
	print("<td>$odooCount</td>
		<td>$count</td>
		<td></td>
		<td></td>
		<td></td>
		<td></td>
		<td></td>
		<td></td>
		<td></td>
		<td>$memberCount</td>
		<td>$studentCount</td>
		<td>$pilotCount</td>
		<td>$occasionnelCount</td>
		<td>$effectifCount</td>
		<td><div class='text-danger'>[$cotisationNonRenouveleeCount]</div><div>/$cotisationRenouveleeCount</div></td>");
		$soldeTotalPositifText=number_format($soldeTotalPositif,2,",",".");
		$soldeTotalNegatifText=number_format($soldeTotalNegatif,2,",",".");
		print("<td style='text-align: right;'><div>+$soldeTotalPositifText €/</div><div class='text-danger'>$soldeTotalNegatifText €</div></td>");
		print("<td>$blockedCount</td>
		<td></td>
		</tr>\n");
?>
</tbody>
</table>
</div>
<?php
// Tools in PHP

// Change a user of group
function GM_SetMemberGroup(int $personId, string $memberType, string $checked) : void
{
	global $joomla_member_group,$joomla_student_group,$joomla_pilot_group,$joomla_effectif_group,$joomla_flying_casual_group;
	global $userId;
	global $mysqli_link,$table_user_usergroup_map;
	//print("SetMemberGroup($personId, $memberType, $checked): Started");
	switch($memberType) {
		case 'Effectif':
			$groupId = $joomla_effectif_group;
			break;
		case 'Member':
			$groupId = $joomla_member_group;
			break;
		case 'Occasionnel':
			$groupId = $joomla_flying_casual_group;
			break;
		case 'Student':
			$groupId = $joomla_student_group;
			break;
		case 'Pilot':
			$groupId = $joomla_pilot_group;
			break;
		default:
			journalise($userId, "F", "Unknown group, $memberType, for checkbox toggling: " . $_REQUEST['checkboxId']) ;
			exit ; // Useless except for some syntax checkers ;-)
			break;
	}
	if ($checked == 'true') {
		// Add to group
		mysqli_report(MYSQLI_REPORT_OFF); // Disable exceptions (could also use try-catch)
		$rc = mysqli_query($mysqli_link, "INSERT INTO $table_user_usergroup_map (user_id, group_id) 
			VALUES ($personId, $groupId)") ;
		if ($rc === FALSE)
			if (mysqli_errno($mysqli_link) == 1062) {
				// Duplicate entry, i.e., already in group
				journalise($userId, 'W', "User $personId already in group $groupId/$memberType") ;
				print("<div class=\"alert alert-warning\" role=\"alert\">
 				 User $personId is already in group $groupId/$memberType.</div>");
			} else 
				journalise($userId, 'F', "Cannot add user $personId to group $groupId/$memberType: " . mysqli_error($mysqli_link)) ;
		else {
			journalise($userId, 'I', "User $personId added to group $groupId/$memberType") ;
			print("<div class=\"alert alert-info\" role=\"alert\">
 				 User $personId added to group $groupId/$memberType.</div>");
		}
	} else if ($checked == 'false') {
		// Remove from group
		mysqli_query($mysqli_link, "DELETE FROM $table_user_usergroup_map 
			WHERE user_id = $personId AND group_id = $groupId")
			or journalise($userId, 'F', "Cannot remove user $personId from group $groupId: " . mysqli_error($mysqli_link)) ;
		journalise($userId, 'I', "User $personId removed from group $groupId/$memberType") ;
		print("<div class=\"alert alert-info\" role=\"alert\">
 			 User $personId removed from group $groupId/$memberType.</div>");
	} else {
		journalise($userId, "E", "Strange value for checkbox toggling: " . $checked) ;
	}

	// Specific use case
	//If a member become Pilot it is no more Student
	if($memberType=="Pilot" && $checked=='true') {
		if(GM_IsMemberType($personId, "Student")) {
    		GM_SetMemberGroup($personId, "Student", 'false') ;
		}
    }
	if($memberType=="Student" && $checked=='true') {
		if(GM_IsMemberType($personId, "Pilot")) {
    		GM_SetMemberGroup($personId, "Pilot", 'false') ;
		}
    }
	// TODO send an email to personId to inform him of the change
}

// Check the type of a person
function GM_IsMemberType(int $personId, string $memberType): bool
{

	global $joomla_member_group,$joomla_student_group,$joomla_pilot_group,$joomla_effectif_group,$joomla_flying_student_group,$joomla_theory_student_group;
	global $userId;
	global $mysqli_link,$table_user_usergroup_map;

	//print("GM_IsMemberType($personId, $memberType): Started<br>");
	switch($memberType) {
		case 'Member':
			$groupId = $joomla_member_group;
			break;
		case 'Student':
			$groupId = $joomla_student_group;
			break;
		case 'TheoryStudent':
			$groupId = $joomla_theory_student_group;
			break;
		case 'FlyingStudent':
			$groupId = $joomla_flying_student_group;
			break;
		case 'Pilot':
			$groupId = $joomla_pilot_group;
			break;
		case 'Effectif':
			$groupId = $joomla_effectif_group;
			break;
		default:
			print("%%%ERROR:GM_IsMemberType: Unknown member type $memberType") ;
			return false;
	}
	$sql="SELECT * FROM $table_user_usergroup_map WHERE user_id=$personId AND group_id=$groupId";
	//print("GM_IsMemberType:sql=$sql<br>");
	$result = mysqli_query($mysqli_link, $sql)
    		or journalise($userId, "E", "Cannot read $table_user_usergroup_map: " . mysqli_error($mysqli_link)) ;
    while ($row = mysqli_fetch_array($result)) {
		//print("GM_IsMemberType:return true<br>");
		return true;
	}
	//print("GM_IsMemberType:return false<br>");
	return false;
}
?>
</body>
</html>