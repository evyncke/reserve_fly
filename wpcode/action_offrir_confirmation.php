<?php
/*
   Copyright 2026 Patrick Reginster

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

// Need to get the META_PIXEL_ID
require_once ('/home/spaavie/www/resa/dbi.php');
require ('/home/spaavie/www/resa/wpcode/confirmation_tools.php');
require_once ('/home/spaavie/www/resa/mobile_tools.php');?>
<!DOCTYPE html>
<html>
<head>
<!-- Meta Pixel Code -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '<?=META_PIXEL_ID?>');
fbq('track', 'PageView');
</script>
<noscript><img height="1" width="1" style="display:none"
src="https://www.facebook.com/tr?id=<?=META_PIXEL_ID?>&ev=PageView&noscript=1" /></noscript>
<!-- End Meta Pixel Code -->
<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=AW-17776877434"></script>
<script>
	window.dataLayer = window.dataLayer || [];
	function gtag(){dataLayer.push(arguments);}
	gtag('js', new Date());
	gtag('config', 'AW-17776877434');
</script>
<script>
	function goBack() {
		window.history.back();
	}
</script>
<title>Résumé de votre demande</title>
<!-- Matomo -->
<script type="text/javascript">
  var _paq = window._paq = window._paq || [];
  /* tracker methods like "setCustomDimension" should be called before "trackPageView" */
  _paq.push(["setDocumentTitle", document.domain + "/" + document.title]);
  _paq.push(["setDomains", ["*.spa-aviation.be","*.ebsp.be","*.m.ebsp.be","*.m.spa-aviation.be","*.resa.spa-aviation.be"]]);
  _paq.push(['enableHeartBeatTimer']);
  _paq.push(["setCookieDomain", "*.spa-aviation.be"]);
  _paq.push(['trackPageView']);
  _paq.push(['enableLinkTracking']);
  (function() {
    var u="//www.spa-aviation.be";
    _paq.push(['setTrackerUrl', u+'matomo.php']);
    _paq.push(['setSiteId', '1']);
    var d=document, g=d.createElement('script'), s=d.getElementsByTagName('script')[0];
    g.type='text/javascript'; g.async=true; g.src=u+'matomo.js'; s.parentNode.insertBefore(g,s);
  })();
</script>
<!-- End Matomo Code -->
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background-color:#103B5C;">
<?php
print("<h1 class=\"display-6 fw-bold mt-4 mb-2\" style=\"color:white;\">Confirmation d'un bon cadeau</h1>");
print('<div class="container">');
rapcs_offrir_confirmation();
print('</div>');
?>
</body>
</html>
<?php
function rapcs_offrir_confirmation() {

  //var_dump($_POST);
  //print("<br>");
  if(count($_POST)==0) {
    journalise(0, 'D', "Discovery flight: No inputs : aborted") ;
    ob_start();
    var_dump($_SERVER);
    $dump = ob_get_clean();
    smtp_mail("patrick.reginster@gmail.com", "Offrir flight: No inputs : aborted", "Offrir flight: No inputs : aborted action_offrir_confirmation.php\n$dump");
    return;
  }
  // Get Inputs
  // Closed lists: anything else is rejected (typeofgift) or replaced by a default
  $language=in_array(postRaw("form_language"), array('french', 'english'), true) ? postRaw("form_language") : 'french';
  $typeofgift=postRaw("typeofgift");
  $inputs_ok = in_array($typeofgift, array('vol_initiation', 'vol_decouverte', 'bon_valeur'), true) ;
  if (! $inputs_ok)
    $typeofgift = '' ; // chechFlyInputs() will refuse it
  // Number of passengers: 1..3 (1..2 for an initiation flight), 1 for a voucher
  $numberofpassagers=1;
  if ($typeofgift != 'bon_valeur') {
    $max_pax = ($typeofgift == 'vol_initiation') ? 2 : 3 ;
    $pax_raw = postRaw("numberofpassagers") ;
    if (ctype_digit($pax_raw) and strlen($pax_raw) <= 2 and (int) $pax_raw >= 1 and (int) $pax_raw <= $max_pax)
      $numberofpassagers = (int) $pax_raw ;
    else
      $inputs_ok = false ;
  }
  $firstname1=postText("firstname1", 60);
  $lastname1=postText("lastname1", 60);
  $nomdemandeur=$firstname1." ".$lastname1;
  $firstname2=postText("firstname2", 60);
  $lastname2=postText("lastname2", 60);
  $nomdestinataire=$firstname2." ".$lastname2;
  $circuitnumber=0;
  $circuit_raw=postRaw("circuit");
  if(ctype_digit($circuit_raw) and strlen($circuit_raw) <= 3) {
    // Must be a known circuit (the form posts the index, the table is shifted by one)
    $circuitnumber=intval($circuit_raw)+1;
    if (circuit_name($circuitnumber) === '')
      $circuitnumber=0;
  }
  if ($typeofgift == 'vol_decouverte' and $circuitnumber == 0)
    $inputs_ok = false ; // a circuit is mandatory for a discovery flight
  $circuit=circuit_name($circuitnumber);
  // Amount to pay: a plain decimal number only (it ends up in HTML, in the mail and in the EPC QR code)
  $valeur_versement=trim(postRaw("valeur_virement"));
  if (preg_match('/^\d{1,5}(\.\d{1,2})?$/', $valeur_versement) !== 1)
    $inputs_ok = false ;
  $destinataire_option_name="";
  if(in_array(postRaw("nom_destinataire"), array('demandeur cadeau', 'destinataire cadeau'), true)) {
    $destinataire_option_name=postRaw("nom_destinataire");
  }
  $rue=postText("rue", 100);
  $codepostal=postText("codepostal", 12);
  $ville=postText("ville", 60);
  $pays=postText("pays", 60);
  $contactmail=postText("contactmail", 254);
  $contactphone=postText("contactphone", 30);
  $destinatairemail=postText("destinatairemail", 254);
  $destinatairephone=postText("destinatairephone", 30);
  $voldansles12mois=(postRaw("voldansles12mois") === "oui") ? "oui" : "non";
  $remarque=postText("remarque", 2000, true);
  $messageforgift=postText("message", 2000, true);
  $rapcsmember="non";
  if($voldansles12mois=="oui") {
    $rapcsmember="oui";
  }
  $remarques=explode ( "\n" ,$remarque);
  $messagesforgift=explode ( "\n" ,$messageforgift);
  $today = date("j-n-Y"); 

/* Date= tommorow */

  // Check Inputs
  if(!$inputs_ok or !chechFlyInputs(
      $typeofgift,
      $lastname1, $firstname1,
      $lastname2, $firstname2,
      $contactmail,
      $contactphone,
      $destinatairemail,
      $destinatairephone,
      $numberofpassagers,
      $circuitnumber,
      $remarque,
      $messageforgift,
      $rue,
      $codepostal,
      $ville,
      $pays)) {
        journalise(0, 'D', "Discovery flight ($typeofgift) Bad input : aborted (contact mail=" . substr($contactmail, 0, 100) . ")") ;
        print('<div class="alert alert-danger" role="alert">Votre demande n\'a pas pu être traitée : vérifiez le type de bon et les adresses e-mail, puis réessayez. Ou contactez reservation@spa-aviation.be</div>') ;
        ob_start();
        var_dump($_POST);
        var_dump($_SERVER);
        $dump = ob_get_clean();
        smtp_mail("patrick.reginster@gmail.com", "Offrir flight: Bad inputs : aborted", "Offrir flight: Bad inputs : aborted action_offrir_confirmation.php\n$dump");
        return;
      }

  //Store in Tables
  $reference=storeFlyInTables( 
      $typeofgift,
      $lastname1, $firstname1,
      $lastname2, $firstname2,
      $contactmail,
      $contactphone,
      $destinatairemail,
      $destinatairephone,
      $numberofpassagers,
      $circuitnumber,
      $remarque,
      $messageforgift,
      $rue,
      $codepostal,
      $ville,
      $pays
      );

  // Trigger a Meta pixel purchase event
  if ($reference != '') {
    print("<script>
            fbq('track', 'Purchase', " .
              json_encode(['value' => (float) $valeur_versement, 'currency' => 'EUR']) .
              ", {eventID: " . json_encode($reference) . "});
          </script>");
  }
  //Create output message 
  $htmlConfirmation=createOutputMessage(
    $typeofgift,
    $reference,
    $nomdemandeur,
    $nomdestinataire,
    $contactmail,
    $contactphone,
    $destinatairemail,
    $destinatairephone,
    $today,
    $numberofpassagers,
    $circuit,
    $valeur_versement,
    $remarque,
    $messageforgift,
    $rue,
    $codepostal,
    $ville,
    $pays,
    $destinataire_option_name
  );

  // Send Mail
  sendConfirmationMails($reference, $typeofgift, $contactmail, $htmlConfirmation);
}

//Check Inputs
function chechFlyInputs(
      $typeofgift,
      $lastname1, $firstname1,
      $lastname2, $firstname2,
      $contactmail,
      $contactphone,
      $destinatairemail,
      $destinatairephone,
      $numberofpassagers,
      $circuitnumber,
      $remarque,
      $messageforgift,
      $rue,
      $codepostal,
      $ville,
      $pays
) 
{
    if($typeofgift=="") {
      return false;
    }
    // The customer's address is used as SMTP recipient: it must be one single, valid address
    // (FILTER_VALIDATE_EMAIL rejects commas, spaces and line breaks => no recipient/header injection)
    if(filter_var($contactmail, FILTER_VALIDATE_EMAIL) === false) {
      return false;
    }
    if($destinatairemail != "" and filter_var($destinatairemail, FILTER_VALIDATE_EMAIL) === false) {
      return false;
    }
    return true;
}
//Create output message 
function storeFlyInTables(
    $typeofgift,
    $lastname1, $firstname1,
    $lastname2, $firstname2,
    $contactmail,
    $contactphone,
    $destinatairemail,
    $destinatairephone,
    $numberofpassagers,
    $circuitnumber,
    $remarque,
    $messageforgift,
    $rue,
    $codepostal,
    $ville,
    $pays
    ) 
{
  global $mysqli_link,$table_pax,$table_flight,$table_pax_role;
  if($typeofgift == "") return "";
  //print('<p style="color:white;">storeFlyInTables() </p>');
    	// Now let's try to insert the data in the data base
	journalise(0, 'D', "Discovery flight ($typeofgift) about to be created for $contactmail $lastname1 $firstname1 ($remarque)") ;
	if ($typeofgift == "vol_decouverte") 
		$flight_type = 'D' ;
	else if ($typeofgift == "vol_initiation") 
		$flight_type = 'I' ; 
	else if ($typeofgift == "bon_valeur") 
		$flight_type = 'B' ; 
	else 
		$flight_type = '?' ;

	// Insert contact using prepared statement
	$stmt = mysqli_prepare($mysqli_link, "INSERT INTO $table_pax (p_lname, p_fname, p_email, p_tel, p_street, p_zip, p_city, p_country) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
	if ($stmt) {
		$lname = web2db($lastname1);
		$fname = web2db($firstname1);
		$email = $contactmail;
		$tel = $contactphone;
		$street = web2db("$rue");
		$zip = $codepostal;
		$city = web2db("$ville");
		$country = web2db("$pays");
		mysqli_stmt_bind_param($stmt, 'ssssssss', $lname, $fname, $email, $tel, $street, $zip, $city, $country);
		if (!mysqli_stmt_execute($stmt)) {
			journalise(0, "E", "Cannot add contact, system error: " . mysqli_error($mysqli_link));
		}
		$contact_id = mysqli_insert_id($mysqli_link);
		mysqli_stmt_close($stmt);
	} else {
		journalise(0, "E", "Cannot prepare statement for adding contact: " . mysqli_error($mysqli_link));
	}
	// Insert recipient/pax using prepared statement
	$stmt = mysqli_prepare($mysqli_link, "INSERT INTO $table_pax (p_lname, p_fname, p_email, p_tel) VALUES (?, ?, ?, ?)");
	if ($stmt) {
		$lname2 = web2db($lastname2);
		$fname2 = web2db($firstname2);
		$destmail = $destinatairemail;
		$desttel = $destinatairephone;
		mysqli_stmt_bind_param($stmt, 'ssss', $lname2, $fname2, $destmail, $desttel);
		if (!mysqli_stmt_execute($stmt)) {
			journalise(0, "E", "Cannot add pilot, system error: " . mysqli_error($mysqli_link));
		}
		$pax_id = mysqli_insert_id($mysqli_link);
		mysqli_stmt_close($stmt);
	} else {
		journalise(0, "E", "Cannot prepare statement for adding pilot: " . mysqli_error($mysqli_link));
	}
	// Insert flight using prepared statement
	$stmt = mysqli_prepare($mysqli_link, "INSERT INTO $table_flight (f_date_created, f_who_created, f_type, f_gift, f_pax_cnt, f_circuit, f_date_1, f_date_2, f_schedule, f_description, f_pilot) VALUES (SYSDATE(), 0, ?, 1, ?, ?, NULL, NULL, NULL, ?, NULL)");
	if ($stmt) {
		$ftype = $flight_type;
		$paxcnt = (int)$numberofpassagers;
		$circ = (int)$circuitnumber;
		$desc = web2db("$remarque\n$messageforgift");
		mysqli_stmt_bind_param($stmt, 'siis', $ftype, $paxcnt, $circ, $desc);
		if (!mysqli_stmt_execute($stmt)) {
			journalise(0, "E", "Cannot add flight, system error: " . mysqli_error($mysqli_link));
		}
		$flight_id = mysqli_insert_id($mysqli_link);
		mysqli_stmt_close($stmt);
	} else {
		journalise(0, "E", "Cannot prepare statement for adding flight: " . mysqli_error($mysqli_link));
	}
	// Insert pax roles with prepared statements
	$stmt = mysqli_prepare($mysqli_link, "INSERT INTO $table_pax_role(pr_flight, pr_pax, pr_role) VALUES (?, ?, ?)");
	if ($stmt) {
		$roleC = 'C';
		$roleS = 'S';
		mysqli_stmt_bind_param($stmt, 'iis', $flight_id, $contact_id, $roleC);
		if (!mysqli_stmt_execute($stmt)) {
			journalise(0, "E", "Cannot add contact role C $roleC, system error: " . mysqli_error($mysqli_link));
		}
		mysqli_stmt_bind_param($stmt, 'iis', $flight_id, $pax_id, $roleS);
		if (!mysqli_stmt_execute($stmt)) {
			journalise(0, "E", "Cannot add student role $roleS, system error: " . mysqli_error($mysqli_link));
		}
		mysqli_stmt_close($stmt);
	} else {
		journalise(0, "E", "Cannot prepare statement for inserting pax_role: " . mysqli_error($mysqli_link));
	}
	$prefix = 'V-'  ; // As it is a voucher
	$type = 'IF-';
    if($flight_type == 'I')
        $type='INIT-';
    else if($flight_type == 'B')
        $type='BON-';
    else 
        $type='IF-';
    
	$flight_reference = $prefix . $type . sprintf("%06d", $flight_id) ;
	// Update flight reference using prepared statement
	$stmt = mysqli_prepare($mysqli_link, "UPDATE $table_flight SET f_reference=? WHERE f_id=?");
	if ($stmt) {
		$ref = $flight_reference;
		$id = (int)$flight_id;
		mysqli_stmt_bind_param($stmt, 'si', $ref, $id);
		if (!mysqli_stmt_execute($stmt)) {
			journalise(0, 'E', "Cannot update reference in $table_flight to $flight_reference: " . mysqli_error($mysqli_link));
		}
		mysqli_stmt_close($stmt);
	} else {
		journalise(0, 'E', "Cannot prepare statement for updating flight reference: " . mysqli_error($mysqli_link));
	}
	journalise(0, 'I', "Discovery flight ($flight_reference) created for $lastname1 $firstname1 ($remarque)") ;
  return $flight_reference;
}

//Send confirmation 
function sendConfirmationMails($reference, $typeofgift, $contactmail, $htmlConfirmation) 
{
  //print('<p style="color:white;">sendConfirmationMails($reference, $typeofgift, $contactmail, $htmlConfirmation) </p>');
  //if(1) return;
  $subject = 'Bon cadeau: Type '.$typeofgift;
  // Mail adresses
  $from='reservation@spa-aviation.be';
  $replyto='reservation@spa-aviation.be';
  $sender='reservation@spa-aviation.be';

  $html_head='<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>';
  $MessageAnswerBody='<html>'.$html_head.'<body><p></p>'.$htmlConfirmation."<p>/<p></body></html>";

  // Let's have clean MIME headers
  $smtp_headers = "From: $from\r\nTo: $contactmail\r\nReply-To: $replyto\r\n";
  $smtp_headers .= "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n" ;
  smtp_mail($contactmail, "Confirmation ($reference): ".$subject, $MessageAnswerBody);
  //wp_mail_attachment($contactmail, $sender, "", $replyto, "Confirmation ($reference): ".$subject, $MessageAnswerBody,"", "", "");
  journalise(0, "I", "Bon Cadeau $reference: New reservation by $contactmail, referer " . ($_SERVER['HTTP_REFERER'] ?? '')) ;

  // Let's have clean MIME headers and avoid $sender sending to $sender (which would be rejected by some SMTP servers)
  $smtp_headers = "From: no-reply@spa-aviation.be\r\nTo: $sender\r\nReply-To: webmaster@spa-aviation.be\r\n";
  $smtp_headers .= "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n" ;
  smtp_mail($sender, "Confirmation ($reference): ".$subject, $MessageAnswerBody, $smtp_headers);

  // Let's have clean MIME headers and avoid $sender sending to $sender (which would be rejected by some SMTP servers)
  $smtp_headers = "From: reservation@spa-aviation.be\r\nReply-To: reservation@spa-aviation.be\r\n";
  $smtp_headers .= "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n" ;
  smtp_mail("renevandevelde7@gmail.com", "Copie Confirmation ($reference): ".$subject, $MessageAnswerBody, $smtp_headers);
  smtp_mail("patrick.reginster@me.com", "Copie Confirmation ($reference): ".$subject, $MessageAnswerBody, $smtp_headers);
  smtp_mail("eric.vyncke@uliege.be", "Copie Confirmation ($reference): ".$subject, $MessageAnswerBody, $smtp_headers);
  $smtp_headers = "From: no-reply@spa-aviation.be\r\nTo: reservation@spa-aviation.be\r\n" ;
  $smtp_headers .= "MIME-Version: 1.0\r\nContent-Type: text/plain\r\n" ;
  smtp_mail("reservation@spa-aviation.be", "Simplified Confirmation ($reference)", "Vous avez une nouvelle reservation", $smtp_headers);
}

//Create output message 
function createOutputMessage(
    $typeofgift, //vol_decouverte, vol_initiation, bon_valeur
    $reference,
    $nomdemandeur,
    $nomdestinataire,
    $contactmail,
    $contactphone,
    $destinatairemail,
    $destinatairephone,
    $today,
    $numberofpassagers,
    $circuit,
    $valeur_versement,
    $remarque,
    $messageforgift,
    $rue,
    $codepostal,
    $ville,
    $pays,
    $destinataire_option_name
    ) 
{
  $nomLivraison=$nomdemandeur;
  if($destinataire_option_name=="destinataire cadeau") {
    $nomLivraison=$nomdestinataire;
  }
  $typeofgiftString="vol découverte";
  if($typeofgift=="vol_initiation") {
    $typeofgiftString="vol d'initiation";
  }
  else if($typeofgift=="bon_valeur") {
    $typeofgiftString="bon valeur";
  }
  $communication="Bon cadeau ".$reference." de ".$nomdemandeur." - Date: ".$today;
  $epcURI = "BCD\n001\n1\nSCT\nCREGBEBB\nRAPCS asbl\nBE64732038421852\nEUR$valeur_versement\nBon $reference $nomdemandeur $today\n$communication" ;
  //$epcURI = "BCD\n001\n1\nSCT\nCREGBEBB\nRAPCS asbl\nBE64732038421852\nEUR$valeur_versement\nBon $flight_reference $lastname1 $today\nBon $flight_reference $lastname1 $today" ;\

  $htmlString="";

  $htmlString.='<div class="row justify-content-center">
                  <div class="col-12 col-xl-9 col-xxl-8">
                    <header class="bg-success bg-gradient text-white rounded-top-4 p-4 p-md-5">
                      <div class="d-flex align-items-center gap-3">
                        <div class="alert alert-success text-primary rounded-3 p-1 fs-3" aria-hidden="true"><img width="70px" height="70px" src="https://www.spa-aviation.be/logo_rapcs_512x512.png" alt="Logo RAPCS"></img></div>
                        <div>
                          <div class="fw-bold text-uppercase">Royal Aéro Para Club de Spa asbl</div>
                          <div class="fw-bold text-white-50 small">BON CADEAU</div>
                          <span class="badge text-bg-light text-primary fs-6">Référence '.$reference.'</span>
                        </div>
                      </div>
                      <h1 class="display-6 fw-bold mt-4 mb-2">Merci pour votre demande&nbsp;!</h1>
                      <p class="lead mb-0">Votre bon cadeau pour un '.htmlentities($typeofgiftString).' a bien été transmis à notre équipe.</p>
                    </header>';

  $htmlString.='<section class="bg-white rounded-bottom-4 shadow p-4 p-md-5">
                  <div class="alert alert-success d-flex align-items-start gap-3 mb-4" role="status">
                    <span class="fs-4" aria-hidden="true">✓</span>
                    <div>
                      <h2 class="h5 alert-heading mb-1">Demande reçue avec succès</h2>
                      <p class="mb-0">Vous trouverez ci-dessous son récapitulatif et les instructions de paiement.</p>
                    </div>
                  </div>
                  <p class="text-secondary mb-4">Voici le récapitulatif des informations communiquées lors de votre réservation.</p>';

  $htmlString.='<h2 class="h4 text-primary fw-bold mb-3">Résumé de votre demande</h2>
                <div class="row g-3 mb-4">
                  <div class="col-12 col-md-6">
                    <div class="h-100 border rounded-3 bg-light p-3">
                      <div class="small text-secondary text-uppercase fw-semibold">Date de la demande</div>
                      <div class="fw-semibold">'.cleanHTML($today).'</div>
                    </div>
                  </div>
                  <div class="col-12 col-md-6">
                    <div class="h-100 border rounded-3 bg-light p-3">
                      <div class="small text-secondary text-uppercase fw-semibold">Type de bon cadeau</div>
                      <div class="fw-semibold">'.$typeofgiftString.'</div>
                    </div>
                  </div>';
  if($typeofgift=="vol_decouverte") {
    $htmlString.='<div class="col-12 col-md-6">
                    <div class="h-100 border rounded-3 bg-light p-3">
                      <div class="small text-secondary text-uppercase fw-semibold">Nombre de passagers</div>
                      <div class="fw-semibold">'.(int) $numberofpassagers.'</div>
                    </div>
                  </div>';
    $htmlString.='<div class="col-12 col-md-6">
                    <div class="h-100 border rounded-3 bg-light p-3">
                      <div class="small text-secondary text-uppercase fw-semibold">Circuit</div>
                      <div class="fw-semibold">'.cleanHTML($circuit).'</div>
                    </div>
                  </div>';
  }
  $htmlString.='<div class="col-12 col-md-6">
                    <div class="h-100 border rounded-3 bg-light p-3">
                      <div class="small text-secondary text-uppercase fw-semibold">Valeur du bon</div>
                      <div class="fw-semibold">'.cleanHTML($valeur_versement).' €</div>
                    </div>
                  </div>
                </div>';

  $htmlString.='<h2 class="h4 text-primary fw-bold mb-3">Demandeur du cadeau</h2>
                <div class="list-group mb-4">
                  <div class="list-group-item d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-1 p-3 bg-light">
                    <span class="fw-semibold">Nom: '.htmlentities($nomdemandeur).'<br>Mail: '.$contactmail.'</span>
                    <span class="text-secondary small">Tel: '.$contactphone.'</span>
                  </div>
                </div>

                <h2 class="h4 text-primary fw-bold mb-3">Destinataire du cadeau</h2>
                <div class="list-group mb-4">
                  <div class="list-group-item d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-1 p-3 bg-light">
                    <span class="fw-semibold">Nom: '.htmlentities($nomdestinataire).'<br>Mail: '.$destinatairemail.'</span>
                    <span class="text-secondary small">Tel: '.htmlentities($destinatairephone).'</span>
                  </div>
                </div>

                <h2 class="h4 text-primary fw-bold mb-3">Adresse de livraison du bon cadeau</h2>
                <div class="list-group mb-4">
                  <div class="list-group-item d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-1 p-3 bg-light">
                    <span class="fw-semibold">'.htmlentities($nomLivraison).'<br>'.htmlentities($rue).'<br>'.$codepostal.' - '.htmlentities($ville).'<br>'.htmlentities($pays).'</span>
                    <span class="text-secondary small">Destinataire cadeau</span>
                  </div>
                </div>';

  $htmlString.='<h2 class="h4 text-primary fw-bold mb-3">Remarques et message associé au cadeau</h2>
                <div class="list-group mb-4">
                  <div class="list-group-item d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-1 p-3 bg-light">
                    <span class="text-secondary small">Remarques</span>
                    <span class="fw-semibold">'.$remarque.'</span>
                  </div>
                </div>
                <div class="list-group mb-4">
                  <div class="list-group-item d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-1 p-3 bg-light">
                    <span class="text-secondary small">Message</span>
                    <span class="fw-semibold">'.$messageforgift.'</span> 
                  </div>
                </div>
              </section>

              <p></p>';

  $htmlString.='<section class="card border-0 bg-white rounded-4 shadow p-4 p-md-5">
                  <div class="card-header bg-white py-3">
                    <h2 class="h5 mb-0">Paiement du bon cadeau</h2>
                  </div>
                  <div class="card-body">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
                      <span class="text-secondary">Montant à verser</span>
                      <span class="display-6 fw-bold text-primary">'.cleanHTML($valeur_versement).' €</span>
                    </div>
                    <div class="alert alert-info mb-4">
                      Le bon cadeau est payable à l`avance par virement bancaire. Nous l’envoyons en pdf par mail ou par la poste à l’adresse de livraison.
                    </div>
                    <h3 class="h6">Coordonnées bancaires</h3>
                    <div class="table-responsive">
                      <table class="table table-bordered align-middle mb-4">
                        <tbody>
                          <tr><th scope="row" class="table-light">Bénéficiaire</th><td>Royal Aéro Para Club de Spa ASBL</td></tr>
                          <tr><th scope="row" class="table-light">IBAN</th><td class="fw-semibold">BE64 7320 3842 1852</td></tr>
                          <tr><th scope="row" class="table-light">BIC</th><td>CREGBEBB</td></tr>
                          <tr><th scope="row" class="table-light">Communication</th><td>'.$communication.'</td></tr>
                        </tbody>
                      </table>
                    </div>
                    <div class="row align-items-center g-4">
                      <div class="col-md-7">
                        <h3 class="h6">Paiement par QR-code</h3>
                        <p class="mb-2">Vous pouvez également scanner le QR-code avec votre application bancaire.</p>
                        <p class="small text-secondary mb-0">Vérifiez les informations du bénéficiaire et le montant dans votre application avant de valider le paiement. Le QR-code ne constitue pas une preuve de paiement.</p>
                      </div>
                      <div class="col-md-5 text-center">';
                      $htmlString.='<img src="'.SITE_URL."qr-code.php?cht=qr&chs=200x200&&chl=".urlencode($epcURI).'" alt="QR code pour paiement du bon cadeau">';

        $htmlString.='</div>
                    </div>
                  </div>
                </section>
                <p></p>';

$htmlString.='<section class="bg-white rounded-4 shadow p-4 p-md-5">
                <div class="alert alert-info mb-4" role="note">
                  <strong>À savoir :</strong> ce récapitulatif confirme la bonne réception de votre demande. Un mail vous a été envoyé pour confirmation. Vérifiez également dans les spams si vous ne trouvez pas le mail.
                </div>

                <div class="border-top pt-4">
                  <h2 class="h4 text-primary fw-bold mb-2">Une question&nbsp;?</h2>
                  <p class="text-secondary mb-2">Notre équipe est à votre disposition pour tout renseignement complémentaire.</p>
                  <p class="mb-1">E-mail : <a href="mailto:reservation@spa-aviation.be">reservation@spa-aviation.be</a></p>
                  <p class="mb-3">Téléphone : <a href="tel:+32470646828">+32 (0)470 64 68 28</a></p>
                  <p class="fw-semibold text-primary mb-0">À bientôt dans les airs&nbsp;!<br>'.htmlentities("L'équipe vol découverte et vol d'initiation du RAPCS").'</p>
                </div>
              </section>
            </div>
          </div>
          <p></p>';

  print($htmlString);
          ?>
              <section>
                <div class="d-flex flex-column flex-sm-row justify-content-center gap-2 mt-4 d-print-none">
                  <button class="btn btn-primary btn-lg" type="button" onclick="window.print()">Imprimer le récapitulatif</button>
                  <button onclick="goBack()" type="button" class="btn btn-outline-primary btn-lg">Retour sur la page de réservation</button>
                </div>
              </section>
              <footer class="text-center text-secondary small pt-3">Royal Aéro Para Club de Spa · Vol découverte</footer>

<?php
  return $htmlString;
}
?>