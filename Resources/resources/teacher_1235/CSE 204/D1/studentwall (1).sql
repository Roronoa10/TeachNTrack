-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 08, 2025 at 05:38 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `studentwall`
--

-- --------------------------------------------------------

--
-- Table structure for table `academic_extensions`
--

CREATE TABLE `academic_extensions` (
  `extension_id` int(11) NOT NULL,
  `extra_type_id` int(11) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `section_name` varchar(50) NOT NULL,
  `extension_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `instruction` text DEFAULT NULL,
  `created_by` varchar(20) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `academic_extensions`
--

INSERT INTO `academic_extensions` (`extension_id`, `extra_type_id`, `course_code`, `section_name`, `extension_date`, `start_time`, `end_time`, `instruction`, `created_by`, `created_at`) VALUES
(13, 7, 'CSE 101', 'D2', '2025-09-18', '17:00:00', '18:00:00', 'ok', '1234', '2025-09-17 16:32:48'),
(15, 9, 'CSE 101', 'D2', '2025-09-30', '19:33:00', '20:33:00', '', '1234', '2025-09-22 18:34:14'),
(18, 1, 'ML 412', 'D2', '2025-12-23', '16:38:00', '17:38:00', 'ok', '1235', '2025-12-04 03:38:25'),
(19, 12, 'ML 412', 'D1', '2025-12-24', '16:40:00', '17:40:00', 'ok', '1235', '2025-12-04 03:40:37');

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`) VALUES
(1, 'student2025', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

CREATE TABLE `assignments` (
  `assignment_id` int(11) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `section_name` varchar(50) NOT NULL,
  `teacher_id` varchar(20) NOT NULL,
  `title` varchar(255) NOT NULL,
  `instructions` text DEFAULT NULL,
  `max_marks` decimal(5,2) DEFAULT NULL,
  `due_date` datetime DEFAULT NULL,
  `allow_late_submission` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `assignment_type` varchar(100) NOT NULL,
  `course_type` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assignments`
--

INSERT INTO `assignments` (`assignment_id`, `course_code`, `section_name`, `teacher_id`, `title`, `instructions`, `max_marks`, `due_date`, `allow_late_submission`, `created_at`, `updated_at`, `assignment_type`, `course_type`) VALUES
(75, 'ML 412', 'D1', '1235', 'CLP 1', 'NO', 10.00, '2025-09-11 23:59:00', 0, '2025-09-10 09:33:31', '2025-09-10 09:33:31', 'CLP', 'lab'),
(76, 'ML 412', 'D1', '1235', 'CLP 2', 'YES', 10.00, '2025-09-11 23:59:00', 1, '2025-09-10 09:33:48', '2025-09-10 09:33:48', 'CLP', 'lab'),
(79, 'ML 412', 'D1', '1235', 'Lab Report 1', 't', 10.00, '2025-09-11 23:59:00', 0, '2025-09-10 10:54:18', '2025-09-10 10:54:18', 'LAB Report', 'lab'),
(80, 'ML 412', 'D1', '1235', 'Lab Report 2', 'Yes', 10.00, '2025-09-18 23:59:00', 0, '2025-09-10 11:38:26', '2025-09-10 11:38:26', 'LAB Report', 'lab'),
(83, 'ML 412', 'D1', '1235', 'Attendance', 'yes', 10.00, NULL, 0, '2025-09-10 12:36:06', '2025-09-10 12:36:06', 'Attendance', 'lab'),
(84, 'ML 412', 'D1', '1235', 'Lab Final', 'Good', 25.00, '2025-09-18 23:59:00', 0, '2025-09-17 10:00:13', '2025-09-17 10:00:13', 'LAB Final', 'lab'),
(86, 'ML 412', 'D1', '1235', 'Extra CLP 1', '', 10.00, NULL, 0, '2025-09-22 10:30:54', '2025-09-23 10:44:43', 'CLP', 'lab'),
(97, 'ML 412', 'D1', '1235', 'CLP 5', 'Ok', 10.00, '2025-09-27 23:59:00', 0, '2025-09-23 10:45:46', '2025-09-23 10:45:46', 'CLP', 'lab'),
(100, 'ML 412', 'D1', '1235', 'CLP 6', 'ok', 10.00, '2025-09-30 23:59:00', 0, '2025-09-24 18:24:31', '2025-09-24 18:24:31', 'CLP', 'lab'),
(101, 'ML 412', 'D1', '1235', 'Project Progress', '', 7.00, '2025-09-27 23:59:00', 0, '2025-09-25 10:06:44', '2025-09-25 10:06:44', 'Project Progress', 'lab'),
(102, 'ML 412', 'D1', '1235', 'Project Proposal', '', 3.00, '2025-09-29 23:59:00', 0, '2025-09-25 10:06:57', '2025-09-25 10:06:57', 'Porject Proposal', 'lab'),
(103, 'ML 412', 'D1', '1235', 'CLP 8', 'ccc', 10.00, '2025-09-27 17:59:00', 1, '2025-09-27 06:41:22', '2025-09-27 06:41:50', 'CLP', 'lab'),
(104, 'ML 412', 'D1', '1235', 'lab report 10', NULL, 10.00, NULL, 0, '2025-09-27 06:54:44', '2025-09-27 06:54:44', 'LAB Report', 'lab'),
(105, 'ML 412', 'D1', '1235', 'CLP 10', 'Ok', 10.00, '2026-03-18 23:59:00', 0, '2025-11-28 20:37:03', '2025-11-28 20:37:03', 'CLP', 'lab'),
(106, 'ML 412', 'D1', '1235', 'LAB Report 11', '', 10.00, '2025-12-15 23:59:00', 0, '2025-12-03 13:09:33', '2025-12-03 13:09:33', 'LAB Report', 'lab');

-- --------------------------------------------------------

--
-- Table structure for table `assignment_categories`
--

CREATE TABLE `assignment_categories` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `category_type` enum('lab','theory') NOT NULL,
  `category_mark` decimal(5,2) NOT NULL,
  `display_order` int(11) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assignment_categories`
--

INSERT INTO `assignment_categories` (`id`, `category_name`, `category_type`, `category_mark`, `display_order`, `created_at`) VALUES
(1, 'Class Test', 'theory', 10.00, 6, '2025-09-09 09:21:51'),
(2, 'CLP', 'lab', 15.00, 1, '2025-09-09 09:44:08'),
(3, 'LAB Report', 'lab', 10.00, 2, '2025-09-09 12:08:30'),
(4, 'Attendance', 'lab', 10.00, 3, '2025-09-10 09:12:55'),
(5, 'LAB Final', 'lab', 30.00, 5, '2025-09-10 09:13:21'),
(6, 'Project Final', 'lab', 25.00, 4, '2025-09-10 09:13:50'),
(7, 'Project Report', 'lab', 15.00, 6, '2025-09-10 09:15:03'),
(8, 'Porject Proposal', 'lab', 3.00, 8, '2025-09-10 09:15:27'),
(9, 'Project Progress', 'lab', 7.00, 7, '2025-09-10 09:15:45'),
(10, 'KSA 1', 'theory', 10.00, 2, '2025-12-03 13:19:12'),
(11, 'KSA 2', 'theory', 10.00, 3, '2025-12-03 13:19:28'),
(12, 'Attendance', 'theory', 10.00, 1, '2025-12-03 13:21:34'),
(13, 'MID', 'theory', 30.00, 5, '2025-12-03 13:21:44'),
(14, 'Final', 'theory', 40.00, 7, '2025-12-03 13:21:57'),
(15, 'Assignment', 'theory', 5.00, 10, '2025-12-03 13:25:47');

-- --------------------------------------------------------

--
-- Table structure for table `assignment_files`
--

CREATE TABLE `assignment_files` (
  `file_id` int(11) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_size` int(11) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assignment_files`
--

INSERT INTO `assignment_files` (`file_id`, `assignment_id`, `file_name`, `file_path`, `file_size`, `uploaded_at`) VALUES
(19, 84, 'studentwall.sql', '../Student_Wall/uploads/assignments/84/studentwall.sql', 47023, '2025-09-17 10:00:13'),
(32, 97, 'colorful_document.pdf', '../Student_Wall/uploads/assignments/97/colorful_document.pdf', 8852, '2025-09-23 10:45:46');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `section_name` varchar(50) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('Present','Absent') DEFAULT 'Present',
  `remarks` text DEFAULT NULL,
  `recorded_by` varchar(20) NOT NULL,
  `recorded_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `course_code`, `section_name`, `student_id`, `attendance_date`, `status`, `remarks`, `recorded_by`, `recorded_at`) VALUES
(95, 'CSE 101', 'D2', '048', '2025-09-20', 'Absent', ' Approved via request: Ok Approves Approved via request: Ok Approves Approved via request: Ok Approved', '1234', '2025-09-10 22:46:55'),
(96, 'CSE 101', 'D2', '048', '2025-09-22', 'Present', '', '1234', '2025-09-10 22:46:55'),
(97, 'CSE 101', 'D2', '048', '2025-09-27', 'Present', ' Approved via request: ', '1234', '2025-09-10 22:46:55'),
(99, 'ML 412', 'D1', '048', '2025-09-23', 'Present', ' Approved via request: ok Approved via request: ok Approved via request: ok Approved via request: ok', '1235', '2025-09-10 22:46:55'),
(100, 'ML 412', 'D1', '048', '2025-09-24', 'Present', '', '1235', '2025-09-10 22:46:55'),
(101, 'ML 412', 'D1', '048', '2025-09-30', 'Present', ' Approved via request: ', '1235', '2025-09-10 22:46:55'),
(102, 'ML 412', 'D1', '048', '2025-10-01', 'Present', '', '1235', '2025-09-10 22:46:55'),
(103, 'ML 412', 'D1', '048', '2025-10-07', 'Present', '', '1235', '2025-09-10 22:46:55'),
(104, 'ML 412', 'D1', '048', '2025-10-08', 'Present', ' Approved via request:  Approved via request: ', '1235', '2025-09-10 22:46:55'),
(105, 'ML 412', 'D1', '048', '2025-10-14', 'Present', ' Approved via request:  Approved via request:  Approved via request: ', '1235', '2025-09-10 22:46:55'),
(106, 'ML 412', 'D1', '048', '2025-10-15', 'Present', '', '1235', '2025-09-10 22:46:55'),
(108, 'ML 412', 'D1', '048', '2025-11-04', 'Present', ' Approved via request:  Approved via request: ', '1235', '2025-09-10 22:46:55'),
(109, 'ML 412', 'D1', '048', '2025-11-05', 'Present', ' Approved via request:  Approved via request: ', '1235', '2025-09-10 22:46:55'),
(134, 'ML 412', 'D1', '221902071', '2025-09-23', 'Present', '', '1235', '2025-09-17 16:14:08'),
(136, 'ML 412', 'D1', '221902071', '2025-09-24', 'Absent', '', '1235', '2025-09-17 16:15:47'),
(138, 'ML 412', 'D1', '221902071', '2025-09-30', 'Present', '', '1235', '2025-09-17 16:15:53'),
(140, 'ML 412', 'D1', '221902071', '2025-11-05', 'Present', ' Approved via request: OK Fine', '1235', '2025-09-17 16:15:59'),
(144, 'ML 412', 'D1', '221902071', '2025-10-07', 'Present', '', '1235', '2025-09-17 16:43:06'),
(150, 'ML 412', 'D1', '221902071', '2025-11-04', 'Present', '', '1235', '2025-09-18 03:38:42'),
(152, 'CSE 101', 'D2', '048', '2025-09-29', 'Present', '', '1234', '2025-09-21 16:56:31'),
(160, 'ML 412', 'D1', '048', '2025-11-11', 'Present', ' Approved via request: ok', '1235', '2025-09-23 14:51:18'),
(161, 'ML 412', 'D1', '221902071', '2025-11-11', 'Absent', '', '1235', '2025-09-23 14:51:18'),
(162, 'ML 412', 'D1', '221902078', '2025-11-11', 'Absent', '', '1235', '2025-09-23 14:51:18'),
(163, 'ML 412', 'D1', '048', '2025-11-12', 'Absent', '', '1235', '2025-09-23 14:57:27'),
(164, 'ML 412', 'D1', '221902071', '2025-11-12', 'Present', '', '1235', '2025-09-23 14:57:27'),
(165, 'ML 412', 'D1', '221902078', '2025-11-12', 'Absent', '', '1235', '2025-09-23 14:57:27'),
(166, 'ML 412', 'D1', '048', '2025-11-18', 'Present', '', '1235', '2025-09-23 16:40:46'),
(167, 'ML 412', 'D1', '221902071', '2025-11-18', 'Present', '', '1235', '2025-09-23 16:40:46'),
(168, 'ML 412', 'D1', '221902078', '2025-11-18', 'Absent', '', '1235', '2025-09-23 16:40:46'),
(169, 'ML 412', 'D1', '048', '2025-11-19', 'Present', '', '1235', '2025-09-23 16:47:39'),
(170, 'ML 412', 'D1', '221902071', '2025-11-19', 'Absent', '', '1235', '2025-09-23 16:47:39'),
(171, 'ML 412', 'D1', '221902078', '2025-11-19', 'Absent', '', '1235', '2025-09-23 16:47:39'),
(172, 'ML 412', 'D1', '048', '2025-11-25', 'Present', ' Approved via request: ok done', '1235', '2025-09-24 15:14:01'),
(173, 'ML 412', 'D1', '221902071', '2025-11-25', 'Absent', '', '1235', '2025-09-24 15:14:01'),
(174, 'ML 412', 'D1', '221902078', '2025-11-25', 'Absent', '', '1235', '2025-09-24 15:14:01'),
(175, 'ML 412', 'D1', '048', '2025-11-26', 'Absent', '', '1235', '2025-09-24 16:16:31'),
(176, 'ML 412', 'D1', '221902071', '2025-11-26', 'Absent', '', '1235', '2025-09-24 16:16:31'),
(177, 'ML 412', 'D1', '221902078', '2025-11-26', 'Absent', '', '1235', '2025-09-24 16:16:31'),
(180, 'ML 412', 'D1', '221902078', '2025-09-23', 'Present', '', '1235', '2025-09-24 16:21:07'),
(181, 'ML 412', 'D1', '048', '2025-12-02', 'Absent', '', '1235', '2025-09-24 16:24:06'),
(182, 'ML 412', 'D1', '221902071', '2025-12-02', 'Absent', '', '1235', '2025-09-24 16:24:06'),
(183, 'ML 412', 'D1', '221902078', '2025-12-02', 'Absent', '', '1235', '2025-09-24 16:24:06'),
(187, 'ML 412', 'D1', '048', '2025-12-03', 'Present', '', '1235', '2025-09-25 17:27:08'),
(188, 'ML 412', 'D1', '221902071', '2025-12-03', 'Absent', '', '1235', '2025-09-25 17:27:08'),
(189, 'ML 412', 'D1', '221902078', '2025-12-03', 'Absent', '', '1235', '2025-09-25 17:27:08'),
(193, 'ML 412', 'D1', '048', '2025-12-09', 'Present', '', '1235', '2025-11-28 17:07:10'),
(194, 'ML 412', 'D1', '221902071', '2025-12-09', 'Present', '', '1235', '2025-11-28 17:07:10'),
(195, 'ML 412', 'D1', '221902078', '2025-12-09', 'Present', '', '1235', '2025-11-28 17:07:10');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_requests`
--

CREATE TABLE `attendance_requests` (
  `request_id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `section_name` varchar(50) NOT NULL,
  `absent_date` date NOT NULL,
  `short_reason` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `proof_file` varchar(255) DEFAULT NULL,
  `request_status` enum('Pending','Approved','Rejected','Need_Offline_Meeting') DEFAULT 'Pending',
  `teacher_feedback` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_requests`
--

INSERT INTO `attendance_requests` (`request_id`, `student_id`, `course_code`, `section_name`, `absent_date`, `short_reason`, `description`, `proof_file`, `request_status`, `teacher_feedback`, `created_at`, `updated_at`) VALUES
(9, '048', 'ML 412', 'D1', '2025-11-05', 'I Have Fever', 'Yes', NULL, 'Approved', '', '2025-09-10 14:30:56', '2025-09-10 14:58:28'),
(10, '048', 'ML 412', 'D1', '2025-11-04', 'I Have Fever', 'Yes', NULL, 'Approved', '', '2025-09-10 14:59:20', '2025-09-10 14:59:34'),
(11, '048', 'ML 412', 'D1', '2025-10-14', 'yes', '', NULL, 'Approved', '', '2025-09-10 15:07:18', '2025-09-10 15:18:52'),
(12, '048', 'ML 412', 'D1', '2025-10-08', 'yes', '', NULL, 'Approved', '', '2025-09-10 15:50:54', '2025-09-10 15:51:13'),
(13, '048', 'ML 412', 'D1', '2025-09-30', 'I Have Fever', '', NULL, 'Approved', '', '2025-09-10 16:06:01', '2025-09-10 16:06:11'),
(14, '221902071', 'ML 412', 'D1', '2025-11-05', 'I had fever', 'jgdsjdshfjdsfisdfidsufhdkhfisdhggrrr', '../uploads/attendance_proofs/proof_221902071_1758104188.jpg', 'Approved', 'OK Fine', '2025-09-17 10:16:28', '2025-09-17 10:17:10'),
(15, '048', 'ML 412', 'D1', '2025-09-23', 'I Have Fever', 'no', NULL, 'Approved', 'ok', '2025-09-21 11:00:03', '2025-09-21 11:00:27'),
(16, '048', 'CSE 101', 'D2', '2025-09-27', 'I Have Fever', 'Ok OK No no', '../uploads/attendance_proofs/proof_048_1758535930.jpg', 'Approved', '', '2025-09-22 10:12:10', '2025-09-22 10:13:03'),
(18, '048', 'CSE 101', 'D2', '2025-09-20', 'I Have Fever', 'Cows are gentle, domesticated animals that play a vital role in agriculture and human society. They are herbivorous mammals known for their ability to produce milk, which is a crucial food source for people of all ages. Cows typically graze on grass and hay, and their milk is used to create various dairy products such as cheese, butter, and yogurt. In addition to providing milk, cows are also used for ploughing fields and transporting goods, making them invaluable to farmers.\r\nCows are often seen as symbols of kindness and are respected in many cultures around the world. In Hinduism, for example, cows are revered and considered sacred, often referred to as \"Gau Mata\" or Mother Cow. This reverence highlights their importance not only as a source of food but also as a part of cultural identity.\r\nMoreover, cows contribute to the ecosystem by providing natural fertilizer through their dung, which is used to enrich soil for farming. Their gentle demeanor and significant contributions to human life make cows one of the most important animals in agriculture and society. Overall, cows are not just livestock; they are integral to the livelihoods of many and hold a special place in the hearts of people globally. \r\nA Plus Topper\r\n+2\r\n', '../uploads/attendance_proofs/proof_048_1758540802.jpg', 'Approved', 'Ok Approved', '2025-09-22 11:30:39', '2025-09-22 12:07:08'),
(19, '048', 'ML 412', 'D1', '2025-12-02', 'I Have Fever', '', NULL, 'Need_Offline_Meeting', 'Need a offline meeting', '2025-09-24 17:27:36', '2025-09-24 17:57:09'),
(21, '048', 'ML 412', 'D1', '2025-11-25', 'I Have Fever', '', NULL, 'Approved', 'ok done', '2025-09-24 17:43:57', '2025-09-24 17:54:47'),
(22, '048', 'ML 412', 'D1', '2025-11-11', 'Medical', 'deno==mo', '../uploads/attendance_proofs/proof_048_1758954179.jpg', 'Approved', 'ok', '2025-09-27 06:22:59', '2025-09-27 06:24:51');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_summary`
--

CREATE TABLE `attendance_summary` (
  `id` int(11) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `section_name` varchar(50) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `total_present` int(11) DEFAULT 0,
  `total_absent` int(11) DEFAULT 0,
  `attendance_percentage` decimal(5,2) DEFAULT 0.00,
  `last_updated` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `category_settings`
--

CREATE TABLE `category_settings` (
  `id` int(11) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `section_name` varchar(50) NOT NULL,
  `teacher_id` varchar(20) NOT NULL,
  `average_categories` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`average_categories`)),
  `best_of_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`best_of_values`)),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `category_settings`
--

INSERT INTO `category_settings` (`id`, `course_code`, `section_name`, `teacher_id`, `average_categories`, `best_of_values`, `updated_at`) VALUES
(1, 'ML 412', 'D1', '1235', '[\"CLP\",\"LAB Report\"]', '{\"CLP\":\"4\",\"LAB Report\":\"1\",\"Attendance\":3,\"LAB Final\":3,\"Porject Proposal\":3,\"Project Final\":3,\"Project Progress\":3,\"Project Report\":3}', '2025-09-27 06:46:21');

-- --------------------------------------------------------

--
-- Table structure for table `class_stream_posts`
--

CREATE TABLE `class_stream_posts` (
  `post_id` int(11) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `section_name` varchar(20) NOT NULL,
  `teacher_id` varchar(20) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `content` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `allow_comments` tinyint(1) DEFAULT 1,
  `is_pinned` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `student_id` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `class_stream_posts`
--

INSERT INTO `class_stream_posts` (`post_id`, `course_code`, `section_name`, `teacher_id`, `title`, `content`, `file_path`, `allow_comments`, `is_pinned`, `created_at`, `student_id`) VALUES
(27, 'ML 412', 'D1', NULL, 'good morning', 'Joy Bangla', '../uploads/stream_files/1757740189_download (1).jpg', 1, 0, '2025-09-13 05:09:49', '221902071'),
(31, 'ML 412', 'D1', NULL, 'Hello', 'Hi', NULL, 1, 0, '2025-09-13 06:38:47', '221902071'),
(32, 'ML 412', 'D1', NULL, 'Hi', 'Hello Everyone', NULL, 1, 0, '2025-09-13 06:45:25', '221902071'),
(35, 'CSE 203', 'D1', NULL, 'HI', 'Hello', '../uploads/stream_files/1758102351_download (1).jpg', 1, 0, '2025-09-17 09:45:51', '221902078'),
(36, 'CSE 203', 'D1', '1235', 'OK', 'No', '../uploads/stream_files/1758102367_messi-world-cup.jpg', 1, 0, '2025-09-17 09:46:07', NULL),
(40, 'ML 412', 'D1', NULL, 'Hello', 'Hi', '../uploads/stream_files/1760275456_429413-PE7KGW-858.jpg', 1, 0, '2025-10-12 13:24:16', '048'),
(41, 'ML 412', 'D1', NULL, 'ok', '', NULL, 1, 0, '2025-10-12 13:28:23', '048'),
(42, 'CSE 101', 'D2', '1234', 'Hello', 'Hi', NULL, 1, 0, '2025-10-12 14:31:49', NULL),
(43, 'ML 412', 'D1', '1235', 'Thik ace', 'Ok OK', NULL, 1, 0, '2025-10-12 14:36:51', NULL),
(44, 'ML 412', 'D1', NULL, 'Ok Fine', 'thik aci', '../uploads/stream_files/1760279895_cfef786b-325f-49c1-9ca6-210eae28a753.pdf', 1, 0, '2025-10-12 14:38:15', '048'),
(45, 'ML 412', 'D1', '1235', 'nice', 'What Are You Doing!', NULL, 1, 0, '2025-10-12 14:53:01', NULL),
(49, 'ML 412', 'D1', NULL, 'Mid Term PDF', 'Here You Can Find the PDF', '../uploads/stream_files/1764359833_TeachNTrack_class_diagram.svg', 1, 0, '2025-11-28 19:57:13', '048');

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `course_name` varchar(100) NOT NULL,
  `course_type` varchar(50) DEFAULT NULL,
  `department` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `semester_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`id`, `course_code`, `course_name`, `course_type`, `department`, `created_at`, `semester_id`) VALUES
(42, 'CSE 101', 'Discrete Mathematics', 'Theory', 'CSE', '2025-09-07 09:34:25', 2),
(43, 'ML 412', 'Machine Learning LAB', 'Lab', 'CSE', '2025-09-07 09:51:44', 2),
(45, 'CSE 203', 'Data Logic Design', 'Theory', 'CSE', '2025-09-07 09:56:56', 2),
(46, 'CSE 204', 'Data Logic Design LAB', 'Lab', 'CSE', '2025-09-07 10:21:13', 2),
(47, 'CSE 305', 'Operating System', 'Theory', 'CSE', '2025-10-08 10:09:10', 2),
(48, 'EAP 105', 'English for Academic Purpose III', 'Theory', 'CSE', '2025-10-08 10:17:09', 2),
(54, 'CSE 435', 'Data Mining', 'Theory', 'CSE', '2025-12-01 00:42:41', 2);

-- --------------------------------------------------------

--
-- Table structure for table `course_category_selection`
--

CREATE TABLE `course_category_selection` (
  `id` int(11) NOT NULL,
  `semester_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `category_type` varchar(10) NOT NULL,
  `assigned_mark` decimal(5,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `course_category_selection`
--

INSERT INTO `course_category_selection` (`id`, `semester_id`, `category_id`, `category_type`, `assigned_mark`) VALUES
(47, 2, 4, 'lab', 10.00),
(48, 2, 2, 'lab', 10.00),
(49, 2, 5, 'lab', 25.00),
(50, 2, 3, 'lab', 10.00),
(51, 2, 8, 'lab', 3.00),
(52, 2, 6, 'lab', 25.00),
(53, 2, 9, 'lab', 7.00),
(54, 2, 7, 'lab', 10.00),
(55, 2, 12, 'theory', 5.00),
(56, 2, 1, 'theory', 10.00),
(57, 2, 14, 'theory', 40.00),
(58, 2, 10, 'theory', 5.00),
(59, 2, 11, 'theory', 10.00),
(60, 2, 13, 'theory', 30.00);

-- --------------------------------------------------------

--
-- Table structure for table `extra_types`
--

CREATE TABLE `extra_types` (
  `extra_id` int(11) NOT NULL,
  `extra_type` varchar(100) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `extra_types`
--

INSERT INTO `extra_types` (`extra_id`, `extra_type`, `created_at`) VALUES
(1, 'Extra Class', '2025-07-21 00:23:44'),
(7, 'Extra Class Test', '2025-07-21 00:49:34'),
(8, 'Extra Lab Class', '2025-07-21 00:49:45'),
(9, 'Lab Final', '2025-07-21 00:50:04'),
(10, 'Class Presentation', '2025-07-21 00:50:19'),
(11, 'Lab Presentation', '2025-07-21 00:50:33'),
(12, 'Class Test', '2025-07-21 18:21:58');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `section_name` varchar(50) NOT NULL,
  `sender_id` varchar(20) NOT NULL,
  `sender_type` enum('student','teacher') NOT NULL,
  `message` text DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `sent_at` datetime DEFAULT current_timestamp(),
  `is_pinned` tinyint(1) DEFAULT 0,
  `reply_to` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `course_code`, `section_name`, `sender_id`, `sender_type`, `message`, `file_name`, `file_path`, `sent_at`, `is_pinned`, `reply_to`) VALUES
(29, 'CSE 101', 'D2', '048', 'student', 'Hello everyone', 'Tafida.pdf', 'uploads/message/msg_68eb4db7ad7417.03249944_Tafida.pdf', '2025-10-12 12:41:59', 1, NULL),
(30, 'CSE 101', 'D2', '048', 'student', 'ok', 'Screenshot 2025-09-05 003911.png', 'uploads/message/msg_68eb4e68eeb0f4.71765378_Screenshot 2025-09-05 003911.png', '2025-10-12 12:44:56', 0, NULL),
(31, 'CSE 101', 'D2', '048', 'student', 'yes', NULL, NULL, '2025-10-12 13:09:01', 0, NULL),
(32, 'CSE 101', 'D2', '048', 'student', 'ok', NULL, NULL, '2025-10-12 13:09:12', 0, NULL),
(33, 'CSE 101', 'D2', '048', 'student', 'no', NULL, NULL, '2025-10-12 13:11:19', 0, NULL),
(34, 'ML 412', 'D1', '048', 'student', 'hi', NULL, NULL, '2025-10-12 18:43:14', 0, NULL),
(35, 'ML 412', 'D1', '1235', 'teacher', 'no', NULL, NULL, '2025-11-29 02:41:16', 0, NULL),
(36, 'ML 412', 'D1', '1235', 'teacher', 'ok done', 'ChatGPT Image Nov 23, 2025, 05_55_15 PM.png', 'uploads/message/msg_692a08fbb18ac6.25328661_ChatGPT Image Nov 23, 2025, 05_55_15 PM.png', '2025-11-29 02:41:31', 0, NULL),
(37, 'ML 412', 'D1', '1235', 'teacher', '💯💯💯💯', NULL, NULL, '2025-11-29 02:41:44', 0, NULL),
(38, 'ML 412', 'D1', '1235', 'teacher', 'oh shit', NULL, NULL, '2025-11-29 02:42:44', 0, NULL),
(39, 'ML 412', 'D1', '048', 'student', 'nice', NULL, NULL, '2025-12-01 05:21:49', 0, NULL),
(40, 'ML 412', 'D2', '1235', 'teacher', 'hi', NULL, NULL, '2025-12-04 03:24:43', 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `role` enum('student','teacher') NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `link` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `role`, `title`, `message`, `is_read`, `created_at`, `link`) VALUES
(1, '1235', 'teacher', 'Attendance Recorded', 'You took attendance for ML 412 - Section D1 on 2025-11-11 at 10:51 AM.', 1, '2025-09-23 08:51:18', 'view_attendance.php?course_code=ML+412&section_name=D1'),
(2, '048', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-11-11 at 10:51 AM.', 1, '2025-09-23 08:51:18', 'view_my_attendance.php?course_code=ML+412&section_name=D1'),
(3, '221902071', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-11-11 at 10:51 AM.', 1, '2025-09-23 08:51:18', 'view_my_attendance.php?course_code=ML+412&section_name=D1'),
(4, '221902078', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-11-11 at 10:51 AM.', 1, '2025-09-23 08:51:18', 'view_my_attendance.php?course_code=ML+412&section_name=D1'),
(5, '1235', 'teacher', 'Attendance Recorded', 'You took attendance for ML 412 - Section D1 on 2025-11-12 at 10:57 AM.', 1, '2025-09-23 08:57:27', 'view_attendance.php?course_code=ML+412&section_name=D1'),
(6, '048', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-11-12 at 10:57 AM.', 1, '2025-09-23 08:57:27', 'view_my_attendance.php?course_code=ML+412&section_name=D1'),
(7, '221902071', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-11-12 at 10:57 AM.', 1, '2025-09-23 08:57:27', 'view_my_attendance.php?course_code=ML+412&section_name=D1'),
(8, '221902078', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-11-12 at 10:57 AM.', 1, '2025-09-23 08:57:27', 'view_my_attendance.php?course_code=ML+412&section_name=D1'),
(9, '1235', 'teacher', 'Attendance Recorded', 'You took attendance for ML 412 - Section D1 on 2025-11-18 at 12:40 PM.', 1, '2025-09-23 10:40:46', '/Student_Wall/Attendance/view_attendance.php?course_code=ML+412&section_name=D1'),
(10, '048', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-11-18 at 12:40 PM.', 1, '2025-09-23 10:40:46', 'view_my_attendance.php?course_code=ML+412&section_name=D1'),
(11, '221902071', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-11-18 at 12:40 PM.', 1, '2025-09-23 10:40:46', 'view_my_attendance.php?course_code=ML+412&section_name=D1'),
(12, '221902078', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-11-18 at 12:40 PM.', 1, '2025-09-23 10:40:46', 'view_my_attendance.php?course_code=ML+412&section_name=D1'),
(13, '1235', 'teacher', 'Attendance Recorded', 'You took attendance for ML 412 - Section D1 on 2025-11-19 at 12:47 PM.', 1, '2025-09-23 10:47:39', '/Student_Wall/Attendance/view_attendance.php?course_code=ML+412&section_name=D1'),
(14, '048', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-11-19 at 12:47 PM.', 1, '2025-09-23 10:47:39', '/Student_Wall/Attendance/student_attendance.php?course_code=ML+412&section_name=D1'),
(15, '221902071', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-11-19 at 12:47 PM.', 1, '2025-09-23 10:47:39', '/Student_Wall/Attendance/student_attendance.php?course_code=ML+412&section_name=D1'),
(16, '221902078', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-11-19 at 12:47 PM.', 1, '2025-09-23 10:47:39', '/Student_Wall/Attendance/student_attendance.php?course_code=ML+412&section_name=D1'),
(17, '1235', 'teacher', 'Attendance Recorded', 'You took attendance for ML 412 - Section D1 on 2025-11-25 at 11:14 AM.', 1, '2025-09-24 09:14:01', '/Student_Wall/Attendance/view_attendance.php?course_code=ML+412&section_name=D1'),
(18, '048', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-11-25 at 11:14 AM.', 1, '2025-09-24 09:14:01', '/Student_Wall/Attendance/student_attendance.php?course_code=ML+412&section_name=D1'),
(19, '221902071', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-11-25 at 11:14 AM.', 1, '2025-09-24 09:14:01', '/Student_Wall/Attendance/student_attendance.php?course_code=ML+412&section_name=D1'),
(20, '221902078', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-11-25 at 11:14 AM.', 1, '2025-09-24 09:14:01', '/Student_Wall/Attendance/student_attendance.php?course_code=ML+412&section_name=D1'),
(21, '1235', 'teacher', 'Attendance Recorded', 'You took attendance for ML 412 - Section D1 on 2025-11-26 at 12:16 PM.', 1, '2025-09-24 10:16:31', '/Student_Wall/Attendance/view_attendance.php?course_code=ML+412&section_name=D1'),
(22, '048', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-11-26 at 12:16 PM.', 1, '2025-09-24 10:16:31', '/Student_Wall/Attendance/student_attendance.php?course_code=ML+412&section_name=D1'),
(23, '221902071', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-11-26 at 12:16 PM.', 1, '2025-09-24 10:16:31', '/Student_Wall/Attendance/student_attendance.php?course_code=ML+412&section_name=D1'),
(24, '221902078', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-11-26 at 12:16 PM.', 1, '2025-09-24 10:16:31', '/Student_Wall/Attendance/student_attendance.php?course_code=ML+412&section_name=D1'),
(25, '1235', 'teacher', 'Attendance Recorded', 'You took attendance for ML 412 - Section D1 on 2025-12-02 at 12:24 PM.', 1, '2025-09-24 10:24:06', '/Student_Wall/Attendance/view_attendance.php?course_code=ML+412&section_name=D1'),
(26, '048', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-12-02 at 12:24 PM.', 1, '2025-09-24 10:24:06', '/Student_Wall/Attendance/student_attendance.php?course_code=ML+412&section_name=D1'),
(27, '221902071', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-12-02 at 12:24 PM.', 1, '2025-09-24 10:24:06', '/Student_Wall/Attendance/student_attendance.php?course_code=ML+412&section_name=D1'),
(28, '221902078', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-12-02 at 12:24 PM.', 1, '2025-09-24 10:24:06', '/Student_Wall/Attendance/student_attendance.php?course_code=ML+412&section_name=D1'),
(29, '048', 'student', '📬 Attendance Request Submitted', 'Your request for 2025-12-02 in ML 412 has been submitted successfully. Status: Pending review.', 1, '2025-09-24 17:27:36', '/Student_Wall/Attendance/status.php'),
(30, '1235', 'teacher', '📬 New Attendance Request', 'Student 048 requested attendance update for 2025-12-02 in ML 412 (Section D1).', 1, '2025-09-24 17:27:36', '/Student_Wall/Attendance/requests.php?course_code=ML+412&section_name=D1'),
(31, '048', 'student', '📬 Attendance Request Submitted', 'Your request for 2025-11-26 in ML 412 has been submitted successfully. Status: Pending review.', 1, '2025-09-24 17:36:41', '/Student_Wall/Attendance/status.php'),
(32, '1235', 'teacher', '📬 New Attendance Request', 'Student 048 requested attendance update for 2025-11-26 in ML 412 (Section D1).', 1, '2025-09-24 17:36:41', '/Student_Wall/Attendance/requests.php?course_code=ML+412&section_name=D1'),
(33, '048', 'student', '📬 Attendance Request Submitted', 'Your request for 2025-11-25 in ML 412 has been submitted successfully. Status: Pending review.', 1, '2025-09-24 17:43:57', '/Student_Wall/Absent/status.php'),
(34, '1235', 'teacher', '📬 New Attendance Request', 'Student 048 requested attendance update for 2025-11-25 in ML 412 (Section D1).', 1, '2025-09-24 17:43:57', '../Absent/requests.php?course_code=ML+412&section_name=D1'),
(35, '048', 'student', '📬 Attendance Request Updated', 'Your attendance request for 2025-11-25 in ML 412 has been approved.', 1, '2025-09-24 17:54:47', '/Student_Wall/Attendance/status.php'),
(36, '048', 'student', '📬 Attendance Request Updated', 'Your attendance request for 2025-11-26 in ML 412 was rejected. Noo', 1, '2025-09-24 17:55:28', '/Student_Wall/Attendance/status.php'),
(37, '048', 'student', '📬 Attendance Request Updated', 'Your attendance request for 2025-11-26 in ML 412 was rejected. Noo', 1, '2025-09-24 17:56:54', 'Absent/status.php'),
(38, '048', 'student', '📬 Attendance Request Updated', 'Your attendance request requires an offline meeting. Please visit your teacher.', 1, '2025-09-24 17:57:09', 'Absent/status.php'),
(39, '048', 'student', '📄 New Assignment Created', 'A new assignment has been created: \'CLP 6\' for ML 412 (Section D1).', 1, '2025-09-24 18:23:01', '../Assignment/student_assignments.php?course_code=ML+412&section_name=D1'),
(40, '221902071', 'student', '📄 New Assignment Created', 'A new assignment has been created: \'CLP 6\' for ML 412 (Section D1).', 1, '2025-09-24 18:23:01', '../Assignment/student_assignments.php?course_code=ML+412&section_name=D1'),
(41, '221902078', 'student', '📄 New Assignment Created', 'A new assignment has been created: \'CLP 6\' for ML 412 (Section D1).', 1, '2025-09-24 18:23:01', '../Assignment/student_assignments.php?course_code=ML+412&section_name=D1'),
(42, '048', 'student', '📄 New Assignment Created', 'A new assignment has been created: \'CLP 6\' for ML 412 (Section D1).', 1, '2025-09-24 18:24:31', '../Assignment/student_assignment.php?course_code=ML+412&section_name=D1'),
(43, '221902071', 'student', '📄 New Assignment Created', 'A new assignment has been created: \'CLP 6\' for ML 412 (Section D1).', 1, '2025-09-24 18:24:31', '../Assignment/student_assignment.php?course_code=ML+412&section_name=D1'),
(44, '221902078', 'student', '📄 New Assignment Created', 'A new assignment has been created: \'CLP 6\' for ML 412 (Section D1).', 1, '2025-09-24 18:24:31', '../Assignment/student_assignment.php?course_code=ML+412&section_name=D1'),
(45, '048', 'student', '📄 New Assignment Created', 'A new assignment has been created: \'Project Progress\' for ML 412 (Section D1).', 1, '2025-09-25 10:06:44', '../Assignment/student_assignment.php?course_code=ML+412&section_name=D1'),
(46, '221902071', 'student', '📄 New Assignment Created', 'A new assignment has been created: \'Project Progress\' for ML 412 (Section D1).', 1, '2025-09-25 10:06:44', '../Assignment/student_assignment.php?course_code=ML+412&section_name=D1'),
(47, '221902078', 'student', '📄 New Assignment Created', 'A new assignment has been created: \'Project Progress\' for ML 412 (Section D1).', 1, '2025-09-25 10:06:44', '../Assignment/student_assignment.php?course_code=ML+412&section_name=D1'),
(48, '048', 'student', '📄 New Assignment Created', 'A new assignment has been created: \'Project Proposal\' for ML 412 (Section D1).', 1, '2025-09-25 10:06:57', '../Assignment/student_assignment.php?course_code=ML+412&section_name=D1'),
(49, '221902071', 'student', '📄 New Assignment Created', 'A new assignment has been created: \'Project Proposal\' for ML 412 (Section D1).', 1, '2025-09-25 10:06:57', '../Assignment/student_assignment.php?course_code=ML+412&section_name=D1'),
(50, '221902078', 'student', '📄 New Assignment Created', 'A new assignment has been created: \'Project Proposal\' for ML 412 (Section D1).', 1, '2025-09-25 10:06:57', '../Assignment/student_assignment.php?course_code=ML+412&section_name=D1'),
(51, '048', 'student', '📝 Assignment Graded', 'Your submission for \'Project Proposal\' has been graded. Feedback provided.', 1, '2025-09-25 10:13:47', '/Student_Wall/Assignment/view_assignments.php?course_code=ML+412&section_name=D1'),
(52, '221902071', 'student', '📝 Assignment Graded', 'Your submission for \'Project Proposal\' has been graded, \'ML 412\' section \'D1\'.', 1, '2025-09-25 10:21:13', '../Assignment/s.submission.php?course_code=ML+412&section_name=D1'),
(53, '048', 'student', '📝 Assignment Graded', 'Your submission for \'Project Proposal\' has been graded. Feedback provided, \'ML 412\' section \'D1\'.', 1, '2025-09-25 10:21:15', '../Assignment/s.submission.php?course_code=ML+412&section_name=D1'),
(54, '048', 'student', '📝 Assignment Graded', 'Your submission for \'Project Proposal\' has been graded. Feedback provided, \'ML 412\' section \'D1\'.', 1, '2025-09-25 10:21:21', '../Assignment/s.submission.php?course_code=ML+412&section_name=D1'),
(55, '221902071', 'student', '📝 Assignment Graded', 'Your submission for \'Project Proposal\' has been graded, \'ML 412\' section \'D1\'.', 1, '2025-09-25 10:21:23', '../Assignment/s.submission.php?course_code=ML+412&section_name=D1'),
(56, '221902071', 'student', '📝 Assignment Graded', 'Your submission for \'Project Proposal\' has been graded, ML 412, section D1.', 1, '2025-09-25 10:24:50', '../Assignment/s.submission.php?course_code=ML+412&section_name=D1'),
(57, '048', 'student', '📝 Assignment Graded', 'Your submission for \'Project Proposal\' has been graded. Feedback provided, for ML 412, section D1.', 1, '2025-09-25 10:30:41', 'Assignment/s.submission.php?course_code=ML+412&section_name=D1'),
(58, '048', 'student', '📝 Assignment Graded', 'Your submission for \'Project Proposal\' has been graded. Feedback provided, for ML 412, section D1.', 1, '2025-09-25 10:31:06', '/Assignment/s.submission.php?course_code=ML+412&section_name=D1'),
(59, '048', 'student', '📝 Assignment Graded', 'Your submission for \'Project Proposal\' has been graded. Feedback provided, for ML 412, section D1.', 1, '2025-09-25 10:31:39', '../Assignment/s.submission.php?course_code=ML+412&section_name=D1'),
(60, '048', 'student', '📝 Assignment Graded', 'Your submission for \'Project Proposal\' has been graded. Feedback provided, for ML 412, section D1.', 1, '2025-09-25 10:32:05', '/Assignment/s.submission.php?course_code=ML+412&section_name=D1'),
(61, '048', 'student', '📝 Assignment Graded', 'Your submission for \'Project Proposal\' has been graded. Feedback provided, for ML 412, section D1.', 1, '2025-09-25 10:32:30', 'Student_Wall/Assignment/s.submission.php?course_code=ML+412&section_name=D1'),
(62, '048', 'student', '📝 Assignment Graded', 'Your submission for \'Project Proposal\' has been graded. Feedback provided, for ML 412, section D1.', 1, '2025-09-25 10:33:01', '/Student_Wall/Assignment/s.submission.php?course_code=ML+412&section_name=D1'),
(63, '048', 'student', '📝 Assignment Graded', 'Your submission for \'Project Proposal\' has been graded. Feedback provided, for ML 412, section D1.', 1, '2025-09-25 10:33:47', 'Student_Wall/Assignment/s.submission.php?course_code=ML+412&section_name=D1'),
(64, '048', 'student', '📝 Assignment Graded', 'Your submission for \'Project Proposal\' has been graded. Feedback provided, for ML 412, section D1.', 1, '2025-09-25 10:34:24', '../Assignment/s.submission.php?course_code=ML+412&section_name=D1'),
(65, '048', 'student', '📝 Assignment Graded', 'Your submission for \'Project Proposal\' has been graded. Feedback provided, for ML 412, section D1.', 1, '2025-09-25 10:36:24', '/Student_Wall/Assignment/s.submission.php?course_code=ML+412&section_name=D1'),
(66, '048', 'student', '📝 Assignment Graded', 'Your submission for \'Project Proposal\' has been graded. Feedback provided, for ML 412, section D1.', 1, '2025-09-25 10:38:47', '../Assignment/s.submission.php?course_code=ML+412&section_name=D1'),
(67, '048', 'student', '📝 Assignment Graded', 'Your submission for \'Project Proposal\' has been graded. Feedback provided, for ML 412, section D1.', 1, '2025-09-25 10:41:49', '../Assignment/s.submission.php?course_code=ML+412&section_name=D1&assignment_id=102'),
(68, '048', 'student', '📝 Assignment Graded', 'Your submission for \'Project Proposal\' has been graded. Feedback provided, for ML 412, section D1.', 1, '2025-09-25 10:42:09', '../Assignment/s.submission.php?course_code=ML+412&section_name=D1&assignment_id=102'),
(69, '1235', 'teacher', 'Attendance Recorded', 'You took attendance for ML 412 - Section D1 on 2025-12-03 at 1:27 PM.', 1, '2025-09-25 11:27:08', '/Student_Wall/Attendance/view_attendance.php?course_code=ML+412&section_name=D1'),
(70, '048', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-12-03 at 1:27 PM.', 1, '2025-09-25 11:27:08', '/Student_Wall/Attendance/student_attendance.php?course_code=ML+412&section_name=D1'),
(71, '221902071', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-12-03 at 1:27 PM.', 0, '2025-09-25 11:27:08', '/Student_Wall/Attendance/student_attendance.php?course_code=ML+412&section_name=D1'),
(72, '221902078', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-12-03 at 1:27 PM.', 1, '2025-09-25 11:27:08', '/Student_Wall/Attendance/student_attendance.php?course_code=ML+412&section_name=D1'),
(73, '1235', 'teacher', '📅 Extension Created', 'Academic Extension \'\' created for ML 412 - Section D1 on 2025-09-29.', 1, '2025-09-25 11:35:55', '/Student_Wall/Academic/acdemic_extension.php?course_code=ML+412&section_name=D1'),
(74, '048', 'student', '📬 Attendance Request Submitted', 'Your request for 2025-11-11 in ML 412 has been submitted successfully. Status: Pending review.', 1, '2025-09-27 06:22:59', '/Student_Wall/Absent/status.php'),
(75, '1235', 'teacher', '📬 New Attendance Request', 'Student 048 requested attendance update for 2025-11-11 in ML 412 (Section D1).', 1, '2025-09-27 06:22:59', '../Absent/requests.php?course_code=ML+412&section_name=D1'),
(76, '048', 'student', '📬 Attendance Request Updated', 'Your attendance request for 2025-11-11 in ML 412 has been approved.', 1, '2025-09-27 06:24:51', '../Absent/status.php'),
(77, '1235', 'teacher', '📅 Extension Created', 'Academic Extension \'\' created for ML 412 - Section D1 on 2025-09-30.', 1, '2025-09-27 06:27:15', '/Student_Wall/Academic/acdemic_extension.php?course_code=ML+412&section_name=D1'),
(78, '048', 'student', '📄 New Assignment Created', 'A new assignment has been created: \'CLP 8\' for ML 412 (Section D1).', 1, '2025-09-27 06:41:22', '../Assignment/student_assignment.php?course_code=ML+412&section_name=D1'),
(79, '221902071', 'student', '📄 New Assignment Created', 'A new assignment has been created: \'CLP 8\' for ML 412 (Section D1).', 0, '2025-09-27 06:41:22', '../Assignment/student_assignment.php?course_code=ML+412&section_name=D1'),
(80, '221902078', 'student', '📄 New Assignment Created', 'A new assignment has been created: \'CLP 8\' for ML 412 (Section D1).', 1, '2025-09-27 06:41:22', '../Assignment/student_assignment.php?course_code=ML+412&section_name=D1'),
(81, '048', 'student', '📝 Assignment Graded', 'Your submission for \'CLP 8\' has been graded. Feedback provided, for ML 412, section D1.', 1, '2025-09-27 06:44:16', '../Assignment/s.submission.php?course_code=ML+412&section_name=D1&assignment_id=103'),
(82, '048', 'student', 'New Post in CSE 101 - D2', 'Seikh Hasina posted: \"Hello\"', 1, '2025-10-12 14:31:49', '/Student_Wall/class.php?course_code=CSE+101&section_name=D2#post-42'),
(83, '048', 'student', 'New Post in ML 412 - D1', 'Dr. Yunus posted: \"Thik ace\"', 1, '2025-10-12 14:36:51', '/Student_Wall/class.php?course_code=ML+412&section_name=D1#post-43'),
(84, '221902071', 'student', 'New Post in ML 412 - D1', 'Dr. Yunus posted: \"Thik ace\"', 0, '2025-10-12 14:36:51', '/Student_Wall/class.php?course_code=ML+412&section_name=D1#post-43'),
(85, '221902078', 'student', 'New Post in ML 412 - D1', 'Dr. Yunus posted: \"Thik ace\"', 1, '2025-10-12 14:36:51', '/Student_Wall/class.php?course_code=ML+412&section_name=D1#post-43'),
(86, '221902071', 'student', 'New Post in ML 412 - D1', 'Md. Maruf Hasan posted: \"Ok Fine\"', 0, '2025-10-12 14:38:15', '/Student_Wall/class.php?course_code=ML+412&section_name=D1#post-44'),
(87, '221902078', 'student', 'New Post in ML 412 - D1', 'Md. Maruf Hasan posted: \"Ok Fine\"', 1, '2025-10-12 14:38:15', '/Student_Wall/class.php?course_code=ML+412&section_name=D1#post-44'),
(88, '1235', 'teacher', 'New Post in ML 412 - D1', 'Md. Maruf Hasan posted: \"Ok Fine\"', 1, '2025-10-12 14:38:15', '/Student_Wall/class.php?course_code=ML+412&section_name=D1#post-44'),
(89, '048', 'student', 'New Post in ML 412 - D1', 'Dr. Yunus posted: \"nice\"', 1, '2025-10-12 14:53:01', '/Student_Wall/class.php?course_code=ML+412&section_name=D1#post-45'),
(90, '221902071', 'student', 'New Post in ML 412 - D1', 'Dr. Yunus posted: \"nice\"', 0, '2025-10-12 14:53:01', '/Student_Wall/class.php?course_code=ML+412&section_name=D1#post-45'),
(91, '221902078', 'student', 'New Post in ML 412 - D1', 'Dr. Yunus posted: \"nice\"', 1, '2025-10-12 14:53:01', '/Student_Wall/class.php?course_code=ML+412&section_name=D1#post-45'),
(92, '221902071', 'student', 'New Post in ML 412 - D1', 'Md. Maruf Hasan posted: \"Hello Everyone\"', 0, '2025-10-12 15:07:27', '/Student_Wall/class.php?course_code=ML+412&section_name=D1#post-46'),
(93, '221902078', 'student', 'New Post in ML 412 - D1', 'Md. Maruf Hasan posted: \"Hello Everyone\"', 1, '2025-10-12 15:07:27', '/Student_Wall/class.php?course_code=ML+412&section_name=D1#post-46'),
(94, '1235', 'teacher', 'New Post in ML 412 - D1', 'Md. Maruf Hasan posted: \"Hello Everyone\"', 1, '2025-10-12 15:07:27', '/Student_Wall/class.php?course_code=ML+412&section_name=D1#post-46'),
(95, '048', 'student', 'New Post in ML 412 - D1', 'Dr. Yunus posted: \"hello\"', 1, '2025-10-14 09:31:47', '/Student_Wall/class.php?course_code=ML+412&section_name=D1#post-47'),
(96, '221902071', 'student', 'New Post in ML 412 - D1', 'Dr. Yunus posted: \"hello\"', 0, '2025-10-14 09:31:47', '/Student_Wall/class.php?course_code=ML+412&section_name=D1#post-47'),
(97, '221902078', 'student', 'New Post in ML 412 - D1', 'Dr. Yunus posted: \"hello\"', 1, '2025-10-14 09:31:47', '/Student_Wall/class.php?course_code=ML+412&section_name=D1#post-47'),
(98, '048', 'student', 'New Post in ML 412 - D1', 'Dr. Yunus posted: \"Hi\"', 1, '2025-10-14 09:31:59', '/Student_Wall/class.php?course_code=ML+412&section_name=D1#post-48'),
(99, '221902071', 'student', 'New Post in ML 412 - D1', 'Dr. Yunus posted: \"Hi\"', 0, '2025-10-14 09:31:59', '/Student_Wall/class.php?course_code=ML+412&section_name=D1#post-48'),
(100, '221902078', 'student', 'New Post in ML 412 - D1', 'Dr. Yunus posted: \"Hi\"', 1, '2025-10-14 09:31:59', '/Student_Wall/class.php?course_code=ML+412&section_name=D1#post-48'),
(101, '1235', 'teacher', 'Attendance Recorded', 'You took attendance for ML 412 - Section D1 on 2025-12-09 at 12:07 PM.', 1, '2025-11-28 11:07:10', '/Student_Wall/Attendance/view_attendance.php?course_code=ML+412&section_name=D1'),
(102, '048', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-12-09 at 12:07 PM.', 1, '2025-11-28 11:07:10', '/Student_Wall/Attendance/student_attendance.php?course_code=ML+412&section_name=D1'),
(103, '221902071', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-12-09 at 12:07 PM.', 0, '2025-11-28 11:07:10', '/Student_Wall/Attendance/student_attendance.php?course_code=ML+412&section_name=D1'),
(104, '221902078', 'student', 'Attendance Taken', 'Attendance was recorded for ML 412 - Section D1 on 2025-12-09 at 12:07 PM.', 1, '2025-11-28 11:07:10', '/Student_Wall/Attendance/student_attendance.php?course_code=ML+412&section_name=D1'),
(105, '221902071', 'student', 'New Post in ML 412 - D1', 'Md. Maruf Hasan posted: \"Mid Term PDF\"', 0, '2025-11-28 19:57:13', '/Student_Wall/class.php?course_code=ML+412&section_name=D1#post-49'),
(106, '221902078', 'student', 'New Post in ML 412 - D1', 'Md. Maruf Hasan posted: \"Mid Term PDF\"', 1, '2025-11-28 19:57:13', '/Student_Wall/class.php?course_code=ML+412&section_name=D1#post-49'),
(107, '1235', 'teacher', 'New Post in ML 412 - D1', 'Md. Maruf Hasan posted: \"Mid Term PDF\"', 1, '2025-11-28 19:57:13', '/Student_Wall/class.php?course_code=ML+412&section_name=D1#post-49'),
(108, '048', 'student', '📄 New Assignment Created', 'A new assignment has been created: \'CLP 10\' for ML 412 (Section D1).', 1, '2025-11-28 20:37:03', '../Assignment/student_assignment.php?course_code=ML+412&section_name=D1'),
(109, '221902071', 'student', '📄 New Assignment Created', 'A new assignment has been created: \'CLP 10\' for ML 412 (Section D1).', 0, '2025-11-28 20:37:03', '../Assignment/student_assignment.php?course_code=ML+412&section_name=D1'),
(110, '221902078', 'student', '📄 New Assignment Created', 'A new assignment has been created: \'CLP 10\' for ML 412 (Section D1).', 1, '2025-11-28 20:37:03', '../Assignment/student_assignment.php?course_code=ML+412&section_name=D1'),
(111, '048', 'student', '📝 Assignment Graded', 'Your submission for \'CLP 10\' has been graded, ML 412, section D1.', 1, '2025-11-28 20:47:09', '../Assignment/s.submission.php?course_code=ML+412&section_name=D1&assignment_id=105'),
(112, '048', 'student', '📝 Assignment Graded', 'Your submission for \'CLP 10\' has been graded, ML 412, section D1.', 1, '2025-11-28 20:47:17', '../Assignment/s.submission.php?course_code=ML+412&section_name=D1&assignment_id=105'),
(113, '048', 'student', '📄 New Assignment Created', 'A new assignment has been created: \'LAB Report 11\' for ML 412 (Section D1).', 1, '2025-12-03 13:09:33', '../Assignment/student_assignment.php?course_code=ML+412&section_name=D1'),
(114, '221902071', 'student', '📄 New Assignment Created', 'A new assignment has been created: \'LAB Report 11\' for ML 412 (Section D1).', 0, '2025-12-03 13:09:33', '../Assignment/student_assignment.php?course_code=ML+412&section_name=D1'),
(115, '221902078', 'student', '📄 New Assignment Created', 'A new assignment has been created: \'LAB Report 11\' for ML 412 (Section D1).', 0, '2025-12-03 13:09:33', '../Assignment/student_assignment.php?course_code=ML+412&section_name=D1'),
(116, '1235', 'teacher', '📅 Extension Created', 'Academic Extension \'\' created for ML 412 - Section D2 on 2025-12-23.', 1, '2025-12-03 21:38:25', '/Student_Wall/Academic/acdemic_extension.php?course_code=ML+412&section_name=D2'),
(117, '1235', 'teacher', '📅 Extension Created', 'Academic Extension \'\' created for ML 412 - Section D1 on 2025-12-03.', 0, '2025-12-03 21:40:37', '/Student_Wall/Academic/acdemic_extension.php?course_code=ML+412&section_name=D1'),
(118, '1235', 'teacher', '✏️ Extension Updated', 'Academic Extension \'\' updated for ML 412 - Section D1 on 2025-12-24.', 0, '2025-12-03 21:41:26', '/Student_Wall/Academic/acdemic_extension.php?course_code=ML+412&section_name=D1');

-- --------------------------------------------------------

--
-- Table structure for table `post_comments`
--

CREATE TABLE `post_comments` (
  `comment_id` int(11) NOT NULL,
  `post_id` int(11) NOT NULL,
  `user_id` varchar(20) NOT NULL,
  `user_type` enum('teacher','student') NOT NULL,
  `content` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `post_comments`
--

INSERT INTO `post_comments` (`comment_id`, `post_id`, `user_id`, `user_type`, `content`, `created_at`, `updated_at`) VALUES
(21, 27, '048', 'student', 'sheikh hasina', '2025-09-13 05:36:23', '2025-09-13 05:36:34'),
(22, 32, '048', 'student', 'no', '2025-10-08 10:46:16', '2025-10-12 13:02:57'),
(23, 42, '1234', 'teacher', 'hello', '2025-10-12 14:34:41', NULL),
(24, 40, '048', 'student', 'nice', '2025-10-12 14:35:13', NULL),
(25, 44, '1235', 'teacher', 'great', '2025-10-12 14:53:14', '2025-10-14 09:06:10'),
(26, 45, '1235', 'teacher', 'Nice', '2025-10-14 08:43:25', NULL),
(27, 44, '048', 'student', 'Yes', '2025-10-14 09:47:36', NULL),
(28, 45, '1235', 'teacher', 'No', '2025-11-28 16:05:21', '2025-11-28 16:21:20'),
(29, 45, '1235', 'teacher', 'Ok', '2025-11-28 16:21:44', '2025-11-28 16:22:07'),
(30, 45, '048', 'student', 'Hi everyone!', '2025-11-28 16:31:45', '2025-11-28 16:32:02'),
(31, 40, '1235', 'teacher', 'Ok', '2025-11-28 16:42:11', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `resource_files`
--

CREATE TABLE `resource_files` (
  `id` int(11) NOT NULL,
  `folder_id` int(11) DEFAULT NULL,
  `teacher_id` varchar(20) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `file_type` enum('pdf','doc','docx','rtf','odt','txt','md','tex','xls','xlsx','ods','csv','tsv','ppt','pptx','odp','key','jpg','jpeg','png','gif','bmp','tiff','svg','webp','heif','heic','mp4','avi','mov','wmv','mkv','flv','webm','mp3','wav','aac','ogg','flac','m4a','wma','zip','rar','7z','tar','gz','bz2','xz','html','htm','css','js','ts','php','py','java','c','cpp','h','cs','rb','go','swift','sql','db','sqlite','mdb','accdb','json','xml','yml','yaml','stl','obj','fbx','dae','blend','3ds','epub','mobi','azw','djvu','exe','msi','bat','sh','apk','ipa','bin','iso','dmg','other') NOT NULL DEFAULT 'other',
  `file_path` varchar(500) DEFAULT NULL,
  `uploaded_at` datetime DEFAULT current_timestamp(),
  `course_code` varchar(20) NOT NULL,
  `section_name` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resource_files`
--

INSERT INTO `resource_files` (`id`, `folder_id`, `teacher_id`, `file_name`, `file_title`, `description`, `file_type`, `file_path`, `uploaded_at`, `course_code`, `section_name`) VALUES
(11, 7, '1235', 'studentwall.sql', 'File for the', NULL, 'sql', 'D:\\XAMPP\\htdocs\\Student_Wall\\Resources/resources/teacher_1235/ML 412/D2/Materials/studentwall.sql', '2025-09-18 00:36:49', 'ML 412', 'D2'),
(13, 7, '1235', 'nid-6932376103.pdf', 'Yes', 'ok ok', 'pdf', 'D:\\XAMPP\\htdocs\\Student_Wall\\Resources/resources/teacher_1235/ML 412/D2/Materials/nid-6932376103.pdf', '2025-09-18 02:27:41', 'ML 412', 'D2'),
(14, 9, '1235', 'colorful_document.pdf', 'OK its fine', 'notihing', 'pdf', 'D:\\XAMPP\\htdocs\\Student_Wall\\Resources/resources/teacher_1235/ML 412/D2/Reports/colorful_document.pdf', '2025-09-18 03:11:52', 'ML 412', 'D2');

-- --------------------------------------------------------

--
-- Table structure for table `resource_folders`
--

CREATE TABLE `resource_folders` (
  `id` int(11) NOT NULL,
  `folder_name` varchar(255) NOT NULL,
  `teacher_id` varchar(20) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `course_code` varchar(20) NOT NULL,
  `section_name` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resource_folders`
--

INSERT INTO `resource_folders` (`id`, `folder_name`, `teacher_id`, `created_at`, `course_code`, `section_name`) VALUES
(7, 'Materials', '1235', '2025-09-18 00:17:19', 'ML 412', 'D2'),
(9, 'Reports', '1235', '2025-09-18 01:41:14', 'ML 412', 'D2');

-- --------------------------------------------------------

--
-- Table structure for table `restricted_dates`
--

CREATE TABLE `restricted_dates` (
  `id` int(11) NOT NULL,
  `semester_id` int(11) NOT NULL,
  `restricted_date` date NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `restricted_dates`
--

INSERT INTO `restricted_dates` (`id`, `semester_id`, `restricted_date`, `created_at`, `reason`) VALUES
(2, 2, '2025-10-20', '2025-09-04 13:17:55', NULL),
(3, 2, '2025-10-21', '2025-09-04 13:17:55', NULL),
(4, 2, '2025-10-22', '2025-09-04 13:17:55', NULL),
(5, 2, '2025-10-23', '2025-09-04 13:17:55', NULL),
(6, 2, '2025-10-24', '2025-09-04 13:17:55', NULL),
(7, 2, '2025-10-25', '2025-09-04 13:17:55', NULL),
(8, 2, '2025-10-26', '2025-09-04 13:17:55', NULL),
(9, 2, '2025-10-27', '2025-09-04 13:17:55', NULL),
(10, 2, '2025-10-28', '2025-09-04 13:17:55', NULL),
(11, 2, '2025-10-29', '2025-09-04 13:17:55', NULL),
(12, 2, '2025-10-30', '2025-09-04 13:17:55', NULL),
(24, 3, '2026-05-10', '2025-12-04 03:12:58', NULL),
(25, 3, '2026-05-11', '2025-12-04 03:12:58', NULL),
(26, 3, '2026-05-12', '2025-12-04 03:12:58', NULL),
(27, 3, '2026-05-13', '2025-12-04 03:12:58', NULL),
(28, 3, '2026-05-14', '2025-12-04 03:12:58', NULL),
(29, 3, '2026-05-15', '2025-12-04 03:12:58', NULL),
(30, 3, '2026-05-16', '2025-12-04 03:12:58', NULL),
(31, 3, '2026-05-17', '2025-12-04 03:12:58', NULL),
(32, 3, '2026-05-18', '2025-12-04 03:12:58', NULL),
(33, 3, '2026-05-19', '2025-12-04 03:12:58', NULL),
(34, 3, '2026-05-20', '2025-12-04 03:12:58', NULL),
(35, 3, '2026-05-21', '2025-12-04 03:12:58', NULL),
(36, 3, '2026-05-22', '2025-12-04 03:12:58', NULL),
(37, 3, '2026-05-23', '2025-12-04 03:12:58', NULL),
(38, 3, '2026-05-24', '2025-12-04 03:12:58', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `sections`
--

CREATE TABLE `sections` (
  `id` int(11) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `section_name` varchar(50) NOT NULL,
  `total_seats` int(11) DEFAULT 40,
  `assigned_teacher_id` int(11) DEFAULT NULL,
  `teacher_assigned` enum('Yes','No') DEFAULT 'No',
  `assigned_teacher_name` varchar(100) DEFAULT NULL,
  `total_student_assign` int(11) DEFAULT 0,
  `seat_left` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sections`
--

INSERT INTO `sections` (`id`, `course_code`, `section_name`, `total_seats`, `assigned_teacher_id`, `teacher_assigned`, `assigned_teacher_name`, `total_student_assign`, `seat_left`) VALUES
(143, 'CSE 101', 'D1', 35, NULL, 'No', NULL, 0, 35),
(144, 'CSE 101', 'D2', 35, 1234, 'Yes', 'Seikh Hasina', 1, 34),
(145, 'ML 412', 'D1', 20, 1235, 'Yes', 'Dr. Yunus', 3, 17),
(146, 'ML 412', 'D2', 20, NULL, 'No', NULL, 0, 20),
(147, 'CSE 203', 'D1', 35, NULL, 'No', NULL, 0, 35),
(148, 'CSE 203', 'D2', 35, NULL, 'No', NULL, 0, 35),
(149, 'ML 412', 'DE1', 40, NULL, 'No', NULL, 0, 40),
(150, 'CSE 204', 'D1', 40, 1235, 'Yes', 'Dr. Yunus', 1, 39),
(151, 'CSE 305', 'D1', 40, 1235, 'Yes', 'Dr. Yunus', 1, 39),
(152, 'EAP 105', 'D1', 40, NULL, 'No', NULL, 0, 40),
(153, 'EAP 105', 'D2', 40, NULL, 'No', NULL, 0, 40),
(154, 'CSE 435', 'D1', 40, 1236, 'Yes', 'Mim Akter', 1, 39),
(155, 'CSE 435', 'D2', 40, NULL, 'No', NULL, 0, 40);

-- --------------------------------------------------------

--
-- Table structure for table `section_schedule`
--

CREATE TABLE `section_schedule` (
  `id` int(11) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `section_name` varchar(10) DEFAULT NULL,
  `class_day` varchar(20) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `section_schedule`
--

INSERT INTO `section_schedule` (`id`, `course_code`, `section_name`, `class_day`, `start_time`, `end_time`) VALUES
(99, 'CSE 101', 'D2', 'Saturday', '08:00:00', '09:00:00'),
(101, 'CSE 101', 'D2', 'Monday', '08:00:00', '09:00:00'),
(102, 'CSE 101', 'D1', 'Saturday', '08:00:00', '09:00:00'),
(103, 'CSE 101', 'D1', 'Monday', '08:00:00', '09:00:00'),
(106, 'ML 412', 'DE1', 'Sunday', '09:00:00', '10:00:00'),
(107, 'ML 412', 'DE1', 'Wednesday', '09:00:00', '10:00:00'),
(110, 'CSE 204', 'D1', 'Saturday', '15:00:00', '16:00:00'),
(111, 'CSE 204', 'D1', 'Sunday', '15:00:00', '16:00:00'),
(112, 'ML 412', 'D1', 'Tuesday', '11:00:00', '12:00:00'),
(113, 'ML 412', 'D1', 'Wednesday', '11:00:00', '12:00:00'),
(114, 'CSE 203', 'D1', 'Saturday', '08:00:00', '10:00:00'),
(115, 'CSE 203', 'D1', 'Tuesday', '08:00:00', '10:00:00'),
(118, 'CSE 435', 'D1', 'Monday', '08:10:00', '09:15:00'),
(119, 'CSE 435', 'D2', 'Monday', '08:10:00', '09:15:00'),
(120, 'CSE 435', 'D1', 'Wednesday', '08:00:00', '09:15:00'),
(121, 'CSE 435', 'D2', 'Wednesday', '08:00:00', '09:15:00'),
(122, 'CSE 305', 'D1', 'Monday', '08:00:00', '10:00:00'),
(123, 'CSE 305', 'D1', 'Friday', '08:00:00', '10:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `semesters`
--

CREATE TABLE `semesters` (
  `id` int(11) NOT NULL,
  `term` varchar(20) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `status` enum('active','inactive') DEFAULT 'inactive'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `semesters`
--

INSERT INTO `semesters` (`id`, `term`, `start_date`, `end_date`, `created_at`, `status`) VALUES
(2, 'Fall', '2025-09-20', '2026-02-28', '2025-09-04 13:15:42', 'active'),
(3, 'Summer', '2026-03-01', '2026-08-31', '2025-12-04 03:12:24', 'inactive');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `student_id` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `department` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `approved` tinyint(1) DEFAULT 0,
  `photo` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`student_id`, `name`, `department`, `email`, `phone`, `password`, `created_at`, `approved`, `photo`) VALUES
('048', 'Md. Maruf Hasan', 'CSE', 'maruf08hasan@gmail.com', '01614134695', '$2y$10$sEt.0.HTZ6DxT6asCG8eF.P1GMGSpxKblEpfPgYVgB92F6jY9MPqW', '2025-09-07 09:28:43', 1, '../Image/Student/student_68bd504b4e8125.51599872.jpg'),
('221902069', 'baba siddiki', 'BBA', 'napti@gmail.com', '01886542345', '$2y$10$D0FTA6lEOB5sQyfkLArk..9d1tVSci0zDsD7vzsouuV/ZyPiutgw.', '2025-09-17 08:50:44', 1, '../Image/Student/student_68ca76644ec550.71776054.jpg'),
('221902071', 'SHAHARIAR HOSSAIN RAKIB', 'CSE', 'shahariarhossainrakib@gmail.com', '01827616567', '$2y$10$re9k2QtEkUwDZvHiGyU5teiFIjNDNzGbFIv9fpAkaNPIvgjcVVNKa', '2025-09-13 05:03:20', 1, '../Image/Student/student_68c4fb18ab5300.10877163.jpg'),
('221902078', 'Rakib Bepari', 'CSE', 'rakibbepari@gmail.com', '01988166834', '$2y$10$sH.Gmk6Fl6DIPvNoZfh9vOClGiDZspdaaXU0P3nf7H.Nw29KRh4mi', '2025-09-17 09:08:51', 1, '../Image/Student/student_68ca7aa2e76171.73337871.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `student_courses`
--

CREATE TABLE `student_courses` (
  `id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `section_name` varchar(50) NOT NULL,
  `enrolled_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_courses`
--

INSERT INTO `student_courses` (`id`, `student_id`, `course_code`, `section_name`, `enrolled_at`) VALUES
(30, '048', 'CSE 101', 'D2', '2025-09-07 09:54:59'),
(31, '048', 'ML 412', 'D1', '2025-09-07 10:00:52'),
(32, '048', 'CSE 204', 'D1', '2025-09-07 10:23:39'),
(34, '221902071', 'ML 412', 'D1', '2025-09-13 05:07:55'),
(36, '221902078', 'ML 412', 'D1', '2025-09-22 11:00:57'),
(38, '048', 'CSE 305', 'D1', '2025-11-30 22:02:53'),
(39, '221902071', 'CSE 435', 'D1', '2025-12-01 00:53:24');

-- --------------------------------------------------------

--
-- Table structure for table `student_notify`
--

CREATE TABLE `student_notify` (
  `id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) NOT NULL,
  `related_id` int(11) DEFAULT NULL,
  `redirect_url` varchar(255) NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_notify`
--

INSERT INTO `student_notify` (`id`, `student_id`, `title`, `message`, `type`, `related_id`, `redirect_url`, `is_read`, `created_at`) VALUES
(1, '048', '📬 Attendance Request Submitted', '0', 'attendance_request_submitted', 8, 'status.php', 1, '2025-09-08 13:17:14'),
(2, '048', '📬 Attendance Request Submitted', '0', 'attendance_request_submitted', 9, 'status.php', 1, '2025-09-10 14:30:56'),
(3, '048', '📬 Attendance Request Submitted', '0', 'attendance_request_submitted', 10, 'status.php', 0, '2025-09-10 14:59:20'),
(4, '048', '📬 Attendance Request Submitted', '0', 'attendance_request_submitted', 11, 'status.php', 0, '2025-09-10 15:07:18'),
(5, '048', '📬 Attendance Request Submitted', '0', 'attendance_request_submitted', 12, 'status.php', 0, '2025-09-10 15:50:54'),
(6, '048', '📬 Attendance Request Submitted', '0', 'attendance_request_submitted', 13, 'status.php', 0, '2025-09-10 16:06:01'),
(7, '221902071', '📬 Attendance Request Submitted', '0', 'attendance_request_submitted', 14, 'status.php', 0, '2025-09-17 10:16:28'),
(8, '048', '📬 Attendance Request Submitted', '0', 'attendance_request_submitted', 15, 'status.php', 0, '2025-09-21 11:00:03'),
(9, '048', '📬 Attendance Request Submitted', '0', 'attendance_request_submitted', 16, 'status.php', 1, '2025-09-22 10:12:10'),
(10, '048', '📬 Attendance Request Submitted', '0', 'attendance_request_submitted', 17, 'status.php', 1, '2025-09-22 11:07:12'),
(11, '048', '📬 Attendance Request Submitted', '0', 'attendance_request_submitted', 18, 'status.php', 1, '2025-09-22 11:30:39');

-- --------------------------------------------------------

--
-- Table structure for table `student_submissions`
--

CREATE TABLE `student_submissions` (
  `submission_id` int(11) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_late` tinyint(1) DEFAULT 0,
  `file_name` varchar(255) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `file_size` int(11) DEFAULT NULL,
  `comments` text DEFAULT NULL,
  `grade` decimal(5,2) DEFAULT NULL,
  `teacher_comments` text DEFAULT NULL,
  `graded_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_submissions`
--

INSERT INTO `student_submissions` (`submission_id`, `assignment_id`, `student_id`, `submitted_at`, `is_late`, `file_name`, `file_path`, `file_size`, `comments`, `grade`, `teacher_comments`, `graded_at`) VALUES
(65, 75, '048', '2025-09-10 09:34:17', 0, 'Tafida.pdf', '../uploads/submissions/75/048/Tafida.pdf', NULL, '', 10.00, '', '2025-09-10 09:34:33'),
(66, 76, '048', '2025-09-10 09:34:20', 0, 'Tafida.pdf', '../uploads/submissions/76/048/Tafida.pdf', NULL, '', 8.00, '', '2025-09-10 09:34:36'),
(68, 79, '048', '2025-09-10 10:55:23', 0, 'Tasnim.pdf', '../uploads/submissions/79/048/Tasnim.pdf', NULL, 'no', 5.00, '', '2025-09-10 10:55:46'),
(74, 80, '048', '2025-09-10 11:38:52', 0, 'Tafida.pdf', '../uploads/submissions/80/048/Tafida.pdf', NULL, 'Ok Done\r\n', 6.00, '', '2025-09-10 11:39:06'),
(84, 83, '048', '2025-11-28 11:07:10', 0, NULL, NULL, NULL, NULL, 8.42, NULL, NULL),
(116, 84, '048', '2025-09-17 10:02:04', 0, 'download (1).jpg', '../uploads/submissions/84/048/download (1).jpg', NULL, 'Please ', 22.00, 'Good Work', '2025-09-24 09:52:53'),
(118, 83, '221902071', '2025-11-28 11:07:10', 0, NULL, NULL, NULL, NULL, 5.33, NULL, NULL),
(149, 86, '221902071', '2025-09-24 10:19:50', 0, NULL, NULL, NULL, NULL, 9.00, NULL, NULL),
(179, 86, '221902078', '2025-09-24 10:19:50', 0, NULL, NULL, NULL, NULL, 10.00, NULL, NULL),
(180, 86, '048', '2025-09-24 10:19:50', 0, NULL, NULL, NULL, NULL, 6.00, NULL, NULL),
(191, 83, '221902078', '2025-11-28 11:07:10', 0, NULL, NULL, NULL, NULL, 2.00, NULL, NULL),
(198, 97, '048', '2025-09-23 10:46:18', 0, 'colorful_document.pdf', '../uploads/submissions/97/048/colorful_document.pdf', NULL, 'Ok', 10.00, '', '2025-09-24 09:43:16'),
(232, 100, '048', '2025-09-25 09:54:35', 0, NULL, NULL, NULL, NULL, 10.00, NULL, NULL),
(233, 102, '048', '2025-09-25 10:12:42', 0, 'download (1).jpg', '../uploads/submissions/102/048/download (1).jpg', NULL, '', 1.12, 'Nice work', '2025-09-25 10:42:08'),
(234, 102, '221902071', '2025-09-25 10:20:55', 0, 'download (1).jpg', '../uploads/submissions/102/221902071/download (1).jpg', NULL, 'OK', 1.00, '', '2025-09-25 10:24:50'),
(235, 101, '048', '2025-09-25 10:46:39', 0, NULL, NULL, NULL, NULL, 5.00, NULL, NULL),
(236, 75, '221902078', '2025-09-25 10:50:22', 0, NULL, NULL, NULL, NULL, 9.00, NULL, NULL),
(237, 76, '221902078', '2025-09-25 10:50:22', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(238, 97, '221902078', '2025-09-25 10:50:22', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(239, 100, '221902078', '2025-09-25 10:50:22', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(240, 84, '221902078', '2025-09-25 10:50:22', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(241, 79, '221902078', '2025-09-25 10:50:22', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(242, 80, '221902078', '2025-09-25 10:50:22', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(243, 102, '221902078', '2025-09-25 10:50:22', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(244, 101, '221902078', '2025-09-25 10:50:22', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(245, 75, '221902071', '2025-09-25 10:57:16', 0, NULL, NULL, NULL, NULL, 9.00, NULL, NULL),
(246, 76, '221902071', '2025-09-25 10:57:16', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(247, 97, '221902071', '2025-09-25 10:57:16', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(248, 100, '221902071', '2025-09-25 10:57:16', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(249, 84, '221902071', '2025-09-25 10:57:16', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(250, 79, '221902071', '2025-09-25 10:57:16', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(251, 80, '221902071', '2025-09-25 10:57:16', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(252, 101, '221902071', '2025-09-25 10:57:16', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(259, 103, '048', '2025-09-27 06:43:33', 0, 'studentwall.sql', '../uploads/submissions/103/048/studentwall.sql', NULL, 'ssss', 5.00, 'sss', '2025-09-27 06:44:16'),
(260, 104, '048', '2025-09-27 06:55:04', 0, NULL, NULL, NULL, NULL, 5.00, NULL, NULL),
(261, 104, '221902071', '2025-09-27 06:55:04', 0, NULL, NULL, NULL, NULL, 10.00, NULL, NULL),
(262, 104, '221902078', '2025-09-27 06:55:04', 0, NULL, NULL, NULL, NULL, 9.00, NULL, NULL),
(266, 105, '048', '2025-11-28 20:45:59', 0, 'DFD 1 (top level).jpeg', '../uploads/submissions/105/048/DFD 1 (top level).jpeg', NULL, '', 9.00, '', '2025-11-28 20:47:17');

-- --------------------------------------------------------

--
-- Table structure for table `submission_status_log`
--

CREATE TABLE `submission_status_log` (
  `log_id` int(11) NOT NULL,
  `submission_id` int(11) NOT NULL,
  `status` enum('Pending','Submitted','Late','Graded') NOT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `submission_status_log`
--

INSERT INTO `submission_status_log` (`log_id`, `submission_id`, `status`, `changed_at`) VALUES
(41, 65, 'Graded', '2025-09-10 09:34:33'),
(42, 66, 'Graded', '2025-09-10 09:34:36'),
(44, 68, 'Graded', '2025-09-10 10:55:46'),
(45, 74, 'Graded', '2025-09-10 11:39:06'),
(59, 84, 'Graded', '2025-09-10 14:25:36'),
(61, 84, 'Graded', '2025-09-10 14:27:20'),
(62, 84, 'Graded', '2025-09-10 14:27:33'),
(63, 84, 'Graded', '2025-09-10 14:28:21'),
(64, 84, 'Graded', '2025-09-10 14:29:44'),
(65, 84, 'Graded', '2025-09-10 14:47:56'),
(66, 84, 'Graded', '2025-09-10 15:00:05'),
(67, 84, 'Graded', '2025-09-10 15:07:34'),
(68, 84, 'Graded', '2025-09-10 15:09:22'),
(69, 84, 'Graded', '2025-09-10 15:47:31'),
(70, 84, 'Graded', '2025-09-10 16:03:53'),
(71, 84, 'Graded', '2025-09-10 16:05:16'),
(72, 84, 'Graded', '2025-09-10 16:16:34'),
(73, 84, 'Graded', '2025-09-10 16:19:37'),
(74, 84, 'Graded', '2025-09-10 16:21:40'),
(75, 84, 'Graded', '2025-09-10 16:27:11'),
(76, 84, 'Graded', '2025-09-10 16:27:51'),
(77, 84, 'Graded', '2025-09-10 16:35:47'),
(78, 84, 'Graded', '2025-09-10 16:36:58'),
(79, 84, 'Graded', '2025-09-10 16:38:23'),
(80, 84, 'Graded', '2025-09-10 16:39:26'),
(81, 84, 'Graded', '2025-09-10 16:39:31'),
(82, 84, 'Graded', '2025-09-10 16:39:54'),
(83, 84, 'Graded', '2025-09-10 16:44:19'),
(84, 84, 'Graded', '2025-09-10 16:50:10'),
(85, 84, 'Graded', '2025-09-10 16:50:56'),
(86, 84, 'Graded', '2025-09-11 09:54:33'),
(92, 116, 'Graded', '2025-09-17 10:03:02'),
(93, 84, 'Graded', '2025-09-17 10:14:08'),
(94, 118, 'Graded', '2025-09-17 10:14:08'),
(95, 84, 'Graded', '2025-09-17 10:15:47'),
(96, 118, 'Graded', '2025-09-17 10:15:47'),
(97, 84, 'Graded', '2025-09-17 10:15:53'),
(98, 118, 'Graded', '2025-09-17 10:15:53'),
(99, 84, 'Graded', '2025-09-17 10:15:59'),
(100, 118, 'Graded', '2025-09-17 10:15:59'),
(101, 84, 'Graded', '2025-09-17 10:18:09'),
(102, 118, 'Graded', '2025-09-17 10:18:09'),
(103, 84, 'Graded', '2025-09-17 10:43:06'),
(104, 118, 'Graded', '2025-09-17 10:43:06'),
(105, 84, 'Graded', '2025-09-17 21:25:31'),
(106, 118, 'Graded', '2025-09-17 21:25:31'),
(107, 84, 'Graded', '2025-09-17 21:38:17'),
(108, 118, 'Graded', '2025-09-17 21:38:17'),
(109, 84, 'Graded', '2025-09-17 21:38:42'),
(110, 118, 'Graded', '2025-09-17 21:38:42'),
(111, 84, 'Graded', '2025-09-21 10:59:13'),
(112, 118, 'Graded', '2025-09-21 10:59:13'),
(113, 84, 'Graded', '2025-09-21 11:00:45'),
(114, 118, 'Graded', '2025-09-21 11:00:45'),
(115, 84, 'Graded', '2025-09-23 08:51:18'),
(116, 118, 'Graded', '2025-09-23 08:51:18'),
(117, 191, 'Graded', '2025-09-23 08:51:18'),
(118, 84, 'Graded', '2025-09-23 08:57:27'),
(119, 118, 'Graded', '2025-09-23 08:57:27'),
(120, 191, 'Graded', '2025-09-23 08:57:27'),
(121, 84, 'Graded', '2025-09-23 10:40:46'),
(122, 118, 'Graded', '2025-09-23 10:40:46'),
(123, 191, 'Graded', '2025-09-23 10:40:46'),
(124, 198, 'Graded', '2025-09-23 10:46:50'),
(125, 84, 'Graded', '2025-09-23 10:47:39'),
(126, 118, 'Graded', '2025-09-23 10:47:39'),
(127, 191, 'Graded', '2025-09-23 10:47:39'),
(128, 84, 'Graded', '2025-09-24 09:14:01'),
(129, 118, 'Graded', '2025-09-24 09:14:01'),
(130, 191, 'Graded', '2025-09-24 09:14:01'),
(131, 198, 'Graded', '2025-09-24 09:43:16'),
(132, 116, 'Graded', '2025-09-24 09:52:53'),
(133, 84, 'Graded', '2025-09-24 10:16:31'),
(134, 118, 'Graded', '2025-09-24 10:16:31'),
(135, 191, 'Graded', '2025-09-24 10:16:31'),
(136, 84, 'Graded', '2025-09-24 10:21:07'),
(137, 118, 'Graded', '2025-09-24 10:21:07'),
(138, 191, 'Graded', '2025-09-24 10:21:07'),
(139, 84, 'Graded', '2025-09-24 10:24:06'),
(140, 118, 'Graded', '2025-09-24 10:24:06'),
(141, 191, 'Graded', '2025-09-24 10:24:06'),
(142, 84, 'Graded', '2025-09-24 17:59:16'),
(143, 118, 'Graded', '2025-09-24 17:59:16'),
(144, 191, 'Graded', '2025-09-24 17:59:16'),
(145, 233, 'Graded', '2025-09-25 10:13:47'),
(146, 234, 'Graded', '2025-09-25 10:21:13'),
(147, 233, 'Graded', '2025-09-25 10:21:15'),
(148, 233, 'Graded', '2025-09-25 10:21:21'),
(149, 234, 'Graded', '2025-09-25 10:21:23'),
(150, 234, 'Graded', '2025-09-25 10:24:50'),
(151, 233, 'Graded', '2025-09-25 10:30:41'),
(152, 233, 'Graded', '2025-09-25 10:31:06'),
(153, 233, 'Graded', '2025-09-25 10:31:39'),
(154, 233, 'Graded', '2025-09-25 10:32:05'),
(155, 233, 'Graded', '2025-09-25 10:32:30'),
(156, 233, 'Graded', '2025-09-25 10:33:01'),
(157, 233, 'Graded', '2025-09-25 10:33:47'),
(158, 233, 'Graded', '2025-09-25 10:34:24'),
(159, 233, 'Graded', '2025-09-25 10:36:24'),
(160, 233, 'Graded', '2025-09-25 10:38:47'),
(161, 233, 'Graded', '2025-09-25 10:41:49'),
(162, 233, 'Graded', '2025-09-25 10:42:08'),
(163, 84, 'Graded', '2025-09-25 11:27:08'),
(164, 118, 'Graded', '2025-09-25 11:27:08'),
(165, 191, 'Graded', '2025-09-25 11:27:08'),
(166, 84, 'Graded', '2025-09-26 14:39:47'),
(167, 118, 'Graded', '2025-09-26 14:39:47'),
(168, 191, 'Graded', '2025-09-26 14:39:47'),
(169, 259, 'Graded', '2025-09-27 06:44:16'),
(170, 84, 'Graded', '2025-11-28 11:07:10'),
(171, 118, 'Graded', '2025-11-28 11:07:10'),
(172, 191, 'Graded', '2025-11-28 11:07:10'),
(173, 266, 'Graded', '2025-11-28 20:47:09'),
(174, 266, 'Graded', '2025-11-28 20:47:17');

-- --------------------------------------------------------

--
-- Table structure for table `teachers`
--

CREATE TABLE `teachers` (
  `teacher_id` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `department` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `password` varchar(255) NOT NULL,
  `approved` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `photo` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teachers`
--

INSERT INTO `teachers` (`teacher_id`, `name`, `department`, `email`, `phone`, `password`, `approved`, `created_at`, `photo`) VALUES
('1111', 'Md Maruf Hasan', 'CSE', 'shitol@gmail.com', '01614134695', '$2y$10$VeHdpULha5SmGpR94jZ/0OkhS.j/sMNH9yMiYws1nEToR7sYlnjxi', 1, '2025-12-01 00:25:27', '../Image/Teacher/teacher_692ce077b42420.94344611.jpg'),
('1234', 'Seikh Hasina', 'CSE', 'seikhhasina@gmail.com', '01420420420', '$2y$10$jMTxXEY8EYkTxuhySUlL7.LlYmEsqDnmPBr/GAotFwHszsj2t.Gqi', 1, '2025-09-07 09:32:03', '../Image/Teacher/teacher_68bd511390e7f6.43155337.jpg'),
('1235', 'Dr. Yunus', 'BBA', 'yunus@gmail.com', '01420420420', '$2y$10$.CXzYMZURJSxp3ZRehcSmulnvxVZy.jkEwTaG.S2PJtzN0NXda0K.', 1, '2025-09-07 09:58:59', '../Image/Teacher/teacher_68bd5763889324.75837333.jpg'),
('1236', 'Mim Akter', 'BBA', 'anaya@gmail.com', '018873349012', '$2y$10$h/NeMPWOEeb8Xlt35adnu.2mM/tndarMf88eRp6unFJkQ/hPtFX/G', 1, '2025-11-30 15:45:55', '../Image/Teacher/teacher_692c66b31251c3.23762556.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `teacher_courses`
--

CREATE TABLE `teacher_courses` (
  `id` int(11) NOT NULL,
  `teacher_id` varchar(20) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `section_name` varchar(50) NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teacher_courses`
--

INSERT INTO `teacher_courses` (`id`, `teacher_id`, `course_code`, `section_name`, `assigned_at`) VALUES
(43, '1234', 'CSE 101', 'D2', '2025-09-07 09:38:55'),
(53, '1235', 'CSE 204', 'D1', '2025-09-07 10:23:11'),
(54, '1235', 'ML 412', 'D1', '2025-09-07 10:25:16'),
(59, '1236', 'CSE 435', 'D1', '2025-12-01 00:52:06'),
(60, '1235', 'CSE 305', 'D1', '2025-12-01 09:52:45');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `academic_extensions`
--
ALTER TABLE `academic_extensions`
  ADD PRIMARY KEY (`extension_id`),
  ADD KEY `extra_type_id` (`extra_type_id`),
  ADD KEY `course_code` (`course_code`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`assignment_id`),
  ADD KEY `course_code` (`course_code`),
  ADD KEY `teacher_id` (`teacher_id`);

--
-- Indexes for table `assignment_categories`
--
ALTER TABLE `assignment_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_category` (`category_name`,`category_type`);

--
-- Indexes for table `assignment_files`
--
ALTER TABLE `assignment_files`
  ADD PRIMARY KEY (`file_id`),
  ADD KEY `assignment_id` (`assignment_id`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_attendance` (`course_code`,`section_name`,`student_id`,`attendance_date`),
  ADD KEY `recorded_by` (`recorded_by`),
  ADD KEY `attendance_date` (`attendance_date`),
  ADD KEY `fk_attendance_student` (`student_id`);

--
-- Indexes for table `attendance_requests`
--
ALTER TABLE `attendance_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `course_section` (`course_code`,`section_name`);

--
-- Indexes for table `attendance_summary`
--
ALTER TABLE `attendance_summary`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_student_course` (`course_code`,`section_name`,`student_id`);

--
-- Indexes for table `category_settings`
--
ALTER TABLE `category_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_course_section` (`course_code`,`section_name`,`teacher_id`),
  ADD KEY `teacher_id` (`teacher_id`);

--
-- Indexes for table `class_stream_posts`
--
ALTER TABLE `class_stream_posts`
  ADD PRIMARY KEY (`post_id`),
  ADD KEY `course_code` (`course_code`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `course_code` (`course_code`),
  ADD KEY `idx_semester_id` (`semester_id`);

--
-- Indexes for table `course_category_selection`
--
ALTER TABLE `course_category_selection`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `semester_id` (`semester_id`,`category_id`,`category_type`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `extra_types`
--
ALTER TABLE `extra_types`
  ADD PRIMARY KEY (`extra_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `course_section` (`course_code`,`section_name`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `sent_at` (`sent_at`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`,`role`,`is_read`);

--
-- Indexes for table `post_comments`
--
ALTER TABLE `post_comments`
  ADD PRIMARY KEY (`comment_id`),
  ADD KEY `post_id` (`post_id`);

--
-- Indexes for table `resource_files`
--
ALTER TABLE `resource_files`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `folder_id` (`folder_id`),
  ADD KEY `idx_course_section` (`course_code`,`section_name`);

--
-- Indexes for table `resource_folders`
--
ALTER TABLE `resource_folders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_folder` (`folder_name`,`teacher_id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `idx_course_section` (`course_code`,`section_name`);

--
-- Indexes for table `restricted_dates`
--
ALTER TABLE `restricted_dates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_restriction` (`semester_id`,`restricted_date`);

--
-- Indexes for table `sections`
--
ALTER TABLE `sections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_course_section` (`course_code`,`section_name`),
  ADD KEY `course_code` (`course_code`);

--
-- Indexes for table `section_schedule`
--
ALTER TABLE `section_schedule`
  ADD PRIMARY KEY (`id`),
  ADD KEY `course_code` (`course_code`);

--
-- Indexes for table `semesters`
--
ALTER TABLE `semesters`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_semester` (`term`,`start_date`,`end_date`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `student_courses`
--
ALTER TABLE `student_courses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_student_enrollment` (`student_id`,`course_code`,`section_name`),
  ADD KEY `course_code` (`course_code`);

--
-- Indexes for table `student_notify`
--
ALTER TABLE `student_notify`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_student_read` (`student_id`,`is_read`),
  ADD KEY `idx_type` (`type`);

--
-- Indexes for table `student_submissions`
--
ALTER TABLE `student_submissions`
  ADD PRIMARY KEY (`submission_id`),
  ADD UNIQUE KEY `unique_assignment_student` (`assignment_id`,`student_id`),
  ADD KEY `assignment_id` (`assignment_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `submission_status_log`
--
ALTER TABLE `submission_status_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `submission_id` (`submission_id`);

--
-- Indexes for table `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`teacher_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `teacher_courses`
--
ALTER TABLE `teacher_courses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_teacher_assignment` (`teacher_id`,`course_code`,`section_name`),
  ADD KEY `course_code` (`course_code`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `academic_extensions`
--
ALTER TABLE `academic_extensions`
  MODIFY `extension_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `assignments`
--
ALTER TABLE `assignments`
  MODIFY `assignment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=107;

--
-- AUTO_INCREMENT for table `assignment_categories`
--
ALTER TABLE `assignment_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `assignment_files`
--
ALTER TABLE `assignment_files`
  MODIFY `file_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=196;

--
-- AUTO_INCREMENT for table `attendance_requests`
--
ALTER TABLE `attendance_requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `attendance_summary`
--
ALTER TABLE `attendance_summary`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `category_settings`
--
ALTER TABLE `category_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `class_stream_posts`
--
ALTER TABLE `class_stream_posts`
  MODIFY `post_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT for table `course_category_selection`
--
ALTER TABLE `course_category_selection`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- AUTO_INCREMENT for table `extra_types`
--
ALTER TABLE `extra_types`
  MODIFY `extra_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=119;

--
-- AUTO_INCREMENT for table `post_comments`
--
ALTER TABLE `post_comments`
  MODIFY `comment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `resource_files`
--
ALTER TABLE `resource_files`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `resource_folders`
--
ALTER TABLE `resource_folders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `restricted_dates`
--
ALTER TABLE `restricted_dates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `sections`
--
ALTER TABLE `sections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=156;

--
-- AUTO_INCREMENT for table `section_schedule`
--
ALTER TABLE `section_schedule`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=124;

--
-- AUTO_INCREMENT for table `semesters`
--
ALTER TABLE `semesters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `student_courses`
--
ALTER TABLE `student_courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `student_notify`
--
ALTER TABLE `student_notify`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `student_submissions`
--
ALTER TABLE `student_submissions`
  MODIFY `submission_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=267;

--
-- AUTO_INCREMENT for table `submission_status_log`
--
ALTER TABLE `submission_status_log`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=175;

--
-- AUTO_INCREMENT for table `teacher_courses`
--
ALTER TABLE `teacher_courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `academic_extensions`
--
ALTER TABLE `academic_extensions`
  ADD CONSTRAINT `academic_extensions_ibfk_1` FOREIGN KEY (`extra_type_id`) REFERENCES `extra_types` (`extra_id`),
  ADD CONSTRAINT `academic_extensions_ibfk_2` FOREIGN KEY (`course_code`) REFERENCES `courses` (`course_code`),
  ADD CONSTRAINT `academic_extensions_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `teachers` (`teacher_id`);

--
-- Constraints for table `assignments`
--
ALTER TABLE `assignments`
  ADD CONSTRAINT `assignments_ibfk_1` FOREIGN KEY (`course_code`) REFERENCES `courses` (`course_code`),
  ADD CONSTRAINT `assignments_ibfk_2` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`teacher_id`);

--
-- Constraints for table `assignment_files`
--
ALTER TABLE `assignment_files`
  ADD CONSTRAINT `assignment_files_ibfk_1` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`assignment_id`) ON DELETE CASCADE;

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `fk_attendance_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_attendance_teacher` FOREIGN KEY (`recorded_by`) REFERENCES `teachers` (`teacher_id`);

--
-- Constraints for table `attendance_requests`
--
ALTER TABLE `attendance_requests`
  ADD CONSTRAINT `attendance_requests_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`),
  ADD CONSTRAINT `attendance_requests_ibfk_2` FOREIGN KEY (`course_code`) REFERENCES `courses` (`course_code`);

--
-- Constraints for table `category_settings`
--
ALTER TABLE `category_settings`
  ADD CONSTRAINT `category_settings_ibfk_1` FOREIGN KEY (`course_code`) REFERENCES `courses` (`course_code`),
  ADD CONSTRAINT `category_settings_ibfk_2` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`teacher_id`);

--
-- Constraints for table `class_stream_posts`
--
ALTER TABLE `class_stream_posts`
  ADD CONSTRAINT `class_stream_posts_ibfk_1` FOREIGN KEY (`course_code`) REFERENCES `courses` (`course_code`),
  ADD CONSTRAINT `class_stream_posts_ibfk_2` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`teacher_id`),
  ADD CONSTRAINT `class_stream_posts_ibfk_3` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`);

--
-- Constraints for table `courses`
--
ALTER TABLE `courses`
  ADD CONSTRAINT `fk_semester` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `course_category_selection`
--
ALTER TABLE `course_category_selection`
  ADD CONSTRAINT `course_category_selection_ibfk_1` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `course_category_selection_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `assignment_categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `post_comments`
--
ALTER TABLE `post_comments`
  ADD CONSTRAINT `post_comments_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `class_stream_posts` (`post_id`) ON DELETE CASCADE;

--
-- Constraints for table `resource_files`
--
ALTER TABLE `resource_files`
  ADD CONSTRAINT `resource_files_ibfk_1` FOREIGN KEY (`folder_id`) REFERENCES `resource_folders` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `restricted_dates`
--
ALTER TABLE `restricted_dates`
  ADD CONSTRAINT `restricted_dates_ibfk_1` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sections`
--
ALTER TABLE `sections`
  ADD CONSTRAINT `sections_ibfk_1` FOREIGN KEY (`course_code`) REFERENCES `courses` (`course_code`) ON DELETE CASCADE;

--
-- Constraints for table `section_schedule`
--
ALTER TABLE `section_schedule`
  ADD CONSTRAINT `section_schedule_ibfk_1` FOREIGN KEY (`course_code`) REFERENCES `courses` (`course_code`) ON DELETE CASCADE;

--
-- Constraints for table `student_courses`
--
ALTER TABLE `student_courses`
  ADD CONSTRAINT `student_courses_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`),
  ADD CONSTRAINT `student_courses_ibfk_2` FOREIGN KEY (`course_code`) REFERENCES `courses` (`course_code`);

--
-- Constraints for table `student_submissions`
--
ALTER TABLE `student_submissions`
  ADD CONSTRAINT `student_submissions_ibfk_1` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`assignment_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_submissions_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`);

--
-- Constraints for table `submission_status_log`
--
ALTER TABLE `submission_status_log`
  ADD CONSTRAINT `submission_status_log_ibfk_1` FOREIGN KEY (`submission_id`) REFERENCES `student_submissions` (`submission_id`) ON DELETE CASCADE;

--
-- Constraints for table `teacher_courses`
--
ALTER TABLE `teacher_courses`
  ADD CONSTRAINT `teacher_courses_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`teacher_id`),
  ADD CONSTRAINT `teacher_courses_ibfk_2` FOREIGN KEY (`course_code`) REFERENCES `courses` (`course_code`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
