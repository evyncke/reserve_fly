<?php
/*
   Copyright 2024-2026 Eric Vyncke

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

require_once "dbi.php" ;

// Needs to be done before anything is sent...
if (isset($_REQUEST['invoice']) and $_REQUEST['invoice'] == 'delay') {
    $minutes = ($membership_year == date('Y')) ? 5 : 24*60 ; // 5 minutes if for this year else 24 hours
    setcookie('membership', 'ignore', time() + ($minutes * 60), "/"); 
    // Is there a call back URL ? 
    // Also clean it a bit... to avoid a // in the redirection URL
    $cb = (isset($_REQUEST['cb'])) ? urldecode($_REQUEST['cb']) : 'mobile_welcome.php' ;
    if (str_starts_with($cb, '/'))
        $cb = substr($cb, 1) ;
    header("Location: https://" . SITE_HOST . "/$cb", TRUE, 307) ; 
    journalise($userId, "I", "Membership reminder delayed by $minutes minutes") ;
    exit ;
}

if (isset($_REQUEST['radioMember']) and $_REQUEST['radioMember'] == 'quit') {
    // Ugly handling as bookkeepers wanted to have a 3 choice radio control...
    setcookie('membership', 'ignore', time() + (365 * 24 * 60 * 60), "/"); 
}

MustBeLoggedIn() ;

require_once 'mobile_header5.php' ;
?>
<div class="container-fluid">
<h2>Cotisation pour l'année <?=$membership_year?></h2>
<?php
//
// ACTIONS TO BE TAKEN
//
if (isset($_REQUEST['invoice']) and $_REQUEST['invoice'] == 'pay' and isset($_REQUEST['radioMember']) and !$row_fee) { // $row_fee != NULL in dbi.php iff invoice already created
    $result = mysqli_query($mysqli_link, "SELECT * FROM $table_person WHERE jom_id=$userId")
        or journalise($userId, "F", "Cannot retrieve member information: " . mysqli_error($mysqli_link)) ;
    $row = mysqli_fetch_array($result) or journalise($userId, "F", "User not found") ;
    $userFirstName = db2web($row['first_name']) ;
    $userLastName = db2web($row['last_name']) ;
    //
    // ACTION: Leaving member via a radio check box...
    //
    if ($_REQUEST['radioMember'] == 'quit') {
        journalise($userId, "I", "Ne veut pas renouveler sa cotisation") ;
        $smpt_headers[] = 'MIME-Version: 1.0';
        $smpt_headers[] = 'Content-type: text/html; charset=utf-8';
        journalise($userId, "I", "Email envoye aux comptables au sujet de la démission") ;
        smtp_mail('info@spa-aviation.be,ca@spa-aviation.be', "Membre $userLastName #$userId démissionaire", 
            "Ce membre ($userFirstName $userLastName) a indiqué vouloir quitter notre club. Veuillez lui rembourser son solde.",
            implode("\r\n", $smpt_headers)) ;
 ?>
<p>Vous avez fait le choix de ne plus être membre du Royal Aero Para Club de
Spa ASBL.</p>
<p>Vous allez recevoir un email confirmant votre résiliation et notre
service comptable effectuera le paiement du solde sur votre compte.</p>
<p>Encore merci pour ces années passées parmi nous, et nous vous
souhaitons plein de succès dans vos projets à venir.</p>
<p>Bien cordialement.</p>
<?php
        exit ;
    } // Quitting member
    //
    // ACTION: generate an invoice
    //
    // Let create an invoice and display a confirmation message then redirect to original page via the call back
    if (date('Y') != $membership_year) { // Renewing before the actual year (e.g., in December)
        $invoice_date = date("Y-01-01", strtotime("+ 1 year")) ;
        $invoice_date_due = $invoice_date ; // no differed due date
    } else {
        $invoice_date = date("Y-m-d") ;
        $invoice_date_due = date("Y-m-d", strtotime("$invoice_date +1 week")) ;
    }
    require_once 'odoo.class.php' ;
    $odooClient = new OdooClient($odoo_host, $odoo_db, $odoo_username, $odoo_password) ;
    $invoice_lines = array() ;
    $invoice_lines[] = array(0, 0,
        array(
            'name' => "Cotisation club pour l'année $membership_year",
            'product_id' => $non_nav_membership_product, 
            'quantity' => 1,
            'price_unit' => $non_nav_membership_price,
            'analytic_distribution' => array($membership_analytic_account => 100)
    )) ;
    $membership_price = $non_nav_membership_price ;
    // Check whether student/pilot for membership dues
    if (isset($_REQUEST['radioMember']) and $_REQUEST['radioMember'] == 'flyingMember') {
        $invoice_lines[] = array(0, 0,
            array(
                'name' => "Cotisation membre naviguant pour l'année $membership_year",
                'product_id' => $nav_membership_product, 
                'quantity' => 1,
                'price_unit' => $nav_membership_price,
                'analytic_distribution' => array($membership_analytic_account => 100)
            )) ;
            $membership_price += $nav_membership_price ;
    }
    $params =  array(array('partner_id' => intval($row['odoo_id']), // Must be of INT type else Odoo does not accept
                    'ref' => 'Cotisation club '.$membership_year,
                    'move_type' => 'out_invoice',
                    'invoice_date' => $invoice_date,
                    'invoice_date_due' => $invoice_date_due,
                    'invoice_origin' => 'Formulaire web ' . date("Y-m-d"),
                    'invoice_line_ids' => $invoice_lines)) ;
    $result = $odooClient->Create('account.move', $params) ;
    journalise($userId, "I", "Membership invoice created for odoo#$row[odoo_id]: $membership_price EUR, invoice_id: $result[0]") ;
    mysqli_query($mysqli_link, "INSERT INTO $table_membership_fees(bkf_user, bkf_year, bkf_amount, bkf_invoice_id, bkf_invoice_date)
        VALUES($userId, '$membership_year', $membership_price, $result[0], '$invoice_date')")
        or journalise($userId, "F", "Cannot insert into $table_membership_fees: " . mysqli_error($mysqli_link)) ;
    $reference = $result[0] ;
    $modulo = substr('00' . ($reference % 97), -2) ;
    $reference = substr('000000000000' . $reference . $modulo, -12) ;
// No need to use the +++ as it needs to be RF Creditor Reference (norme ISO 11649), just 12 figures
//    $reference = '+++' . substr($reference, 0, 3) . '/' . substr($reference, 3, 4) . '/' . substr($reference, 7, 5) . '+++' ;
    $amount = number_format($membership_price, 2, '.', '') ;
    // Display confirmation and continue to the callback
?>
<p>Merci pour votre inscription pour <?=$membership_year?>, vous allez recevoir rapidement une facture par email.
Vous pouvez prépayer cette facture via le QR-code ci-dessous ou via un virement vers le compte <?=$iban?> avec la 
communication structurée <?=$reference?>.</p>
  <!--img width="200" height="200" src="qr-code.php?chs=200x200&chl=<?=urlencode("BCD\n001\n1\nSCT\n$bic\n$bank_account_name\n$iban\nEUR$amount\n\n$reference\nCotisation $membership_year $userLastName\n")?>"-->
  <img width="200" height="200" src="qr-code.php?chs=200x200&chl=<?=urlencode("BCD\n002\n1\nSCT\n$bic\n$bank_account_name\n$iban\nEUR$amount\n\n$reference\n\n\n")?>">
<p>Le club vous remercie pour votre fidélité, il faut quelques heures pour que votre paiement soit pris en compte.</p>
<a href="<?=$_REQUEST['cb'] ?? 'mobile_welcome.php' ?>"><button type="button" class="btn btn-primary">Continuer vers le site</button></a>
<?php
    exit ;
}
//
// NO ACTION but already invoiced
//
    if ($row_fee) {
        journalise($userId, "I", "Affichage cotisation alors que facture déjà générée") ;
?>
    <p>Vous avez déjà fait votre choix et une facture a été générée le <?=$row_fee['bkf_invoice_date']?> pour un montant de <?=$row_fee['bkf_amount']?> &euro;.</p>
<?php
        if ($row_fee['bkf_payment_date'] != '')
            print("<p>Votre paiement a été reçu le $row_fee[bkf_payment_date]. Merci beaucoup.</p>") ;
    } else { // existing invoice $row_fee == NULL
//
// NO ACTION: show the form
//
// Prepare the radio button state...
$fullMembershipState = '' ;
$membershipState = '' ;
if ($userIsInstructor or $userIsStudent or $userIsPilot) 
    $fullMembershipState = ' checked' ;
else
    $membershipState = ' checked' ;
?>
<p>Il est temps de renouveler votre cotisation au sein de notre club, sinon à partir du 1 janvier <?=$membership_year?>, il vous sera impossible de voler
avec un de nos avions. Veuillez choisir une des trois options possibles ci-dessous:</p>
<form action="<?=$_SERVER['SCRIPT_NAME']?>">
<!-- Ugly handling as bookkeepers wanted to have a 3 choice radio control... rather than a quit button -->
<div class="form-check">
  <input class="form-check-input" type="radio" name="radioMember" value="groundMember" id="radioMemberId"<?=$membershipState?>>
  <label class="form-check-label" for="radioMemberId">
    Membre non-naviguant (<?=$non_nav_membership_price?> €)
  </label>
</div>
<div class="form-check">
  <input class="form-check-input" type="radio" name="radioMember" value="flyingMember" id="radioFullMemberId"<?=$fullMembershipState?>>
  <label class="form-check-label" for="radioFullMemberId">
    Membre naviguant (élèves et pilotes) (<?=$non_nav_membership_price?> € + <?=$nav_membership_price?> €)
  </label>
</div>
<div class="form-check">
  <input class="form-check-input" type="radio" name="radioMember" value="quit" id="radioNoMemberId">
  <label class="form-check-label" for="radioNoMemberId">
    Je ne désire plus être membre (le solde de votre compte sera remboursé par notre service comptable)
  </label>
</div>
<input type="hidden" name="cb" value="<?=$_REQUEST['cb'] ?? 'mobile_welcome.php'?>">
<br/>
<button type="submit" class="btn btn-primary" name="invoice" value="pay">Confirmer votre choix</button>
<?php
if ($membership_year == date('Y')) {
?>
<button type="submit" class="btn btn-secondary" name="invoice" value="delay">Ignorer pendant 5 minutes/button>
<?php
} else {  
?>
<button type="submit" class="btn btn-secondary" name="invoice" value="delay">Ignorer pendant un jour</button>
<?php
} 
} // end of no existing invoice
?>
</form>
</div><!-- container-fluid-->
</body>
</html>