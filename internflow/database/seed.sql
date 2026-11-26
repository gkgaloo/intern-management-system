-- =========================================================
-- InternFlow - Database Seed Data
-- =========================================================

USE `internflow`;

-- Clear existing data in correct FK order
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE `login_attempts`;
TRUNCATE TABLE `activity_logs`;
TRUNCATE TABLE `notifications`;
TRUNCATE TABLE `feedback`;
TRUNCATE TABLE `comments`;
TRUNCATE TABLE `submission_files`;
TRUNCATE TABLE `submissions`;
TRUNCATE TABLE `tasks`;
TRUNCATE TABLE `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Insert Initial Users
-- Passwords:
-- Raju Mesfin: Admin@1234
-- Geleta Korma: Intern@1234
-- Hana Tesfaye: Temp@1234 (must_change_password = 1)
INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password`, `role`, `university`, `department`, `internship_position`, `profile_image`, `status`, `must_change_password`, `start_date`, `end_date`, `bio`, `created_by`, `created_at`) VALUES
(1, 'Raju Mesfin', 'raju@internflow.com', '+251 911 234 567', '$2y$10$6fpPvc95pLH7AZQ4MHP8T.OGJyR3JNu70fHRg7sOTLBeay9ZcVP.W', 'supervisor', 'Addis Ababa University', 'AppDiv System Development', 'Senior Engineering Supervisor', NULL, 'active', 0, '2025-01-01', NULL, 'Lead software engineering supervisor at AppDiv with over 8 years of experience mentoring interns and leading SaaS architectures.', NULL, '2026-01-15 08:00:00'),
(2, 'Geleta Korma', 'geleta@internflow.com', '+251 922 345 678', '$2y$10$4NMJ.IfUOgRAodfZR4agn.xJQ2qbjoY9bw3BaP8BnW74CnaEDhdmy', 'intern', 'Addis Ababa University', 'Software Engineering', 'Frontend Engineering Intern', NULL, 'active', 0, '2026-06-01', '2026-08-31', 'Final year Software Engineering student passionate about JavaScript, modern UI architectures, and systems programming.', 1, '2026-05-28 10:00:00'),
(3, 'Hana Tesfaye', 'hana@internflow.com', '+251 933 456 789', '$2y$10$3UJdp71KtY0BFN5UP0OTZO8IW3SKLJJaz0M3qXvM419SCM.DgsxzS', 'intern', 'HilCoE School of Computer Science', 'Computer Science', 'Backend Engineering Intern', NULL, 'active', 1, '2026-07-01', '2026-09-30', 'Backend engineering enthusiast specializing in PHP, MySQL database design, and REST APIs.', 1, '2026-07-01 09:00:00');

-- 2. Insert Tasks
INSERT INTO `tasks` (`id`, `title`, `description`, `instructions`, `assigned_to`, `created_by`, `category`, `priority`, `start_date`, `due_date`, `expected_outcome`, `status`, `progress`, `created_at`) VALUES
(1, 'Build Weather Application', 'Create a responsive weather web application that displays real-time weather, a 5-day forecast, and allows live city search using OpenWeatherMap API.', '1. Register API key on OpenWeatherMap.\n2. Construct responsive HTML5 & CSS3 layout.\n3. Implement asynchronous JavaScript fetch requests.\n4. Handle offline/error states.\n5. Commit code to GitHub and submit preview screenshots.', 2, 1, 'Frontend Development', 'high', '2026-07-10', '2026-08-26', 'Fully interactive responsive web app with geolocation, error cards, and smooth forecast transitions.', 'under_review', 85, '2026-07-10 09:00:00'),
(2, 'Design Internship Dashboard', 'Design and implement the SaaS dashboard UI layout with modern sidebar navigation, top navigation, status badges, and interactive task trackers.', '1. Build CSS custom properties design tokens.\n2. Implement responsive grid layouts.\n3. Add SVG circular progress meters.\n4. Test modal dialogues and notification toasts.', 2, 1, 'UI/UX & Frontend', 'urgent', '2026-08-01', '2026-08-28', 'High quality CSS design system without third-party frameworks, complete responsiveness across desktop, tablet, and mobile.', 'in_progress', 60, '2026-08-01 09:00:00'),
(3, 'Create MySQL Database Schema', 'Design a normalized 3NF relational database schema for user accounts, task assignments, submission files, supervisor feedback, and activity logs.', '1. Draft entity relational diagram in 3NF.\n2. Write structured DDL scripts with InnoDB engine.\n3. Add sample seed records for testing.\n4. Export PDF documentation.', 2, 1, 'Database Architecture', 'medium', '2026-06-15', '2026-06-30', 'Executable SQL schema script with foreign key constraints, indexing, and complete ER Diagram.', 'completed', 100, '2026-06-15 09:00:00'),
(4, 'Implement PHP Authentication System', 'Develop a secure session-based authentication backend in PHP with password hashing using BCRYPT, role checking middleware, and CSRF token protection.', '1. Implement PDO database wrapper.\n2. Replace any raw queries with prepared statements.\n3. Regenerate session IDs upon successful login.\n4. Provide unit tests.', 2, 1, 'Backend & Security', 'urgent', '2026-08-05', '2026-08-25', 'PHP auth module with session management, input validation, and PDO prepared statements.', 'revision_required', 70, '2026-08-05 09:00:00'),
(5, 'Create Project Documentation', 'Compile full technical documentation, user guides, API references, and architecture overview for university presentation and company review.', '1. Format Markdown README and specifications.\n2. Document database schema and relationships.\n3. Include screenshots and workflow walkthrough diagrams.', 2, 1, 'Technical Documentation', 'low', '2026-08-25', '2026-08-31', 'Comprehensive PDF technical manual and project slide deck.', 'pending', 0, '2026-08-23 09:00:00'),
(6, 'Database Indexing & Performance Tuning', 'Analyze slow queries on the core transactions table and implement composite indexes for faster search response times.', '1. Run EXPLAIN on slow queries.\n2. Add indexes on foreign keys and frequently filtered columns.\n3. Benchmark query execution times.', 3, 1, 'Database Architecture', 'medium', '2026-08-10', '2026-08-30', 'Benchmark report showing over 50% query execution time reduction.', 'in_progress', 40, '2026-08-10 11:00:00');

-- 3. Insert Submissions (Historical versioning)
INSERT INTO `submissions` (`id`, `task_id`, `intern_id`, `submission_number`, `progress_percentage`, `description`, `github_url`, `status`, `submitted_at`, `reviewed_at`, `reviewed_by`, `created_at`) VALUES
(1, 3, 2, 1, 100, 'Completed the MySQL database schema in 3NF. Normalized all entities and created indexes. ER diagram and schema.sql are attached.', 'https://github.com/appdiv/intern-db-schema', 'approved', '2026-06-30 15:30:00', '2026-07-01 11:00:00', 1, '2026-06-30 15:30:00'),
(2, 4, 2, 1, 70, 'Built the core login and logout PHP handlers with session storage. Ready for security review.', 'https://github.com/appdiv/php-auth-module', 'revision_required', '2026-08-21 09:00:00', '2026-08-21 11:00:00', 1, '2026-08-21 09:00:00'),
(3, 1, 2, 1, 65, 'Initial version with OpenWeatherMap API integrated and basic layout working.', 'https://github.com/appdiv/intern-weather-app', 'revision_required', '2026-08-10 11:00:00', '2026-08-12 10:00:00', 1, '2026-08-10 11:00:00'),
(4, 1, 2, 2, 85, 'Updated version 2 with responsive mobile cards, 5-day forecast grid, and comprehensive error card handling.', 'https://github.com/appdiv/intern-weather-app', 'under_review', '2026-08-24 08:30:00', NULL, NULL, '2026-08-24 08:30:00');

-- 4. Insert Submission Files
INSERT INTO `submission_files` (`id`, `submission_id`, `file_name`, `stored_name`, `file_path`, `file_type`, `file_size`, `uploaded_by`, `uploaded_at`) VALUES
(1, 1, 'appdiv_schema.sql', 'demo_appdiv_schema.sql', 'uploads/demo_appdiv_schema.sql', 'application/sql', 32768, 2, '2026-06-30 15:30:00'),
(2, 1, 'er_diagram_v1.png', 'demo_er_diagram_v1.png', 'uploads/demo_er_diagram_v1.png', 'image/png', 1468006, 2, '2026-06-30 15:30:00'),
(3, 1, 'database_docs.pdf', 'demo_database_docs.pdf', 'uploads/demo_database_docs.pdf', 'application/pdf', 860160, 2, '2026-06-30 15:30:00'),
(4, 2, 'auth_controller.php.txt', 'demo_auth_controller.txt', 'uploads/demo_auth_controller.txt', 'text/plain', 18432, 2, '2026-08-21 09:00:00'),
(5, 4, 'weather_desktop_preview.png', 'demo_weather_desktop.png', 'uploads/demo_weather_desktop.png', 'image/png', 972800, 2, '2026-08-24 08:30:00'),
(6, 4, 'weather_mobile_preview.png', 'demo_weather_mobile.png', 'uploads/demo_weather_mobile.png', 'image/png', 430080, 2, '2026-08-24 08:30:00');

-- 5. Insert Comments
INSERT INTO `comments` (`id`, `task_id`, `user_id`, `comment`, `created_at`) VALUES
(1, 1, 1, 'Good initial progress on the weather application. Please ensure you handle cases where the user inputs an invalid city gracefully.', '2026-08-15 10:15:00'),
(2, 1, 2, 'Thank you Raju! I added a try-catch block and designed an error feedback card whenever a city is not found.', '2026-08-16 14:30:00'),
(3, 1, 1, 'Great. Please push your latest changes to GitHub and submit for review once the 5-day forecast grid is responsive.', '2026-08-20 09:00:00'),
(4, 1, 2, 'Updated version 2 has been submitted for review! Included screenshots and repository link.', '2026-08-24 08:30:00'),
(5, 4, 1, 'Please prioritize refactoring the auth queries to PDO prepared statements to ensure protection against SQL injection.', '2026-08-21 11:30:00'),
(6, 4, 2, 'Understood. Refactoring is in progress. I will resubmit this afternoon.', '2026-08-21 13:00:00');

-- 6. Insert Feedback
INSERT INTO `feedback` (`id`, `task_id`, `submission_id`, `supervisor_id`, `intern_id`, `title`, `message`, `rating`, `created_at`) VALUES
(1, 3, 1, 1, 2, 'Outstanding Database Normalization', 'Outstanding database design work! The 3NF normalization is spot-on, relationships are clean, and indexing is well planned. Approved for production use.', 5, '2026-07-01 11:00:00'),
(2, 4, 2, 1, 2, 'Security Improvements Required', 'Good foundation on the auth workflow. However, revision is required: 1) Convert SQL statements to parameterized PDO queries. 2) Implement session regeneration on login. 3) Add password complexity checks.', 3, '2026-08-21 11:00:00'),
(3, 1, 3, 1, 2, 'Responsive Forecast Grid Feedback', 'The API integration is working. Please improve the mobile layout and error state cards before final approval.', 4, '2026-08-12 10:00:00');

-- 7. Insert Notifications
INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `related_task_id`, `related_submission_id`, `is_read`, `created_at`) VALUES
(1, 2, 'New Task Assigned', 'Raju Mesfin assigned you: "Build Weather Application"', 'task_assigned', 1, NULL, 1, '2026-07-10 09:05:00'),
(2, 2, 'Revision Requested', 'Your submission for "Implement PHP Authentication System" requires revision.', 'revision', 4, 2, 0, '2026-08-21 11:05:00'),
(3, 2, 'New Task Comment', 'Raju Mesfin commented on "Build Weather Application".', 'comment', 1, NULL, 0, '2026-08-24 08:00:00'),
(4, 1, 'New Submission for Review', 'Geleta Korma submitted "Build Weather Application" (85% progress).', 'submission', 1, 4, 0, '2026-08-24 08:35:00');

-- 8. Insert Activity Logs
INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `description`, `related_task_id`, `related_submission_id`, `ip_address`, `created_at`) VALUES
(1, 2, 'submission_created', 'Geleta Korma submitted "Build Weather Application" (Submission #2 — 85%)', 1, 4, '127.0.0.1', '2026-08-24 08:30:00'),
(2, 2, 'file_uploaded', 'Geleta Korma uploaded preview screenshots for Weather App', 1, 4, '127.0.0.1', '2026-08-24 08:25:00'),
(3, 1, 'revision_requested', 'Raju Mesfin requested revision on "Implement PHP Authentication System"', 4, 2, '127.0.0.1', '2026-08-21 11:00:00'),
(4, 2, 'submission_created', 'Geleta Korma submitted "Implement PHP Authentication System" (Submission #1)', 4, 2, '127.0.0.1', '2026-08-21 09:00:00'),
(5, 1, 'submission_approved', 'Raju Mesfin approved "Create MySQL Database Schema"', 3, 1, '127.0.0.1', '2026-07-01 11:00:00'),
(6, 1, 'user_created', 'Raju Mesfin created intern account for Geleta Korma', NULL, NULL, '127.0.0.1', '2026-05-28 10:00:00');
