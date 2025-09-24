-- NCST Enrollment System Database - CLEAN VERSION
-- Created: August 4, 2025
-- This is a properly structured database without the ALTER TABLE mess

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- Create Database
CREATE DATABASE IF NOT EXISTS enrollment;
USE enrollment;

-- ===============================================
-- TABLE 1: STUDENTS (Master table)
-- ===============================================
CREATE TABLE `students` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` varchar(20) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `suffix` varchar(20) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `course` varchar(255) NOT NULL,
  `year_level` enum('1st','2nd','3rd','4th','5th') NOT NULL,
  `status` enum('enrolled','not_enrolled','irregular','regular','dropped','graduated') DEFAULT 'not_enrolled',
  `academic_year` varchar(20) NOT NULL,
  `semester` enum('1st','2nd','summer') DEFAULT '1st',
  `type_of_student` enum('new','transferee','returnee') DEFAULT 'new',
  
  -- Contact & Address Information
  `contact_number` varchar(15) DEFAULT NULL,
  `landline` varchar(15) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `zip_code` varchar(10) DEFAULT NULL,
  `region` varchar(100) DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `municipality` varchar(100) DEFAULT NULL,
  `barangay` varchar(100) DEFAULT NULL,
  
  -- Personal Information
  `gender` enum('Male','Female','Other') DEFAULT NULL,
  `civil_status` enum('Single','Married','Divorced','Widowed','Separated') DEFAULT 'Single',
  `nationality` varchar(100) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `place_of_birth` varchar(255) DEFAULT NULL,
  `religion` varchar(100) DEFAULT NULL,
  
  -- Emergency Contact
  `emergency_contact` varchar(255) DEFAULT NULL,
  `emergency_phone` varchar(15) DEFAULT NULL,
  
  -- Educational Background
  `primary_school` varchar(255) DEFAULT NULL,
  `primary_year_graduated` varchar(4) DEFAULT NULL,
  `secondary_school` varchar(255) DEFAULT NULL,
  `secondary_year_graduated` varchar(4) DEFAULT NULL,
  `strand_finished` varchar(100) DEFAULT NULL,
  `academic_achievement` varchar(100) DEFAULT NULL,
  
  -- Transferee/Returnee Information
  `previous_school` varchar(255) DEFAULT NULL,
  `course_taken` varchar(255) DEFAULT NULL,
  `last_year_attended` varchar(4) DEFAULT NULL,
  `reason_for_return` text DEFAULT NULL,
  
  -- Father's Information
  `father_family_name` varchar(100) DEFAULT NULL,
  `father_given_name` varchar(100) DEFAULT NULL,
  `father_middle_name` varchar(100) DEFAULT NULL,
  `father_deceased` enum('Yes','No') DEFAULT 'No',
  `father_address` text DEFAULT NULL,
  `father_landline` varchar(15) DEFAULT NULL,
  `father_mobile` varchar(15) DEFAULT NULL,
  `father_occupation` varchar(255) DEFAULT NULL,
  
  -- Mother's Information
  `mother_family_name` varchar(100) DEFAULT NULL,
  `mother_given_name` varchar(100) DEFAULT NULL,
  `mother_middle_name` varchar(100) DEFAULT NULL,
  `mother_deceased` enum('Yes','No') DEFAULT 'No',
  `mother_maiden_family_name` varchar(100) DEFAULT NULL,
  `mother_maiden_given_name` varchar(100) DEFAULT NULL,
  `mother_maiden_middle_name` varchar(100) DEFAULT NULL,
  `mother_address` text DEFAULT NULL,
  `mother_landline` varchar(15) DEFAULT NULL,
  `mother_mobile` varchar(15) DEFAULT NULL,
  `mother_occupation` varchar(255) DEFAULT NULL,
  
  -- Guardian's Information
  `guardian_family_name` varchar(100) DEFAULT NULL,
  `guardian_given_name` varchar(100) DEFAULT NULL,
  `guardian_middle_name` varchar(100) DEFAULT NULL,
  `guardian_address` text DEFAULT NULL,
  `guardian_mobile` varchar(15) DEFAULT NULL,
  `guardian_occupation` varchar(255) DEFAULT NULL,
  `guardian_relationship` varchar(100) DEFAULT NULL,
  
  -- System Fields
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_id` (`student_id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_students_course` (`course`),
  KEY `idx_students_status` (`status`),
  KEY `idx_students_year_level` (`year_level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Master table for all students';

-- ===============================================
-- TABLE 2: COURSES
-- ===============================================
CREATE TABLE `courses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_code` varchar(20) NOT NULL,
  `course_name` varchar(255) NOT NULL,
  `course_description` text DEFAULT NULL,
  `department` varchar(100) NOT NULL,
  `duration_years` int(11) NOT NULL DEFAULT 4,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_code` (`course_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===============================================
-- TABLE 3: SUBJECTS
-- ===============================================
CREATE TABLE `subjects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subject_code` varchar(20) NOT NULL,
  `subject_name` varchar(255) NOT NULL,
  `units` int(11) NOT NULL DEFAULT 3,
  `prerequisite` varchar(20) DEFAULT NULL,
  `course_code` varchar(20) NOT NULL,
  `year_level` enum('1st','2nd','3rd','4th','5th') NOT NULL,
  `semester` enum('1st','2nd','summer') NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `subject_code` (`subject_code`),
  KEY `course_code` (`course_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===============================================
-- TABLE 4: SECTIONS
-- ===============================================
CREATE TABLE `sections` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `section_name` varchar(10) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `year_level` enum('1st','2nd','3rd','4th','5th') NOT NULL,
  `semester` enum('1st','2nd','summer') DEFAULT '1st',
  `academic_year` varchar(20) NOT NULL,
  `max_capacity` int(11) DEFAULT 50,
  `current_enrollment` int(11) DEFAULT 0,
  `room` varchar(50) DEFAULT NULL,
  `status` enum('active','inactive','full') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_section_course_year` (`section_name`,`course_code`,`year_level`,`academic_year`,`semester`),
  KEY `idx_sections_course` (`course_code`),
  KEY `idx_sections_year_level` (`year_level`),
  KEY `idx_sections_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Sections for each course and year level';

-- ===============================================
-- TABLE 5: SECTION SUBJECTS
-- ===============================================
CREATE TABLE `section_subjects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `section_id` int(11) NOT NULL,
  `section` varchar(10) NOT NULL,
  `subject_code` varchar(20) NOT NULL,
  `subject_name` varchar(255) NOT NULL,
  `units` int(11) NOT NULL DEFAULT 3,
  `day_of_week` enum('monday','tuesday','wednesday','thursday','friday','saturday','sunday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `room` varchar(50) NOT NULL,
  `instructor` varchar(255) NOT NULL,
  `instructor_email` varchar(255) DEFAULT NULL,
  `class_type` enum('lecture','laboratory','both') DEFAULT 'lecture',
  `max_capacity` int(11) DEFAULT 50,
  `current_enrollment` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  
  PRIMARY KEY (`id`),
  KEY `idx_section_subjects_section_id` (`section_id`),
  KEY `idx_section_subjects_subject_code` (`subject_code`),
  KEY `idx_section_subjects_day` (`day_of_week`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Subject schedules for each section';

-- ===============================================
-- TABLE 6: STUDENT ENROLLMENTS
-- ===============================================
CREATE TABLE `student_enrollments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` varchar(20) NOT NULL,
  `section_id` int(11) NOT NULL,
  `academic_year` varchar(20) NOT NULL,
  `semester` enum('1st','2nd','summer') DEFAULT '1st',
  `enrollment_status` enum('enrolled','pending','dropped','completed') DEFAULT 'pending',
  `enrollment_date` date NOT NULL,
  `total_units` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_student_section_year` (`student_id`,`section_id`,`academic_year`,`semester`),
  KEY `idx_student_enrollments_student_id` (`student_id`),
  KEY `idx_student_enrollments_section_id` (`section_id`),
  KEY `idx_student_enrollments_status` (`enrollment_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Student enrollment in sections';

-- ===============================================
-- TABLE 7: ADD DROP REQUESTS
-- ===============================================
CREATE TABLE `add_drop_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` varchar(20) NOT NULL,
  `request_type` enum('add','drop') NOT NULL,
  `subject_code` varchar(20) NOT NULL,
  `subject_name` varchar(255) NOT NULL,
  `units` int(11) NOT NULL,
  `reason` text DEFAULT NULL,
  `target_section` varchar(10) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `request_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `processed_date` timestamp NULL DEFAULT NULL,
  `processed_by` varchar(100) DEFAULT NULL,
  `admin_comments` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  
  PRIMARY KEY (`id`),
  KEY `idx_add_drop_student_id` (`student_id`),
  KEY `idx_add_drop_status` (`status`),
  KEY `idx_add_drop_request_date` (`request_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Student add/drop requests';

-- ===============================================
-- TABLE 8: ADMIN USERS
-- ===============================================
CREATE TABLE `admin_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `role` enum('admin','registrar','staff') DEFAULT 'staff',
  `status` enum('active','inactive') DEFAULT 'active',
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===============================================
-- TABLE 9: ADMISSION APPLICATION
-- ===============================================
CREATE TABLE `admission_application` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `application_id` varchar(50) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `course` varchar(100) NOT NULL,
  `type_of_student` varchar(50) NOT NULL,
  `status` varchar(50) DEFAULT 'pending',
  `submitted_at` datetime DEFAULT current_timestamp(),
  `additional_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`additional_data`)),
  
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===============================================
-- TABLE 10: STUDENT SUBJECT ENROLLMENTS
-- ===============================================
CREATE TABLE `student_subject_enrollments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` varchar(20) NOT NULL,
  `subject_code` varchar(20) NOT NULL,
  `subject_name` varchar(255) NOT NULL,
  `section` varchar(10) NOT NULL,
  `units` int(11) NOT NULL DEFAULT 3,
  `enrollment_status` enum('Enrolled','Dropped','Pending') DEFAULT 'Enrolled',
  `enrollment_date` date NOT NULL,
  `academic_year` varchar(20) NOT NULL,
  `semester` enum('1st','2nd','summer') DEFAULT '1st',
  `grade` varchar(10) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_student_subject` (`student_id`,`subject_code`,`academic_year`,`semester`),
  KEY `idx_student_subject_student_id` (`student_id`),
  KEY `idx_student_subject_code` (`subject_code`),
  KEY `idx_student_subject_section` (`section`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Individual subject enrollments for students';

-- ===============================================
-- TABLE 11: NOTIFICATIONS
-- ===============================================
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===============================================
-- SAMPLE DATA INSERTS
-- ===============================================

-- Insert Sample Courses
INSERT INTO courses (course_code, course_name, course_description, department, duration_years) VALUES
('BSIT', 'Bachelor of Science in Information Technology', 'Four-year degree program in Information Technology', 'College of Computer Studies', 4),
('BSCS', 'Bachelor of Science in Computer Science', 'Four-year degree program in Computer Science', 'College of Computer Studies', 4),
('BSN', 'Bachelor of Science in Nursing', 'Four-year degree program in Nursing', 'College of Nursing', 4),
('BSBA', 'Bachelor of Science in Business Administration', 'Four-year degree program in Business Administration', 'College of Business', 4),
('BEED', 'Bachelor of Elementary Education', 'Four-year degree program in Elementary Education', 'College of Education', 4),
('BSED', 'Bachelor of Secondary Education', 'Four-year degree program in Secondary Education', 'College of Education', 4);

-- Insert Sample Subjects for BSIT
INSERT INTO subjects (subject_code, subject_name, units, course_code, year_level, semester) VALUES
('GE001', 'Understanding the Self', 3, 'BSIT', '1st', '1st'),
('GE002', 'Readings in Philippine History', 3, 'BSIT', '1st', '1st'),
('GE003', 'Mathematics in the Modern World', 3, 'BSIT', '1st', '1st'),
('IT001', 'Introduction to Computing', 3, 'BSIT', '1st', '1st'),
('IT002', 'Computer Programming 1', 3, 'BSIT', '1st', '1st'),
('PE001', 'Physical Education 1', 2, 'BSIT', '1st', '1st'),
('NSTP1', 'National Service Training Program 1', 3, 'BSIT', '1st', '1st'),
('GE004', 'The Contemporary World', 3, 'BSIT', '1st', '2nd'),
('GE005', 'Art Appreciation', 3, 'BSIT', '1st', '2nd'),
('GE006', 'Science, Technology and Society', 3, 'BSIT', '1st', '2nd'),
('IT003', 'Computer Programming 2', 3, 'BSIT', '1st', '2nd'),
('IT004', 'Discrete Mathematics', 3, 'BSIT', '1st', '2nd'),
('PE002', 'Physical Education 2', 2, 'BSIT', '1st', '2nd'),
('NSTP2', 'National Service Training Program 2', 3, 'BSIT', '1st', '2nd');

-- Insert Sample Students
INSERT INTO students (student_id, first_name, last_name, middle_name, suffix, email, password, course, year_level, status, academic_year, semester, type_of_student, contact_number, landline, address, zip_code, region, province, municipality, barangay, gender, civil_status, nationality, date_of_birth, place_of_birth, religion, emergency_contact, emergency_phone, primary_school, primary_year_graduated, secondary_school, secondary_year_graduated, strand_finished, academic_achievement, father_family_name, father_given_name, father_middle_name, father_deceased, father_address, father_landline, father_mobile, father_occupation, mother_family_name, mother_given_name, mother_middle_name, mother_deceased, mother_maiden_family_name, mother_maiden_given_name, mother_maiden_middle_name, mother_address, mother_landline, mother_mobile, mother_occupation, guardian_family_name, guardian_given_name, guardian_middle_name, guardian_address, guardian_mobile, guardian_occupation, guardian_relationship) VALUES
('2025-0001', 'Juan', 'Cruz', 'Santos', NULL, 'juan.cruz@student.ncst.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'BSIT', '1st', 'enrolled', '2025-2026', '1st', 'new', '09123456789', '02-1234567', '123 Main St, Quezon City', '1100', 'NCR', 'Metro Manila', 'Quezon City', 'Barangay 1', 'Male', 'Single', 'Filipino', '2005-03-15', 'Manila', 'Roman Catholic', 'Maria Cruz', '09987654321', 'Manila Elementary School', '2017', 'Manila High School', '2023', 'STEM', 'With Honors', 'Cruz', 'Roberto', 'Martinez', 'No', '123 Main St, Quezon City', '02-1234567', '09111223344', 'Engineer', 'Cruz', 'Maria', 'Gonzales', 'No', 'Santos', 'Maria', 'Dela Cruz', '123 Main St, Quezon City', '02-1234567', '09987654321', 'Teacher', 'Cruz', 'Roberto', 'Martinez', '123 Main St, Quezon City', '09111223344', 'Engineer', 'Father'),
('2025-0002', 'Maria', 'Garcia', 'Reyes', NULL, 'maria.garcia@student.ncst.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'BSIT', '1st', 'enrolled', '2025-2026', '1st', 'new', '09234567890', NULL, '456 Oak Ave, Makati City', '1200', 'NCR', 'Metro Manila', 'Makati City', 'Poblacion', 'Female', 'Single', 'Filipino', '2005-08-22', 'Cebu', 'Roman Catholic', 'Jose Garcia', '09876543210', 'Cebu Elementary School', '2017', 'Cebu National High School', '2023', 'ABM', 'With High Honors', 'Garcia', 'Jose', 'Mendoza', 'No', '456 Oak Ave, Makati City', NULL, '09222334455', 'Business Owner', 'Garcia', 'Carmen', 'Torres', 'No', 'Reyes', 'Carmen', 'Santos', '456 Oak Ave, Makati City', NULL, '09876543210', 'Nurse', 'Garcia', 'Jose', 'Mendoza', '456 Oak Ave, Makati City', '09222334455', 'Business Owner', 'Father'),
('2025-0003', 'Jose', 'Rodriguez', 'Mendoza', NULL, 'jose.rodriguez@student.ncst.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'BSCS', '2nd', 'enrolled', '2025-2026', '1st', 'new', '09345678901', NULL, '789 Pine St, Davao City', '8000', 'Region XI', 'Davao del Sur', 'Davao City', 'Poblacion', 'Male', 'Single', 'Filipino', '2004-12-10', 'Davao', 'Protestant', 'Ana Rodriguez', '09765432109', 'Davao Elementary School', '2016', 'Davao National High School', '2022', 'STEM', 'None', 'Rodriguez', 'Carlos', 'Silva', 'No', '789 Pine St, Davao City', NULL, '09333445566', 'Mechanic', 'Rodriguez', 'Ana', 'Lopez', 'No', 'Mendoza', 'Ana', 'Flores', '789 Pine St, Davao City', NULL, '09765432109', 'Housewife', 'Rodriguez', 'Carlos', 'Silva', '789 Pine St, Davao City', '09333445566', 'Mechanic', 'Father'),
('2025-0004', 'Ana', 'Lopez', 'Torres', NULL, 'ana.lopez@student.ncst.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'BSN', '1st', 'enrolled', '2025-2026', '1st', 'new', '09456789012', NULL, '321 Elm St, Iloilo City', '5000', 'Region VI', 'Iloilo', 'Iloilo City', 'City Proper', 'Female', 'Single', 'Filipino', '2005-06-18', 'Iloilo', 'Roman Catholic', 'Carlos Lopez', '09654321098', 'Iloilo Elementary School', '2017', 'Iloilo National High School', '2023', 'GAS', 'With Honors', 'Lopez', 'Carlos', 'Ramos', 'No', '321 Elm St, Iloilo City', NULL, '09444556677', 'Doctor', 'Lopez', 'Elena', 'Cruz', 'No', 'Torres', 'Elena', 'Garcia', '321 Elm St, Iloilo City', NULL, '09654321098', 'Pharmacist', 'Lopez', 'Carlos', 'Ramos', '321 Elm St, Iloilo City', '09444556677', 'Doctor', 'Father'),
('2025-0005', 'Carlos', 'Mendoza', 'Silva', NULL, 'carlos.mendoza@student.ncst.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'BSBA', '3rd', 'enrolled', '2025-2026', '1st', 'new', '09567890123', NULL, '654 Maple Ave, Baguio City', '2600', 'CAR', 'Benguet', 'Baguio City', 'Burnham-Legarda', 'Male', 'Single', 'Filipino', '2003-01-25', 'Baguio', 'Roman Catholic', 'Elena Mendoza', '09543210987', 'Baguio Elementary School', '2015', 'Baguio National High School', '2021', 'ABM', 'With High Honors', 'Mendoza', 'Ricardo', 'Santos', 'No', '654 Maple Ave, Baguio City', NULL, '09555667788', 'Manager', 'Mendoza', 'Elena', 'Reyes', 'No', 'Silva', 'Elena', 'Martinez', '654 Maple Ave, Baguio City', NULL, '09543210987', 'Accountant', 'Mendoza', 'Ricardo', 'Santos', '654 Maple Ave, Baguio City', '09555667788', 'Manager', 'Father'),
('2024-0001', 'Isabella', 'Santos', 'dela Cruz', NULL, 'isabella.santos@student.ncst.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'BSIT', '2nd', 'not_enrolled', '2025-2026', '1st', 'new', '09678901234', NULL, '987 Cedar St, Taguig City', '1630', 'NCR', 'Metro Manila', 'Taguig City', 'Bagumbayan', 'Female', 'Single', 'Filipino', '2004-09-30', 'Manila', 'Roman Catholic', 'Roberto Santos', '09432109876', 'Taguig Elementary School', '2016', 'Taguig National High School', '2022', 'HUMSS', 'None', 'Santos', 'Roberto', 'Cruz', 'No', '987 Cedar St, Taguig City', NULL, '09666778899', 'Police Officer', 'Santos', 'Carmen', 'Lopez', 'No', 'dela Cruz', 'Carmen', 'Fernandez', '987 Cedar St, Taguig City', NULL, '09432109876', 'Secretary', 'Santos', 'Roberto', 'Cruz', '987 Cedar St, Taguig City', '09666778899', 'Police Officer', 'Father'),
('2024-0002', 'Miguel', 'Ramos', 'Francisco', NULL, 'miguel.ramos@student.ncst.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'BSCS', '3rd', 'not_enrolled', '2025-2026', '1st', 'new', '09789012345', NULL, '123 Birch Rd, Pasig City', '1600', 'NCR', 'Metro Manila', 'Pasig City', 'Rosario', 'Male', 'Single', 'Filipino', '2003-04-12', 'Quezon City', 'Protestant', 'Carmen Ramos', '09321098765', 'Pasig Elementary School', '2015', 'Pasig National High School', '2021', 'STEM', 'With Honors', 'Ramos', 'Miguel', 'Torres', 'No', '123 Birch Rd, Pasig City', NULL, '09777889900', 'Driver', 'Ramos', 'Carmen', 'Gutierrez', 'No', 'Francisco', 'Carmen', 'Valdez', '123 Birch Rd, Pasig City', NULL, '09321098765', 'Vendor', 'Ramos', 'Miguel', 'Torres', '123 Birch Rd, Pasig City', '09777889900', 'Driver', 'Father');

-- Insert Sample Sections
INSERT INTO sections (section_name, course_code, year_level, semester, academic_year, max_capacity, current_enrollment, room, status) VALUES
('A', 'BSIT', '1st', '1st', '2025-2026', 50, 2, 'Room 101', 'active'),
('B', 'BSCS', '2nd', '1st', '2025-2026', 50, 1, 'Room 201', 'active'),
('A', 'BSN', '1st', '1st', '2025-2026', 50, 1, 'Nursing Lab 1', 'active'),
('C', 'BSBA', '3rd', '1st', '2025-2026', 50, 1, 'Room 301', 'active');

-- Insert Sample Section Subjects
INSERT INTO section_subjects (section_id, section, subject_code, subject_name, units, day_of_week, start_time, end_time, room, instructor, instructor_email, class_type, max_capacity, current_enrollment) VALUES
(1, 'A', 'GE001', 'Understanding the Self', 3, 'monday', '07:30:00', '09:00:00', 'Room 101', 'Prof. Maria Santos', 'maria.santos@ncst.edu.ph', 'lecture', 50, 2),
(1, 'A', 'IT001', 'Introduction to Computing', 3, 'monday', '09:15:00', '10:45:00', 'Computer Lab 1', 'Prof. John Dela Cruz', 'john.delacruz@ncst.edu.ph', 'laboratory', 50, 0),
(1, 'A', 'GE002', 'Readings in Philippine History', 3, 'tuesday', '07:30:00', '09:00:00', 'Room 102', 'Prof. Ana Rodriguez', 'ana.rodriguez@ncst.edu.ph', 'lecture', 50, 0),
(1, 'A', 'IT002', 'Computer Programming 1', 3, 'tuesday', '09:15:00', '10:45:00', 'Computer Lab 2', 'Prof. Michael Garcia', 'michael.garcia@ncst.edu.ph', 'laboratory', 50, 0),
(1, 'A', 'GE003', 'Mathematics in the Modern World', 3, 'wednesday', '07:30:00', '09:00:00', 'Room 103', 'Prof. Lisa Reyes', 'lisa.reyes@ncst.edu.ph', 'lecture', 50, 0),
(1, 'A', 'PE001', 'Physical Education 1', 2, 'thursday', '07:30:00', '09:00:00', 'Gymnasium', 'Prof. Roberto Torres', 'roberto.torres@ncst.edu.ph', 'lecture', 50, 0),
(1, 'A', 'NSTP1', 'National Service Training Program 1', 3, 'friday', '07:30:00', '09:00:00', 'Room 104', 'Prof. Carmen Lopez', 'carmen.lopez@ncst.edu.ph', 'lecture', 50, 0);

-- Insert Sample Student Enrollments
INSERT INTO student_enrollments (student_id, section_id, academic_year, semester, enrollment_status, enrollment_date, total_units) VALUES
('2025-0001', 1, '2025-2026', '1st', 'enrolled', '2025-06-15', 21),
('2025-0002', 1, '2025-2026', '1st', 'enrolled', '2025-06-15', 21),
('2025-0003', 2, '2025-2026', '1st', 'enrolled', '2025-06-15', 20),
('2025-0004', 3, '2025-2026', '1st', 'enrolled', '2025-06-15', 15),
('2025-0005', 4, '2025-2026', '1st', 'enrolled', '2025-06-15', 12);

-- Insert Sample Admin Users
INSERT INTO admin_users (username, password, full_name, email, role, status) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'NCST Administrator', 'admin@ncst.edu.ph', 'admin', 'active'),
('registrar', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'NCST Registrar', 'registrar@ncst.edu.ph', 'registrar', 'active'),
('admin1', '$2y$10$DJIsZfEBqQv7iimXWM6kG.nRfMNNL1NiS2Iek2jPUiaL9l21/QYAC', 'System Admin', 'admin1@ncst.edu.ph', 'admin', 'active'),
('admin2', 'admin123', 'admin', 'admin3@gmail.com', 'admin', 'active'),
('superadmin', 'password123', 'Super Administrator', 'superadmin@ncst.edu.ph', 'admin', 'active');

-- Insert Sample Admission Applications
INSERT INTO admission_application (application_id, first_name, last_name, middle_name, email, course, type_of_student, status, submitted_at, additional_data) VALUES
('APP-2025-51417', 'Clarissa', 'Navanes', 'Ang', 'clarissa@gmail.com', 'BS in Hospitality Management', 'new', 'Approved', '2025-07-23 15:46:42', '{"suffix":"","completeAddress":"123 Tourism St, Makati City","zipCode":"1200","region":"NCR","province":"Metro Manila","municipality":"Makati City","barangay":"Poblacion","landline":"02-8901234","phoneNumber":"09123456789","gender":"Female","civilStatus":"Single","nationality":"Filipino","dateOfBirth":"2005-05-15","placeOfBirth":"Manila","religion":"Roman Catholic","primarySchool":"Makati Elementary School","primaryYearGraduated":"2017","secondarySchool":"Makati High School","secondaryYearGraduated":"2023","strandFinished":"ABM","academicAchievement":"With Honors","father":{"familyName":"Navanes","givenName":"Roberto","middleName":"Cruz","deceased":"No","address":"123 Tourism St, Makati City","landline":"02-8901234","mobile":"09234567890","occupation":"Business Manager"},"mother":{"familyName":"Navanes","givenName":"Carmen","middleName":"Santos","deceased":"No","maidenFamilyName":"Santos","maidenGivenName":"Carmen","maidenMiddleName":"Dela Cruz","address":"123 Tourism St, Makati City","landline":"02-8901234","mobile":"09345678901","occupation":"Teacher"},"guardian":{"familyName":"Navanes","givenName":"Roberto","middleName":"Cruz","address":"123 Tourism St, Makati City","mobile":"09234567890","occupation":"Business Manager","relationship":"Father"}}'),
('APP-2025-81985', 'Clarissa', 'Navanes', 'Ang', 'clarissamae537@gmail.com', 'BS in Hospitality Management', 'transferee', 'Rejected', '2025-07-24 06:25:48', '{"suffix":"","completeAddress":"456 Transfer St, Quezon City","zipCode":"1100","region":"NCR","province":"Metro Manila","municipality":"Quezon City","barangay":"Barangay 1","landline":"","phoneNumber":"09456789012","gender":"Female","civilStatus":"Single","nationality":"Filipino","dateOfBirth":"2004-12-20","placeOfBirth":"Quezon City","religion":"Roman Catholic","primarySchool":"QC Elementary School","primaryYearGraduated":"2016","secondarySchool":"QC High School","secondaryYearGraduated":"2022","strandFinished":"HUMSS","academicAchievement":"None","previousSchool":"University of Manila","courseTaken":"BS Tourism Management","father":{"familyName":"Navanes","givenName":"Juan","middleName":"Reyes","deceased":"No","address":"456 Transfer St, Quezon City","landline":"","mobile":"09567890123","occupation":"Driver"},"mother":{"familyName":"Navanes","givenName":"Maria","middleName":"Garcia","deceased":"No","maidenFamilyName":"Garcia","maidenGivenName":"Maria","maidenMiddleName":"Lopez","address":"456 Transfer St, Quezon City","landline":"","mobile":"09678901234","occupation":"Housewife"},"guardian":{"familyName":"Navanes","givenName":"Juan","middleName":"Reyes","address":"456 Transfer St, Quezon City","mobile":"09567890123","occupation":"Driver","relationship":"Father"}}'),
('APP-2025-51092', 'Alexander', 'Santos', 'Rodriguez', 'rmarcus0506@gmail.com', 'BS in Information Technology', 'new', 'Approved', '2025-07-24 12:06:53', '{"suffix":"","completeAddress":"789 Tech Avenue, Pasig City","zipCode":"1600","region":"NCR","province":"Metro Manila","municipality":"Pasig City","barangay":"Rosario","landline":"02-7654321","phoneNumber":"09789012345","gender":"Male","civilStatus":"Single","nationality":"Filipino","dateOfBirth":"2005-01-10","placeOfBirth":"Pasig","religion":"Roman Catholic","primarySchool":"Pasig Elementary School","primaryYearGraduated":"2017","secondarySchool":"Pasig Science High School","secondaryYearGraduated":"2023","strandFinished":"STEM","academicAchievement":"With High Honors","father":{"familyName":"Santos","givenName":"Ricardo","middleName":"Martinez","deceased":"No","address":"789 Tech Avenue, Pasig City","landline":"02-7654321","mobile":"09890123456","occupation":"Software Engineer"},"mother":{"familyName":"Santos","givenName":"Elena","middleName":"Torres","deceased":"No","maidenFamilyName":"Torres","maidenGivenName":"Elena","maidenMiddleName":"Dela Rosa","address":"789 Tech Avenue, Pasig City","landline":"02-7654321","mobile":"09901234567","occupation":"IT Manager"},"guardian":{"familyName":"Santos","givenName":"Ricardo","middleName":"Martinez","address":"789 Tech Avenue, Pasig City","mobile":"09890123456","occupation":"Software Engineer","relationship":"Father"}}'),
('APP-2025-32921', 'Rhed', 'Marcus', 'Valencia', 'rhedmarcus2@gmail.com', 'BS in Information Technology', 'new', 'Approved', '2025-07-24 14:21:09', '{"suffix":"","completeAddress":"456 Valencia Street, Kabacan, Cotabato","zipCode":"9407","region":"SOCCSKSARGEN","province":"Cotabato","municipality":"Kabacan","barangay":"Bannawag","landline":"","phoneNumber":"09941496942","gender":"Male","civilStatus":"Single","nationality":"Filipino","dateOfBirth":"2005-01-22","placeOfBirth":"Kabacan","religion":"Seventh-day Adventist","primarySchool":"Kabacan Elementary School","primaryYearGraduated":"2017","secondarySchool":"Kabacan National High School","secondaryYearGraduated":"2023","strandFinished":"STEM","academicAchievement":"With Honors","father":{"familyName":"Marcus","givenName":"Eduardo","middleName":"Santos","deceased":"No","address":"456 Valencia Street, Kabacan, Cotabato","landline":"","mobile":"09987123456","occupation":"Farmer"},"mother":{"familyName":"Marcus","givenName":"Rosita","middleName":"Torres","deceased":"No","maidenFamilyName":"Valencia","maidenGivenName":"Rosita","maidenMiddleName":"Dela Cruz","address":"456 Valencia Street, Kabacan, Cotabato","landline":"","mobile":"09941496943","occupation":"Teacher"},"guardian":{"familyName":"Marcus","givenName":"Eduardo","middleName":"Santos","address":"456 Valencia Street, Kabacan, Cotabato","mobile":"09987123456","occupation":"Farmer","relationship":"Father"}}');

-- Insert Sample Add/Drop Requests
INSERT INTO add_drop_requests (student_id, request_type, subject_code, subject_name, units, reason, target_section, status, request_date, processed_date, processed_by, admin_comments) VALUES
('2025-0001', 'add', 'IT002', 'Computer Programming 1', 3, 'Wanna advance this subject', 'A', 'approved', '2025-07-23 11:59:55', '2025-07-23 21:24:07', 'Admin', NULL),
('2025-0001', 'add', 'IT001', 'Introduction to Computing', 3, 'hghgv', 'A', 'approved', '2025-07-24 07:31:50', '2025-07-24 08:11:56', 'Admin Name', 'Approved by admin');

-- Insert Sample Student Subject Enrollments
INSERT INTO student_subject_enrollments (student_id, subject_code, subject_name, section, units, enrollment_status, enrollment_date, academic_year, semester) VALUES
('2025-0001', 'GE001', 'Understanding the Self', 'A', 3, 'Enrolled', '2025-06-15', '2025-2026', '1st'),
('2025-0001', 'IT001', 'Introduction to Computing', 'A', 3, 'Enrolled', '2025-06-15', '2025-2026', '1st'),
('2025-0001', 'GE002', 'Readings in Philippine History', 'A', 3, 'Enrolled', '2025-06-15', '2025-2026', '1st'),
('2025-0001', 'IT002', 'Computer Programming 1', 'A', 3, 'Enrolled', '2025-07-23', '2025-2026', '1st'),
('2025-0002', 'GE001', 'Understanding the Self', 'A', 3, 'Enrolled', '2025-06-15', '2025-2026', '1st'),
('2025-0002', 'IT001', 'Introduction to Computing', 'A', 3, 'Enrolled', '2025-06-15', '2025-2026', '1st'),
('2025-0002', 'GE002', 'Readings in Philippine History', 'A', 3, 'Enrolled', '2025-06-15', '2025-2026', '1st');

-- Insert Sample Notifications for Testing
INSERT INTO notifications (student_id, message, is_read, created_at) VALUES
('2025-0001', 'Your add request for Computer Programming 1 has been approved.', 0, '2025-07-24 08:11:56'),
('2025-0001', 'Your add request for Introduction to Computing has been approved.', 1, '2025-07-23 21:24:07'),
('2025-0001', 'Welcome to NCST! Your enrollment for this semester is now active.', 1, '2025-06-15 10:00:00'),
('2025-0002', 'Welcome to NCST! Your enrollment for this semester is now active.', 0, '2025-06-15 10:00:00'),
('2025-0002', 'Reminder: Please check your class schedule for any updates.', 0, '2025-08-01 14:30:00');

-- ===============================================
-- USEFUL VIEWS FOR REPORTING
-- ===============================================

-- Application Statistics View
CREATE VIEW `application_statistics` AS 
SELECT 
    `admission_application`.`status` AS `status`, 
    `admission_application`.`course` AS `desired_course`, 
    count(*) AS `application_count`, 
    DATE(`admission_application`.`submitted_at`) AS `application_date` 
FROM `admission_application` 
GROUP BY `admission_application`.`status`, `admission_application`.`course`, DATE(`admission_application`.`submitted_at`);

-- Student Registration Summary View
CREATE VIEW `student_registration_summary` AS 
SELECT 
    `s`.`student_id` AS `student_id`, 
    CONCAT(`s`.`first_name`, ' ', IFNULL(`s`.`middle_name`, ''), ' ', `s`.`last_name`) AS `full_name`, 
    `s`.`course` AS `course`, 
    `s`.`year_level` AS `year_level`, 
    `se`.`section_id` AS `section`, 
    `s`.`status` AS `status`, 
    COUNT(`ss`.`id`) AS `total_subjects`, 
    SUM(`ss`.`units`) AS `total_units` 
FROM `students` `s` 
LEFT JOIN `student_enrollments` `se` ON `s`.`student_id` = `se`.`student_id` 
LEFT JOIN `section_subjects` `ss` ON `se`.`section_id` = `ss`.`section_id` 
GROUP BY `s`.`id`;

COMMIT;

-- Success message
SELECT 'NCST Enrollment Database created successfully - CLEAN VERSION!' as message;
