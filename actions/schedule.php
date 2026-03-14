<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

$session_id = (int)($_GET['academic_session_id'] ?? 0);
$faculty_id = isset($_GET['faculty_id']) ? (int)$_GET['faculty_id'] : null;
$semester = isset($_GET['semester']) ? (int)$_GET['semester'] : null;
$section = isset($_GET['section']) ? trim($_GET['section']) : null;

if (!$session_id && !$faculty_id) {
    echo json_encode(['success' => false, 'message' => 'academic_session_id or faculty_id required']);
    exit;
}

$role = $_SESSION['role'] ?? '';
$user_id = (int)($_SESSION['user_id'] ?? 0);

$sqlBase = 'FROM schedule s
        JOIN course c ON c.id = s.course_id
        LEFT JOIN department d ON d.id = c.department_id
        JOIN faculty f ON f.id = s.faculty_id
        JOIN room r ON r.id = s.room_id
        JOIN time_slot t ON t.id = s.time_slot_id
        WHERE 1=1';
$whereSql = '';
$params = [];
$types = '';

if ($session_id) {
    $whereSql .= ' AND s.academic_session_id = ?';
    $params[] = $session_id;
    $types .= 'i';
}
if ($faculty_id) {
    $whereSql .= ' AND s.faculty_id = ?';
    $params[] = $faculty_id;
    $types .= 'i';
}
if ($semester !== null && $semester > 0) {
    $whereSql .= ' AND s.semester = ?';
    $params[] = $semester;
    $types .= 'i';
}
if ($section !== null && $section !== '') {
    $whereSql .= ' AND s.section = ?';
    $params[] = $section;
    $types .= 's';
}

// Faculty/student: only their own data
if ($role === 'faculty') {
    $whereSql .= ' AND s.faculty_id = ?';
    $params[] = $user_id;
    $types .= 'i';
}
if ($role === 'student') {
    $st = $conn->prepare('SELECT semester, section FROM student WHERE id = ? LIMIT 1');
    $st->bind_param('i', $user_id);
    $st->execute();
    $stu = $st->get_result()->fetch_assoc();
    if (!$stu) {
        echo json_encode(['success' => true, 'list' => []]);
        exit;
    }
    $whereSql .= ' AND s.semester = ? AND s.section = ?';
    $params[] = $stu['semester'];
    $params[] = trim((string)$stu['section']);
    $types .= 'is';
}

$paged = isset($_GET['paged']) && $_GET['paged'] === '1';
$page = 1;
$pageSize = 0;
$total = null;
if ($paged) {
    $page = max(1, (int)($_GET['page'] ?? 1));
    $pageSize = (int)($_GET['page_size'] ?? 25);
    $allowedPageSizes = [25, 50, 75, 100];
    if (!in_array($pageSize, $allowedPageSizes, true)) {
        $pageSize = 25;
    }

    $countSql = 'SELECT COUNT(*) AS cnt ' . $sqlBase . $whereSql;
    $stmt = $conn->prepare($countSql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $countRes = $stmt->get_result();
    $row = $countRes->fetch_assoc();
    $total = (int)($row['cnt'] ?? 0);
}

$selectSql = 'SELECT s.id, s.semester, s.section, s.course_id, s.faculty_id, s.room_id, s.time_slot_id,
        c.code AS course_code, c.name AS course_name,
        d.name AS department_name,
        f.full_name AS faculty_name,
        r.room_number,
        t.slot_label, t.day_of_week, t.start_time, t.end_time
        ' . $sqlBase . $whereSql . ' ORDER BY t.day_of_week, t.start_time';

if ($paged) {
    $selectSql .= ' LIMIT ? OFFSET ?';
    $offset = ($page - 1) * $pageSize;
    $typesWithLimit = $types . 'ii';
    $paramsWithLimit = $params;
    $paramsWithLimit[] = $pageSize;
    $paramsWithLimit[] = $offset;

    $stmt = $conn->prepare($selectSql);
    if (!empty($paramsWithLimit)) {
        $stmt->bind_param($typesWithLimit, ...$paramsWithLimit);
    }
    $stmt->execute();
    $res = $stmt->get_result();
} else {
    if (!empty($params)) {
        $stmt = $conn->prepare($selectSql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
    } else {
        $res = $conn->query($selectSql);
    }
}

$list = [];
while ($r = $res->fetch_assoc()) $list[] = $r;

if ($paged) {
    echo json_encode([
        'success' => true,
        'list' => $list,
        'total' => $total,
        'page' => $page,
        'page_size' => $pageSize,
    ]);
} else {
    echo json_encode(['success' => true, 'list' => $list]);
}
