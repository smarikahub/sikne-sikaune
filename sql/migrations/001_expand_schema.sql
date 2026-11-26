-- Migration 001 - expand schema for the full Sikne Sikaune feature set
-- Applies on top of the original 5 tables. Nothing is dropped or renamed.

-- 1. users: roles, account status, profile fields
ALTER TABLE users
  ADD COLUMN role ENUM('student','admin') NOT NULL DEFAULT 'student' AFTER email,
  ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER role,
  ADD COLUMN department VARCHAR(100) NULL AFTER bio,
  ADD COLUMN year_of_study TINYINT UNSIGNED NULL AFTER department,
  ADD COLUMN profile_picture VARCHAR(255) NULL AFTER year_of_study,
  ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- 2. skills: admin-managed catalogue
ALTER TABLE skills
  ADD COLUMN description TEXT NULL AFTER category,
  ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER description,
  ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

-- 3. user_skills: proficiency level (needed by the matching algorithm)
ALTER TABLE user_skills
  ADD COLUMN level ENUM('Beginner','Intermediate','Advanced') NOT NULL DEFAULT 'Beginner' AFTER type,
  ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD UNIQUE KEY uq_user_skill_type (user_id, skill_id, type);

-- 4. weekly availability
CREATE TABLE IF NOT EXISTS user_availability (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  day_of_week TINYINT UNSIGNED NOT NULL COMMENT '0=Sunday through 6=Saturday',
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_slot (user_id, day_of_week, start_time),
  CONSTRAINT fk_avail_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT chk_avail_time CHECK (end_time > start_time),
  CONSTRAINT chk_avail_day CHECK (day_of_week BETWEEN 0 AND 6)
);

-- 5. exchange groups: supports two-way and three-way (DFS cycle) exchanges
CREATE TABLE IF NOT EXISTS exchange_groups (
  id INT AUTO_INCREMENT PRIMARY KEY,
  status ENUM('proposed','active','completed','cancelled') NOT NULL DEFAULT 'proposed',
  cycle_length TINYINT UNSIGNED NOT NULL DEFAULT 2,
  created_by INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_group_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS exchange_group_members (
  id INT AUTO_INCREMENT PRIMARY KEY,
  group_id INT NOT NULL,
  user_id INT NOT NULL,
  gives_skill_id INT NOT NULL,
  receives_skill_id INT NOT NULL,
  sequence_no TINYINT UNSIGNED NOT NULL DEFAULT 1,
  UNIQUE KEY uq_group_user (group_id, user_id),
  CONSTRAINT fk_gm_group FOREIGN KEY (group_id) REFERENCES exchange_groups(id) ON DELETE CASCADE,
  CONSTRAINT fk_gm_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_gm_gives FOREIGN KEY (gives_skill_id) REFERENCES skills(id),
  CONSTRAINT fk_gm_receives FOREIGN KEY (receives_skill_id) REFERENCES skills(id)
);

-- 6. exchange_requests: offered skill, group link, response time
--    skill_id keeps its meaning: the skill the sender is asking for.
ALTER TABLE exchange_requests
  ADD COLUMN offered_skill_id INT NULL AFTER skill_id,
  ADD COLUMN group_id INT NULL AFTER offered_skill_id,
  ADD COLUMN responded_at TIMESTAMP NULL AFTER status,
  ADD CONSTRAINT fk_er_offered FOREIGN KEY (offered_skill_id) REFERENCES skills(id),
  ADD CONSTRAINT fk_er_group FOREIGN KEY (group_id) REFERENCES exchange_groups(id) ON DELETE SET NULL;

-- 7. conversations, so messages can be grouped into threads
CREATE TABLE IF NOT EXISTS conversations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_one_id INT NOT NULL,
  user_two_id INT NOT NULL,
  exchange_request_id INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pair (user_one_id, user_two_id),
  CONSTRAINT fk_conv_u1 FOREIGN KEY (user_one_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_conv_u2 FOREIGN KEY (user_two_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_conv_req FOREIGN KEY (exchange_request_id) REFERENCES exchange_requests(id) ON DELETE SET NULL,
  CONSTRAINT chk_pair_order CHECK (user_one_id < user_two_id)
);

ALTER TABLE messages
  ADD COLUMN conversation_id INT NULL AFTER id,
  ADD COLUMN read_at TIMESTAMP NULL AFTER sent_at,
  ADD CONSTRAINT fk_msg_conv FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE;

-- 8. learning sessions
CREATE TABLE IF NOT EXISTS learning_sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  exchange_request_id INT NULL,
  group_id INT NULL,
  host_id INT NOT NULL,
  learner_id INT NOT NULL,
  skill_id INT NOT NULL,
  scheduled_start DATETIME NOT NULL,
  duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  session_mode ENUM('online','in_person') NOT NULL DEFAULT 'online',
  location VARCHAR(255) NULL,
  meeting_link VARCHAR(255) NULL,
  status ENUM('scheduled','completed','cancelled','no_show') NOT NULL DEFAULT 'scheduled',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ls_req FOREIGN KEY (exchange_request_id) REFERENCES exchange_requests(id) ON DELETE SET NULL,
  CONSTRAINT fk_ls_group FOREIGN KEY (group_id) REFERENCES exchange_groups(id) ON DELETE SET NULL,
  CONSTRAINT fk_ls_host FOREIGN KEY (host_id) REFERENCES users(id),
  CONSTRAINT fk_ls_learner FOREIGN KEY (learner_id) REFERENCES users(id),
  CONSTRAINT fk_ls_skill FOREIGN KEY (skill_id) REFERENCES skills(id),
  CONSTRAINT chk_ls_people CHECK (host_id <> learner_id)
);

-- 9. feedback and ratings (also feeds the matching score)
CREATE TABLE IF NOT EXISTS reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  session_id INT NOT NULL,
  reviewer_id INT NOT NULL,
  reviewee_id INT NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_review (session_id, reviewer_id),
  CONSTRAINT fk_rev_session FOREIGN KEY (session_id) REFERENCES learning_sessions(id) ON DELETE CASCADE,
  CONSTRAINT fk_rev_reviewer FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_rev_reviewee FOREIGN KEY (reviewee_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT chk_rating CHECK (rating BETWEEN 1 AND 5),
  CONSTRAINT chk_review_people CHECK (reviewer_id <> reviewee_id)
);
