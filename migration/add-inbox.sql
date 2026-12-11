-- Inbox: private messages between members (creators <-> followers, creators <-> viewers and students).
-- Safe to run twice. Adds one table and two privacy switches on users. Nothing is deleted.

CREATE TABLE IF NOT EXISTS `direct_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sender_id` int(11) NOT NULL,
  `recipient_id` int(11) NOT NULL,
  `body` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `read_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_dm_pair` (`sender_id`,`recipient_id`,`id`),
  KEY `idx_dm_recipient` (`recipient_id`,`read_at`),
  CONSTRAINT `direct_messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `direct_messages_ibfk_2` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `allow_messages` TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS `contact_visible_to_creators` TINYINT(1) NOT NULL DEFAULT 1;

SELECT COUNT(*) AS direct_messages_table_exists FROM information_schema.tables
 WHERE table_schema = DATABASE() AND table_name = 'direct_messages';
