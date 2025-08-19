-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 19, 2025 at 12:15 PM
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
-- Database: `login_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `room_name` varchar(100) NOT NULL DEFAULT 'ห้องประชุมชั้น 4',
  `booker_name` varchar(100) DEFAULT NULL,
  `department` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `topic` varchar(255) DEFAULT NULL,
  `participants` int(11) DEFAULT NULL,
  `equipment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `room` varchar(255) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'pending',
  `pdf_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `room_name`, `booker_name`, `department`, `phone`, `date`, `start_time`, `end_time`, `topic`, `participants`, `equipment`, `created_at`, `room`, `status`, `pdf_path`) VALUES
(45, 2, 'ห้องประชุมชั้น 4', 'นายจิรชัย นานอก', 'คอม', '0629604232', '2025-08-17', '08:00:00', '13:00:00', 'อบรม', 260, '', '2025-08-16 08:17:20', '', 'rejected', 'storage/bookings/booking_45.pdf'),
(48, 2, 'ห้องประชุมชั้น 4', 'นายจิรชัย นานอก', 'คอม', '062-960-4232', '2025-08-22', '08:00:00', '11:00:00', 'อบรม', 250, 'ไมค์สาย 1 ตัว\r\nโปรเจคเตอร์ 1 เครื่อง\r\nคอมพิวเตอร์ 1 เครื่อง\r\nไมค์ลอย 4 ตัว\r\nทีวี 3 เครื่อง\r\nเครื่องเสียง 1 ชุด', '2025-08-18 04:35:47', '', 'pending', NULL),
(49, 2, 'ห้องประชุมชั้น 4', 'นายจิรชัย นานอก', 'คอม', '062-960-4232', '2025-08-24', '08:00:00', '13:00:00', 'อบรม', 250, 'ไมค์สาย 1 ตัว, โปรเจคเตอร์ 1 เครื่อง, คอมพิวเตอร์ 1 เครื่อง, ไมค์ลอย 4 ตัว, ทีวี 3 เครื่อง, เครื่องเสียง 1 ชุด', '2025-08-18 06:50:39', '', 'approved', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `holidays`
--

CREATE TABLE `holidays` (
  `id` int(11) NOT NULL,
  `holiday_date` date NOT NULL,
  `name` varchar(150) NOT NULL,
  `country_code` char(2) DEFAULT NULL,
  `is_recurring` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `holidays`
--

INSERT INTO `holidays` (`id`, `holiday_date`, `name`, `country_code`, `is_recurring`, `created_at`) VALUES
(1, '2025-01-01', 'วันปีใหม่', NULL, 1, '2025-08-08 10:24:34'),
(2, '2025-12-25', 'คริสต์มาส', NULL, 1, '2025-08-08 10:24:34'),
(13, '2025-08-22', 'กระเพรา', NULL, 0, '2025-08-19 07:24:22');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `is_admin` tinyint(1) NOT NULL DEFAULT 0,
  `password_hash` varchar(255) DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `reset_token_hash` varchar(255) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `name`, `is_admin`, `password_hash`, `must_change_password`, `reset_token_hash`, `reset_expires`) VALUES
(2, '147852', '$2y$10$Z42W1v/L9XWBwADwYRRvJeBlwovN.hkMbfZ.cJANtCQzklssKKjR2', '', 0, '$2y$10$FNlu07eq1vyUhkRZfKLrmO7/iKdd2FsdpVEYoahxn29NGrSmeERLe', 0, NULL, NULL),
(8, '15975346', '', '', 0, '$2y$10$zsBrmaf8x7/VVoJxOajkQuDy3U1QUFfFHlW4efMO33MoYasdWl1iu', 0, NULL, NULL),
(9, '14788888', '', '', 0, '$2y$10$ERLRdzAcwHU8T0Cw1Y1.IubrJU9uYVTTrX610mOECGuBK3GhK3wdC', 0, NULL, NULL),
(10, 'admin', '', 'ผู้ดูแลระบบ', 1, '$2y$10$hsH3ELlB1vUNA9X6Ewvf1O7syOvwV0Kv50DVuQViqoP8dHjJYntqi', 0, NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `holidays`
--
ALTER TABLE `holidays`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_holiday` (`holiday_date`,`name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

--
-- AUTO_INCREMENT for table `holidays`
--
ALTER TABLE `holidays`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
