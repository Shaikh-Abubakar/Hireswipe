-- Module 11: store a PIN code with each profile and job location. Run ONCE.
ALTER TABLE employer_profiles
  ADD postal_code VARCHAR(10) NULL AFTER address;

ALTER TABLE seeker_profiles
  ADD postal_code VARCHAR(10) NULL AFTER address;

ALTER TABLE jobs
  ADD postal_code VARCHAR(10) NULL AFTER address;
