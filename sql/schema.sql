-- Sikne Sikaune schema
-- Run this in MySQL to (re)create the database structure.

CREATE DATABASE IF NOT EXISTS sikne_sikaune
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE sikne_sikaune;

CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(80)  NOT NULL,
    email         VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS skills (
    id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name     VARCHAR(60)  NOT NULL UNIQUE,
    category VARCHAR(40)  NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS user_skills (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    skill_id   INT UNSIGNED NOT NULL,
    type       ENUM('teach','want') NOT NULL,
    level      ENUM('beginner','intermediate','advanced') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE,
    UNIQUE KEY one_per_user_skill_type (user_id, skill_id, type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO skills (name, category) VALUES
('Canva', 'Design'),
('Photoshop', 'Design'),
('Poster design', 'Design'),
('Video editing', 'Design'),
('Photography', 'Design'),
('Excel', 'Tech'),
('Python', 'Tech'),
('Web development', 'Tech'),
('Data entry', 'Tech'),
('Statistics', 'Tech'),
('English', 'Languages'),
('Nepali', 'Languages'),
('Hindi', 'Languages'),
('Mathematics', 'Academics'),
('Science', 'Academics'),
('Public speaking', 'Academics'),
('Guitar', 'Creative'),
('Drawing', 'Creative'),
('Writing', 'Creative');
