-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 06, 2026 at 07:58 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `guidance_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `details`, `timestamp`) VALUES
(1, 3, 'Login', 'User logged in successfully', '2026-03-16 13:40:16'),
(2, 3, 'Logout', 'User logged out', '2026-03-16 13:44:21'),
(3, 4, 'Login', 'User logged in successfully', '2026-03-16 13:44:29'),
(4, 4, 'Export Report', 'Exported word report with filter: confirmed', '2026-03-16 13:59:02'),
(5, 4, 'Create Schedule', 'Created new schedule for HM 2nd Year Block A', '2026-03-16 14:01:47'),
(6, 4, 'Remove Block', 'Removed block A for BSIT 1st Year', '2026-03-16 14:03:08'),
(7, 4, 'Remove Block', 'Removed block A for HM 2nd Year', '2026-03-16 14:03:11'),
(8, 4, 'Logout', 'User logged out', '2026-03-16 14:03:46'),
(9, 3, 'Login', 'User logged in successfully', '2026-03-16 14:03:53'),
(10, 3, 'Logout', 'User logged out', '2026-03-16 14:04:04'),
(11, 4, 'Login', 'User logged in successfully', '2026-03-16 14:04:12'),
(12, 4, 'Create Schedule', 'Created new schedule for BSIT 2nd Year Block A', '2026-03-16 14:05:16'),
(13, 4, 'Logout', 'User logged out', '2026-03-16 14:05:18'),
(14, 3, 'Login', 'User logged in successfully', '2026-03-16 14:05:30'),
(15, 3, 'Logout', 'User logged out', '2026-03-16 14:35:28'),
(16, 4, 'Login', 'User logged in successfully', '2026-03-16 14:35:43'),
(17, 4, 'Logout', 'User logged out', '2026-03-16 14:36:27'),
(18, 3, 'Login', 'User logged in successfully', '2026-03-16 14:38:51'),
(19, 3, 'Logout', 'User logged out', '2026-03-16 14:39:24'),
(20, 4, 'Login', 'User logged in successfully', '2026-03-16 14:39:37'),
(21, 4, 'Logout', 'User logged out', '2026-03-16 14:46:55'),
(22, 3, 'Login', 'User logged in successfully', '2026-03-16 14:47:08'),
(23, 3, 'Logout', 'User logged out', '2026-03-16 14:49:31'),
(24, 4, 'Login', 'User logged in successfully', '2026-03-16 14:49:39'),
(25, 4, 'Create Schedule', 'Created new schedule for HM 2nd Year Block B', '2026-03-16 15:06:37'),
(26, 4, 'Logout', 'User logged out', '2026-03-16 15:08:04'),
(27, 5, 'Login', 'User logged in successfully', '2026-03-16 15:08:42'),
(28, 5, 'Logout', 'User logged out', '2026-03-16 15:09:11'),
(29, 4, 'Login', 'User logged in successfully', '2026-03-16 15:09:21'),
(30, 4, 'Create Appointment', 'Created appointment for student ID: 3', '2026-03-16 15:10:55'),
(31, 4, 'Logout', 'User logged out', '2026-03-16 15:11:00'),
(32, 3, 'Login', 'User logged in successfully', '2026-03-16 15:11:08'),
(33, 3, 'Logout', 'User logged out', '2026-03-16 15:11:39'),
(34, 4, 'Login', 'User logged in successfully', '2026-03-16 15:11:46'),
(35, 4, 'Update Student Status', 'Updated student ID: 3 to completed', '2026-03-16 15:11:59'),
(36, 4, 'Export Report', 'Exported word report with filter: completed', '2026-03-16 15:12:45'),
(37, 4, 'Update Appointment', 'Updated appointment ID: 2 to status: completed', '2026-03-16 15:13:47'),
(38, 4, 'Export Report', 'Exported pdf report with filter: all', '2026-03-16 15:14:22'),
(39, 4, 'Export Report', 'Exported word report with filter: all', '2026-03-16 15:14:37'),
(40, 4, 'Logout', 'User logged out', '2026-03-16 15:18:38'),
(41, 3, 'Login', 'User logged in successfully', '2026-03-17 02:45:27'),
(42, 3, 'Logout', 'User logged out', '2026-03-17 02:50:50'),
(43, 4, 'Login', 'User logged in successfully', '2026-03-17 02:51:12'),
(44, 4, 'Export Report', 'Exported word report with filter: all', '2026-03-17 02:51:51'),
(45, 3, 'Login', 'User logged in successfully', '2026-03-17 23:39:06'),
(46, 3, 'Logout', 'User logged out', '2026-03-17 23:39:52'),
(47, 4, 'Login', 'User logged in successfully', '2026-03-17 23:40:01'),
(48, 4, 'Logout', 'User logged out', '2026-03-17 23:41:30'),
(49, 3, 'Login', 'User logged in successfully', '2026-03-17 23:41:39'),
(50, 3, 'Logout', 'User logged out', '2026-03-17 23:43:36'),
(51, 4, 'Login', 'User logged in successfully', '2026-03-17 23:43:45'),
(52, 4, 'Logout', 'User logged out', '2026-03-17 23:45:41'),
(53, 3, 'Login', 'User logged in successfully', '2026-03-17 23:46:10'),
(54, 3, 'Logout', 'User logged out', '2026-03-18 00:00:37'),
(55, 4, 'Login', 'User logged in successfully', '2026-03-18 00:00:52'),
(56, 4, 'Export Report', 'Exported word report with filter: completed', '2026-03-18 00:28:02'),
(57, 4, 'Export Report', 'Exported word report with filter: completed', '2026-03-18 00:28:23'),
(58, 4, 'Export Report', 'Exported pdf report with filter: all', '2026-03-18 00:47:09'),
(59, 4, 'Export Report', 'Exported excel report with filter: all', '2026-03-18 00:47:14'),
(60, 4, 'Export Report', 'Exported pdf report with filter: all', '2026-03-18 00:47:37'),
(61, 4, 'Export Report', 'Exported pdf report with filter: all', '2026-03-18 00:49:06'),
(62, 4, 'Export Report', 'Exported excel report with filter: all', '2026-03-18 00:49:06'),
(63, 4, 'Export Report', 'Exported word report with filter: all', '2026-03-18 00:49:07'),
(64, 4, 'Export Report', 'Exported word report with filter: all', '2026-03-18 11:51:13'),
(65, 4, 'Export Report', 'Exported word report with filter: all', '2026-03-24 10:01:55'),
(66, 4, 'Logout', 'User logged out', '2026-03-24 10:03:29'),
(67, 3, 'Login', 'User logged in successfully', '2026-03-24 10:03:44'),
(68, 3, 'Logout', 'User logged out', '2026-03-24 10:15:48'),
(69, 3, 'Login', 'User logged in successfully', '2026-03-24 10:16:40'),
(70, 3, 'Login', 'User logged in successfully', '2026-03-24 11:04:42'),
(71, 3, 'Logout', 'User logged out', '2026-03-24 11:05:36'),
(72, 4, 'Login', 'User logged in successfully', '2026-03-24 11:05:58'),
(73, 4, 'Logout', 'User logged out', '2026-03-24 11:07:12'),
(74, 4, 'Login', 'User logged in successfully', '2026-03-24 11:08:48'),
(75, 4, 'Export Report', 'Exported PDF report with filter: all', '2026-03-24 11:18:19'),
(76, 4, 'Export Report', 'Exported PDF report with filter: all', '2026-03-24 11:18:33'),
(77, 4, 'Logout', 'User logged out', '2026-03-24 11:26:07'),
(78, 4, 'Login', 'User logged in successfully', '2026-03-24 11:40:13'),
(79, 4, 'Create Schedule', 'Created new schedule for HM 2nd Year Block B', '2026-03-24 11:47:59'),
(80, 4, 'Create Appointment', 'Created appointment for student ID: 5', '2026-03-24 11:48:27'),
(81, 4, 'Export Report', 'Exported PDF report with filter: all', '2026-03-24 11:48:40'),
(82, 4, 'Logout', 'User logged out', '2026-03-24 11:49:02');

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `schedule_id` int(11) NOT NULL,
  `appointment_date` date DEFAULT NULL,
  `appointment_time` time DEFAULT NULL,
  `status` enum('pending','confirmed','completed','cancelled') DEFAULT 'pending',
  `attended` tinyint(1) DEFAULT 0,
  `completed_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `purpose` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`id`, `student_id`, `schedule_id`, `appointment_date`, `appointment_time`, `status`, `attended`, `completed_at`, `notes`, `purpose`, `created_at`, `updated_at`) VALUES
(2, 3, 3, '2026-03-16', '11:10:00', 'completed', 0, NULL, '', 'councelling', '2026-03-16 15:10:55', '2026-03-16 15:13:47'),
(4, 5, 5, '2026-03-24', '21:50:00', 'pending', 0, NULL, '', 'councelling', '2026-03-24 11:48:27', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `appointment_checklist`
--

CREATE TABLE `appointment_checklist` (
  `id` int(11) NOT NULL,
  `appointment_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `course` varchar(50) NOT NULL,
  `year_level` varchar(20) NOT NULL,
  `block` varchar(10) NOT NULL,
  `status` enum('pending','confirmed','completed','cancelled') DEFAULT 'pending',
  `attended` tinyint(1) DEFAULT 0,
  `checklist_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointment_checklist`
--

INSERT INTO `appointment_checklist` (`id`, `appointment_id`, `student_id`, `course`, `year_level`, `block`, `status`, `attended`, `checklist_date`, `created_at`, `updated_at`) VALUES
(1, 2, 3, 'BSIT', '2nd Year', 'A', 'completed', 0, '2026-03-16', '2026-03-16 15:10:55', '2026-03-16 15:13:47'),
(3, 4, 5, 'HM', '2nd Year', 'A', 'pending', 0, '2026-03-24', '2026-03-24 11:48:27', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `schedule_id` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('present','absent','late','excused') DEFAULT 'absent',
  `check_in_time` time DEFAULT NULL,
  `check_out_time` time DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `marked_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `course_lists`
--

CREATE TABLE `course_lists` (
  `id` int(11) NOT NULL,
  `course` varchar(50) NOT NULL,
  `year_level` varchar(20) NOT NULL,
  `block` varchar(10) NOT NULL,
  `list_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `master_lists`
--

CREATE TABLE `master_lists` (
  `id` int(11) NOT NULL,
  `list_name` varchar(255) NOT NULL,
  `course` varchar(50) DEFAULT NULL,
  `year_level` varchar(20) DEFAULT NULL,
  `block` varchar(10) DEFAULT NULL,
  `schedule_id` int(11) DEFAULT NULL,
  `file_format` varchar(10) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` varchar(50) DEFAULT 'info',
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `type`, `message`, `is_read`, `created_at`) VALUES
(1, 5, 'appointment', 'A new appointment has been created for you on Mar 24, 2026 at 09:50 PM', 0, '2026-03-24 11:48:27');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_logs`
--

CREATE TABLE `password_reset_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `otp_code` varchar(10) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','used','expired') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_reset_logs`
--

INSERT INTO `password_reset_logs` (`id`, `user_id`, `email`, `otp_code`, `ip_address`, `created_at`, `status`) VALUES
(1, 3, 'lestermarcacinense@gmail.com', '201934', '::1', '2026-03-24 11:26:21', 'pending'),
(2, 3, 'lestermarcacinense@gmail.com', '764992', '::1', '2026-03-24 11:26:46', 'pending');

-- --------------------------------------------------------

--
-- Table structure for table `schedules`
--

CREATE TABLE `schedules` (
  `id` int(11) NOT NULL,
  `course` varchar(50) NOT NULL,
  `year_level` varchar(20) NOT NULL,
  `block` varchar(10) NOT NULL,
  `schedule_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `counselor` varchar(100) DEFAULT 'Guidance Counselor',
  `room` varchar(50) DEFAULT 'Guidance Office',
  `max_students` int(11) NOT NULL DEFAULT 30,
  `status` enum('available','cancelled','completed') DEFAULT 'available',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `schedules`
--

INSERT INTO `schedules` (`id`, `course`, `year_level`, `block`, `schedule_date`, `start_time`, `end_time`, `counselor`, `room`, `max_students`, `status`, `created_by`, `created_at`) VALUES
(3, 'BSIT', '2nd Year', 'A', '2026-03-16', '10:30:00', '12:00:00', 'keith', 'Guidance Office', 30, 'available', 4, '2026-03-16 14:05:16'),
(5, 'HM', '2nd Year', 'B', '2026-03-25', '09:50:00', '11:50:00', 'Guidance Counselor', 'Guidance Office', 50, 'available', 4, '2026-03-24 11:47:59');

-- --------------------------------------------------------

--
-- Table structure for table `student_status_history`
--

CREATE TABLE `student_status_history` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `old_status` varchar(20) DEFAULT NULL,
  `new_status` varchar(20) NOT NULL,
  `changed_by` int(11) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_status_history`
--

INSERT INTO `student_status_history` (`id`, `student_id`, `old_status`, `new_status`, `changed_by`, `notes`, `created_at`) VALUES
(1, 3, 'pending', 'completed', 4, '', '2026-03-16 15:11:59');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `student_id` varchar(50) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `course` varchar(50) DEFAULT NULL,
  `year_level` varchar(20) DEFAULT NULL,
  `block` varchar(10) DEFAULT NULL,
  `guidance_status` enum('pending','in_progress','completed','cancelled') DEFAULT 'pending',
  `last_interview_date` date DEFAULT NULL,
  `interview_notes` text DEFAULT NULL,
  `role` enum('student','admin') DEFAULT 'student',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `otp_code` varchar(10) DEFAULT NULL,
  `otp_expires` datetime DEFAULT NULL,
  `email_verified` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `student_id`, `email`, `password`, `first_name`, `last_name`, `course`, `year_level`, `block`, `guidance_status`, `last_interview_date`, `interview_notes`, `role`, `created_at`, `reset_token`, `reset_expires`, `otp_code`, `otp_expires`, `email_verified`) VALUES
(2, '2024-0001', 'student@olshco.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John', 'Doe', 'BSIT', '1st Year', 'A', 'pending', NULL, NULL, 'student', '2026-03-16 13:39:17', NULL, NULL, NULL, NULL, 1),
(3, '24-00424', 'lestermarcacinense@gmail.com', '$2y$10$scmPXXE2dXWqMNN1jsz3i.IT1yAX6snwI2w9gRo/2ZEZOI1yrfob2', 'Lester ', 'Cinense', 'BSIT', '2nd Year', 'A', 'completed', '2026-03-16', '\n', 'student', '2026-03-16 13:40:08', NULL, NULL, '764992', '2026-03-24 19:41:46', 1),
(4, 'ADMIN001', 'admin@olshco.edu.ph', '$2y$10$pBIMgFLMNg4v2l8Noot6IuUFwjtNIop3oWFqGaRVFhY6hR7C5/Hty', 'System', 'Administrator', NULL, NULL, NULL, 'pending', NULL, NULL, 'admin', '2026-03-16 13:43:59', NULL, NULL, NULL, NULL, 1),
(5, '17-03726', 'lestermarc@gmail.com', '$2y$10$EB5FW317z2TMro5caxwO5uemU2YRiVFrOo58tTjqd5TC2O9K0G1WG', 'Jenelyn', 'Sunido', 'HM', '2nd Year', 'A', 'pending', NULL, NULL, 'student', '2026-03-16 15:08:35', NULL, NULL, NULL, NULL, 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_student_schedule` (`student_id`,`schedule_id`),
  ADD KEY `schedule_id` (`schedule_id`);

--
-- Indexes for table `appointment_checklist`
--
ALTER TABLE `appointment_checklist`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_student_checklist` (`student_id`,`appointment_id`,`checklist_date`),
  ADD KEY `appointment_id` (`appointment_id`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_student_attendance` (`student_id`,`schedule_id`,`attendance_date`),
  ADD KEY `marked_by` (`marked_by`),
  ADD KEY `idx_attendance_student` (`student_id`,`attendance_date`),
  ADD KEY `idx_attendance_schedule` (`schedule_id`);

--
-- Indexes for table `course_lists`
--
ALTER TABLE `course_lists`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `master_lists`
--
ALTER TABLE `master_lists`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `schedule_id` (`schedule_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `password_reset_logs`
--
ALTER TABLE `password_reset_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `schedules`
--
ALTER TABLE `schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `student_status_history`
--
ALTER TABLE `student_status_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `changed_by` (`changed_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `student_id` (`student_id`),
  ADD KEY `idx_student_course` (`course`,`year_level`,`block`),
  ADD KEY `idx_student_status` (`guidance_status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=83;

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `appointment_checklist`
--
ALTER TABLE `appointment_checklist`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `course_lists`
--
ALTER TABLE `course_lists`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `master_lists`
--
ALTER TABLE `master_lists`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `password_reset_logs`
--
ALTER TABLE `password_reset_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `schedules`
--
ALTER TABLE `schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `student_status_history`
--
ALTER TABLE `student_status_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`schedule_id`) REFERENCES `schedules` (`id`);

--
-- Constraints for table `appointment_checklist`
--
ALTER TABLE `appointment_checklist`
  ADD CONSTRAINT `appointment_checklist_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `appointment_checklist_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`schedule_id`) REFERENCES `schedules` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_ibfk_3` FOREIGN KEY (`marked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `course_lists`
--
ALTER TABLE `course_lists`
  ADD CONSTRAINT `course_lists_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `master_lists`
--
ALTER TABLE `master_lists`
  ADD CONSTRAINT `master_lists_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `master_lists_ibfk_2` FOREIGN KEY (`schedule_id`) REFERENCES `schedules` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `password_reset_logs`
--
ALTER TABLE `password_reset_logs`
  ADD CONSTRAINT `password_reset_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `schedules`
--
ALTER TABLE `schedules`
  ADD CONSTRAINT `schedules_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `student_status_history`
--
ALTER TABLE `student_status_history`
  ADD CONSTRAINT `student_status_history_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_status_history_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
