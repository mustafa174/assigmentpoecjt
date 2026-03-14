<?php
session_start();
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (!$email || !$password) {
    echo json_encode(['success' => false, 'message' => 'Email and password required.']);
    exit;
}

// Check admin
$stmt = $conn->prepare('SELECT id, password_hash, full_name FROM admin WHERE email = ? LIMIT 1');
$stmt->bind_param('s', $email);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows) {
    $row = $res->fetch_assoc();
    if (password_verify($password, $row['password_hash'])) {
        $_SESSION['user_id'] = (int) $row['id'];
        $_SESSION['role'] = 'admin';
        $_SESSION['name'] = $row['full_name'];
        echo json_encode(['success' => true, 'redirect' => dirname($_SERVER['PHP_SELF'], 2) . '/admin/']);
        exit;
    }
}

// Check faculty
$stmt = $conn->prepare('SELECT id, password_hash, full_name FROM faculty WHERE email = ? AND is_active = 1 LIMIT 1');
$stmt->bind_param('s', $email);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows) {
    $row = $res->fetch_assoc();
    if (password_verify($password, $row['password_hash'])) {
        $_SESSION['user_id'] = (int) $row['id'];
        $_SESSION['role'] = 'faculty';
        $_SESSION['name'] = $row['full_name'];
        echo json_encode(['success' => true, 'redirect' => dirname($_SERVER['PHP_SELF'], 2) . '/faculty/']);
        exit;
    }
}

// Check student
$stmt = $conn->prepare('SELECT id, password_hash, full_name FROM student WHERE email = ? AND is_active = 1 LIMIT 1');
$stmt->bind_param('s', $email);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows) {
    $row = $res->fetch_assoc();
    if (password_verify($password, $row['password_hash'])) {
        $_SESSION['user_id'] = (int) $row['id'];
        $_SESSION['role'] = 'student';
        $_SESSION['name'] = $row['full_name'];
        echo json_encode(['success' => true, 'redirect' => dirname($_SERVER['PHP_SELF'], 2) . '/student/']);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
