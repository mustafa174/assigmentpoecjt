<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/api_response.php';

$method = $_SERVER['REQUEST_METHOD'];
$student_id = (int)($_SESSION['user_id'] ?? 0);
if (!$student_id) api_error('Not logged in.');

if ($method === 'GET') {
    $stmt = $conn->prepare('SELECT department_id, semester FROM student WHERE id = ?');
    $stmt->bind_param('i', $student_id);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    if (!$student) api_error('Student not found.');
    $dept_id = $student['department_id'];
    $semester = (int)$student['semester'];

    $sess = $conn->query("SELECT id, name FROM academic_session WHERE is_active = 1 ORDER BY start_date DESC LIMIT 1");
    $session_row = $sess ? $sess->fetch_assoc() : null;
    if (!$session_row) {
        $sess = $conn->query("SELECT id, name FROM academic_session ORDER BY start_date DESC LIMIT 1");
        $session_row = $sess ? $sess->fetch_assoc() : null;
    }
    if (!$session_row) api_error('No academic session found. Ask admin to add a session (e.g. Fall 2026).');
    $academic_session_id = (int)$session_row['id'];
    $academic_session_name = $session_row['name'];

    $sql = "SELECT c.id, c.code, c.name, c.credit_hours, c.semester, c.prerequisite_course_id,
            pc.code AS prerequisite_code, pc.name AS prerequisite_name,
            (SELECT 1 FROM enrollment e WHERE e.student_id = ? AND e.course_id = c.id AND e.academic_session_id = ? AND e.status = 'enrolled') AS enrolled
            FROM course c
            LEFT JOIN course pc ON c.prerequisite_course_id = pc.id
            WHERE c.is_active = 1
            AND (c.department_id IS NULL OR c.department_id = ?)
            AND c.semester = ?
            ORDER BY c.semester, c.code";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('iiii', $student_id, $academic_session_id, $dept_id, $semester);
    $stmt->execute();
    $result = $stmt->get_result();
    $courses = [];
    while ($row = $result->fetch_assoc()) {
        $row['enrolled'] = (bool)($row['enrolled'] ?? 0);
        $courses[] = $row;
    }
    api_success([
        'courses' => $courses,
        'academic_session_id' => $academic_session_id,
        'academic_session_name' => $academic_session_name
    ]);
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $course_id = (int)($input['course_id'] ?? 0);
    $academic_session_id = (int)($input['academic_session_id'] ?? 0);
    if (!$course_id || !$academic_session_id) api_error('Course and session required.');

    $stmt = $conn->prepare('SELECT id, prerequisite_course_id, is_active FROM course WHERE id = ?');
    $stmt->bind_param('i', $course_id);
    $stmt->execute();
    $course = $stmt->get_result()->fetch_assoc();
    if (!$course) api_error('Course not found.');
    if (!(int)($course['is_active'] ?? 0)) api_error('Course is not available for enrollment.');

    if (!empty($course['prerequisite_course_id'])) {
        $prereq_id = (int)$course['prerequisite_course_id'];
        $check = $conn->prepare('SELECT 1 FROM enrollment WHERE student_id = ? AND course_id = ? AND academic_session_id <= ? AND status = ?');
        $status_enrolled = 'enrolled';
        $check->bind_param('iiis', $student_id, $prereq_id, $academic_session_id, $status_enrolled);
        $check->execute();
        if (!$check->get_result()->fetch_assoc()) {
            api_error('You must complete the prerequisite course before enrolling in this course.');
        }
    }

    $status = 'enrolled';
    $ins = $conn->prepare('INSERT INTO enrollment (student_id, course_id, academic_session_id, status) VALUES (?, ?, ?, ?)');
    $ins->bind_param('iiis', $student_id, $course_id, $academic_session_id, $status);
    if (!$ins->execute()) {
        if ($conn->errno === 1062) api_error('You are already enrolled in this course for this session.');
        api_error('Enrollment failed.');
    }
    api_success([], 'Enrolled successfully.');
}

api_error('Method not allowed.', 405);
