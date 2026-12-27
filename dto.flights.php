<?php
/*
   Copyright 2023 Eric Vyncke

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

if (! ($userIsAdmin or $userIsBoardMember or $userIsInstructor))
    journalise($userId, "F", "Vous devez être administrateur ou instructeur pour voir cette page.") ;

if (isset($_REQUEST['fi']) and $_REQUEST['fi'] != '')
    $fi = intval($_REQUEST['fi']) ;
else
    $fi = $userId ;
?>
<h2>My last uncompleted flights</h2>

<p>This is the list of flights that were not modified/completed by the FI.</p>

<div class="row">
<div class="col-sm-12 col-md-9 col-lg-7">
<div class="table-responsive">
<table class="table table-striped table-hover">
<thead>
<tr>
<th>Flight#</th><th>Date</th><th>Duration</th><th>Type</th><th>Plane</th><th>Student</th>
</tr>
</thead>
<tbody class="table-group-divider">

<?php
    $flights = new Flights() ;
    $flights->getUnprocessedByFI($fi) ;
    $flight_count = 0 ;
    foreach($flights as $flight) {
        switch ($flight->sessionGrade) {
            case 'unsatisfactory': $session_grade_message = '<i class="bi bi-hand-thumbs-down-fill text-danger" title="Unsatisfactory flight"></i>' ; break ; 
            case 'verygood': $session_grade_message = '<i class="bi bi-hand-thumbs-up-fill text-success" title="Very good flight"></i>' ; break ; 
            default: $session_grade_message = '' ;
        }
        $flight_count++ ;
        $flight_id = (int) $flight->id ;
        print("<tr><td>#$flight_id  $session_grade_message <a href=\"dto.flight.php?flight=$flight_id\" aria-label=\"See/edit the student flight report\">
            <i class=\"bi bi-pencil-fill\" data-bs-toggle=\"tooltip\" title=\"See/edit the student flight report\"></i></a></td><td>" . cleanHTML($flight->date) . "</td>
            <td>" . cleanHTML($flight->flightDuration) . "</td><td>" . cleanHTML($flight->flightType) . "</td><td>" . cleanHTML($flight->plane) . "</td><td><b>" . cleanHTML($flight->studentLastName) . "</b> " . cleanHTML($flight->studentFirstName) . "</td></tr>\n") ;
    }
    if ($flight_count == 0)
        print('<tr><td colspan="6" class="text-center text-muted">No uncompleted flights.</td></tr>' . "\n") ;
?>
</tbody>
</table>
</div><!-- table responsive -->
</div><!-- col -->
</div><!-- row --> 

</body>
</html>