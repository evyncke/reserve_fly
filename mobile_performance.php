<?php
/*
   Copyright 2025-2026 Patrick Reginster

   Licensed under the Apache License, Version 2.0 (the "License");
   you may not use this file except in compliance with the License.
   You may obtain a copy of the License at

       http://www.apache.org/licenses/LICENSE-2.0

   Unless required by applicable law or agreed to in writing, software
   distributed under the License is distributed on an "AS IS" BASIS,
   WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
   See the License for the specific language governing permissions and
   limitations under the License.

TODO
?plane=OO-FMX&location=ebsp

Runway: 5 -> 05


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

require_once "dbi.php" ;
$plane = (isset($_REQUEST['plane'])) ? mysqli_real_escape_string($mysqli_link, strtoupper($_REQUEST['plane'])) : 'OO-ALD' ;
$body_attributes = 'style="height: 100%; min-height: 100%; width:100%;" onload="init();mobile_performance_page_loaded();"' ;
$header_postamble = "
<script type=\"text/javascript\" src=\"https://www.gstatic.com/charts/loader.js\"></script>
<link rel=\"stylesheet\" type=\"text/css\" href=\"css/mobile_performance.css\">
</script>
" ;

require_once 'mobile_header5.php' ;
$jsonFile=SITE_URL . 'data/mobile_performance.json';
$performanceJSONcontent = file_get_contents($jsonFile) ;
$performanceJSONcontent = str_replace("\n","",$performanceJSONcontent);
print("<script>\nvar performanceJSONcontent='$performanceJSONcontent';");
print("var default_member=$userId;\n");
print("var default_plane=\"$plane\";\n");
print("</script>\n");
?>
<h2 class="d-none d-md-block">Aircraft Performance</h2>
<form action="<?=$_SERVER['SCRIPT_NAME']?>" method="GET" role="form" class="form-horizontal">
<!--div class="row m-0-xs"-->
    <label for="id_plane_select" class="col-form-label">&nbsp;Plane:</label>
    <select id="id_plane_select" class="col-form-select" name="plane_select"></select>
    &nbsp;&nbsp;&nbsp;POH:&nbsp;<span id="id_plane_poh">POH</span>
<!--/div> <!-- row -->

<?php
if ($plane == '') {
    print('<div class="row text-warning">Veuillez choisir un avion dans la liste ci-dessus.</div>') ;
    exit ;
}
?>
</form>
<div class="tab">
  <button class="tablinks" onclick="openPerformance(event, 'W&B')" >W&B</button>
  <button class="tablinks" onclick="openPerformance(event, 'Take-off')" id="defaultOpen">Take-off</button>
  <button class="tablinks" onclick="openPerformance(event, 'Landing')">Landing</button>
  <button class="tablinks" onclick="openPerformance(event, 'Conversion')">Conversion</button>
</div>

<div id="W&B" class="tabcontent">
    <h2 class="d-none d-md-block">Masse et centrage:  <?=$plane?>
    <a href="mobile_wnb.php?plane=<?=$plane?>"><i class="bi bi-rulers"></i></a></h2>
</div> <!---tabcontent W&B-->

<div id="Take-off" class="tabcontent">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12 col-sm-12 col-lg-6"> <!--- col -->
                <h2 class="d-none d-md-block">Take-off: <span id="id_takeoff_plane">Plane OO-XXX</span></h2>
                <table class="table table-striped table-hover table-bordered table-condensed w-auto" style="margin-bottom: 0rem;">
                <thead>
                <tr><th class="text-end py-0 py-md-1">Input</th>
                    <th class="py-0 py-md-1 py-md-1">Value</th>
                </tr>
                </thead>
                <tbody class="table-divider">
                <?php
                    $readonly = '' ;
                    //Airport
                    print("<tr><td class=\"text-end py-0 py-md-1\">Airport</td>") ;
                    print("<td class=\"py-0\"><input type=\"text\" id=\"id_takeoff_i_station\" class=\"text-end py-0 py-md-1\" value=\"EBSP\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_takeoff_i_station/unit\">xx</span></td>") ;
                   //QNH
                    print("<tr><td class=\"text-end py-0 py-md-1\">QNH</td>") ;
                    print("<td class=\"py-0\"><input type=\"number\" id=\"id_takeoff_i_qnh\" class=\"text-end py-0 py-md-1\" value=\"1013\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_takeoff_i_qnh/unit\">xx</span></td>") ;
                    //Altitude
                    print("<tr><td class=\"text-end py-0 py-md-1\">Altitude</td>") ;
                    print("<td class=\"py-0\"><input type=\"number\" id=\"id_takeoff_i_altitude\" class=\"text-end py-0 py-md-1\" value=\"1600\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_takeoff_i_altitude/unit\">xx</span></td>") ;
                    //Température
                    print("<tr><td class=\"text-end py-0 py-md-1\">Température</td>") ;
                    print("<td class=\"py-0\"><input type=\"number\" id=\"id_takeoff_i_temperature\" class=\"text-end py-0 py-md-1\" value=\"20\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_takeoff_i_temperature/unit\">xx</span></td>") ;
                    //Direction Vent
                    print("<tr><td class=\"text-end py-0 py-md-1\">Direction vent</td>") ;
                    print("<td class=\"py-0\"><input type=\"number\" id=\"id_takeoff_i_wind_direction\" class=\"text-end py-0 py-md-1\" value=\"230\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_takeoff_i_wind_direction/unit\">xx</span></td>") ;
                    //Vitesse Vent
                    print("<tr><td class=\"text-end py-0 py-md-1\">Vitesse vent</td>") ;
                    print("<td class=\"py-0\"><input type=\"number\" id=\"id_takeoff_i_wind_speed\" class=\"text-end py-0 py-md-1\" value=\"10\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_takeoff_i_wind_speed/unit\">xx</span></td>") ;
                    //Piste
                    print("<tr><td class=\"text-end py-0 py-md-1\">Piste</td>") ;
                    print("<td class=\"py-0\"><input type=\"number\" id=\"id_takeoff_i_runway_number\" min=\"0\" max=\"35\" class=\"text-end py-0 py-md-1\" value=\"23\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_takeoff_i_runway_number/unit\">xx</span></td>") ;
                    //Type Piste
                    print("<tr><td class=\"text-end py-0 py-md-1\">Type Piste</td>") ;
                    print("<td class=\"py-0\"><select id=\"id_takeoff_i_runway_type\"  name=\"takeoff_i_runway_type\" style=\"width: 60%;\" $readonly></select>");
                    print("&nbsp;<span id=\"id_takeoff_i_runway_type/unit\">xx</span></td>") ;
                    //Pente Piste
                    print("<tr><td class=\"text-end py-0 py-md-1\">Pente Piste</td>") ;
                    print("<td class=\"py-0\"><input type=\"number\" id=\"id_takeoff_i_runway_slope\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_takeoff_i_runway_slope/unit\">xx</span></td>") ;
                    //Longueur Piste
                    print("<tr><td class=\"text-end py-0 py-md-1\">Longueur Piste</td>") ;
                    print("<td class=\"py-0\"><input type=\"number\" id=\"id_takeoff_i_runway_length\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_takeoff_i_runway_length/unit\">xx</span></td>") ;
                    //Poids
                    print("<tr><td class=\"text-end py-0 py-md-1\">Poids</td>") ;
                    print("<td class=\"py-0\"><input type=\"number\" id=\"id_takeoff_i_weight\" class=\"text-end py-0 py-md-1\" value=\"720\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_takeoff_i_weight/unit\">xx</span></td>") ;
                    //Flaps
                    print("<tr><td class=\"text-end py-0 py-md-1\">Flaps</td>") ;
                    print("<td class=\"py-0\"><input type=\"number\" id=\"id_takeoff_i_flaps\" class=\"text-end py-0 py-md-1\" value=\"0\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_takeoff_i_flaps/unit\">xx</span></td>") ;
                    //Pilot skill
                    print("<tr><td class=\"text-end py-0 py-md-1\">Pilot Skill</td>") ;
                    print("<td class=\"py-0\"><select id=\"id_takeoff_i_pilot_skill\"  name=\"id_takeoff_i_pilot_skill\" style=\"width: 60%;\" $readonly></select>");
                    print("&nbsp;<span id=\"id_takeoff_i_pilot_skill/unit\">xx</span></td>") ;
                    //Aircraft Coefficiant
                    print("<tr><td class=\"text-end py-0 py-md-1\">Aircraft Coefficiant</td>") ;
                    print("<td class=\"py-0\"><select id=\"id_takeoff_i_aircraft_coefficiant\"  name=\"id_takeoff_i_aircraft_coefficiant\" style=\"width: 60%;\" $readonly></select>");
                    print("&nbsp;<span id=\"id_takeoff_i_aircraft_coefficiant/unit\">xx</span></td>") ;
                ?>
                </tbody>
                <tfoot class="table-divider">
                    <tr>
                    </tr>
                </tfoot>
                </table>

                <div id="chart_div">
                    <p></p>
                    <canvas id="id_takeoff_o_canvas" width="600" height="150" style="border:1px solid #686868ff;">
                    </canvas>
                    <p></p>
                </div>
                <div class="mt-2 p-2 bg-danger text-bg-danger rounded" style="visibility: hidden; display: none;" id="warningsDiv">
                </div>

            </div><!--col-->

            <!-- should try to use fixed aspect ration with CSS: aspect-ration: 4 / 3 or padding-top: 75% to replace the height setting 
            using aspect-ratio makes printing over two pages... 
            using padding-top also prints over 2 pages and makes the display ultra small-->
            <div class="col-12 col-sm-12 col-lg-6"> <!--- Row COL-->
                <table class="table table-striped table-hover table-bordered table-condensed w-auto" style="margin-bottom: 0rem;">
                <thead>
                <tr><th class="text-end py-0 py-md-1">Result</th>
                    <th class="py-0 py-md-1 py-md-1" >Value</th>
                </tr>
                </thead>
                <tbody class="table-divider">
                </tbody>
                <!--Pressure Altitude-->
                <tr><td class="text-end py-0 py-md-1">Pressure Altitude</td>
                    <td class="py-0\"><span id="id_takeoff_o_pressure_altitude">xx</span>
                    <!---<input type="number" id="id_takeoff_o_pressure_altitude" class="text-end py-0 py-md-1" value="2345" >-->
                    &nbsp;<span id="id_takeoff_o_pressure_altitude/unit">xx</span>&nbsp;
                    <!--<a class="tooltip" href="mobile_performance.php">&#9432;<span id="id_takeoff_o_pressure_altitude/tooltip" class='tooltiptext'>tooltip</span></a>-->
                <span class="tooltip">&#9432;<span id="id_takeoff_o_pressure_altitude/tooltip" class='tooltiptext'>tooltip</span></span>
                    </td>

                </tr>
                <!--Density Altitude-->
                <tr><td class="text-end py-0 py-md-1">Density Altitude</td>
                    <td class="py-0\"><span id="id_takeoff_o_density_altitude">xx</span>
                    &nbsp;<span id="id_takeoff_o_density_altitude/unit">xx</span>&nbsp;<span class="tooltip">&#9432;<span id="id_takeoff_o_density_altitude/tooltip" class='tooltiptext'>tooltip</span></span></td>
                </tr>
                <!--Temperature ISA-->
                <tr><td class="text-end py-0 py-md-1">Temperature ISA</td>
                    <td class="py-0\"><span id="id_takeoff_o_temperature_isa">xx</span>
                    &nbsp;<span id="id_takeoff_o_temperature_isa/unit">xx</span>&nbsp; <span class="tooltip">&#9432;<span id="id_takeoff_o_temperature_isa/tooltip" class='tooltiptext'>tooltip</span></span></td>
                <!--Delta Temperature ISA-->
                <tr><td class="text-end py-0 py-md-1">Delta Temperature ISA</td>
                    <td class="py-0\"><span id="id_takeoff_o_temperature_delta_isa">xx</span>
                    &nbsp;<span id="id_takeoff_o_temperature_delta_isa/unit">xx</span>&nbsp; <span class="tooltip">&#9432;<span id="id_takeoff_o_temperature_delta_isa/tooltip" class='tooltiptext'>tooltip</span></span></td>
                </tr>
                <!--Head wind-->
                <tr><td class="text-end py-0 py-md-1">Head Wind</td>
                    <td class="py-0\"><span id="id_takeoff_o_head_wind_speed">xx</span>
                    &nbsp;<span id="id_takeoff_o_head_wind_speed/unit">xx</span>&nbsp; <span class="tooltip">&#9432;<span id="id_takeoff_o_head_wind_speed/tooltip" class='tooltiptext'>tooltip</span></span></td>
                </tr>
                <!--Cross wind-->
                <tr><td class="text-end py-0 py-md-1">Cross Wind</td>
                    <td class="py-0\"><span id="id_takeoff_o_cross_wind_speed">xx</span>
                    &nbsp;<span id="id_takeoff_o_cross_wind_speed/unit">xx</span>&nbsp; <span class="tooltip">&#9432;<span id="id_takeoff_o_cross_wind_speed/tooltip" class='tooltiptext'>tooltip</span></span></td>
                </tr>
                <!--Roll IAS-->
                <tr><td class="text-end py-0 py-md-1">Roll IAS</td>
                    <td class="py-0\"><span id="id_takeoff_o_ias_roll">xx</span>
                    &nbsp;<span id="id_takeoff_o_ias_roll/unit">xx</span>&nbsp; <span class="tooltip">&#9432;<span id="id_takeoff_o_ias_roll/tooltip" class='tooltiptext'>tooltip</span></span></td>
                </tr>
                <!--Roll-out Distance-->
                <tr><td class="text-end py-0 py-md-1">Roll Distance</td>
                    <td class="py-0\"><span id="id_takeoff_o_distance_roll">xx</span>
                    &nbsp;<span id="id_takeoff_o_distance_roll/unit">xx</span>&nbsp; <span class="tooltip">&#9432;<span id="id_takeoff_o_distance_roll/tooltip" class='tooltiptext'>tooltip</span></span></td>
                </tr>
                <!--50ft IAS-->
                <tr><td class="text-end py-0 py-md-1">50ft IAS</td>
                    <td class="py-0\"><span id="id_takeoff_o_ias_50ft">xx</span>
                    &nbsp;<span id="id_takeoff_o_ias_50ft/unit">xx</span>&nbsp; <span class="tooltip">&#9432;<span id="id_takeoff_o_ias_50ft/tooltip" class='tooltiptext'>tooltip</span></span></td>
                </tr>
                <!--50ft Distance-->
                <tr><td class="text-end py-0 py-md-1">50ft Distance</td>
                    <td class="py-0\"><span id="id_takeoff_o_distance_50ft">xx</span>
                    &nbsp;<span id="id_takeoff_o_distance_50ft/unit">xx</span>&nbsp; <span class="tooltip">&#9432;<span id="id_takeoff_o_distance_50ft/tooltip" class='tooltiptext'>tooltip</span></span></td>
                </tr>
                <!--Max RoC-->
                <tr><td class="text-end py-0 py-md-1">Max RoC</td>
                    <td class="py-0\"><span id="id_takeoff_o_max_roc">xx</span>
                    &nbsp;<span id="id_takeoff_o_max_roc/unit">xx</span>&nbsp; <span class="tooltip">&#9432;<span id="id_takeoff_o_max_roc/tooltip" class='tooltiptext'>tooltip</span></span></td>
                </tr>
                <!--Max RoC IAS-->
                <tr><td class="text-end py-0 py-md-1">Max RoC IAS</td>
                    <td class="py-0\"><span id="id_takeoff_o_ias_max_roc">xx</span>
                    &nbsp;<span id="id_takeoff_o_ias_max_roc/unit">xx</span>&nbsp; <span class="tooltip">&#9432;<span id="id_takeoff_o_ias_max_roc/tooltip" class='tooltiptext'>tooltip</span></span></td>
                </tr>
                <!--Best Angle IAS-->
                <tr><td class="text-end py-0 py-md-1">Best Angle IAS</td>
                    <td class="py-0\"><span id="id_takeoff_o_ias_best_angle">xx</span>
                    &nbsp;<span id="id_takeoff_o_ias_best_angle/unit">xx</span>&nbsp; <span class="tooltip">&#9432;<span id="id_takeoff_o_ias_best_angle/tooltip" class='tooltiptext'>tooltip</span></span></td>
                </tr>
                </table>
            </div> <!-- col -->
        </div><!--row-->

        <p class="d-none d-md-block text-bg-warning mx-auto fs-6" style="height: 20px; position: fixed; margin:0; bottom: 0px;">
            <small>Ceci est un simple outil informatique, le pilote doit toujours vérifier le POH ainsi que le certificat W&B officiel de l'avion.
        </small></p>

    </div><!-- container-fluid -->
</div> <!---tabcontent TakeOff-->

<div id="Landing" class="tabcontent">
   <div class="container-fluid">
        <div class="row">
            <div class="col-12 col-sm-12 col-lg-6"> <!--- col -->
                <h2 class="d-none d-md-block">Landing: <span id="id_landing_plane">Plane OO-XXX</span></h2>
                <table class="table table-striped table-hover table-bordered table-condensed w-auto" style="margin-bottom: 0rem;">
                <thead>
                <tr><th class="text-end py-0 py-md-1">Input</th>
                    <th class="py-0 py-md-1 py-md-1">Value</th>
                </tr>
                </thead>
                <tbody class="table-divider">
                <?php
                    $readonly = '' ;
                    //Airport
                    print("<tr><td class=\"text-end py-0 py-md-1\">Airport</td>") ;
                    print("<td class=\"py-0\"><input type=\"text\" id=\"id_landing_i_station\" class=\"text-end py-0 py-md-1\" value=\"EBSP\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_landing_i_station/unit\">xx</span></td>") ;
                    //QNH
                    print("<tr><td class=\"text-end py-0 py-md-1\">QNH</td>") ;
                    print("<td class=\"py-0\"><input type=\"number\" id=\"id_landing_i_qnh\" class=\"text-end py-0 py-md-1\" value=\"1013\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_landing_i_qnh/unit\">xx</span></td>") ;
                    //Altitude
                    print("<tr><td class=\"text-end py-0 py-md-1\">Altitude</td>") ;
                    print("<td class=\"py-0\"><input type=\"number\" id=\"id_landing_i_altitude\" class=\"text-end py-0 py-md-1\" value=\"1600\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_landing_i_altitude/unit\">xx</span></td>") ;
                    //Température
                    print("<tr><td class=\"text-end py-0 py-md-1\">Température</td>") ;
                    print("<td class=\"py-0\"><input type=\"number\" id=\"id_landing_i_temperature\" class=\"text-end py-0 py-md-1\" value=\"20\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_landing_i_temperature/unit\">xx</span></td>") ;
                    //Direction Vent
                    print("<tr><td class=\"text-end py-0 py-md-1\">Direction vent</td>") ;
                    print("<td class=\"py-0\"><input type=\"number\" id=\"id_landing_i_wind_direction\" class=\"text-end py-0 py-md-1\" value=\"230\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_landing_i_wind_direction/unit\">xx</span></td>") ;
                    //Vitesse Vent
                    print("<tr><td class=\"text-end py-0 py-md-1\">Vitesse vent</td>") ;
                    print("<td class=\"py-0\"><input type=\"number\" id=\"id_landing_i_wind_speed\" class=\"text-end py-0 py-md-1\" value=\"10\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_landing_i_wind_speed/unit\">xx</span></td>") ;
                    //Piste
                    print("<tr><td class=\"text-end py-0 py-md-1\">Piste</td>") ;
                    print("<td class=\"py-0\"><input type=\"number\" id=\"id_landing_i_runway_number\" min=\"0\" max=\"35\" class=\"text-end py-0 py-md-1\" value=\"23\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_landing_i_runway_number/unit\">xx</span></td>") ;
                    //Type Piste
                    print("<tr><td class=\"text-end py-0 py-md-1\">Type Piste</td>") ;
                    print("<td class=\"py-0\"><select id=\"id_landing_i_runway_type\"  name=\"takeoff_i_runway_type\" style=\"width: 60%;\" $readonly></select>");
                    print("&nbsp;<span id=\"id_landing_i_runway_type/unit\">xx</span></td>") ;
                    //Pente Piste
                    print("<tr><td class=\"text-end py-0 py-md-1\">Pente Piste</td>") ;
                    print("<td class=\"py-0\"><input type=\"number\" id=\"id_landing_i_runway_slope\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_landing_i_runway_slope/unit\">xx</span></td>") ;
                    //Longueur Piste
                    print("<tr><td class=\"text-end py-0 py-md-1\">Longueur Piste</td>") ;
                    print("<td class=\"py-0\"><input type=\"number\" id=\"id_landing_i_runway_length\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_landing_i_runway_length/unit\">xx</span></td>") ;
                   //Poids
                    print("<tr><td class=\"text-end py-0 py-md-1\">Poids</td>") ;
                    print("<td class=\"py-0\"><input type=\"number\" id=\"id_landing_i_weight\" class=\"text-end py-0 py-md-1\" value=\"720\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_landing_i_weight/unit\">xx</span></td>") ;
                    //Flaps
                    print("<tr><td class=\"text-end py-0 py-md-1\">Flaps</td>") ;
                    print("<td class=\"py-0\"><input type=\"number\" id=\"id_landing_i_flaps\" class=\"text-end py-0 py-md-1\" value=\"0\" style=\"width: 60%;\" $readonly>") ;
                    print("&nbsp;<span id=\"id_landing_i_flaps/unit\">xx</span></td>") ;
                    //Pilot skill
                    print("<tr><td class=\"text-end py-0 py-md-1\">Pilot Skill</td>") ;
                    print("<td class=\"py-0\"><select id=\"id_landing_i_pilot_skill\"  name=\"id_landing_i_pilot_skill\" style=\"width: 60%;\" $readonly></select>");
                    print("&nbsp;<span id=\"id_landing_i_pilot_skill/unit\">xx</span></td>") ;
                    //Aircraft Coefficiant
                    print("<tr><td class=\"text-end py-0 py-md-1\">Aircraft Coefficiant</td>") ;
                    print("<td class=\"py-0\"><select id=\"id_landing_i_aircraft_coefficiant\"  name=\"id_landing_i_aircraft_coefficiant\" style=\"width: 60%;\" $readonly></select>");
                    print("&nbsp;<span id=\"id_landing_i_aircraft_coefficiant/unit\">xx</span></td>") ;
                ?>
                </tbody>
                <tfoot class="table-divider">
                    <tr>
                    </tr>
                </tfoot>
                </table>

                <div id="chart_div">
                    <p></p>
                    <canvas id="id_landing_o_canvas" width="600" height="150" style="border:1px solid #686868ff;">
                    </canvas>
                    <p></p>
                </div>
                <div class="mt-2 p-2 bg-danger text-bg-danger rounded" style="visibility: hidden; display: none;" id="warningsDiv">
                </div>

            </div><!--col-->

            <!-- should try to use fixed aspect ration with CSS: aspect-ration: 4 / 3 or padding-top: 75% to replace the height setting 
            using aspect-ratio makes printing over two pages... 
            using padding-top also prints over 2 pages and makes the display ultra small-->
            <div class="col-12 col-sm-12 col-lg-6"> <!--- Row COL-->
                <table class="table table-striped table-hover table-bordered table-condensed w-auto" style="margin-bottom: 0rem;">
                <thead>
                <tr><th class="text-end py-0 py-md-1">Result</th>
                    <th class="py-0 py-md-1 py-md-1" >Value</th>
                </tr>
                </thead>
                <tbody class="table-divider">
                </tbody>
                <!--Pressure Altitude-->
                <tr><td class="text-end py-0 py-md-1">Pressure Altitude</td>
                    <td class="py-0\"><span id="id_landing_o_pressure_altitude">xx</span>
                    &nbsp;<span id="id_landing_o_pressure_altitude/unit">xx</span>&nbsp;
                <span class="tooltip">&#9432;<span id="id_landing_o_pressure_altitude/tooltip" class='tooltiptext'>tooltip</span></span>
                    </td>

                </tr>
                <!--Density Altitude-->
                <tr><td class="text-end py-0 py-md-1">Density Altitude</td>
                    <td class="py-0\"><span id="id_landing_o_density_altitude">xx</span>
                    &nbsp;<span id="id_landing_o_density_altitude/unit">xx</span>&nbsp;<span class="tooltip">&#9432;<span id="id_landing_o_density_altitude/tooltip" class='tooltiptext'>tooltip</span></span></td>
                </tr>
                <!--Temperature ISA-->
                <tr><td class="text-end py-0 py-md-1">Temperature ISA</td>
                    <td class="py-0\"><span id="id_landing_o_temperature_isa">xx</span>
                    &nbsp;<span id="id_landing_o_temperature_isa/unit">xx</span>&nbsp; <span class="tooltip">&#9432;<span id="id_landing_o_temperature_isa/tooltip" class='tooltiptext'>tooltip</span></span></td>
                <!--Delta Temperature ISA-->
                <tr><td class="text-end py-0 py-md-1">Delta Temperature ISA</td>
                    <td class="py-0\"><span id="id_landing_o_temperature_delta_isa">xx</span>
                    &nbsp;<span id="id_landing_o_temperature_delta_isa/unit">xx</span>&nbsp; <span class="tooltip">&#9432;<span id="id_landing_o_temperature_delta_isa/tooltip" class='tooltiptext'>tooltip</span></span></td>
                </tr>
                <!--Head wind-->
                <tr><td class="text-end py-0 py-md-1">Head Wind</td>
                    <td class="py-0\"><span id="id_landing_o_head_wind_speed">xx</span>
                    &nbsp;<span id="id_landing_o_head_wind_speed/unit">xx</span>&nbsp; <span class="tooltip">&#9432;<span id="id_landing_o_head_wind_speed/tooltip" class='tooltiptext'>tooltip</span></span></td>
                </tr>
                <!--Cross wind-->
                <tr><td class="text-end py-0 py-md-1">Cross Wind</td>
                    <td class="py-0\"><span id="id_landing_o_cross_wind_speed">xx</span>
                    &nbsp;<span id="id_landing_o_cross_wind_speed/unit">xx</span>&nbsp; <span class="tooltip">&#9432;<span id="id_landing_o_cross_wind_speed/tooltip" class='tooltiptext'>tooltip</span></span></td>
                </tr>
                 <!--50ft IAS-->
                <tr><td class="text-end py-0 py-md-1">50ft IAS</td>
                    <td class="py-0\"><span id="id_landing_o_ias_50ft_ld">xx</span>
                    &nbsp;<span id="id_landing_o_ias_50ft_ld/unit">xx</span>&nbsp; <span class="tooltip">&#9432;<span id="id_landing_o_ias_50ft_ld/tooltip" class='tooltiptext'>tooltip</span></span></td>
                </tr>
                <!--50ft Distance-->
                <tr><td class="text-end py-0 py-md-1">50ft Distance</td>
                    <td class="py-0\"><span id="id_landing_o_distance_50ft_ld">xx</span>
                    &nbsp;<span id="id_landing_o_distance_50ft_ld/unit">xx</span>&nbsp; <span class="tooltip">&#9432;<span id="id_landing_o_distance_50ft_ld/tooltip" class='tooltiptext'>tooltip</span></span></td>
                </tr>
                <!--Ground Distance-->
                <tr><td class="text-end py-0 py-md-1">Ground Distance</td>
                    <td class="py-0\"><span id="id_landing_o_distance_ground_ld">xx</span>
                    &nbsp;<span id="id_landing_o_distance_ground_ld/unit">xx</span>&nbsp; <span class="tooltip">&#9432;<span id="id_landing_o_distance_ground_ld/tooltip" class='tooltiptext'>tooltip</span></span></td>
                </tr>
               </table>
            </div> <!-- col -->
        </div><!--row-->

        <p class="d-none d-md-block text-bg-warning mx-auto fs-6" style="height: 20px; position: fixed; margin:0; bottom: 0px;">
            <small>Ceci est un simple outil informatique, le pilote doit toujours vérifier le POH ainsi que le certificat W&B officiel de l'avion.
        </small></p>

    </div><!-- container-fluid -->
</div> <!---tabcontent Landing-->


<div id="Conversion" class="tabcontent">
   <div class="container-fluid">
<?php  
    $styleConverter='class="border border-3 border-secondary rounded-3 shadow p-2 m-1 text-dark" style="background-color:PowderBlue;"';
?>
        <div class="row">
            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-6 justify-content-center"> <!--- col -->
                <h2 class="text-center">Conversion d'unités</h2>
                    <?php
                        displayConvertUnit("Longueur");
                        displayConvertUnit("Vitesse");
                        displayConvertUnit("Masse");
                        displayConvertUnit("Volume");
                        displayConvertUnit("Température");
                        displayConvertUnit("Ecart Température");
                    ?>
        <p class="d-none d-md-block text-bg-warning mx-auto fs-6" style="height: 20px; position: fixed; margin:0; bottom: 0px;">
        <small>Ceci est un simple outil informatique, le pilote doit toujours vérifier si les valeurs semblent correctent
        </small></p>

    </div><!-- container-fluid -->
</div> <!---tabcontent Convertion-->
<?php
//==============================================
// Function: displayMesReservations
// Purpose: 
//==============================================
function displayConvertUnit($unitType)
{
    $styleConverter='class="border border-3 border-secondary rounded-3 shadow p-2 m-1 text-dark" style="background-color:PowderBlue;"';
?>
    <div class="row">
        <div <?= $styleConverter ?>>
            <h4 class="text-center"><?= $unitType ?></h4>
            <table class="table table-striped table-hover table-bordered table-condensed" style="margin-bottom: 0rem;width:95%;">
            <!---
            <thead>
            <tr><th class="text-end py-0 py-md-1">Unité</th>
                <th class="py-0 py-md-1 py-md-1">Valeur</th>
            </tr>
            </thead>
            -->
            <tbody class="table-divider">

            <?php
            if($unitType=="Longueur") {
                //1. Length
                print("<tr><td class=\"text-end py-0 py-md-1\">Mètre</td>") ;
                // Length - m
                print("<td class=\"py-0\"><input type=\"number\" id=\"id_conversion_length_m\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\">&nbsp;m</td>") ;
                print("</tr>") ;
                // Length - ft
                print("<tr><td class=\"text-end py-0 py-md-1\">Feet</td><td class=\"py-0\"><input type=\"number\" id=\"id_conversion_length_ft\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\">&nbsp;ft</td>") ;
                print("</tr>") ;
                // Length - km
                print("<tr><td class=\"text-end py-0 py-md-1\">Kilomètre</td><td class=\"py-0\"><input type=\"number\" id=\"id_conversion_length_km\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\">&nbsp;km</td>") ;
                print("</tr>") ;
                // Length - nm
                print("<tr><td class=\"text-end py-0 py-md-1\">Nautical Mile</td><td class=\"py-0\"><input type=\"number\" id=\"id_conversion_length_nm\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\">&nbsp;nm</td>") ;
                print("</tr>") ;
                // Length - sm
                print("<tr><td class=\"text-end py-0 py-md-1\">Statute Mile</td><td class=\"py-0\"><input type=\"number\" id=\"id_conversion_length_sm\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\">&nbsp;mile</td>") ;
                print("</tr>") ;
                // Length - inch
                print("<tr><td class=\"text-end py-0 py-md-1\">Inch</td><td class=\"py-0\"><input type=\"number\" id=\"id_conversion_length_inch\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\">&nbsp;inch</td>") ;
                print("</tr>") ;
            }
            else if($unitType=="Vitesse") {
                //2. Speed
                print("<tr><td class=\"text-end py-0 py-md-1\">Kilomètre/heure</td>") ;
                // Speed - km/h
                print("<td class=\"py-0\"><input type=\"number\" id=\"id_conversion_speed_kmh\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\">&nbsp;km/h</td>") ;
                print("</tr>") ;
                // Speed - ft
                print("<tr><td class=\"text-end py-0 py-md-1\">Knot (nm/h)</td><td class=\"py-0\"><input type=\"number\" id=\"id_conversion_speed_kt\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\">&nbsp;kt</td>") ;
                print("</tr>") ;
                // Speed - MPH
                print("<tr><td class=\"text-end py-0 py-md-1\">Mile/heure</td><td class=\"py-0\"><input type=\"number\" id=\"id_conversion_speed_MPH\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\">&nbsp;MPH</td>") ;
                print("</tr>") ;
                // Speed - m/min
                print("<tr><td class=\"text-end py-0 py-md-1\">Mètre/minute</td><td class=\"py-0\"><input type=\"number\" id=\"id_conversion_speed_m/min\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\">&nbsp;m/min</td>") ;
                print("</tr>") ;
                // Speed - ft/min
                print("<tr><td class=\"text-end py-0 py-md-1\">Feet/minute</td><td class=\"py-0\"><input type=\"number\" id=\"id_conversion_speed_ft/min\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\">&nbsp;ft/min</td>") ;
                print("</tr>") ;
                // Speed - m/s
                print("<tr><td class=\"text-end py-0 py-md-1\">Mètre/seconde</td><td class=\"py-0\"><input type=\"number\" id=\"id_conversion_speed_m/sec\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\">&nbsp;m/sec</td>") ;
                print("</tr>") ;
            }
            else if($unitType=="Masse") {
                //3. Masse
                print("<tr><td class=\"text-end py-0 py-md-1\">Kilogramme</td>") ;
                // Poids - kg
                print("<td class=\"py-0\"><input type=\"number\" id=\"id_conversion_mass_kg\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\">&nbsp;kg</td>") ;
                print("</tr>") ;
                // Poids - lb
                print("<tr><td class=\"text-end py-0 py-md-1\">Pound</td><td class=\"py-0\"><input type=\"number\" id=\"id_conversion_mass_lb\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\">&nbsp;lb</td>") ;
                print("</tr>") ;
                // Poids - litre AVGAS
                print("<tr><td class=\"text-end py-0 py-md-1\">Litre AVGAS</td><td class=\"py-0\"><input type=\"number\" id=\"id_conversion_mass_avgas\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\">&nbsp;litre AVGAS</td>") ;
                print("</tr>") ;
            }
            else if($unitType=="Volume") {
                //4. Volume
                print("<tr> <td class=\"text-end py-0 py-md-1\">Litre</td>") ;
                // Volume - litre
                print("<td class=\"py-0\"><input type=\"number\" id=\"id_conversion_volume_l\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\">&nbsp;litre</td>") ;
                print("</tr>") ;
                // Volume - Gallon
                print("<tr><td class=\"text-end py-0 py-md-1\">US Gallon</td><td class=\"py-0\"><input type=\"number\" id=\"id_conversion_volume_ga\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\">&nbsp;US Gallon</td>") ;
                print("</tr>") ;
                }
            else if($unitType=="Température") {
                //5. Temperature
                print("<tr><td class=\"text-end py-0 py-md-1\">Degré Celsius</td>") ;
                // Temperature - Celcius
                print("<td class=\"py-0\"><input type=\"number\" id=\"id_conversion_temperature_C\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\">&nbsp;&deg;C</td>") ;
                print("</tr>") ;
                // Temperature - Farenheid
                print("<tr><td class=\"text-end py-0 py-md-1\">Degré Farenheid</td><td class=\"py-0\"><input type=\"number\" id=\"id_conversion_temperature_F\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\">&nbsp;&deg;F</td>") ;
                print("</tr>") ;

                }
            else if($unitType=="Ecart Température") {
                //6. Ecart temperature
                print("<tr><td class=\"text-end py-0 py-md-1\">Ecart degré Celcius</td>") ;
                // Ecart Temperature - Celcius
                print("<td class=\"py-0\"><input type=\"number\" id=\"id_conversion_deltatemperature_C\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\">&nbsp;&Delta;&deg;C</td>") ;
                print("</tr>") ;
                // Ecart Temperature - Farenheid
                print("<tr><td class=\"text-end py-0 py-md-1\">Ecart degré Farenheid</td><td class=\"py-0\"><input type=\"number\" id=\"id_conversion_deltatemperature_F\" class=\"text-end py-0 py-md-1\" value=\"1\" style=\"width: 60%;\">&nbsp;&Delta;&deg;F</td>") ;
                print("</tr>") ;
            }
?>
            </tbody>
            </table>
            </div>
    </div><!--col-->
<?php
}
?>


<script type="text/javascript">
    var rowCount = 7, density = [], 
        darkMode = 	(decodeURIComponent(document.cookie).search('theme=dark') >= 0), displayDarkMode = darkMode ;



window.addEventListener('beforeprint', (event) => {
    displayDarkMode = darkMode ; // Save the dark mode
    darkMode = false ;
    //chart.clearChart();
// When printing, always use a fixed size for the chart
    //chart.draw(data, wnbOptions(300, 200));
});

window.addEventListener('afterprint', (event) => {
// After printing, let's fall back to the screen options
    delete options.width ;
    delete options.height ;
    darkMode = displayDarkMode ;
    //chart.clearChart();
    //chart.draw(data, wnbOptions());
});

window.addEventListener("resize", (event) => {
    //chart.clearChart();
    //chart.draw(data, wnbOptions());
}) ;
</script>
<script>
function openPerformance(evt, cityName) {
  var i, tabcontent, tablinks;
  tabcontent = document.getElementsByClassName("tabcontent");
  for (i = 0; i < tabcontent.length; i++) {
    tabcontent[i].style.display = "none";
  }
  tablinks = document.getElementsByClassName("tablinks");
  for (i = 0; i < tablinks.length; i++) {
    tablinks[i].className = tablinks[i].className.replace(" active", "");
  }
  document.getElementById(cityName).style.display = "block";
  evt.currentTarget.className += " active";
}
// Get the element with id="defaultOpen" and click on it
document.getElementById("defaultOpen").click();
</script>
<script src="<?= SITE_URL ?>js/mobile_performance.js"></script>
</body>
</html>