<?php
/**
 * Seed sample data: multiple departments, students, faculty, courses, rooms, sessions.
 * Run via RUN_SEEDS.bat or: php database/seed.php
 */
$baseDir = dirname(__DIR__);
require_once $baseDir . '/config/db.php';

echo "Seeding database...\n";

$conn->set_charset('utf8mb4');

// Check tables exist
$r = $conn->query("SHOW TABLES LIKE 'department'");
if (!$r || $r->num_rows === 0) {
    die("Run install.php first to create the database and tables.\n");
}

$defaultPass = password_hash('student123', PASSWORD_DEFAULT);

// --- Departments (insert if code not exists) ---
$departments = [
    ['code' => 'CS', 'name' => 'Computer Science'],
    ['code' => 'IT', 'name' => 'Information Technology'],
    ['code' => 'EE', 'name' => 'Electrical Engineering'],
    ['code' => 'BBA', 'name' => 'Business Administration'],
    ['code' => 'MATH', 'name' => 'Mathematics'],
    ['code' => 'PHYS', 'name' => 'Physics'],
    ['code' => 'ENG', 'name' => 'English'],
    ['code' => 'CHEM', 'name' => 'Chemistry'],
];
$stmt = $conn->prepare('INSERT IGNORE INTO department (code, name) VALUES (?, ?)');
foreach ($departments as $d) {
    $stmt->bind_param('ss', $d['code'], $d['name']);
    $stmt->execute();
}
echo "Departments: " . count($departments) . "\n";

// Get department ids for linking (code -> id)
$deptIds = [];
$res = $conn->query('SELECT id, code FROM department');
while ($row = $res->fetch_assoc()) $deptIds[$row['code']] = (int)$row['id'];

// --- Students ---
// Alignment: (1) Min 5 students per department (CS, IT, EE, BBA, MATH, PHYS, ENG, CHEM).
//            (2) At least one student per department in semester 2 section A so "My Timetable"
//                shows results when admin generates for Semester 2, Section A (e.g. Spring 2026).
$students = [
    ['email' => 'student1@seed.edu', 'name' => 'Ali Ahmed', 'dept' => 'CS', 'sem' => 2, 'sec' => 'A'],
    ['email' => 'student2@seed.edu', 'name' => 'Sara Khan', 'dept' => 'CS', 'sem' => 1, 'sec' => 'A'],
    ['email' => 'student3@seed.edu', 'name' => 'Omar Hassan', 'dept' => 'IT', 'sem' => 2, 'sec' => 'B'],
    ['email' => 'student4@seed.edu', 'name' => 'Fatima Ali', 'dept' => 'IT', 'sem' => 2, 'sec' => 'B'],
    ['email' => 'student5@seed.edu', 'name' => 'Hassan Raza', 'dept' => 'EE', 'sem' => 2, 'sec' => 'A'],
    ['email' => 'student6@seed.edu', 'name' => 'Ayesha Malik', 'dept' => 'EE', 'sem' => 3, 'sec' => 'A'],
    ['email' => 'student7@seed.edu', 'name' => 'Usman Farooq', 'dept' => 'BBA', 'sem' => 1, 'sec' => 'A'],
    ['email' => 'student8@seed.edu', 'name' => 'Zainab Hussain', 'dept' => 'BBA', 'sem' => 2, 'sec' => 'B'],
    ['email' => 'student9@seed.edu', 'name' => 'Ibrahim Shah', 'dept' => 'MATH', 'sem' => 1, 'sec' => 'A'],
    ['email' => 'student10@seed.edu', 'name' => 'Maryam Noor', 'dept' => 'MATH', 'sem' => 2, 'sec' => 'A'],
    ['email' => 'student11@seed.edu', 'name' => 'Bilal Tariq', 'dept' => 'CS', 'sem' => 3, 'sec' => 'B'],
    ['email' => 'student12@seed.edu', 'name' => 'Hina Javed', 'dept' => 'CS', 'sem' => 4, 'sec' => 'A'],
    ['email' => 'student13@seed.edu', 'name' => 'Kamran Siddiq', 'dept' => 'IT', 'sem' => 3, 'sec' => 'A'],
    ['email' => 'student14@seed.edu', 'name' => 'Nimra Yousaf', 'dept' => 'IT', 'sem' => 4, 'sec' => 'B'],
    ['email' => 'student15@seed.edu', 'name' => 'Saad Ali', 'dept' => 'EE', 'sem' => 2, 'sec' => 'B'],
    ['email' => 'student16@seed.edu', 'name' => 'Anum Sheikh', 'dept' => 'BBA', 'sem' => 3, 'sec' => 'A'],
    ['email' => 'student17@seed.edu', 'name' => 'Hamza Iqbal', 'dept' => 'PHYS', 'sem' => 1, 'sec' => 'A'],
    ['email' => 'student18@seed.edu', 'name' => 'Laiba Aslam', 'dept' => 'PHYS', 'sem' => 2, 'sec' => 'A'],
    ['email' => 'student19@seed.edu', 'name' => 'Owais Khan', 'dept' => 'CHEM', 'sem' => 1, 'sec' => 'B'],
    ['email' => 'student20@seed.edu', 'name' => 'Sadia Imran', 'dept' => 'ENG', 'sem' => 2, 'sec' => 'A'],
    ['email' => 'student21@seed.edu', 'name' => 'Rashid Mahmood', 'dept' => 'CS', 'sem' => 2, 'sec' => 'B'],
    ['email' => 'student22@seed.edu', 'name' => 'Amina Farooq', 'dept' => 'CS', 'sem' => 3, 'sec' => 'A'],
    ['email' => 'student23@seed.edu', 'name' => 'Tariq Hussain', 'dept' => 'IT', 'sem' => 1, 'sec' => 'A'],
    ['email' => 'student24@seed.edu', 'name' => 'Zara Akhtar', 'dept' => 'IT', 'sem' => 4, 'sec' => 'B'],
    ['email' => 'student25@seed.edu', 'name' => 'Faisal Rashid', 'dept' => 'EE', 'sem' => 1, 'sec' => 'B'],
    ['email' => 'student26@seed.edu', 'name' => 'Sana Mahmood', 'dept' => 'EE', 'sem' => 4, 'sec' => 'A'],
    ['email' => 'student27@seed.edu', 'name' => 'Waqas Ahmed', 'dept' => 'BBA', 'sem' => 2, 'sec' => 'A'],
    ['email' => 'student28@seed.edu', 'name' => 'Hira Khan', 'dept' => 'BBA', 'sem' => 4, 'sec' => 'B'],
    ['email' => 'student29@seed.edu', 'name' => 'Yusuf Ali', 'dept' => 'MATH', 'sem' => 3, 'sec' => 'B'],
    ['email' => 'student30@seed.edu', 'name' => 'Mariam Saleem', 'dept' => 'MATH', 'sem' => 4, 'sec' => 'A'],
    ['email' => 'student31@seed.edu', 'name' => 'Asad Iqbal', 'dept' => 'PHYS', 'sem' => 3, 'sec' => 'A'],
    ['email' => 'student32@seed.edu', 'name' => 'Nadia Sheikh', 'dept' => 'PHYS', 'sem' => 4, 'sec' => 'B'],
    ['email' => 'student33@seed.edu', 'name' => 'Khalid Jamil', 'dept' => 'CHEM', 'sem' => 2, 'sec' => 'A'],
    ['email' => 'student34@seed.edu', 'name' => 'Saima Raza', 'dept' => 'CHEM', 'sem' => 3, 'sec' => 'B'],
    ['email' => 'student35@seed.edu', 'name' => 'Imran Malik', 'dept' => 'ENG', 'sem' => 3, 'sec' => 'A'],
    ['email' => 'student36@seed.edu', 'name' => 'Aisha Noor', 'dept' => 'ENG', 'sem' => 4, 'sec' => 'B'],
    ['email' => 'student37@seed.edu', 'name' => 'Danish Khan', 'dept' => 'CHEM', 'sem' => 1, 'sec' => 'C'],
    ['email' => 'student38@seed.edu', 'name' => 'Hafsa Tariq', 'dept' => 'ENG', 'sem' => 4, 'sec' => 'B'],
    ['email' => 'student39@seed.edu', 'name' => 'Junaid Abbas', 'dept' => 'IT', 'sem' => 2, 'sec' => 'A'],
    ['email' => 'student40@seed.edu', 'name' => 'Rabia Hassan', 'dept' => 'IT', 'sem' => 3, 'sec' => 'B'],
    ['email' => 'student41@seed.edu', 'name' => 'Arslan Farooq', 'dept' => 'EE', 'sem' => 3, 'sec' => 'A'],
    ['email' => 'student42@seed.edu', 'name' => 'Saba Yousaf', 'dept' => 'EE', 'sem' => 2, 'sec' => 'B'],
    ['email' => 'student43@seed.edu', 'name' => 'Zeeshan Ahmed', 'dept' => 'BBA', 'sem' => 1, 'sec' => 'B'],
    ['email' => 'student44@seed.edu', 'name' => 'Fizza Malik', 'dept' => 'BBA', 'sem' => 4, 'sec' => 'A'],
    ['email' => 'student45@seed.edu', 'name' => 'Haris Siddiq', 'dept' => 'MATH', 'sem' => 1, 'sec' => 'B'],
    ['email' => 'student46@seed.edu', 'name' => 'Ayesha Riaz', 'dept' => 'MATH', 'sem' => 2, 'sec' => 'C'],
    ['email' => 'student47@seed.edu', 'name' => 'Bilal Qureshi', 'dept' => 'PHYS', 'sem' => 3, 'sec' => 'B'],
    ['email' => 'student48@seed.edu', 'name' => 'Sanaullah Khan', 'dept' => 'CHEM', 'sem' => 4, 'sec' => 'A'],
    ['email' => 'student49@seed.edu', 'name' => 'Hina Bashir', 'dept' => 'ENG', 'sem' => 1, 'sec' => 'C'],
    ['email' => 'student50@seed.edu', 'name' => 'Usman Ghani', 'dept' => 'CS', 'sem' => 2, 'sec' => 'C'],
];
$stmt = $conn->prepare('INSERT IGNORE INTO student (email, password_hash, full_name, department_id, semester, section) VALUES (?, ?, ?, ?, ?, ?)');
foreach ($students as $s) {
    $deptId = isset($deptIds[$s['dept']]) ? $deptIds[$s['dept']] : null;
    $stmt->bind_param('ssssis', $s['email'], $defaultPass, $s['name'], $deptId, $s['sem'], $s['sec']);
    $stmt->execute();
}
echo "Students: " . count($students) . " (password: student123)\n";
// Verify alignment: min 5 per department
$byDept = [];
foreach ($students as $s) {
    $d = $s['dept'];
    $byDept[$d] = ($byDept[$d] ?? 0) + 1;
}
foreach (array_keys($deptIds) as $code) {
    $n = $byDept[$code] ?? 0;
    if ($n < 5) echo "  WARNING: $code has $n students (min 5).\n";
    else echo "  $code: $n students\n";
}

// --- Faculty ---
$facultyPass = password_hash('faculty123', PASSWORD_DEFAULT);
$faculty = [
    ['email' => 'dr.ahmed@seed.edu', 'name' => 'Dr. Ahmed Khan', 'dept' => 'CS'],
    ['email' => 'prof.sara@seed.edu', 'name' => 'Prof. Sara Ali', 'dept' => 'IT'],
    ['email' => 'dr.raza@seed.edu', 'name' => 'Dr. Raza Hassan', 'dept' => 'EE'],
    ['email' => 'dr.nadia@seed.edu', 'name' => 'Dr. Nadia Farooq', 'dept' => 'MATH'],
    ['email' => 'prof.bilquis@seed.edu', 'name' => 'Prof. Bilquis Bano', 'dept' => 'BBA'],
    ['email' => 'dr.hassan.phys@seed.edu', 'name' => 'Dr. Hassan Qureshi', 'dept' => 'PHYS'],
    ['email' => 'prof.english@seed.edu', 'name' => 'Prof. Asad English', 'dept' => 'ENG'],
    ['email' => 'dr.chem@seed.edu', 'name' => 'Dr. Sana Chemistry', 'dept' => 'CHEM'],
];
$stmt = $conn->prepare('INSERT IGNORE INTO faculty (email, password_hash, full_name, department_id) VALUES (?, ?, ?, ?)');
foreach ($faculty as $f) {
    $deptId = isset($deptIds[$f['dept']]) ? $deptIds[$f['dept']] : null;
    $stmt->bind_param('sssi', $f['email'], $facultyPass, $f['name'], $deptId);
    $stmt->execute();
}
echo "Faculty: " . count($faculty) . " (password: faculty123)\n";

// --- Courses (multiple per department/semester for generation and enrollment) ---
$courses = [
    ['code' => 'CS101', 'name' => 'Programming I', 'dept' => 'CS', 'sem' => 1, 'prereq' => null],
    ['code' => 'CS102', 'name' => 'Programming II', 'dept' => 'CS', 'sem' => 2, 'prereq' => 'CS101'],
    ['code' => 'CS201', 'name' => 'Data Structures', 'dept' => 'CS', 'sem' => 2, 'prereq' => 'CS101'],
    ['code' => 'CS202', 'name' => 'Object Oriented Programming', 'dept' => 'CS', 'sem' => 3, 'prereq' => 'CS201'],
    ['code' => 'CS301', 'name' => 'Operating Systems', 'dept' => 'CS', 'sem' => 4, 'prereq' => 'CS201'],
    ['code' => 'IT201', 'name' => 'Database Systems', 'dept' => 'IT', 'sem' => 2, 'prereq' => null],
    ['code' => 'IT101', 'name' => 'Intro to IT', 'dept' => 'IT', 'sem' => 1, 'prereq' => null],
    ['code' => 'IT202', 'name' => 'Web Technologies', 'dept' => 'IT', 'sem' => 3, 'prereq' => 'IT101'],
    ['code' => 'EE101', 'name' => 'Circuit Analysis', 'dept' => 'EE', 'sem' => 1, 'prereq' => null],
    ['code' => 'EE102', 'name' => 'Digital Logic', 'dept' => 'EE', 'sem' => 2, 'prereq' => 'EE101'],
    ['code' => 'EE201', 'name' => 'Signals and Systems', 'dept' => 'EE', 'sem' => 3, 'prereq' => 'EE102'],
    ['code' => 'MATH101', 'name' => 'Calculus I', 'dept' => 'MATH', 'sem' => 1, 'prereq' => null],
    ['code' => 'MATH102', 'name' => 'Calculus II', 'dept' => 'MATH', 'sem' => 2, 'prereq' => 'MATH101'],
    ['code' => 'MATH201', 'name' => 'Linear Algebra', 'dept' => 'MATH', 'sem' => 3, 'prereq' => 'MATH102'],
    ['code' => 'BBA101', 'name' => 'Principles of Management', 'dept' => 'BBA', 'sem' => 1, 'prereq' => null],
    ['code' => 'BBA201', 'name' => 'Marketing Management', 'dept' => 'BBA', 'sem' => 2, 'prereq' => 'BBA101'],
    ['code' => 'PHYS101', 'name' => 'Physics I', 'dept' => 'PHYS', 'sem' => 1, 'prereq' => null],
    ['code' => 'PHYS102', 'name' => 'Physics II', 'dept' => 'PHYS', 'sem' => 2, 'prereq' => 'PHYS101'],
    ['code' => 'ENG101', 'name' => 'English Composition', 'dept' => 'ENG', 'sem' => 1, 'prereq' => null],
    ['code' => 'CHEM101', 'name' => 'General Chemistry', 'dept' => 'CHEM', 'sem' => 1, 'prereq' => null],
];
$credit = 3;
$sessions = 3;
$isActive = 1;
$firstDeptId = !empty($deptIds) ? (int)reset($deptIds) : null;
if (!$firstDeptId) {
    die("No departments found. Seed departments first.\n");
}
// Insert all courses first (prerequisite_course_id = NULL)
$stmt = $conn->prepare('INSERT IGNORE INTO course (code, name, credit_hours, semester, department_id, sessions_per_week, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)');
$courseInserted = 0;
foreach ($courses as $c) {
    $deptId = isset($deptIds[$c['dept']]) ? (int)$deptIds[$c['dept']] : $firstDeptId;
    $stmt->bind_param('ssiiiii', $c['code'], $c['name'], $credit, $c['sem'], $deptId, $sessions, $isActive);
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) $courseInserted++;
    } else {
        echo "Course insert failed for {$c['code']}: " . $conn->error . "\n";
    }
}
$countRes = $conn->query('SELECT COUNT(*) AS n FROM course WHERE is_active = 1');
$courseCount = $countRes ? (int)$countRes->fetch_assoc()['n'] : 0;
if ($courseCount === 0) {
    echo "WARNING: No active courses in database. Trying direct INSERT for CS101...\n";
    $ok = $conn->query("INSERT INTO course (code, name, credit_hours, semester, department_id, sessions_per_week, is_active) VALUES ('CS101', 'Programming I', 3, 1, " . (int)$firstDeptId . ", 3, 1)");
    if (!$ok) echo "Direct INSERT error: " . $conn->error . "\n";
    else echo "CS101 inserted. Run seed again to add remaining courses.\n";
}
// Set prerequisite_course_id for courses that have one
$upd = $conn->prepare('UPDATE course SET prerequisite_course_id = ? WHERE code = ?');
foreach ($courses as $c) {
    if (empty($c['prereq'])) continue;
    $pr = $conn->prepare('SELECT id FROM course WHERE code = ? LIMIT 1');
    $pr->bind_param('s', $c['prereq']);
    $pr->execute();
    $prRes = $pr->get_result()->fetch_assoc();
    if ($prRes) {
        $prereqId = (int)$prRes['id'];
        $courseCode = $c['code'];
        $upd->bind_param('is', $prereqId, $courseCode);
        $upd->execute();
    }
}
echo "Courses: " . count($courses) . "\n";

// --- Course-Faculty assignments (so Generate can assign teachers) ---
$res = $conn->query('SELECT id FROM course WHERE code IN (\'CS101\',\'IT201\',\'EE101\',\'MATH101\') ORDER BY code');
$courseIds = [];
while ($row = $res->fetch_assoc()) $courseIds[$row['id']] = true;
$res = $conn->query('SELECT id FROM faculty WHERE email IN (\'dr.ahmed@seed.edu\',\'prof.sara@seed.edu\',\'dr.raza@seed.edu\') ORDER BY id');
$facultyIds = [];
while ($row = $res->fetch_assoc()) $facultyIds[] = (int)$row['id'];
if (count($facultyIds) >= 2) {
    $res = $conn->query('SELECT id, code FROM course WHERE is_active = 1 ORDER BY id');
    $cfStmt = $conn->prepare('INSERT IGNORE INTO course_faculty (course_id, faculty_id) VALUES (?, ?)');
    while ($row = $res->fetch_assoc()) {
        $cid = (int)$row['id'];
        $cfStmt->bind_param('ii', $cid, $facultyIds[0]);
        $cfStmt->execute();
        if (count($facultyIds) > 1) {
            $cfStmt->bind_param('ii', $cid, $facultyIds[1]);
            $cfStmt->execute();
        }
    }
    echo "Course–Faculty: assigned.\n";
}

// --- Rooms ---
$rooms = [
    ['room_number' => 'R101', 'capacity' => 40, 'type' => 'classroom'],
    ['room_number' => 'R102', 'capacity' => 35, 'type' => 'classroom'],
    ['room_number' => 'LAB1', 'capacity' => 25, 'type' => 'lab'],
    ['room_number' => 'LAB2', 'capacity' => 25, 'type' => 'lab'],
    ['room_number' => 'R103', 'capacity' => 40, 'type' => 'classroom'],
    ['room_number' => 'R104', 'capacity' => 35, 'type' => 'classroom'],
    ['room_number' => 'LAB3', 'capacity' => 30, 'type' => 'lab'],
    ['room_number' => 'LAB4', 'capacity' => 30, 'type' => 'lab'],
    ['room_number' => 'HALL-A', 'capacity' => 100, 'type' => 'hall'],
    ['room_number' => 'HALL-B', 'capacity' => 120, 'type' => 'hall'],
];

// Add additional rooms up to 50 total for testing pagination
$totalRoomsTarget = 50;
for ($i = count($rooms) + 1; $i <= $totalRoomsTarget; $i++) {
    $num = 100 + $i; // start from R(101+)
    $rooms[] = [
        'room_number' => 'R' . $num,
        'capacity'    => 30 + (($i - 1) % 40),
        'type'        => 'classroom',
    ];
}
$stmt = $conn->prepare('INSERT IGNORE INTO room (room_number, capacity, room_type) VALUES (?, ?, ?)');
foreach ($rooms as $r) {
    $stmt->bind_param('sis', $r['room_number'], $r['capacity'], $r['type']);
    $stmt->execute();
}
echo "Rooms: " . count($rooms) . "\n";

// --- Academic Sessions ---
$sessionsSeed = [
    ['name' => 'Spring 2025', 'start' => '2025-02-01', 'end' => '2025-06-15'],
    ['name' => 'Fall 2025', 'start' => '2025-09-01', 'end' => '2026-01-31'],
    ['name' => 'Spring 2026', 'start' => '2026-02-01', 'end' => '2026-06-15'],
];
foreach ($sessionsSeed as $s) {
    $name = $conn->real_escape_string($s['name']);
    $start = $conn->real_escape_string($s['start']);
    $end = $conn->real_escape_string($s['end']);
    $conn->query("INSERT IGNORE INTO academic_session (name, start_date, end_date) VALUES ('$name', '$start', '$end')");
}
$countSessRes = $conn->query('SELECT COUNT(*) AS n FROM academic_session');
$sessCount = $countSessRes ? (int)$countSessRes->fetch_assoc()['n'] : count($sessionsSeed);
echo "Academic sessions: " . $sessCount . "\n";

echo "\nSeed complete. You can log in as:\n";
echo "  Admin:  admin@isp.edu.pk / admin123\n";
echo "  Faculty: dr.ahmed@seed.edu / faculty123\n";
echo "  Student: student1@seed.edu / student123\n";
$conn->close();
