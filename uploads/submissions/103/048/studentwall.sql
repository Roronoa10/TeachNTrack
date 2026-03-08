-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 22, 2025 at 02:53 PM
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
(15, 9, 'CSE 101', 'D2', '2025-09-30', '19:33:00', '20:33:00', '', '1234', '2025-09-22 18:34:14');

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
(86, 'ML 412', 'D1', '1235', 'Extra CLP 1', NULL, 10.00, NULL, 0, '2025-09-22 10:30:54', '2025-09-22 10:30:54', 'CLP', 'lab');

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
(1, 'Class Test', 'theory', 10.00, 1, '2025-09-09 09:21:51'),
(2, 'CLP', 'lab', 15.00, 1, '2025-09-09 09:44:08'),
(3, 'LAB Report', 'lab', 10.00, 2, '2025-09-09 12:08:30'),
(4, 'Attendance', 'lab', 10.00, 3, '2025-09-10 09:12:55'),
(5, 'LAB Final', 'lab', 30.00, 5, '2025-09-10 09:13:21'),
(6, 'Project Final', 'lab', 25.00, 4, '2025-09-10 09:13:50'),
(7, 'Project Report', 'lab', 15.00, 6, '2025-09-10 09:15:03'),
(8, 'Porject Proposal', 'lab', 3.00, 8, '2025-09-10 09:15:27'),
(9, 'Project Progress', 'lab', 7.00, 7, '2025-09-10 09:15:45');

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
(19, 84, 'studentwall.sql', '../Student_Wall/uploads/assignments/84/studentwall.sql', 47023, '2025-09-17 10:00:13');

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
(152, 'CSE 101', 'D2', '048', '2025-09-29', 'Present', '', '1234', '2025-09-21 16:56:31');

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
(18, '048', 'CSE 101', 'D2', '2025-09-20', 'I Have Fever', 'Cows are gentle, domesticated animals that play a vital role in agriculture and human society. They are herbivorous mammals known for their ability to produce milk, which is a crucial food source for people of all ages. Cows typically graze on grass and hay, and their milk is used to create various dairy products such as cheese, butter, and yogurt. In addition to providing milk, cows are also used for ploughing fields and transporting goods, making them invaluable to farmers.\r\nCows are often seen as symbols of kindness and are respected in many cultures around the world. In Hinduism, for example, cows are revered and considered sacred, often referred to as \"Gau Mata\" or Mother Cow. This reverence highlights their importance not only as a source of food but also as a part of cultural identity.\r\nMoreover, cows contribute to the ecosystem by providing natural fertilizer through their dung, which is used to enrich soil for farming. Their gentle demeanor and significant contributions to human life make cows one of the most important animals in agriculture and society. Overall, cows are not just livestock; they are integral to the livelihoods of many and hold a special place in the hearts of people globally. \r\nA Plus Topper\r\n+2\r\n', '../uploads/attendance_proofs/proof_048_1758540802.jpg', 'Approved', 'Ok Approved', '2025-09-22 11:30:39', '2025-09-22 12:07:08');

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
(1, 'ML 412', 'D1', '1235', '[\"CLP\",\"LAB Report\"]', '{\"CLP\":\"1\",\"LAB Report\":\"1\",\"Attendance\":3,\"LAB Final\":3,\"Porject Proposal\":3,\"Project Final\":3,\"Project Progress\":3,\"Project Report\":3}', '2025-09-17 10:22:51');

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
(36, 'CSE 203', 'D1', '1235', 'OK', 'No', '../uploads/stream_files/1758102367_messi-world-cup.jpg', 1, 0, '2025-09-17 09:46:07', NULL);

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
(46, 'CSE 204', 'Data Logic Design LAB', 'Lab', 'CSE', '2025-09-07 10:21:13', 2);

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
(27, 2, 4, 'lab', 10.00),
(28, 2, 2, 'lab', 10.00),
(29, 2, 5, 'lab', 25.00),
(30, 2, 3, 'lab', 10.00),
(31, 2, 8, 'lab', 3.00),
(32, 2, 6, 'lab', 20.00),
(33, 2, 9, 'lab', 7.00),
(34, 2, 7, 'lab', 15.00);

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
(3, 'ML 412', 'D1', '048', 'student', 'Hello Sir', 'younus-20240807155624.jpg', 'uploads/message/msg_68bd5e0ddc2cf9.53779507_younus-20240807155624.jpg', '2025-09-07 16:27:25', 0, NULL),
(4, 'ML 412', 'D1', '048', 'student', '', 'nid-6932376103.pdf', 'uploads/message/msg_68bd6124375594.85416270_nid-6932376103.pdf', '2025-09-07 16:40:36', 0, NULL),
(5, 'ML 412', 'D1', '1235', 'teacher', 'Good Work', NULL, NULL, '2025-09-07 16:42:09', 0, NULL),
(6, 'ML 412', 'D1', '221902048', 'student', 'Thanks', NULL, NULL, '2025-09-11 16:20:05', 0, NULL),
(7, 'ML 412', 'D1', '221902071', 'student', 'ilu', NULL, NULL, '2025-09-13 11:37:51', 0, NULL),
(8, 'ML 412', 'D1', '048', 'student', 'ha ha ha', 'download.jpg', 'uploads/message/msg_68c92530e3bc97.38925541_download.jpg', '2025-09-16 14:52:00', 0, NULL),
(9, 'CSE 204', 'D1', '048', 'student', 'hi', NULL, NULL, '2025-09-16 15:21:53', 0, NULL),
(10, 'CSE 204', 'D1', '048', 'student', 'ja', 'download.jpg', 'uploads/message/msg_68c92c51231122.99634139_download.jpg', '2025-09-16 15:22:25', 0, NULL),
(11, 'CSE 204', 'D1', '1235', 'teacher', 'ok', NULL, NULL, '2025-09-17 14:43:14', 0, NULL),
(12, 'CSE 101', 'D2', '048', 'student', 'Hi', NULL, NULL, '2025-09-17 17:18:18', 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` varchar(20) NOT NULL,
  `user_type` enum('student','teacher') NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `related_id` int(11) DEFAULT NULL,
  `related_type` varchar(50) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notification_id`, `user_id`, `user_type`, `title`, `message`, `related_id`, `related_type`, `is_read`, `created_at`) VALUES
(1, '048', 'student', 'Attendance Request Approved', 'Your attendance request for 2025-09-20 in CSE 101 has been approved.', 1, 'attendance_request', 0, '2025-09-08 12:25:35'),
(2, '048', 'student', 'Attendance Request Approved', 'Your attendance request for 2025-09-20 in CSE 101 has been approved.', 1, 'attendance_request', 0, '2025-09-08 12:30:12'),
(3, '048', 'student', 'Attendance Request Rejected', 'Your attendance request for 2025-09-27 in CSE 101 has been rejected. Reason: I cannot give you the attendence sorry\r\n', 2, 'attendance_request', 0, '2025-09-08 12:30:36'),
(4, '048', 'student', 'Attendance Request Needs Offline Meeting', 'Your attendance request for 2025-09-27 in CSE 101 requires an offline meeting. Please visit your teacher.', 4, 'attendance_request', 0, '2025-09-08 12:41:01'),
(5, '048', 'student', 'Attendance Request Approved', 'Your attendance request for 2025-11-05 in ML 412 has been approved.', 9, 'attendance_request', 0, '2025-09-10 14:31:38'),
(6, '048', 'student', 'Attendance Request Approved', 'Your attendance request for 2025-11-05 in ML 412 has been approved.', 9, 'attendance_request', 0, '2025-09-10 14:59:27'),
(7, '048', 'student', 'Attendance Request Approved', 'Your attendance request for 2025-11-04 in ML 412 has been approved.', 10, 'attendance_request', 0, '2025-09-10 14:59:34'),
(8, '048', 'student', 'Attendance Request Approved', 'Your attendance request for 2025-11-04 in ML 412 has been approved.', 10, 'attendance_request', 0, '2025-09-10 15:07:24'),
(9, '048', 'student', 'Attendance Request Approved', 'Your attendance request for 2025-10-14 in ML 412 has been approved.', 11, 'attendance_request', 0, '2025-09-10 15:18:52'),
(10, '048', 'student', 'Attendance Request Approved', 'Your attendance request for 2025-10-14 in ML 412 has been approved.', 11, 'attendance_request', 0, '2025-09-10 15:50:40'),
(11, '048', 'student', 'Attendance Request Approved', 'Your attendance request for 2025-10-14 in ML 412 has been approved.', 11, 'attendance_request', 0, '2025-09-10 15:50:59'),
(12, '048', 'student', 'Attendance Request Approved', 'Your attendance request for 2025-10-08 in ML 412 has been approved.', 12, 'attendance_request', 0, '2025-09-10 15:51:13'),
(13, '048', 'student', 'Attendance Request Approved', 'Your attendance request for 2025-10-08 in ML 412 has been approved.', 12, 'attendance_request', 0, '2025-09-10 16:06:09'),
(14, '048', 'student', 'Attendance Request Approved', 'Your attendance request for 2025-09-30 in ML 412 has been approved.', 13, 'attendance_request', 0, '2025-09-10 16:06:11'),
(15, '221902071', 'student', 'Attendance Request Approved', 'Your attendance request for 2025-11-05 in ML 412 has been approved.', 14, 'attendance_request', 0, '2025-09-17 10:17:10'),
(16, '048', 'student', 'Attendance Request Approved', 'Your attendance request for 2025-09-23 in ML 412 has been approved.', 15, 'attendance_request', 0, '2025-09-21 11:00:27'),
(17, '048', 'student', 'Attendance Request Approved', 'Your attendance request for 2025-09-23 in ML 412 has been approved.', 15, 'attendance_request', 0, '2025-09-22 09:57:22'),
(18, '048', 'student', 'Attendance Request Approved', 'Your attendance request for 2025-09-23 in ML 412 has been approved.', 15, 'attendance_request', 0, '2025-09-22 10:12:20'),
(19, '048', 'student', 'Attendance Request Approved', 'Your attendance request for 2025-09-23 in ML 412 has been approved.', 15, 'attendance_request', 0, '2025-09-22 10:12:23'),
(20, '048', 'student', 'Attendance Request Approved', 'Your attendance request for 2025-09-27 in CSE 101 has been approved.', 16, 'attendance_request', 0, '2025-09-22 10:13:03'),
(21, '048', 'student', 'Attendance Request Approved', 'Your attendance request for 2025-09-20 in CSE 101 has been approved.', 18, 'attendance_request', 0, '2025-09-22 12:07:08');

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
(21, 27, '048', 'student', 'sheikh hasina', '2025-09-13 05:36:23', '2025-09-13 05:36:34');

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
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `restricted_dates`
--

INSERT INTO `restricted_dates` (`id`, `semester_id`, `restricted_date`, `created_at`) VALUES
(2, 2, '2025-10-20', '2025-09-04 13:17:55'),
(3, 2, '2025-10-21', '2025-09-04 13:17:55'),
(4, 2, '2025-10-22', '2025-09-04 13:17:55'),
(5, 2, '2025-10-23', '2025-09-04 13:17:55'),
(6, 2, '2025-10-24', '2025-09-04 13:17:55'),
(7, 2, '2025-10-25', '2025-09-04 13:17:55'),
(8, 2, '2025-10-26', '2025-09-04 13:17:55'),
(9, 2, '2025-10-27', '2025-09-04 13:17:55'),
(10, 2, '2025-10-28', '2025-09-04 13:17:55'),
(11, 2, '2025-10-29', '2025-09-04 13:17:55'),
(12, 2, '2025-10-30', '2025-09-04 13:17:55');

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
(146, 'ML 412', 'D2', 20, 1235, 'Yes', 'Dr. Yunus', 0, 20),
(147, 'CSE 203', 'D1', 35, 1235, 'Yes', 'Dr. Yunus', 1, 34),
(148, 'CSE 203', 'D2', 35, NULL, 'No', NULL, 0, 35),
(149, 'ML 412', 'DE1', 40, NULL, 'No', NULL, 0, 40),
(150, 'CSE 204', 'D1', 40, 1235, 'Yes', 'Dr. Yunus', 1, 39);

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
(115, 'CSE 203', 'D1', 'Tuesday', '08:00:00', '10:00:00');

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
(2, 'Fall', '2025-09-20', '2026-01-10', '2025-09-04 13:15:42', 'active');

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
('221902078', 'Rakib Bepari', 'CSE', 'rakibbepari@gmail.com', '01988166834', '$2y$10$KLbsa609kX1v/HrDg7PH4.fmFfpUKBIMgPbIzgk0TRyE41TkATfnm', '2025-09-17 09:08:51', 1, '../Image/Student/student_68ca7aa2e76171.73337871.jpg');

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
(35, '221902078', 'CSE 203', 'D1', '2025-09-17 09:35:06'),
(36, '221902078', 'ML 412', 'D1', '2025-09-22 11:00:57');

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
(84, 83, '048', '2025-09-21 11:00:45', 0, NULL, NULL, NULL, NULL, 10.00, NULL, NULL),
(116, 84, '048', '2025-09-17 10:02:04', 0, 'download (1).jpg', '../uploads/submissions/84/048/download (1).jpg', NULL, 'Please ', 23.00, 'Good Work', '2025-09-17 10:03:02'),
(118, 83, '221902071', '2025-09-22 10:25:24', 0, NULL, NULL, NULL, NULL, 8.33, NULL, NULL),
(149, 86, '221902071', '2025-09-22 11:05:22', 0, NULL, NULL, NULL, NULL, 9.00, NULL, NULL),
(179, 86, '221902078', '2025-09-22 11:05:22', 0, NULL, NULL, NULL, NULL, 10.00, NULL, NULL),
(180, 86, '048', '2025-09-22 11:05:22', 0, NULL, NULL, NULL, NULL, 9.00, NULL, NULL);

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
(114, 118, 'Graded', '2025-09-21 11:00:45');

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
('1234', 'Seikh Hasina', 'CSE', 'seikhhasina@gmail.com', '01420420420', '$2y$10$jMTxXEY8EYkTxuhySUlL7.LlYmEsqDnmPBr/GAotFwHszsj2t.Gqi', 1, '2025-09-07 09:32:03', '../Image/Teacher/teacher_68bd511390e7f6.43155337.jpg'),
('1235', 'Dr. Yunus', 'BBA', 'yunus@gmail.com', '01420420420', '$2y$10$.CXzYMZURJSxp3ZRehcSmulnvxVZy.jkEwTaG.S2PJtzN0NXda0K.', 1, '2025-09-07 09:58:59', '../Image/Teacher/teacher_68bd5763889324.75837333.jpg');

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
(51, '1235', 'ML 412', 'D2', '2025-09-07 10:18:46'),
(53, '1235', 'CSE 204', 'D1', '2025-09-07 10:23:11'),
(54, '1235', 'ML 412', 'D1', '2025-09-07 10:25:16'),
(56, '1235', 'CSE 203', 'D1', '2025-09-17 09:38:14');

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
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `user_id` (`user_id`);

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
  MODIFY `extension_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `assignments`
--
ALTER TABLE `assignments`
  MODIFY `assignment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=87;

--
-- AUTO_INCREMENT for table `assignment_categories`
--
ALTER TABLE `assignment_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `assignment_files`
--
ALTER TABLE `assignment_files`
  MODIFY `file_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=160;

--
-- AUTO_INCREMENT for table `attendance_requests`
--
ALTER TABLE `attendance_requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `attendance_summary`
--
ALTER TABLE `attendance_summary`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `category_settings`
--
ALTER TABLE `category_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `class_stream_posts`
--
ALTER TABLE `class_stream_posts`
  MODIFY `post_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `course_category_selection`
--
ALTER TABLE `course_category_selection`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `extra_types`
--
ALTER TABLE `extra_types`
  MODIFY `extra_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `post_comments`
--
ALTER TABLE `post_comments`
  MODIFY `comment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `sections`
--
ALTER TABLE `sections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=151;

--
-- AUTO_INCREMENT for table `section_schedule`
--
ALTER TABLE `section_schedule`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=116;

--
-- AUTO_INCREMENT for table `semesters`
--
ALTER TABLE `semesters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `student_courses`
--
ALTER TABLE `student_courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `student_notify`
--
ALTER TABLE `student_notify`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `student_submissions`
--
ALTER TABLE `student_submissions`
  MODIFY `submission_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=189;

--
-- AUTO_INCREMENT for table `submission_status_log`
--
ALTER TABLE `submission_status_log`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=115;

--
-- AUTO_INCREMENT for table `teacher_courses`
--
ALTER TABLE `teacher_courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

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
