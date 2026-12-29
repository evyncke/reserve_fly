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

require_once __DIR__ . '/dbi.php';
require_once __DIR__ . '/mobile_fleet_timeline_odoo.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

function pf_response(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') pf_response(405, ['error'=>'Lecture GET uniquement.']);
if (empty($userId)) pf_response(401, ['error'=>'Session expirée : reconnectez-vous à Spa-Aviation.']);
$financeAllowed = $userIsAdmin  || $userIsBoardMember || $userIsInstructor || $userIsMechanic;
if (!$financeAllowed) {
    journalise($userId, "E", "Accès refusé") ;
    pf_response(403, ['error'=>'Accès réservé aux responsables autorisés.']);
}
$yearRaw = $_GET['year'] ?? date('Y');
if (!is_string($yearRaw) || !preg_match('/^20[0-9]{2}$/D', $yearRaw)) pf_response(400,['error'=>'Exercice invalide.']);
$year = (int)$yearRaw;
if ($year < 2020 || $year > (int)date('Y')+5) pf_response(400,['error'=>'Exercice hors plage.']);
$mode = $_GET['mode'] ?? 'technical';
if (!in_array($mode, ['technical','finance'], true)) pf_response(400,['error'=>'Mode inconnu.']);

function pf_rows(mysqli $db, string $sql, string $types='', array $params=[]): array {
    $stmt=$db->prepare($sql);
    if (!$stmt) throw new RuntimeException('Préparation SQL impossible.');
    try {
        if ($types !== '' && !$stmt->bind_param($types,...$params)) throw new RuntimeException('Paramètres SQL invalides.');
        if (!$stmt->execute()) throw new RuntimeException('Lecture SQL impossible.');
        $res=$stmt->get_result();
        if (!$res) throw new RuntimeException('Résultat SQL inaccessible (mysqlnd requis).');
        return $res->fetch_all(MYSQLI_ASSOC);
    } finally { $stmt->close(); }
}
function pf_minutes($h,$m): ?int {
    if ($h === null || $m === null || !is_numeric($h) || !is_numeric($m)) return null;
    if ((float)$h != (int)$h || (float)$m != (int)$m || (int)$h < 0 || (int)$m < 0 || (int)$m >= 60) return null;
    return (int)$h*60+(int)$m;
}
function pf_hours($v): ?int {
    if ($v === null || $v === '' || !is_numeric($v) || (float)$v < 0) return null;
    return (int)round((float)$v*60);
}
function pf_day_rows(mysqli $db,string $table_logbook,string $table_planes,int $year): array {
    $from=sprintf('%04d-01-01',$year); $to=sprintf('%04d-01-01',$year+1);
    /* Même journée UTC et filtre l_start_hour que mobile_planelog.php.
     * Somme de l'index moteur, non durée bloc et non compteur de vol. */
    $delta='(60*(l.l_end_hour-l.l_start_hour)+l.l_end_minute-l.l_start_minute)';
    return pf_rows($db,"SELECT UPPER(p.id) AS avion, DATE(l.l_start) AS jour, COUNT(*) AS vols,
         SUM(CASE WHEN $delta >= 0 THEN $delta ELSE 0 END) AS minutes,
         SUM(CASE WHEN $delta < 0 OR $delta IS NULL THEN 1 ELSE 0 END) AS invalides
         FROM $table_logbook l JOIN $table_planes p ON p.id=l.l_plane
         WHERE p.ressource=0 AND p.actif<>0 AND UPPER(p.id)<>'OO-SPP'
         AND l.l_start>=? AND l.l_start<? AND l.l_start_hour<>0
         GROUP BY UPPER(p.id), DATE(l.l_start) ORDER BY jour,avion",'ss',[$from,$to]);
}
try {
    if ($mode === 'finance') { // Charges read from Odoo (slower, hence a separate call of the page)
        pf_response(200, pf_odoo_read($year));
    }
    $aircraft=pf_rows($mysqli_link,"SELECT UPPER(id) AS id, id AS native_id, compteur, compteur_vol, compteur_vol_valeur, type_entretien, entretien, cout
         FROM $table_planes WHERE ressource=0 AND actif<>0 AND UPPER(id)<>'OO-SPP' ORDER BY id");
    $fleet=[];
    foreach ($aircraft as $a) {
        $flight=(int)$a['compteur_vol']!==0;
        // Même choix de compteur et même périmètre que mobile_plane_planning.php.
        $h=$flight?'l_flight_end_hour':'l_end_hour'; $m=$flight?'l_flight_end_minute':'l_end_minute';
        $latest=pf_rows($mysqli_link,"SELECT l.$h AS h,l.$m AS m,l.l_end AS date_utc
            FROM $table_logbook l JOIN $table_bookings r ON l.l_booking=r.r_id
            JOIN $table_person p ON p.jom_id=IF(l.l_audit_who<=0,IF(l.l_instructor IS NULL,l.l_pilot,l.l_instructor),l.l_audit_who)
            WHERE l.l_plane=? AND r.r_cancel_date IS NULL AND l.l_booking IS NOT NULL AND l.l_end_hour>0
            ORDER BY l.l_end DESC,l.l_id DESC LIMIT 1",'s',[$a['native_id']]);
        $current=$latest?pf_minutes($latest[0]['h'],$latest[0]['m']):null;
        $limit=pf_hours($a['entretien']);
        if ($limit===0) $limit=null; // valeur non renseignée : ne jamais afficher 0h restantes
        $configured=pf_hours($flight?$a['compteur_vol_valeur']:$a['compteur']);
        $fleet[]=['id'=>$a['id'],'counter'=>$flight?'vol':'moteur','format'=>$a['id']==='OO-APV'?'decimal10':'hhmm',
            'type'=>db2web($a['type_entretien'] ?? '') ?? '',
            'pricePerHour'=>(is_numeric($a['cout']) && (float)$a['cout']>0)?round(60*(float)$a['cout'],2):null, // 'cout' is the rental price per minute
            'current'=>$current,'limit'=>$limit,'configured'=>$configured,
            'remaining'=>($current!==null && $limit!==null)?$limit-$current:null,
            'counterDate'=>$latest[0]['date_utc']??null];
    }
    $from=sprintf('%04d-01-01',$year);$to=sprintf('%04d-01-01',$year+1);
    $tz=new DateTimeZone('Europe/Brussels');
    $now=new DateTimeImmutable('now',$tz);$today=$now->format('Y-m-d');$todayUtc=$now->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d');
    /* Réservation locale, chevauchement de l'année même si elle commence avant.
     * Les réservations annulées ne constituent pas une immobilisation. */
    $bookings=pf_rows($mysqli_link,"SELECT b.r_id AS id,UPPER(p.id) AS avion,b.r_start AS debut,b.r_stop AS fin,b.r_comment AS commentaire
        FROM $table_bookings b JOIN $table_planes p ON p.id=b.r_plane
        WHERE p.ressource=0 AND p.actif<>0 AND UPPER(p.id)<>'OO-SPP'
        AND b.r_type=? AND b.r_cancel_date IS NULL AND b.r_start<? AND b.r_stop>?
        AND b.r_stop>b.r_start ORDER BY b.r_start,b.r_id",'iss',[BOOKING_MAINTENANCE,$to,$from]);
    foreach ($bookings as &$b) { $b['id']=(int)$b['id'];$b['commentaire']=db2web($b['commentaire']??'')??''; } unset($b);
    // Réservations échues sans entrée liée : indicateur de qualité, pas preuve de vol.
    $missingRows=pf_rows($mysqli_link,"SELECT UPPER(p.id) AS avion,DATE(b.r_start) AS jour,b.r_id,
            TRIM(CONCAT(COALESCE(pe.first_name,''),' ',COALESCE(pe.last_name,''))) AS booker
        FROM $table_bookings b JOIN $table_planes p ON p.id=b.r_plane
        LEFT JOIN $table_person pe ON pe.jom_id=b.r_pilot
        WHERE p.ressource=0 AND p.actif<>0 AND UPPER(p.id)<>'OO-SPP'
        AND b.r_cancel_date IS NULL AND b.r_type<>? AND b.r_start>=? AND b.r_start<? AND b.r_stop<?
        AND NOT EXISTS(SELECT 1 FROM $table_logbook l WHERE l.l_booking=b.r_id)
        ORDER BY b.r_start,b.r_id",'isss',[BOOKING_MAINTENANCE,$from,$to,$now->format('Y-m-d H:i:s')]);
    // One entry per aircraft and day, with the full names of the bookers
    $missingByDay=[];
    foreach ($missingRows as $r) {
        $key=$r['avion'].'|'.$r['jour'];
        if (!isset($missingByDay[$key])) $missingByDay[$key]=['avion'=>$r['avion'],'jour'=>$r['jour'],'nombre'=>0,'bookers'=>[]];
        $missingByDay[$key]['nombre']++;
        $name=db2web($r['booker'] ?? '') ?? '';
        $missingByDay[$key]['bookers'][]=$name!==''?$name:'(inconnu)';
    }
    $missing=array_values($missingByDay);
    $days=pf_day_rows($mysqli_link,$table_logbook,$table_planes,$year);
    $refYear=2026; $reference=$year===$refYear?$days:pf_day_rows($mysqli_link,$table_logbook,$table_planes,$refYear);
    $flux=array_fill(0,12,0);
    foreach ($reference as $r) $flux[(int)substr($r['jour'],5,2)-1]+=(int)$r['minutes'];
    pf_response(200,['year'=>$year,'today'=>$today,'todayUtc'=>$todayUtc,'fleet'=>$fleet,'days'=>$days,'bookings'=>$bookings,'missing'=>$missing,
        'fluxYear'=>$refYear,'flux'=>$flux,'financeAllowed'=>$financeAllowed]);
} catch (Throwable $e) {
    // Ne jamais renvoyer les paramètres SQL, identifiants Odoo ou détails internes au navigateur.
    error_log('Fleet timeline: '.$e->getMessage());
    pf_response(500,['error'=>'Lecture impossible. Consultez le journal PHP (responsable technique).']);
}
?>