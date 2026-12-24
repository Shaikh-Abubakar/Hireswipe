-- Optional local discovery fixtures. Run once after database/schema.sql.
-- These rows are listings, not login accounts; register a separate test account.
USE hireswipe;

INSERT IGNORE INTO users
  (first_name, last_name, email, phone, password_hash, phone_verified_at)
VALUES
  ('Demo', 'Employer', 'demo-employer@example.test', '+919800000001', NULL, NOW()),
  ('Demo', 'Candidate', 'demo-candidate@example.test', '+919800000002', NULL, NOW());

SET @employer_user = (SELECT id FROM users WHERE email = 'demo-employer@example.test');
SET @seeker_user = (SELECT id FROM users WHERE email = 'demo-candidate@example.test');
SET @industry_id = (SELECT id FROM industries WHERE name = 'Information & Communication Technology' LIMIT 1);

INSERT INTO employer_profiles
  (user_id, company_name, contact_number, company_email, address, postal_code, industry_id,
   position, employment_type, salary, job_detail)
SELECT @employer_user, 'Demo Technology Co.', '+919800000001', 'jobs@example.test',
       'MG Road, Bengaluru', '560001', @industry_id, 'Hiring Manager', 'full_time',
       75000, 'Looking for a motivated software developer.'
WHERE @employer_user IS NOT NULL AND @industry_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM employer_profiles WHERE user_id = @employer_user);

INSERT INTO seeker_profiles
  (user_id, full_name, age, address, postal_code, nationality, qualification,
   experience_years, expected_salary, employment_type, about)
SELECT @seeker_user, 'Demo Candidate', 26, 'Indiranagar, Bengaluru', '560038',
       'Indian', 'B.Tech', 3, 60000, 'full_time', 'Example candidate profile for local testing.'
WHERE @seeker_user IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM seeker_profiles WHERE user_id = @seeker_user);

SET @employer_id = (SELECT id FROM employer_profiles WHERE user_id = @employer_user AND is_deleted = 0);
SET @seeker_id = (SELECT id FROM seeker_profiles WHERE user_id = @seeker_user AND is_deleted = 0);

INSERT INTO jobs
  (employer_id, title, description, employment_type, job_type, workplace_type,
   experience_required, salary, address, postal_code)
SELECT @employer_id, 'Software Developer', 'Build and maintain web applications.',
       'full_time', 'Full time', 'hybrid', 2, 70000, 'MG Road, Bengaluru', '560001'
WHERE @employer_id IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM jobs WHERE employer_id = @employer_id AND title = 'Software Developer' AND is_deleted = 0
  );

INSERT INTO seeker_industries (seeker_id, industry_id)
SELECT @seeker_id, @industry_id
WHERE @seeker_id IS NOT NULL AND @industry_id IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM seeker_industries
    WHERE seeker_id = @seeker_id AND industry_id = @industry_id AND is_deleted = 0
  )
ON DUPLICATE KEY UPDATE is_deleted = 0;
