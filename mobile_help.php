<?php
/*
   Copyright 2025-2026 Eric Vyncke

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

require_once "dbi.php" ;
require_once 'mobile_header5.php' ;
require_once 'Parsedown.php' ;
if (isset($_REQUEST['topic']) and $_REQUEST['topic'] != '') {
    $topic = $_REQUEST['topic'] ;
    // Disallow directory traversal and only allow safe characters
    if (!preg_match('/^[a-zA-Z0-9._-]+$/', $topic) or // only safe chars
            strpos($topic, '..') !== false or            // no directory traversal
            strpos($topic, '/') !== false)                // no slashes
        journalise($userId, "F", "Invalid help topic: " . htmlspecialchars($topic, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ;
} else 
    $topic = 'main' ;

if ($userId != 62) journalise($userId, "I", "Help topic: " . htmlspecialchars($topic, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . 
    ", referer: " . htmlspecialchars($referer_name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ;
// TODO use referer to get to specific help page if the relevant help/*.md exists and no topic is specified
?>
<div class="container">
<div class="row">
<div class="col-12">
<?php
// Help files are trusted repository content that may contain raw HTML (Bootstrap icons): Parsedown safe mode must stay off
$Parsedown = new Parsedown();
$helpFile = __DIR__ . "/help/$topic.md" ;
$text = is_file($helpFile) ? file_get_contents($helpFile) : false ;
if ($text === false)
    journalise($userId, "F", "Cannot read help file help/$topic.md") ;
echo $Parsedown->text($text) ;
?>
</div><!-- col -->
</div><!-- row -->
</div><!-- container -->
<h5 class="text-center text-muted">(<?= cleanHTML(SITE_HOST) ?>)</h5>
</body>
</html>