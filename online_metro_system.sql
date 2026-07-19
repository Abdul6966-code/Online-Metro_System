-- phpMyAdmin SQL Dump
-- version 5.2.1deb3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Jul 14, 2026 at 03:35 PM
-- Server version: 8.0.46-0ubuntu0.24.04.3
-- PHP Version: 8.3.6

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `online_metro_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int NOT NULL,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `full_name`, `username`, `email`, `password`, `created_at`) VALUES
(1, 'System Administrator', 'admin', 'admin@metro.com', '$2y$10$sGGPEy4jVlkIWv.H8p/VsuuXxwMGCJKOD8XM409Lej9SF76ifHB/q', '2026-07-13 11:02:32');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int NOT NULL,
  `passenger_id` int DEFAULT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('arrival','departure','delay','general','booking') COLLATE utf8mb4_unicode_ci DEFAULT 'general',
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `passenger_id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES
(1, 1, 'Welcome to Metro System!', 'Your account has been created successfully. You can now book tickets and travel with ease.', 'booking', 1, '2026-07-14 06:40:04');

-- --------------------------------------------------------

--
-- Table structure for table `passengers`
--

CREATE TABLE `passengers` (
  `id` int NOT NULL,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cnic` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','blocked') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `passengers`
--

INSERT INTO `passengers` (`id`, `full_name`, `email`, `phone`, `cnic`, `password`, `status`, `created_at`) VALUES
(1, 'John Doe', 'johndoe@gmail.com', '03361478523', '', '$2y$10$fqt5c9y92BZVoZFsD7cXyeyYqp/5szl4xfsnl.xKW2K2YWY0o86MO', 'active', '2026-07-14 06:40:04');

-- --------------------------------------------------------

--
-- Table structure for table `schedules`
--

CREATE TABLE `schedules` (
  `id` int NOT NULL,
  `train_id` int NOT NULL,
  `from_station_id` int NOT NULL,
  `to_station_id` int NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `status` enum('scheduled','on_time','delayed','cancelled','arrived') COLLATE utf8mb4_unicode_ci DEFAULT 'scheduled',
  `delay_minutes` int DEFAULT '0',
  `delay_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `departure_time` time NOT NULL,
  `arrival_time` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `schedules`
--

INSERT INTO `schedules` (`id`, `train_id`, `from_station_id`, `to_station_id`, `price`, `status`, `delay_minutes`, `delay_reason`, `created_at`, `departure_time`, `arrival_time`) VALUES
(1, 1, 1, 2, 40.00, 'scheduled', 0, NULL, '2026-07-14 06:14:08', '06:00:00', '06:20:00'),
(2, 1, 2, 3, 40.00, 'scheduled', 0, NULL, '2026-07-14 06:14:08', '06:20:00', '06:40:00'),
(3, 1, 3, 4, 40.00, 'scheduled', 0, NULL, '2026-07-14 06:14:08', '06:40:00', '07:00:00'),
(4, 1, 4, 5, 40.00, 'scheduled', 0, NULL, '2026-07-14 06:14:08', '07:00:00', '07:20:00'),
(5, 1, 5, 6, 40.00, 'scheduled', 0, NULL, '2026-07-14 06:14:08', '07:20:00', '07:40:00'),
(6, 1, 6, 7, 40.00, 'scheduled', 0, NULL, '2026-07-14 06:14:08', '07:40:00', '08:00:00'),
(7, 1, 7, 8, 40.00, 'scheduled', 0, NULL, '2026-07-14 06:14:08', '08:00:00', '08:20:00'),
(8, 1, 8, 9, 40.00, 'scheduled', 0, NULL, '2026-07-14 06:14:08', '08:20:00', '08:40:00'),
(9, 1, 9, 10, 40.00, 'scheduled', 0, NULL, '2026-07-14 06:14:08', '08:40:00', '09:00:00'),
(10, 2, 11, 12, 40.00, 'scheduled', 0, NULL, '2026-07-14 01:14:08', '06:00:00', '06:20:00'),
(11, 2, 12, 13, 40.00, 'scheduled', 0, NULL, '2026-07-14 01:14:08', '06:20:00', '06:40:00'),
(12, 2, 13, 14, 40.00, 'scheduled', 0, NULL, '2026-07-14 01:14:08', '06:40:00', '07:00:00'),
(13, 2, 14, 15, 40.00, 'scheduled', 0, NULL, '2026-07-14 01:14:08', '07:00:00', '07:20:00'),
(14, 2, 15, 16, 40.00, 'scheduled', 0, NULL, '2026-07-14 01:14:08', '07:20:00', '07:40:00'),
(15, 3, 17, 18, 40.00, 'scheduled', 0, NULL, '2026-07-14 01:14:08', '06:00:00', '06:20:00'),
(16, 3, 18, 19, 40.00, 'scheduled', 0, NULL, '2026-07-14 01:14:08', '06:20:00', '06:40:00'),
(17, 3, 19, 20, 40.00, 'scheduled', 0, NULL, '2026-07-14 01:14:08', '06:40:00', '07:00:00'),
(18, 3, 20, 21, 40.00, 'scheduled', 0, NULL, '2026-07-14 01:14:08', '07:00:00', '07:20:00'),
(19, 3, 21, 22, 40.00, 'scheduled', 0, NULL, '2026-07-14 01:14:08', '07:20:00', '07:40:00'),
(20, 3, 22, 23, 40.00, 'scheduled', 0, NULL, '2026-07-14 01:14:08', '07:40:00', '08:00:00'),
(21, 3, 23, 24, 40.00, 'scheduled', 0, NULL, '2026-07-14 01:14:08', '08:00:00', '08:20:00'),
(22, 3, 24, 25, 40.00, 'scheduled', 0, NULL, '2026-07-14 01:14:08', '08:20:00', '08:40:00'),
(23, 3, 25, 26, 40.00, 'scheduled', 0, NULL, '2026-07-14 01:14:08', '08:40:00', '09:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `seats`
--

CREATE TABLE `seats` (
  `id` int NOT NULL,
  `train_id` int NOT NULL,
  `seat_number` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `seats`
--

INSERT INTO `seats` (`id`, `train_id`, `seat_number`) VALUES
(1, 1, 'S01'),
(2, 1, 'S02'),
(3, 1, 'S03'),
(4, 1, 'S04'),
(5, 1, 'S05'),
(6, 1, 'S06'),
(7, 1, 'S07'),
(8, 1, 'S08'),
(9, 1, 'S09'),
(10, 1, 'S10'),
(11, 1, 'S11'),
(12, 1, 'S12'),
(13, 1, 'S13'),
(14, 1, 'S14'),
(15, 1, 'S15'),
(16, 1, 'S16'),
(17, 1, 'S17'),
(18, 1, 'S18'),
(19, 1, 'S19'),
(20, 1, 'S20'),
(21, 1, 'S21'),
(22, 1, 'S22'),
(23, 1, 'S23'),
(24, 1, 'S24'),
(25, 1, 'S25'),
(26, 1, 'S26'),
(27, 1, 'S27'),
(28, 1, 'S28'),
(29, 1, 'S29'),
(30, 1, 'S30'),
(31, 1, 'S31'),
(32, 1, 'S32'),
(33, 1, 'S33'),
(34, 1, 'S34'),
(35, 1, 'S35'),
(36, 1, 'S36'),
(37, 1, 'S37'),
(38, 1, 'S38'),
(39, 1, 'S39'),
(40, 1, 'S40'),
(41, 2, 'S01'),
(42, 2, 'S02'),
(43, 2, 'S03'),
(44, 2, 'S04'),
(45, 2, 'S05'),
(46, 2, 'S06'),
(47, 2, 'S07'),
(48, 2, 'S08'),
(49, 2, 'S09'),
(50, 2, 'S10'),
(51, 2, 'S11'),
(52, 2, 'S12'),
(53, 2, 'S13'),
(54, 2, 'S14'),
(55, 2, 'S15'),
(56, 2, 'S16'),
(57, 2, 'S17'),
(58, 2, 'S18'),
(59, 2, 'S19'),
(60, 2, 'S20'),
(61, 2, 'S21'),
(62, 2, 'S22'),
(63, 2, 'S23'),
(64, 2, 'S24'),
(65, 2, 'S25'),
(66, 2, 'S26'),
(67, 2, 'S27'),
(68, 2, 'S28'),
(69, 2, 'S29'),
(70, 2, 'S30'),
(71, 2, 'S31'),
(72, 2, 'S32'),
(73, 2, 'S33'),
(74, 2, 'S34'),
(75, 2, 'S35'),
(76, 2, 'S36'),
(77, 2, 'S37'),
(78, 2, 'S38'),
(79, 2, 'S39'),
(80, 2, 'S40'),
(81, 3, 'S01'),
(82, 3, 'S02'),
(83, 3, 'S03'),
(84, 3, 'S04'),
(85, 3, 'S05'),
(86, 3, 'S06'),
(87, 3, 'S07'),
(88, 3, 'S08'),
(89, 3, 'S09'),
(90, 3, 'S10'),
(91, 3, 'S11'),
(92, 3, 'S12'),
(93, 3, 'S13'),
(94, 3, 'S14'),
(95, 3, 'S15'),
(96, 3, 'S16'),
(97, 3, 'S17'),
(98, 3, 'S18'),
(99, 3, 'S19'),
(100, 3, 'S20'),
(101, 3, 'S21'),
(102, 3, 'S22'),
(103, 3, 'S23'),
(104, 3, 'S24'),
(105, 3, 'S25'),
(106, 3, 'S26'),
(107, 3, 'S27'),
(108, 3, 'S28'),
(109, 3, 'S29'),
(110, 3, 'S30'),
(111, 3, 'S31'),
(112, 3, 'S32'),
(113, 3, 'S33'),
(114, 3, 'S34'),
(115, 3, 'S35'),
(116, 3, 'S36'),
(117, 3, 'S37'),
(118, 3, 'S38'),
(119, 3, 'S39'),
(120, 3, 'S40');

-- --------------------------------------------------------

--
-- Table structure for table `stations`
--

CREATE TABLE `stations` (
  `id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `location` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stations`
--

INSERT INTO `stations` (`id`, `name`, `code`, `location`, `created_at`) VALUES
(1, 'Ali Town', 'S1', 'Lahore', '2026-07-14 06:02:15'),
(2, 'Thokar Niaz Baig', 'S2', 'Lahore', '2026-07-14 06:02:24'),
(3, 'Canal View', 'S3', 'Lahore', '2026-07-14 06:02:32'),
(4, 'Hanjarwal', 'S4', 'Lahore', '2026-07-14 06:02:40'),
(5, 'Wahdat Road', 'S5', 'Lahore', '2026-07-14 06:02:48'),
(6, 'Awan Town', 'S6', 'Lahore', '2026-07-14 06:02:56'),
(7, 'Sabzazar', 'S7', 'Lahore', '2026-07-14 06:03:02'),
(8, 'Shahnoor', 'S8', 'Lahore', '2026-07-14 06:03:31'),
(9, 'Salahuddin Road', 'S9', 'Lahore', '2026-07-14 06:04:00'),
(10, 'Bund Road', 'S10', 'Lahore', '2026-07-14 06:05:15'),
(11, 'Samanabad', 'S11', 'Lahore', '2026-07-14 06:07:49'),
(12, 'Gulshan-e-Ravi', 'S12', 'Lahore', '2026-07-14 06:07:57'),
(13, 'Chauburji', 'S13', 'Lahore', '2026-07-14 06:08:05'),
(14, 'Anarkali', 'S14', 'Lahore', '2026-07-14 06:08:50'),
(15, 'G.P.O.', 'S15', 'Lahore', '2026-07-14 06:09:09'),
(16, 'Lakshami', 'S16', 'Lahore', '2026-07-14 06:09:24'),
(17, 'Railway Station', 'S17', 'Lahore', '2026-07-14 06:10:14'),
(18, 'Sultanpura', 'S18', 'Lahore', '2026-07-14 06:10:38'),
(19, 'U.E.T.', 'S19', 'Lahore', '2026-07-14 06:11:00'),
(20, 'Baghbanpura', 'S20', 'Lahore', '2026-07-14 06:11:17'),
(21, 'Shalimar Gardens', 'S21', 'Lahore', '2026-07-14 06:11:29'),
(22, 'Pakistan Mint', 'S22', 'Lahore', '2026-07-14 06:11:41'),
(23, 'Mahmood Booti', 'S23', 'Lahore', '2026-07-14 06:11:55'),
(24, 'Salamatpura', 'S24', 'Lahore', '2026-07-14 06:12:10'),
(25, 'Islam Park', 'S25', 'Lahore', '2026-07-14 06:12:17'),
(26, 'Dera Gujran', 'S26', 'Lahore', '2026-07-14 06:12:34');

-- --------------------------------------------------------

--
-- Table structure for table `tickets`
--

CREATE TABLE `tickets` (
  `id` int NOT NULL,
  `passenger_id` int NOT NULL,
  `schedule_id` int NOT NULL,
  `seat_id` int NOT NULL,
  `journey_from_station_id` int DEFAULT NULL,
  `journey_to_station_id` int DEFAULT NULL,
  `ticket_code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_method` enum('cash','easypaisa') COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_status` enum('pending','confirmed','cancelled') COLLATE utf8mb4_unicode_ci DEFAULT 'confirmed',
  `amount` decimal(10,2) NOT NULL,
  `travel_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `journey_start_time` time DEFAULT NULL,
  `journey_end_time` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `trains`
--

CREATE TABLE `trains` (
  `id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `train_number` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_seats` int NOT NULL DEFAULT '50',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `trains`
--

INSERT INTO `trains` (`id`, `name`, `train_number`, `total_seats`, `status`, `created_at`) VALUES
(1, 'South West Section', 'SWS', 40, 'active', '2026-07-14 06:00:57'),
(2, 'Central Section', 'CS', 40, 'active', '2026-07-14 06:01:14'),
(3, 'North East Section', 'NES', 40, 'active', '2026-07-14 06:01:29');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `passenger_id` (`passenger_id`);

--
-- Indexes for table `passengers`
--
ALTER TABLE `passengers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `schedules`
--
ALTER TABLE `schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `train_id` (`train_id`),
  ADD KEY `from_station_id` (`from_station_id`),
  ADD KEY `to_station_id` (`to_station_id`);

--
-- Indexes for table `seats`
--
ALTER TABLE `seats`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_train_seat` (`train_id`,`seat_number`);

--
-- Indexes for table `stations`
--
ALTER TABLE `stations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `tickets`
--
ALTER TABLE `tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ticket_code` (`ticket_code`),
  ADD KEY `passenger_id` (`passenger_id`),
  ADD KEY `schedule_id` (`schedule_id`),
  ADD KEY `seat_id` (`seat_id`);

--
-- Indexes for table `trains`
--
ALTER TABLE `trains`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `train_number` (`train_number`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `passengers`
--
ALTER TABLE `passengers`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `schedules`
--
ALTER TABLE `schedules`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `seats`
--
ALTER TABLE `seats`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=121;

--
-- AUTO_INCREMENT for table `stations`
--
ALTER TABLE `stations`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `tickets`
--
ALTER TABLE `tickets`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `trains`
--
ALTER TABLE `trains`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`passenger_id`) REFERENCES `passengers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `schedules`
--
ALTER TABLE `schedules`
  ADD CONSTRAINT `schedules_ibfk_1` FOREIGN KEY (`train_id`) REFERENCES `trains` (`id`),
  ADD CONSTRAINT `schedules_ibfk_2` FOREIGN KEY (`from_station_id`) REFERENCES `stations` (`id`),
  ADD CONSTRAINT `schedules_ibfk_3` FOREIGN KEY (`to_station_id`) REFERENCES `stations` (`id`);

--
-- Constraints for table `seats`
--
ALTER TABLE `seats`
  ADD CONSTRAINT `seats_ibfk_1` FOREIGN KEY (`train_id`) REFERENCES `trains` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tickets`
--
ALTER TABLE `tickets`
  ADD CONSTRAINT `tickets_ibfk_1` FOREIGN KEY (`passenger_id`) REFERENCES `passengers` (`id`),
  ADD CONSTRAINT `tickets_ibfk_2` FOREIGN KEY (`schedule_id`) REFERENCES `schedules` (`id`),
  ADD CONSTRAINT `tickets_ibfk_3` FOREIGN KEY (`seat_id`) REFERENCES `seats` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
