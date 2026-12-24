-- Module 9: run ONCE (phpMyAdmin > hireswipe > SQL).
-- One invitation per job and person is already enforced by UNIQUE uq_invitation.
-- These triggers also refuse an invitation when an interview already exists.
USE hireswipe;
DELIMITER $$
CREATE TRIGGER invitations_check_insert BEFORE INSERT ON invitations FOR EACH ROW
BEGIN
  IF EXISTS (SELECT 1 FROM interviews WHERE seeker_id = NEW.seeker_id AND job_id = NEW.job_id AND is_deleted = 0) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Interview already exists';
  END IF;
END$$
-- Only when a deleted invitation is brought back, so accept and decline still work.
CREATE TRIGGER invitations_check_restore BEFORE UPDATE ON invitations FOR EACH ROW
BEGIN
  IF OLD.is_deleted = 1 AND NEW.is_deleted = 0
     AND EXISTS (SELECT 1 FROM interviews WHERE seeker_id = NEW.seeker_id AND job_id = NEW.job_id AND is_deleted = 0) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Interview already exists';
  END IF;
END$$
DELIMITER ;
