-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 22, 2025 at 03:00 PM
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
-- Database: `email_marketing_mvp`
--

-- --------------------------------------------------------

--
-- Table structure for table `campaigns`
--

CREATE TABLE `campaigns` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `subject` varchar(500) NOT NULL,
  `body` text NOT NULL,
  `status` enum('draft','sending','completed','paused') DEFAULT 'draft',
  `total_recipients` int(11) DEFAULT 0,
  `sent_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `campaigns`
--

INSERT INTO `campaigns` (`id`, `name`, `subject`, `body`, `status`, `total_recipients`, `sent_count`, `created_at`, `updated_at`) VALUES
(3, 'Test', 'Web Campaign', 'Dear {{name}},\r\n\r\nWe would like to share our products.\r\n\r\nThanks,', 'completed', 4, 0, '2025-12-22 13:58:21', '2025-12-22 13:58:33');

-- --------------------------------------------------------

--
-- Table structure for table `campaign_recipients`
--

CREATE TABLE `campaign_recipients` (
  `id` int(11) NOT NULL,
  `campaign_id` int(11) NOT NULL,
  `lead_id` int(11) NOT NULL,
  `outlook_account_id` int(11) DEFAULT NULL,
  `status` enum('pending','sent','failed') DEFAULT 'pending',
  `sent_at` timestamp NULL DEFAULT NULL,
  `error_message` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `campaign_recipients`
--

INSERT INTO `campaign_recipients` (`id`, `campaign_id`, `lead_id`, `outlook_account_id`, `status`, `sent_at`, `error_message`) VALUES
(7, 3, 47, 1, 'sent', '2025-12-22 13:58:32', NULL),
(8, 3, 48, 2, 'sent', '2025-12-22 13:58:33', NULL),
(9, 3, 49, 3, 'sent', '2025-12-22 13:58:33', NULL),
(10, 3, 41, 1, 'sent', '2025-12-22 13:58:33', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `email_analytics`
--

CREATE TABLE `email_analytics` (
  `id` int(11) NOT NULL,
  `campaign_id` int(11) NOT NULL,
  `recipient_id` int(11) NOT NULL,
  `event_type` enum('sent','delivered','opened','clicked','bounced','failed') NOT NULL,
  `event_data` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `leads`
--

CREATE TABLE `leads` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `company` varchar(255) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `leads`
--

INSERT INTO `leads` (`id`, `name`, `company`, `website`, `email`, `phone`, `created_at`, `updated_at`) VALUES
(39, 'Contact from Contact Our Investment Banking Team', 'Contact Our Investment Banking Team', 'https://titangrouppartners.com/contact-us/index.html', 'info@intrepidib.com', NULL, '2025-12-22 13:56:56', '2025-12-22 13:56:56'),
(40, 'Contact from Contact Our Investment Banking Team', 'Contact Our Investment Banking Team', 'https://titangrouppartners.com/contact-us/index.html', 'contact@cresocapital.com', NULL, '2025-12-22 13:56:56', '2025-12-22 13:56:56'),
(41, 'Contact from Contact Our Investment Banking Team', 'Contact Our Investment Banking Team', 'https://titangrouppartners.com/contact-us/index.html', 'contact@titangrouppartners.com', NULL, '2025-12-22 13:56:57', '2025-12-22 13:56:57'),
(42, 'Contact from Contact Our Investment Banking Team', 'Contact Our Investment Banking Team', 'https://titangrouppartners.com/contact-us/index.html', NULL, '7336457167', '2025-12-22 13:56:57', '2025-12-22 13:56:57'),
(43, 'Contact from Contact Our Investment Banking Team', 'Contact Our Investment Banking Team', 'https://titangrouppartners.com/contact-us/index.html', NULL, '15198840881', '2025-12-22 13:56:57', '2025-12-22 13:56:57'),
(44, 'Contact from Contact Our Investment Banking Team', 'Contact Our Investment Banking Team', 'https://titangrouppartners.com/contact-us/index.html', NULL, '310-478-9000', '2025-12-22 13:56:57', '2025-12-22 13:56:57'),
(45, 'Contact from Contact us', 'Contact us', 'https://www.zensar.com/contact-us', 'info@zensar.com', NULL, '2025-12-22 13:57:20', '2025-12-22 13:57:20'),
(46, 'Contact from Contact us', 'Contact us', 'https://www.zensar.com/contact-us', '__info@zensar.com', '', '2025-12-22 13:57:20', '2025-12-22 13:57:35'),
(47, 'Contact from Contact us', 'Contact us', 'https://www.zensar.com/contact-us', 'investors@zensar.com', NULL, '2025-12-22 13:57:20', '2025-12-22 13:57:20'),
(48, 'Contact from Contact us', 'Contact us', 'https://www.zensar.com/contact-us', 'media@zensar.com', NULL, '2025-12-22 13:57:20', '2025-12-22 13:57:20'),
(49, 'Contact from Contact us', 'Contact us', 'https://www.zensar.com/contact-us', 'careers@zensar.com', NULL, '2025-12-22 13:57:20', '2025-12-22 13:57:20'),
(50, 'Contact from Contact us', 'Contact us', 'https://www.zensar.com/contact-us', NULL, '4464378816', '2025-12-22 13:57:21', '2025-12-22 13:57:21'),
(51, 'Contact from Contact us', 'Contact us', 'https://www.zensar.com/contact-us', NULL, '020-6605750', '2025-12-22 13:57:21', '2025-12-22 13:57:21'),
(52, 'Contact from Contact us', 'Contact us', 'https://www.zensar.com/contact-us', NULL, '020-6635505', '2025-12-22 13:57:21', '2025-12-22 13:57:21'),
(53, 'Contact from Contact us', 'Contact us', 'https://www.zensar.com/contact-us', NULL, '040-6725800', '2025-12-22 13:57:21', '2025-12-22 13:57:21');

-- --------------------------------------------------------

--
-- Table structure for table `lead_contacts`
--

CREATE TABLE `lead_contacts` (
  `id` int(11) NOT NULL,
  `lead_id` int(11) NOT NULL,
  `contact_type` enum('email','phone') NOT NULL,
  `contact_value` varchar(255) NOT NULL,
  `is_primary` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `outlook_accounts`
--

CREATE TABLE `outlook_accounts` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `daily_limit` int(11) DEFAULT 300,
  `sent_today` int(11) DEFAULT 0,
  `last_reset_date` date DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `outlook_accounts`
--

INSERT INTO `outlook_accounts` (`id`, `email`, `password`, `daily_limit`, `sent_today`, `last_reset_date`, `is_active`, `created_at`) VALUES
(1, 'sender1@outlook.com', 'encrypted_password_1', 300, 4, '2025-12-22', 1, '2025-12-22 13:06:51'),
(2, 'sender2@outlook.com', 'encrypted_password_2', 300, 3, '2025-12-22', 1, '2025-12-22 13:06:51'),
(3, 'sender3@outlook.com', 'encrypted_password_3', 300, 3, '2025-12-22', 1, '2025-12-22 13:06:51');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `is_active` tinyint(1) DEFAULT 1,
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `is_active`, `last_login`, `created_at`) VALUES
(1, 'admin', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1, '2025-12-22 13:56:32', '2025-12-22 13:06:51');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `campaigns`
--
ALTER TABLE `campaigns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `campaign_recipients`
--
ALTER TABLE `campaign_recipients`
  ADD PRIMARY KEY (`id`),
  ADD KEY `lead_id` (`lead_id`),
  ADD KEY `outlook_account_id` (`outlook_account_id`),
  ADD KEY `idx_campaign_status` (`campaign_id`,`status`);

--
-- Indexes for table `email_analytics`
--
ALTER TABLE `email_analytics`
  ADD PRIMARY KEY (`id`),
  ADD KEY `recipient_id` (`recipient_id`),
  ADD KEY `idx_campaign_event` (`campaign_id`,`event_type`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `leads`
--
ALTER TABLE `leads`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_company` (`company`),
  ADD KEY `idx_phone` (`phone`);

--
-- Indexes for table `lead_contacts`
--
ALTER TABLE `lead_contacts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_lead_id` (`lead_id`),
  ADD KEY `idx_contact_value` (`contact_value`);

--
-- Indexes for table `outlook_accounts`
--
ALTER TABLE `outlook_accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_active` (`is_active`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `campaigns`
--
ALTER TABLE `campaigns`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `campaign_recipients`
--
ALTER TABLE `campaign_recipients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `email_analytics`
--
ALTER TABLE `email_analytics`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `leads`
--
ALTER TABLE `leads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT for table `lead_contacts`
--
ALTER TABLE `lead_contacts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=619;

--
-- AUTO_INCREMENT for table `outlook_accounts`
--
ALTER TABLE `outlook_accounts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `campaign_recipients`
--
ALTER TABLE `campaign_recipients`
  ADD CONSTRAINT `campaign_recipients_ibfk_1` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `campaign_recipients_ibfk_2` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `campaign_recipients_ibfk_3` FOREIGN KEY (`outlook_account_id`) REFERENCES `outlook_accounts` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `email_analytics`
--
ALTER TABLE `email_analytics`
  ADD CONSTRAINT `email_analytics_ibfk_1` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `email_analytics_ibfk_2` FOREIGN KEY (`recipient_id`) REFERENCES `campaign_recipients` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lead_contacts`
--
ALTER TABLE `lead_contacts`
  ADD CONSTRAINT `lead_contacts_ibfk_1` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
