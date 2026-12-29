<?php
/*
   Copyright 2026 Bernard Penders (and ChatGPT) (and partly Eric Vyncke)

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

/** Base URL of the Odoo server (links to the documents and to the PDF attachments). */
function pf_odoo_url(): string
{
    global $odoo_host;
    return 'https://' . $odoo_host;
}

/** Odoo analytic account id => tail number, from $table_planes.odoo_analytic (active planes only). */
function pf_odoo_analytic_map(): array
{
    global $mysqli_link, $table_planes;
    $map = [];
    $result = mysqli_query($mysqli_link, "SELECT id, odoo_analytic FROM $table_planes
        WHERE ressource = 0 AND actif != 0 AND odoo_analytic IS NOT NULL AND odoo_analytic > 0 ORDER BY id");
    if (!$result) {
        throw new RuntimeException('Lecture des comptes analytiques des avions impossible.');
    }
    while ($row = mysqli_fetch_assoc($result)) {
        $map[(int) $row['odoo_analytic']] = strtoupper($row['id']);
    }
    if (!$map) {
        throw new RuntimeException('Aucun compte analytique Odoo configuré pour les avions.');
    }
    return $map;
}

function pf_odoo_client()
{
    global $odoo_host, $odoo_db, $odoo_username, $odoo_password; // Set by auth.php: not visible inside a function otherwise
    static $client = null;
    if ($client !== null) {
        return $client;
    }
    require_once __DIR__ . '/odoo.class.php';
    // La classe upstream active display_errors ; ne pas polluer la réponse JSON.
    ini_set('display_errors', '0');
    // 5e argument : exitOnError=false, afin de laisser l'API traiter l'erreur.
    $client = new OdooClient($odoo_host, $odoo_db, $odoo_username, $odoo_password, false);
    $client->debug = false;
    if (empty($client->uid)) {
        $client = null;
        throw new RuntimeException('Authentification Odoo impossible.');
    }
    return $client;
}

function pf_odoo_pages(string $model, array $domain, array $fields): array
{
    if (!in_array($model, ['account.move.line', 'account.move', 'ir.attachment'], true)) {
        throw new RuntimeException('Modèle Odoo interdit.');
    }
    $client = pf_odoo_client();
    $all = [];
    $offset = 0;
    for ($page = 0; $page < 100; $page++) {
        // SearchRead attend les arguments positionnels d'execute_kw : [domain].
        $rows = $client->SearchRead($model, [$domain], [
            'fields' => $fields,
            'limit' => 200,
            'offset' => $offset,
            'order' => 'id asc'
        ]);
        if (!is_array($rows) || !array_is_list($rows)) {
            throw new RuntimeException('Lecture Odoo impossible : ' . $model);
        }
        $all = array_merge($all, $rows);
        if (count($rows) < 200) {
            return $all;
        }
        $offset += count($rows);
    }
    throw new RuntimeException('Pagination Odoo incomplète.');
}

/** Répartition multi-plans : même avion reconnu une seule fois par clé. */
function pf_odoo_allocate($distribution, array $map): array
{
    $alloc = [];
    $amb = false;
    foreach ((array) ($distribution ?: []) as $key => $pct) {
        $aircraft = [];
        foreach (explode(',', (string) $key) as $id) {
            if (isset($map[trim($id)])) {
                $aircraft[] = $map[trim($id)];
            }
        }
        $aircraft = array_values(array_unique($aircraft));
        if (count($aircraft) > 1 || !is_numeric($pct) || (float) $pct < 0 || (float) $pct > 100) {
            $amb = true;
            continue;
        }
        if (count($aircraft) === 1) {
            $a = $aircraft[0];
            $alloc[$a] = max($alloc[$a] ?? 0, (float) $pct);
        }
    }
    $sum = array_sum($alloc);
    if ($amb || $sum > 100.001) {
        $amb = true;
        $alloc = [];
        $sum = 0;
    }
    return ['alloc' => $alloc, 'sum' => $sum, 'ambiguous' => $amb];
}

function pf_odoo_read(int $year): array
{
    $map = pf_odoo_analytic_map();

    // 600xxx => fuel (own column 'fuel' of the answer)
    // 603xxx => maintenance (main part of the answer)
    // 610xxx => 'misc' (Charges diverses), except the accounts 610100, 610101 and 610102 which are not read

    $domain = [
        '|',
        '|',
        ['account_id.code', '=like', '603%'],
        ['account_id.code', '=like', '600%'],
        '&',
        ['account_id.code', '=like', '610%'],
        ['account_id.code', 'not in', ['610100', '610101', '610102']],
        ['date', '>=', "$year-01-01"],
        ['date', '<=', "$year-12-31"],
        ['parent_state', '=', 'posted']
    ];
    $rows = pf_odoo_pages(
        'account.move.line',
        $domain,
        ['id', 'move_id', 'name', 'date', 'account_id', 'balance', 'analytic_distribution']
    );

    $ids = array_values(array_unique(array_map(fn($r) => (int) $r['move_id'][0], $rows)));
    $moves = [];
    $pdfs = [];
    $warnings = [];
    foreach (array_chunk($ids, 100) as $lot) {
        $lot_moves = pf_odoo_pages(
            'account.move',
            [['id', 'in', $lot]],
            ['id', 'name', 'ref', 'invoice_date', 'date', 'partner_id']
        );
        foreach ($lot_moves as $m) {
            $moves[$m['id']] = $m;
        }
        try {
            $attachments = pf_odoo_pages(
                'ir.attachment',
                [['res_model', '=', 'account.move'], ['res_id', 'in', $lot], ['mimetype', '=', 'application/pdf']],
                ['id', 'name', 'res_id']
            );
            foreach ($attachments as $p) {
                $pdfs[$p['res_id']][] = [
                    'name' => $p['name'],
                    'url' => pf_odoo_url() . '/web/content/' . (int) $p['id'] . '?download=true'
                ];
            }
        } catch (Throwable $e) {
            $warnings[] = 'Certaines pièces jointes ne sont pas accessibles.';
        }
    }

    // The account code is the first word of the account display name ("603000 Entretien ...")
    $maintenance = [];
    $fuel = [];
    $misc = [];
    foreach ($rows as $r) {
        if (!is_numeric($r['balance'])) {
            throw new RuntimeException('Solde Odoo invalide.');
        }
        $account = trim((string) ($r['account_id'][1] ?? ''));
        if (str_starts_with($account, '600')) {
            $fuel[] = $r;
        } elseif (str_starts_with($account, '610')) {
            $misc[] = $r;
        } else {
            $maintenance[] = $r;
        }
    }

    $result = pf_odoo_summarise($maintenance, $moves, $pdfs, $map);
    $result = [
        'year' => $year,
        'currency' => 'EUR',
        'scope' => 'Charges 603 (maintenance), 600 (fuel) et 610 hors 610100, 610101 et 610102 (charges diverses), solde comptable société configurée',
        'total' => $result['total'],
        'un' => $result['un'],
        'ambiguous' => $result['ambiguous'],
        'totals' => $result['totals'],
        'invoices' => $result['invoices'],
        'unassigned' => $result['unassigned'],
        'fuel' => pf_odoo_summarise($fuel, $moves, $pdfs, $map), // same structure, for the accounts 600
        'misc' => pf_odoo_summarise($misc, $moves, $pdfs, $map), // same structure, for the accounts 610 (but 610100, 610101 and 610102)
        'warnings' => array_values(array_unique($warnings))
    ];
    $result['ambiguous'] += $result['fuel']['ambiguous'] + $result['misc']['ambiguous'];
    return $result;
}

/** Totals, invoices and unassigned amounts of a set of account.move.line (one category of accounts). */
function pf_odoo_summarise(array $rows, array $moves, array $pdfs, array $map): array
{
    $total = 0.0;
    $un = 0.0;
    $ambigu = 0;
    $totals = [];
    $groups = [];
    $unrows = [];
    $accounts = []; // Names of the accounts really used by these lines
    foreach ($rows as $r) {
        if (!empty($r['account_id'][1])) {
            $accounts[$r['account_id'][1]] = true;
        }
        if (!is_numeric($r['balance'])) {
            throw new RuntimeException('Solde Odoo invalide.');
        }
        $balance = (float) $r['balance'];
        $total += $balance;
        $mid = (int) $r['move_id'][0];
        if (!isset($moves[$mid])) {
            throw new RuntimeException('Document Odoo manquant.');
        }
        $m = $moves[$mid];
        $url = pf_odoo_url() . '/web#id=' . $mid . '&model=account.move&view_type=form';
        $allocation = pf_odoo_allocate($r['analytic_distribution'], $map);
        $alloc = $allocation['alloc'];
        $sum = $allocation['sum'];
        if ($allocation['ambiguous']) {
            $ambigu++;
        }
        $remainder = $balance * (1 - $sum / 100);
        $un += $remainder;
        if (abs($remainder) > 0.000001) {
            $unrows[] = [
                'id' => $r['id'],
                'ref' => $m['name'],
                'name' => $r['name'],
                'date' => $r['date'],
                'amount' => $remainder,
                'url' => $url
            ];
        }
        foreach ($alloc as $a => $pct) {
            $amount = $balance * $pct / 100;
            $totals[$a] = ($totals[$a] ?? 0) + $amount;
            $key = $a . '|' . $mid;
            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'id' => $mid,
                    'avion' => $a,
                    'date' => $m['invoice_date'] ?: $m['date'],
                    'dateComptable' => $m['date'],
                    'ref' => $m['ref'] ?: $m['name'],
                    'document' => $m['name'],
                    'supplier' => $m['partner_id'] ? $m['partner_id'][1] : 'Non renseigné',
                    'amount' => 0,
                    'lines' => [],
                    'url' => $url,
                    'pdfs' => $pdfs[$mid] ?? []
                ];
            }
            $groups[$key]['amount'] += $amount;
            $groups[$key]['lines'][] = ['name' => $r['name'], 'account' => $r['account_id'][1] ?? '', 'amount' => $amount];
        }
    }

    return [
        'total' => $total,
        'un' => $un,
        'ambiguous' => $ambigu,
        'totals' => (object) $totals,
        'invoices' => array_values($groups),
        'unassigned' => $unrows,
        'accounts' => array_keys($accounts)
    ];
}
