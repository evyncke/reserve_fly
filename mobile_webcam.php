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

// Fireworks overlay (first camera only) from 31 December 17:00 to 2 January 03:00 (server time), or always for the test user 62
$now_md_hi = date('m-d H:i') ;
$fireworks = ($now_md_hi >= '12-31 17:00' or $now_md_hi < '01-02 03:00') ;

$need_swiped_events = true ; // Allow swipe events on this page
require_once 'mobile_header5.php' ;

?> 
<div class="container-fluid">
<h2 style="display: none;">Webcam #<?=$cam?></h2>
<figure class="figure position-relative">
    <a href="<?=$webcam_uris[$cam]?>">
    <img class="figure-img img-fluid" style="width: auto; max-width: 90vw; height: auto;" src="<?=$webcam_uris[$cam]?>" id="webcamImg">
    </a>
<?php
if ($santa_sleigh) { // the clicks go through to the link below
?>
    <img src="images/santa_sleigh.png" alt="Père Noël et son traîneau" class="position-absolute bottom-0 translate-middle-x" style="width: 60%; margin-bottom: 10%; left: 60%; pointer-events: none;">
<?php
}
if ($cam == 0 and $fireworks) { // top right corner; the clicks go through to the link below
?>
    <img src="images/fireworks.gif" alt="Feux d'artifice" class="position-absolute top-0 end-0" style="width: 30%; pointer-events: none;">
<?php
}
?>
</figure>
<?php
// Viewer counter (written every minute by /home/rapcs/rapcs_viewers.py), only for our own rapcs snapshots
if (preg_match('#nav\.vyncke\.org/rapcs/snapshot-([^/?]+)\.jpe?g#', $webcam_uris[$cam], $snapshot_match)) {
?>
<p id="viewerCount" class="text-muted small" hidden></p>
<script>
  (function() {
    var camera = '<?=$snapshot_match[1]?>' ;
    var el = document.getElementById('viewerCount') ;
    function refreshViewers() {
      fetch('https://nav.vyncke.org/rapcs/viewers.json?_=' + Date.now(), {cache: 'no-store'})
        .then(function(r) { if (!r.ok) throw new Error(r.status); return r.json(); })
        .then(function(d) {
          var n = (d.snapshots && d.snapshots[camera]) || 0 ;
          el.textContent = 'Spectateur(s) de cette image durant la dernière minute : ' + n + ' (maximum aujourd\u2019hui, toutes images : ' + (d.max_today_snapshots || 0) +
            ', mis \u00e0 jour \u00e0 ' + new Date(d.updated_epoch * 1000).toLocaleTimeString('fr-BE') + ')' ;
          el.hidden = false ;
        })
        .catch(function() { el.hidden = true ; }) ; // counter unavailable: just hide it
    }
    refreshViewers() ;
    setInterval(refreshViewers, 15000) ;
  })() ;
</script>
<?php
}
?>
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
setInterval(refreshWebcam, 1000 * 4) ; // Refresh every 4 seconds
// Swipe to change to next webcam
document.addEventListener('swiped-left', function(e) {location.href='<?=$_SERVER['SCRIPT_NAME'] . '?cam=' . $previous_cam?>' }) ;
document.addEventListener('swiped-right', function(e) {location.href='<?=$_SERVER['SCRIPT_NAME'] . '?cam=' . $next_cam?>' }) ;

</script>
</div> <!-- container-fluid -->
</body>
</html>
