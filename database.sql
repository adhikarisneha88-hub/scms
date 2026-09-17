-- =====================================================================
-- Student Complaint Management System — Database Setup (rewrite)
-- One database, six normalized tables. Import this in phpMyAdmin
-- (SQL tab) or via `mysql -u root -p < database.sql`.
--
-- WARNING: This DROPS and recreates the `scms` database. If you have
-- data from a previous version of this project you want to keep,
-- back it up first.
-- =====================================================================

DROP DATABASE IF EXISTS scms;
CREATE DATABASE scms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE scms;

-- ============================================================
-- users
-- One row per account (both students and the admin). An account
-- is created the moment a membership request is submitted, but a
-- student cannot use the portal until their request is Accepted
-- (see membership_requests below).
-- ============================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('student','admin') NOT NULL DEFAULT 'student',
    remember_token VARCHAR(64) DEFAULT NULL,
    remember_expires DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- ============================================================
-- membership_requests
-- One request per user. Its status gates portal access:
--   Pending  -> account exists, cannot use the portal yet
--   Accepted -> full student portal access
--   Rejected -> account exists, portal access denied, shown a
--               rejection message
-- ============================================================
CREATE TABLE membership_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    status ENUM('Pending','Accepted','Rejected') NOT NULL DEFAULT 'Pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_membership_user (user_id),
    CONSTRAINT fk_membership_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_membership_status (status)
) ENGINE=InnoDB;

-- ============================================================
-- complaints
-- Only the fields the system actually needs. Whether a complaint
-- is public lives in public_comments (below), not here, so there
-- is exactly one source of truth for publication state.
-- ============================================================
CREATE TABLE complaints (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    content TEXT NOT NULL,
    status ENUM('New','Under Review','Resolved','Rejected') NOT NULL DEFAULT 'New',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_complaints_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_complaints_student (student_id),
    INDEX idx_complaints_status (status)
) ENGINE=InnoDB;

-- ============================================================
-- feedback
-- One admin feedback record per complaint. Kept separate from
-- `complaints` per the requested normalized schema; also read by
-- the public comments feed (still shown with no student identity).
-- ============================================================
CREATE TABLE feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    complaint_id INT NOT NULL,
    content TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_feedback_complaint (complaint_id),
    CONSTRAINT fk_feedback_complaint FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- public_comments
-- A complaint becomes "public" by having a row here. Removing the
-- row (admin "unpublish") makes it private again and cascades to
-- delete any reactions tied to it — no duplicate public/private
-- flag anywhere else.
-- ============================================================
CREATE TABLE public_comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    complaint_id INT NOT NULL,
    published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_public_complaint (complaint_id),
    CONSTRAINT fk_public_complaint FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- reactions
-- One current reaction per student per public comment. Toggling
-- logic (support -> unsupport -> none) is enforced in PHP using
-- this unique key.
-- ============================================================
CREATE TABLE reactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    public_comment_id INT NOT NULL,
    student_id INT NOT NULL,
    reaction_type ENUM('Support','Unsupport') NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_reaction_student (public_comment_id, student_id),
    CONSTRAINT fk_reaction_comment FOREIGN KEY (public_comment_id) REFERENCES public_comments(id) ON DELETE CASCADE,
    CONSTRAINT fk_reaction_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- Seed one admin account so you can log in immediately.
-- Username: admin   Temporary password: ChangeMe#2026
-- CHANGE THIS PASSWORD the first time you log in (Admin -> Profile).
-- ============================================================
INSERT INTO users (full_name, username, email, password, role)
VALUES (
    'System Administrator',
    'admin',
    'admin@scms.local',
    '$2b$10$lgw68IMyJeJjr4aqn0sXluWKvVW5U3e1k3P1AbEURbfqb2IfJX6/m',
    'admin'
);
