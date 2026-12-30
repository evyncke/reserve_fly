<?php
/*
   Copyright 2024-2026 Patrick Reginster (+Éric Vyncke for email fixups)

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

// This PHP script is fully integrated as a component of Joomla
require_once "dbi.php" ;

// Function CheckFileSize : Check all files size before upload 
// =====================
// $theFilesRequest: often $_Files
// $theInputFileName: the input type=file name
// $theMaxFileSize: the max size in bytes
// returns true if size of all files are OK


function MT_getName(int $joomID): string {
	global $mysqli_link, $table_person;
	$sql="SELECT first_name,last_name FROM $table_person WHERE jom_id= $joomID";
	$result = mysqli_query($mysqli_link, $sql) ;
	$name="joomid=ID$joomID";
	while ($row = mysqli_fetch_array($result)) {
		$name=$row['first_name']." ".$row['last_name'];
	}
	return $name;
}

function CheckFileSize(array $theFilesRequest, string $theInputFileName, int $theMaxFileSize) : bool
{
	$totalSize=0;
	foreach ($theFilesRequest[$theInputFileName]["error"] as $key => $error) {
		if ($error == UPLOAD_ERR_OK) {
			$tmp_name = $theFilesRequest[$theInputFileName]["tmp_name"][$key];
			$size=filesize($tmp_name);
			//print("CheckFileSize: theMaxFileSize=$theMaxFileSize size=$size");
			if($size>$theMaxFileSize) {
				return false;
			}
			$totalSize+=$size;
		}
	}
	if($totalSize>$theMaxFileSize) {
		return false;
	}
	return true;
}

// Function UploadFile : Upload one file in a upload folder 
// =====================
// $theFileRequest: often $_Files
// $theInputFileName: the input type=file name
// $theUploadFolder: the upload folder name
// $theFilePrefix: the uploaded file name starts with the prefix
// returns the file name
function UploadFile(array $theFileRequest, string $theInputFileName, string $theUploadFolder, string $theFilePrefix, int $theMaxNumberOfPixels) : string 
{
	global $userId ;
	$returnValue="";
	/* $ERROR values
	0 => 'There is no error, the file uploaded with success',
	1 => 'The uploaded file exceeds the upload_max_filesize directive in php.ini',
	2 => 'The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form',
	3 => 'The uploaded file was only partially uploaded',
	4 => 'No file was uploaded',
	6 => 'Missing a temporary folder',
	7 => 'Failed to write file to disk.',
	8 => 'A PHP extension stopped the file upload.'
	*/
	//print("UploadFile:theInputFileName=$theInputFileName, theFileRequest=");
	//var_dump($theFileRequest);
	//print("<br>");
	//var_dump($theFileRequest[$theInputFileName]["error"]);
	//print("<br>");
		
	$error=$theFileRequest[$theInputFileName]["error"];
	if ($error == UPLOAD_ERR_OK) {
		$tmp_name = $theFileRequest[$theInputFileName]["tmp_name"];
		//print_r($tmp_name);
		$name=basename($theFileRequest[$theInputFileName]["name"]);
		if (! IsAllowedUpload($tmp_name, $name)) {
			print("<p style=\"color: red;\">UploadFile: the file " . cleanHTML($name) . " is refused: only pictures (jpg, png, gif, webp, bmp, tiff, heic), PDF, MP3 and MP4 files are accepted.</p>");
			journalise($userId, "W", "Upload refused for file name " . cleanInput($name)) ;
			return $returnValue ;
		}
		//moveAndResizePicture($tmp_file, $upload_fileName, $maxImageSize)
		//if(move_uploaded_file($tmp_name, $theUploadFolder."/".$theFilePrefix.$name)) {
		if(moveAndResizePicture($tmp_name, $theUploadFolder."/".$theFilePrefix.$name, $theMaxNumberOfPixels)) {
			$returnValue=$theFilePrefix.$name;
		}
	}
	else if($error == UPLOAD_ERR_NO_FILE) {
		//print_r("UploadFiles: No file to upload!");
	}
	else {
		$errorString=UploadErrorString($error);
		print_r("UploadFile: Upload Error: $errorString !!");
	}
	return $returnValue;
}

// Function UploadFiles : Upload files in a upload folder 
// =====================
// $theFilesRequest: often $_Files
// $theInputFileName: the input type=file name
// $theUploadFolder: the upload folder name
// $theFilePrefix: the uploaded file name starts with the prefix
function UploadFiles(array $theFilesRequest, string $theInputFileName, string $theUploadFolder, string $theFilePrefix, int $theMaxNumberOfPixels) : bool
{
	global $userId ;
	$returnValue=false;
	/* $ERROR values
	0 => 'There is no error, the file uploaded with success',
	1 => 'The uploaded file exceeds the upload_max_filesize directive in php.ini',
	2 => 'The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form',
	3 => 'The uploaded file was only partially uploaded',
	4 => 'No file was uploaded',
	6 => 'Missing a temporary folder',
	7 => 'Failed to write file to disk.',
	8 => 'A PHP extension stopped the file upload.'
	*/
		
	foreach ($theFilesRequest[$theInputFileName]["error"] as $key => $error) {
		if ($error == UPLOAD_ERR_OK) {
			$tmp_name = $theFilesRequest[$theInputFileName]["tmp_name"][$key];
			//print_r($tmp_name);
			$name=basename($theFilesRequest[$theInputFileName]["name"][$key]);
			if (! IsAllowedUpload($tmp_name, $name)) {
				print("<p style=\"color: red;\">UploadFiles: the file " . cleanHTML($name) . " is refused: only pictures (jpg, png, gif, webp, bmp, tiff, heic), PDF, MP3 and MP4 files are accepted.</p>");
				journalise($userId, "W", "Upload refused for file name " . cleanInput($name)) ;
				continue ;
			}
			//moveAndResizePicture($tmp_file, $upload_fileName, $maxImageSize)
			//if(move_uploaded_file($tmp_name, $theUploadFolder."/".$theFilePrefix.$name)) {
			if(moveAndResizePicture($tmp_name, $theUploadFolder."/".$theFilePrefix.$name, $theMaxNumberOfPixels)) {
					if(!$returnValue) {
					$returnValue=true;
				}
			}
		}
		else if($error == UPLOAD_ERR_NO_FILE) {
			//print_r("UploadFiles: No file to upload!");
		}
		else {
			$errorString=UploadErrorString($error);
			print_r("UploadFiles: Upload Error: $errorString !!");
		}
	}
	return $returnValue;
}

// Function UploadErrorString : returns the description of the upload error
// ==========================
function UploadErrorString(int $theError) : string 
{
	$error="";
	switch ($theError) {
		case 0:
			$error=  "There is no error, the file uploaded with success";
			break;
		case 1:
			$error=  "The uploaded file exceeds the upload_max_filesize directive in php.ini";
			break;
		case 2:
			$error=  "The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form";
			break;
		case 3:
			$error=  "The uploaded file was only partially uploaded";
			break;
		case 4:
			$error=  "No file was uploaded";
			break;
		case 6:
			$error=  "Missing a temporary folder";
			break;
		case 7:
			$error=  "Failed to write file to disk.";
			break;
		case 8:
			$error=  "A PHP extension stopped the file upload.";
			break;
		default:
			$error=  "Unknown Upload error !";
	}
	return $error;
}

// Function HasUploadedFiles : returns true if we have files in the upload folder starting by a prefix
// =====================
// $theUploadFolder: the upload folder name
// $theFilePrefix: the uploaded file name starts with the prefix
function HasUploadedFiles(string $theUploadFolder, string $theFilePrefix) : bool {
	$files = scandir($theUploadFolder);
	foreach ($files as $file) {
		$pos=strpos($file,$theFilePrefix);
		if( $pos !== false && $pos==0) {
			return true;
		}
	}
	return false;
}

// Function GetUploadedFileNames : returns an array of file names, we have files in the upload folder starting by a prefix
// =====================
// $theUploadFolder: the upload folder name
// $theFilePrefix: the uploaded file name starts with the prefix
function GetUploadedFileNames(string $theUploadFolder, string $theFilePrefix) :array
{
	$files = scandir($theUploadFolder);
	$uploadFileNames=array();
	foreach ($files as $file) {
		$pos=strpos($file,$theFilePrefix);
		if( $pos !== false && $pos==0) {
			$prefixLen=strlen($theFilePrefix);
            $fileName=substr($file,$prefixLen);
			array_push($uploadFileNames, $fileName);
		}
	}
	return $uploadFileNames;
}

// Function DeleteUploadedFile : delete a file in the upload folder
// $theUploadFolder: the upload folder name
// $theFilePrefix: the uploaded file name starts with the prefix
// $theFileName: the file name (Without prefix)
// return true if the file is deleted

function DeleteUploadedFile(string $theUploadFolder, string $theFilePrefix, string $theFileName) : bool
{
	$theFileName = basename($theFileName) ; // No path traversal: only a file name inside the upload folder
	if ($theFileName === '' or $theFileName === '.' or $theFileName === '..')
		return false ;
	$file=$theUploadFolder."/".$theFilePrefix.$theFileName;
	//print("DeleteUploadedFile: file=$file<br>");
	if (! is_file($file)) // Also refuses directories and symbolic links to nowhere
		return false ;
	return unlink($file);
}

// Function GetUploadedFileInfo : returns an array of file info
// $theUploadFolder: the upload folder name
// $theFilePrefix: the uploaded file name starts with the prefix
// $theFileName: the file name (Without prefix)
// Returned values: 
// Array["name"]
// Array["path"]
// Array["size"]
// Array["date"]
// Array["extension"]
// Array["type"] : "picture" or extension for others
function GetUploadedFileInfo(string $theUploadFolder, string $theFilePrefix, string $theFileName) : array
{
	$fileInfo=array();
	$filePath=$theUploadFolder."/".$theFilePrefix.$theFileName;
	if(file_exists($filePath)) {
		//print("GetUploadedFileInfo: the file $filePath exists");
		$fileInfo["name"]=$theFileName;
		$fileInfo["path"]=$filePath;
		$fileInfo["size"]=filesize($filePath);
		$fileInfo["date"]=date("d-m-Y H:i:s", filemtime($filePath));
		$fileInfo["extension"]=strtolower(pathinfo($filePath)["extension"]);
		$fileInfo["type"]=$fileInfo["extension"];
	}
	else {
		//print("GetUploadedFileInfo: the file $filePath doesn't exist");
	}
	//print("GetUploadedFileInfo: ");
	//print_r($fileInfo);
	//print("<br>");

	return $fileInfo;
}

function IsPictureFile(string $theFileNameExtension): bool
{
	return in_array(strtolower((string) $theFileNameExtension), array("jpg", "jpeg", "gif", "png", "tiff"), true);
}

//  Function: GetATLPrefixName : Returns the prefix from a incident id
//  ========
function GetATLPrefixName(int $theIncidentId) : string
{
	return "ATL_".$theIncidentId."_";
}

//  Function: MemoryToString : Returns the memory size as a string
//  ========
function MemoryToString(int $theMemorySize) : string 
{
	$size=$theMemorySize;
	if($size<1024) {
		return number_format($size, 0)."b";
	}
	$size/=1024;
	if($size<10) {
		return number_format($size, 3)."Kb";
	}
	if($size<100) {
		return number_format($size, 2)."Kb";
	}
	if($size<1024) {
		return number_format($size, 1)."Kb";
	}
	$size/=1024;
	if($size<10) {
		return number_format($size, 3)."Mb";
	}
	if($size<100) {
		return number_format($size, 2)."Mb";
	}
	if($size<1024) {
		return number_format($size, 1)."Mb";
	}
	$size/=1024;
	if($size<10) {
		return number_format($size, 3)."Gb";
	}
	if($size<100) {
		return number_format($size, 2)."Gb";
	}
	return number_format($size, 1)."Gb";
}

function moveAndResizePicture($tmp_file, $upload_fileName, $maxImageSize)
{
	$image_size = getimagesize($tmp_file) ;
	if ($image_size === FALSE) {
		// The file is not a picture
		if (!move_uploaded_file($tmp_file, $upload_fileName)) {
			print("Impossible de déplacer le fichier $tmp_file to $upload_fileName") ;
			return false;
		}
		return true;
	}
	$image_width = $image_size[0] ;
	$image_height = $image_size[1] ;
	$image_type = $image_size[2] ;
	$image_basename = basename($tmp_file) ;
	$image_filetype = pathinfo($tmp_file, PATHINFO_EXTENSION) ;
	//$avatar_filename = "$_SERVER[DOCUMENT_ROOT]/$avatar_root_directory/users/avatar$displayed_id.$image_filetype" ;
	// Do we need to resize the image ?
	if ($image_width <= $maxImageSize and $image_height <= $maxImageSize) {
		if (!move_uploaded_file($tmp_file, $upload_fileName)) {
			print("Impossible de déplacer le fichier $tmp_file to $upload_fileName") ;
			return false;
		}
		return true;
	} 
	$resize_ratio = ($image_width > $image_height) ? $maxImageSize / $image_width  : $maxImageSize / $image_height;
	//print("moveAndResizePicture: image_width=$image_width  image_height=$image_height resize_ratio=$resize_ratio");
	switch ($image_type) {
		case IMAGETYPE_GIF: $upload_image = imagecreatefromgif($tmp_file) ; break ;
		case IMAGETYPE_JPEG: $upload_image = imagecreatefromjpeg($tmp_file) ; break ;
		case IMAGETYPE_PNG: $upload_image = imagecreatefrompng($tmp_file) ; break ;
		default:
			if (!move_uploaded_file($tmp_file, $upload_fileName)) {
				print("Impossible de déplacer le fichier $tmp_file to $upload_fileName") ;
				return false;
			}
			return true;
		}
	if (! $upload_image) {
		if (!move_uploaded_file($tmp_file, $upload_fileName)) {
			print("Impossible de déplacer le fichier $tmp_file to $upload_fileName") ;
			return false;
		}
		return true;
	}
	// print("<hr>" . ($image_width * $resize_ratio) . " x " . ($image_height * $resize_ratio) . " => $_SERVER[DOCUMENT_ROOT]/${avatar_root_directory}/users/avatar${displayed_id}.gif") ;
	$new_image = imagescale($upload_image, $image_width * $resize_ratio, $image_height * $resize_ratio) ;
	if (! $new_image) {
		if (!move_uploaded_file($tmp_file, $upload_fileName)) {
			print("Impossible de déplacer le fichier $tmp_file to $upload_fileName") ;
			return false;
		}
		return true;
	}
	imagedestroy($upload_image) ;
	switch ($image_type) {
		case IMAGETYPE_GIF: imagegif($new_image, $upload_fileName) ; $image_filetype = 'gif' ; break ;
		case IMAGETYPE_JPEG: imagejpeg($new_image, $upload_fileName) ; $image_filetype = 'jpg' ; break ;
		case IMAGETYPE_PNG: imagepng($new_image, $upload_fileName) ; $image_filetype = 'png' ; break ;
	}
	return true;
}
//  Function: getCompteurValueInMinute : Returns the compteur time of a aircraft for a date filter
//  ======== 
//  $thePlane: ex "OO-ALD"
//  $theDateFilter: ex "2024-%" all flights of 2024 of the plane
//                     "2024-01-%" all flights of janauary 2024
function getCompteurValueInMinute($thePlane, $theDateFilter)
{
	global $mysqli_link, $table_logbook;
	//print("getCompteurValueInMinute thePlane=$thePlane theDateFiltert=$theDateFilter<br>");
	$minHour=0;
	$minMinute=0;
	$maxHour=0;
	$maxMinute=0;
	$sql="SELECT l_plane,l_start, l_start_hour , l_start_minute FROM $table_logbook WHERE l_start like '$theDateFilter' and l_plane='$thePlane' ORDER BY l_start asc LIMIT 1";
	$result = mysqli_query($mysqli_link, $sql) ;
	while ($row = mysqli_fetch_array($result)) {
		$minHour=$row['l_start_hour'];
		$minMinute=$row['l_start_minute'];
		//print("$thePlane START: $minHour : $minMinute  startdate=$row[l_start]<br>\n") ;
	}
	$sql="SELECT l_plane,l_end, l_end_hour , l_end_minute FROM $table_logbook WHERE l_end like '$theDateFilter' and l_plane='$thePlane' ORDER BY l_end desc LIMIT 1";
	//print("getCompteurValueInMinute:sql=$sql<br>\n");
	$result = mysqli_query($mysqli_link, $sql) ;
	while ($row = mysqli_fetch_array($result)) {
		$maxHour=$row['l_end_hour'];
		$maxMinute=$row['l_end_minute'];
		//print("$thePlane  END: $maxHour : $maxMinute  enddate=$row[l_end]<br>\n") ;
	}
	
	$timeInMinute=($maxHour-$minHour)*60+$maxMinute-$minMinute;
	$timeHour=intval($timeInMinute/60);
	$timeMinute=$timeInMinute-$timeHour*60;
	//print("timeInMinute=$timeInMinute  timeHour=$timeHour:$timeMinute <br>");
	return $timeInMinute;
}

//  Function: convertMinuteToHour : Returns the time in minutes into time in hours:Minutes
//  ======== 
//  $theTimeInMinute: ex 135
//  returns 2:15
function convertMinuteToHour($theTimeInMinute)
{
	$timeHour=intval(abs($theTimeInMinute)/60);
	$timeMinute=abs($theTimeInMinute)-$timeHour*60;
	$timeString="";
	if($timeMinute<10) {
		$timeString= "$timeHour:0$timeMinute";
	}
	else {
		$timeString= "$timeHour:$timeMinute";
	}
	if($timeHour<10) {
		$timeString="0".$timeString;
	}
	if($theTimeInMinute<0) {
		$timeString="-".$timeString;
	}
	return $timeString;
}

//  Function: getCompteurIFValueInMinute : Returns the total compteur time for IF flight of a aircraft for a date filter
//  ======== 
//  $thePlane: ex "OO-ALD"
//  $theDateFilter: ex "2024-%" all IF flights of 2024 of the plane
//                     "2024-01-%" all IF flights of janauary 2024
function getCompteurIFValueInMinute($thePlane, $theDateFilter)
{
	$aNbrOfFlights=0;
	return getCompteurIfInitDhfValueInMinute($thePlane, $theDateFilter, "IF", $aNbrOfFlights);
}

//  Function: getIFFlightCount : Returns the total count of DHF flights of a aircraft for a date filter
//  ======== 
//  $thePlane: ex "OO-ALD"
//  $theDateFilter: ex "2024-%" all IF flights of 2024 of the plane
//                     "2024-01-%" all IF flights of janauary 2024
function getIFFlightCount($thePlane, $theDateFilter)
{
	$aNbrOfFlights=0;
	getCompteurIfInitDhfValueInMinute($thePlane, $theDateFilter, "IF", $aNbrOfFlights);
	return $aNbrOfFlights;
}

//  Function: getCompteurDHFValueInMinute : Returns the total compteur time for DHF flight of a aircraft for a date filter
//  ======== 
//  $thePlane: ex "OO-ALD"
//  $theDateFilter: ex "2024-%" all IF flights of 2024 of the plane
//                     "2024-01-%" all IF flights of janauary 2024
function getCompteurDHFValueInMinute($thePlane, $theDateFilter)
{
	$aNbrOfFlights=0;
	return getCompteurIfInitDhfValueInMinute($thePlane, $theDateFilter, "DHF", $aNbrOfFlights);
}

//  Function: getDHFFlightCount : Returns the total count of DHF flights of a aircraft for a date filter
//  ======== 
//  $thePlane: ex "OO-ALD"
//  $theDateFilter: ex "2024-%" all IF flights of 2024 of the plane
//                     "2024-01-%" all IF flights of janauary 2024
function getDHFFlightCount($thePlane, $theDateFilter)
{
	$aNbrOfFlights=0;
	getCompteurIfInitDhfValueInMinute($thePlane, $theDateFilter, "DHF", $aNbrOfFlights);
	return $aNbrOfFlights;
}

//  Function: getCompteurINITValueInMinute : Returns the total compteur time for INIT flight of a aircraft for a date filter
//  ======== 
//  $thePlane: ex "OO-ALD"
//  $theDateFilter: ex "2024-%" all IF flights of 2024 of the plane
//                     "2024-01-%" all IF flights of janauary 2024
function getCompteurINITValueInMinute($thePlane, $theDateFilter)
{
	$aNbrOfFlights=0;
	return getCompteurIfInitDhfValueInMinute($thePlane, $theDateFilter, "INIT", $aNbrOfFlights);
}

//  Function: getINITFlightCount : Returns the total count of INIT flights of a aircraft for a date filter
//  ======== 
//  $thePlane: ex "OO-ALD"
//  $theDateFilter: ex "2024-%" all IF flights of 2024 of the plane
//                     "2024-01-%" all IF flights of janauary 2024
function getINITFlightCount($thePlane, $theDateFilter)
{
	$aNbrOfFlights=0;
	getCompteurIfInitDhfValueInMinute($thePlane, $theDateFilter, "INIT", $aNbrOfFlights);
	return $aNbrOfFlights;
}

//  Function: getCompteurIfInitDhfValueInMinute : Returns the total compteur time for IF-DHF-INIT flights of a aircraft for a date filter
//  ======== 
//  $thePlane: ex "OO-ALD"
//  $theDateFilter: ex "2024-%" all IF flights of 2024 of the plane
//                     "2024-01-%" all IF flights of janauary 2024
//  $theFlightType= {"IF", "DHF", "INIT"}
//  $theNbrOfFlight : returns the number of flights
function getCompteurIfInitDhfValueInMinute($thePlane, $theDateFilter, $theFlightType, &$theNbrOfFlight)
{
	global $mysqli_link, $table_logbook,  $table_flight, $table_person, $table_bookings,$userId ;
	$theNbrOfFlight=0;
	$filterType = 'f_type ="D"' ;
	if($theFlightType=="INIT") {
		$filterType = 'f_type ="I"' ;
	}
	$sql="SELECT DISTINCT l_start, l_start_hour, l_start_minute, l_end_hour, l_end_minute, f_invoice_ref, 
	l_plane, f_date_flown, first_name, last_name, r_plane, f_reference 
	FROM $table_flight AS f 
	JOIN $table_person ON f.f_pilot = jom_id 
	JOIN $table_bookings AS b ON f.f_booking = b.r_id 
	JOIN $table_logbook AS l ON f.f_booking = l.l_booking 
	WHERE l_plane='$thePlane' AND $filterType AND f_date_flown IS NOT NULL AND f_invoice_ref IS NOT NULL
	AND f_date_flown like '$theDateFilter' ORDER BY f_date_flown";

	//if($theDateFilter=="2025-05-%") print("getCompteurIFValueInMinute $thePlane, $theDateFilter sql=$sql<br>");

	$result = mysqli_query($mysqli_link, $sql) 
			or journalise($userId, "F", "Impossible de lister les vols IF: " . mysqli_error($mysqli_link));

	$timeTotal=0;
	while ($row = mysqli_fetch_array($result)) {
        $invoiceRef=$row['f_invoice_ref'];
        $referenceFlight=$row['f_reference'];
		$toBeUsed=true;
		$pos = strpos(strtoupper($referenceFlight), "DHF-");
		if($pos===false) {
			if($theFlightType=="DHF") {
				$toBeUsed=false;
			}
		}
		else {
			if($theFlightType!="DHF") {
				$toBeUsed=false;
			}
		}
		//print("getCompteurIfInitDhfValueInMinute $thePlane  $theDateFilter, $theFlightType $referenceFlight $pos=$pos toBeUsed=$toBeUsed<br>");
		if($toBeUsed) {
			$minHour=$row['l_start_hour'];
			$minMinute=$row['l_start_minute'];
			$maxHour=$row['l_end_hour'];
			$maxMinute=$row['l_end_minute'];
			$timeInMinute=($maxHour-$minHour)*60+$maxMinute-$minMinute;
			$timeHour=intval($timeInMinute/60);
			$timeMinute=$timeInMinute-$timeHour*60;
			$timeTotal+=$timeMinute;
			$theNbrOfFlight++;
			/*
			if($theDateFilter=="2025-05-%") {
				$startDate=$row['l_start'];
				print("getCompteurIfInitDhfValueInMinute $thePlane , $theDateFilter, $startDate theNbrOfFlight=$theNbrOfFlight<br>");
			}
			*/
		}
	}
	
	return $timeTotal;
}

// Function: Returns the list of Bons de Commande and attached file
function MT_GetBonDeCommandeFiles(&$theNotesDeFrais, &$theAttachedFiles, &$theUploadFolder)
{
	//print("MT_GetBonDeCommandeFiles:start<br>");
	$theUploadFolder="uploads/bondecommande";
	$fileList = scandir($theUploadFolder);
	$previousFile="";
	$count=-1;
	foreach ($fileList as $file) {
		if($file=="." || $file==".." || $file=="bondecommande_number.txt") continue;
		if($previousFile==""){
			$count++;
			$previousFile=$file;
			$theNotesDeFrais[$count]=$file;
			$theAttachedFiles[$count]="";
		}
		else if(strcmp(substr($previousFile,0,17),substr($file,0,17))==0) {
			$theAttachedFiles[$count]=$file;
		}
		else {
			$count++;
			$previousFile=$file;
			$theNotesDeFrais[$count]=$file;
			$theAttachedFiles[$count]="";
		}
		//echo "$count file=$theNotesDeFrais[$count] : Attached=$theAttachedFiles[$count] <br>";
	}
	return $count+1;
}

// Function: Returns the list of Note de frais and attached file
function MT_GetNoteDeFraisFiles(&$theNotesDeFrais, &$theAttachedFiles, &$theUploadFolder)
{
	//print("MT_GetNoteDeFraisFile:start<br>");
	$theUploadFolder="uploads/notedefrais";
	$fileList = scandir($theUploadFolder);

	// Filtrer les fichiers (enlever . et ..) et associer les dates
	$filesSorted = [];

	$previousFile="";
	$count=-1;
	foreach ($fileList as $file) {
		$flag=false;
		if($file=="." || $file==".." || $file=="notedefrais_number.txt") continue;
		if($previousFile==""){
			$count++;
			$previousFile=$file;
			$theNotesDeFrais[$count]=$file;
			$theAttachedFiles[$count]="";
			$flag=true;
		}
		else if(strcmp(substr($previousFile,0,17),substr($file,0,17))==0) {
			$theAttachedFiles[$count]=$file;
		}
		else {
			$count++;
			$previousFile=$file;
			$theNotesDeFrais[$count]=$file;
			$theAttachedFiles[$count]="";
			$flag=true;
		}
		$path = $theUploadFolder . '/' . $file;
        $filesSorted[$file] = filemtime($path);
		//echo "$count file=$theNotesDeFrais[$count] : Attached=$theAttachedFiles[$count] <br>";
	}
/*
	// Trier par date (dernière modification) Descendant
	arsort($filesSorted);


// Afficher le résultat trié
foreach ($filesSorted as $file => $timestamp) {
    echo $file . " - " . date("d-m-Y H:i:s", $timestamp) . "<br>";
}
*/
	return $count+1;
}


// Function: Returns the list of Note de frais and attached file
// 2 months = "P2M'
function MT_DeleteFilesOlderThan($theUploadFolder, $olderTime)
{
	$now = new DateTime();

	$monthBefore = new DateTime() ;
	$monthInterval = new DateInterval($olderTime) ; // Two month
	//$monthInterval = new DateInterval('P2M') ; // Two month
	$monthBefore = $monthBefore->sub($monthInterval) ;

	$fileList = scandir($theUploadFolder);
	$count=-1;
	foreach ($fileList as $file) {
		if($file=="." || $file==".." || $file=="notedefrais_number.txt") continue;
		$path = $theUploadFolder . '/' . $file;
        $fileDate = filemtime($path);
		//echo "file $file: ".date("Y-m-d H:i:s",$fileDate)."<br>";
		if(date("Y-m-d H:i:s",$fileDate)<$monthBefore->format('Y-m-d H:i:s') ) {
			//echo "DELETE File $path OLDER than : ".$monthBefore->format('Y-m-d H:i:s')."<br>";
			unlink($path);
		}
	}
}

function MT_smtp_mail_withPDF ( 
   string $to, 
   string $subject,
   string $message, 
   string $fichierPdf ): bool 
{ 
	require_once 'PEAR.php';
	require_once 'Mail.php';
	require_once 'Mail/mime.php';

	global $smtp_from,$smtp_localhost, $smtp_user , $smtp_password, $smtp_host ,$smtp_port; 
	global $smtp_info;
	global $mail;
	//print("envoyerMailSmtp:started<br>");
 	
	if (! isset($mail) or $mail == NULL or $smtp_info['persist'] == False) 
		$mail = Mail::factory('smtp', $smtp_info); // Create the mail object using the Mail::factory method

    // Vérification du fichier PDF
    if (!is_file($fichierPdf)) {
        print("Fichier PDF introuvable : " . $fichierPdf.'<br>');
        return false;
    }

    // Construction du message MIME
    $mime = new Mail_mime([
		'text_charset' => 'UTF-8',
		'html_charset' => 'UTF-8',
		'head_charset' => 'UTF-8',
        'eol' => "\r\n"
    ]);

    $mime->setTXTBody($message);

    // Ajout du PDF
    $mime->addAttachment(
        file_get_contents($fichierPdf),
        'application/pdf',
        basename($fichierPdf),
        false
    );

    // Création des headers MIME
    $headers = [
        'From' => $smtp_from,
        'To'   => $to,
        'Subject' => $subject
    ];

    $headers = $mime->headers($headers);

    // Envoi
    $result = $mail->send(
        $to,
        $headers,
        $mime->get()
    );

    if (PEAR::isError($result)) {
        print('Erreur SMTP : ' . $result->getMessage().'<br>');
        return false;
    }

    return true;
}

function MT_smtp_mail ( 
   string $to, 
   string $subject,
   string $message ): bool 
{ 
	require_once 'PEAR.php';
	require_once 'Mail.php';
	require_once 'Mail/mime.php';

	global $smtp_from,$smtp_localhost, $smtp_user , $smtp_password, $smtp_host ,$smtp_port; 
	global $smtp_info;
	global $mail;
	//print("envoyerMailSmtp:started<br>");
 	
	if (! isset($mail) or $mail == NULL or $smtp_info['persist'] == False) 
		$mail = Mail::factory('smtp', $smtp_info); // Create the mail object using the Mail::factory method

    // Création du transport SMTP avec Mail::factory()
    //$mail = Mail::factory('smtp', $smtp_info);

    // Construction du message MIME
    $mime = new Mail_mime([
		'text_charset' => 'UTF-8',
		'html_charset' => 'UTF-8',
		'head_charset' => 'UTF-8',
        'eol' => "\r\n"
    ]);

    $mime->setTXTBody($message);

    // Création des headers MIME
    $headers = [
        'From' => $smtp_from,
        'To'   => $to,
        'Subject' => $subject
    ];

    $headers = $mime->headers($headers);

    // Envoi
    $result = $mail->send(
        $to,
        $headers,
        $mime->get()
    );

    if (PEAR::isError($result)) {
        print('Erreur SMTP : ' . $result->getMessage().'<br>');
        return false;
    }

    return true;
}

?>