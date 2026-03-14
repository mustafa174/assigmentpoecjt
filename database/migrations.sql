-- Migrations: ensure tables that may be missing on old schema are created.
-- Run after schema.sql during Refresh. Uses IF NOT EXISTS so safe with current schema.

USE isp_timetable_db;

-- Course–faculty assignment table (required for timetable generator).
-- If schema.sql is old and did not include this table, it will be created here.
CREATE TABLE IF NOT EXISTS course_faculty (
    course_id INT UNSIGNED NOT NULL,
    faculty_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (course_id, faculty_id),
    FOREIGN KEY (course_id) REFERENCES course(id) ON DELETE CASCADE,
    FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
