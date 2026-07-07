-- =====================================================================
-- infosec_lab (SECURED / NORMALIZED SCHEMA)
-- Changes vs. original:
--   1. users.password (plaintext) -> users.password_hash (bcrypt via PHP password_hash())
--   2. New `courses` table: removes redundant course/course_description
--      text repeated on every student row (2NF/3NF violation in original)
--   3. students.course_id -> FOREIGN KEY REFERENCES courses(id)
--   4. Added UNIQUE constraints (username, student_id, email) to stop
--      duplicate accounts/records and enforce data integrity
--   5. Added indexes on frequently-queried columns
--   6. Added a simple audit_log table (activity logging)
-- =====================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- --------------------------------------------------------
-- Table: courses  (new — removes redundancy/normalizes course data)
-- --------------------------------------------------------
CREATE TABLE `courses` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `course_name` VARCHAR(100) NOT NULL,
  `course_description` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_course_name` (`course_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `courses` (`course_name`, `course_description`) VALUES
('BSIT', 'Bachelor of Science in Information Technology'),
('BSCS', 'Bachelor of Science in Computer Science');

-- --------------------------------------------------------
-- Table: students
-- --------------------------------------------------------
CREATE TABLE `students` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `student_id` VARCHAR(50) NOT NULL,
  `fullname` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `course_id` INT(11) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_student_id` (`student_id`),
  UNIQUE KEY `uq_email` (`email`),
  KEY `idx_course_id` (`course_id`),
  CONSTRAINT `fk_students_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table: users
-- --------------------------------------------------------
CREATE TABLE `users` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(100) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Default admin account. Password is "admin123" hashed with PHP's
-- password_hash() (bcrypt) — NEVER store plaintext passwords.
-- Regenerate this yourself with: php -r "echo password_hash('admin123', PASSWORD_DEFAULT);"
INSERT INTO `users` (`username`, `password_hash`) VALUES
('admin', '$2b$10$Rnzr6.s7JR.IUPsSjJj6Qe6F6pJwq39PWeHtIwJJIkHqKGWo8a/UO');

-- --------------------------------------------------------
-- Table: audit_log  (new — basic activity logging)
-- --------------------------------------------------------
CREATE TABLE `audit_log` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `details` VARCHAR(255) DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  CONSTRAINT `fk_audit_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

COMMIT;
