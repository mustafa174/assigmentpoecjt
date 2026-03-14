<?php
/**
 * Manual move: change room or time_slot for a schedule entry.
 * Conflict check: no double-book for same room at same slot, no double-book for same faculty at same slot.
 */
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}
require_once __DIR__ . '/../config/db.php';

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$schedule_id = (int)($input['schedule_id'] ?? 0);
$new_room_id = !empty($input['room_id']) ? (int)$input['room_id'] : null;
$new_slot_id = !empty($input['time_slot_id']) ? (int)$input['time_slot_id'] : null;

if (!$schedule_id || (!$new_room_id && !$new_slot_id)) {
    echo json_encode(['success' => false, 'message' => 'Schedule ID and at least one of room_id or time_slot_id required']);
    exit;
}

$row = $conn->query("SELECT id, academic_session_id, faculty_id, room_id, time_slot_id FROM schedule WHERE id = $schedule_id")->fetch_assoc();
if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Schedule not found']);
    exit;
}

$room_id = $new_room_id !== null ? $new_room_id : (int)$row['room_id'];
$slot_id = $new_slot_id !== null ? $new_slot_id : (int)$row['time_slot_id'];
$session_id = (int)$row['academic_session_id'];
$faculty_id = (int)$row['faculty_id'];

// Conflict: same room + same slot (other than current row)
$stmt = $conn->prepare('SELECT id FROM schedule WHERE academic_session_id = ? AND room_id = ? AND time_slot_id = ? AND id != ?');
$stmt->bind_param('iiii', $session_id, $room_id, $slot_id, $schedule_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Conflict: Room already booked at this time.', 'conflict' => 'room']);
    exit;
}

// Conflict: same faculty + same slot (other than current row)
$stmt = $conn->prepare('SELECT id FROM schedule WHERE academic_session_id = ? AND faculty_id = ? AND time_slot_id = ? AND id != ?');
$stmt->bind_param('iiii', $session_id, $faculty_id, $slot_id, $schedule_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Conflict: Teacher already assigned at this time.', 'conflict' => 'faculty']);
    exit;
}

$stmt = $conn->prepare('UPDATE schedule SET room_id = ?, time_slot_id = ? WHERE id = ?');
$stmt->bind_param('iii', $room_id, $slot_id, $schedule_id);
if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Could not update schedule.']);
    exit;
}
echo json_encode(['success' => true, 'message' => 'Schedule updated.']);
