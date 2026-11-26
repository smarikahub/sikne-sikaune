-- Sikne Sikaune - starter database schema
-- Import this file in phpMyAdmin: http://localhost/phpmyadmin

CREATE DATABASE IF NOT EXISTS sikne_sikaune
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE sikne_sikaune;

-- People using the platform
CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    bio           TEXT,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- List of skills that can be taught or learned
CREATE TABLE IF NOT EXISTS skills (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    name     VARCHAR(100) NOT NULL UNIQUE,
    category VARCHAR(60)
);

-- Which user offers or wants which skill
CREATE TABLE IF NOT EXISTS user_skills (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    skill_id   INT NOT NULL,
    type       ENUM('offer', 'want') NOT NULL,
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE
);

-- A request to exchange skills between two users
CREATE TABLE IF NOT EXISTS exchange_requests (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    sender_id   INT NOT NULL,
    receiver_id INT NOT NULL,
    skill_id    INT NOT NULL,
    message     TEXT,
    status      ENUM('pending', 'accepted', 'declined', 'completed') DEFAULT 'pending',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id)   REFERENCES users(id),
    FOREIGN KEY (receiver_id) REFERENCES users(id),
    FOREIGN KEY (skill_id)    REFERENCES skills(id)
);

-- Simple in-platform messages
CREATE TABLE IF NOT EXISTS messages (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    sender_id   INT NOT NULL,
    receiver_id INT NOT NULL,
    body        TEXT NOT NULL,
    sent_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id)   REFERENCES users(id),
    FOREIGN KEY (receiver_id) REFERENCES users(id)
);
