<!DOCTYPE html>
<?php
require_once 'action_tools.php' ;

/*
   Copyright 2019-2026 Eric Vyncke, Patrick Reginster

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
// This PHP script is fully integrated as a component of Joomla
// Developped by Patrick Reginster in 2019-2023
// Eric Vyncke 2022-2023

$language=$_POST["form_language"] ?? '';
$typeofflight=$_POST["typeofflight"] ?? '';
$numberofpassagers=$_POST["numberofpassagers"] ?? '';
if (!is_numeric($numberofpassagers) or $numberofpassagers < 0 or $numberofpassagers > 4)
	journalise(0, 'F', "SQL injection detected numberofpassagers='$numberofpassagers'") ;

$firstname1=$_POST["firstname1"] ?? '';
$lastname1=$_POST["lastname1"] ?? '';
$age1="";
if(isset($_POST["age1"])) {
	$age1=$_POST["age1"];
}
$weight1=$_POST["weight1"] ?? '';
if ($weight1 != '' and !is_numeric($weight1))
	journalise(0, 'F', "SQL injection detected weight1='$weight1'") ;

if($firstname1=="James" && $lastname1=="Smith") {
	exit;
}

$firstname2=$_POST["firstname2"] ?? '';
$lastname2=$_POST["lastname2"] ?? '';
$age2="";
if(isset($_POST["age2"])) {
	$age2=$_POST["age2"];
}
$weight2=$_POST["weight2"] ?? '';
if ($weight2 != '' and !is_numeric($weight2))
	journalise(0, 'F', "SQL injection detected weight2='$weight2'") ;

$firstname3=$_POST["firstname3"] ?? '';
$lastname3=$_POST["lastname3"] ?? '';
$age3="";
if(isset($_POST["age3"])) {
	$age3=$_POST["age3"];
}
$weight3=$_POST["weight3"] ?? '';
if ($weight3 != '' and !is_numeric($weight3))
	journalise(0, 'F', "SQL injection detected weight3='$weight3'") ;

$contactmail=$_POST["contactmail"] ?? '';
$contactphone=$_POST["contactphone"] ?? '';
$circuitnumber="";
if(isset($_POST["circuit"])) {
	$circuitnumber=$_POST["circuit"];
}
if ($circuitnumber==NULL or $circuitnumber == '') $circuitnumber=0;
if (!is_numeric($circuitnumber) or $circuitnumber < 0 or $circuitnumber > 100)
	journalise(0, 'F', "SQL injection detected circuitnumber='$circuitnumber'") ;

$circuit=circuit_name($circuitnumber);
$flightdate=compute_date($_POST["flightdate"] ?? '');
$flightdate2=compute_date($_POST["flightdate2"] ?? '');

if($flightdate=="") {
	// No date for Vol_Initiatiation
	//$flightdate=date('j-n-Y',time()+(1 * 24 * 60 * 60));
}
if($flightdate2=="") {
	// No date for Vol_Initiatiation
	//$flightdate2=date('j-n-Y',time()+(1 * 24 * 60 * 60));
}
//print("action_reservation.php<br>");
$heure="";
if(isset($_POST["heure"])) {
	$heure=plages_horaire(intval($_POST["heure"]));
}
$voldansles12mois="";
if(isset($_POST["voldansles12mois"])) {
	$voldansles12mois=$_POST["voldansles12mois"];
}
$remarque=$_POST["remarque"] ?? '';
$rapcsmember="non";
if($voldansles12mois=="2") {
	$rapcsmember="oui";
}
$remarques=explode ( "\n" ,$remarque);

$from='reservation@spa-aviation.be';
$to = 'reservation@spa-aviation.be';
$replyto='reservation@spa-aviation.be';
$sender='reservation@spa-aviation.be';
$testingto='patrick.reginster@me.com';
$testingreplyto='patrick.reginster@me.com';

// Sometimes doesn't work. Why?
//$from='"Reservation RAPCS asbl" <reservation@spa-aviation.be>';
//$to = '"Reservation RAPCS asbl" <reservation@spa-aviation.be>';
//$replyto='"Reservation RAPCS asbl" <reservation@spa-aviation.be>';
//$sender='"Reservation RAPCS asbl" <reservation@spa-aviation.be>';
//$testingto='"Reservation RAPCS asbl" <patrick.reginster@me.com>';
//$testingreplyto='"Reservation RAPCS asbl" <patrick.reginster@me.com>';

$testingflag=false;

$falsemail="";
if(substr($contactmail,0,8)=="testpat$") {
  $to = $testingto;
  $replyto=$testingreplyto;
  $contactmail=substr($contactmail,8); 
}
if(substr($contactmail,0,5)=="test$") {
  $to = $testingto;
  $replyto=$testingreplyto;
  $contactmail=substr($contactmail,5);
  $to = 'eric.vyncke@uliege.be' ;
  $replyto = $to ;
}

if($testingflag) {
  $falsemail=" (Warning: This is not a true reservation)";
}
if($language == "french") {
	$subject = 'Demande de '.cleanHTML($typeofflight) .$falsemail;
}
else {
	$subject = 'Request for a '.cleanHTML($typeofflight) .$falsemail;
}

$today = date("j-n-Y"); 

$errormessage=check_data($contactmail,$firstname1,$lastname1,$contactphone,$flightdate,$typeofflight);
if(!empty($errormessage)) {
	$MessageAnswer=$errormessage;
}
else {	
	if($language == "french") {
		$message = "Date demande: ".$today."<br/>";
		$message .= "Demande de r&eacute;servation d'";
		if ($typeofflight == "vol_decouverte") {
			$message.="une promenade a&eacute;rienne";
			$flight_type = 'D' ;
		}
		else {
			$message.="un vol d'initiation";
			$flight_type = 'I' ;
		}
		$message.=$falsemail ."<br/>";
		$message.="Nombre de passagers: ".$numberofpassagers."<br/>";
		$message.="Passager principal: ".htmlentities($firstname1) ." " . htmlentities($lastname1) . " (Age: ". $age1." , Poids: ". $weight1. "kg)". "<br/>";
		if($numberofpassagers > 1) {
		   $message.="Passager 2: ".htmlentities($firstname2) ." " . htmlentities($lastname2) . " (Age: ". $age2." , Poids: ". $weight2. "kg)". "<br/>";
	    }
		if($numberofpassagers > 2) {
		   $message.="Passager 3: ".htmlentities($firstname3) ." " . htmlentities($lastname3) . " (Age: ". $age3." , Poids: ". $weight3. "kg)". "<br/>";
	    }
		$message.="Mail: ".cleanHTML($contactmail) ."<br/>";
		$message.="T&eacute;l&eacute;phone: ".cleanHTML($contactphone) ."<br/>";
		if ($typeofflight == "vol_decouverte") {
			$message.="Circuit demand&eacute;: ".htmlentities($circuit) ."<br/>";
		}
		if($typeofflight=="vol_decouverte") {
			$message.="Date souhait&eacute;e: ".$flightdate ." ou ".$flightdate2."<br/>";
			$message.="Heure souhait&eacute;e: ".$heure."<br/>";
			$message.="Vous souhaitez devenir membre du RAPCS : ".$rapcsmember;
			$message.="<br/>";
		}
		if(count($remarques)==0) {
			$message.="Remarques<br/>";
		}
		else {
			for($i = 0; $i < count($remarques); ++$i) {
				if($i==0) {
					$message.="Remarques:<br/>";
				}
				$message.=htmlentities($remarques[$i])."<br/>";
			}
		}
	}
	else {
		$message = "Request date: ".$today."<br/>";
		$message .= "Request for ";
		if ($typeofflight == "vol_decouverte") {
			$message.="an introductory flight (Air trip)";
			$flight_type = 'D' ;
		}
		else {
			$message.="an initiating flight";
			$flight_type = 'I' ;
		}
		$message.=$falsemail ."<br/>";
		$message.="Number of passengers: ".$numberofpassagers."<br/>";
		$message.="Main passenger: ".htmlentities($firstname1) ." " . htmlentities($lastname1) . " (Age: ". $age1." , Weight: ". $weight1. "kg)". "<br/>";
		if($numberofpassagers > 1) {
		   $message.="Passenger 2: ".htmlentities($firstname2) ." " . htmlentities($lastname2) . " (Age: ". $age2." , Weight: ". $weight2. "kg)". "<br/>";
	    }
		if($numberofpassagers > 2) {
		   $message.="Passenger 3: ".htmlentities($firstname3) ." " . htmlentities($lastname3) . " (Age: ". $age3." , Weight: ". $weight3. "kg)". "<br/>";
	    }
		$message.="Mail: ".cleanHTML($contactmail) ."<br/>";
		$message.="Phone: ".cleanHTML($contactphone) ."<br/>";
		if ($typeofflight == "vol_decouverte") {
			$message.="Requested Circuit: ".htmlentities($circuit) ."<br/>";
		}
		$message.="Desired Date: ".$flightdate ." or ".$flightdate2."<br/>";
		$message.="Desired time: ".$heure."<br/>";
		$message.="You wish to become member: ";
		if($rapcsmember=="non") {
			$message.="no<br/>";			
		}
		else {
			$message.="yes<br/>";						
		}
		if(count($remarques)==0) {
			$message.="No remarks<br/>";
		}
		else {
			for($i = 0; $i < count($remarques); ++$i) {
				if($i==0) {
					$message.="Remarks:<br/>";
				}
				$message.=htmlentities($remarques[$i])."<br/>";
			}
		}		
	}
	//$message=htmlentities($message);
	//sometimes doesn't work. Why?
	//$contactmail='"'.$firstname1.' '.$lastname1.'" <'.$contactmail.'>';

	
	$filecontent= create_csvfile($contactmail,$contactphone, 
	$typeofflight,$flightdate,$flightdate2,$heure,$numberofpassagers,$circuit,
	$firstname1,$lastname1,$age1,$weight1,$rapcsmember,
	$firstname2,$lastname2,$age2,$weight2,
	$firstname3,$lastname3,$age3,$weight3,
	$remarques,$language);
	//echo("Filecontent=".$filecontent."<br/>end<br/>");
	//$filecontent="cell11,cell12,cell13\r\n";
	//$filecontent.="cell21,cell22,cell23\r\n";
	//$filecontent.="cell31,cell32,cell33\r\n";
	$filename="Reservation.csv";
	$filepath="./";
	//$message.="EOF";
	//mail($to, $subject, $message, $headers); 
	$messageBody='<html><head><meta http-equiv="Content-Type" content="text/html; charset=us-ascii"></head><body>'.$message."</body></html>";
	

	if($language == "french") {
	   $MessageAnswer=file_get_contents("./answer_reservation_prolog.html");
	   $MessageAnswer.=$message;
	   $MessageAnswer.=file_get_contents("./answer_reservation_epilog.html");
    }
	else {
	   $MessageAnswer=file_get_contents("./answer_reservation_prolog_english.html");
 	   $MessageAnswer.=$message;
 	   $MessageAnswer.=file_get_contents("./answer_reservation_epilog_english.html");		
	}
	
	$MessageAnswerBody='<html><head><meta http-equiv="Content-Type" content="text/html; charset=us-ascii"></head><body>'.$MessageAnswer."</body></html>";
}
?>
<html>
<head>
	<meta charset="utf-8">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Résumé demande réservation</title>
<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=AW-17776877434"></script>
<script>
	window.dataLayer = window.dataLayer || [];
	function gtag(){dataLayer.push(arguments);}
	gtag('js', new Date());
	gtag('config', 'AW-17776877434');
</script>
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
fbq('init', '282532498893630');
fbq('track', 'ViewContent');
</script>
<noscript><img height="1" width="1" style="display:none"
src="https://www.facebook.com/tr?id=282532498893630&ev=ViewContent&noscript=1"
/></noscript>
<!-- End Meta Pixel Code -->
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
    var u="//analytics.vyncke.org/";
    _paq.push(['setTrackerUrl', u+'matomo.php']);
    _paq.push(['setSiteId', '5']);
    var d=document, g=d.createElement('script'), s=d.getElementsByTagName('script')[0];
    g.type='text/javascript'; g.async=true; g.src=u+'matomo.js'; s.parentNode.insertBefore(g,s);
  })();
</script>
<!-- End Matomo Code -->
		</head>
		<body>
		<h2>
<?php 
		if($language=="french") {
			echo("R&eacute;sum&eacute; de votre demande");
		}
		else {
			echo("Request summary");			
		} 
?>
		</h2>
		<p>
		<?php 
		if(empty($errormessage)) {
			echo $MessageAnswer; 
		} else {
			echo '<div class="alert alert-danger" role="alert">'.$errormessage."</div><br/>";
			journalise(0, "E", $errormessage) ;
	    }
		?>
		</p>
        <p>
		<br/><br/>
		<?php
		if(empty($errormessage)) {
			if($language=="french") {
				echo("<i>Un mail contenant ce r&eacute;sum&eacute;, vous a &eacute;t&eacute; envoy&eacute;.<br/>");
				echo("Si vous ne le recevez pas ou pour tout renseignement compl&eacute;mentaire, contactez nous aux adresses ci-dessous.<br/>");
				echo("Adresse  mail <a href='mailto:reservation@spa-aviation.be'>reservation@spa-aviation.be</a> ou num&eacute;ro de t&eacute;l&eacute;phone <a href='tel:+32470646828'>+32 (0)470 64 68 28</a></i>");
			}
			else {
				echo("<i>A mail was sent to your e-mail address.<br/> If you don't receive this mail  or if you have any question, don't hesitate to contact us");
				echo("by mail at <a href='mailto:reservation@spa-aviation.be'>reservation@spa-aviation.be</a> or by phone at <a href='tel:+32470646828'>+32 (0)470 64 68 28</a></i>");			
			} 
		}
		?>
	    </p>
				<br/>
		<button type="button" class="btn btn-primary" onclick="history.back()">Retour &agrave; la page de r&eacute;servation</button>
   	</body>
		</html>

<?php
    ob_flush();
    flush();
	if(empty($errormessage)) {

		// Now let's try to insert the data in the data base
		// TODO also insert age after conversion from '> 18 ans' in A(dult), T(eenager), or C(hildren)
		if ($weight1 == '') $weight1 = 0 ;
		// Use prepared statement to avoid SQL injection
		$stmt = mysqli_prepare($mysqli_link, "INSERT INTO $table_pax (p_lname, p_fname, p_email, p_tel, p_weight) VALUES (?, ?, ?, ?, ?)");
		if ($stmt) {
			$lname = web2db($lastname1);
			$fname = web2db($firstname1);
			$email = $contactmail;
			$tel = $contactphone;
			$w = (int)$weight1;
			mysqli_stmt_bind_param($stmt, 'ssssd', $lname, $fname, $email, $tel, $w);
			if (!mysqli_stmt_execute($stmt)) {
				journalise(0, "E", "Cannot add contact, system error: " . mysqli_error($mysqli_link));
			}
			$contact_id = mysqli_insert_id($mysqli_link);
			mysqli_stmt_close($stmt);
		} else {
			journalise(0, "E", "Cannot prepare statement for adding contact: " . mysqli_error($mysqli_link));
		}
		$tokens = explode('-', $flightdate) ;
		$flightdate = "";
		if(sizeof($tokens) == 3) {
			$flightdate = "$tokens[2]-$tokens[1]-$tokens[0]" ;
		}
		$tokens = explode('-', $flightdate2) ;
		$flightdate2 = "";
		if(sizeof($tokens)==2) {
			$flightdate2 = "$tokens[2]-$tokens[1]-$tokens[0]" ;
		}
		//print("INSERT INTO $table_flight (f_date_created, f_who_created, f_type, f_gift, f_pax_cnt, f_circuit, f_date_1, f_date_2, f_schedule, f_description, f_pilot)
		//	VALUES(SYSDATE(), 0, '$flight_type', 0, $numberofpassagers, $circuitnumber, '$flightdate', '$flightdate2', '$heure', '" .
		//	mysqli_real_escape_string($mysqli_link, web2db("$remarque")) . "', NULL)</br>");
		// Insert flight using prepared statement
		$stmt = mysqli_prepare($mysqli_link, "INSERT INTO $table_flight (f_date_created, f_who_created, f_type, f_gift, f_pax_cnt, f_circuit, f_date_1, f_date_2, f_schedule, f_description, f_pilot) VALUES (SYSDATE(), 0, ?, 0, ?, ?, ?, ?, ?, ?, NULL)");
		if ($stmt) {
			$ftype = $flight_type;
			$paxcnt = (int)$numberofpassagers;
			$circ = (int)$circuitnumber;
			$d1 = $flightdate;
			$d2 = $flightdate2;
			$sched = $heure;
			$desc = web2db("$remarque");
			mysqli_stmt_bind_param($stmt, 'siissss', $ftype, $paxcnt, $circ, $d1, $d2, $sched, $desc);
			if (!mysqli_stmt_execute($stmt)) {
				journalise(0, "E", "Cannot add flight, system error: " . mysqli_error($mysqli_link));
			}
			$flight_id = mysqli_insert_id($mysqli_link);
			mysqli_stmt_close($stmt);
		} else {
			journalise(0, "E", "Cannot prepare statement for adding flight: " . mysqli_error($mysqli_link));
		}
		//print("flight_id=$flight_id</br>");
		$type = ($flight_type == 'D') ? 'IF-' : 'INIT-' ;
		$flight_reference = $type . sprintf("%06d", $flight_id) ;
		//print("flight_reference=$flight_reference</br>");
		// Update reference using prepared statement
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
		// Insert pax roles with prepared statements
		$stmt = mysqli_prepare($mysqli_link, "INSERT INTO $table_pax_role(pr_flight, pr_pax, pr_role) VALUES (?, ?, ?)");
		if ($stmt) {
			$roleC = 'C';
			$roleP = 'P';
			mysqli_stmt_bind_param($stmt, 'iis', $flight_id, $contact_id, $roleC);
			if (!mysqli_stmt_execute($stmt)) {
				journalise(0, "E", "Cannot add contact role C, system error: " . mysqli_error($mysqli_link));
			}
			mysqli_stmt_bind_param($stmt, 'iis', $flight_id, $contact_id, $roleP);
			if (!mysqli_stmt_execute($stmt)) {
				journalise(0, "E", "Cannot add contact role P, system error: " . mysqli_error($mysqli_link));
			}
			mysqli_stmt_close($stmt);
		} else {
			journalise(0, "E", "Cannot prepare statement for inserting pax_role: " . mysqli_error($mysqli_link));
		}
		// Let's add the passengers
		if ($numberofpassagers > 1) {
			if ($weight2 == '') $weight2 = 0 ;
			// Insert passenger 2 using prepared statement
			$stmt = mysqli_prepare($mysqli_link, "INSERT INTO $table_pax (p_lname, p_fname, p_weight) VALUES (?, ?, ?)");
			if ($stmt) {
				$lname2 = web2db($lastname2);
				$fname2 = web2db($firstname2);
				$w2 = (int)$weight2;
				mysqli_stmt_bind_param($stmt, 'ssd', $lname2, $fname2, $w2);
				if (!mysqli_stmt_execute($stmt)) {
					journalise(0, "E", "Cannot add pax2, system error: " . mysqli_error($mysqli_link));
				}
				$pax_id = mysqli_insert_id($mysqli_link);
				mysqli_stmt_close($stmt);
				// insert role
				$stmt2 = mysqli_prepare($mysqli_link, "INSERT INTO $table_pax_role(pr_flight, pr_pax, pr_role) VALUES (?, ?, 'P')");
				if ($stmt2) {
					mysqli_stmt_bind_param($stmt2, 'ii', $flight_id, $pax_id);
					if (!mysqli_stmt_execute($stmt2)) journalise(0, "E", "Cannot add pax2 role P, system error: " . mysqli_error($mysqli_link));
					mysqli_stmt_close($stmt2);
				} else journalise(0, "E", "Cannot prepare statement for pax2 role: " . mysqli_error($mysqli_link));
			} else {
				journalise(0, "E", "Cannot prepare statement for adding pax2: " . mysqli_error($mysqli_link));
			}
		}
		if ($numberofpassagers > 2) {
			if ($weight3 == '') $weight3 = 0 ;
			// Insert passenger 3 using prepared statement
			$stmt = mysqli_prepare($mysqli_link, "INSERT INTO $table_pax (p_lname, p_fname, p_weight) VALUES (?, ?, ?)");
			if ($stmt) {
				$lname3 = web2db($lastname3);
				$fname3 = web2db($firstname3);
				$w3 = (int)$weight3;
				mysqli_stmt_bind_param($stmt, 'ssd', $lname3, $fname3, $w3);
				if (!mysqli_stmt_execute($stmt)) {
					journalise(0, "E", "Cannot add pax3, system error: " . mysqli_error($mysqli_link));
				}
				$pax_id = mysqli_insert_id($mysqli_link);
				mysqli_stmt_close($stmt);
				// insert role
				$stmt2 = mysqli_prepare($mysqli_link, "INSERT INTO $table_pax_role(pr_flight, pr_pax, pr_role) VALUES (?, ?, 'P')");
				if ($stmt2) {
					mysqli_stmt_bind_param($stmt2, 'ii', $flight_id, $pax_id);
					if (!mysqli_stmt_execute($stmt2)) journalise(0, "E", "Cannot add pax3 role P, system error: " . mysqli_error($mysqli_link));
					mysqli_stmt_close($stmt2);
				} else journalise(0, "E", "Cannot prepare statement for pax3 role: " . mysqli_error($mysqli_link));
			} else {
				journalise(0, "E", "Cannot prepare statement for adding pax3: " . mysqli_error($mysqli_link));
			}
		}
		journalise(0, 'I', "Discovery flight ($flight_id) created for $lastname1 $firstname1 ($remarque)") ;
	} else {
		journalise(0, "E", "Vol decouverte: $errormessage") ;
	}	
	mail_attachment($to, $sender, "", $contactmail, $subject." ".$flight_reference, $messageBody, "", "", "");
	mail_attachment($to, $sender, "", $contactmail, "Reservation.csv:".$subject." ".$flight_reference, $message,$filename, $filepath, $filecontent);
	mail_attachment($contactmail, $sender, "", $replyto, "Confirmation: ".$subject." ".$flight_reference, $MessageAnswerBody,"", "", "");
	journalise(0, "I", "Vol decouverte: New reservation from $contactmail") ;
    print("<script>fbq('track', 'Purchase', " .
            json_encode(['value' => (float) 25.00, 'currency' => 'EUR']) .
        ");</script>");
?>
</body>
</html>