-- Database updates for email analytics tracking
-- Run this SQL to add tracking capabilities

-- Update email_analytics table structure
ALTER TABLE `email_analytics` 
MODIFY COLUMN `event_type` enum('sent','delivered','opened','clicked','bounced','failed','unsubscribed') NOT NULL;

-- Add tracking URL field to campaign_recipients
ALTER TABLE `campaign_recipients` 
ADD COLUMN `tracking_token` VARCHAR(64) UNIQUE DEFAULT NULL AFTER `error_message`,
ADD COLUMN `open_count` INT DEFAULT 0 AFTER `tracking_token`,
ADD COLUMN `first_opened_at` TIMESTAMP NULL DEFAULT NULL AFTER `open_count`,
ADD COLUMN `last_opened_at` TIMESTAMP NULL DEFAULT NULL AFTER `first_opened_at`,
ADD COLUMN `click_count` INT DEFAULT 0 AFTER `last_opened_at`,
ADD COLUMN `first_clicked_at` TIMESTAMP NULL DEFAULT NULL AFTER `click_count`,
ADD COLUMN `last_clicked_at` TIMESTAMP NULL DEFAULT NULL AFTER `first_clicked_at`,
ADD INDEX `idx_tracking_token` (`tracking_token`);

-- Create link tracking table
CREATE TABLE IF NOT EXISTS `email_link_clicks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `campaign_id` int(11) NOT NULL,
  `recipient_id` int(11) NOT NULL,
  `link_url` TEXT NOT NULL,
  `clicked_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` TEXT DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `campaign_id` (`campaign_id`),
  KEY `recipient_id` (`recipient_id`),
  KEY `idx_clicked_at` (`clicked_at`),
  CONSTRAINT `email_link_clicks_ibfk_1` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `email_link_clicks_ibfk_2` FOREIGN KEY (`recipient_id`) REFERENCES `campaign_recipients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Create email open tracking table for detailed open history
CREATE TABLE IF NOT EXISTS `email_opens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `campaign_id` int(11) NOT NULL,
  `recipient_id` int(11) NOT NULL,
  `opened_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` TEXT DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `campaign_id` (`campaign_id`),
  KEY `recipient_id` (`recipient_id`),
  KEY `idx_opened_at` (`opened_at`),
  CONSTRAINT `email_opens_ibfk_1` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `email_opens_ibfk_2` FOREIGN KEY (`recipient_id`) REFERENCES `campaign_recipients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add analytics summary fields to campaigns table
ALTER TABLE `campaigns`
ADD COLUMN `open_count` INT DEFAULT 0 AFTER `sent_count`,
ADD COLUMN `unique_opens` INT DEFAULT 0 AFTER `open_count`,
ADD COLUMN `click_count` INT DEFAULT 0 AFTER `unique_opens`,
ADD COLUMN `unique_clicks` INT DEFAULT 0 AFTER `click_count`,
ADD COLUMN `open_rate` DECIMAL(5,2) DEFAULT 0.00 AFTER `unique_clicks`,
ADD COLUMN `click_rate` DECIMAL(5,2) DEFAULT 0.00 AFTER `open_rate`;
