-- Sikne Sikaune database schema
-- XAMPP / MySQL 8.x
-- Run this file once in phpMyAdmin (SQL tab) or with the mysql client
-- to create a fresh database. It does not contain user accounts or passwords.

CREATE DATABASE IF NOT EXISTS sikne_sikaune
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_0900_ai_ci;

USE sikne_sikaune;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(80) NOT NULL,
    email VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    teaching_status ENUM('available', 'not_available') NOT NULL DEFAULT 'available',
    suspended_until DATETIME DEFAULT NULL,
    suspension_reason VARCHAR(255) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS skills (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(60) NOT NULL,
    category VARCHAR(40) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY name (name)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS user_skills (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    skill_id INT UNSIGNED NOT NULL,
    type ENUM('teach', 'want') NOT NULL,
    level ENUM('beginner', 'intermediate', 'advanced') NOT NULL,
    target_level ENUM('beginner', 'intermediate', 'advanced') DEFAULT NULL,
    description VARCHAR(250) DEFAULT NULL,
    priority ENUM('low', 'medium', 'high') DEFAULT NULL,
    experience VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY one_per_user_skill_type (user_id, skill_id, type),
    KEY idx_user_skills_skill_id (skill_id),
    CONSTRAINT fk_user_skills_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_user_skills_skill
        FOREIGN KEY (skill_id) REFERENCES skills(id)
        ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_0900_ai_ci;

-- Starter catalogue. Safe to run again: existing skill names are skipped.
INSERT IGNORE INTO skills (id, name, category) VALUES
(1, 'Canva', 'Design'),
(2, 'Photoshop', 'Design'),
(3, 'Poster design', 'Design'),
(4, 'Video editing', 'Design'),
(5, 'Photography', 'Design'),
(6, 'Excel', 'Tech'),
(7, 'Python', 'Tech'),
(8, 'Web development', 'Tech'),
(9, 'Data entry', 'Tech'),
(10, 'Statistics', 'Tech'),
(11, 'English', 'Languages'),
(12, 'Nepali', 'Languages'),
(13, 'Hindi', 'Languages'),
(14, 'Mathematics', 'Academics'),
(15, 'Science', 'Academics'),
(16, 'Public speaking', 'Academics'),
(17, 'Guitar', 'Creative'),
(18, 'Drawing', 'Creative'),
(19, 'Writing', 'Creative'),
(20, 'SEO', 'Design'),
(21, 'cooking', 'lifestyle'),
(22, 'Baking', 'lifestyle'),
(23, 'Meal Prep', 'lifestyle'),
(24, 'CEE', 'Entrance');