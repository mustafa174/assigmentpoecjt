<?php
/**
 * One-time install: create DB, run schema, seed default admin.
 * Run from browser or CLI. Delete or protect after use.
 */
$conn = new mysqli('localhost', 'root', '', '');
if ($conn->connect_error) die('MySQL connection failed.');

$sql = file_get_contents(__DIR__ . '/database/schema.sql');
if (!$conn->multi_query($sql)) {
    die('Schema error: ' . $conn->error);
}
while ($conn->more_results() && $conn->next_result()) {;}

$hash = password_hash('admin123', PASSWORD_DEFAULT);
$conn->prepare('INSERT INTO admin (email, password_hash, full_name) VALUES (?, ?, ?)')
    ->execute(['admin@isp.edu.pk', $hash, 'System Admin']);

echo "Install complete. Default login: admin@isp.edu.pk / admin123\n";
$conn->close();
