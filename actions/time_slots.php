<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
if (!isset($_SESSION['role'])) {
    echo json_encode(['success' => false]);
    exit;
}
$res = $conn->query('SELECT id, day_of_week, start_time, end_time, slot_label FROM time_slot ORDER BY day_of_week, start_time');
$rows = [];
while ($r = $res->fetch_assoc()) $rows[] = $r;
echo json_encode($rows);
