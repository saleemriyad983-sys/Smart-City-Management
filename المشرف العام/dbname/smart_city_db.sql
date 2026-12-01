-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 26, 2026 at 08:54 PM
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
-- Database: `smart_city_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--
-- Error reading structure for table smart_city_db.admins: #1932 - Table &#039;smart_city_db.admins&#039; doesn&#039;t exist in engine
-- Error reading data for table smart_city_db.admins: #1064 - You have an error in your SQL syntax; check the manual that corresponds to your MariaDB server version for the right syntax to use near &#039;FROM `smart_city_db`.`admins`&#039; at line 1

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`) VALUES
(1, 'طوارئ وأساليب سلامة', 'بلاغات الحوادث والحرائق والحالات العاجلة'),
(2, 'بنية تحتية وطرق', 'بلاغات الحفر وشبكات الطرق والأرصفة'),
(3, 'كهرباء وإنارة', 'بلاغات الأعطال الكهربائية وإنارة الشوارع'),
(4, 'مياه وصرف صحي', 'بلاغات تسرب المياه وانقطاعها والمجاري'),
(5, 'بيئة ونظافة', 'بلاغات تجميع النفايات والتلوث البيئي');

-- --------------------------------------------------------

--
-- Table structure for table `citizens`
--

CREATE TABLE `citizens` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `fullname` varchar(255) DEFAULT NULL,
  `national_id` varchar(50) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `citizens`
--

INSERT INTO `citizens` (`id`, `user_id`, `fullname`, `national_id`, `phone`, `address`, `created_at`) VALUES
(1, NULL, NULL, NULL, NULL, NULL, '2026-07-26 09:30:30');

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` int(11) NOT NULL,
  `citizen_id` int(11) DEFAULT NULL,
  `officer_id` int(11) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `priority` varchar(50) DEFAULT 'medium',
  `image` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'pending',
  `rating` int(1) DEFAULT NULL,
  `rating_feedback` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reports`
--

INSERT INTO `reports` (`id`, `citizen_id`, `officer_id`, `title`, `description`, `location`, `category`, `priority`, `image`, `status`, `rating`, `rating_feedback`, `created_at`) VALUES
(1, 1, 6, 'تسرب مياه في شارع رئيسي', 'تسرب مياه في شارع رئيسي الان ', 'شارع فلسطين حارة محمد', 'Water Problem', 'High', '', 'assigned', 5, 'مشكورين', '2026-07-26 09:39:36');

-- --------------------------------------------------------

--
-- Table structure for table `report_comments`
--

CREATE TABLE `report_comments` (
  `id` int(11) NOT NULL,
  `report_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `comment_text` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `report_comments`
--

INSERT INTO `report_comments` (`id`, `report_id`, `user_id`, `comment`, `comment_text`, `created_at`) VALUES
(1, 1, 1, NULL, 'يجب حل المشكلة بسرعة', '2026-07-26 09:42:30'),
(2, 1, 7, 'تم حل المشكلة بنجاح شكرا', NULL, '2026-07-26 10:47:26');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `fullname` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(50) NOT NULL DEFAULT 'citizen',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `email`, `phone`, `password`, `role`, `created_at`) VALUES
(1, 'Saleem', 'saleem@gmail.com', '0592711500', '2005', 'citizen', '2026-07-26 09:19:24'),
(2, 'ADMIN', 'saleem11@gmail.com', '0592711501', '2005', 'officer', '2026-07-26 09:19:24'),
(3, 'المشرف العام', 'Rahaf@gmail.com', '0590000002', '2007', 'supervisor', '2026-07-26 09:19:24'),
(5, 'مدير النظام', 'saleem5@smartcity.com', '0590000000', '2005', 'admin', '2026-07-26 09:19:24'),
(6, 'دانيال الخالد - طوارئ', 'daniel.emergency@smartcity.com', '0590000004', '2005', 'officer', '2026-07-26 09:19:24'),
(7, 'عمر الشريف - طوارئ', 'omar.ambulance@smartcity.com', '0590000005', '2005', 'officer', '2026-07-26 09:19:24');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `citizens`
--
ALTER TABLE `citizens`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `report_comments`
--
ALTER TABLE `report_comments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `citizens`
--
ALTER TABLE `citizens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `report_comments`
--
ALTER TABLE `report_comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
