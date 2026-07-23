<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$train_id = (int)($_GET['train_id'] ?? 0);
$from_id  = (int)($_GET['from_id']  ?? 0);
$to_id    = (int)($_GET['to_id']    ?? 0);

if (!$train_id || !$from_id || !$to_id || $from_id === $to_id) {
    echo json_encode(['error' => 'Invalid train or stations.']);
    exit;
}

// 1. Find start segment
$s1 = $pdo->prepare(
    "SELECT sc.*, tr.name as train_name, tr.train_number
     FROM schedules sc
     JOIN trains tr ON tr.id = sc.train_id AND tr.status = 'active'
     WHERE sc.train_id = ? AND sc.from_station_id = ?
       AND sc.status NOT IN ('cancelled','arrived')
     ORDER BY sc.departure_time LIMIT 1"
);
$s1->execute([$train_id, $from_id]);
$start_sch = $s1->fetch();

if (!$start_sch) {
    echo json_encode(['error' => 'No schedules found starting from this station for the selected train.']);
    exit;
}

// 2. Find end segment
$s2 = $pdo->prepare(
    "SELECT * FROM schedules
     WHERE train_id = ? AND to_station_id = ?
       AND departure_time >= ?
       AND status NOT IN ('cancelled','arrived')
     ORDER BY departure_time LIMIT 1"
);
$s2->execute([$train_id, $to_id, $start_sch['departure_time']]);
$end_sch = $s2->fetch();

if (!$end_sch) {
    echo json_encode(['error' => 'No matching route found to the destination station.']);
    exit;
}

// 3. Aggregate segments
$s3 = $pdo->prepare(
    "SELECT sc.*
     FROM schedules sc
     WHERE sc.train_id = ?
       AND sc.departure_time >= ? AND sc.departure_time <= ?
     ORDER BY sc.departure_time"
);
$s3->execute([$train_id, $start_sch['departure_time'], $end_sch['departure_time']]);
$segments = $s3->fetchAll();

if (!$segments) {
    echo json_encode(['error' => 'Unable to calculate journey details.']);
    exit;
}

$total_price   = array_sum(array_column($segments, 'price'));
$statuses      = array_column($segments, 'status');
$max_delay     = max(array_column($segments, 'delay_minutes'));
$journey_status = in_array('delayed', $statuses) ? 'delayed'
                : (in_array('cancelled', $statuses) ? 'cancelled'
                : $start_sch['status']);

// Retrieve delay reasons
$delay_reasons = array_filter(array_column($segments, 'delay_reason'));
$delay_reason = !empty($delay_reasons) ? implode(', ', array_unique($delay_reasons)) : '';

// Station names
$stn = $pdo->prepare("SELECT name FROM stations WHERE id = ?");
$stn->execute([$from_id]); $from_name = $stn->fetchColumn();
$stn->execute([$to_id]);   $to_name   = $stn->fetchColumn();

$response = [
    'train_name'     => $start_sch['train_name'],
    'train_number'   => $start_sch['train_number'],
    'from_station'   => $from_name,
    'to_station'     => $to_name,
    'departure_time' => format_time($start_sch['departure_time']),
    'arrival_time'   => format_time($end_sch['arrival_time']),
    'total_price'    => (float)$total_price,
    'status'         => $journey_status,
    'status_badge'   => status_badge($journey_status),
    'delay_minutes'  => (int)$max_delay,
    'delay_reason'   => $delay_reason,
    'segment_count'  => count($segments),
];

echo json_encode($response);
