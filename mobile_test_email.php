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
MustBeLoggedIn() ;

if (!$userIsAdmin) {
  journalise($userId, "F", "Not authorized") ;
  exit ;
}

require_once 'mobile_header5.php' ;

if (isset($_GET['test'])) {
//    $smtp_info['host']  = 'ks2.vyncke.org' ; //  ks2.vyncke.org.		5	IN	A	94.23.9.178 2001:41d0:2:ab2::1
//    $smtp_info['host']  = 'vyncke.org' ; //  vyncke.org.		5	IN	A	178.32.222.162 2001:41d0:8:e1a2::1
    $smtp_info['debug'] = true ;
    $to = $_GET['to'] ;
    $from = $_GET['from'] ;
    $subject = $_GET['subject'] ;
    $body = $_GET['body'] ;
    journalise($userId, 'D', "Test page called with from=$from, to=$to, subject=$subject") ;

    $headers = "From: $from\r\nTo: $to\r\nReply-To: evyncke@cisco.com\r\n";
    $headers .= "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n" ;
    echo '<div class="container-fluid"><pre class="bg-body-secondary border rounded p-3 small">' ;
    ob_start() ; // The SMTP debug output contains <...> that the browser would swallow as HTML tags
    $sent = smtp_mail($to, $subject, $body, $headers) ;
    echo htmlspecialchars(ob_get_clean()) ;
    echo '</pre>' ;
    if ($sent) {
        echo '<div class="alert alert-success" role="status">Email sent to ' . htmlspecialchars($to, ENT_QUOTES) . '</div></div>' ;
        journalise($userId, 'D', "Test email sent") ;
    } else {
        echo '<div class="alert alert-danger" role="alert">Error: the email to ' . htmlspecialchars($to, ENT_QUOTES) . ' could not be sent, see the journal and the debug output above.</div></div>' ;
        journalise($userId, 'E', "Test email to $to failed") ;
    }
}
?>
<div class="container-fluid">
<h2>Test Email Messaging</h2>
<form method="get" action="<?php echo htmlspecialchars($_SERVER['SCRIPT_NAME'], ENT_QUOTES) ; ?>" class="row g-3" style="max-width: 800px;">
  <div class="col-12">
    <label for="id_from" class="form-label">From</label>
    <input type="text" class="form-control" id="id_from" name="from" value="no-reply@spa-aviation.be">
  </div>
  <div class="col-12">
    <label for="id_to" class="form-label">To</label>
    <input type="text" class="form-control" id="id_to" name="to">
  </div>
  <div class="col-12">
    <label for="id_subject" class="form-label">Subject</label>
    <input type="text" class="form-control" id="id_subject" name="subject">
  </div>
  <div class="col-12">
    <label for="id_body" class="form-label">Body</label>
    <textarea class="form-control" id="id_body" name="body" rows="10"></textarea>
  </div>
  <div class="col-12">
    <button type="submit" class="btn btn-primary" name="test" value="1"><i class="bi bi-send"></i> Run tests</button>
  </div>
</form>
</div><!-- container -->
</body>
</html>