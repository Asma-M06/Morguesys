-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 16, 2025 at 02:27 PM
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
-- Database: `morguesystem`
--

-- --------------------------------------------------------

--
-- Table structure for table `autopsy_records`
--

CREATE TABLE `autopsy_records` (
  `id` int(11) NOT NULL,
  `deceased_id` int(11) NOT NULL,
  `performed_by` int(11) NOT NULL,
  `autopsy_date` datetime NOT NULL,
  `findings` text DEFAULT NULL,
  `cause_of_death_confirmed` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `autopsy_records`
--

INSERT INTO `autopsy_records` (`id`, `deceased_id`, `performed_by`, `autopsy_date`, `findings`, `cause_of_death_confirmed`) VALUES
(4, 15, 8, '2025-04-15 06:51:13', 'Stress', 'Heart failure');

-- --------------------------------------------------------

--
-- Table structure for table `deceased`
--

CREATE TABLE `deceased` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `gender` enum('male','female','other') NOT NULL,
  `age` int(11) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `date_of_death` date NOT NULL,
  `arrival_date` datetime NOT NULL DEFAULT current_timestamp(),
  `release_date` datetime DEFAULT NULL,
  `cause_of_death` varchar(255) DEFAULT NULL,
  `next_of_kin` varchar(100) DEFAULT NULL,
  `kin_contact` varchar(20) DEFAULT NULL,
  `storage_location` varchar(50) DEFAULT NULL,
  `status` enum('admitted','released','autopsied','pending') NOT NULL DEFAULT 'admitted',
  `notes` text DEFAULT NULL,
  `added_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `deceased`
--



-- --------------------------------------------------------

--
-- Table structure for table `release_records`
--

CREATE TABLE `release_records` (
  `id` int(11) NOT NULL,
  `deceased_id` int(11) NOT NULL,
  `released_to` varchar(100) NOT NULL,
  `release_date` datetime NOT NULL DEFAULT current_timestamp(),
  `relationship` varchar(50) DEFAULT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `release_notes` text DEFAULT NULL,
  `released_by` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `release_records`
--



-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(2, 'admin', 'Full access to all system functionalities, including user and role management, reports, and system settings.', '2025-04-14 19:50:18', '2025-04-14 19:50:18'),
(3, 'staff', 'Can add and manage deceased records, releases, and autopsies. Limited access to settings.', '2025-04-14 19:50:18', '2025-04-14 19:50:18'),
(4, 'doctor', 'Can perform and update autopsy reports and medical records.', '2025-04-14 19:50:18', '2025-04-14 19:50:18'),
(6, 'auditor', 'View-only access for system logs and reports for auditing purposes.', '2025-04-14 19:50:18', '2025-04-14 19:50:18');

-- --------------------------------------------------------

--
-- Table structure for table `system_logs`
--

CREATE TABLE `system_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_logs`
--



-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `role_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `created_at`, `last_login`, `is_active`, `role_id`) VALUES
(5, 'abbas', 'abbasmadhvaswala4267@gmail.com', '$2y$10$gASrGVz3ROv41T5Lv.LDauj4ai.UiLzumXUPsfeiRaWchvGY4d2Wm', 'admin', '2025-04-13 12:29:48', '2025-04-14 20:55:04', 1, NULL),
(8, 'asma', 'asmamadhvaswala52@gmail.com', '$2y$10$84LQVEFuQv/QO8m8uxHSXuWouaej9G1Ofa9GJTHCKxDmgSblHzyJS', 'admin', '2025-04-14 20:03:18', '2025-04-15 04:48:07', 1, NULL),
(9, 'sachita', 'sachita@gmail.com', '$2y$10$1WbezVVNczP3aDHZ7YgzZ.Lvusde14Z9FUWOfMnXqIWCqJiNrXyfm', 'doctor', '2025-04-14 20:03:42', '2025-04-15 04:55:54', 1, NULL),
(10, 'ishika', 'ishika@gmail.com', '$2y$10$rGQTf.Ag4RyQq6SwQX/neOm6F40QLSvVe7HFFPoCGcCFTVn0Qbx7C', 'auditor', '2025-04-14 20:04:18', '2025-04-14 20:21:01', 1, NULL),
(11, 'Emma Watson', 'Emma@gmail.com', '$2y$10$d85JIlAbDz9IcC4m45SrHemiEX9qKDmksLt9kU/QPlwyA2y539Dc.', 'staff', '2025-04-14 20:20:44', '2025-04-14 20:24:53', 1, NULL),
(12, 'Hemant', 'hemant@gmail.com', '$2y$10$0m1UQ1YFsSOCZ/6cu7rYDOzJ5RwBYdIez050P1MdeOG4QMDDnXvGK', 'auditor', '2025-04-15 04:49:15', '2025-04-15 04:55:19', 1, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `autopsy_records`
--
ALTER TABLE `autopsy_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `deceased_id` (`deceased_id`),
  ADD KEY `performed_by` (`performed_by`);

--
-- Indexes for table `deceased`
--
ALTER TABLE `deceased`
  ADD PRIMARY KEY (`id`),
  ADD KEY `added_by` (`added_by`);

--
-- Indexes for table `release_records`
--
ALTER TABLE `release_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `deceased_id` (`deceased_id`),
  ADD KEY `released_by` (`released_by`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `system_logs`
--
ALTER TABLE `system_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `role_id` (`role_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `autopsy_records`
--
ALTER TABLE `autopsy_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `deceased`
--
ALTER TABLE `deceased`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `release_records`
--
ALTER TABLE `release_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `system_logs`
--
ALTER TABLE `system_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=158;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `autopsy_records`
--
ALTER TABLE `autopsy_records`
  ADD CONSTRAINT `autopsy_records_ibfk_1` FOREIGN KEY (`deceased_id`) REFERENCES `deceased` (`id`),
  ADD CONSTRAINT `autopsy_records_ibfk_2` FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `deceased`
--
ALTER TABLE `deceased`
  ADD CONSTRAINT `deceased_ibfk_1` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `release_records`
--
ALTER TABLE `release_records`
  ADD CONSTRAINT `release_records_ibfk_1` FOREIGN KEY (`deceased_id`) REFERENCES `deceased` (`id`),
  ADD CONSTRAINT `release_records_ibfk_2` FOREIGN KEY (`released_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `system_logs`
--
ALTER TABLE `system_logs`
  ADD CONSTRAINT `system_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
