<?php
/*
   Copyright 2013-2027 Eric Vyncke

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

require_once "dbi.php" ;
MustBeLoggedIn() ;
$header_postamble = '<script src="https://cdn.jsdelivr.net/npm/hls.js@latest"></script>' ;
require_once 'mobile_header5.php' ;
if (isset($_REQUEST['webcam']))
  $webcam = '-' . $_REQUEST['webcam'] ;
else // Use the default
  $webcam = '-apron' ;
$santa_sleigh = (date('m-d') == '12-25') ; // On Christmas day, Santa Claus' sledge is overlaid on the single video
// Fireworks overlay (apron camera only) from 31 December 17:00 to 2 January 03:00 (server time), or always for the test user 62
$now_md_hi = date('m-d H:i') ;
$fireworks = ($webcam == '-apron' and ($now_md_hi >= '12-31 17:00' or $now_md_hi < '01-02 03:00')) ;
if ($userId != 62) journalise($userId, "D", "Start of live streaming #$webcam") ;
?> 
<div class="container-fluid">
<h2 style="display: none;">Live Webcam<?=$webcam?></h2>
<?php
if ($webcam == '-both') {
?>
<div class="row">
  <div class="col-lg-6 col-sm-12">
    <video id="hls-video-1" controls autoplay width="100%"></video>
  </div>
  <div class="col-lg-6 col-sm-12">
    <video id="hls-video-2" controls autoplay width="100%"></video>
  </div>
</div>  
<script>
  // CMCD (CTA-5004): one session id per page view, sent as a CMCD= query argument on every playlist/segment request
  var cmcdSid = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) { var r = Math.random() * 16 | 0; return (c == 'x' ? r : (r & 3 | 8)).toString(16); });
  if (Hls.isSupported()) {
    var video1 = document.getElementById('hls-video-1');
    var video2 = document.getElementById('hls-video-2');
    var hls1 = new Hls({cmcd: {sessionId: cmcdSid, contentId: 'apron', useHeaders: false}});
    var hls2 = new Hls({cmcd: {sessionId: cmcdSid, contentId: 'hangars', useHeaders: false}});
    hls1.loadSource('https://nav.vyncke.org/rapcs/stream-apron.m3u8?nhls=<?=$userId?>');
    hls2.loadSource('https://nav.vyncke.org/rapcs/stream-hangars.m3u8?nhls=<?=$userId?>');
    hls1.attachMedia(video1);
    hls2.attachMedia(video2);
  } else if (video1.canPlayType('application/vnd.apple.mpegurl')) {
    // Fallback pour Safari
    video1.src = 'https://nav.vyncke.org/rapcs/stream-apron.m3u8?nhls=<?=$userId?>';
    video2.src = 'https://nav.vyncke.org/rapcs/stream-hangars.m3u8?nhls=<?=$userId?>';
  } else {
    alert("Ce navigateur ne supporte pas HLS");
  }
</script>
<?php
} elseif ($webcam == '-sowaer') {
?>
<iframe src="https://g0.ipcamlive.com/player/player.php?alias=camebspairside&autoplay=1&mute=1&disableautofullscreen=1&disablezoombutton=p;disableframecapture=1&disabletimelapseplayer=1&disablestorageplayer=1&disabledownloadbutton=1&disableplaybackspeedbutton=1&disablenavigation=1&disableuserpause=1" 
  width="640px" height="360px" frameborder="0" allowfullscreen="allowfullscreen"></iframe>
  <p>Courtesy of SOWAER and Spa/EBSP airfield (hosted by ipcamlive.com.)</p>
<?php
} else {
?>
<div class="position-relative d-inline-block overflow-hidden">
<video id="hls-video" class="d-block" controls autoplay width="1280" height="720"></video>
<?php
if ($santa_sleigh) { // 20% of the video width, near the top, flying across the video; clicks go through to the player
?>
<style>
/* The sledge crosses the video from left to right (clipped by the borders of the wrapper, overflow-hidden), then re-appears on the left */
@keyframes santa-fly {
  from { left: -20%; }
  to { left: 100%; }
}
/* ... while going slightly up and down, one full cycle per second */
@keyframes santa-bob {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-.5rem); }
}
#santaSleigh { animation: santa-fly 15s linear infinite, santa-bob 1s ease-in-out infinite; }
@media (prefers-reduced-motion: reduce) { #santaSleigh { animation: none; left: 40%; } }
</style>
<img src="images/santa_sleigh_c172.png" id="santaSleigh" alt="Père Noël et son traîneau" class="position-absolute" style="width: 25%; top: 1rem; pointer-events: none;">
<?php
}
if ($fireworks) { // top right corner of the video; clicks go through to the player
?>
<img src="images/fireworks.gif" alt="Feux d'artifice" class="position-absolute top-0 end-0" style="width: 30%; pointer-events: none;">
<?php
}
?>
</div>
<script>
  // CMCD (CTA-5004): one session id per page view, sent as a CMCD= query argument on every playlist/segment request
  var cmcdSid = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) { var r = Math.random() * 16 | 0; return (c == 'x' ? r : (r & 3 | 8)).toString(16); });
  if (Hls.isSupported()) {
    var video = document.getElementById('hls-video');
    var hls = new Hls({cmcd: {sessionId: cmcdSid, contentId: '<?=trim($webcam, '-')?>', useHeaders: false}});
    hls.loadSource('https://nav.vyncke.org/rapcs/stream<?=$webcam?>.m3u8?nhls=<?=$userId?>');
    hls.attachMedia(video);
  } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
    // Fallback pour Safari
    video.src = 'https://nav.vyncke.org/rapcs/stream<?=$webcam?>.m3u8?nhls=<?=$userId?>';
  } else {
    alert("Ce navigateur ne supporte pas HLS");
  }
</script>
<?php
}
if ($webcam != '-sowaer') { // Viewer counter written every minute by /home/rapcs/rapcs_viewers.py, refreshed here every 15 seconds
?>
<p id="viewerCount" class="text-muted small mt-2" hidden></p>
<script>
  (function() {
    var stream = <?= ($webcam == '-both') ? 'null' : "'stream" . $webcam . "'" ?>; // null = total of all streams
    var el = document.getElementById('viewerCount');
    function refreshViewers() {
      fetch('https://nav.vyncke.org/rapcs/viewers.json?_=' + Date.now(), {cache: 'no-store'})
        .then(function(r) { if (!r.ok) throw new Error(r.status); return r.json(); })
        .then(function(d) {
          var n = (stream === null) ? d.viewers : ((d.streams && d.streams[stream]) || 0);
          el.textContent = 'Spectateur(s) en ce moment : ' + n + ' (maximum aujourd\u2019hui : ' + d.max_today +
            ', mis \u00e0 jour \u00e0 ' + new Date(d.updated_epoch * 1000).toLocaleTimeString('fr-BE') + ')';
          el.hidden = false;
        })
        .catch(function() { el.hidden = true; }); // counter unavailable: just hide it
    }
    refreshViewers();
    setInterval(refreshViewers, 15000);
  })();
</script>
<?php
}
?>
</div> <!-- container-->
</body>
</html>