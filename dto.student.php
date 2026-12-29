<?php
/*
   Copyright 2023-2026 Eric Vyncke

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
require_once 'mobile_header5.php' ;
require_once 'dto.class.php' ;

if (isset($_REQUEST['student']) and is_numeric($_REQUEST['student']) and $_REQUEST['student'] != '') {
    $student_id = intval($_REQUEST['student']) ;
    $student = new Student() ;
    $student->getById($student_id) ;
} else {
    journalise($userId, 'F', "Invalid parameter student=$_REQUEST[student].") ;
    exit ;
}
if (! ($userIsAdmin or $userIsBoardMember or $userIsInstructor or $userId == $student_id)) {
    journalise($userId, "F", "Vous devez être administrateur ou instructeur ou élève pour voir cette page.") ;
    exit ;
}

if ($userId == $student_id)
	journalise($userId, "I", "Student looking his/her flights") ;

if (isset($_POST['action']) and $_POST['action'] == 'upload') {
    if (!isset($_FILES['file']) or $_FILES['file']['error'] !== UPLOAD_ERR_OK or $_FILES['file']['size'] == 0) {
        journalise($userId, 'F', 'Please select a file. <button onclick="window.history.back();">Try again</button>') ;
        exit ;
    }

    // Allow-list: extension AND real content type (never trust the client-supplied name or MIME type)
    $allowed = [
        'pdf'  => 'application/pdf',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
    ] ;
    $source_file = $_FILES['file']['tmp_name'] ;
    $extension = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION)) ;
    $real_mime = (new finfo(FILEINFO_MIME_TYPE))->file($source_file) ;
    if (!isset($allowed[$extension]) or $allowed[$extension] !== $real_mime or $_FILES['file']['size'] > 10 * 1024 * 1024) {
        journalise($userId, 'E', "Rejected upload '" . $_FILES['file']['name'] . "' (ext=$extension, mime=$real_mime)") ;
        die('Only PDF, JPG or PNG files up to 10 MB are accepted. <button onclick="window.history.back();">Try again</button>') ;
    }
    $path_info = pathinfo($_FILES['file']['name']) ;
    $hashed_filename = sha1($source_file . $shared_secret) . ".$extension";
    if (!move_uploaded_file($source_file, "dto_files/$hashed_filename")) {
        journalise($userId, 'E', "Unable to move to dto_files/$hash_filename: $source_file") ;
    }
    $document = new StudentDocument() ;
    $document->hashedFilename = $hashed_filename ;
    $document->originalFilename = basename($_FILES['file']['name']) ;
    $document->originalMIMEType = $real_mime ;
    $document->size = $_FILES['file']['size'] ;
    $document->studentId = $student_id ;
    $document->save() ;
    journalise($userId, "I", "File $document->originalFilename uploaded") ;
}
?>

<h2>Details for <?=$student->lastName?> <?=$student->firstName?></h2>

<ul class="nav nav-tabs" role="tablist">
    <li class="nav-item" role="presentation">
  		<a class="nav-link active" role="tab" data-bs-toggle="tab" data-bs-target="#summary" aria-controls="summary" aria-selected="true" href="#summary">Summary</a>
	</li>
    <li class="nav-item" role="presentation">
  		<a class="nav-link" role="tab" data-bs-toggle="tab" data-bs-target="#documents" aria-controls="documents" aria-selected="false" href="#documents">Documents</a>
	</li>
<?php
if ($student->isFlyingStudent() or isset($_REQUEST['previous'])) {
?>
    <li class="nav-item" role="presentation">
  		<a class="nav-link" role="tab" data-bs-toggle="tab" data-bs-target="#flights" aria-controls="flights" aria-selected="false" href="#flights">Flights</a>
	</li>
    <li class="nav-item" role="presentation">
  		<a class="nav-link" role="tab" data-bs-toggle="tab" data-bs-target="#exercices" aria-controls="exercices" aria-selected="false" href="#exercices">Exercices</a>
	</li>
<?php
} // isFlyingStudent
?>
</ul>

<div class="tab-content">

<div class="tab-pane fade" id="flights" role="tabpanel">
<div class="row">
<p><a href="dto.flight.php?flight=all&student=<?=$student_id?>">Print</a> all flights of this student.</p>
<div class="col-sm-12 col-md-9 col-lg-7">
<div class="table-responsive">
<table class="table table-striped table-hover">
<thead>
<tr>
<th>Flight#</th><th>Date</th><th>Duration</th><th>Type</th><th>Plane</th><th>Instructor</th>
</tr>
</thead>
<tbody class="table-group-divider">

<?php
    $flights = new Flights($student_id) ;
    $dc_minutes = 0 ;
    $supervised_minutes = 0 ;
    $solo_minutes = 0 ;
    $xcountry_minutes = 0 ;
    $total_minutes = 0 ;
    $last_flight = 'never' ;
    foreach($flights as $flight) {
        switch ($flight->sessionGrade) {
            case 'unsatisfactory': $session_grade_message = '<i class="bi bi-hand-thumbs-down-fill text-danger" title="Unsatisfactory flight"></i>' ; break ; 
            case 'verygood': $session_grade_message = '<i class="bi bi-hand-thumbs-up-fill text-success" title="Very good flight"></i>' ; break ; 
            default: $session_grade_message = '' ;
        }
        $route = ($flight->flightFrom != '' and $flight->flightTo != '' and ($flight->flightFrom != 'EBSP' or $flight->flightTo != 'EBSP')) ? 
            " ($flight->flightFrom - $flight->flightTo)" : '' ;
        print("<tr><td>$flight->flightId  $session_grade_message <a href=\"dto.flight.php?flight=$flight->id\">
            <i class=\"bi bi-pencil-fill\" data-bs-toggle=\"tooltip\" title=\"See/edit the student flight report\"></i></a></td><td>$flight->date</td>
            <td>$flight->flightDuration</td><td>$flight->flightType$route</td><td>$flight->plane</td><td>$flight->fiLastName $flight->fiFirstName</td></tr>\n") ;
        // Sum up the duration
        switch ($flight->flightType) {
            case 'DC': $dc_minutes += $flight->flightDuration ; break ;
            case 'solo': $solo_minutes += $flight->flightDuration ; $supervised_minutes += $flight->flightDuration ; break ;
            case 'Xcountry': $xcountry_minutes += $flight->flightDuration ; $supervised_minutes += $flight->flightDuration ; break ;
            default: journalise($userId, 'E', "Unknown flight type '$flight->flightType' for flight id $flight->id") ; break ;
        }
        $total_minutes += $flight->flightDuration ;
        $last_flight = $flight->date ;
    }
?>
</tbody>
</table>
</div><!-- table responsive -->
</div><!-- col -->
</div><!-- row --> 
</div><!-- tab-pane--> 

<div class="tab-pane fade show active" id="summary" role="tabpanel">
<?php
// Let's convert minutes into hours
$dc_hours = intdiv($dc_minutes, 60) ;
$dc_minutes = $dc_minutes % 60 ;
$dc_pct = round(($dc_hours * 60 + $dc_minutes) * 100 / (25 * 60)) ;
$solo_hours = intdiv($solo_minutes, 60) ;
$solo_minutes = $solo_minutes % 60 ;
$xcountry_hours = intdiv($xcountry_minutes, 60) ;
$xcountry_minutes = $xcountry_minutes % 60 ;
$xcountry_pct = round(($xcountry_hours * 60 + $xcountry_minutes) * 100 / (5 * 60)) ;
$supervised_hours = intdiv($supervised_minutes, 60) ;
$supervised_minutes = $supervised_minutes % 60 ;
$supervised_pct = round(($supervised_hours * 60 + $supervised_minutes) * 100 / (10 * 60)) ;
$total_hours = intdiv($total_minutes, 60) ;
$total_minutes = $total_minutes % 60 ;
$total_pct = round(($total_hours * 60 + $total_minutes) * 100 / (45 * 60)) ;
?>
<div class="row">
<div class="col-sm-12 col-md-4">
<ul>
    <li>Theoretical training year: <input type="text" value="<?=$student->theoreticalTrainingYear?>" readonly>
        <i class="bi bi-pencil-square" title="Edit theoretical training year" onclick="alert('not implemented yet');"></i></li>
<?php
if ($student->isFlyingStudent()) {
?>
    <li>Flight count: <?=$flights->count?></li>
    <li>Last flight: <?=$last_flight?></li>
    <li>DC: <?="$dc_hours H $dc_minutes min"?><br/>
        <div class="progress" role="progressbar">
            <div class="progress-bar<?=($dc_pct>=100)?' bg-success' : ''?>" style="width: <?=$dc_pct?>%"><?=$dc_pct?>%</div>
        </div>
    </li>
    <li><ul>
        <li>Supervised solo: <?="$solo_hours H $solo_minutes min"?></li>
        <li>Solo X-country: <?="$xcountry_hours H $xcountry_minutes min"?><br/>
            <div class="progress" role="progressbar">
                <div class="progress-bar<?=($xcountry_pct>=100)?' bg-success' : ''?>" style="width: <?=$xcountry_pct?>%"><?=$xcountry_pct?>%</div>
            </div>
        </li>
        <li><b>Total solo: <?="$supervised_hours H $supervised_minutes min"?></b><br/>
            <div class="progress" role="progressbar">
                <div class="progress-bar<?=($supervised_pct>=100)?' bg-success' : ''?>" style="width: <?=$supervised_pct?>%"><?=$supervised_pct?>%</div>
            </div>
        </li>
    </ul></li>
    <li><b>Grand total: <?="$total_hours H $total_minutes min"?></b><br/>
        <div class="progress" role="progressbar">
            <div class="progress-bar<?=($total_pct>=100)?' bg-success' : ''?>" style="width: <?=$total_pct?>%"><?=$total_pct?>%</div>
        </div>
    </li>
    <li><span id="progressMessageSpan"></span></li>
<?php
} // isFlyingStudent
?>
</ul>
</div><!-- col -->
<div class="col-sm-12 col-md-4">
<img src="<?=$student->picture?>" alt="Student Picture" width="200">
</div><!-- col -->
<div class="col-sm-12 col-md-4">
<?php
if ($student->blocked)
    print("<p class=\"mt-2 p-4 bg-danger text-bg-danger rounded\">$student->blockedMessage</p>") ;
if (! $student->isStudent())
    print("<p class=\"mt-2 p-4 bg-warning text-bg-warning rounded\">$student->lastName $student->firstName is no more registered as a student.</p>") ;
if (!$student->membershipPaid)
    print("<p class=\"mt-2 p-4 bg-danger text-bg-danger rounded\">Membership fee unpaid.</p>") ;
if ($student->mobilePhone == '')
    print("<p class=\"mt-2 p-4 bg-danger text-bg-danger rounded\">Mobile phone number unknown.</p>") ;
?>
<ul>
<li>Email: <a href="mailto:<?=$student->email?>"  title="Send email"><?=$student->email?> <i class="bi bi-envelope-fill"></i></a></li>
<li>Mobile Phone: <a href="tel:<?=$student->mobilePhone?>"  title="Call mobile phone"><?=$student->mobilePhone?> <i class="bi bi-telephone-fill"></i></a>
        <a href="https://wa.me/<?=$student->mobilePhone?>"><i class="bi bi-whatsapp" title="Envoyer un message WhatsApp"></i></a></li>
</ul>
<p>
    <?=$student->address?><br/>
    <?="$student->zipCode $student->city"?><br/>
    <?="$student->country"?>
</p>
</div><!-- col -->
</div><!-- row -->
</div><!-- tab-pane --> 

<div class="tab-pane fade" id="exercices" role="tabpanel">
<div class="row">
    <p>The table below shows the aggregated evaluation for all exercices. It is read-only, to modify the evaluation of an exercice,
        the FI must go to an individual flight report and change it there.
    </p>
<div class="col-sm-12 col-md-9 col-lg-7">
<div class="table-responsive">
<table class="table table-striped table-hover">
<thead>
<tr><th>Ref</th><th>Description</th><th>Demo</th><th>Trained</th><th>Acquired</th></tr>
</thead>
<tbody>
<?php
// Let's display the aggregated exercises
$exercices = new StudentExercices($student_id) ;
$progressSteps = array() ;
foreach ($exercices as $exercice) {
    if ($exercice->grading) { // Multiple choice
?>
 <tr><td><?=$exercice->reference?></td>
 <td><?=$exercice->description?></td>
 <td><div class="form-check form-switch">
    <input class="form-check-input" type="checkbox" value="yes" disabled
            onChange="gradeChanged(this, '<?=$exercice->reference?>', 'demo')"
        <?=((isset($exercice->grade['demo']) and $exercice->grade['demo'] == 'demo') ? 'checked' : '')?>>
    </div></td>
<td><div class="form-check form-switch">
    <input class="form-check-input" type="checkbox" value="yes" disabled
            onChange="gradeChanged(this, '<?=$exercice->reference?>', 'trained')"
        <?=((isset($exercice->grade['trained']) and $exercice->grade['trained'] == 'trained') ? 'checked' : '')?>>
    </div></td>
<td><div class="form-check form-switch">
    <input class="form-check-input" type="checkbox" value="yes" disabled
            onChange="gradeChanged(this, '<?=$exercice->reference?>', 'acquired')"
        <?=((isset($exercice->grade['acquired']) and $exercice->grade['acquired'] == 'acquired') ? 'checked' : '')?>>
    </div></td>
</tr>
<?php
    } else { // Single choice
        $progressSteps[$exercice->reference] = isset($exercice->grade['yes']) and $exercice->grade['yes'] == 'yes' ;
?>
 <tr><td><b><?=$exercice->reference?></b></td>
 <td><b><?=$exercice->description?></b></td>
 <td colspan="3"><div class="form-check form-switch">
    <input class="form-check-input" type="checkbox" value="yes" disabled
            onChange="gradeChanged(this, '<?=$exercice->reference?>', 'yes')"
        <?=((isset($exercice->grade['yes']) and $exercice->grade['yes'] == 'yes') ? 'checked' : '')?>> 
        <?=((isset($exercice->grade['yes']) and $exercice->grade['yes'] == 'yes') ? '<b>Successful</b>' : 'Successful')?>
    </div></td>
 </tr>
<?php
    } // Grading
} // Foreach
?>
</tbody>
</table>
</div><!-- table responsive -->
</div><!-- col -->
</div><!-- row --> 

</div><!-- tab-pane -->

<div class="tab-pane fade" id="documents" role="tabpanel">

<div class="row">
    <p><a href="dto.flight.php?flight=all&student=<?=$student_id?>">Print</a> all flights of this student.</p>
    <p>Here are all documents linked to this student.</p>
</div><!--"row -->    
<div class="row">
<div class="col-sm-12 col-md-9 col-lg-7">
<div class="table-responsive">
<table class="table table-striped table-hover">
<thead>
<tr><th>Filename</th><th class="d-none d-lg-table-cell">Size</th><th class="d-none d-lg-table-cell">Date</th><th class="d-none d-lg-table-cell">Uploaded by</th></tr>
</thead>
<tbody class="table-group-divider">
<?php
$documents = new StudentDocuments($student_id) ;
foreach ($documents as $document) {
?>
<tr>
    <td><?=$document->originalFilename?>
        <a href="dto_files/<?=htmlspecialchars($document->hashedFilename, ENT_QUOTES)?>"
            download="<?=htmlspecialchars($document->originalFilename, ENT_QUOTES)?>"
            type="<?=htmlspecialchars($document->originalMIMEType, ENT_QUOTES)?>">
        <i class="bi bi-file-earmark-arrow-down-fill"></i></a>
        <!-- should also use the dto.file.php to have the right MIME type and filename -->
        <a href="dto.file.php?action=delete&file=<?=htmlspecialchars($document->hashedFilename, ENT_QUOTES)?>" rel="noopener" target="_blank"><i class="bi bi-trash3-fill text-danger"></i></a></td>
    <td class="d-none d-lg-table-cell"><?=$document->size?></td>
    <td class="d-none d-lg-table-cell"><?=$document->when?></td>
    <td class="d-none d-lg-table-cell"><?="<b>$document->whoLastName</b> $document->whoFirstName"?></td>
</tr>
<?php
} // Foreach
?>
</tbody>
</table>
</div><!-- table responsive -->
</div><!-- col -->
</div><!-- row --> 

<div class="row">
<hr>
<form method="POST" action="<?=$_SERVER['SCRIPT_NAME']?>" enctype="multipart/form-data" role="form" class="form-inline">
<input type="hidden" name="student" value="<?=$student->jom_id?>">
<input type="hidden" name="action" value="upload">
<div class="mb-3">
  <label for="file" class="form-label">Add a new document</label>
  <input class="form-control" type="file" id="file" name="file">
</div>
<button class="btn btn-primary" type="submit">Upload the file</button>
</form>
</div><!-- row --> 
</div><!-- tab-pane --> 

</div><!-- tab-content -->
<script>
    // let's show a message depending on the progress
    const progressSteps = <?=json_encode($progressSteps)?> ;
    const progressMessageSpan = document.getElementById("progressMessageSpan");

    // Iterate over the progressSteps object
    for (const [key, value] of Object.entries(progressSteps)) {
        // Create a new span element for the pill
        const pill = document.createElement("span");
        pill.className = `badge rounded-pill ${value ? "bg-success" : "bg-secondary"} me-2`;
        pill.textContent = key;

        // Append the pill to the progressMessageSpan
        progressMessageSpan.appendChild(pill);
    }
</script>
</body>
</html>