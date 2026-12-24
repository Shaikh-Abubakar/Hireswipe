-- Module 5: run ONCE on the hireswipe database.
-- position is not on the Post Job form; titles may be 255 characters.
ALTER TABLE jobs
  MODIFY position VARCHAR(160) NULL,
  MODIFY title VARCHAR(255) NOT NULL;
