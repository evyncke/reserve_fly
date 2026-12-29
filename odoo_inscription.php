<?php
/*
   Copyright 2023-2026 Patrick Reginster

   Licensed under the Apache License, Version 2.0 (the "License");
   you may not use this file except in compliance with the License.
   You may obtain a copy of the License at

       http://www.apache.org/licenses/LICENSE-2.0

   Unless required by applicable law or agreed to in writing, software
   distributed under the License is distributed on an "AS IS" BASIS,
   WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
   See the License for the specific language governing permissions and
   limitations under the License.


   Introduction of a new member in DB

   Tables company: (tables $table_company et $table_company_member).
*/

require_once "dbi.php" ;
require_once __DIR__.'/odooFlight.class.php';

MustBeLoggedIn() ;
if (!($userIsAdmin or $userIsBoardMember or $userIsInstructor or $userId == 348)) journalise($userId, "F", "This admin page is reserved to administrators") ;

$header_postamble = "
<script>
  var default_member=$userId;
</script>
<script src=\"js/odoo_inscription.js\"></script>" ;
$body_attributes = 'onload=init();odooInscriptionMain();' ;
require_once 'mobile_header5.php' ;
//require_once 'mobile_tools.php' ;

// Read one request parameter: strip HTML/control chars (stored XSS) then escape for SQL (SQL injection)
function requestValue(string|null $name): string|null {
    global $mysqli_link ;
    return mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST[$name] ?? null)) ;
}

$prenom="";
$nom="";
$username="";
$password="Rapcs123!";
$datenaissance="";
$email="";
$odooid="";
$telephone="";
$adresse="";
$codepostal="";
$ville="";
$pays="Belgique";
$motivation="";
$typemembre="none";
$qualification="";
$licence="";
$validitemedicale="";
$validiteelp="";
$courstheorique="";
$cotisation="";
$caution="";
$dateinscription="";
$factureodoo="oui";
$societe="non";
$nomsociete="";
$bcesociete="";
$adressesociete="";
$codepostalsociete="";
$villesociete="";
$payssociete="Belgique";
$contactnom="";
$contactlien="";
$contactphone="";  
$contactmail="";
if (isset($_REQUEST['createmember']) and $_REQUEST['createmember'] == 'create') {
    $prenom=requestValue('prenom');
    $nom=requestValue('nom');
    $username=requestValue('username');
    $password=requestValue('password');
    $datenaissance=requestValue('datenaissance');
    $email=requestValue('email');
    $odooid=requestValue('odooid');
    $telephone=requestValue('telephone');
    $adresse=requestValue('adresse');
    $codepostal=requestValue('codepostal');
    $ville=requestValue('ville');
    $pays=requestValue('pays');
    $motivation=requestValue('motivation');
    $typemembre=requestValue('typemembre');
    if(isset($_REQUEST['qualification'])) $qualification=requestValue('qualification');
    if(isset($_REQUEST['licence'])) $licence=requestValue('licence');
    if(isset($_REQUEST['validitemedicale'])) $validitemedicale=requestValue('validitemedicale');
    if(isset($_REQUEST['validiteelp'])) $validiteelp=requestValue('validiteelp');
    if(isset($_REQUEST['courstheorique'])) $courstheorique=requestValue('courstheorique');
    if(isset($_REQUEST['caution'])) $caution=requestValue('caution');
    $cotisation=requestValue('cotisation');
    $dateinscription=requestValue('dateinscription');
    $factureodoo=requestValue('factureodoo');
    $societe=requestValue('societe');
    if(isset($_REQUEST['nomsociete'])) $nomsociete=requestValue('nomsociete');
    if(isset($_REQUEST['bcesociete'])) $bcesociete=requestValue('bcesociete');
    if(isset($_REQUEST['adressesociete'])) $adressesociete=requestValue('adressesociete');
    if(isset($_REQUEST['codepostalsociete'])) $codepostalsociete=requestValue('codepostalsociete');
    if(isset($_REQUEST['villesociete'])) $villesociete=requestValue('villesociete');
    if(isset($_REQUEST['payssociete'])) $payssociete=requestValue('payssociete');
    $contactnom=requestValue('contactnom');
    $contactlien=requestValue('contactlien');
    $contactphone=requestValue('contactphone');
    $contactmail=requestValue('contactmail');
 
    $error=OF_CreateNewMember( 
            $prenom,
            $nom,
            $username,
            $password,
            $datenaissance,
            $email,
            $odooid,
            $telephone,
            $adresse,
            $codepostal,
            $ville,
            $pays,
            $motivation,
            $typemembre,
            $qualification,
            $licence,
            $validitemedicale,
            $validiteelp,
            $courstheorique,
            $cotisation,
            $caution,
            $dateinscription,
            $factureodoo,
            $societe,
            $nomsociete,
            $bcesociete,
            $adressesociete,
            $codepostalsociete,
            $villesociete,
            $payssociete,
            $contactnom,
            $contactlien,
            $contactphone,
            $contactmail
    );
    if($error!="") {
    		print("<div class=\"alert alert-warning\" role=\"alert\">
 				 Member $prenom $nom is not created. Error=$error</div>");
    }
    else {
   		print("<div class=\"alert alert-info\" role=\"alert\">
 				 Member $prenom $nom is added correctly in the DB and in ODOO.<br>
                 Don't forget to save the pdf in OneDrive and adapt the file members.xlsx in OneDrive</div>");
    }
}
?>
<h2>Formulaire d'ajout d'un nouveau membre (Année <?=$membership_year?>)</h2>
<h3>Today this page can be used only to create a new member in <?=  SITE_SHORT_NAME ?> tables and in Odoo</h3>
<h4>To edit a member: Use the page <a href="<?= SITE_URL ?>gestionMembres.php">GestionMembres</a></h4>

<div class="container-fluid">
<form action="<?=$_SERVER['SCRIPT_NAME']?>" method="post" enctype="multipart/form-data">
<div class="row mb-3">
	<label for="id_prenom" class="col-12 col-md-3 col-form-label">&nbsp;Prénom nom:</label>
	<div class="col-12 col-md-6">
 		<input type="text" class="form-control mb-2" name="prenom" id="id_prenom" required autocomplete="off" placeholder="Prénom" value="<?=$prenom?>">
		<input type="text" class="form-control" name="nom" id="id_nom" required autocomplete="off" placeholder="Nom" value="<?=$nom?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label for="id_username" class="col-12 col-md-3 col-form-label">&nbsp;Username &amp; Password:</label>
	<div class="col-12 col-md-6">
 		<input type="text" class="form-control mb-2" name="username" id="id_username" required autocomplete="off" placeholder="pnom" value="<?=$username?>">
		<input type="password" class="form-control" name="password" id="id_password" required autocomplete="new-password" placeholder="Pnom123!" value="<?=$password?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label for="id_datenaissance" class="col-12 col-md-3 col-form-label">&nbsp;Date naissance:</label>
	<div class="col-12 col-md-6">
 		<input type="date" class="form-control" name="datenaissance" id="id_datenaissance" placeholder="jj/mm/aaaa" value="<?=$datenaissance?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label for="id_email" class="col-12 col-md-3 col-form-label">&nbsp;Email:</label>
	<div class="col-12 col-md-6">
 		<input type="email" class="form-control" name="email" id="id_email" required autocomplete="off" placeholder="e-mail address" value="<?=$email?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label for="id_odooid" class="col-12 col-md-3 col-form-label">&nbsp;odoo_id (Si le nouveau membre existe déjà dans ODOO):</label>
	<div class="col-12 col-md-6">
 		<input type="texte" class="form-control" name="odooid" id="id_odooid" autocomplete="off" placeholder="odooid (si existe déjà)" value="<?=$odooid?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label for="id_adresse" class="col-12 col-md-3 col-form-label">&nbsp;Adresse:</label>
	<div class="col-12 col-md-6">
 		<input type="text" class="form-control" name="adresse" id="id_adresse" placeholder="rue xxxxx, 11/51" value="<?=$adresse?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label for="id_codepostal" class="col-12 col-md-3 col-form-label">&nbsp;Code Postal:</label>
	<div class="col-12 col-md-6">
 		<input type="text" inputmode="numeric" class="form-control" name="codepostal" id="id_codepostal" placeholder="4000" value="<?=$codepostal?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label for="id_ville" class="col-12 col-md-3 col-form-label">&nbsp;Ville:</label>
	<div class="col-12 col-md-6">
 		<input type="text" class="form-control" name="ville" id="id_ville" placeholder="Spa" value="<?=$ville?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label for="id_pays" class="col-12 col-md-3 col-form-label">&nbsp;Pays:</label>
	<div class="col-12 col-md-6">
 		<input type="text" class="form-control" name="pays" id="id_pays" placeholder="Belgique" value="<?=$pays?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label for="id_telephone" class="col-12 col-md-3 col-form-label">&nbsp;Téléphone:</label>
	<div class="col-12 col-md-6">
 		<input type="tel" class="form-control" name="telephone" id="id_telephone" autocomplete="off" placeholder="+324********" value="<?=$telephone?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label for="id_motivation" class="col-12 col-md-3 col-form-label">&nbsp;Motivations:</label>
	<div class="col-12 col-md-6">
          <textarea name="motivation" class="form-control" id="id_motivation" rows="5" placeholder="Décrire ses motivations"><?=htmlspecialchars($motivation)?></textarea>
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label for="id_typemembre" class="col-12 col-md-3 col-form-label">&nbsp;Type de membre:</label>
	<div class="col-12 col-md-6">
        <select name="typemembre" id="id_typemembre" class="form-select">
            <option value="none">Choisir un type de membre</option>
            <option value="nonnaviguant" <?=($typemembre=="nonnaviguant") ? "selected" :""?>>Membre non-naviguant</option>
            <option value="eleve" <?=($typemembre=="eleve") ? "selected" :""?>>Elève</option>
            <option value="pilote"<?=($typemembre=="pilote") ? "selected" :""?>>Pilote</option>
            <option value="occasionnel"<?=($typemembre=="occasionnel") ? "selected" :""?>>Naviguant occasionnel</option>
        </select>
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3" id="id_qualification_row">
	<label for="id_qualification" class="col-12 col-md-3 col-form-label">&nbsp;Qualification:</label>
	<div class="col-12 col-md-6">
        <select name="qualification" id="id_qualification" class="form-select">
            <option value="none">Choisir une qualification</option>
            <option value="PPL" <?=($qualification=="PPL") ? "selected" :""?>>PPL</option>
            <option value="LAPL"<?=($qualification=="LAPL") ? "selected" :""?>>LAPL</option>
            <option value="CPL" <?=($qualification=="CPL") ? "selected" :""?>>CPL</option>
            <option value="ATPL" <?=($qualification=="ATPL") ? "selected" :""?>>ATPL</option>
        </select>
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3" id="id_licence_row">
	<label for="id_licence" class="col-12 col-md-3 col-form-label">&nbsp;Licence Nº:</label>
	<div class="col-12 col-md-6">
 		<input type="text" class="form-control" name="licence" id="id_licence" placeholder="BExxxxxxx" value="<?=$licence?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3" id="id_validitemedicale_row">
	<label for="id_validitemedicale" class="col-12 col-md-3 col-form-label">&nbsp;Validité médicale:</label>
	<div class="col-12 col-md-6">
 		<input type="date" class="form-control" name="validitemedicale" id="id_validitemedicale" placeholder="jj/mm/aaaa" value="<?=$validitemedicale?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3" id="id_validiteelp_row">
	<label for="id_validiteelp" class="col-12 col-md-3 col-form-label">&nbsp;Validite ELP:</label>
	<div class="col-12 col-md-6">
 		<input type="date" class="form-control" name="validiteelp" id="id_validiteelp" placeholder="jj/mm/aaaa" value="<?=$validiteelp?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3" id="id_courstheorique_row">
	<label for="id_courstheorique" class="col-12 col-md-3 col-form-label">&nbsp;Participation cours théorique (Session <?=$membership_year?>):</label>
	<div class="col-12 col-md-6">
        <select name="courstheorique" id="id_courstheorique" class="form-select">
            <option value="none">Choisir</option>
            <option value="oui" <?=($courstheorique=="oui") ? "selected" :""?>>Oui</option>
            <option value="non" <?=($courstheorique=="non") ? "selected" :""?>>Non</option>
        </select>
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label for="id_dateinscription" class="col-12 col-md-3 col-form-label">&nbsp;Date d'inscription:</label>
	<div class="col-12 col-md-6">
 		<input type="date" class="form-control" name="dateinscription" id="id_dateinscription" placeholder="jj/mm/aaaa" value="<?=$dateinscription?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label for="id_cotisation" class="col-12 col-md-3 col-form-label">&nbsp;Cotisation(€):</label>
	<div class="col-12 col-md-6">
 		<input type="text" inputmode="decimal" class="form-control" name="cotisation" id="id_cotisation" placeholder="270" value="<?=$cotisation?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3" id="id_caution_row">
	<label for="id_caution" class="col-12 col-md-3 col-form-label">&nbsp;Caution:</label>
	<div class="col-12 col-md-6">
        <select name="caution" id="id_caution" class="form-select">
            <option value="none">Choisir</option>
            <option value="oui" <?=($caution=="oui") ? "selected" :""?>>Oui - 200€</option>
            <option value="non" <?=($caution=="non") ? "selected" :""?>>Non</option>
        </select>
	</div> <!-- col -->
</div> <!-- row -->


<!-- Société -->
<div class="row mb-3" id="id_societe_row">
	<label for="id_societe" class="col-12 col-md-3 col-form-label">&nbsp;Société associée au membre:</label>
	<div class="col-12 col-md-6">
        <select name="societe" id="id_societe" class="form-select">
            <option value="oui" <?=($societe=="oui") ? "selected" :""?>>Oui</option>
            <option value="non" <?=($societe=="non") ? "selected" :""?>>Non</option>
        </select>
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3" id="id_nomsociete_row">
	<label for="id_nomsociete" class="col-12 col-md-3 col-form-label">&nbsp;Nom société:</label>
	<div class="col-12 col-md-6">
 		<input type="text" class="form-control" name="nomsociete" id="id_nomsociete" placeholder="nom société" value="<?=$nomsociete?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3" id="id_bcesociete_row">
	<label for="id_bcesociete" class="col-12 col-md-3 col-form-label">&nbsp;TVA société:</label>
	<div class="col-12 col-md-6">
 		<input type="text" class="form-control" name="bcesociete" id="id_bcesociete" placeholder="BE0XXXXXXXXXXXX" value="<?=$bcesociete?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3" id="id_adressesociete_row">
	<label for="id_adressesociete" class="col-12 col-md-3 col-form-label">&nbsp;Adresse société:</label>
	<div class="col-12 col-md-6">
 		<input type="text" class="form-control" name="adressesociete" id="id_adressesociete" placeholder="rue xxxxx, 11/51" value="<?=$adressesociete?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3" id="id_codepostalsociete_row">
	<label for="id_codepostalsociete" class="col-12 col-md-3 col-form-label">&nbsp;Code Postal société:</label>
	<div class="col-12 col-md-6">
 		<input type="text" inputmode="numeric" class="form-control" name="codepostalsociete" id="id_codepostalsociete" placeholder="4000" value="<?=$codepostalsociete?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3" id="id_villesociete_row">
	<label for="id_villesociete" class="col-12 col-md-3 col-form-label">&nbsp;Ville société:</label>
	<div class="col-12 col-md-6">
 		<input type="text" class="form-control" name="villesociete" id="id_villesociete" placeholder="Spa" value="<?=$villesociete?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3" id="id_payssociete_row">
	<label for="id_payssociete" class="col-12 col-md-3 col-form-label">&nbsp;Pays société:</label>
	<div class="col-12 col-md-6">
 		<input type="text" class="form-control" name="payssociete" id="id_payssociete" placeholder="Belgique" value="<?=$payssociete?>">
	</div> <!-- col -->
</div> <!-- row -->

<div class="row mb-3">
	<label for="id_contactnom" class="col-12 col-md-3 col-form-label">&nbsp;Personne de contact:</label>
	<div class="col-12 col-md-6">
 		<input type="text" class="form-control" name="contactnom" id="id_contactnom" placeholder="Prénom Nom" value="<?=$contactnom?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label for="id_contactlien" class="col-12 col-md-3 col-form-label">&nbsp;Lien avec la personne de contact:</label>
	<div class="col-12 col-md-6">
 		<input type="text" class="form-control" name="contactlien" id="id_contactlien" placeholder="Conjoint(e))" value="<?=$contactlien?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label for="id_contactphone" class="col-12 col-md-3 col-form-label">&nbsp;Téléphone de la personne de contact:</label>
	<div class="col-12 col-md-6">
 		<input type="tel" class="form-control" name="contactphone" id="id_contactphone" autocomplete="off" placeholder="+324xxxxxxxxxx" value="<?=$contactphone?>">
	</div> <!-- col -->
</div> <!-- row --><div class="row mb-3">
	<label for="id_contactmail" class="col-12 col-md-3 col-form-label">&nbsp;Email de la personne de contact:</label>
	<div class="col-12 col-md-6">
  		<input type="email" class="form-control" name="contactmail" id="id_contactmail" autocomplete="off" placeholder="xxxxx@gmail.com" value="<?=$contactmail?>">	
    </div> <!-- col -->
</div> <!-- row -->

<!--- Bouton envoie -->
<div class="row mb-3">
	<label for="id_factureodoo" class="col-12 col-md-3 col-form-label">&nbsp;Génération facture odoo: <span id="id_valeurfacture">xxxx€</span></label>
	<div class="col-12 col-md-6">
        <select name="factureodoo" id="id_factureodoo" class="form-select">
            <option value="none">Choisir</option>
            <option value="oui" <?=($factureodoo=="oui") ? "selected" :""?>>Oui</option>
            <option value="non" <?=($factureodoo=="non") ? "selected" :""?>>Non</option>
        </select>
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
    <div class="col-auto offset-sm-4">
        <button type="submit" id="id_createmember" name="createmember" value="create" class="btn btn-primary">Create new Member</button>
    </div><!-- col -->
</div><!-- row -->
</form>
</div><!-- container -->
</body>
</html>