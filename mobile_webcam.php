<?php
/*
   Copyright 2013-2025 Eric Vyncke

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

$cam = (isset($_REQUEST['cam'])) ? intval($_REQUEST['cam']) : 0 ;
if (! is_numeric($cam)) die("Invalid camera ID") ;
if ($cam >= count($webcam_uris)) die("Invalid camera ID") ;
$previous_cam = ($cam-1 < 0) ? count($webcam_uris) - 1 : $cam - 1 ;
$next_cam = ($cam+1 >= count($webcam_uris)) ? 0 : $cam + 1 ;

// On Christmas day, the first camera gets an overlay with Santa Claus' sledge
$santa_sleigh = ($cam == 0 and date('m-d') == '12-25') ;

$need_swiped_events = true ; // Allow swipe events on this page
require_once 'mobile_header5.php' ;

?> 
<div class="container-fluid">
<h2 style="display: none;">Webcam #<?=$cam?></h2>
<figure class="figure position-relative">
    <a href="<?=$webcam_uris[$cam]?>">
    <img class="figure-img img-fluid" style="width: 80vw;" src="<?=$webcam_uris[$cam]?>" id="webcamImg">
    </a>
<?php
if ($santa_sleigh) { // 20% of the image width, at the bottom and centered; the clicks go through to the link below
?>
    <img src="images/santa_sleigh.png" alt="Père Noël et son traîneau" class="position-absolute bottom-0 start-50 translate-middle-x" style="width: 40%; margin-bottom: 2.0rem; pointer-events: none;">
<?php
}
?>
</figure>
</div> <!-- container-->

<script>
function refreshWebcam() {
    var webCamURI = '<?=$webcam_uris[$cam]?>' ;

    // Add a random number to force a refresh
    if (webCamURI.indexOf('?') > -1)
        document.getElementById('webcamImg').src = "<?=$webcam_uris[$cam]?>" + "&random=" + new Date().getTime() ;
    else
        document.getElementById('webcamImg').src = "<?=$webcam_uris[$cam]?>" + "?random=" + new Date().getTime() ;
}
refreshWebcam() ;
setInterval(refreshWebcam, 1000 * 10) ; // Refresh every 10 was 30 seconds (July 2025 snapshot refresh every 5 seconds)
// Swipe to change to next webcam
document.addEventListener('swiped-left', function(e) {location.href='<?=$_SERVER['PHP_SELF'] . '?cam=' . $previous_cam?>' }) ;
document.addEventListener('swiped-right', function(e) {location.href='<?=$_SERVER['PHP_SELF'] . '?cam=' . $next_cam?>' }) ;

</script>
</div> <!-- container-fluid -->
</body>
</html>
