<?php
session_start();
require_once __DIR__ . '/../config/db.php';

$role = $_SESSION['role'] ?? '';
$user_id = (int)($_SESSION['user_id'] ?? 0);
$session_id = (int)($_GET['academic_session_id'] ?? 0);
$format = $_GET['format'] ?? 'csv';

// Helper to format HH:MM:SS as 12-hour time with AM/PM for human-facing outputs
function format_time_12h(?string $t): string {
    if (!$t) return '';
    $parts = explode(':', $t);
    if (count($parts) < 2) return $t;
    $h = (int)$parts[0];
    $m = $parts[1] ?? '00';
    $ampm = $h >= 12 ? 'PM' : 'AM';
    $h = $h % 12;
    if ($h === 0) $h = 12;
    return $h . ':' . str_pad($m, 2, '0', STR_PAD_LEFT) . ' ' . $ampm;
}

if (!$session_id || !in_array($format, ['csv', 'pdf', 'ics'])) {
    header('HTTP/1.1 400 Bad Request');
    exit;
}

// Build schedule query (student sees only their semester/section; faculty their classes; admin all)
$sql = 'SELECT s.semester, s.section, c.code AS course_code, c.name AS course_name, f.full_name AS faculty_name, r.room_number, t.slot_label, t.start_time, t.end_time, t.day_of_week
    FROM schedule s
    JOIN course c ON c.id = s.course_id
    JOIN faculty f ON f.id = s.faculty_id
    JOIN room r ON r.id = s.room_id
    JOIN time_slot t ON t.id = s.time_slot_id
    WHERE s.academic_session_id = ?';
$params = [$session_id];
$types = 'i';

if ($role === 'faculty') {
    $sql .= ' AND s.faculty_id = ?';
    $params[] = $user_id;
    $types .= 'i';
}
if ($role === 'student') {
    $st = $conn->prepare('SELECT semester, section FROM student WHERE id = ? LIMIT 1');
    $st->bind_param('i', $user_id);
    $st->execute();
    $stu = $st->get_result()->fetch_assoc();
    if ($stu) {
        $sql .= ' AND s.semester = ? AND s.section = ?';
        $params[] = $stu['semester'];
        $params[] = $stu['section'];
        $types .= 'is';
    }
}

$sql .= ' ORDER BY t.day_of_week, t.start_time';
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$rows = [];
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) $rows[] = $r;

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="timetable_' . $session_id . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Course Code', 'Course Name', 'Faculty', 'Room', 'Slot', 'Start', 'End']);
    foreach ($rows as $r) {
        $start12 = format_time_12h($r['start_time'] ?? null);
        $end12 = format_time_12h($r['end_time'] ?? null);
        fputcsv(
            $out,
            [
                $r['course_code'],
                $r['course_name'],
                $r['faculty_name'],
                $r['room_number'],
                $r['slot_label'],
                $start12,
                $end12
            ]
        );
    }
    fclose($out);
    exit;
}

if ($format === 'pdf') {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Timetable</title><style>body{font-family:serif;padding:20px;} table{border-collapse:collapse;width:100%;} th,td{border:1px solid #000;padding:8px;} th{background:#eee;}</style></head><body>';
    echo '<h2>Timetable</h2><table><tr><th>Course</th><th>Faculty</th><th>Room</th><th>Slot</th><th>Time</th></tr>';
    foreach ($rows as $r) {
        $start12 = format_time_12h($r['start_time'] ?? null);
        $end12 = format_time_12h($r['end_time'] ?? null);
        $timeText = trim($start12 . ' - ' . $end12, ' -');
        echo '<tr><td>' . htmlspecialchars($r['course_name'] . ' (' . $r['course_code'] . ')') . '</td><td>' . htmlspecialchars($r['faculty_name']) . '</td><td>' . htmlspecialchars($r['room_number']) . '</td><td>' . htmlspecialchars($r['slot_label']) . '</td><td>' . htmlspecialchars($timeText) . '</td></tr>';
    }
    echo '</table></body></html>';
    exit;
}

if ($format === 'ics') {
    $byDay = ['', 'MO', 'TU', 'WE', 'TH', 'FR', 'SA', 'SU'];
    $sess = $conn->prepare('SELECT start_date, end_date FROM academic_session WHERE id = ? LIMIT 1');
    $sess->bind_param('i', $session_id);
    $sess->execute();
    $sessionRow = $sess->get_result()->fetch_assoc();
    $startDate = $sessionRow ? $sessionRow['start_date'] : date('Y-m-d');
    $endDate = $sessionRow ? $sessionRow['end_date'] : date('Y-m-d', strtotime('+3 months'));

    $icsEscape = function ($s) {
        $s = str_replace(['\\', ';', ',', "\n"], ['\\\\', '\\;', '\\,', '\\n'], $s);
        return $s;
    };

    $out = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Timetable System//EN\r\nCALSCALE:GREGORIAN\r\n";

    foreach ($rows as $r) {
        $dayOfWeek = (int)($r['day_of_week'] ?? 1);
        $dow = $dayOfWeek >= 1 && $dayOfWeek <= 7 ? $dayOfWeek : 1;
        $startTime = $r['start_time'] ?? '08:00:00';
        $endTime = $r['end_time'] ?? '08:50:00';
        $startDt = new DateTime($startDate);
        $startDt->setTime(0, 0, 0);
        $current = (int)$startDt->format('N');
        if ($current != $dow) {
            $diff = $dow - $current;
            if ($diff < 0) $diff += 7;
            $startDt->modify("+{$diff} days");
        }
        $until = (new DateTime($endDate))->format('Ymd');
        $dtStart = $startDt->format('Ymd') . 'T' . substr(str_replace(':', '', $startTime), 0, 6) . '00';
        $dtEndDate = clone $startDt;
        $endParts = explode(':', $endTime);
        $dtEndDate->setTime((int)($endParts[0] ?? 8), (int)($endParts[1] ?? 50), (int)($endParts[2] ?? 0));
        $dtEnd = $dtEndDate->format('Ymd') . 'T' . substr(str_replace(':', '', $endTime), 0, 6) . '00';
        $summary = $icsEscape($r['course_name'] ?? 'Class');
        $location = $icsEscape($r['room_number'] ?? '');
        $description = $icsEscape($r['faculty_name'] ?? '');
        $out .= "BEGIN:VEVENT\r\n";
        $out .= "UID:timetable-" . $session_id . "-" . uniqid() . "@timetable\r\n";
        $out .= "DTSTART:" . $dtStart . "\r\n";
        $out .= "DTEND:" . $dtEnd . "\r\n";
        $out .= "RRULE:FREQ=WEEKLY;BYDAY=" . $byDay[$dow] . ";UNTIL=" . $until . "\r\n";
        $out .= "SUMMARY:" . $summary . "\r\n";
        $out .= "LOCATION:" . $location . "\r\n";
        $out .= "DESCRIPTION:" . $description . "\r\n";
        $out .= "END:VEVENT\r\n";
    }

    $out .= "END:VCALENDAR\r\n";

    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: attachment; filename="timetable_' . $session_id . '.ics"');
    echo $out;
    exit;
}
