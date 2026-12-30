-- DAILY v2 migration. Adds two new tables. Changes and deletes nothing that exists.
-- In phpMyAdmin select the COPY database (daily_todo_system_v2) first, then Import this file.
-- Safe to run more than once.

CREATE TABLE IF NOT EXISTS `reminders` (
  `reminder_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int(10) UNSIGNED NOT NULL,
  `task_id` int(10) UNSIGNED DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `remind_at` datetime NOT NULL,
  `status` enum('Pending','Completed') NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`reminder_id`),
  KEY `idx_reminders_due` (`user_id`,`status`,`remind_at`),
  KEY `idx_reminders_task` (`task_id`),
  CONSTRAINT `fk_reminders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reminders_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`task_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_preferences` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `theme` enum('light','dark','system') NOT NULL DEFAULT 'system',
  `date_format` varchar(10) NOT NULL DEFAULT 'd M Y',
  `default_priority` enum('Low','Medium','High') NOT NULL DEFAULT 'Medium',
  `default_status` enum('Pending','In Progress','Completed') NOT NULL DEFAULT 'Pending',
  `default_sort` varchar(10) NOT NULL DEFAULT 'newest',
  `reminder_alerts` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `fk_preferences_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
