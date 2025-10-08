-- Timetable Module Database Schema
-- This file contains the SQL schema for the timetable management system

-- Create timetable table for storing class schedules
CREATE TABLE IF NOT EXISTS `timetable` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `class_name` varchar(100) NOT NULL,
  `day` varchar(10) NOT NULL,
  `time_slot` varchar(10) NOT NULL,
  `course` varchar(100) DEFAULT NULL,
  `faculty_id` int(11) DEFAULT NULL,
  `room_name` varchar(50) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `class_name` (`class_name`),
  KEY `faculty_id` (`faculty_id`),
  KEY `day_time` (`day`, `time_slot`),
  CONSTRAINT `timetable_ibfk_1` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Create room_schedule table for storing room availability
CREATE TABLE IF NOT EXISTS `room_schedule` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `room_name` varchar(50) NOT NULL,
  `day_of_week` varchar(10) NOT NULL,
  `slot_number` int(2) NOT NULL,
  `class_name` varchar(100) DEFAULT NULL,
  `subject` varchar(100) DEFAULT NULL,
  `teacher` varchar(100) DEFAULT NULL,
  `is_allocated` boolean DEFAULT FALSE,
  `allocated_by` int(11) DEFAULT NULL,
  `allocated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `room_name` (`room_name`),
  KEY `day_slot` (`day_of_week`, `slot_number`),
  KEY `allocated_by` (`allocated_by`),
  CONSTRAINT `room_schedule_ibfk_1` FOREIGN KEY (`allocated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Create room_timetables table for storing uploaded PDF files
CREATE TABLE IF NOT EXISTS `room_timetables` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `uploaded_by` int(11) NOT NULL,
  `uploaded_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `file_size` bigint DEFAULT NULL,
  `is_processed` boolean DEFAULT FALSE,
  PRIMARY KEY (`id`),
  KEY `uploaded_by` (`uploaded_by`),
  CONSTRAINT `room_timetables_ibfk_1` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Create class_allocations table for tracking room bookings
CREATE TABLE IF NOT EXISTS `class_allocations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `faculty_id` int(11) NOT NULL,
  `class_name` varchar(100) NOT NULL,
  `course_name` varchar(100) NOT NULL,
  `room_name` varchar(50) NOT NULL,
  `day_of_week` varchar(10) NOT NULL,
  `slot_number` int(2) NOT NULL,
  `allocation_date` date NOT NULL,
  `status` enum('pending','approved','rejected','completed') DEFAULT 'pending',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `faculty_id` (`faculty_id`),
  KEY `approved_by` (`approved_by`),
  KEY `room_day_slot` (`room_name`, `day_of_week`, `slot_number`),
  CONSTRAINT `class_allocations_ibfk_1` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_allocations_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Create room_allocation_log table for tracking room allocation changes
CREATE TABLE IF NOT EXISTS `room_allocation_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `room_name` varchar(50) NOT NULL,
  `day_of_week` varchar(10) NOT NULL,
  `slot_number` int(2) NOT NULL,
  `faculty_id` int(11) DEFAULT NULL,
  `class_name` varchar(100) DEFAULT NULL,
  `course_name` varchar(100) DEFAULT NULL,
  `action` enum('BOOKED','APPROVED','REJECTED','CANCELLED') NOT NULL,
  `timestamp` timestamp DEFAULT CURRENT_TIMESTAMP,
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `room_day_slot` (`room_name`, `day_of_week`, `slot_number`),
  KEY `faculty_id` (`faculty_id`),
  KEY `timestamp` (`timestamp`),
  CONSTRAINT `room_allocation_log_ibfk_1` FOREIGN KEY (`faculty_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Create indexes for better performance
CREATE INDEX idx_timetable_class_day ON timetable (class_name, day);
CREATE INDEX idx_room_schedule_availability ON room_schedule (room_name, day_of_week, slot_number, is_allocated);
CREATE INDEX idx_class_allocations_status ON class_allocations (status, allocation_date);
CREATE INDEX idx_room_allocation_log_tracking ON room_allocation_log (room_name, day_of_week, slot_number, timestamp);

-- Insert sample timetable data
INSERT INTO `timetable` (`class_name`, `day`, `time_slot`, `course`, `faculty_id`, `room_name`) VALUES
('BSE-7', 'Mo', '1', 'Data Structures', 14, 'CS-101'),
('BSE-7', 'Mo', '2', 'Database Systems', 15, 'CS-102'),
('BSE-7', 'Tu', '1', 'Software Engineering', 14, 'CS-103'),
('BSE-7', 'Tu', '2', '', NULL, NULL),
('BSE-7', 'We', '1', '', NULL, NULL),
('BSE-7', 'We', '2', 'Web Development', 15, 'CS-104'),
('BSE-7', 'Th', '1', 'Operating Systems', 14, 'CS-105'),
('BSE-7', 'Th', '2', '', NULL, NULL),
('BSE-7', 'Fr', '1', '', NULL, NULL),
('BSE-7', 'Fr', '2', 'Computer Networks', 15, 'CS-106');

-- Insert sample room schedule data
INSERT INTO `room_schedule` (`room_name`, `day_of_week`, `slot_number`, `class_name`, `subject`, `teacher`, `is_allocated`) VALUES
('CS-101', 'Monday', 1, 'BSE-7', 'Data Structures', 'farhan', TRUE),
('CS-102', 'Monday', 2, 'BSE-7', 'Database Systems', 'unknown', TRUE),
('CS-103', 'Tuesday', 1, 'BSE-7', 'Software Engineering', 'farhan', TRUE),
('CS-104', 'Wednesday', 2, 'BSE-7', 'Web Development', 'unknown', TRUE),
('CS-105', 'Thursday', 1, 'BSE-7', 'Operating Systems', 'farhan', TRUE),
('CS-106', 'Friday', 2, 'BSE-7', 'Computer Networks', 'unknown', TRUE),
('CS-107', 'Monday', 1, NULL, NULL, NULL, FALSE),
('CS-107', 'Monday', 2, NULL, NULL, NULL, FALSE),
('CS-108', 'Tuesday', 1, NULL, NULL, NULL, FALSE),
('CS-108', 'Tuesday', 2, NULL, NULL, NULL, FALSE),
('LAB-101', 'Monday', 1, NULL, NULL, NULL, FALSE),
('LAB-101', 'Monday', 2, NULL, NULL, NULL, FALSE),
('LAB-102', 'Tuesday', 1, NULL, NULL, NULL, FALSE),
('LAB-102', 'Tuesday', 2, NULL, NULL, NULL, FALSE);
