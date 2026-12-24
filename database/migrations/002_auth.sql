-- Module 2: failed-login lockout. Run ONCE on the hireswipe database.
ALTER TABLE users
  ADD COLUMN failed_logins TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER password_hash,
  ADD COLUMN locked_until DATETIME NULL AFTER failed_logins;
