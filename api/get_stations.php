<?php
require_once '../config/db.php';

header('Content-Type: application/json');

$train_id = (int)($_GET['train_id'] ?? 0);
if (!$train_id) { echo json_encode([]); exit; }

$stmt = $pdo->prepare("
    SELECT s.id, s.name FROM stations s
    WHERE s.id IN (
        SELECT from_station_id FROM schedules WHERE train_id = ?
        UNION
        SELECT to_station_id   FROM schedules WHERE train_id = ?
    )
    ORDER BY (
        SELECT COALESCE(MIN(departure_time), '23:59:59')
        FROM schedules
        WHERE train_id = ? AND from_station_id = s.id
    ) ASC
");
$stmt->execute([$train_id, $train_id, $train_id]);
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
