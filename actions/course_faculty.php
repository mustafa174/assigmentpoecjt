<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

require_once __DIR__ . '/../config/api_response.php';

if ($method === 'GET') {
    $course_id = (int)($_GET['course_id'] ?? 0);
    if (!$course_id) api_error('Course required.');
    $res = $conn->query("SELECT f.id, f.full_name, f.email FROM faculty f JOIN course_faculty cf ON cf.faculty_id = f.id WHERE cf.course_id = $course_id AND f.is_active = 1");
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    echo json_encode($rows);
    exit;
}

if ($method === 'POST') {
    $course_id = (int)($input['course_id'] ?? 0);
    $faculty_id = (int)($input['faculty_id'] ?? 0);
    if (!$course_id || !$faculty_id) api_error('Course and faculty required.');
    $stmt = $conn->prepare('INSERT IGNORE INTO course_faculty (course_id, faculty_id) VALUES (?, ?)');
    $stmt->bind_param('ii', $course_id, $faculty_id);
    $stmt->execute();
    if ($stmt->affected_rows === 0) api_error('This faculty is already assigned to this course.');
    echo json_encode(['success' => true, 'message' => 'Faculty assigned.']);
    exit;
}

if ($method === 'DELETE') {
    $course_id = (int)($input['course_id'] ?? $_GET['course_id'] ?? 0);
    $faculty_id = (int)($input['faculty_id'] ?? $_GET['faculty_id'] ?? 0);
    if (!$course_id || !$faculty_id) api_error('Course and faculty required.');
    $stmt = $conn->prepare('DELETE FROM course_faculty WHERE course_id = ? AND faculty_id = ?');
    $stmt->bind_param('ii', $course_id, $faculty_id);
    if (!$stmt->execute()) api_error('Could not remove assignment.');
    echo json_encode(['success' => true, 'message' => 'Faculty removed from course.']);
    exit;
}

api_error('Method not allowed.', 405);
