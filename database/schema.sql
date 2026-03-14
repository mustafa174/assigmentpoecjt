-- Timetable Management System - Full Schema (SRS / ERD)
-- Database: isp_timetable_db
-- Run via install.php or phpMyAdmin / mysql CLI

CREATE DATABASE IF NOT EXISTS isp_timetable_db;
USE isp_timetable_db;

DROP TABLE IF EXISTS course_faculty;
DROP TABLE IF EXISTS schedule;
DROP TABLE IF EXISTS faculty;
DROP TABLE IF EXISTS student;
DROP TABLE IF EXISTS course;
DROP TABLE IF EXISTS room;
DROP TABLE IF EXISTS time_slot;
DROP TABLE IF EXISTS admin;
DROP TABLE IF EXISTS department;
DROP TABLE IF EXISTS academic_session;
DROP TABLE IF EXISTS substitution_request;
DROP TABLE IF EXISTS enrollment;

CREATE TABLE department (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    code VARCHAR(200) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE academic_session (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(64) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE admin (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(128) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(128) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE faculty (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(128) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(128) NOT NULL,
    department_id INT UNSIGNED DEFAULT NULL,
    availability_notes TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES department(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE student (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(128) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(128) NOT NULL,
    department_id INT UNSIGNED DEFAULT NULL,
    semester TINYINT UNSIGNED NOT NULL DEFAULT 1,
    section VARCHAR(32) NOT NULL DEFAULT 'A',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES department(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Course (course code, credit hours, semester, optional prerequisite)
CREATE TABLE course (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(32) NOT NULL UNIQUE,
    name VARCHAR(128) NOT NULL,
    credit_hours TINYINT UNSIGNED NOT NULL DEFAULT 3,
    semester TINYINT UNSIGNED NOT NULL DEFAULT 1,
    department_id INT UNSIGNED DEFAULT NULL,
    sessions_per_week TINYINT UNSIGNED NOT NULL DEFAULT 3,
    is_active TINYINT(1) DEFAULT 1,
    prerequisite_course_id INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES department(id) ON DELETE SET NULL,
    FOREIGN KEY (prerequisite_course_id) REFERENCES course(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Room (room number, capacity, type)
CREATE TABLE room (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_number VARCHAR(32) NOT NULL UNIQUE,
    capacity INT UNSIGNED NOT NULL DEFAULT 30,
    room_type ENUM('classroom', 'lab', 'hall') NOT NULL DEFAULT 'classroom',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- TimeSlot (days, start/end times)
CREATE TABLE time_slot (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    day_of_week TINYINT UNSIGNED NOT NULL COMMENT '1=Mon..7=Sun',
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    slot_label VARCHAR(32) NOT NULL,
    UNIQUE KEY uq_slot (day_of_week, start_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Schedule (master table: links course, faculty, room, time_slot, section/semester)
-- Which faculty can teach which course (for generator)
CREATE TABLE course_faculty (
    course_id INT UNSIGNED NOT NULL,
    faculty_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (course_id, faculty_id),
    FOREIGN KEY (course_id) REFERENCES course(id) ON DELETE CASCADE,
    FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE schedule (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    academic_session_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    faculty_id INT UNSIGNED NOT NULL,
    room_id INT UNSIGNED NOT NULL,
    time_slot_id INT UNSIGNED NOT NULL,
    semester TINYINT UNSIGNED NOT NULL,
    section VARCHAR(32) NOT NULL DEFAULT 'A',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (academic_session_id) REFERENCES academic_session(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES course(id) ON DELETE CASCADE,
    FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES room(id) ON DELETE CASCADE,
    FOREIGN KEY (time_slot_id) REFERENCES time_slot(id) ON DELETE CASCADE,
    UNIQUE KEY uq_room_slot (academic_session_id, room_id, time_slot_id),
    UNIQUE KEY uq_faculty_slot (academic_session_id, faculty_id, time_slot_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Student course enrollment (per academic session)
CREATE TABLE enrollment (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    academic_session_id INT UNSIGNED NOT NULL,
    status ENUM('enrolled', 'dropped') NOT NULL DEFAULT 'enrolled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_enrollment (student_id, course_id, academic_session_id),
    FOREIGN KEY (student_id) REFERENCES student(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES course(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_session_id) REFERENCES academic_session(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Substitution requests (faculty)
CREATE TABLE substitution_request (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    faculty_id INT UNSIGNED NOT NULL,
    schedule_id INT UNSIGNED NOT NULL,
    requested_date DATE NOT NULL,
    reason TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    admin_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE,
    FOREIGN KEY (schedule_id) REFERENCES schedule(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default admin is inserted by install.php with hashed password (admin123)

-- Seed sample time slots (Mon–Fri, 8–5)
INSERT INTO time_slot (day_of_week, start_time, end_time, slot_label) VALUES
(1,'08:00:00','08:50:00','Mon-1'),(1,'09:00:00','09:50:00','Mon-2'),(1,'10:00:00','10:50:00','Mon-3'),(1,'11:00:00','11:50:00','Mon-4'),(1,'12:00:00','12:50:00','Mon-5'),
(2,'08:00:00','08:50:00','Tue-1'),(2,'09:00:00','09:50:00','Tue-2'),(2,'10:00:00','10:50:00','Tue-3'),(2,'11:00:00','11:50:00','Tue-4'),(2,'12:00:00','12:50:00','Tue-5'),
(3,'08:00:00','08:50:00','Wed-1'),(3,'09:00:00','09:50:00','Wed-2'),(3,'10:00:00','10:50:00','Wed-3'),(3,'11:00:00','11:50:00','Wed-4'),(3,'12:00:00','12:50:00','Wed-5'),
(4,'08:00:00','08:50:00','Thu-1'),(4,'09:00:00','09:50:00','Thu-2'),(4,'10:00:00','10:50:00','Thu-3'),(4,'11:00:00','11:50:00','Thu-4'),(4,'12:00:00','12:50:00','Thu-5'),
(5,'08:00:00','08:50:00','Fri-1'),(5,'09:00:00','09:50:00','Fri-2'),(5,'10:00:00','10:50:00','Fri-3'),(5,'11:00:00','11:50:00','Fri-4'),(5,'12:00:00','12:50:00','Fri-5');
