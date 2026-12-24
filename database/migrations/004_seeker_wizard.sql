-- Module 4: longer seeker fields and optional ticket PDFs. Run ONCE on the hireswipe database.
ALTER TABLE seeker_profiles
  MODIFY full_name VARCHAR(255) NOT NULL,
  MODIFY nationality VARCHAR(255) NOT NULL,
  MODIFY qualification VARCHAR(255) NOT NULL;
ALTER TABLE seeker_tickets
  MODIFY name VARCHAR(255) NOT NULL,
  MODIFY pdf_path VARCHAR(255) NULL;
