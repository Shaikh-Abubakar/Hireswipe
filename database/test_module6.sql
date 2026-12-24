-- TEST DATA ONLY. Run in phpMyAdmin with the hireswipe database selected.
SET @email = 'seeker@example.com';   -- email of the seeker you are testing with
SET @job_id = 1;                     -- a job owned by ANOTHER account

-- The job's employer likes this seeker (inserts nothing if the job is the seeker's own).
INSERT INTO candidate_likes (employer_id, seeker_id)
SELECT j.employer_id, s.id
FROM jobs j
JOIN employer_profiles e ON e.id = j.employer_id
JOIN seeker_profiles s
JOIN users u ON u.id = s.user_id
WHERE j.id = @job_id AND u.email = @email AND e.user_id <> u.id
ON DUPLICATE KEY UPDATE is_deleted = 0;

-- After pressing Interested:
SELECT * FROM interests WHERE job_id = @job_id;
SELECT * FROM interviews WHERE job_id = @job_id;
SELECT user_id, role, type, title, message FROM notifications ORDER BY id DESC LIMIT 4;

-- To repeat the test, select and run these separately:
-- DELETE i FROM interviews i JOIN seeker_profiles s ON s.id = i.seeker_id JOIN users u ON u.id = s.user_id WHERE u.email = @email AND i.job_id = @job_id;
-- DELETE i FROM interests i JOIN seeker_profiles s ON s.id = i.seeker_id JOIN users u ON u.id = s.user_id WHERE u.email = @email AND i.job_id = @job_id;
