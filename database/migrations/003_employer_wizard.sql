-- Module 3: company name and position allow 255 characters. Run ONCE on the hireswipe database.
ALTER TABLE employer_profiles
  MODIFY company_name VARCHAR(255) NOT NULL,
  MODIFY position VARCHAR(255) NOT NULL;
