-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 03, 2026 at 06:50 AM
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
-- Database: `bangaiza_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(10) UNSIGNED NOT NULL,
  `client_id` int(10) UNSIGNED NOT NULL,
  `space_id` int(10) UNSIGNED NOT NULL,
  `handled_by` int(10) UNSIGNED DEFAULT NULL,
  `booking_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `guest_count` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','confirmed','declined','cancelled','completed') NOT NULL DEFAULT 'pending',
  `manager_notes` text DEFAULT NULL,
  `decision_reason` varchar(255) DEFAULT NULL,
  `handled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `client_id`, `space_id`, `handled_by`, `booking_date`, `start_time`, `end_time`, `guest_count`, `total_amount`, `status`, `manager_notes`, `decision_reason`, `handled_at`, `created_at`, `updated_at`) VALUES
(2, 5, 4, 4, '2026-12-03', '15:54:00', '16:54:00', 1, 1500.00, 'confirmed', NULL, NULL, '2026-12-02 13:12:34', '2026-12-02 12:53:29', '2026-12-02 13:12:34');

-- --------------------------------------------------------

--
-- Table structure for table `spaces`
--

CREATE TABLE `spaces` (
  `id` int(10) UNSIGNED NOT NULL,
  `owner_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(150) NOT NULL,
  `category` varchar(80) NOT NULL,
  `activity_type` varchar(100) NOT NULL DEFAULT 'General Activity',
  `location` varchar(180) NOT NULL,
  `age_range` varchar(50) NOT NULL DEFAULT 'All Ages',
  `contact_details` varchar(150) NOT NULL DEFAULT '',
  `budget_per_person` decimal(10,2) NOT NULL DEFAULT 0.00,
  `description` text DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `spaces`
--

INSERT INTO `spaces` (`id`, `owner_id`, `title`, `category`, `activity_type`, `location`, `age_range`, `contact_details`, `budget_per_person`, `description`, `image_path`, `is_active`, `created_at`) VALUES
(4, 4, 'Furaha Adventure Park', 'Games & Sports', 'Ziplining', 'Nairobi', 'Family & Groups', '0712345678', 1500.00, '', 'assets/activities/go-karting.jpg', 1, '2026-12-02 12:38:07'),
(5, 4, 'furaha', 'Games & Sports', 'running', 'Nairobi', 'Family & Groups', '0712345678', 1500.00, 'figsuchedcufhuedclchuldwihdwdaieidken d', 'assets/activities/space_6b1011736b3c09.74109327.jpg', 1, '2026-12-02 12:39:15');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('client','business_owner','admin') NOT NULL DEFAULT 'client',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`, `is_active`, `created_at`) VALUES
(4, 'Hannah', 'baraka.lesra@strathmore.edu', '$2y$10$gsfpCsve80Hk3iF9nb.cLeLBBEYfXY/jgyBChU.3.bBlOV8QJoduC', 'business_owner', 1, '2026-12-02 12:02:40'),
(5, 'Lesra', 'kennedy2kyle@gmail.com', '$2y$10$XeN10V2erXaShRAaxcZsW.fGiKyo0WfPJwyVVdDzzK9cfWtvK6kl2', 'client', 1, '2026-12-02 12:42:09'),
(6, 'Mary', 'miguellesra6@gmail.com', '$2y$10$c8tGXLT1LjoJ6oK6JXeQjee2ayUTCBV6tm1H2b4onfJAaR2nXcByC', 'admin', 1, '2026-12-02 13:32:55');

-- --------------------------------------------------------

--
-- Table structure for table `visibility_boosts`
--

CREATE TABLE `visibility_boosts` (
  `id` int(11) NOT NULL,
  `space_id` int(11) NOT NULL,
  `owner_id` int(11) NOT NULL,
  `boost_plan` varchar(120) NOT NULL DEFAULT '7-Day Featured Boost',
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `review_notes` varchar(255) DEFAULT NULL,
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_bookings_client` (`client_id`),
  ADD KEY `fk_bookings_space` (`space_id`),
  ADD KEY `fk_bookings_handler` (`handled_by`);

--
-- Indexes for table `spaces`
--
ALTER TABLE `spaces`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_spaces_owner` (`owner_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `visibility_boosts`
--
ALTER TABLE `visibility_boosts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_boost_space` (`space_id`),
  ADD KEY `idx_boost_owner` (`owner_id`),
  ADD KEY `idx_boost_status` (`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `spaces`
--
ALTER TABLE `spaces`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `visibility_boosts`
--
ALTER TABLE `visibility_boosts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_bookings_client` FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_bookings_handler` FOREIGN KEY (`handled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_bookings_space` FOREIGN KEY (`space_id`) REFERENCES `spaces` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `spaces`
--
ALTER TABLE `spaces`
  ADD CONSTRAINT `fk_spaces_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
