-- Change the email to your test seeker. Needs a job posted by ANOTHER user.
USE hireswipe;
INSERT INTO invitations (employer_id, seeker_id, job_id)
SELECT j.employer_id, s.id, j.id
FROM users u
JOIN seeker_profiles s ON s.user_id = u.id AND s.is_deleted = 0
JOIN jobs j ON j.is_deleted = 0
JOIN employer_profiles p ON p.id = j.employer_id AND p.is_deleted = 0 AND p.user_id <> u.id
WHERE u.email = 'seeker@example.com'
ORDER BY j.id DESC LIMIT 1
ON DUPLICATE KEY UPDATE status = 'pending', invitations.is_deleted = 0;
