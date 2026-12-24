-- Module 11: run ONCE (phpMyAdmin > hireswipe > SQL).
-- notification_settings already has UNIQUE uq_setting (user_id, role, setting_key).
USE hireswipe;
ALTER TABLE notifications
  ADD COLUMN related_id BIGINT UNSIGNED NULL AFTER type,
  ADD COLUMN event_key VARCHAR(100) NULL AFTER related_id,
  ADD UNIQUE KEY uq_notification_event (user_id, role, event_key);
