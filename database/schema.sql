-- ============================================================
-- StudyBuddy – Database Schema
-- Run once to set up the database from scratch.
-- Usage: mysql -u root -p < database/schema.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS studybuddy
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE studybuddy;

-- ── users ────────────────────────────────────────────────────────
-- account_status: students/admins default to 'approved'
--                 tutors default to 'pending' (await admin review)
CREATE TABLE IF NOT EXISTS users (
    id             INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    name           VARCHAR(100)    NOT NULL,
    email          VARCHAR(150)    NOT NULL,
    password       VARCHAR(255)    NOT NULL,
    role           ENUM('student','tutor','admin') NOT NULL DEFAULT 'student',
    account_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved',
    created_at     TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_account_status (account_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── tutors ───────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS tutors (
    id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    subject VARCHAR(150) NOT NULL,
    bio     TEXT,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tutors_user (user_id),
    CONSTRAINT fk_tutors_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── availability ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS availability (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    tutor_id   INT UNSIGNED NOT NULL,
    date       DATE         NOT NULL,
    start_time TIME         NOT NULL,
    end_time   TIME         NOT NULL,
    mode       ENUM('Online','Face-to-face') NOT NULL DEFAULT 'Online',
    status     ENUM('open','reserved')       NOT NULL DEFAULT 'open',
    PRIMARY KEY (id),
    KEY idx_availability_tutor  (tutor_id),
    KEY idx_availability_date   (date),
    KEY idx_availability_status (status),
    CONSTRAINT fk_availability_tutor FOREIGN KEY (tutor_id)
        REFERENCES tutors(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── bookings ─────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS bookings (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id       INT UNSIGNED NOT NULL,
    tutor_id         INT UNSIGNED NOT NULL,
    availability_id  INT UNSIGNED NOT NULL,
    notes            TEXT,
    status           ENUM('pending','approved','cancelled','completed')
                     NOT NULL DEFAULT 'pending',
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_bookings_student      (student_id),
    KEY idx_bookings_tutor        (tutor_id),
    KEY idx_bookings_status       (status),
    KEY idx_bookings_availability (availability_id),
    CONSTRAINT fk_bookings_student      FOREIGN KEY (student_id)      REFERENCES users(id)        ON DELETE CASCADE,
    CONSTRAINT fk_bookings_tutor        FOREIGN KEY (tutor_id)        REFERENCES tutors(id)       ON DELETE CASCADE,
    CONSTRAINT fk_bookings_availability FOREIGN KEY (availability_id) REFERENCES availability(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- Seed Data  (all passwords = "password")
-- ============================================================

-- Admin (account_status = approved)
INSERT INTO users (name, email, password, role, account_status) VALUES
('Admin', 'admin@studybuddy.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'admin', 'approved');

-- Tutors (pre-approved for demo)
INSERT INTO users (name, email, password, role, account_status) VALUES
('Maria Santos', 'maria@studybuddy.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'tutor', 'approved'),
('John Reyes', 'john@studybuddy.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'tutor', 'approved');

INSERT INTO tutors (user_id, subject, bio) VALUES
(2, 'Mathematics',
 'Passionate math tutor with 3 years of experience helping students conquer algebra, calculus, and statistics.'),
(3, 'Science & Physics',
 'Engineering graduate who loves making complex science concepts easy to understand.');

-- Student (account_status = approved)
INSERT INTO users (name, email, password, role, account_status) VALUES
('Juan dela Cruz', 'juan@studybuddy.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'student', 'approved');

-- Sample availability (future dates)
INSERT INTO availability (tutor_id, date, start_time, end_time, mode) VALUES
(1, DATE_ADD(CURDATE(), INTERVAL 1 DAY),  '14:00:00', '16:00:00', 'Online'),
(1, DATE_ADD(CURDATE(), INTERVAL 2 DAY),  '09:00:00', '11:00:00', 'Face-to-face'),
(1, DATE_ADD(CURDATE(), INTERVAL 4 DAY),  '15:00:00', '17:00:00', 'Online'),
(2, DATE_ADD(CURDATE(), INTERVAL 1 DAY),  '10:00:00', '12:00:00', 'Online'),
(2, DATE_ADD(CURDATE(), INTERVAL 3 DAY),  '13:00:00', '15:00:00', 'Face-to-face');

-- ============================================================
-- Migration: Run this block if upgrading an existing install
-- ============================================================
-- ALTER TABLE users ADD COLUMN account_status ENUM('pending','approved','rejected')
--   NOT NULL DEFAULT 'approved' AFTER role;
-- ALTER TABLE users ADD KEY idx_users_account_status (account_status);
-- UPDATE users SET account_status = 'approved' WHERE role IN ('student','admin');
-- UPDATE users SET account_status = 'approved' WHERE role = 'tutor'; -- set existing tutors as approved