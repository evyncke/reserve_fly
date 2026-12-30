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

/** @var int $userId */
/** @var mysqli $mysqli_link */
/** @var bool $userIsAdmin */
/** @var bool $userIsInstructor */
/** @var bool $userIsBoardMember */

// TODO remove weather items per David Gaspard's request

require_once "dbi.php" ;
MustBeLoggedIn() ;

$header_postamble = '<style>
@media print {
	.page-break {
	  page-break-before: always; /* ou page-break-after: always; */
	}
}
</style>' ;

require_once 'mobile_header5.php' ;
require_once 'dto.class.php' ;

if (isset($_REQUEST['flight']))
    if ($_REQUEST['flight'] == 'all' and isset($_REQUEST['student']) and is_numeric($_REQUEST['student'])) {
        if (! ($userIsBoardMember or $userIsInstructor or $userId == $_REQUEST['student'])) {
            journalise($userId, "F", "Vous devez être administrateur, instructeur, ou être l'élève pour voir cette page.") ;
            exit ;
        }
        $flights = new Flights($_REQUEST['student']) ;
    } else if (is_numeric($_REQUEST['flight']) and $_REQUEST['flight'] != '') {
        $flight_id = (int) $_REQUEST['flight'] ;
        $flight = new Flight() ;
        $flight->getById($flight_id) ;
        if (! $flight->id) {
            journalise($userId, "F", "The flight #$flight_id does not exist") ;
            exit ;
        }
        if (! ($userIsBoardMember or $userIsInstructor or $userId == $flight->student)) {
            journalise($userId, "F", "Vous devez être administrateur, instructeur, ou être l'élève pour voir ce vol.") ;
            exit ;
        }
        $flights = array($flight) ;
    }  else {
        journalise($userId, 'F', "Invalid parameter flight=$_REQUEST[flight].") ;
} else
    journalise($userId, 'F', "Missing parameter flight.") ;


if (isset($_REQUEST['action']))
    $action = $_REQUEST['action'] ;
else
    $action = NULL ;

// Check if header data needs to be updated
if ($action == 'header' and $userIsInstructor) {
    $flight->remark = cleanInput($_REQUEST['remark']) ;
    $flight->flightType = cleanInput($_REQUEST['type'] ?? '') ;
    $flight->sessionGrade = cleanInput($_REQUEST['grading'] ?? '') ;
    $flight->save() ;
    journalise($userId, "I", "Flight #$flight_id for $flight->studentLastName updated.") ;
} else if ($action == 'exercice' and $userIsInstructor) {
    if (!isset($_REQUEST['exercice']))
        journalise($userId, "F", "Missing parameter exercice") ;
    $exercice = new StudentExercice() ;
    $exercice->getByFlightExercice($flight_id, cleanInput($_REQUEST['exercice'])) ;
    // apply changes
    if (!isset($_REQUEST['grade'])) {
        journalise($userId, "F", "Missing parameter grade") ;
        exit ;
    }
    if (!isset($_REQUEST['value'])) {
        journalise($userId, "F", "Missing parameter grade") ;
        exit ;
    }
    switch ($_REQUEST['grade']) {
        case 'demo': $grade = 'demo' ; break ;
        case 'trained': $grade = 'trained' ; break ;
        case 'acquired': $grade = 'acquired' ; break ;
        case 'yes': $grade = 'yes' ; break ;
        default: journalise($userId, "F", "Wrong value for grade=$_REQUEST[grade]") ; exit ;
    }
    switch ($_REQUEST['value']) {
        case 'set': $exercice->grade[$grade] = $grade ; break ;
        case 'unset': unset($exercice->grade[$grade]) ; break ;
        default: journalise($userId, "F", "Invalid value for value=$_REQUEST[value]") ; exit ;
    }
    $exercice->save() ;
}

if (isset($flight)) { // Changes allowed only when a single flight is displayed TODO
?>
<script type="text/javascript">
function gradeChanged(object, reference, grade) {
    if (object.checked)
        value = 'set' ;
    else
        value = 'unset' ;
    window.location.href = SITE_URL . "dto.flight.php?flight=<?=$flight->id?>&action=exercice&exercice=" + reference + "&grade=" + grade + "&value=" + value;
}
</script>
<?php
}

require_once('dto.print.flight.php') ;
foreach($flights as $flight) {
    printDtoFlight($flight) ;
    print('
        <div class="page-break"></div>
    ') ;
}
?>
</body>
</html>