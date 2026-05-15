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

-- ── tutor_qualifications ─────────────────────────────────────────
-- Store tutor qualifications, certifications, and verification status
CREATE TABLE IF NOT EXISTS tutor_qualifications (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    tutor_id     INT UNSIGNED NOT NULL,
    qualification VARCHAR(200) NOT NULL,
    description  TEXT,
    verified     BOOLEAN DEFAULT FALSE,
    verified_by  INT UNSIGNED,
    verified_at  TIMESTAMP NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tutor_qualifications_tutor (tutor_id),
    CONSTRAINT fk_tutor_qual_tutor FOREIGN KEY (tutor_id)
        REFERENCES tutors(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── student_schedules ────────────────────────────────────────────
-- Track student class schedules to prevent conflicts
CREATE TABLE IF NOT EXISTS student_schedules (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id   INT UNSIGNED NOT NULL,
    class_name   VARCHAR(150) NOT NULL,
    day_of_week  ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'),
    start_time   TIME NOT NULL,
    end_time     TIME NOT NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_student_schedules_student (student_id),
    CONSTRAINT fk_student_sched_student FOREIGN KEY (student_id)
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── ratings_reviews ──────────────────────────────────────────────
-- Store feedback and ratings for tutors and sessions
CREATE TABLE IF NOT EXISTS ratings_reviews (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id       INT UNSIGNED NOT NULL,
    from_user_id     INT UNSIGNED NOT NULL,
    to_user_id       INT UNSIGNED NOT NULL,
    rating           TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 5),
    review_text      TEXT,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ratings_booking (booking_id),
    KEY idx_ratings_from_user (from_user_id),
    KEY idx_ratings_to_user (to_user_id),
    CONSTRAINT fk_ratings_booking FOREIGN KEY (booking_id)
        REFERENCES bookings(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_ratings_from FOREIGN KEY (from_user_id)
        REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_ratings_to FOREIGN KEY (to_user_id)
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── messages ─────────────────────────────────────────────────────
-- Direct messaging between students and tutors
CREATE TABLE IF NOT EXISTS messages (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    from_user_id INT UNSIGNED NOT NULL,
    to_user_id   INT UNSIGNED NOT NULL,
    booking_id   INT UNSIGNED,
    subject      VARCHAR(200),
    message_text TEXT NOT NULL,
    is_read      BOOLEAN DEFAULT FALSE,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_messages_from (from_user_id),
    KEY idx_messages_to (to_user_id),
    KEY idx_messages_booking (booking_id),
    KEY idx_messages_is_read (is_read),
    CONSTRAINT fk_messages_from FOREIGN KEY (from_user_id)
        REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_messages_to FOREIGN KEY (to_user_id)
        REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_messages_booking FOREIGN KEY (booking_id)
        REFERENCES bookings(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── notifications ────────────────────────────────────────────────
-- Generic notification system for reminders and updates
CREATE TABLE IF NOT EXISTS notifications (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED NOT NULL,
    notification_type VARCHAR(50) NOT NULL,
    title           VARCHAR(200) NOT NULL,
    message         TEXT,
    related_booking_id INT UNSIGNED,
    is_read         BOOLEAN DEFAULT FALSE,
    action_url      VARCHAR(500),
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at      TIMESTAMP NULL,
    PRIMARY KEY (id),
    KEY idx_notifications_user (user_id),
    KEY idx_notifications_type (notification_type),
    KEY idx_notifications_is_read (is_read),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── attendance_logs ──────────────────────────────────────────────
-- Track session attendance and reliability
CREATE TABLE IF NOT EXISTS attendance_logs (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id   INT UNSIGNED NOT NULL,
    attended_by  INT UNSIGNED,
    status       ENUM('attended','absent','rescheduled') NOT NULL,
    notes        TEXT,
    logged_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_attendance_booking (booking_id),
    KEY idx_attendance_attended_by (attended_by),
    CONSTRAINT fk_attendance_booking FOREIGN KEY (booking_id)
        REFERENCES bookings(id) ON DELETE CASCADE,
    CONSTRAINT fk_attendance_user FOREIGN KEY (attended_by)
        REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── waitlist ──────────────────────────────────────────────────────
-- Waitlist for when no tutors are available
CREATE TABLE IF NOT EXISTS waitlist (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id  INT UNSIGNED NOT NULL,
    subject     VARCHAR(150) NOT NULL,
    preferred_date DATE,
    preferred_start_time TIME,
    preferred_end_time TIME,
    mode        ENUM('Online','Face-to-face') DEFAULT 'Online',
    notes       TEXT,
    status      ENUM('active','matched','cancelled') NOT NULL DEFAULT 'active',
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    matched_at  TIMESTAMP NULL,
    PRIMARY KEY (id),
    KEY idx_waitlist_student (student_id),
    KEY idx_waitlist_status (status),
    CONSTRAINT fk_waitlist_student FOREIGN KEY (student_id)
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── booking_rescheduling ─────────────────────────────────────────
-- Track booking rescheduling history
CREATE TABLE IF NOT EXISTS booking_rescheduling (
    id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id           INT UNSIGNED NOT NULL,
    original_availability_id INT UNSIGNED,
    new_availability_id  INT UNSIGNED,
    reason               VARCHAR(255),
    requested_by         INT UNSIGNED NOT NULL,
    status               ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_reschedule_booking (booking_id),
    KEY idx_reschedule_requested_by (requested_by),
    CONSTRAINT fk_reschedule_booking FOREIGN KEY (booking_id)
        REFERENCES bookings(id) ON DELETE CASCADE,
    CONSTRAINT fk_reschedule_requested FOREIGN KEY (requested_by)
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── privacy_consent ──────────────────────────────────────────────
-- Track user privacy consent and data handling agreements
CREATE TABLE IF NOT EXISTS privacy_consent (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED NOT NULL,
    consent_type    VARCHAR(100) NOT NULL,
    consent_given   BOOLEAN NOT NULL,
    ip_address      VARCHAR(45),
    user_agent      TEXT,
    consented_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_privacy_user_type (user_id, consent_type),
    KEY idx_privacy_user (user_id),
    CONSTRAINT fk_privacy_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Migration: Run this block if upgrading an existing install
-- ============================================================
-- ALTER TABLE users ADD COLUMN account_status ENUM('pending','approved','rejected')
--   NOT NULL DEFAULT 'approved' AFTER role;
-- ALTER TABLE users ADD KEY idx_users_account_status (account_status);
-- UPDATE users SET account_status = 'approved' WHERE role IN ('student','admin');
-- UPDATE users SET account_status = 'approved' WHERE role = 'tutor'; -- set existing tutors as approved