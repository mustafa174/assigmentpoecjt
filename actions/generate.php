<?php
/**
 * Automatic timetable generation with conflict checks.
 * - No teacher in two rooms at the same time.
 * - No room double-booked.
 * Target: 100 courses, 50 instructors in under 30 seconds.
 */
session_start();
header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/api_response.php';

$rawInput = file_get_contents('php://input');
$input = $rawInput ? (json_decode($rawInput, true) ?? []) : ($_POST ?? []);
$session_id = (int)($input['academic_session_id'] ?? 0);
$semester = (int)($input['semester'] ?? 1);
$section = trim($input['section'] ?? 'A');
$clear_first = !empty($input['clear_first']);

if (!$session_id) {
    echo json_encode(['success' => false, 'message' => 'Academic session required']);
    exit;
}

$start = microtime(true);

// Optional: clear existing schedule for this session + semester + section
if ($clear_first) {
    $del = $conn->prepare('DELETE FROM schedule WHERE academic_session_id = ? AND semester = ? AND section = ?');
    $del->bind_param('iis', $session_id, $semester, $section);
    $del->execute();
}

// Fetch data: optionally only the courses the admin selected
$course_ids_input = $input['course_ids'] ?? null;
$courses = [];
if (!empty($course_ids_input) && is_array($course_ids_input)) {
    $ids = array_map('intval', array_filter($course_ids_input));
    if (!empty($ids)) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt_c = $conn->prepare("SELECT id, code, name, semester, sessions_per_week FROM course WHERE is_active = 1 AND semester = ? AND id IN ($placeholders) ORDER BY id");
        $bind = array_merge([$semester], $ids);
        $types = str_repeat('i', count($bind));
        $stmt_c->bind_param($types, ...$bind);
        $stmt_c->execute();
        $res_c = $stmt_c->get_result();
        while ($r = $res_c->fetch_assoc()) $courses[] = $r;
    }
}
if (empty($courses)) {
    $res = $conn->query("SELECT id, code, name, semester, sessions_per_week FROM course WHERE is_active = 1 AND semester = " . (int)$semester . " ORDER BY id");
    while ($r = $res->fetch_assoc()) $courses[] = $r;
}

if (empty($courses)) {
    echo json_encode(['success' => false, 'message' => "No courses found for semester $semester. Add courses (Admin → Courses) or select courses above and try again."]);
    exit;
}

$slots = [];
$res = $conn->query('SELECT id, day_of_week, start_time FROM time_slot ORDER BY day_of_week, start_time');
while ($r = $res->fetch_assoc()) $slots[] = $r;

if (empty($slots)) {
    echo json_encode(['success' => false, 'message' => 'No time slots found. Run install.php or refresh_db to create time slots.']);
    exit;
}

$rooms = [];
$res = $conn->query('SELECT id, room_number FROM room WHERE is_active = 1 ORDER BY id');
while ($r = $res->fetch_assoc()) $rooms[] = $r;

if (empty($rooms)) {
    echo json_encode(['success' => false, 'message' => 'No rooms found. Add rooms (Admin → Rooms) or run RUN_SEEDS.bat.']);
    exit;
}

$faculty = [];
$res = $conn->query('SELECT id, full_name FROM faculty WHERE is_active = 1 ORDER BY id');
while ($r = $res->fetch_assoc()) $faculty[] = $r;

if (empty($faculty)) {
    echo json_encode(['success' => false, 'message' => 'No faculty found. Add faculty (Admin → Faculty) or run RUN_SEEDS.bat.']);
    exit;
}

// course_id -> [faculty_id, ...]
$course_faculty = [];
$res = $conn->query('SELECT course_id, faculty_id FROM course_faculty');
while ($r = $res->fetch_assoc()) {
    $course_faculty[$r['course_id']][] = $r['faculty_id'];
}
// If no course_faculty assigned, allow any faculty to teach any course
if (empty($course_faculty)) {
    $fids = array_column($faculty, 'id');
    foreach ($courses as $c) { $course_faculty[$c['id']] = $fids; }
}

// Track conflicts: unique keys are (session, room, slot) and (session, faculty, slot) — load ALL rows for this session
$faculty_used = []; // slot_id -> [faculty_id, ...]
$room_used = [];   // slot_id -> [room_id, ...]
$ex = $conn->prepare('SELECT time_slot_id, faculty_id, room_id FROM schedule WHERE academic_session_id = ?');
$ex->bind_param('i', $session_id);
$ex->execute();
$resEx = $ex->get_result();
while ($e = $resEx->fetch_assoc()) {
    $tid = (int)$e['time_slot_id'];
    if (!isset($faculty_used[$tid])) $faculty_used[$tid] = [];
    if (!isset($room_used[$tid])) $room_used[$tid] = [];
    $faculty_used[$tid][] = (int)$e['faculty_id'];
    $room_used[$tid][] = (int)$e['room_id'];
}

// How many slots each course still needs
$needed = [];
foreach ($courses as $c) $needed[$c['id']] = (int)$c['sessions_per_week'];

$inserted = 0;
$stmt = $conn->prepare('INSERT INTO schedule (academic_session_id, course_id, faculty_id, room_id, time_slot_id, semester, section) VALUES (?, ?, ?, ?, ?, ?, ?)');
if (!$stmt) {
    api_error('Database prepare failed: ' . $conn->error);
}

foreach ($slots as $slot) {
    $sid = (int)$slot['id'];
    foreach ($courses as $c) {
        if (($needed[$c['id']] ?? 0) <= 0) continue;
        $fids = $course_faculty[$c['id']] ?? [];
        if (empty($fids)) continue;
        shuffle($fids); // vary assignment
        $placed = false;
        foreach ($fids as $fid) {
            $fid = (int)$fid;
            if (!empty($faculty_used[$sid]) && in_array($fid, $faculty_used[$sid], true)) continue; // teacher conflict
            foreach ($rooms as $room) {
                $rid = (int)$room['id'];
                if (!empty($room_used[$sid]) && in_array($rid, $room_used[$sid], true)) continue; // room conflict
                $stmt->bind_param('iiiiiss', $session_id, $c['id'], $fid, $rid, $sid, $semester, $section);
                if ($stmt->execute()) {
                    if (!isset($faculty_used[$sid])) $faculty_used[$sid] = [];
                    if (!isset($room_used[$sid])) $room_used[$sid] = [];
                    $faculty_used[$sid][] = $fid;
                    $room_used[$sid][] = $rid;
                    $needed[$c['id']]--;
                    $inserted++;
                    $placed = true;
                    break;
                }
            }
            if ($placed) break;
        }
    }
}

$elapsed = round(microtime(true) - $start, 2);
echo json_encode([
    'success' => true,
    'inserted' => $inserted,
    'elapsed_seconds' => $elapsed,
    'message' => "Generated $inserted slots in {$elapsed}s."
]);
