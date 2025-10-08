-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 26, 2025 at 05:18 PM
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
-- Database: `user_management`
--

-- --------------------------------------------------------

--
-- Table structure for table `conversations`
--

CREATE TABLE `conversations` (
  `id` int(11) NOT NULL,
  `user1_id` int(11) NOT NULL,
  `user2_id` int(11) NOT NULL,
  `last_message_id` int(11) DEFAULT NULL,
  `last_message_time` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `conversations`
--

INSERT INTO `conversations` (`id`, `user1_id`, `user2_id`, `last_message_id`, `last_message_time`, `created_at`) VALUES
(1, 15, 12, 38, '2025-09-14 20:37:57', '2025-09-14 14:45:47'),
(3, 12, 12, 19, '2025-09-14 20:11:21', '2025-09-14 14:48:25'),
(5, 12, 15, 39, '2025-09-14 20:38:56', '2025-09-14 14:49:52'),
(21, 19, 12, 47, '2025-09-17 11:06:45', '2025-09-14 15:14:32'),
(23, 12, 19, 41, '2025-09-14 20:44:09', '2025-09-14 15:18:18'),
(37, 15, 15, 45, '2025-09-17 09:17:55', '2025-09-14 15:36:29'),
(44, 27, 19, 44, '2025-09-17 09:16:22', '2025-09-17 04:13:36'),
(46, 19, 27, 43, '2025-09-17 09:15:00', '2025-09-17 04:15:00'),
(49, 15, 19, 46, '2025-09-17 09:18:09', '2025-09-17 04:18:09');

-- --------------------------------------------------------

--
-- Table structure for table `exam_schedule`
--

CREATE TABLE `exam_schedule` (
  `id` int(11) NOT NULL,
  `teacher_name` varchar(255) DEFAULT NULL,
  `exam_date` date DEFAULT NULL,
  `slot_number` varchar(50) DEFAULT NULL,
  `room` varchar(50) DEFAULT NULL,
  `notified` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `facultynews`
--

CREATE TABLE `facultynews` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `facultynews`
--

INSERT INTO `facultynews` (`id`, `title`, `content`, `created_at`) VALUES
(1, 'meeting today', 'staff meeting in conference room at 1pm sharp', '2025-05-06 12:51:41'),
(3, 'onlines clasees today', 'online schedulled classes', '2025-05-07 11:41:18'),
(4, 'SEATIONALS ARE REPALCE WITH MIDTERM', 'QWERTYU', '2025-09-17 12:53:50'),
(5, 'SEATIONALS ARE REPALCE WITH MIDTERM', 'QWERTYU', '2025-09-17 12:54:52');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(11) NOT NULL,
  `feedback_text` text NOT NULL,
  `category` enum('Courses','Exams','Sports','Admin Services') NOT NULL,
  `feedback_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_role` enum('Student','Faculty') NOT NULL,
  `status` enum('Pending','Viewed') DEFAULT 'Pending',
  `viewed_by` int(11) DEFAULT NULL,
  `anonymous_user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`id`, `feedback_text`, `category`, `feedback_date`, `user_role`, `status`, `viewed_by`, `anonymous_user_id`) VALUES
(1, 'not provide things', 'Sports', '2025-08-20 13:09:33', 'Student', 'Viewed', 1, 0),
(2, 'NOT GOOD', 'Admin Services', '2025-09-13 07:52:08', 'Student', 'Viewed', 1, 0),
(3, 'EWREWRDS', 'Courses', '2025-09-13 07:52:19', 'Student', 'Viewed', 1, 0),
(4, 'hhewrewruywthfkldof09hrg tiutbrg eger', 'Sports', '2025-09-14 13:19:19', 'Faculty', 'Viewed', 1, 0),
(5, 'great teacher give huge effort', 'Courses', '2025-09-14 13:44:22', 'Student', 'Viewed', 1, 0),
(6, 'great teacher give huge effort', 'Courses', '2025-09-14 13:48:59', 'Student', 'Pending', NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `login_otp`
--

CREATE TABLE `login_otp` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `otp_code` varchar(6) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  `is_used` tinyint(1) DEFAULT 0,
  `attempts` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_otp`
--

INSERT INTO `login_otp` (`id`, `email`, `otp_code`, `created_at`, `expires_at`, `is_used`, `attempts`) VALUES
(28, 'SP25-BCS-001@cuiatk.edu.pk', '542635', '2025-09-17 07:54:16', '2025-09-17 10:04:16', 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message_text` text NOT NULL,
  `timestamp` datetime DEFAULT current_timestamp(),
  `status` enum('sent','delivered','read') DEFAULT 'sent',
  `is_deleted` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `sender_id`, `receiver_id`, `message_text`, `timestamp`, `status`, `is_deleted`) VALUES
(1, 15, 12, 'hello dear', '2025-09-14 19:45:59', 'read', 0),
(2, 12, 12, 'ok', '2025-09-14 19:48:25', 'read', 0),
(3, 12, 12, 'hello', '2025-09-14 19:48:37', 'read', 0),
(4, 12, 15, 'hello sir', '2025-09-14 19:49:52', 'read', 0),
(5, 12, 15, 'hy', '2025-09-14 19:50:33', 'read', 0),
(6, 12, 15, 'are you there??', '2025-09-14 19:59:50', 'read', 0),
(7, 12, 15, 'yes', '2025-09-14 20:00:04', 'read', 0),
(8, 12, 12, 'yes', '2025-09-14 20:00:29', 'read', 0),
(9, 15, 12, 'hello', '2025-09-14 20:07:26', 'read', 0),
(10, 15, 12, 'ok', '2025-09-14 20:07:39', 'read', 0),
(11, 12, 15, 'yes>', '2025-09-14 20:08:50', 'read', 0),
(12, 12, 12, 'hello testing chat app module', '2025-09-14 20:09:27', 'read', 0),
(13, 12, 12, 'ok', '2025-09-14 20:09:56', 'read', 0),
(14, 12, 12, 'hi', '2025-09-14 20:10:10', 'read', 0),
(15, 12, 12, 'ko', '2025-09-14 20:10:21', 'read', 0),
(16, 12, 15, 'hy', '2025-09-14 20:10:48', 'read', 0),
(17, 12, 12, 'g', '2025-09-14 20:10:55', 'read', 0),
(18, 12, 15, 'k', '2025-09-14 20:11:02', 'read', 0),
(19, 12, 12, 'kkkk', '2025-09-14 20:11:21', 'read', 0),
(20, 19, 12, 'assalam o alikum', '2025-09-14 20:14:51', 'read', 0),
(21, 12, 19, 'walikum asalam', '2025-09-14 20:18:18', 'read', 0),
(22, 12, 19, 'kesy hu ap', '2025-09-14 20:18:40', 'read', 0),
(23, 12, 19, 'kesy hu ap', '2025-09-14 20:18:49', 'read', 0),
(24, 19, 12, 'ok', '2025-09-14 20:19:23', 'read', 0),
(25, 19, 12, 'okk', '2025-09-14 20:19:29', 'read', 0),
(26, 12, 19, 'g', '2025-09-14 20:20:09', 'read', 0),
(27, 15, 12, 'g', '2025-09-14 20:21:04', 'read', 0),
(28, 12, 15, 'gg', '2025-09-14 20:21:39', 'read', 0),
(29, 15, 12, 'ggg', '2025-09-14 20:22:12', 'read', 0),
(30, 15, 12, 'hyyyyy', '2025-09-14 20:30:41', 'read', 0),
(31, 15, 12, 'helllo', '2025-09-14 20:30:57', 'read', 0),
(32, 12, 15, 'yes', '2025-09-14 20:35:18', 'read', 0),
(33, 12, 15, 'g', '2025-09-14 20:35:39', 'read', 0),
(34, 15, 12, 'g', '2025-09-14 20:36:11', 'read', 0),
(35, 15, 15, 'yws', '2025-09-14 20:36:29', 'read', 0),
(36, 15, 12, 'yeees', '2025-09-14 20:36:39', 'read', 0),
(37, 12, 15, 'yws', '2025-09-14 20:37:19', 'read', 0),
(38, 15, 12, 'yup', '2025-09-14 20:37:57', 'read', 0),
(39, 12, 15, 'yes\\', '2025-09-14 20:38:55', 'read', 0),
(40, 19, 12, 'hello', '2025-09-14 20:43:34', 'read', 0),
(41, 12, 19, 'yesh', '2025-09-14 20:44:09', 'read', 0),
(42, 27, 19, 'hello sir i have a complain', '2025-09-17 09:13:50', 'read', 0),
(43, 19, 27, 'yes please tell!!!!', '2025-09-17 09:15:00', 'read', 0),
(44, 27, 19, 'about courses', '2025-09-17 09:16:21', 'delivered', 0),
(45, 15, 15, 'ok', '2025-09-17 09:17:55', 'read', 0),
(46, 15, 19, 'okk', '2025-09-17 09:18:08', 'delivered', 0),
(47, 19, 12, 'ahhhhh', '2025-09-17 11:06:45', 'read', 0);

-- --------------------------------------------------------

--
-- Table structure for table `news`
--

CREATE TABLE `news` (
  `id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `news`
--

INSERT INTO `news` (`id`, `title`, `content`, `created_at`) VALUES
(1, '7th Semester FYP Evaluation', 'this week having fyp evaluation and presentation of 7th semester students of CS SE AI', '2025-05-06 04:56:00');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `notification_type` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('sent','pending','failed') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_change_requests`
--

CREATE TABLE `password_change_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `old_password_hash` varchar(255) NOT NULL,
  `new_password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_processed` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `timetable`
--

CREATE TABLE `timetable` (
  `id` int(11) NOT NULL,
  `class_name` varchar(100) NOT NULL,
  `day` varchar(10) NOT NULL,
  `time_slot` varchar(10) NOT NULL,
  `course` varchar(255) DEFAULT NULL,
  `faculty` varchar(255) DEFAULT NULL,
  `room` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `timetable`
--

INSERT INTO `timetable` (`id`, `class_name`, `day`, `time_slot`, `course`, `faculty`, `room`) VALUES
(9436, 'BCS-1A', 'Mo', '1', 'Mr. Saqlain', '(Visiting)', 'FA'),
(9437, 'BCS-1A', 'Mo', '2', 'Mr Babar', 'Shahzad', 'AICTL Group'),
(9438, 'BCS-1A', 'Mo', '3', 'Mr Babar', 'Shahzad', 'AICTL Group'),
(9439, 'BCS-1A', 'Mo', '4', 'KAERB', '', ''),
(9440, 'BCS-1A', 'Mo', '5', 'Mr. Armughan Ali', 'Discr', 'LT-9'),
(9441, 'BCS-1A', 'Tu', '1', 'Mr. Saqlain', '(Visiting)', 'FA'),
(9442, 'BCS-1A', 'Tu', '2', 'Mr Waseem Khan', 'AICT', 'LT-8'),
(9443, 'BCS-1A', 'Tu', '3', 'Dr Abdul Wahid', 'CaCE', 'LT-9'),
(9444, 'BCS-1A', 'Tu', '4', '', '', ''),
(9445, 'BCS-1A', 'Tu', '5', '', '', ''),
(9446, 'BCS-1A', 'We', '1', '', '', ''),
(9447, 'BCS-1A', 'We', '2', 'Mr. Armughan Ali', 'Discr', 'LT-8'),
(9448, 'BCS-1A', 'We', '3', 'Dr Abdul Wahid', 'CaCE', 'LT-9'),
(9449, 'BCS-1A', 'We', '4', '', '', ''),
(9450, 'BCS-1A', 'We', '5', 'Ms.Tasneem Fiza', 'FE', 'LT-9'),
(9451, 'BCS-1A', 'Th', '1', 'Mr Babar', 'Shahzad', 'AICTL Group'),
(9452, 'BCS-1A', 'Th', '2', 'Mr Babar', 'Shahzad', 'AICTL Group'),
(9453, 'BCS-1A', 'Th', '3', 'Mr Waseem Khan', 'AICT', 'LT-9'),
(9454, 'BCS-1A', 'Th', '4', '', '', ''),
(9455, 'BCS-1A', 'Th', '5', 'Ms.Tasneem Fiza', 'FE', 'LT-9'),
(9456, 'BCS-1A', 'Fr', '1', '', '', ''),
(9457, 'BCS-1A', 'Fr', '2', '', '', ''),
(9458, 'BCS-1A', 'Fr', '3', 'Dr M Ozair', 'Pre- Calculus-', '1'),
(9459, 'BCS-1A', 'Fr', '4', '', '', ''),
(9460, 'BCS-1A', 'Fr', '5', 'Dr M Ozair', 'Pre- Calculus-', '1'),
(9461, 'BCS-2A', 'Mo', '1', 'Mr. Adil Ehsan', 'pre-calculus-II', 'LT-3'),
(9462, 'BCS-2A', 'Mo', '2', '', '', ''),
(9463, 'BCS-2A', 'Mo', '3', '', '', ''),
(9464, 'BCS-2A', 'Mo', '4', 'KAERB', '', ''),
(9465, 'BCS-2A', 'Mo', '5', 'Dr Muhammad', 'Umair Hassan', 'APL'),
(9466, 'BCS-2A', 'Tu', '1', 'Mr. Umer Zia', 'OOP', 'LT-6'),
(9467, 'BCS-2A', 'Tu', '2', '', '', ''),
(9468, 'BCS-2A', 'Tu', '3', '', '', ''),
(9469, 'BCS-2A', 'Tu', '4', '', '', ''),
(9470, 'BCS-2A', 'Tu', '5', 'Dr. Hamid', 'Masood', 'ItB'),
(9471, 'BCS-2A', 'We', '1', '', '', ''),
(9472, 'BCS-2A', 'We', '2', 'Mr Tabish(Visiting', ')', 'OOP-Lab-Gro'),
(9473, 'BCS-2A', 'We', '3', 'Mr Tabish(Visiting', ')', 'OOP-Lab-Gro'),
(9474, 'BCS-2A', 'We', '4', '', '', ''),
(9475, 'BCS-2A', 'We', '5', 'Mr. Armughan Ali', 'Discr', 'LT-8'),
(9476, 'BCS-2A', 'Th', '1', 'Dr Muhammad', 'Umair Hassan', 'APfE'),
(9477, 'BCS-2A', 'Th', '2', 'Mr. Umer Zia', 'OOP', 'LT-8'),
(9478, 'BCS-2A', 'Th', '3', '', '', ''),
(9479, 'BCS-2A', 'Th', '4', '', '', ''),
(9480, 'BCS-2A', 'Th', '5', '', '', ''),
(9481, 'BCS-2A', 'Fr', '1', 'Mr. Adil Ehsan', 'pre-calculus-II', 'LT-2'),
(9482, 'BCS-2A', 'Fr', '2', 'Dr Muhammad', 'Umair Hassan', 'APfE'),
(9483, 'BCS-2A', 'Fr', '3', 'Mr Tabish(Visiting', ')', 'OOP-Lab-Gro'),
(9484, 'BCS-2A', 'Fr', '4', '', '', ''),
(9485, 'BCS-2A', 'Fr', '5', 'Mr Tabish(Visiting', ')', 'OOP-Lab-Gro'),
(9486, 'BCS-3A', 'Mo', '1', 'Mr. Noor', 'Muhammad', 'calculus-1'),
(9487, 'BCS-3A', 'Mo', '2', '', '', ''),
(9488, 'BCS-3A', 'Mo', '3', 'Dr. Sardaraz', 'Khan', 'DS'),
(9489, 'BCS-3A', 'Mo', '4', 'KAERB', '', ''),
(9490, 'BCS-3A', 'Mo', '5', 'MS. Sanober', 'Tariq', 'ItM'),
(9491, 'BCS-3A', 'Tu', '1', '', '', ''),
(9492, 'BCS-3A', 'Tu', '2', 'Mr. Noor', 'Muhammad', 'calculus-1'),
(9493, 'BCS-3A', 'Tu', '3', '', '', ''),
(9494, 'BCS-3A', 'Tu', '4', '', '', ''),
(9495, 'BCS-3A', 'Tu', '5', 'Ms Fouzia', 'Jabeen', 'DS Lab'),
(9496, 'BCS-3A', 'We', '1', 'Dr. Ali Imran', 'LA', 'LT-6'),
(9497, 'BCS-3A', 'We', '2', '', '', ''),
(9498, 'BCS-3A', 'We', '3', '', '', ''),
(9499, 'BCS-3A', 'We', '4', '', '', ''),
(9500, 'BCS-3A', 'We', '5', 'Ms Fouzia', 'Jabeen', 'DS Lab'),
(9501, 'BCS-3A', 'Th', '1', '', '', ''),
(9502, 'BCS-3A', 'Th', '2', 'Mr. Abdul Ahad', 'DLD-LAB', 'HW-LAB'),
(9503, 'BCS-3A', 'Th', '3', 'Mr. Abdul Ahad', 'DLD-LAB', 'HW-LAB'),
(9504, 'BCS-3A', 'Th', '4', '', '', ''),
(9505, 'BCS-3A', 'Th', '5', 'Dr. Hassan Qazi', 'DLD', 'LT-6'),
(9506, 'BCS-3A', 'Fr', '1', 'Dr. Hassan Qazi', 'DLD', 'LT-5'),
(9507, 'BCS-3A', 'Fr', '2', '', '', ''),
(9508, 'BCS-3A', 'Fr', '3', '', '', ''),
(9509, 'BCS-3A', 'Fr', '4', '', '', ''),
(9510, 'BCS-3A', 'Fr', '5', 'MS. Sanober', 'Tariq', 'ItM'),
(9511, 'BCS-4A', 'Mo', '1', 'Dr Yaser Ali', 'Shah', 'COAL'),
(9512, 'BCS-4A', 'Mo', '2', '', '', ''),
(9513, 'BCS-4A', 'Mo', '3', 'Dr Khalid Awan', 'CN', 'LT-1'),
(9514, 'BCS-4A', 'Mo', '4', 'KAERB', '', ''),
(9515, 'BCS-4A', 'Mo', '5', '', '', ''),
(9516, 'BCS-4A', 'Tu', '1', '', '', ''),
(9517, 'BCS-4A', 'Tu', '2', 'Dr Yaser Ali', 'Shah', 'COAL'),
(9518, 'BCS-4A', 'Tu', '3', 'Ms. Ume Habiba', '(Visting)', 'CSKIL'),
(9519, 'BCS-4A', 'Tu', '4', '', '', ''),
(9520, 'BCS-4A', 'Tu', '5', '', '', ''),
(9521, 'BCS-4A', 'We', '1', 'Dr Khalid Awan', 'CN', 'LT-3'),
(9522, 'BCS-4A', 'We', '2', 'Mr. Fayyaz Ali', 'CNL', 'LAB-3'),
(9523, 'BCS-4A', 'We', '3', 'Mr. Fayyaz Ali', 'CNL', 'LAB-3'),
(9524, 'BCS-4A', 'We', '4', '', '', ''),
(9525, 'BCS-4A', 'We', '5', 'Dr. Takasar', 'Hussain', 'MC'),
(9526, 'BCS-4A', 'Th', '1', '', '', ''),
(9527, 'BCS-4A', 'Th', '2', '', '', ''),
(9528, 'BCS-4A', 'Th', '3', '', '', ''),
(9529, 'BCS-4A', 'Th', '4', '', '', ''),
(9530, 'BCS-4A', 'Th', '5', 'Ms. Ume Habiba', '(Visting)', 'CSKIL'),
(9531, 'BCS-4A', 'Fr', '1', 'Mr. Qazi Zia', 'COaALL', 'EE Lab'),
(9532, 'BCS-4A', 'Fr', '2', 'Mr. Qazi Zia', 'COaALL', 'EE Lab'),
(9533, 'BCS-4A', 'Fr', '3', '', '', ''),
(9534, 'BCS-4A', 'Fr', '4', '', '', ''),
(9535, 'BCS-4A', 'Fr', '5', 'Dr. Takasar', 'Hussain', 'MC'),
(9536, 'DAA AI-LAB AI-LAB', 'Mo', '1', 'Dr Khalid Awan', 'DCCN', 'LT-4'),
(9537, 'DAA AI-LAB AI-LAB', 'Mo', '2', 'Mr Qasim Khan', 'CV', 'LT-3'),
(9538, 'DAA AI-LAB AI-LAB', 'Mo', '3', 'Mr. Armughan Ali', 'AT', 'LT-2'),
(9539, 'DAA AI-LAB AI-LAB', 'Mo', '4', 'KAERB', '', ''),
(9540, 'DAA AI-LAB AI-LAB', 'Mo', '5', 'Mr. Fayyaz Ali', 'DCCNL', 'LAB-4'),
(9541, 'DAA AI-LAB AI-LAB', 'Tu', '1', '', '', ''),
(9542, 'DAA AI-LAB AI-LAB', 'Tu', '2', 'Dr Qasim Jan', 'MAD', 'LT-5'),
(9543, 'DAA AI-LAB AI-LAB', 'Tu', '3', 'Dr Qasim Jan', 'MADL', 'LAB-3'),
(9544, 'DAA AI-LAB AI-LAB', 'Tu', '4', '', '', ''),
(9545, 'DAA AI-LAB AI-LAB', 'Tu', '5', 'Dr Qasim Jan', 'MADL', 'LAB-3'),
(9546, 'DAA AI-LAB AI-LAB', 'We', '1', '', '', ''),
(9547, 'DAA AI-LAB AI-LAB', 'We', '2', 'Dr. Tahir', 'DAA', 'LT-1'),
(9548, 'DAA AI-LAB AI-LAB', 'We', '3', 'Ms Maryam', 'Bukhari(Visiting)', 'AI-LAB'),
(9549, 'DAA AI-LAB AI-LAB', 'We', '4', '', '', ''),
(9550, 'DAA AI-LAB AI-LAB', 'We', '5', 'Ms Maryam', 'Bukhari(Visiting)', 'AI-LAB'),
(9551, 'DAA AI-LAB AI-LAB', 'Th', '1', 'Dr Khalid Awan', 'DCCN', 'LT-8'),
(9552, 'DAA AI-LAB AI-LAB', 'Th', '2', 'Mr. Armughan Ali', 'AT', 'LT-3'),
(9553, 'DAA AI-LAB AI-LAB', 'Th', '3', 'Dr Qasim Jan', 'MAD', 'LT-3'),
(9554, 'DAA AI-LAB AI-LAB', 'Th', '4', '', '', ''),
(9555, 'DAA AI-LAB AI-LAB', 'Th', '5', '', '', ''),
(9556, 'DAA AI-LAB AI-LAB', 'Fr', '1', 'Mr Qasim Khan', 'CV', 'LT-4'),
(9557, 'DAA AI-LAB AI-LAB', 'Fr', '2', 'Dr. Tahir', 'DAA', 'LT-3'),
(9558, 'DAA AI-LAB AI-LAB', 'Fr', '3', 'Mr Tahir Ahmed', 'AI', 'LT-5'),
(9559, 'DAA AI-LAB AI-LAB', 'Fr', '4', '', '', ''),
(9560, 'DAA AI-LAB AI-LAB', 'Fr', '5', '', '', ''),
(9561, 'BCS-6A', 'Mo', '1', 'Mehreen Wahab', 'HCI_Lab', 'LAB-5'),
(9562, 'BCS-6A', 'Mo', '2', 'Mehreen Wahab', 'HCI_Lab', 'LAB-5'),
(9563, 'BCS-6A', 'Mo', '3', '', '', ''),
(9564, 'BCS-6A', 'Mo', '4', 'KAERB', '', ''),
(9565, 'BCS-6A', 'Mo', '5', 'Mr Irshad Ullah', 'OSC', 'LT-1'),
(9566, 'BCS-6A', 'Tu', '1', 'Mr Irshad Ullah', 'OSC', 'LT-5'),
(9567, 'BCS-6A', 'Tu', '2', '', '', ''),
(9568, 'BCS-6A', 'Tu', '3', 'Mr Irshad Ullah', 'OSCL', 'LAB-2'),
(9569, 'BCS-6A', 'Tu', '4', '', '', ''),
(9570, 'BCS-6A', 'Tu', '5', 'Mr. Usman Anwar', 'HCI', 'LT-4'),
(9571, 'BCS-6A', 'We', '1', 'Mr Babar', 'Shahzad', 'WT'),
(9572, 'BCS-6A', 'We', '2', 'Mr. Usman Anwar', 'HCI', 'LT-7'),
(9573, 'BCS-6A', 'We', '3', '', '', ''),
(9574, 'BCS-6A', 'We', '4', '', '', ''),
(9575, 'BCS-6A', 'We', '5', '', '', ''),
(9576, 'BCS-6A', 'Th', '1', 'Dr Farooq Ahmed', 'Shah', 'NumCs'),
(9577, 'BCS-6A', 'Th', '2', 'Mr Irshad Ullah', 'OSCL', 'LAB-4'),
(9578, 'BCS-6A', 'Th', '3', '', '', ''),
(9579, 'BCS-6A', 'Th', '4', '', '', ''),
(9580, 'BCS-6A', 'Th', '5', '', '', ''),
(9581, 'BCS-6A', 'Fr', '1', 'Mr Babar', 'Shahzad', 'WTL'),
(9582, 'BCS-6A', 'Fr', '2', 'Mr Babar', 'Shahzad', 'WTL'),
(9583, 'BCS-6A', 'Fr', '3', '', '', ''),
(9584, 'BCS-6A', 'Fr', '4', '', '', ''),
(9585, 'BCS-6A', 'Fr', '5', '', '', ''),
(9586, 'BCS-7A', 'Mo', '1', '', '', ''),
(9587, 'BCS-7A', 'Mo', '2', '', '', ''),
(9588, 'BCS-7A', 'Mo', '3', 'Syed Bilal Haider', 'CC', 'LT-8'),
(9589, 'BCS-7A', 'Mo', '4', 'KAERB', '', ''),
(9590, 'BCS-7A', 'Mo', '5', '', '', ''),
(9591, 'BCS-7A', 'Tu', '1', '', '', ''),
(9592, 'BCS-7A', 'Tu', '2', '', '', ''),
(9593, 'BCS-7A', 'Tu', '3', '', '', ''),
(9594, 'BCS-7A', 'Tu', '4', '', '', ''),
(9595, 'BCS-7A', 'Tu', '5', 'Syed Bilal Haider', 'CC', 'LT-9'),
(9596, 'BCS-7A', 'We', '1', 'MS. Sanober', 'Tariq', 'ItM'),
(9597, 'BCS-7A', 'We', '2', '', '', ''),
(9598, 'BCS-7A', 'We', '3', '', '', ''),
(9599, 'BCS-7A', 'We', '4', '', '', ''),
(9600, 'BCS-7A', 'We', '5', '', '', ''),
(9601, 'BCS-7A', 'Th', '1', 'Mr. Fayyaz Ali', 'M&ALL', 'LAB-1'),
(9602, 'BCS-7A', 'Th', '2', 'Mr. Salah Uddin', 'MaAL', 'LT-7'),
(9603, 'BCS-7A', 'Th', '3', 'MS. Sanober', 'Tariq', 'ItM'),
(9604, 'BCS-7A', 'Th', '4', '', '', ''),
(9605, 'BCS-7A', 'Th', '5', 'Syed Bilal Haider', 'CC-LAB', 'LAB-2'),
(9606, 'BCS-7A', 'Fr', '1', '', '', ''),
(9607, 'BCS-7A', 'Fr', '2', 'Mr. Kashif Jatoi', 'EMaO', 'LT-4'),
(9608, 'BCS-7A', 'Fr', '3', 'Mr. Fayyaz Ali', 'M&ALL', 'LAB-3'),
(9609, 'BCS-7A', 'Fr', '4', '', '', ''),
(9610, 'BCS-7A', 'Fr', '5', 'Mr. Kashif Jatoi', 'EMaOL', 'HW-LAB'),
(9611, 'BCS-7B', 'Mo', '1', '', '', ''),
(9612, 'BCS-7B', 'Mo', '2', '', '', ''),
(9613, 'BCS-7B', 'Mo', '3', 'Syed Bilal Haider', 'CC', 'LT-8'),
(9614, 'BCS-7B', 'Mo', '4', 'KAERB', '', ''),
(9615, 'BCS-7B', 'Mo', '5', '', '', ''),
(9616, 'BCS-7B', 'Tu', '1', 'Mr. Fayyaz Ali', 'M&ALL', 'LAB-5'),
(9617, 'BCS-7B', 'Tu', '2', 'Mr. Kashif Jatoi', 'EMaO', 'LT-7'),
(9618, 'BCS-7B', 'Tu', '3', 'Mr. Salah Uddin', 'MaAL', 'LT-7'),
(9619, 'BCS-7B', 'Tu', '4', '', '', ''),
(9620, 'BCS-7B', 'Tu', '5', 'Syed Bilal Haider', 'CC', 'LT-9'),
(9621, 'BCS-7B', 'We', '1', 'Mr. Salah Uddin', 'MaAL', 'LT-7'),
(9622, 'BCS-7B', 'We', '2', '', '', ''),
(9623, 'BCS-7B', 'We', '3', '', '', ''),
(9624, 'BCS-7B', 'We', '4', '', '', ''),
(9625, 'BCS-7B', 'We', '5', 'Syed Bilal Haider', 'CC-LAB', 'LAB-2'),
(9626, 'BCS-7B', 'Th', '1', '', '', ''),
(9627, 'BCS-7B', 'Th', '2', 'MS. Sanober', 'Tariq', 'ItM'),
(9628, 'BCS-7B', 'Th', '3', 'Mr. Kashif Jatoi', 'EMaO', 'LT-6'),
(9629, 'BCS-7B', 'Th', '4', '', '', ''),
(9630, 'BCS-7B', 'Th', '5', 'Mr. Kashif Jatoi', 'EMaOL', 'HW-LAB'),
(9631, 'BCS-7B', 'Fr', '1', '', '', ''),
(9632, 'BCS-7B', 'Fr', '2', 'MS. Sanober', 'Tariq', 'ItM'),
(9633, 'BCS-7B', 'Fr', '3', '', '', ''),
(9634, 'BCS-7B', 'Fr', '4', '', '', ''),
(9635, 'BCS-7B', 'Fr', '5', '', '', ''),
(9636, 'BCS-8A', 'Mo', '1', '', '', ''),
(9637, 'BCS-8A', 'Mo', '2', '', '', ''),
(9638, 'BCS-8A', 'Mo', '3', '', '', ''),
(9639, 'BCS-8A', 'Mo', '4', 'KAERB', '', ''),
(9640, 'BCS-8A', 'Mo', '5', '', '', ''),
(9641, 'BCS-8A', 'Tu', '1', 'Dr Khalid Awan', 'IS', 'LT-1'),
(9642, 'BCS-8A', 'Tu', '2', '', '', ''),
(9643, 'BCS-8A', 'Tu', '3', 'Dr. Farhan Adil', 'ToCS', 'LT-3'),
(9644, 'BCS-8A', 'Tu', '4', '', '', ''),
(9645, 'BCS-8A', 'Tu', '5', '', '', ''),
(9646, 'BCS-8A', 'We', '1', '', '', ''),
(9647, 'BCS-8A', 'We', '2', '', '', ''),
(9648, 'BCS-8A', 'We', '3', 'Dr. Farhan Adil', 'ToCS', 'LT-2'),
(9649, 'BCS-8A', 'We', '4', '', '', ''),
(9650, 'BCS-8A', 'We', '5', '', '', ''),
(9651, 'BCS-8A', 'Th', '1', '', '', ''),
(9652, 'BCS-8A', 'Th', '2', '', '', ''),
(9653, 'BCS-8A', 'Th', '3', 'Dr Khalid Awan', 'IS', 'LT-1'),
(9654, 'BCS-8A', 'Th', '4', '', '', ''),
(9655, 'BCS-8A', 'Th', '5', '', '', ''),
(9656, 'BCS-8A', 'Fr', '1', '', '', ''),
(9657, 'BCS-8A', 'Fr', '2', '', '', ''),
(9658, 'BCS-8A', 'Fr', '3', 'Mr. Salman', 'Yahya', 'FOM'),
(9659, 'BCS-8A', 'Fr', '4', '', '', ''),
(9660, 'BCS-8A', 'Fr', '5', '', '', ''),
(9661, 'BSE-1A', 'Mo', '1', 'Mr Jameel', 'Hussain (Visiting)', 'FA'),
(9662, 'BSE-1A', 'Mo', '2', '', '', ''),
(9663, 'BSE-1A', 'Mo', '3', 'Dr Abdul Wahid', 'CaCE', 'LT-9'),
(9664, 'BSE-1A', 'Mo', '4', 'KAERB', '', ''),
(9665, 'BSE-1A', 'Mo', '5', '', '', ''),
(9666, 'BSE-1A', 'Tu', '1', '', '', ''),
(9667, 'BSE-1A', 'Tu', '2', 'Mr. Umer Zia', 'AICT', 'LT-9'),
(9668, 'BSE-1A', 'Tu', '3', '', '', ''),
(9669, 'BSE-1A', 'Tu', '4', '', '', ''),
(9670, 'BSE-1A', 'Tu', '5', '', '', ''),
(9671, 'BSE-1A', 'We', '1', 'Mr Jameel', 'Hussain (Visiting)', 'FA'),
(9672, 'BSE-1A', 'We', '2', 'Mr. Umer Zia', 'AICT', 'LT-9'),
(9673, 'BSE-1A', 'We', '3', 'Ms Maryam Bibi', '(Visiting)', 'AICTL Group'),
(9674, 'BSE-1A', 'We', '4', '', '', ''),
(9675, 'BSE-1A', 'We', '5', 'Ms Maryam Bibi', '(Visiting)', 'AICTL Group'),
(9676, 'BSE-1A', 'Th', '1', 'Dr Abdul Wahid', 'CaCE', 'LT-9'),
(9677, 'BSE-1A', 'Th', '2', 'Ms Maryam Bibi', '(Visiting)', 'AICTL Group'),
(9678, 'BSE-1A', 'Th', '3', 'Ms Maryam Bibi', '(Visiting)', 'AICTL Group'),
(9679, 'BSE-1A', 'Th', '4', '', '', ''),
(9680, 'BSE-1A', 'Th', '5', 'Dr. Sadaf', 'Yasmeen', 'Discr'),
(9681, 'BSE-1A', 'Fr', '1', 'Ms. Momina', '(Visiting)', 'FE'),
(9682, 'BSE-1A', 'Fr', '2', '', '', ''),
(9683, 'BSE-1A', 'Fr', '3', 'Dr M Ozair', 'Pre- Calculus-', '1'),
(9684, 'BSE-1A', 'Fr', '4', '', '', ''),
(9685, 'BSE-1A', 'Fr', '5', 'Dr M Ozair', 'Pre- Calculus-', '1'),
(9686, 'BSE-2A', 'Mo', '1', 'Mr. Adil Ehsan', 'pre-calculus-II', 'LT-3'),
(9687, 'BSE-2A', 'Mo', '2', 'Ms Anum Moin', 'PF-LAB-Grou', 'p A'),
(9688, 'BSE-2A', 'Mo', '3', 'Ms Anum Moin', 'PF-LAB-Grou', 'p A'),
(9689, 'BSE-2A', 'Mo', '4', 'KAERB', '', ''),
(9690, 'BSE-2A', 'Mo', '5', '', '', ''),
(9691, 'BSE-2A', 'Tu', '1', 'Mr Qasim Khan', 'Discr', 'LT-4'),
(9692, 'BSE-2A', 'Tu', '2', '', '', ''),
(9693, 'BSE-2A', 'Tu', '3', '', '', ''),
(9694, 'BSE-2A', 'Tu', '4', '', '', ''),
(9695, 'BSE-2A', 'Tu', '5', 'Ms Anum Moin', 'PF', 'LT-3'),
(9696, 'BSE-2A', 'We', '1', 'Dr. Hamid', 'Masood', 'ItB'),
(9697, 'BSE-2A', 'We', '2', '', '', ''),
(9698, 'BSE-2A', 'We', '3', 'Ms Anum Moin', 'PF', 'LT-6'),
(9699, 'BSE-2A', 'We', '4', '', '', ''),
(9700, 'BSE-2A', 'We', '5', '', '', ''),
(9701, 'BSE-2A', 'Th', '1', 'Mr Qasim Khan', 'Discr', 'LT-4'),
(9702, 'BSE-2A', 'Th', '2', 'Mr. Usman Anwar', 'SEC', 'LT-6'),
(9703, 'BSE-2A', 'Th', '3', '', '', ''),
(9704, 'BSE-2A', 'Th', '4', '', '', ''),
(9705, 'BSE-2A', 'Th', '5', 'Dr. Hamid', 'Masood', 'ItB'),
(9706, 'BSE-2A', 'Fr', '1', 'Mr. Adil Ehsan', 'pre-calculus-II', 'LT-2'),
(9707, 'BSE-2A', 'Fr', '2', '', '', ''),
(9708, 'BSE-2A', 'Fr', '3', '', '', ''),
(9709, 'BSE-2A', 'Fr', '4', '', '', ''),
(9710, 'BSE-2A', 'Fr', '5', 'Ms Anum Moin', 'PF-LAB-Grou', 'p B'),
(9711, 'BSE-3A', 'Mo', '1', 'Dr. Ali Imran', 'LA', 'LH-5'),
(9712, 'BSE-3A', 'Mo', '2', '', '', ''),
(9713, 'BSE-3A', 'Mo', '3', 'Dr. Shehzad', 'Faisal', 'OOP'),
(9714, 'BSE-3A', 'Mo', '4', 'KAERB', '', ''),
(9715, 'BSE-3A', 'Mo', '5', 'Dr. Shehzad', 'Faisal', 'OOP-LAB'),
(9716, 'BSE-3A', 'Tu', '1', '', '', ''),
(9717, 'BSE-3A', 'Tu', '2', 'Dr. Muazzam', 'Maqsood', 'SQE'),
(9718, 'BSE-3A', 'Tu', '3', '', '', ''),
(9719, 'BSE-3A', 'Tu', '4', '', '', ''),
(9720, 'BSE-3A', 'Tu', '5', 'Dr. Shehzad', 'Faisal', 'OOP'),
(9721, 'BSE-3A', 'We', '1', 'Dr. Shehzad', 'Faisal', 'OOP-LAB'),
(9722, 'BSE-3A', 'We', '2', 'Dr. Muazzam', 'Maqsood', 'SQE'),
(9723, 'BSE-3A', 'We', '3', '', '', ''),
(9724, 'BSE-3A', 'We', '4', '', '', ''),
(9725, 'BSE-3A', 'We', '5', '', '', ''),
(9726, 'BSE-3A', 'Th', '1', 'Mr. Noor', 'Muhammad', 'CaAG'),
(9727, 'BSE-3A', 'Th', '2', '', '', ''),
(9728, 'BSE-3A', 'Th', '3', '', '', ''),
(9729, 'BSE-3A', 'Th', '4', '', '', ''),
(9730, 'BSE-3A', 'Th', '5', '', '', ''),
(9731, 'BSE-3A', 'Fr', '1', 'Dr. Ali Imran', 'LA', 'LH-5'),
(9732, 'BSE-3A', 'Fr', '2', 'Mr. Noor', 'Muhammad', 'CaAG'),
(9733, 'BSE-3A', 'Fr', '3', '', '', ''),
(9734, 'BSE-3A', 'Fr', '4', '', '', ''),
(9735, 'BSE-3A', 'Fr', '5', '', '', ''),
(9736, 'BSE-4A', 'Mo', '1', 'Mr. Shahzad', 'Rizwan', 'CN'),
(9737, 'BSE-4A', 'Mo', '2', 'Mr. Shahzad', 'Rizwan', 'CNL'),
(9738, 'BSE-4A', 'Mo', '3', '', '', ''),
(9739, 'BSE-4A', 'Mo', '4', 'KAERB', '', ''),
(9740, 'BSE-4A', 'Mo', '5', 'Ms Anum Moin', 'DS-LAB', 'LAB-2'),
(9741, 'BSE-4A', 'Tu', '1', 'Mr. Attaullah', 'SProb', 'LH-5'),
(9742, 'BSE-4A', 'Tu', '2', 'Mr. Shahzad', 'Rizwan', 'CNL'),
(9743, 'BSE-4A', 'Tu', '3', '', '', ''),
(9744, 'BSE-4A', 'Tu', '4', '', '', ''),
(9745, 'BSE-4A', 'Tu', '5', '', '', ''),
(9746, 'BSE-4A', 'We', '1', '', '', ''),
(9747, 'BSE-4A', 'We', '2', 'Mr. Attaullah', 'SProb', 'LH-5'),
(9748, 'BSE-4A', 'We', '3', '', '', ''),
(9749, 'BSE-4A', 'We', '4', '', '', ''),
(9750, 'BSE-4A', 'We', '5', 'Dr. Sadaf', 'Yasmeen', 'DS'),
(9751, 'BSE-4A', 'Th', '1', '', '', ''),
(9752, 'BSE-4A', 'Th', '2', 'Mr. Shahzad', 'Rizwan', 'CN'),
(9753, 'BSE-4A', 'Th', '3', 'Mr. Fawad Khan', 'SDAL', 'LAB-3'),
(9754, 'BSE-4A', 'Th', '4', '', '', ''),
(9755, 'BSE-4A', 'Th', '5', '', '', ''),
(9756, 'BSE-4A', 'Fr', '1', 'Ms Anum Moin', 'DS-LAB', 'LAB-3'),
(9757, 'BSE-4A', 'Fr', '2', '', '', ''),
(9758, 'BSE-4A', 'Fr', '3', 'Mr. Fawad Khan', 'SDAL', 'LAB-1'),
(9759, 'BSE-4A', 'Fr', '4', '', '', ''),
(9760, 'BSE-4A', 'Fr', '5', 'Dr. Mumtaz', '(Visiting)', 'CSKIL'),
(9761, 'SProb AI-LAB AI-LAB', 'Mo', '1', '', '', ''),
(9762, 'SProb AI-LAB AI-LAB', 'Mo', '2', '', '', ''),
(9763, 'SProb AI-LAB AI-LAB', 'Mo', '3', '', '', ''),
(9764, 'SProb AI-LAB AI-LAB', 'Mo', '4', 'KAERB', '', ''),
(9765, 'SProb AI-LAB AI-LAB', 'Mo', '5', '', '', ''),
(9766, 'SProb AI-LAB AI-LAB', 'Tu', '1', '', '', ''),
(9767, 'SProb AI-LAB AI-LAB', 'Tu', '2', 'Mr. Waqas', 'Ahmad', 'VP'),
(9768, 'SProb AI-LAB AI-LAB', 'Tu', '3', 'Dr. Muazzam', 'Maqsood', 'SQE'),
(9769, 'SProb AI-LAB AI-LAB', 'Tu', '4', '', '', ''),
(9770, 'SProb AI-LAB AI-LAB', 'Tu', '5', 'Mr. Fawad Khan', 'OOSE', 'LT-7'),
(9771, 'SProb AI-LAB AI-LAB', 'We', '1', 'Mr Kamran Ali', 'VPL', 'LAB-4'),
(9772, 'SProb AI-LAB AI-LAB', 'We', '2', 'Mr. Waqas', 'Ahmad', 'VP'),
(9773, 'SProb AI-LAB AI-LAB', 'We', '3', 'Dr. Muazzam', 'Maqsood', 'SQE'),
(9774, 'SProb AI-LAB AI-LAB', 'We', '4', '', '', ''),
(9775, 'SProb AI-LAB AI-LAB', 'We', '5', 'Mr. Fawad Khan', 'OOSE', 'LT-6'),
(9776, 'SProb AI-LAB AI-LAB', 'Th', '1', '', '', ''),
(9777, 'SProb AI-LAB AI-LAB', 'Th', '2', 'Mr Kamran Ali', 'VPL', 'LAB-1'),
(9778, 'SProb AI-LAB AI-LAB', 'Th', '3', 'Mr Tahir Ahmed', 'AI', 'LT-7'),
(9779, 'SProb AI-LAB AI-LAB', 'Th', '4', '', '', ''),
(9780, 'SProb AI-LAB AI-LAB', 'Th', '5', 'Mr. Fawad Khan', 'OOSEL', 'LAB-4'),
(9781, 'SProb AI-LAB AI-LAB', 'Fr', '1', '', '', ''),
(9782, 'SProb AI-LAB AI-LAB', 'Fr', '2', 'Mr. Attaullah', 'SProb', 'CR 8'),
(9783, 'SProb AI-LAB AI-LAB', 'Fr', '3', '', '', ''),
(9784, 'SProb AI-LAB AI-LAB', 'Fr', '4', '', '', ''),
(9785, 'SProb AI-LAB AI-LAB', 'Fr', '5', 'Ms Maryam', 'Bukhari(Visiting)', 'AI-LAB'),
(9786, 'BSE-6A', 'Mo', '1', 'Ms. Nazish Malik', 'FA', 'CR 8'),
(9787, 'BSE-6A', 'Mo', '2', 'Mr Muhammad', 'Kamran', 'MAD'),
(9788, 'BSE-6A', 'Mo', '3', '', '', ''),
(9789, 'BSE-6A', 'Mo', '4', 'KAERB', '', ''),
(9790, 'BSE-6A', 'Mo', '5', '', '', ''),
(9791, 'BSE-6A', 'Tu', '1', 'Dr. Shehzad', 'Faisal', 'ItDS'),
(9792, 'BSE-6A', 'Tu', '2', '', '', ''),
(9793, 'BSE-6A', 'Tu', '3', 'Mr Qasim Khan', 'CV', 'LT-2'),
(9794, 'BSE-6A', 'Tu', '4', '', '', ''),
(9795, 'BSE-6A', 'Tu', '5', 'Ms. Sadia Rubab', 'ST', 'LT-5'),
(9796, 'BSE-6A', 'We', '1', '', '', ''),
(9797, 'BSE-6A', 'We', '2', 'Ms. Sadia Rubab', 'ST', 'LT-5'),
(9798, 'BSE-6A', 'We', '3', '', '', ''),
(9799, 'BSE-6A', 'We', '4', '', '', ''),
(9800, 'BSE-6A', 'We', '5', '', '', ''),
(9801, 'BSE-6A', 'Th', '1', 'Mr Muhammad', 'Kamran', 'MAD'),
(9802, 'BSE-6A', 'Th', '2', 'Ms. Nazish Malik', 'FA', 'LH-5'),
(9803, 'BSE-6A', 'Th', '3', 'Mr Qasim Khan', 'CV', 'LT-5'),
(9804, 'BSE-6A', 'Th', '4', '', '', ''),
(9805, 'BSE-6A', 'Th', '5', '', '', ''),
(9806, 'BSE-6A', 'Fr', '1', 'Mr. Adil Hassan', '(Visiting)', 'STL'),
(9807, 'BSE-6A', 'Fr', '2', 'Mr. Adil Hassan', '(Visiting)', 'STL'),
(9808, 'BSE-6A', 'Fr', '3', '', '', ''),
(9809, 'BSE-6A', 'Fr', '4', '', '', ''),
(9810, 'BSE-6A', 'Fr', '5', 'Mr Muhammad', 'Kamran', 'MADL'),
(9811, 'BSE-7A', 'Mo', '1', 'Mr Kamran Ali', 'DW&DML', 'LAB-1'),
(9812, 'BSE-7A', 'Mo', '2', 'Mr Kamran Ali', 'DW&DML', 'LAB-1'),
(9813, 'BSE-7A', 'Mo', '3', 'Dr. Farman Ali', 'Khan', 'HCI'),
(9814, 'BSE-7A', 'Mo', '4', 'KAERB', '', ''),
(9815, 'BSE-7A', 'Mo', '5', 'Dr Yaser Ali', 'Shah', 'SPML'),
(9816, 'BSE-7A', 'Tu', '1', '', '', ''),
(9817, 'BSE-7A', 'Tu', '2', 'Dr. Farhan Adil', 'ToCS', 'LT-6'),
(9818, 'BSE-7A', 'Tu', '3', 'Mr. Waqas', 'Ahmad', 'DW'),
(9819, 'BSE-7A', 'Tu', '4', '', '', ''),
(9820, 'BSE-7A', 'Tu', '5', '', '', ''),
(9821, 'BSE-7A', 'We', '1', '', '', ''),
(9822, 'BSE-7A', 'We', '2', 'Dr. Farhan Adil', 'ToCS', 'LT-6'),
(9823, 'BSE-7A', 'We', '3', 'Mr. Waqas', 'Ahmad', 'DW'),
(9824, 'BSE-7A', 'We', '4', '', '', ''),
(9825, 'BSE-7A', 'We', '5', 'Dr Yaser Ali', 'Shah', 'Spm'),
(9826, 'BSE-7A', 'Th', '1', '', '', ''),
(9827, 'BSE-7A', 'Th', '2', '', '', ''),
(9828, 'BSE-7A', 'Th', '3', 'Dr. Farman Ali', 'Khan', 'HCI'),
(9829, 'BSE-7A', 'Th', '4', '', '', ''),
(9830, 'BSE-7A', 'Th', '5', '', '', ''),
(9831, 'BSE-7A', 'Fr', '1', 'Mehreen Wahab', 'HCI_Lab', 'LAB-4'),
(9832, 'BSE-7A', 'Fr', '2', 'Mehreen Wahab', 'HCI_Lab', 'LAB-4'),
(9833, 'BSE-7A', 'Fr', '3', '', '', ''),
(9834, 'BSE-7A', 'Fr', '4', '', '', ''),
(9835, 'BSE-7A', 'Fr', '5', '', '', ''),
(9836, 'BSE-8A', 'Mo', '1', '', '', ''),
(9837, 'BSE-8A', 'Mo', '2', '', '', ''),
(9838, 'BSE-8A', 'Mo', '3', 'Dr Farooq Ahmed', 'Shah', 'NC'),
(9839, 'BSE-8A', 'Mo', '4', 'KAERB', '', ''),
(9840, 'BSE-8A', 'Mo', '5', '', '', ''),
(9841, 'BSE-8A', 'Tu', '1', '', '', ''),
(9842, 'BSE-8A', 'Tu', '2', '', '', ''),
(9843, 'BSE-8A', 'Tu', '3', '', '', ''),
(9844, 'BSE-8A', 'Tu', '4', '', '', ''),
(9845, 'BSE-8A', 'Tu', '5', 'Dr Farooq Ahmed', 'Shah', 'NC'),
(9846, 'BSE-8A', 'We', '1', 'Mr. Imran Bashir', 'ItS', 'EE Hall'),
(9847, 'BSE-8A', 'We', '2', '', '', ''),
(9848, 'BSE-8A', 'We', '3', '', '', ''),
(9849, 'BSE-8A', 'We', '4', '', '', ''),
(9850, 'BSE-8A', 'We', '5', '', '', ''),
(9851, 'BSE-8A', 'Th', '1', '', '', ''),
(9852, 'BSE-8A', 'Th', '2', '', '', ''),
(9853, 'BSE-8A', 'Th', '3', '', '', ''),
(9854, 'BSE-8A', 'Th', '4', '', '', ''),
(9855, 'BSE-8A', 'Th', '5', 'Mr. Salman', 'Yahya', 'MOIaTP'),
(9856, 'BSE-8A', 'Fr', '1', '', '', ''),
(9857, 'BSE-8A', 'Fr', '2', 'Mr. Imran Bashir', 'ItS', 'EE Hall'),
(9858, 'BSE-8A', 'Fr', '3', '', '', ''),
(9859, 'BSE-8A', 'Fr', '4', '', '', ''),
(9860, 'BSE-8A', 'Fr', '5', '', '', ''),
(9861, 'BSE-8A', 'Mo', '1', '', '', ''),
(9862, 'BSE-8A', 'Mo', '2', 'Mr. Imran Bashir', 'CaCE', 'LT-9'),
(9863, 'BSE-8A', 'Mo', '3', '', '', ''),
(9864, 'BSE-8A', 'Mo', '4', 'KAERB', '', ''),
(9865, 'BSE-8A', 'Mo', '5', 'Ms. Momina', '(Visiting)', 'FE'),
(9866, 'BSE-8A', 'Tu', '1', 'Mr. Bilawal', '(Visiting)', 'FA'),
(9867, 'BSE-8A', 'Tu', '2', '', '', ''),
(9868, 'BSE-8A', 'Tu', '3', 'Dr. Sadaf', 'Yasmeen', 'Discr'),
(9869, 'BSE-8A', 'Tu', '4', '', '', ''),
(9870, 'BSE-8A', 'Tu', '5', 'Mr Irshad Ullah', 'AICTL Group', 'A'),
(9871, 'BSE-8A', 'We', '1', '', '', ''),
(9872, 'BSE-8A', 'We', '2', '', '', ''),
(9873, 'BSE-8A', 'We', '3', 'Mr. Umer Zia', 'AICT', 'LT-8'),
(9874, 'BSE-8A', 'We', '4', '', '', ''),
(9875, 'BSE-8A', 'We', '5', 'Mr Irshad Ullah', 'AICTL Group', 'B'),
(9876, 'BSE-8A', 'Th', '1', '', '', ''),
(9877, 'BSE-8A', 'Th', '2', 'Dr. Sadaf', 'Yasmeen', 'Discr'),
(9878, 'BSE-8A', 'Th', '3', 'Mr. Umer Zia', 'AICT', 'LT-8'),
(9879, 'BSE-8A', 'Th', '4', '', '', ''),
(9880, 'BSE-8A', 'Th', '5', '', '', ''),
(9881, 'BSE-8A', 'Fr', '1', 'Mr. Bilawal', '(Visiting)', 'FA'),
(9882, 'BSE-8A', 'Fr', '2', 'Ms. Momina', '(Visiting)', 'FE'),
(9883, 'BSE-8A', 'Fr', '3', 'Dr M Ozair', 'Pre- Calculus-', '1'),
(9884, 'BSE-8A', 'Fr', '4', '', '', ''),
(9885, 'BSE-8A', 'Fr', '5', 'Dr M Ozair', 'Pre- Calculus-', '1'),
(9886, 'AI-3A', 'Mo', '1', '', '', ''),
(9887, 'AI-3A', 'Mo', '2', 'Ms. Asklana', '(Visiting)', 'CSKIL'),
(9888, 'AI-3A', 'Mo', '3', 'Dr. Maimoona', 'Rafiq', 'CaAG'),
(9889, 'AI-3A', 'Mo', '4', 'KAERB', '', ''),
(9890, 'AI-3A', 'Mo', '5', 'Ms. Sadia Rubab', 'DS', 'LT-6'),
(9891, 'AI-3A', 'Tu', '1', 'Ms. Sadia Rubab', 'DS-LAB', 'LAB-2'),
(9892, 'AI-3A', 'Tu', '2', 'Ms. Sadia Rubab', 'DS-LAB', 'LAB-2'),
(9893, 'AI-3A', 'Tu', '3', 'Ms Farwida', 'Javed', 'DLD'),
(9894, 'AI-3A', 'Tu', '4', '', '', ''),
(9895, 'AI-3A', 'Tu', '5', '', '', ''),
(9896, 'AI-3A', 'We', '1', 'Ms. Asklana', '(Visiting)', 'CSKIL'),
(9897, 'AI-3A', 'We', '2', 'Mr. Abdul Ahad', 'DLD-LAB', 'HW-LAB'),
(9898, 'AI-3A', 'We', '3', 'Mr. Abdul Ahad', 'DLD-LAB', 'HW-LAB'),
(9899, 'AI-3A', 'We', '4', '', '', ''),
(9900, 'AI-3A', 'We', '5', 'Mr Tahir Ahmed', 'PfA', 'LT-3'),
(9901, 'AI-3A', 'Th', '1', 'Dr. Maimoona', 'Rafiq', 'CaAG'),
(9902, 'AI-3A', 'Th', '2', 'Ms Farwida', 'Javed', 'DLD'),
(9903, 'AI-3A', 'Th', '3', 'Ms. Sadia Rubab', 'DS', 'LAB-1'),
(9904, 'AI-3A', 'Th', '4', '', '', ''),
(9905, 'AI-3A', 'Th', '5', '', '', ''),
(9906, 'AI-3A', 'Fr', '1', 'Mr Tahir Ahmed', 'PfAL', 'LAB-2'),
(9907, 'AI-3A', 'Fr', '2', 'Mr Tahir Ahmed', 'PfAL', 'LAB-2'),
(9908, 'AI-3A', 'Fr', '3', '', '', ''),
(9909, 'AI-3A', 'Fr', '4', '', '', ''),
(9910, 'AI-3A', 'Fr', '5', '', '', ''),
(9911, 'AI-4A', 'Mo', '1', '', '', ''),
(9912, 'AI-4A', 'Mo', '2', '', '', ''),
(9913, 'AI-4A', 'Mo', '3', 'Dr. M. Sulaiman', 'LA', 'LT-4'),
(9914, 'AI-4A', 'Mo', '4', 'KAERB', '', ''),
(9915, 'AI-4A', 'Mo', '5', '', '', ''),
(9916, 'AI-4A', 'Tu', '1', 'Ms Fouzia', 'Jabeen', 'KRaR'),
(9917, 'AI-4A', 'Tu', '2', '', '', ''),
(9918, 'AI-4A', 'Tu', '3', 'Mr Waseem Khan', 'DBS', 'LT-5'),
(9919, 'AI-4A', 'Tu', '4', '', '', ''),
(9920, 'AI-4A', 'Tu', '5', 'Dr. Saleem Khan', 'MLF', 'LT-1'),
(9921, 'AI-4A', 'We', '1', '', '', ''),
(9922, 'AI-4A', 'We', '2', 'Mr Waseem Khan', 'DBS-LAB', 'LAB-1'),
(9923, 'AI-4A', 'We', '3', 'Mr Waseem Khan', 'DBS-LAB', 'LAB-1'),
(9924, 'AI-4A', 'We', '4', '', '', ''),
(9925, 'AI-4A', 'We', '5', 'Dr. M. Sulaiman', 'LA', 'LH-5'),
(9926, 'AI-4A', 'Th', '1', 'Ms Fouzia', 'Jabeen', 'KRaR'),
(9927, 'AI-4A', 'Th', '2', 'Mr Waseem Khan', 'DBS', 'LT-5'),
(9928, 'AI-4A', 'Th', '3', '', '', ''),
(9929, 'AI-4A', 'Th', '4', '', '', ''),
(9930, 'AI-4A', 'Th', '5', 'Dr. Saleem Khan', 'ML', 'LAB-5'),
(9931, 'AI-4A', 'Fr', '1', '', '', ''),
(9932, 'AI-4A', 'Fr', '2', 'Dr. Saleem Khan', 'MLF', 'LT-1'),
(9933, 'AI-4A', 'Fr', '3', '', '', ''),
(9934, 'AI-4A', 'Fr', '4', '', '', ''),
(9935, 'AI-4A', 'Fr', '5', '', '', ''),
(9936, 'AI-5A', 'Mo', '1', 'Ms Fouzia', 'Jabeen', 'KRaR'),
(9937, 'AI-5A', 'Mo', '2', 'Dr. Sardaraz', 'Khan', 'DAA'),
(9938, 'AI-5A', 'Mo', '3', '', '', ''),
(9939, 'AI-5A', 'Mo', '4', 'KAERB', '', ''),
(9940, 'AI-5A', 'Mo', '5', 'Ms. Sadia Ejaz', 'OSCL', 'LAB-5'),
(9941, 'AI-5A', 'Tu', '1', 'Mr. Salah Uddin', 'M&ALL', 'LAB-4'),
(9942, 'AI-5A', 'Tu', '2', 'Mr. Salah Uddin', 'M&ALL', 'LAB-4'),
(9943, 'AI-5A', 'Tu', '3', '', '', ''),
(9944, 'AI-5A', 'Tu', '4', '', '', ''),
(9945, 'AI-5A', 'Tu', '5', 'Dr. Muhammad', 'Sharif', 'DL'),
(9946, 'AI-5A', 'We', '1', 'Mr. Attaullah', 'SProb', 'CR 8'),
(9947, 'AI-5A', 'We', '2', 'Ms Fouzia', 'Jabeen', 'KRaR'),
(9948, 'AI-5A', 'We', '3', '', '', ''),
(9949, 'AI-5A', 'We', '4', '', '', ''),
(9950, 'AI-5A', 'We', '5', 'Mr. Salah Uddin', 'MaAL', 'LT-7'),
(9951, 'AI-5A', 'Th', '1', 'Dr. Sardaraz', 'Khan', 'DAA'),
(9952, 'AI-5A', 'Th', '2', '', '', ''),
(9953, 'AI-5A', 'Th', '3', 'Dr. Muhammad', 'Sharif', 'DL'),
(9954, 'AI-5A', 'Th', '4', '', '', ''),
(9955, 'AI-5A', 'Th', '5', 'Mr. Salah Uddin', 'MaAL', 'LT-7'),
(9956, 'AI-5A', 'Fr', '1', 'Mr. Attaullah', 'SProb', 'CR 8'),
(9957, 'AI-5A', 'Fr', '2', '', '', ''),
(9958, 'AI-5A', 'Fr', '3', 'Ms. Sadia Ejaz', 'OSC', 'LT-2'),
(9959, 'AI-5A', 'Fr', '4', '', '', ''),
(9960, 'AI-5A', 'Fr', '5', '', '', '');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `phone` varchar(40) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `user_type` enum('student','faculty','head') NOT NULL,
  `registration_id` varchar(100) DEFAULT NULL,
  `department` varchar(50) DEFAULT NULL,
  `Semester` varchar(10) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `phone`, `email`, `password`, `user_type`, `registration_id`, `department`, `Semester`, `created_at`) VALUES
(12, 'Sikandar Khan', '', 'SP22-BSE-041@cuiatk.edu.pk', '$2y$10$mg7EKkymjEfoUkxKuUFojegWJAPVb.qNe13./NiHQ54YpqG31NjAO', 'student', 'SP22-BSE-041', 'CS', NULL, '2025-05-01 06:35:07'),
(13, 'Sufyan', '', 'FA22-BSE-045@cuiatk.edu.pk', '$2y$10$FX9ycWhpPec6EVDKJ70kP.fzwfrwvvmhe9C0YmKIzz3dXRHpWSHBi', 'student', 'FA22-BSE-045', 'CS', NULL, '2025-05-01 06:38:25'),
(14, 'farhan', '', 'farhan.aadil@cuiatk.edu.pk', '$2y$10$ndwlF.gMXvZXrNzQiJypvuPxZJbvdhBpMKEb6oj6RPELtJ98kgynO', 'faculty', 'CS-005', 'cs', NULL, '2025-05-01 06:40:07'),
(15, 'faculty test', '', 'SP25-BCS-001@cuiatk.edu.pk', '$2y$10$B4f8RA/bw3FRm3FqIzXZc.5Krt.cy5U.ef2l2m4LqM6B1VUBRE8SO', 'faculty', 'CS-020', 'cs', NULL, '2025-05-01 07:38:07'),
(17, 'muhammad sufyan', '', 'SP25-BSs-001@cuiatk.edu.pk', '$2y$10$Vuc0fwEitAp.nzYZbO55GuqJ/7HzwBGSv0N.YQ.Mq/ztdjLuWhEhC', 'student', 'SP25-BSs-001', 'EE', 'BSs-2', '2025-05-01 07:43:47'),
(18, 'mOLI', '', 'SP22-BSE-044@cuiatk.edu.pk', '$2y$10$YruoXEY7eSL1Fs5uxewq5O2pV9HjQs8exZgr71ml96Mo8kMuGv.8W', 'student', 'SP22-BSE-044', 'CS', 'BSE-7', '2025-05-01 07:45:09'),
(19, 'HEAD', '', 'admin@cuiatk.edu.pk', '$2y$10$qxv1ybc1.n.tV7Zf6NjJze2C5890OpfMIDu5lr.q50X2DUiiTpOye', 'head', 'CS-032', 'CS', NULL, '2025-05-01 10:03:53'),
(20, 'Waqas Ahmad', '', 'Waqas.ahmad@cuiatk.edu.pk', '$2y$10$r2t5dB16ABEawdFcoAqaue1sesHVd4i3jwvSC4CYx8CZTpCc4tDOW', 'faculty', 'CS-030', 'CS', NULL, '2025-05-08 06:19:50'),
(21, 'mani', '', 'SP25-BSE-021@cuiatk.edu.pk', '$2y$10$3yW23B8NGsfZ8BRPtx2Eg.3Qf7dO5Ytaws/IN4CJZLOrgNAQAu7l2', 'faculty', 'CS-024', 'CS', NULL, '2025-08-10 09:06:07'),
(22, 'abcd', '', 'FA34-BSE-002@cuiatk.edu.pk', '$2y$10$pzmDuTV98NHnv6isWr3bzeF55t1RRdcXAXmQIvABCd/2jY4zJzvyK', 'student', 'FA34-BSE-002', 'CS', 'BSE-7', '2025-08-10 09:07:21'),
(23, 'aabb', '', 'SP25-BCS-010@cuiatk.edu.pk', '$2y$10$xJHFsRzExaG0HQtr5W/9HOoUfqbnD1MlPQuXTz39cTY0PGDUK5fda', 'faculty', 'CS-027', 'CS', NULL, '2025-08-10 09:15:57'),
(24, 'bhg', '', 'SP25-BCS-098@cuiatk.edu.pk', '$2y$10$fBVZ5ACP8UWWCKslgfvQ/uNqAWplzr5UJWSaqmujJdeEs6OAOnlZS', 'student', 'SP25-BCS-098', 'CS', 'BCS-4', '2025-08-11 15:46:43'),
(25, 'hk', '', 'FA23-BBA-001@cuiatk.edu.pk', '$2y$10$M/odEkGTMb2X28nzozwD3u7pS/XVMhgFkP/XD.5IkdKFxZQrWisxm', 'student', 'FA23-BBA-001', 'Management Sciences', 'BBA-2', '2025-08-20 12:19:07'),
(26, 'muhammad sufyan', '', 'SP22-BSE-045@cuiatk.edu.pk', '$2y$10$vUKPCxOOa2kflC2krSruGeXdleJZoIgE7AVJTHz8di7vwRmJ8n0oW', 'student', 'SP22-BSE-045', 'CS', 'BSE-8', '2025-09-14 16:06:52'),
(27, 'Haroon', '', 'SP22-BSE-025@cuiatk.edu.pk', '$2y$10$5ydbUJqeU173Vq3M45ehTuu.oK/VQZcgy9U45OX5u57Etl7ulQYJi', 'student', 'SP22-BSE-025', 'CS', 'BSE-8', '2025-09-17 04:12:28');

-- --------------------------------------------------------

--
-- Table structure for table `user_online_status`
--

CREATE TABLE `user_online_status` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `is_online` tinyint(1) DEFAULT 0,
  `last_seen` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_online_status`
--

INSERT INTO `user_online_status` (`id`, `user_id`, `is_online`, `last_seen`) VALUES
(1, 15, 0, '2025-09-17 11:08:44'),
(4, 12, 0, '2025-09-17 12:49:50'),
(13, 19, 0, '2025-09-17 12:52:54'),
(20, 25, 0, '2025-09-14 20:06:43'),
(95, 27, 1, '2025-09-17 09:16:01');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `conversations`
--
ALTER TABLE `conversations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_conversation` (`user1_id`,`user2_id`),
  ADD KEY `user1_id` (`user1_id`),
  ADD KEY `user2_id` (`user2_id`),
  ADD KEY `last_message_time` (`last_message_time`),
  ADD KEY `conversations_ibfk_3` (`last_message_id`),
  ADD KEY `idx_conversations_last_message` (`last_message_time`);

--
-- Indexes for table `exam_schedule`
--
ALTER TABLE `exam_schedule`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `facultynews`
--
ALTER TABLE `facultynews`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `login_otp`
--
ALTER TABLE `login_otp`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_otp_code` (`otp_code`),
  ADD KEY `idx_expires_at` (`expires_at`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`),
  ADD KEY `timestamp` (`timestamp`),
  ADD KEY `status` (`status`),
  ADD KEY `idx_messages_conversation` (`sender_id`,`receiver_id`,`timestamp`),
  ADD KEY `idx_messages_unread` (`receiver_id`,`status`,`timestamp`);

--
-- Indexes for table `news`
--
ALTER TABLE `news`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `fk_notifications_user` (`user_id`);

--
-- Indexes for table `password_change_requests`
--
ALTER TABLE `password_change_requests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `timetable`
--
ALTER TABLE `timetable`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `registration_id` (`registration_id`);

--
-- Indexes for table `user_online_status`
--
ALTER TABLE `user_online_status`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `conversations`
--
ALTER TABLE `conversations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT for table `exam_schedule`
--
ALTER TABLE `exam_schedule`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `facultynews`
--
ALTER TABLE `facultynews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `login_otp`
--
ALTER TABLE `login_otp`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `news`
--
ALTER TABLE `news`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `password_change_requests`
--
ALTER TABLE `password_change_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `timetable`
--
ALTER TABLE `timetable`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9961;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `user_online_status`
--
ALTER TABLE `user_online_status`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=115;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `conversations`
--
ALTER TABLE `conversations`
  ADD CONSTRAINT `conversations_ibfk_1` FOREIGN KEY (`user1_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `conversations_ibfk_2` FOREIGN KEY (`user2_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `conversations_ibfk_3` FOREIGN KEY (`last_message_id`) REFERENCES `messages` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `user_online_status`
--
ALTER TABLE `user_online_status`
  ADD CONSTRAINT `user_online_status_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
