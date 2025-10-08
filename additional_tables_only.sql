-- Additional Tables for Timetable Module
-- You already have the 'timetable' table, so only add these 4 new tables

-- 1. Create room_schedule table for storing room availability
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

-- 2. Create room_timetables table for storing uploaded PDF files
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

-- 3. Create class_allocations table for tracking room bookings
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

-- 4. Create room_allocation_log table for tracking room allocation changes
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
CREATE INDEX idx_room_schedule_availability ON room_schedule (room_name, day_of_week, slot_number, is_allocated);
CREATE INDEX idx_class_allocations_status ON class_allocations (status, allocation_date);
CREATE INDEX idx_room_allocation_log_tracking ON room_allocation_log (room_name, day_of_week, slot_number, timestamp);

-- Insert sample room schedule data (optional - you can skip this if you want to start fresh)
INSERT INTO `room_schedule` (`room_name`, `day_of_week`, `slot_number`, `class_name`, `subject`, `teacher`, `is_allocated`) VALUES
('CS-101', 'Monday', 1, NULL, NULL, NULL, FALSE),
('CS-101', 'Monday', 2, NULL, NULL, NULL, FALSE),
('CS-101', 'Tuesday', 1, NULL, NULL, NULL, FALSE),
('CS-101', 'Tuesday', 2, NULL, NULL, NULL, FALSE),
('CS-101', 'Wednesday', 1, NULL, NULL, NULL, FALSE),
('CS-101', 'Wednesday', 2, NULL, NULL, NULL, FALSE),
('CS-101', 'Thursday', 1, NULL, NULL, NULL, FALSE),
('CS-101', 'Thursday', 2, NULL, NULL, NULL, FALSE),
('CS-101', 'Friday', 1, NULL, NULL, NULL, FALSE),
('CS-101', 'Friday', 2, NULL, NULL, NULL, FALSE),
('CS-102', 'Monday', 1, NULL, NULL, NULL, FALSE),
('CS-102', 'Monday', 2, NULL, NULL, NULL, FALSE),
('CS-102', 'Tuesday', 1, NULL, NULL, NULL, FALSE),
('CS-102', 'Tuesday', 2, NULL, NULL, NULL, FALSE),
('CS-102', 'Wednesday', 1, NULL, NULL, NULL, FALSE),
('CS-102', 'Wednesday', 2, NULL, NULL, NULL, FALSE),
('CS-102', 'Thursday', 1, NULL, NULL, NULL, FALSE),
('CS-102', 'Thursday', 2, NULL, NULL, NULL, FALSE),
('CS-102', 'Friday', 1, NULL, NULL, NULL, FALSE),
('CS-102', 'Friday', 2, NULL, NULL, NULL, FALSE),
('CS-103', 'Monday', 1, NULL, NULL, NULL, FALSE),
('CS-103', 'Monday', 2, NULL, NULL, NULL, FALSE),
('CS-103', 'Tuesday', 1, NULL, NULL, NULL, FALSE),
('CS-103', 'Tuesday', 2, NULL, NULL, NULL, FALSE),
('CS-103', 'Wednesday', 1, NULL, NULL, NULL, FALSE),
('CS-103', 'Wednesday', 2, NULL, NULL, NULL, FALSE),
('CS-103', 'Thursday', 1, NULL, NULL, NULL, FALSE),
('CS-103', 'Thursday', 2, NULL, NULL, NULL, FALSE),
('CS-103', 'Friday', 1, NULL, NULL, NULL, FALSE),
('CS-103', 'Friday', 2, NULL, NULL, NULL, FALSE),
('LAB-101', 'Monday', 1, NULL, NULL, NULL, FALSE),
('LAB-101', 'Monday', 2, NULL, NULL, NULL, FALSE),
('LAB-101', 'Tuesday', 1, NULL, NULL, NULL, FALSE),
('LAB-101', 'Tuesday', 2, NULL, NULL, NULL, FALSE),
('LAB-101', 'Wednesday', 1, NULL, NULL, NULL, FALSE),
('LAB-101', 'Wednesday', 2, NULL, NULL, NULL, FALSE),
('LAB-101', 'Thursday', 1, NULL, NULL, NULL, FALSE),
('LAB-101', 'Thursday', 2, NULL, NULL, NULL, FALSE),
('LAB-101', 'Friday', 1, NULL, NULL, NULL, FALSE),
('LAB-101', 'Friday', 2, NULL, NULL, NULL, FALSE),
('LAB-102', 'Monday', 1, NULL, NULL, NULL, FALSE),
('LAB-102', 'Monday', 2, NULL, NULL, NULL, FALSE),
('LAB-102', 'Tuesday', 1, NULL, NULL, NULL, FALSE),
('LAB-102', 'Tuesday', 2, NULL, NULL, NULL, FALSE),
('LAB-102', 'Wednesday', 1, NULL, NULL, NULL, FALSE),
('LAB-102', 'Wednesday', 2, NULL, NULL, NULL, FALSE),
('LAB-102', 'Thursday', 1, NULL, NULL, NULL, FALSE),
('LAB-102', 'Thursday', 2, NULL, NULL, NULL, FALSE),
('LAB-102', 'Friday', 1, NULL, NULL, NULL, FALSE),
('LAB-102', 'Friday', 2, NULL, NULL, NULL, FALSE);


