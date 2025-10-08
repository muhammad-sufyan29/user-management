-- Communication Module Database Schema
-- This file contains the SQL schema for the messages table

-- Create messages table for the communication system
CREATE TABLE `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message_text` text NOT NULL,
  `timestamp` datetime DEFAULT CURRENT_TIMESTAMP,
  `status` enum('sent','delivered','read') DEFAULT 'sent',
  PRIMARY KEY (`id`),
  KEY `sender_id` (`sender_id`),
  KEY `receiver_id` (`receiver_id`),
  KEY `timestamp` (`timestamp`),
  KEY `status` (`status`),
  CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Create indexes for better performance
CREATE INDEX idx_messages_conversation ON messages (sender_id, receiver_id, timestamp);
CREATE INDEX idx_messages_unread ON messages (receiver_id, status, timestamp);

-- Insert some sample messages for testing (optional)
-- INSERT INTO `messages` (`sender_id`, `receiver_id`, `message_text`, `status`) VALUES
-- (8, 14, 'Hello Professor, I have a question about the assignment.', 'sent'),
-- (14, 8, 'Hello! What is your question?', 'sent'),
-- (12, 15, 'Good morning, can we discuss the project?', 'sent');

