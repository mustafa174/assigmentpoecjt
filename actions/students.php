<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/api_response.php';
require_once __DIR__ . '/../config/validation.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

switch ($method) {
    case 'GET':
        $id = (int)($_GET['id'] ?? 0);
        if ($id) {
            $stmt = $conn->prepare('SELECT s.*, d.name AS department_name FROM student s LEFT JOIN department d ON s.department_id = d.id WHERE s.id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            echo json_encode($row ?: ['success' => false]);
            break;
        }

        $paged = isset($_GET['paged']) && $_GET['paged'] === '1';
        if ($paged) {
            $page = max(1, (int)($_GET['page'] ?? 1));
            $pageSize = (int)($_GET['page_size'] ?? 25);
            $allowedPageSizes = [25, 50, 75, 100];
            if (!in_array($pageSize, $allowedPageSizes, true)) {
                $pageSize = 25;
            }
            $offset = ($page - 1) * $pageSize;
            $q = trim($_GET['q'] ?? '');

            $where = 'WHERE s.is_active = 1';
            $params = [];
            $types = '';
            if ($q !== '') {
                $where .= ' AND (LOWER(s.full_name) LIKE ? OR LOWER(s.email) LIKE ?)';
                $like = '%' . mb_strtolower($q, 'UTF-8') . '%';
                $params[] = $like;
                $params[] = $like;
                $types .= 'ss';
            }

            $countSql = "SELECT COUNT(*) AS cnt FROM student s $where";
            $stmt = $conn->prepare($countSql);
            if ($types !== '') {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res->fetch_assoc();
            $total = (int)($row['cnt'] ?? 0);

            $sql = "SELECT s.*, d.name AS department_name
                    FROM student s
                    LEFT JOIN department d ON s.department_id = d.id
                    $where
                    ORDER BY s.full_name
                    LIMIT ? OFFSET ?";
            $paramsWithLimit = $params;
            $typesWithLimit = $types . 'ii';
            $paramsWithLimit[] = $pageSize;
            $paramsWithLimit[] = $offset;

            $stmt = $conn->prepare($sql);
            $stmt->bind_param($typesWithLimit, ...$paramsWithLimit);
            $stmt->execute();
            $res = $stmt->get_result();
            $rows = [];
            while ($r = $res->fetch_assoc()) $rows[] = $r;

            echo json_encode([
                'success' => true,
                'items' => $rows,
                'total' => $total,
                'page' => $page,
                'page_size' => $pageSize,
            ]);
        } else {
            $res = $conn->query('SELECT s.*, d.name AS department_name FROM student s LEFT JOIN department d ON s.department_id = d.id WHERE s.is_active = 1 ORDER BY s.full_name');
            $rows = [];
            while ($r = $res->fetch_assoc()) $rows[] = $r;
            echo json_encode($rows);
        }
        break;
    case 'POST':
        $email = trim($input['email'] ?? '');
        $password = $input['password'] ?? 'student123';
        $full_name = trim($input['full_name'] ?? '');
        $department_id = !empty($input['department_id']) ? (int)$input['department_id'] : null;
        $semester = (int)($input['semester'] ?? 1);
        $section = trim($input['section'] ?? 'A');
        if (!$email || !$full_name) api_error('Please enter email and full name.');
        $err = validate_max_length($email, MAX_EMAIL, 'Email');
        if ($err) api_error($err);
        $err = validate_max_length($full_name, MAX_FULL_NAME, 'Full name');
        if ($err) api_error($err);
        $err = validate_max_length($section, MAX_SECTION, 'Section');
        if ($err) api_error($err);
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO student (email, password_hash, full_name, department_id, semester, section) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('ssssis', $email, $hash, $full_name, $department_id, $semester, $section);
        if (!$stmt->execute()) api_error(db_duplicate_message($conn, 'A student with this email already exists.'));
        echo json_encode(['success' => true, 'id' => $conn->insert_id, 'message' => 'Student added.']);
        break;
    case 'PUT':
        $id = (int)($input['id'] ?? 0);
        if (!$id) api_error('Invalid student.');
        $email = trim($input['email'] ?? '');
        $full_name = trim($input['full_name'] ?? '');
        $department_id = !empty($input['department_id']) ? (int)$input['department_id'] : null;
        $semester = (int)($input['semester'] ?? 1);
        $section = trim($input['section'] ?? 'A');
        $err = validate_max_length($email, MAX_EMAIL, 'Email');
        if ($err) api_error($err);
        $err = validate_max_length($full_name, MAX_FULL_NAME, 'Full name');
        if ($err) api_error($err);
        $err = validate_max_length($section, MAX_SECTION, 'Section');
        if ($err) api_error($err);
        if (!empty($input['password'])) {
            $hash = password_hash($input['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE student SET email=?, password_hash=?, full_name=?, department_id=?, semester=?, section=? WHERE id=?');
            $stmt->bind_param('ssssisi', $email, $hash, $full_name, $department_id, $semester, $section, $id);
        } else {
            $stmt = $conn->prepare('UPDATE student SET email=?, full_name=?, department_id=?, semester=?, section=? WHERE id=?');
            $stmt->bind_param('sssisi', $email, $full_name, $department_id, $semester, $section, $id);
        }
        if (!$stmt->execute()) api_error(db_duplicate_message($conn, 'This email is already used by another student.'));
        echo json_encode(['success' => true, 'message' => 'Student updated.']);
        break;
    case 'DELETE':
        $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
        if (!$id) api_error('Invalid student.');
        $stmt = $conn->prepare('UPDATE student SET is_active = 0 WHERE id = ?');
        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) api_error('Could not remove student.');
        echo json_encode(['success' => true, 'message' => 'Student removed.']);
        break;
    default:
        api_error('Method not allowed.', 405);
}
