-- ============================================================
-- RIKSO DEMO SEED DATA v3 — exact schema match
-- ============================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1. DEMO USERS
INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`) VALUES
(10, 'Super Admin',      'superadmin@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin'),
(11, 'Pradeep Gupta',    'pradeep@rikso.com',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employer'),
(12, 'Riya Sharma',      'recruiter@rikso.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'recruiter'),
(13, 'Demo Vendor',      'vendor@rikso.com',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vendor'),
(20, 'Amit Kumar',       'amit.kumar@email.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'candidate'),
(21, 'Priya Singh',      'priya.singh@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'candidate'),
(22, 'Rohit Verma',      'rohit.verma@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'candidate'),
(23, 'Neha Patel',       'neha.patel@email.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'candidate'),
(24, 'Suresh Rao',       'suresh.rao@email.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'candidate'),
(25, 'Anjali Mehta',     'anjali.mehta@email.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'candidate'),
(26, 'Vikram Joshi',     'vikram.joshi@email.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'candidate'),
(27, 'Kavya Reddy',      'kavya.reddy@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'candidate')
ON DUPLICATE KEY UPDATE `full_name`=VALUES(`full_name`), `role`=VALUES(`role`);

-- 2. CANDIDATE PROFILES
INSERT INTO `candidates` (`user_id`, `skills`, `education`, `experience`) VALUES
(20, 'PHP, Laravel, MySQL',        'B.Tech CSE, VIT Vellore',      '4 years in PHP development'),
(21, 'React, TypeScript, Redux',   'MCA, Delhi University',         '3 years React frontend development'),
(22, 'Python, SQL, Tableau',       'B.Sc Statistics, Mumbai Univ', '2 years data analytics'),
(23, 'Selenium, TestNG, JIRA',     'B.Tech IT, GTU Ahmedabad',     '3 years QA testing'),
(24, 'Docker, Kubernetes, AWS',    'B.Tech ECE, NIT Surathkal',    '5 years DevOps'),
(25, 'Node.js, Express, MongoDB',  'B.Tech CSE, Pune University',  '3 years backend development'),
(26, 'PHP, MySQL, CodeIgniter',    'BCA, Bangalore University',    '2 years web development'),
(27, 'React, Vue.js, JavaScript',  'B.Tech CSE, JNTU Hyderabad',  '2 years frontend development')
ON DUPLICATE KEY UPDATE `skills`=VALUES(`skills`), `experience`=VALUES(`experience`);

-- 3. COMPANY
INSERT INTO `companies` (`user_id`, `company_name`, `industry`, `website`, `status`, `assigned_recruiter_id`) VALUES
(11, 'Rikso Technologies', 'IT/Software', 'https://rikso.com', 'Active', 12)
ON DUPLICATE KEY UPDATE `company_name`=VALUES(`company_name`), `assigned_recruiter_id`=12;

-- 4. VENDOR
INSERT INTO `vendors` (`user_id`, `agency_name`, `contact_person`, `status`) VALUES
(13, 'Demo Staffing Pvt Ltd', 'Demo Vendor', 'Approved')
ON DUPLICATE KEY UPDATE `agency_name`=VALUES(`agency_name`), `status`='Approved';

-- 5. JOBS
INSERT INTO `jobs` (`id`, `employer_id`, `job_title`, `department`, `company_name`, `job_description`, `min_salary`, `max_salary`, `skills`, `job_locations`, `qualification`, `status`) VALUES
(1,  11, 'Senior PHP Developer',      'Engineering',    'Rikso Technologies', 'Build and maintain scalable PHP web applications.',  600000, 1200000, 'PHP, MySQL, Laravel',    'Bangalore', 'Full Time', 'Active'),
(2,  11, 'React Frontend Engineer',    'Engineering',    'Rikso Technologies', 'Develop modern UI using React.js and TypeScript.',   500000, 1000000, 'React, TypeScript, CSS', 'Delhi',     'Full Time', 'Active'),
(3,  11, 'HR Business Partner',        'HR',             'Rikso Technologies', 'Drive talent acquisition and employee relations.',   400000,  800000, 'HR, HRBP',               'Mumbai',    'Full Time', 'Draft'),
(4,  11, 'Data Analyst',               'Analytics',      'Rikso Technologies', 'Analyze business data and build dashboards.',        450000,  900000, 'Python, SQL, Tableau',   'Hyderabad', 'Full Time', 'Active'),
(5,  11, 'QA Test Engineer',           'Quality',        'Rikso Technologies', 'Manual and automated testing of web applications.',  350000,  700000, 'Selenium, TestNG',       'Pune',      'Full Time', 'Active'),
(6,  11, 'DevOps Engineer',            'Infrastructure', 'Rikso Technologies', 'CI/CD, Docker, Kubernetes administration.',         700000, 1400000, 'Docker, K8s, AWS',       'Remote',    'Full Time', 'Active'),
(7,  11, 'Product Manager',            'Product',        'Rikso Technologies', 'Define product roadmap with engineering teams.',     800000, 1600000, 'Product Strategy, Agile','Bangalore', 'Full Time', 'Closed'),
(8,  11, 'Node.js Backend Developer',  'Engineering',    'Rikso Technologies', 'Build scalable microservices with Node.js.',         550000, 1100000, 'Node.js, Express, MongoDB','Bangalore','Contract',  'Active')
ON DUPLICATE KEY UPDATE `job_title`=VALUES(`job_title`), `status`=VALUES(`status`), `skills`=VALUES(`skills`);

-- 6. RECRUITER ASSIGNMENTS (user_id=12 = Riya/recruiter)
INSERT INTO `job_recruiters` (`job_id`, `user_id`, `type`) VALUES
(1, 12, 'primary'),(2, 12, 'primary'),(3, 12, 'secondary'),
(4, 12, 'primary'),(5, 12, 'secondary'),(6, 12, 'primary'),
(7, 12, 'secondary'),(8, 12, 'primary')
ON DUPLICATE KEY UPDATE `type`=VALUES(`type`);

-- 7. VENDOR JOB ASSIGNMENTS
INSERT INTO `vendor_job_assignments` (`vendor_id`, `job_id`, `company_id`, `priority`, `status`) VALUES
(1, 1, 1, 'High', 'Open'),(1, 2, 1, 'High', 'Open'),
(1, 4, 1, 'Medium', 'Open'),(1, 6, 1, 'High', 'Open')
ON DUPLICATE KEY UPDATE `priority`=VALUES(`priority`);

-- 8. JOB APPLICATIONS
INSERT INTO `job_applications` (`id`, `job_id`, `candidate_id`, `current_stage_id`, `status`) VALUES
(1, 1, 20, 1, 'applied'),
(2, 1, 26, 2, 'screening'),
(3, 2, 21, 3, 'screening'),
(4, 4, 22, 2, 'screening'),
(5, 5, 23, 4, 'interview'),
(6, 6, 24, 5, 'interview'),
(7, 8, 25, 3, 'screening'),
(8, 1, 27, 6, 'offered')
ON DUPLICATE KEY UPDATE `status`=VALUES(`status`), `current_stage_id`=VALUES(`current_stage_id`);

-- 9. APPLICATION STAGE HISTORY (no stage_name column)
INSERT INTO `application_stage_history` (`application_id`, `stage_id`, `notes`, `updated_by`) VALUES
(1, 1, 'Application received', 10),
(2, 1, 'Application received', 10),
(2, 2, 'Resume shortlisted by recruiter', 12),
(3, 1, 'Application received', 10),
(3, 2, 'Reviewed by recruiter', 12),
(5, 4, 'Interview scheduled', 12),
(6, 5, 'Second round cleared', 12),
(8, 6, 'Offer released', 10);

-- 10. INTERVIEWS
INSERT INTO `interviews` (`application_id`, `interviewer_id`, `interview_date`, `type`, `status`, `feedback`) VALUES
(5, 12, DATE_ADD(NOW(), INTERVAL 2 DAY),  'video',      'scheduled', 'First round technical interview'),
(6, 12, DATE_ADD(NOW(), INTERVAL 3 DAY),  'in_person',  'scheduled', 'Final round leadership discussion'),
(3, 12, DATE_SUB(NOW(), INTERVAL 5 DAY),  'telephonic', 'completed', 'Good communication skills');

-- 11. OFFER
INSERT INTO `offers` (`application_id`, `salary_offered`, `status`, `joined_date`) VALUES
(8, 950000, 'sent', DATE_ADD(NOW(), INTERVAL 30 DAY))
ON DUPLICATE KEY UPDATE `status`=VALUES(`status`);

SET FOREIGN_KEY_CHECKS = 1;

SELECT 'Seed complete!' AS result;
SELECT COUNT(*) AS total_users FROM users;
SELECT COUNT(*) AS total_jobs FROM jobs;
SELECT COUNT(*) AS total_applications FROM job_applications;
SELECT COUNT(*) AS total_recruiters FROM job_recruiters;
