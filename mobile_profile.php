<?php
/*
   Copyright 2014-2026 Eric Vyncke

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
MustBeLoggedIn() ;

if (isset($_REQUEST['displayed_id']) and $_REQUEST['displayed_id'] != '') {
	$displayed_id = $_REQUEST['displayed_id'] ;
	if (! is_numeric($displayed_id)) journalise($userId, "F", "Numero d'utilisateur invalide: $displayed_id") ;
	$read_only = ! ($userIsBoardMember or $userIsInstructor or $displayed_id == $userId) ;
	$user_only = ($displayed_id == $userId) ;
} else {
	$displayed_id = $userId ;
	$read_only = false ;
	$user_only = true ;
}

# Prepare for Social Networks SDKs
require_once 'vendor/autoload.php'; // Ensure you have the Google and Facebook SDKs installed via Composer
use Facebook\Facebook;
use League\OAuth2\Client\Provider\Google;

$body_attributes = "onload=\"selectedUserId=$displayed_id;init();\"" ;
$header_postamble = '<script data-cfasync="true" src="js/mobile_profile.js"></script>' ;
# HTTP/2 push of some JS scripts via header()
$additional_preload = '</' . SITE_PATH . '/js/mobile_profile.js>;rel=preload;as=script' ;
require_once 'mobile_header5.php' ;

$change_profile_message = '' ;

// Fetch all information about the user
$result = mysqli_query($mysqli_link, "SELECT *,u.username as username,u.email as email, date(p.birthdate) as birthdate
	FROM $table_person p 
		JOIN $table_users u on p.jom_id = u.id 
		LEFT JOIN $table_company_member AS cm ON cm.cm_member = $displayed_id
        LEFT JOIN $table_company AS c ON c.c_id = cm.cm_company
	WHERE u.id = $displayed_id") or journalise($userId, "F", "Erreur interne: " . mysqli_error($mysqli_link)) ;
$me = mysqli_fetch_array($result) or journalise($userId, "F", "Utilisateur inconnu") ;
$me['name'] = db2web($me['name']) ; 
$me['username'] = db2web($me['username']) ; 
$me['first_name'] = db2web($me['first_name']) ; 
$me['last_name'] = db2web($me['last_name']) ; 
if ($userIsBoardMember or $userIsInstructor or $userId == $displayed_id) {
	$me['address'] = db2web($me['address']) ; 
	$me['zipcode'] = db2web($me['zipcode']) ; 
	$me['city'] = db2web($me['city']) ; 
	$me['country'] = db2web($me['country']) ;
	$me['company_name'] = db2web($me['c_name']) ; 
	$me['company_address'] = db2web($me['c_address']) ; 
	$me['company_zipcode'] = db2web($me['c_zipcode']) ; 
	$me['company_city'] = db2web($me['c_city']) ; 
	$me['company_country'] = db2web($me['c_country']) ;
	$me['company_bce'] = db2web($me['c_bce']) ;
	$me['contact_name'] = db2web($me['contact_name']) ;
	$me['contact_relationship'] = db2web($me['contact_relationship']) ;
	$me['contact_phone'] = db2web($me['contact_phone']) ;
	$me['contact_email'] = db2web($me['contact_email']) ;
}

// Be paranoid and escape all HTML special characters to avoid XSS attacks (even if we have already cleaned the data before saving it in the database)
foreach($me as $key => $value)
	$me[$key] = cleanHTML($value) ;

// Handle OAuth callbacks
if (isset($_GET['state']) and $_GET['state'] != '' and isset($_GET['code']) and $_GET['code'] != '') {
    // Is is Google or Facebook?
    if ($_GET['state'] === $_SESSION['google_oauth2state']) {
		// Initialize Google Client
		$google = new Google([
			'clientId'     => $google_client_id,
			'clientSecret' => $google_client_secret,
			'redirectUri'  => SITE_URL . 'mobile_profile.php', // Doit être identique à la console Google
		]);
		journalise(0, "I", "Google OAuth callback received") ;
        try {
            $accessToken = $google->getAccessToken('authorization_code', [
                'code' => $_GET['code']
            ]);
            if (isset($accessToken)) {
                $googleUser = $google->getResourceOwner($accessToken);
                journalise($userId, "I", "Google OAuth: user info obtained: google id = " . $googleUser->getId() . 
                    ", name = " . $googleUser->getName() . ", email = " . $googleUser->getEmail()) ;
				mysqli_query($mysqli_link, "UPDATE $table_person SET google_id='" . mysqli_real_escape_string($mysqli_link, $googleUser->getId()) . "', " .
					" google_token='" . mysqli_real_escape_string($mysqli_link, $accessToken) . "'
					WHERE jom_id = $displayed_id") 
					or journalise($userId, "E", "Error updating google_id/token for user id $displayed_id in $table_person: " . mysqli_error($mysqli_link)) ;
				$change_profile_message .= "Votre compte Google a été lié avec succès à votre profil.<br/>" ;
				journalise($userId, "I", "Compte Google lié: google id = " . $googleUser->getId() . ", email = " . $googleUser->getEmail() . " for displayed_id=$displayed_id") ;
          	} 
        } catch (Exception $e) {
            journalise(0, "E", 'Google OAuth Error: ' . $e->getMessage());
        }
	} else {
		// Initialize Facebook Client
		$facebookClient = new Facebook([
			'app_id' => $fb_app_id,
			'app_secret' => $fb_app_secret,
			'default_graph_version' => 'v12.0',
		]);
		$facebookHelper = $facebookClient->getRedirectLoginHelper();
		journalise($userId, "D", "Facebook OAuth: getting access token for displayed_id=$displayed_id") ;
		try {
			$accessToken = $facebookHelper->getAccessToken();
			if (isset($accessToken)) {
				journalise($userId, "D", "Facebook OAuth: access token obtained for displayed_id=$displayed_id") ;
				$response = $facebookClient->get('/me?fields=id,name,email', $accessToken);
				$facebookUser = $response->getGraphUser();
				journalise($userId, "D", "Facebook OAuth: user info obtained for displayed_id=$displayed_id: facebook id = $facebookUser[id], name = $facebookUser[name], email = $facebookUser[email]") ;
				mysqli_query($mysqli_link, "UPDATE $table_person SET facebook_id='" . mysqli_real_escape_string($mysqli_link, $facebookUser['id']) . "', " .
					" facebook_token='" . mysqli_real_escape_string($mysqli_link, $accessToken) . "'
					WHERE jom_id = $displayed_id") ;
				journalise($userId, "I", "Compte Facebook lié: facebook id = $facebookUser[id], name = $facebookUser[name], email = $facebookUser[email] for displayed_id=$displayed_id") ;
				$change_profile_message .= "Votre compte Facebook a été lié avec succès à votre profil.<br/>" ;
			}
		} catch (Facebook\Exceptions\FacebookResponseException $e) {
			journalise($userId, "E", 'Facebook API Error: ' . $e->getMessage());
		} catch (Facebook\Exceptions\FacebookSDKException $e) {
			journalise($userId, "E", 'Facebook SDK Error: ' . $e->getMessage());
		} catch (Exception $e) {
			journalise($userId, "E", 'General Error: ' . $e->getMessage());
		}
	}
}

if (isset($_REQUEST['action'])) journalise($userId, 'I', "Profile is called with action= $_REQUEST[action] for displayed_id=$displayed_id") ;

// Apply any change on the photo tab before fetching all displayed_id information
if (isset($_POST['action']) and $_POST['action'] == 'photo' and !$read_only) {
	if (!isset($_FILES['photoFile']) or !isset($_FILES['photoFile']['name']) or $_FILES['photoFile']['size'] == 0)
		journalise($userId, "F",'Ne pas oublier pas de sélectionner un fichier d\'abord. <button onclick="window.history.back();">Essayer à nouveau</button>') ;
	$source_file = $_FILES['photoFile']['tmp_name'] ;
	$image_size = getimagesize($source_file) ;
	if ($image_size === FALSE) {
		journalise($userId, 'E', "Ce fichier n'est pas une photo($displayed_id): " . $_FILES['photoFile']['name'] . '/' . $source_file) ;
		journalise($userId, "F", "Ce fichier ne semble pas être une image (JPEG, WEBP, PNG ou GIF), veuillez l'envoyer par email à webmaster@spa-aviation.be") ;
	}
	$image_width = $image_size[0] ;
	$image_height = $image_size[1] ;
	$image_type = $image_size[2] ;
	$image_basename = basename($source_file) ;
	switch ($image_type) {
		case IMAGETYPE_GIF: $image_filetype= "gif" ; break ;
		case IMAGETYPE_JPEG: $image_filetype= "jpg" ; break ;
		case IMAGETYPE_PNG: $image_filetype= "png" ; break ;
		case IMAGETYPE_WEBP: $image_filetype= "webp" ; break ;
		default: $image_filetype = pathinfo($source_file, PATHINFO_EXTENSION) ;
	}
	#	$avatar_filename = "$_SERVER[DOCUMENT_ROOT]/$avatar_root_directory/users/avatar$displayed_id.$image_filetype" ;
	$avatar_filename = "$_SERVER[DOCUMENT_ROOT]/$avatar_root_directory/avatar$displayed_id.$image_filetype" ;
	// Do we need to resize the image ?
	if ($image_width <= 200 and $image_height <= 200) {
		if (!move_uploaded_file($source_file, $avatar_filename)) {
			$error_code = $_FILES['photoFile']['error'] ;
			journalise($userId, 'E', "Impossible de déplacer le fichier photo ($source_file) of $displayed_id to $avatar_filename, error code $error_code") ;
			$change_profile_message .= "Impossible de mettre à jour la photo (error $error_code).<br/>" ;
		}

	} else { // Need to resize
		$resize_ratio = ($image_width > $image_height) ? 200 / $image_width  : 200 / $image_height;
		switch ($image_type) {
			case IMAGETYPE_GIF: $upload_image = imagecreatefromgif($source_file) ; break ;
			case IMAGETYPE_JPEG: $upload_image = imagecreatefromjpeg($source_file) ; break ;
			case IMAGETYPE_PNG: $upload_image = imagecreatefrompng($source_file) ; break ;
			case IMAGETYPE_WEBP: $upload_image = imagecreatefromwebp($source_file) ; break ;
			default:
				journalise($userId, 'E', "Format photo non supporté ($image_type) for $displayed_id: " . $_FILES['photoFile']['name'] . " == $source_file") ;
				$change_profile_message .= "Impossible de mettre à jour la photo (format non supporté, cela doit être JPG, WEBP, PNG, ou GIF).<br/>" ;
		}
		if (! $upload_image) journalise($userId, 'E', "Impossible de lire la photo pour $displayed_id: " . $_FILES['photoFile']['name']) ;
		$new_image = imagescale($upload_image, $image_width * $resize_ratio, $image_height * $resize_ratio) ;
		if (! $new_image) journalise($userId, 'E', "Impossible de scaler ($resize_ratio) for $displayed_id: " . $_FILES['photoFile']['name']) ;
		imagedestroy($upload_image) ;
		// Delete all previous versions (if any, could be different filetypes)
		foreach (glob("$_SERVER[DOCUMENT_ROOT]/$avatar_root_directory/avatar$displayed_id.*") as $file) {
			if (is_file($file)) {
				unlink($file); // Delete the file
				journalise($userId, 'D', "Deleted old avatar file $file for $displayed_id") ;
			}
		}
		// Save the image with good quality
		switch ($image_type) {
			case IMAGETYPE_GIF: imagegif($new_image, "$_SERVER[DOCUMENT_ROOT]/$avatar_root_directory/avatar$displayed_id.gif") ; break ;
			case IMAGETYPE_JPEG: imagejpeg($new_image, "$_SERVER[DOCUMENT_ROOT]/$avatar_root_directory/avatar$displayed_id.jpg", 90) ; break ;
			case IMAGETYPE_PNG: imagepng($new_image, "$_SERVER[DOCUMENT_ROOT]/$avatar_root_directory/avatar$displayed_id.png", 0) ; break ;
			case IMAGETYPE_WEBP: imagewebp($new_image, "$_SERVER[DOCUMENT_ROOT]/$avatar_root_directory/avatar$displayed_id.webp", 80) ; break ;
		}
	} // End of resize
	// Update the avatar for this user
	mysqli_query($mysqli_link, "update $table_person set avatar = 'avatar$displayed_id.$image_filetype' where jom_id = $displayed_id")
                        or journalise($userId, "F", "Erreur systeme lors de la mise à jour de $table_person (avatar): " . mysqli_error($mysqli_link)) ;
	if ($mysqli_link->affected_rows > 0) 
		journalise($userId, 'I', "Changement de photo($me[username]/$displayed_id)") ;
}

// Apply any change on the log book tab before fetching all displayed_id information
if (isset($_REQUEST['action']) and $_REQUEST['action'] == 'log' and !$read_only) {
	$pic_minutes = trim($_REQUEST['pic_minutes']) ;
	if (!is_numeric($pic_minutes)) journalise($userId, "F", "Invalid value for pic_minutes $pic_minutes") ;
	$dc_minutes = trim($_REQUEST['dc_minutes']) ;
	if (!is_numeric($dc_minutes)) journalise($userId, "F", "Invalid value for dc_minutes $dc_minutes") ;
	$fi_minutes = trim($_REQUEST['fi_minutes']) ;
	if (!is_numeric($fi_minutes)) journalise($userId, "F", "Invalid value for fi_minutes $fi_minutes") ;
	$day_landings = trim($_REQUEST['day_landings']) ;
	if (!is_numeric($day_landings)) journalise($userId, "F", "Invalid value for day_landings $day_landings") ;
	$night_landings = trim($_REQUEST['night_landings']) ;
	if (!is_numeric($night_landings)) journalise($userId, "F", "Invalid value for night_landings $night_landings") ;

	mysqli_query($mysqli_link, "UPDATE $table_person SET pic_minutes=$pic_minutes, dc_minutes=$dc_minutes, fi_minutes=$fi_minutes,
		day_landings=$day_landings, night_landings=$night_landings
		WHERE jom_id = $displayed_id")
		or journalise($userId, "F", "Erreur systeme lors de la mise a jour de $table_person: " . mysqli_error($mysqli_link)) ;
	$affected_rows += mysqli_affected_rows($mysqli_link) ;
	$change_profile_message .= ($affected_rows > 0) ? "Changement(s) effectué(s).<br/>" : "Aucun changement effectué.<br/>" ;
	if ($affected_rows > 0) 
		journalise($userId, 'I', "Changement de profil($me[username]/$displayed_id): carnet de vols") ;
}

// Apply any change on the social tab before fetching all displayed_id information
if (isset($_REQUEST['action']) and $_REQUEST['action'] == 'social' and !$read_only) {
	$facebook = mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['facebook'])) ;
	$linkedin = mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['linkedin'])) ;
	$twitter = mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['twitter'])) ;
	$affected_rows = 0 ;
	foreach (array('facebook', 'linkedin', 'twitter') as $social_network) {
		$profile = ${$social_network} ;
		if ($profile != '' ) {
			mysqli_query($mysqli_link, "INSERT INTO $table_social(s_jom_id, s_network, s_profile)
				VALUES($displayed_id, '$social_network', '$profile')
				ON DUPLICATE KEY UPDATE s_profile='$profile'")
				or journalise($userId, "F", "Erreur systeme lors de la mise a jour de $table_social: " . mysqli_error($mysqli_link)) ;
			$affected_rows += mysqli_affected_rows($mysqli_link) ;
		}
	}
	$change_profile_message .= ($affected_rows > 0) ? "Changement(s) effectué(s).<br/>" : "Aucun changement effectué.<br/>" ;
	if ($affected_rows > 0) 
		journalise($userId, 'I', "Changement de profil($me[username]/$displayed_id): facebook: $facebook, twitter: $twitter, linkedin: $linkedin") ;
}

// Apply any change on validity before fetching all displayed_id information
if (isset($_REQUEST['action']) and $_REQUEST['action'] == 'validity' and !$read_only) {
	$result = mysqli_query($mysqli_link, "SELECT * FROM $table_validity_type") 
		or journalise($userId, "F", "Erreur systeme lors du parcours des types de validites: ". mysqli_error($mysqli_link)) ;
	$affected_rows = 0 ;
	$log = '' ;
	while ($row =  mysqli_fetch_array($result)) {
		$type = $row['id'] ;
		$ident_value = (isset($_REQUEST['ident_value'][$type])) ? mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['ident_value'][$type])) : '' ;
		$grant_date = (isset($_REQUEST['grant_date'][$type])) ?mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['grant_date'][$type])) : '' ;
		$expire_date = (isset($_REQUEST['expire_date'][$type])) ?mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['expire_date'][$type])) : '' ;
		if ($ident_value == '' and $grant_date == '' and $expire_date == '') continue ;
		if ($ident_value == '' and $grant_date == '' and $expire_date == '') continue ;
		$sql_statement = "REPLACE INTO $table_validity(jom_id, validity_type_id, ident_value, grant_date, expire_date)
			VALUES($displayed_id, $type, '$ident_value', '$grant_date', '$expire_date')"; 
		mysqli_query($mysqli_link, $sql_statement)
			or journalise($userId, "F","Impossible de mettre à jour les validités/annotations: " . mysqli_error($mysqli_link)) ;
		$affected_rows += mysqli_affected_rows($mysqli_link) ;
		$log .= "$row[name] ($ident_value): $grant_date -> $expire_date; \n" ;
	}
	$affected_rows += mysqli_affected_rows($mysqli_link) ;
	mysqli_free_result($result) ;
	// newValidityId=6&new_ident_value=test&new_grant_date=2000-01-01&new_expire_date=2011-01-01
	if (isset($_REQUEST['newValidityId'])) {
		$newValidityId = intval(trim($_REQUEST['newValidityId'])) ;
		if (! is_numeric($newValidityId) or $newValidityId <= 0) journalise($userId, "F", "Invalid newValidityId ($newValidityId)") ;
		$new_ident_value = mysqli_real_escape_string($mysqli_link, web2db(cleanInput($_REQUEST['new_ident_value']))) ;
		$new_grant_date = mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['new_grant_date'])) ;
		if ($new_grant_date == '')
			$log .= "empty grant date for new validity $newValidityId;\n" ;
		else {
			$new_expire_date = mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['new_expire_date'])) ;
			mysqli_query($mysqli_link, "INSERT INTO $table_validity(jom_id, validity_type_id, ident_value, grant_date, expire_date)
				VALUES($displayed_id, $newValidityId, '$new_ident_value', '$new_grant_date', '$new_expire_date')")
				or journalise($userId, "F","Impossible d'ajouter la validité/annotation: " . mysqli_error($mysqli_link)) ;
			$affected_rows++ ;
			$log .= "new $newValidityId ($new_ident_value): $new_grant_date -> $new_expire_date; \n" ;
		}
	}
	$change_profile_message .= ($affected_rows > 0) ? "Changement(s) effectué(s).<br/>" : "Aucun changement effectué.<br/>" ;
	if ($affected_rows > 0)
		journalise($userId, 'W', "$affected_rows validités changées pour $me[username]/$displayed_id: $log") ;
}

if (isset($_REQUEST['action']) and $_REQUEST['action'] == 'delete_rating' and !$read_only) {
	$validity_id = intval(trim($_REQUEST['validity_id'])) ;
	if (! $validity_id or $validity_id <= 0) journalise($userId, "F", "Rating type is invalid") ;
	mysqli_query($mysqli_link, "DELETE FROM $table_validity WHERE jom_id=$displayed_id AND validity_type_id=$validity_id")
		or journalise($userId, "F", "Cannot delete rating: " . mysqli_error($mysqli_link)) ;
	journalise($userId, "W", "Rating $validity_id deleted") ;
}
// Apply any change before fetching all displayed_id information
if (isset($_REQUEST['action']) and $_REQUEST['action'] == 'profile' and !$read_only) {
	$home_phone = mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['home_phone'])) ;
	$cell_phone = mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['cell_phone'])) ;
	$work_phone = mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['work_phone'])) ;
	$email = mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['email'])) ;
	if ((strlen($email) == 0) or ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
		journalise($userId, 'F', "Adresse email invalide pour $me[username]/$displayed_id: $email") ;
	}
	$address = web2db(mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['address']))) ;
	$zipcode = web2db(mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['zipcode']))) ;
	$city = web2db(mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['city']))) ;
	$country = mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['country'])) ;
	$birthdate = (isset($_REQUEST['birthdate'])) ? mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['birthdate'])) : '';
	$sex = (isset($_REQUEST['sex'])) ? mysqli_real_escape_string($mysqli_link, trim($_REQUEST['sex'])) : 0 ;
	if (!is_numeric($sex)) $sex = 0 ;
	$hide_flight = (isset($_REQUEST['hide_flight'])) ? mysqli_real_escape_string($mysqli_link, trim($_REQUEST['hide_flight'])) : 0 ;
	if (!is_numeric($hide_flight)) $hide_flight = 0 ;
	$first_name = web2db(mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['first_name']))) ;
	$last_name = web2db(mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['last_name']))) ;
//	if ($first_name == '' or $last_name == '') {
//		journalise($userId, 'E', "Nom ou prénom invalides pour $me[username]/$displayed_id: prenom=" . db2web($first_name) . ", nom: " . db2web($last_name)) ;
//		journalise($userId, "F", "Le nom et/ou le prénom sont invalides. Changements refusés.") ;
//	}
	mysqli_query($mysqli_link, "update $table_person set home_phone='$home_phone', work_phone='$work_phone', cell_phone='$cell_phone',
		address='$address', zipcode='$zipcode', city='$city', country='$country', birthdate='$birthdate', sex=$sex, email='$email',
		first_name='$first_name', last_name='$last_name', hide_flight_time=$hide_flight where jom_id = $displayed_id")
		or journalise($userId, "F", "Erreur systeme lors de la mise a jour de $table_person: " . mysqli_error($mysqli_link)) ;
	$affected_rows = mysqli_affected_rows($mysqli_link) ;
	if ($first_name != '' and $last_name != '') {
		mysqli_query($mysqli_link, "update $table_users set name='$first_name $last_name' where id = $displayed_id")
			or journalise($userId, "F", "Erreur systeme lors de la mise a jour de $table_users: " . mysqli_error($mysqli_link)) ;
		$affected_rows += mysqli_affected_rows($mysqli_link) ;
	}
	if ($email != '') {
		mysqli_query($mysqli_link, "update $table_users set email='$email' where id = $displayed_id")
			or journalise($userId, "F", "Erreur systeme lors de la mise a jour de $table_users/email: " . mysqli_error($mysqli_link)) ;
		$affected_rows += mysqli_affected_rows($mysqli_link) ;
	}
	$change_profile_message = ($affected_rows > 0) ? "Changement(s) effectué(s).<br/>" : "Aucun changement effectué.<br/>" ;
	if ($affected_rows > 0) 
		journalise($userId, 'I', "Changement de profil($me[username]/$displayed_id): tel $cell_phone / $home_phone / $work_phone, naissance: $birthdate, email: $email, prénom: " .
			db2web($first_name) . ", nom: " . db2web($last_name)) ;
}

// Apply any change before fetching all displayed_id information
if (isset($_REQUEST['action']) and $_REQUEST['action'] == 'alt_contact' and !$read_only) {
	$contactName = mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['c_name'])) ;
	$contactRelationship = mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['c_relationship'])) ;
	$contactPhone = mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['c_phone'])) ;
	$contactEmail = mysqli_real_escape_string($mysqli_link, cleanInput($_REQUEST['c_email'])) ;
	mysqli_query($mysqli_link, "update $table_person set contact_name='$contactName', contact_relationship='$contactRelationship',
		contact_phone='$contactPhone', contact_email='$contactEmail' where jom_id = $displayed_id")
		or journalise($userId, "F", "Erreur systeme lors de la mise a jour de $table_person: " . mysqli_error($mysqli_link)) ;
	$affected_rows = mysqli_affected_rows($mysqli_link) ;
	$change_profile_message = ($affected_rows > 0) ? "Changement(s) effectué(s).<br/>" : "Aucun changement effectué.<br/>" ;
	if ($affected_rows > 0) 
		journalise($userId, 'I', "Changement de contact alternatif($me[username]/$displayed_id): nom: " . db2web($contactName) . 
			", relation: " . db2web($contactRelationship) . ", téléphone: " . db2web($contactPhone) .", email: " . db2web($contactEmail));
}

// Fetch AGAIN all information about the user since they may have been modified by the above...
$result = mysqli_query($mysqli_link, "SELECT *,u.username as username,u.email as email, date(p.birthdate) as birthdate,
		GROUP_CONCAT(CONCAT(s_network, '-', s_profile) SEPARATOR ';') AS social_networks
	FROM $table_person p 
		JOIN $table_users u on p.jom_id = u.id 
		LEFT JOIN $table_social s ON s.s_jom_id = u.id
		LEFT JOIN $table_company_member AS cm ON cm.cm_member = $displayed_id
        LEFT JOIN $table_company AS c ON c.c_id = cm.cm_company
	WHERE u.id = $displayed_id
	GROUP BY u.id") 
		or journalise($userId, "F", "Erreur interne: " . mysqli_error($mysqli_link)) ;
$me = mysqli_fetch_array($result) or journalise($userId, "F", "Utilisateur inconnu") ;
$me['name'] = db2web($me['name']) ; 
$me['username'] = db2web($me['username']) ; 
$me['first_name'] = db2web($me['first_name']) ; 
$me['last_name'] = db2web($me['last_name']) ; 
$me['cell_phone'] = canonicalizePhone($me['cell_phone']) ;
$me['home_phone'] = canonicalizePhone($me['home_phone']) ;
$me['work_phone'] = canonicalizePhone($me['work_phone']) ;
foreach(explode(';', $me['social_networks']) as $social_network) {
	if (strpos($social_network, '-') === FALSE) continue ;
	list($network, $profile) = explode('-', $social_network, 2) ;
	$social_networks[$network] = $profile ;
}
$me['facebook'] = (isset($social_networks['facebook'])) ? $social_networks['facebook'] : '';
$me['linkedin'] = (isset($social_networks['linkedin'])) ? $social_networks['linkedin'] : '';
$me['twitter'] = (isset($social_networks['twitter'])) ? $social_networks['twitter'] : '';
if ($userIsBoardMember or $userIsInstructor or $userId == $displayed_id) { // Private information only for admins & FI
	$me['address'] = db2web($me['address']) ; 
	$me['zipcode'] = db2web($me['zipcode']) ; 
	$me['city'] = db2web($me['city']) ; 
	$me['country'] = db2web($me['country']) ;
	$me['company_name'] = db2web($me['c_name']) ; 
	$me['company_address'] = db2web($me['c_address']) ; 
	$me['company_zipcode'] = db2web($me['c_zipcode']) ; 
	$me['company_city'] = db2web($me['c_city']) ; 
	$me['company_country'] = db2web($me['c_country']) ;
	$me['company_bce'] = db2web($me['c_bce']) ;
	$me['contact_name'] = db2web($me['contact_name']) ;
	$me['contact_relationship'] = db2web($me['contact_relationship']) ;
	$me['contact_phone'] = canonicalizePhone($me['contact_phone']) ;
	$me['contact_email'] = db2web($me['contact_email']) ;
}

// Be paranoid and escape all HTML special characters to avoid XSS attacks (even if we have already cleaned the data before saving it in the database)
foreach($me as $key => $value)
	$me[$key] = cleanHTML($value) ;

?>
<div class="container-fluid">
<div class="row">
<h2>Profil de <?=$me['name']?></h2>
</div><!-- row -->

<form>
<div class="row">
		<label for="pilotSelect" class="col-form-label col-sm-6 col-md-4 col-lg-3">En tant que membre connecté(e), vous pouvez choisir le membre à afficher:</label>
		<div class="col-sm-6 col-md-3 col-lg-2">
			<select id="pilotSelect" name="displayed_id" class="form-select" onchange="pilotChange('<?=$_SERVER['PHP_SELF']?>', this);">
			</select>
		</div> <!-- col -->
	<div class="col-sm-12 col-md-5">
		Ajouter <?=$me['name']?> à mes contacts: 
		<a href="vcard.php?id=<?=$displayed_id?>" title="Télécharge carte de visite VCF"><i class="bi bi-person-vcard-fill"></i></a> 
		<a href="vcard.php?id=<?=$displayed_id?>&qr=yes" title="Affiche un QR code"><i class="bi bi-qr-code"></i></a> 
 	</div> <!--- col -->
</div> <!--- row -->
</form>

<div class="row">
<div class="col-12">
<?php
print($change_profile_message) ; // Display any error message
$read_only_attribute = ($read_only) ? ' readonly disabled' : '' ;
$user_only_attribute = (! $user_only) ? ' readonly disabled' : '' ;

?>
</div> <!-- col -->
</div> <!-- row -->

<br/>
<ul class="nav nav-tabs" role="tablist">
	<li class="nav-item">
  		<a class="nav-link active" role="presentation" data-bs-toggle="tab" data-bs-target="#main" aria-current="page" href="#main">Contact membre</a>
	</li>
<?php
if ($userIsBoardMember or $userIsInstructor or $userId == $displayed_id) { // Private information is only for admins & FI
?>
	<li class="nav-item">
  		<a class="nav-link" role="presentation" data-bs-toggle="tab" data-bs-target="#emergency_contact" aria-current="page" href="#main">Contact alternatif  <i class="bi bi-eye-slash text-warning"></i></a>
	</li>
<?php
} // end of private information tab
?>
	<li class="nav-item">
  		<a class="nav-link" role="presentation" data-bs-toggle="tab" data-bs-target="#validity" aria-current="page" href="#validity">Validités / annotations club</a>
	</li>
	<li class="nav-item">
  		<a class="nav-link" role="presentation" data-bs-toggle="tab" data-bs-target="#log" aria-current="page" href="#log">Carnet de vols</a>
	</li>
	<li class="nav-item">
  		<a class="nav-link" role="presentation" data-bs-toggle="tab" data-bs-target="#photo" aria-current="page" href="#photo">Photo</a>
	</li>
	<li class="nav-item">
  		<a class="nav-link" role="presentation" data-bs-toggle="tab" data-bs-target="#social_network" aria-current="page" href="#social_network">Réseaux sociaux</a>
	</li>
	<li class="nav-item">
  		<a class="nav-link" role="presentation" data-bs-toggle="tab" data-bs-target="#company" aria-current="page" href="#company">Facturation</a>
	</li>
</ul>

<div class="tab-content">

<div id="main" class="tab-pane fade show active" role="tabpanel">
<?php
	$phoneIcon = ($me['cell_phone'] != '') ? "&nbsp;<a href=\"tel:$me[cell_phone]\"><i class=\"bi bi-telephone-fill\" title=\"Appeler\"></i></a>&nbsp;" : '' ;
	$whatsAppIcon = ($me['cell_phone'] != '') ? "&nbsp;<a href=\"https://wa.me/$me[cell_phone]\"><i class=\"bi bi-whatsapp\" title=\"Envoyer un message WhatsApp\"></i></a>&nbsp;" : '' ;
	$emailIcon = ($me['email'] != '') ? "&nbsp;<a href=\"mailto:$me[email]\"><i class=\"bi bi-envelope-fill\" title=\"Envoyer email\"></i></a>&nbsp;" : '' ;
?>
<form action="<?=$_SERVER['PHP_SELF']?>" method="get" role="form" class="Xform-horizontal">
<input type="hidden" name="action" value="profile">
<input type="hidden" name="displayed_id" value="<?=$displayed_id?>">
<div class="row mb-3">
	<label for="usernameInputId" class="col-form-label col-sm-4 col-md-3 col-lg-2">Nom d'utilisateur:</label>
	<div class="col-sm-4">
		<input type="text" class="form-control" id="usernameInputId" value="<?=$me['username']?>" readonly disabled>
		<span class="input-group-addon">(contacter webmaster@spa-aviation.be pour changer)</span>
		<!-- Some weird interactions with some password managers, e.g., LastPass, changing the value into "User" -->
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label for="nameId" class="col-form-label col-sm-4 col-md-3 col-lg-2">Nom complet:</label>
	<div class="col-sm-4">
		<input type="text" class="form-control" name="name" id="nameId" value="<?=$me['name']?>" readonly disabled>
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label for="first_nameId" class="col-form-label col-sm-4 col-md-3 col-lg-2">Prénom:</label>
	<div class="col-sm-4">
		<input type="text" class="form-control" name="first_name" id="first_nameId" value="<?=$me['first_name']?>" autocomplete="given-name" <?=$read_only_attribute?>>
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label for="last_nameId" class="col-form-label col-sm-4 col-md-3 col-lg-2">Nom:</label>
	<div class="col-sm-4">
			<input type="text" class="form-control" name="last_name" id="last_nameId" value="<?=$me['last_name']?>" autocomplete="family-name" <?=$read_only_attribute?>>
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
        <label for="emailId" class="col-form-label col-sm-4 col-md-2 col-lg-2">Adresse e-mail<?=$emailIcon?>:</label>
        <div class="col-sm-4">
	       	<div class="input-group">
                <input type="email" class="form-control" name="email" id="emailId" value="<?=$me['email']?>" autocomplete="email" <?=$read_only_attribute?>>
                <span class="input-group-addon">(obligatoire)</span>
            </div><!-- input group -->
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
        <label for="cell_phoneId" class="col-form-label col-sm-4 col-md-2 col-lg-2">Téléphone mobile<?=$phoneIcon?> <?=$whatsAppIcon?>:</label>
        <div class="col-sm-4">
	       	<div class="input-group">
                <input type="tel" class="form-control" name="cell_phone" id="cell_phoneId" value="<?=$me['cell_phone']?>" autocomplete="mobile tel" <?=$read_only_attribute?>>
                <span class="input-group-addon">(obligatoire)</span>
            </div><!-- input group -->
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
        <label for="home_phoneId" class="col-form-label col-sm-4 col-md-2 col-lg-2">Téléphone privé:</label>
        <div class="col-sm-4">
                <input type="tel" class="form-control" name="home_phone" id="home_phoneId" value="<?=$me['home_phone']?>" autocomplete="home tel" <?=$read_only_attribute?>>
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
        <label for="work_phoneId" class="col-form-label col-sm-4 col-md-2 col-lg-2">Téléphone travail:</label>
        <div class="col-sm-4">
                <input type="tel" class="form-control" name="work_phone" id="work_phoneId" value="<?=$me['work_phone']?>" autocomplete="work tel" <?=$read_only_attribute?>>
	</div> <!-- col -->
</div> <!-- row -->
<?php
if ($userIsBoardMember or $userIsInstructor or $userId == $displayed_id) { // Private information is only for admins & FI
?>
<div class="row mb-3">
        <label for="addressId" class="col-form-label col-sm-4 col-md-2 col-lg-2">Rue <i class="bi bi-eye-slash text-warning"></i>:</label>
        <div class="col-sm-4">
        	<div class="input-group">
                <input type="text" class="form-control" name="address" id="addressId" value="<?=$me['address']?>" autocomplete="street-address" <?=$read_only_attribute?>>
            </div><!-- input group -->
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
        <label for="zipcodeId" class="col-form-label col-sm-4 col-md-2 col-lg-2">Code postal <i class="bi bi-eye-slash text-warning"></i>:</label>
        <div class="col-sm-4">
        	<div class="input-group">
                <input type="text" class="form-control" name="zipcode" id="zipcodeId" value="<?=$me['zipcode']?>" autocomplete="postal-code" <?=$read_only_attribute?>>
            </div><!-- input group -->
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
        <label for="cityId" class="col-form-label col-sm-4 col-md-2 col-lg-2">Commune <i class="bi bi-eye-slash text-warning"></i>:</label>
        <div class="col-sm-4">
        	<div class="input-group">
                <input type="text" class="form-control" name="city" id="cityId" value="<?=$me['city']?>" autocomplete="address-level2" <?=$read_only_attribute?>>
            </div><!-- input group -->
	</div> <!-- col -->
</div> <!-- row -->
<div for="countryId" class="row mb-3">
        <label class="col-form-label col-sm-4 col-md-2 col-lg-2">Pays <i class="bi bi-eye-slash text-warning"></i>:</label>
        <div class="col-sm-4">
        	<div class="input-group">
                <input type="text" class="form-control" name="country" id="countryId" value="<?=$me['country']?>" autocomplete="country-name" <?=$read_only_attribute?>>
            </div><!-- input group -->
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
        <label class="col-form-label col-sm-4 col-md-2 col-lg-2">Date de naissance <i class="bi bi-eye-slash text-warning"></i>:</label>
        <div class="col-sm-4">
        	<div class="input-group">
                <input type="date" class="form-control" name="birthdate" placeholder="AAAA-MM-JJ" value="<?=$me['birthdate']?>" autocomplete="bday" <?=$user_only_attribute?>>
                <span class="input-group-addon">(optionnel)</span>
            </div><!-- input group -->
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
        <label class="col-form-label col-sm-4 col-md-2 col-lg-2">Genre <i class="bi bi-eye-slash text-warning"></i>:</label>
        <div class="col-sm-4">
        	<div class="input-group">
				<select class="form-control" name="sex" <?=$user_only_attribute?>>@
					<option value="0" <?=($me['sex'] == 0) ? 'selected':''?>>Inconnu</option>
					<option value="1" <?=($me['sex'] == 1) ? 'selected':''?>>Masculin</option>
					<option value="2" <?=($me['sex'] == 2) ? 'selected':''?>>Féminin</option>
				</select>
                <span class="input-group-addon">(optionnel)</span>
            </div><!-- input group -->
	</div> <!-- col -->
</div> <!-- row -->
<?php
} // Private information 
?>
<div class="row mb-3">
        <label class="col-form-label col-sm-4 col-md-2 col-lg-2">Heures de vol:</label>
        <div class="col-sm-4">
        	<div class="input-group">
				<select class="form-control" name="hide_flight" <?=$user_only_attribute?>>
					<option value="0" <?=($me['hide_flight_time'] == 0) ? 'selected':''?>>Montrer</option>
					<option value="1" <?=($me['hide_flight_time'] == 1) ? 'selected':''?>>Cacher</option>
				</select>
                <span class="input-group-addon">(optionnel)</span>
            </div><!-- input group -->
	</div> <!-- col -->
</div> <!-- row -->

<p><i class="bi bi-eye-slash text-warning"></i> Ces informations sont exclusivement visibles par les instructeurs et les membres de l'Organisme d'Administration du club.</p>

<?php
if (! $read_only) {
	print('<div class="row"><button type="submit" class="col-sm-offset-2 col-md-offset-1 col-sm-3 col-md-2 btn btn-primary">Enregistrer les changements</button></div>') ;
}
?>
</form>
</div> <!-- tabpanel id=main -->

<div id="log" class="tab-pane fade" role="tabpanel">
<div class="row mb-5">
    <div class="col">
	Configuration initiale de votre carnet de vols. Vous pouvez aussi <a href="mobile_mylog.php">visualiser votre carnet de vols</a> sur base des entrées
	dans les carnets de routes des avions RAPCS et autres.
    </div><!-- col -->
</div> <!-- row -->
<form action="<?=$_SERVER['PHP_SELF']?>" method="get" role="form" class="form-horizontal">
<input type="hidden" name="action" value="log">
<input type="hidden" name="displayed_id" value="<?=$displayed_id?>">
<div class="row mb-3">
	<label class="col-form-label col-sm-4 col-md-2">Minutes de vol en tant que PIC:</label>
	<div class="col-sm-4 col-md-1">
		<input type="text" class="form-control" name="pic_minutes" value="<?=$me['pic_minutes']?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label class="col-form-label col-sm-4 col-md-2">Minutes de vol en dual command:</label>
	<div class="col-sm-4 col-md-1">
		<input type="text" class="form-control" name="dc_minutes" value="<?=$me['dc_minutes']?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label class="col-form-label col-sm-4 col-md-2">Minutes de vol en tant qu'instructeur:</label>
	<div class="col-sm-4 col-md-1">
		<input type="text" class="form-control" name="fi_minutes" value="<?=$me['fi_minutes']?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label class="col-form-label col-sm-4 col-md-2">Atterrissage(s) de jour:</label>
	<div class="col-sm-4 col-md-1">
		<input type="text" class="form-control" name="day_landings" value="<?=$me['day_landings']?>">
	</div> <!-- col -->
</div> <!-- row -->
<div class="row mb-3">
	<label class="col-form-label col-sm-4 col-md-2">Atterrissage(s) de nuit:</label>
	<div class="col-sm-4 col-md-1">
		<input type="text" class="form-control" name="night_landings" value="<?=$me['night_landings']?>">
	</div> <!-- col -->
</div> <!-- row -->
<?php
if (! $read_only) {
	print('<div class="row mb-3">
        <button type="submit" class="col-sm-offset-2 col-md-offset-1 col-sm-3 col-md-2 btn btn-primary">Enregistrer les changements
        </button></div>') ;
}
?>
</form>
</div> <!-- tabpanel id = log -->

<div id="photo" class="tab-pane fade" role="tabpanel">
<div class="row">
<div class="col-12 col-sm-6 col-md-4">
<h4>Photo sur le site</h4>
<?php
if ($me['avatar'] != '') {
	print("<img src=\"$avatar_root_uri/$me[avatar]\" class=\"col-12 col-sm-6 col-md-4\">") ;
} else {
	print("<p>Aucune photo de profil n'a été téléchargée.</p>") ;
}
if (! $read_only) {
	print('<form action="' . $_SERVER['PHP_SELF'] . '" method="post" enctype="multipart/form-data" role="form" class="form-inline">
			<input type="hidden" name="action" value="photo">
			<input type="hidden" name="displayed_id" value="' . $displayed_id . '">
		<div class="form-group">
			<label class="control-label">Fichier pour la nouvelle photo (format JPEG et 200 x 200 pixels de préférence):</label>
			<input type="file" name="photoFile" class="form-control col-sm-6 col-md-2"/>
		</div> <!-- form-group -->
		<div class="form-group"-->
			<button type="submit" class="col-sm-offset-2 col-md-offset-1 btn btn-primary">Mettre à jour la photo</button>
		</div> <!-- form-group -->
	</form>') ;
}
?>
</div> <!-- col site photo-->
<div class="col-12 col-sm-6 col-md-4">
<h4>Photo sur Gravatar</h4>
<img src="https://www.gravatar.com/avatar/<?=md5(strtolower(trim($me['email'])))?>?s=200&d=blank&r=pg" class="col-12 col-sm-6 col-md-4">
<p>Vous pouvez aussi utiliser le site gratuit <a href="https://gravatar.com/">Gravatar</a> pour y mettre votre photo 
	et la lier ainsi à votre adresse email <em><?=htmlspecialchars($me['email'])?></em>.</p>
</div> <!-- col gravatar photo -->
<div class="col-12 col-sm-6 col-md-4">
<h4>Photo du profil Facebook</h4>
<?php
	if ($me['facebook_id'] != '') {
		// The picture is read with the *application* access token (app_id|app_secret) that never expires: the token of the
		// user stored in facebook_token is invalidated by Facebook (password change, session changed, expiration...)
		$facebookClient = new Facebook([
			'app_id' => $fb_app_id,
			'app_secret' => $fb_app_secret,
			'default_graph_version' => 'v19.0',
		]);
		$fb_app_token = $fb_app_id . '|' . $fb_app_secret ;
		$fb_relink = false ;
		try {
			$fb_response = $facebookClient->get("/" . rawurlencode($me['facebook_id']) . "/picture?redirect=false&type=large", $fb_app_token);
			$fb_body = $fb_response->getDecodedBody() ;
			$fb_picture_url = $fb_body['data']['url'] ?? '' ;
			if (is_string($fb_picture_url) and str_starts_with($fb_picture_url, 'https://')) {
				print('<img src="' . htmlspecialchars($fb_picture_url) . '" style="width: auto;" alt="Photo de profil Facebook">') ;
			} else {
				print('<p>Pas de photo de profil Facebook disponible.</p>') ;
			}
			// No token needed: Facebook redirects the app-scoped id to the profile
			print('<a class="btn btn-primary" href="https://www.facebook.com/app_scoped_user_id/' . rawurlencode($me['facebook_id']) . '" target="_blank" rel="noopener"><i class="bi bi-facebook"></i> Voir le profil Facebook <i class="bi bi-box-arrow-up-right"></i></a>') ;
		} catch(Facebook\Exceptions\FacebookResponseException $e) {
			// When Graph returns an error: details only in the journal, never displayed
			journalise($userId, 'E', 'Erreur Facebook Graph lors de la récupération de la photo Facebook pour ' . $me['username'] . ' (code ' . $e->getCode() . ', sous-code ' . $e->getSubErrorCode() . '): ' . $e->getMessage()) ;
			if ($e->getCode() == 190 or $e->getCode() == 102) { // Invalid/expired token or session: the stored user token is useless
				mysqli_query($mysqli_link, "UPDATE $table_person SET facebook_token = NULL WHERE jom_id = " . intval($displayed_id))
					or journalise($userId, "E", "Cannot clear facebook_token for $displayed_id: " . mysqli_error($mysqli_link)) ;
			}
			print('<p>La photo de profil Facebook n\'est pas disponible pour le moment.</p>') ;
			$fb_relink = true ;
		} catch(Facebook\Exceptions\FacebookSDKException $e) {
			journalise($userId, 'E', 'Erreur Facebook SDK lors de la récupération de la photo Facebook pour ' . $me['username'] . ': ' . $e->getMessage()) ;
			print('<p>La photo de profil Facebook n\'est pas disponible pour le moment.</p>') ;
		} catch(Exception $e) {
			journalise($userId, 'E', 'Erreur inconnue lors de la récupération de la photo Facebook pour ' . $me['username'] . ': ' . $e->getMessage()) ;
			print('<p>La photo de profil Facebook n\'est pas disponible pour le moment.</p>') ;
		}
		if ($fb_relink and $user_only) { // Only the owner can renew the link of its own Facebook account
			$facebookHelper = $facebookClient->getRedirectLoginHelper();
			$facebookAuthUrl = $facebookHelper->getLoginUrl(SITE_URL . 'mobile_profile.php', ['email','public_profile','user_link']);
			print('<p><a class="btn btn-outline-primary" href="' . htmlspecialchars($facebookAuthUrl) . '"><i class="bi bi-facebook"></i> Reconnecter mon compte Facebook</a></p>') ;
		}
	} else {
		print('<p>Compte Facebook inexistant ou pas lié au profil du site.</p>') ;
		if (! $read_only) {
			print('<p>Pour lier votre compte Facebook à votre profil du site, veuillez vous rendre dans <a href="mobile_profile.php">votre profil</a> et y ajouter votre identifiant Facebook.</p>') ;
		}
	}
?>
</div><!-- col facebook photo-->
<!-- TODO use Google profile photo ? -->
</div> <!-- row -->

</div> <!-- tabpanel id=photo -->

<?php
if ($userIsBoardMember or $userIsInstructor or $userId == $displayed_id) { // Private information is only for admins & FI
	$phoneIcon = ($me['contact_phone'] != '') ? "&nbsp;<a href=\"tel:$me[contact_phone]\"><i class=\"bi bi-telephone-fill\" title=\"Appeler\"></i></a>&nbsp;" : '' ;
	$whatsAppIcon = ($me['contact_phone'] != '') ? "&nbsp;<a href=\"https://wa.me/$me[contact_phone]\"><i class=\"bi bi-whatsapp\" title=\"Envoyer un message WhatsApp\"></i></a>&nbsp;" : '' ;
	$emailIcon = ($me['contact_email'] != '') ? "&nbsp;<a href=\"mailto:$me[contact_email]\"><i class=\"bi bi-envelope-fill\" title=\"Envoyer email\"></i></a>&nbsp;" : '' ;
?>
<div id="emergency_contact" class="tab-pane fade" role="tabpanel">
<div class="row">
<p>Veuillez introduire les informations de contact d'un proche (famille, ami, ...).  <i class="bi bi-eye-slash text-warning"></i> Ces informations,
	exclusivement visibles par les instructeurs et les membres de l'Organisme d'Administration du club,
	sont nécessaires en cas d'urgence ou de nécessité absolue ( accident , impossibilité de vous joindre, ..). 
	Il ne sera fait usage de ce contact qu'en cas d'extrême obligation.</p>
<p>Si vous avez des questions ou des préoccupations concernant la confidentialité de ces informations, n'hésitez pas à 
	contacter <a href="mailto:privacy@spa-aviation.be">privacy@spa-aviation.be</a>.</p>
</div> <!-- row -->
<div class="row">
<form action="<?=$_SERVER['PHP_SELF']?>" method="post" role="form" class="form-horizontal">
<input type="hidden" name="action" value="alt_contact">
<input type="hidden" name="displayed_id" value="<?=$displayed_id?>">
<div class="input-group mb-3">
	<label for="contactNameId" class="col-form-label col-sm-4 col-md-3 col-lg-2">Nom du contact <i class="bi bi-eye-slash text-warning"></i>:</label>
	<div class="col-sm-4">
		<input type="text" class="form-control" name="c_name" id="contactNameId" value="<?=$me['contact_name']?>" <?=$user_only_attribute?>>
	</div> <!-- col -->
</div> <!-- input-group -->
<div class="input-group mb-3">
	<label for="contactRelationshipId" class="col-form-label col-sm-4 col-md-3 col-lg-2">Relation <i class="bi bi-eye-slash text-warning"></i>:</label>
	<div class="col-sm-4">
		<input type="text" class="form-control" name="c_relationship" id="contactRelationshipId" value="<?=$me['contact_relationship']?>" placeholder="Conjoint(e), parent, partenaire, ..." <?=$user_only_attribute?>>
	</div> <!-- col -->
</div> <!-- input-group -->
<div class="input-group mb-3">
	<label for="contactPhoneId" class="col-form-label col-sm-4 col-md-3 col-lg-2">Téléphone <i class="bi bi-eye-slash text-warning"></i> <?=$phoneIcon?><?=$whatsAppIcon?>:</label>
	<div class="col-sm-4">
		<input type="text" class="form-control" name="c_phone" id="contactRelationshipId" value="<?=$me['contact_phone']?>" placeholder="Sous la forme +32471234567 sans les 0 ou les '.'" <?=$user_only_attribute?>>
	</div> <!-- col -->
</div> <!-- input-group -->
<div class="input-group mb-3">
	<label for="contactEmailId" class="col-form-label col-sm-4 col-md-3 col-lg-2">Adresse e-mail<?=$emailIcon?> <i class="bi bi-eye-slash text-warning"></i>:</label>
	<div class="col-sm-4">
		<input type="email" class="form-control" name="c_email" id="contactEmailId" value="<?=$me['contact_email']?>" <?=$user_only_attribute?>>
	</div> <!-- col -->
</div> <!-- input-group -->
<?php
if ($user_only) {
	print('<div class="form-group"><button type="submit" class="col-sm-offset-2 col-md-offset-1 col-sm-3 col-md-2 btn btn-primary">Enregistrer les changements</button></div>') ;
}
?>
</form>
</div> <!-- row -->
</div> <!-- tabpanel id=emergency_contact -->
<?php
} // end of private information tab
?>

<div id="social_network" class="tab-pane fade" role="tabpanel">
<div class="row">
	Les adresses Internet des pages des réseaux sociaux de ce membre. Les logos, si présents, sont cliquables.
</div> <!-- row -->
<div class="row">
<form action="<?=$_SERVER['PHP_SELF']?>" method="get" role="form" class="form-horizontal">
<?php
$facebook_img = ($me['facebook'] != '') ? "<a href=\"https://www.facebook.com/$me[facebook]\" target=\"_blank\"><img src=\"images/facebook_blue_100.png\" width=\”15\" height=\"15\"></a>\n" : '' ;
$linkedin_img = ($me['linkedin'] != '') ? "<a href=\"https://www.linkedin.com/in/$me[linkedin]\" target=\"_blank\"><img src=\"images/linkedin.jpg\"></a>\n" : "" ;
$twitter_img = ($me['twitter'] != '') ? "<a href=\"https://www.twitter.com/$me[twitter]\" target=\"_blank\"><img src=\"images/twitter.jpg\"></a>\n" : '' ;
?>
<input type="hidden" name="action" value="social">
<input type="hidden" name="displayed_id" value="<?=$displayed_id?>">
<div class="input-group mb-3">
	<label for="facebookId" class="col-form-label col-sm-2 col-md-1">Facebook <?=$facebook_img?>:</label>
	<span class="input-group-text">https://www.facebook.com/</span>
	<input type="text" class="form-control" name="facebook" id="facebookId" value="<?=$me['facebook']?>" placeholder="Ce qui suit https://www.facebook.com/ sur votre page personelle" <?=$read_only_attribute?>>
</div> <!-- input-group -->
<div class="input-group mb-3">
	<label for="linkedinId" class="col-form-label col-sm-2 col-md-1">LinkedIn <?=$linkedin_img?>:</label>
	<span class="input-group-text">https://www.linkedin.com/in/</span>
	<input type="text" class="form-control" name="linkedin" id="linkedinId" value="<?=$me['linkedin']?>" placeholder="Ce qui suit https://www.linkedin.com/in/ sur votre profil"<?=$read_only_attribute?>>
</div> <!-- input-group -->
<div class="input-group mb-3">
	<label for="twitterId" class="col-form-label col-sm-2 col-md-1">Twitter <?=$twitter_img?>:</label>
	<span class="input-group-text">@</span>
	<input type="text" class="form-control" name="twitter" id="twitterId" value="<?=$me['twitter']?>" <?=$read_only_attribute?>>
</div> <!-- input-group -->
<?php
if (! $read_only) {
	print('<div class="form-group"><button type="submit" class="col-sm-offset-2 col-md-offset-1 col-sm-3 col-md-2 btn btn-primary">Enregistrer les changements</button></div><br/>') ;
	// Initialize Facebook Client
	$facebookClient = new Facebook([
		'app_id' => $fb_app_id,
		'app_secret' => $fb_app_secret,
		'default_graph_version' => 'v19.0',
	]);
	// Initialize Google Client
	$google = new Google([
		'clientId'     => $google_client_id,
		'clientSecret' => $google_client_secret,
		'redirectUri'  => SITE_URL . 'mobile_profile.php', // Doit être identique à la console Google
	]);
	// Generate OAuth URLs
	$facebookHelper = $facebookClient->getRedirectLoginHelper();
	$facebookAuthUrl = $facebookHelper->getLoginUrl(SITE_URL . 'mobile_profile.php', ['email','public_profile','user_link']);
	$googleAuthUrl = $google->getAuthorizationUrl();
	$_SESSION['google_oauth2state'] = $google->getState(); // Unsure if used later... could be useful to differentiate multiple OAuth providers
	print('<div class="form-group">Faciliter la connexion/login en 
		<a class="col-sm-offset-2 col-md-offset-1 btn btn-primary" href="' . $facebookAuthUrl . '">
			<i class="bi bi-facebook"></i> liant mon compte Facebook</a> ou en
		<a class="col-sm-offset-2 col-md-offset-1 btn btn-outline-primary" href="' . $googleAuthUrl . '">
			<i class="bi bi-google"></i> liant mon compte Google</a></div>') ;
}
?>
</form>
</div> <!-- row -->
</div> <!-- id=social_network -->

<div id="company" class="tab-pane fade" role="tabpanel">
<div class="row">
<?php
	if ($me['company_name'] == '')
		print("<p>Aucune société n'est associée à votre compte membre. Les factures seront donc envoyées à votre nom et adresse personnelle.</p>") ;
	else {
?>
	<p>Les factures seront établies au nom de:
		<ul>
		<li><b>Nom de la société:</b> <?=$me['company_name']?></li>
		<li><b>Adresse:</b> <?=$me['company_address']?></li>
		<li><b>Ville:</b>  <?=$me['company_zipcode']?> <?=$me['company_city']?></li>
		<li><b>Pays:</b> <?=$me['company_country']?></li>
		<li><b>Code Entreprise (BCE):</b> <?=$me['company_bce']?></li>
	</ul>
	</p>
<?php
	} // company_name != ''
?>
</div> <!-- row -->
<div class="row">
	<hr>
	<p>Pour changer ces données, veuillez contacter par email: <a href="mailto:eric.vyncke@spa-aviation.be">eric.vyncke@spa-aviation.be</a>.</p>
</div>
</div> <!-- id=company -->

<div id="validity" class="tab-pane fade">

<?php
if (! $read_only) {
?>
<div class="row">
<div class="jumbotron">ATTENTION, ces validités ne sont pas tenues en compte pour des réservations dans le futur.
<br/><b>LE PILOTE DOIT TOUJOURS LES VÉRIFIER</b>
</div> <!-- col -->
</div> <!-- row -->

<div class="row">
<form action="<?=$_SERVER['PHP_SELF']?>" method="get" role="form">
<input type="hidden" name="action" value="validity">
<input type="hidden" name="displayed_id" value="<?=$displayed_id?>">
<div class="table-responsive">
<table class="table table-striped table-bordered">
<thead>
<tr>
<th class="validityHeader col-3 col-md-1">Nom</th>
<th class="validityHeader col-3 col-md-1">Code, identifiant, ...</th>
<th class="validityHeader col-3 col-md-1">Date d'obtention</th>
<th class="validityHeader col-3 col-md-1">Limite de validité</th>
</tr>
</thead>
<tbody>
<?php
$result = mysqli_query($mysqli_link, "select *
	from $table_validity_type t left join $table_validity v on validity_type_id = t.id and jom_id = $displayed_id
	where mandatory >= 0
	order by t.name") or journalise($userId, "F", "Erreur systeme a propos de l'access a validity: " . mysqli_error($mysqli_link)) ;
$options = '<option value="-1" style=\"background-color: #cccccc;\" disabled selected> -- validité/annotation à ajouter et remplir les cases sur cette ligne--</option>' ;
while ($row = mysqli_fetch_array($result)) {
	if ($row['grant_date']) {
		if ($userId == $displayed_id)
			$delete = " <a href=\"$_SERVER[PHP_SELF]?displayed_id=$displayed_id&validity_id=$row[id]&action=delete_rating\"><i class=\"bi bi-trash-fill text-danger\"></i></a>" ;
		else
			$delete = '' ;
		if ($row['mandatory'] < 0) # No more in use
			continue ;
		if ($row['mandatory_access_control'] == 0)
			$private_validity = '' ;
		else if ($userId == $displayed_id or $userIsInstructor or $userIsBoardMember)
			$private_validity = ' (<i class="bi bi-eye-slash text-warning"></i> seuls le membre, les administrateurs, et les instructeurs voient cette ligne) ' ;
		else
			continue ;
		print("<tr><td class=\"validityNameCell\">" . db2web($row['name']) . "$private_validity$delete</td>\n") ;
		$readonly = ($row['user_update'] == 0) ? ' readonly' : '' ;
		if ($row['ident_value_enable'])
			print("<td class=\"validityCell\"><input type=\"text\" name=\"ident_value[$row[id]]\" value=\"" . db2web($row['ident_value']) . "\"$readonly></td>\n") ;
		else	
			print("<td class=\"validityCell\"></td>\n") ;
		if ($row['mandatory_access_control'] == 0)  # Grant date is visible only for non privacy-related validities (e.g. non medical)
			print("<td class=\"validityCell\"><input type=\"date\" name=\"grant_date[$row[id]]\" value=\"$row[grant_date]\"$readonly></td>\n") ;
		else
			print("<td class=\"validityCell\"></td>\n") ;
		if ($row['time_limitation'])
			print("<td class=\"validityCell\"><input type=\"date\" name=\"expire_date[$row[id]]\" value=\"$row[expire_date]\"$readonly></td>\n") ;
		else	
			print("<td class=\"validityCell\"></td>\n") ;
		print("</tr>\n") ;
	} else
		if ($row['user_update'] != 0)
			$options = "$options<option value=\"$row[id]\">" . db2web($row['name']) . "</option>\n" ;
}
if ($userId == $displayed_id) {
	print("
	<tr>
	<td class=\"validityCell\">Nouvelle validité ou annotation club: <select name=\"newValidityId\" class=\"form-select\">$options</select></td>
	<td class=\"validityCell\"><input type=\"text\" name=\"new_ident_value\"/></td>
	<td class=\"validityCell\"><input type=\"date\" name=\"new_grant_date\"/></td>
	<td class=\"validityCell\"><input type=\"date\" name=\"new_expire_date\"/></td>
	</tr>") ;
}
print("</tbody>
</table>
</div> <!-- table responsive-->
</div> <!-- row -->\n") ;
if ($user_only) {
?>
<div class="checkbox col-sd-offset-2">
	<label>
		<input type="checkbox" onchange="checkboxChanged(this);"> je confirme la validité des informations
		ci-dessus. Toute fausse déclaration peut entraîner l'arrêt de mon appartenance au club.
	</label>
</div> <!-- checkbox -->
<div class="row col-sd-offset-2">
	<button type="submit" class="col-sm-offset-2 col-md-offset-1 col-sm-3 col-md-2 btn btn-primary" id="submitButton" disabled>Enregistrer les changements</button>
</div> <!-- row -->
<?php
} // if ($userId == $displayed_id)
?>
</form>
<?php
} // if (! $read_only)
?>
</div> <!-- validity -->

</div> <!-- content tab -->

</div> <!-- container -->
</body>
</html>