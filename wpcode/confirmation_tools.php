<?php
// Developped by Patrick Reginster in 2026
require_once ('/home/spaavie/www/resa/dbi.php');


function circuit_name($circuitnumber)
{
	//print("circuit_name($circuitnumber)<br>");
	// Get the contents of the JSON file 
	$strJsonFileContents = file_get_contents("/home/spaavie/www/resa/voldecouverte/circuits.js");
	//var_dump($strJsonFileContents);
	//print("<br>");
	// Convert to array 
	$array = json_decode($strJsonFileContents, true);
	//var_dump($array); // print array
	//echo("circuit_name:len=".count($array)."<br/>");
	//echo("circuit_name:name=".$array[$circuitnumber]."<br/>");	
	$name=$array[$circuitnumber];
	return $name;
}
function compute_date($date)
{
	// On some browser: date = yyyy-mm-dd and other dd-mm-yyyy
	//echo("compute_date:fligtdate=".$date."<br/>");
	$computeddate=$date;
	if(!empty($date)) {
		$separator=substr($date,2,1);
		//echo("compute_date:separator=".$separator."<br/>");
		if($separator!="-" && $separator!="/") {
	       $computeddate=substr($date,8,2)."-".substr($date,5,2)."-".substr($date,0,4);
	    }
		else {
 	       $computeddate=substr($date,0,2)."-".substr($date,3,2)."-".substr($date,6,4);			
		}
	}
	//echo("compute_date:2fligtdate=".$computeddate."<br/>");
	return $computeddate;
}
function plages_horaire($plageshorairenumber)
{
	// Get the contents of the JSON file 
	$strJsonFileContents = file_get_contents("/home/spaavie/www/resa/voldecouverte/plageshoraire.js");
	// Convert to array 
	$array = json_decode($strJsonFileContents, true);
	//var_dump($array); // print array
	//echo("circuit_name:len=".count($array)."<br/>");
	//echo("circuit_name:name=".$array[$circuitnumber]."<br/>");	
	$name=$array[$plageshorairenumber];
	return $name;
}
function wp_mail_attachment($mailto, $from_mail, $from_name, $replyto, $subject, $message,
    					 $filename, $path, $filecontent) 
{
	print("wp_mail_attachment:From=".$from_mail."<br>");
	
	//echo("mail_attachment Starting<br/>"); // or use booleans here
	//$From='"Reservation Spa-Aviation"<reservation@spa-aviation.be>';
	//$From='"'.$from_name.'"<'.$from_mail.'>';
	//echo("Mail:From=".$from_mail."<br/>");
	//echo("Mail:Mailto=".$mailto."<br/>");
	if($filecontent == "") {
		$headers="";
		if($from_mail != "") {
			$headers .= "From: ".$from_mail."\r\n";
		}
		//$headers .= "Reply-To: ".$replyto."\r\n";
		$headers .= "Cc: ".$replyto."\r\n";
		//$headers .= "Reply-To: ".$replyto."\r\n";
		$headers .= "MIME-Version: 1.0\r\n";
		$headers .= "Content-Type: text/html; charset=ISO-8859-1\r\n";
		//echo("Replyto=".$replyto."<br/>");
		//if(mail($mailto, $subject, $message, $headers)) {
		if(smtp_mail($mailto, $subject, $message, $headers)) {
		//if(mail($mailto, $subject, $message, $headers)) {
			//echo("mail 1 send ... OK<br/>"); // or use booleans here
		} else {
			echo("mail 1 send ... ERROR!<br/>");
		}
	}
	else {
		//echo("mail_attachment 3 : filecontent=".$filecontent."<br/>");
		$headers="";
		//$headers = "From: vol.decouverte \r\n";
		if($from_mail != "") {
			$headers .= "From: ".$from_mail."\r\n";
		}		
		//$headers .= "From: ".$from_mail."\r\n";
		//$headers .= "Reply-To: ".$replyto."\r\n";
		$headers .= "Cc: ".$replyto."\r\n";
		//$headers .= "Reply-To: ".$replyto."\r\n";
		$headers .= "MIME-Version: 1.0\r\n";
		$headers .= "Content-Type: text/csv; name=".$filename."\r\n"; 
		$headers .= "Content-Disposition: attachment; filename=".$filename."\r\n"; 
		//$headers .= "Content-Type: text/txt; charset=ISO-8859-1\r\n";
		//echo($headers);
		//echo("<br/>ENDOF HEADERS <br/>");
		//echo("Replyto=".$replyto."<br/>");
		//if(mail($mailto, $subject, $filecontent, $headers)) {
		if(smtp_mail($mailto, $subject, $filecontent, $headers)) {
			//echo("mail 1 send ... OK<br/>"); // or use booleans here
		} else {
			echo("mail (2) send with ERROR! Please contact reservation@spa-aviation.be<br/>");
		}
	}
	//echo("end of mail_attachement<br/>");
    return;
}
?>