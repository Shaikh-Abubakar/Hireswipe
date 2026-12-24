-- HireSwipe: FRESH INSTALL. This drops the existing hireswipe database.
-- employer_id / seeker_id point to the PROFILE tables; user_id points to users.
DROP DATABASE IF EXISTS hireswipe;
CREATE DATABASE hireswipe CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hireswipe;

CREATE TABLE users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(60) NOT NULL,
  last_name VARCHAR(60) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(20) NULL,
  password_hash VARCHAR(255) NULL,
  failed_logins TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  auth_provider ENUM('password','google') NOT NULL DEFAULT 'password',
  phone_verified_at DATETIME NULL,
  active_role ENUM('employer','seeker') NULL,
  notifications_enabled TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_phone (phone)
) ENGINE=InnoDB;

CREATE TABLE industries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_industries_name (name)
) ENGINE=InnoDB;

CREATE TABLE company_preferences (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_preferences_name (name)
) ENGINE=InnoDB;

CREATE TABLE notification_settings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  role ENUM('employer','seeker') NOT NULL,
  setting_key VARCHAR(60) NOT NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_setting (user_id, role, setting_key),
  CONSTRAINT fk_settings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE employer_profiles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  company_name VARCHAR(255) NOT NULL,
  contact_number VARCHAR(20) NULL,
  company_email VARCHAR(190) NULL,
  address VARCHAR(255) NOT NULL,
  postal_code VARCHAR(10) NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  industry_id BIGINT UNSIGNED NOT NULL,
  position VARCHAR(255) NOT NULL,
  employment_type ENUM('full_time','part_time','internship') NOT NULL,
  salary DECIMAL(12,2) NULL,
  job_detail TEXT NOT NULL,
  logo_path VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_employer_user (user_id),
  KEY idx_employer_industry (industry_id),
  CONSTRAINT fk_employer_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_employer_industry FOREIGN KEY (industry_id) REFERENCES industries(id),
  CONSTRAINT chk_employer_salary CHECK (salary IS NULL OR salary >= 0)
) ENGINE=InnoDB;

CREATE TABLE seeker_profiles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  full_name VARCHAR(255) NOT NULL,
  age TINYINT UNSIGNED NOT NULL,
  address VARCHAR(255) NOT NULL,
  postal_code VARCHAR(10) NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  nationality VARCHAR(255) NOT NULL,
  qualification VARCHAR(255) NOT NULL,
  experience_years TINYINT UNSIGNED NOT NULL DEFAULT 0,
  expected_salary DECIMAL(12,2) NULL,
  employment_type ENUM('full_time','half_time','casual') NOT NULL,
  about TEXT NULL,
  work_type ENUM('onsite','hybrid','remote') NULL,
  picture_path VARCHAR(255) NULL,
  cv_path VARCHAR(255) NULL,
  cv_name VARCHAR(255) NULL,
  cv_size INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_seeker_user (user_id),
  KEY idx_seeker_match (employment_type, experience_years),
  CONSTRAINT fk_seeker_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT chk_seeker_age CHECK (age BETWEEN 16 AND 100),
  CONSTRAINT chk_seeker_salary CHECK (expected_salary IS NULL OR expected_salary >= 0)
) ENGINE=InnoDB;

CREATE TABLE seeker_tickets (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  seeker_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(255) NOT NULL,
  pdf_path VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  KEY idx_tickets_seeker (seeker_id),
  CONSTRAINT fk_tickets_seeker FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE seeker_industries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  seeker_id BIGINT UNSIGNED NOT NULL,
  industry_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_seeker_industry (seeker_id, industry_id),
  KEY idx_si_industry (industry_id),
  CONSTRAINT fk_si_seeker FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_si_industry FOREIGN KEY (industry_id) REFERENCES industries(id)
) ENGINE=InnoDB;

CREATE TABLE seeker_preferences (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  seeker_id BIGINT UNSIGNED NOT NULL,
  preference_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_seeker_preference (seeker_id, preference_id),
  KEY idx_sp_preference (preference_id),
  CONSTRAINT fk_sp_seeker FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_sp_preference FOREIGN KEY (preference_id) REFERENCES company_preferences(id)
) ENGINE=InnoDB;

CREATE TABLE jobs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  employer_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  position VARCHAR(255) NULL,
  employment_type ENUM('full_time','half_time','casual') NOT NULL,
  job_type VARCHAR(60) NULL,
  workplace_type ENUM('onsite','hybrid','remote') NULL,
  experience_required TINYINT UNSIGNED NOT NULL DEFAULT 0,
  salary DECIMAL(12,2) NULL,
  address VARCHAR(255) NULL,
  postal_code VARCHAR(10) NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  KEY idx_jobs_employer (employer_id),
  KEY idx_jobs_feed (is_deleted, created_at),
  KEY idx_jobs_type (employment_type),
  CONSTRAINT fk_jobs_employer FOREIGN KEY (employer_id) REFERENCES employer_profiles(id) ON DELETE CASCADE,
  CONSTRAINT chk_jobs_salary CHECK (salary IS NULL OR salary >= 0)
) ENGINE=InnoDB;

CREATE TABLE rejected_jobs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  seeker_id BIGINT UNSIGNED NOT NULL,
  job_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_rejjob (seeker_id, job_id),
  KEY idx_rejjob_job (job_id),
  CONSTRAINT fk_rejjob_seeker FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_rejjob_job FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE rejected_candidates (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  employer_id BIGINT UNSIGNED NOT NULL,
  seeker_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_rejcand (employer_id, seeker_id),
  KEY idx_rejcand_seeker (seeker_id),
  CONSTRAINT fk_rejcand_employer FOREIGN KEY (employer_id) REFERENCES employer_profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_rejcand_seeker FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE interests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  seeker_id BIGINT UNSIGNED NOT NULL,
  job_id BIGINT UNSIGNED NOT NULL,
  applied TINYINT(1) NOT NULL DEFAULT 0,
  applied_at DATETIME NULL,
  seeker_interested TINYINT(1) NOT NULL DEFAULT 0,
  employer_interested TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_interest (seeker_id, job_id),
  KEY idx_interest_job (job_id),
  CONSTRAINT fk_interest_seeker FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_interest_job FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE candidate_likes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  employer_id BIGINT UNSIGNED NOT NULL,
  seeker_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_like (employer_id, seeker_id),
  KEY idx_like_seeker (seeker_id),
  CONSTRAINT fk_like_employer FOREIGN KEY (employer_id) REFERENCES employer_profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_like_seeker FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE invitations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  employer_id BIGINT UNSIGNED NOT NULL,
  seeker_id BIGINT UNSIGNED NOT NULL,
  job_id BIGINT UNSIGNED NOT NULL,
  status ENUM('pending','accepted','declined') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_invitation (job_id, seeker_id),
  KEY idx_inv_seeker (seeker_id, status),
  KEY idx_inv_employer (employer_id, status),
  CONSTRAINT fk_inv_employer FOREIGN KEY (employer_id) REFERENCES employer_profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_inv_seeker FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_inv_job FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE interviews (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  employer_id BIGINT UNSIGNED NOT NULL,
  seeker_id BIGINT UNSIGNED NOT NULL,
  job_id BIGINT UNSIGNED NOT NULL,
  video_link VARCHAR(500) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_interview (seeker_id, job_id),
  KEY idx_int_employer (employer_id),
  KEY idx_int_job (job_id),
  CONSTRAINT fk_int_employer FOREIGN KEY (employer_id) REFERENCES employer_profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_int_seeker FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_int_job FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  role ENUM('employer','seeker') NOT NULL,
  title VARCHAR(150) NOT NULL,
  message VARCHAR(500) NOT NULL,
  type VARCHAR(50) NOT NULL,
  related_id BIGINT UNSIGNED NULL,
  event_key VARCHAR(100) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  KEY idx_notifications_inbox (user_id, role, is_read, created_at),
  UNIQUE KEY uq_notification_event (user_id, role, event_key),
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE subscriptions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  plan ENUM('trial','monthly','quarterly','yearly') NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  KEY idx_subscriptions_user (user_id, end_date),
  CONSTRAINT fk_subscriptions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT chk_subscription_dates CHECK (end_date >= start_date)
) ENGINE=InnoDB;

INSERT INTO industries (name, description) VALUES
  ('Consulting & Strategy', NULL),
  ('Design & Architecture', NULL),
  ('Education & Training', NULL),
  ('Engineering', NULL),
  ('Farming, Animal & Conservation', NULL),
  ('Government & Defence', NULL),
  ('Healthcare & Medical', NULL),
  ('Hospitality & Tourism', NULL),
  ('Human Resources & Recruitment', NULL),
  ('Information & Communication Technology', NULL),
  ('Insurance & Superannuation', NULL),
  ('Legal', NULL),
  ('Manufacturing, Transport & Logistics', NULL),
  ('Marketing & Communications', NULL),
  ('Mining, Resources & Energy', NULL),
  ('Real Estate & Property', NULL),
  ('Retail & Consumer Products', NULL),
  ('Sales', NULL);

INSERT INTO company_preferences (name) VALUES
  ('Dog friendly'),
  ('Work from home'),
  ('Remote work'),
  ('Parental leave'),
  ('Upskilling'),
  ('Learning & development'),
  ('Flexible hours'),
  ('Growth opportunities'),
  ('Travel'),
  ('Staff discounts'),
  ('Social events'),
  ('Paid parking'),
  ('Great culture'),
  ('Woman CEO'),
  ('Start-up company'),
  ('Established company'),
  ('Small company'),
  ('Large company'),
  ('Gym membership');
