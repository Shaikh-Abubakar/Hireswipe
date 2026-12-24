USE hireswipe;
ALTER TABLE interests ADD COLUMN applied_at DATETIME NULL AFTER applied;
UPDATE interests SET applied_at = updated_at, updated_at = updated_at WHERE applied = 1;
