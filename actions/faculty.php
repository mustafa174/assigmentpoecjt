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
            $stmt = $conn->prepare('SELECT f.*, d.name AS department_name FROM faculty f LEFT JOIN department d ON f.department_id = d.id WHERE f.id = ?');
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

            $where = 'WHERE f.is_active = 1';
            $params = [];
            $types = '';
            if ($q !== '') {
                $where .= ' AND (LOWER(f.full_name) LIKE ? OR LOWER(f.email) LIKE ?)';
                $like = '%' . mb_strtolower($q, 'UTF-8') . '%';
                $params[] = $like;
                $params[] = $like;
                $types .= 'ss';
            }

            $countSql = "SELECT COUNT(*) AS cnt FROM faculty f $where";
            $stmt = $conn->prepare($countSql);
            if ($types !== '') {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res->fetch_assoc();
            $total = (int)($row['cnt'] ?? 0);

            $sql = "SELECT f.*, d.name AS department_name
                    FROM faculty f
                    LEFT JOIN department d ON f.department_id = d.id
                    $where
                    ORDER BY f.full_name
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
            $res = $conn->query('SELECT f.*, d.name AS department_name FROM faculty f LEFT JOIN department d ON f.department_id = d.id WHERE f.is_active = 1 ORDER BY f.full_name');
            $rows = [];
            while ($r = $res->fetch_assoc()) $rows[] = $r;
            echo json_encode($rows);
        }
        break;
    case 'POST':
        $email = trim($input['email'] ?? '');
        $password = $input['password'] ?? '';
        $full_name = trim($input['full_name'] ?? '');
        $department_id = !empty($input['department_id']) ? (int)$input['department_id'] : null;
        $availability_notes = trim($input['availability_notes'] ?? '');
        if (!$email || !$full_name || !$password) api_error('Please enter email, full name and password.');
        $err = validate_max_length($email, MAX_EMAIL, 'Email');
        if ($err) api_error($err);
        $err = validate_max_length($full_name, MAX_FULL_NAME, 'Full name');
        if ($err) api_error($err);
        $err = validate_max_length($availability_notes, MAX_NOTES, 'Availability notes');
        if ($err) api_error($err);
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO faculty (email, password_hash, full_name, department_id, availability_notes) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('sssis', $email, $hash, $full_name, $department_id, $availability_notes);
        if (!$stmt->execute()) api_error(db_duplicate_message($conn, 'A faculty member with this email already exists.'));
        echo json_encode(['success' => true, 'id' => $conn->insert_id, 'message' => 'Faculty added.']);
        break;
    case 'PUT':
        $id = (int)($input['id'] ?? 0);
        if (!$id) api_error('Invalid faculty.');
        $email = trim($input['email'] ?? '');
        $full_name = trim($input['full_name'] ?? '');
        $department_id = !empty($input['department_id']) ? (int)$input['department_id'] : null;
        $availability_notes = trim($input['availability_notes'] ?? '');
        $err = validate_max_length($email, MAX_EMAIL, 'Email');
        if ($err) api_error($err);
        $err = validate_max_length($full_name, MAX_FULL_NAME, 'Full name');
        if ($err) api_error($err);
        $err = validate_max_length($availability_notes, MAX_NOTES, 'Availability notes');
        if ($err) api_error($err);
        if (!empty($input['password'])) {
            $hash = password_hash($input['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE faculty SET email=?, password_hash=?, full_name=?, department_id=?, availability_notes=? WHERE id=?');
            $stmt->bind_param('ssssii', $email, $hash, $full_name, $department_id, $availability_notes, $id);
        } else {
            $stmt = $conn->prepare('UPDATE faculty SET email=?, full_name=?, department_id=?, availability_notes=? WHERE id=?');
            $stmt->bind_param('sssii', $email, $full_name, $department_id, $availability_notes, $id);
        }
        if (!$stmt->execute()) api_error(db_duplicate_message($conn, 'This email is already used by another faculty member.'));
        echo json_encode(['success' => true, 'message' => 'Faculty updated.']);
        break;
    case 'DELETE':
        $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
        if (!$id) api_error('Invalid faculty.');
        $stmt = $conn->prepare('UPDATE faculty SET is_active = 0 WHERE id = ?');
        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) api_error('Could not remove faculty.');
        echo json_encode(['success' => true, 'message' => 'Faculty removed.']);
        break;
    default:
        api_error('Method not allowed.', 405);
}
