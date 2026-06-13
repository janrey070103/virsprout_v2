-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Dec 09, 2025 at 06:43 AM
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
-- Database: `virsprout_v2_db`
--
CREATE DATABASE IF NOT EXISTS `virsprout_v2_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `virsprout_v2_db`;

-- --------------------------------------------------------

--
-- Table structure for table `admin_notifications`
--

CREATE TABLE `admin_notifications` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) NOT NULL COMMENT 'donation, signup, volunteer, etc.',
  `reference_id` int(11) DEFAULT NULL COMMENT 'ID of related record',
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_notifications`
--

INSERT INTO `admin_notifications` (`id`, `admin_id`, `message`, `type`, `reference_id`, `is_read`, `created_at`) VALUES
(1, 1, 'New user signed up: Jan Rey U. Gorre (yanri070103@gmail.com)', 'signup', 1, 1, '2025-11-26 02:19:24'),
(2, 1, 'New volunteer application from Jan Rey U. Gorre (Individual) for event: VIRLANIE FAITH FARM BAGO CITY, NEGROS OCC.', 'volunteer', 1, 1, '2025-11-26 03:53:21'),
(3, 1, 'New resource need donation: Canned goods (23 units) for \'Canned goods\' from Jan Rey U. Gorre', 'donation', 1, 1, '2025-11-26 06:52:05'),
(4, 1, 'New in-kind donation: Sardines (50 cans) from Jan Rey U. Gorre - Drop-off', 'donation', 2, 1, '2025-11-26 07:00:36'),
(5, 1, 'New in-kind donation: T-shirt (30 pcs) from Jan Rey U. Gorre - Pick-up requested', 'donation', 3, 1, '2025-11-26 07:02:33'),
(6, 1, 'New in-kind donation: Toothbrush and Toothpaste (100 boxes) from Jan Rey U. Gorre - Drop-off', 'donation', 4, 1, '2025-11-26 07:03:49'),
(7, 1, 'New in-kind donation: Notebook (150 pcs) from Jan Rey U. Gorre - Drop-off', 'donation', 5, 1, '2025-11-26 07:04:38'),
(8, 1, 'New in-kind donation: Paracetamol (100 boxes) from Jan Rey U. Gorre - Drop-off', 'donation', 6, 1, '2025-11-26 07:05:33'),
(9, 1, 'New in-kind donation: Speaker (5 pcs) from Jan Rey U. Gorre - Pick-up requested', 'donation', 7, 1, '2025-11-26 07:07:05'),
(10, 1, 'New in-kind donation: Office Chair (10 pcs) from Jan Rey U. Gorre - Drop-off', 'donation', 8, 1, '2025-11-26 07:07:43'),
(11, 1, 'New in-kind donation: Necklace (100 pcs) from Jan Rey U. Gorre - Pick-up requested', 'donation', 9, 1, '2025-11-26 07:11:27'),
(12, 1, 'New message from Jan Rey U. Gorre: admin goodafternoon...', 'message', 12, 1, '2025-11-26 07:39:56'),
(13, 1, 'New user signed up: Alteyah Marree Hausan (hausanalteyahmarree@gmail.com)', 'signup', 2, 1, '2025-11-26 07:45:01'),
(14, 1, 'New user signed up: John Lloyd Romano (johnlloyd.romano10@gmail.com)', 'signup', 3, 1, '2025-11-26 07:49:05'),
(15, 1, 'New user signed up: Meljah Feve R. Soliva (tintinsoliva1995@gmail.com)', 'signup', 4, 1, '2025-11-26 07:55:00'),
(16, 1, 'New volunteer application from Alteyah Marree Hausan (Organization: 4MULA) for event: THE MAGIC OF CHRISTMAS: Virlanie FAITH celebrates with gratitude', 'volunteer', 2, 1, '2025-11-26 08:30:49'),
(17, 4, 'New volunteer application from Alteyah Marree Hausan (Organization: 4MULA) for event: THE MAGIC OF CHRISTMAS: Virlanie FAITH celebrates with gratitude', 'volunteer', 2, 0, '2025-11-26 08:30:49'),
(18, 5, 'New volunteer application from Alteyah Marree Hausan (Organization: 4MULA) for event: THE MAGIC OF CHRISTMAS: Virlanie FAITH celebrates with gratitude', 'volunteer', 2, 0, '2025-11-26 08:30:49'),
(19, 6, 'New volunteer application from Alteyah Marree Hausan (Organization: 4MULA) for event: THE MAGIC OF CHRISTMAS: Virlanie FAITH celebrates with gratitude', 'volunteer', 2, 0, '2025-11-26 08:30:49'),
(20, 1, 'New volunteer application from Meljah Feve R. Soliva (Organization: BSIT 4-A) for event: VIRLANIE FAITH FARM BAGO CITY, NEGROS OCC.', 'volunteer', 3, 1, '2025-11-26 08:32:08'),
(21, 4, 'New volunteer application from Meljah Feve R. Soliva (Organization: BSIT 4-A) for event: VIRLANIE FAITH FARM BAGO CITY, NEGROS OCC.', 'volunteer', 3, 0, '2025-11-26 08:32:08'),
(22, 5, 'New volunteer application from Meljah Feve R. Soliva (Organization: BSIT 4-A) for event: VIRLANIE FAITH FARM BAGO CITY, NEGROS OCC.', 'volunteer', 3, 0, '2025-11-26 08:32:08'),
(23, 6, 'New volunteer application from Meljah Feve R. Soliva (Organization: BSIT 4-A) for event: VIRLANIE FAITH FARM BAGO CITY, NEGROS OCC.', 'volunteer', 3, 0, '2025-11-26 08:32:08'),
(24, 1, 'New volunteer application from John Lloyd Romano (Organization: Red Sentinels Volleyball Team) for event: NO KID LEFT BEHIND: Virlanie FAITH launches Basic Learning Services.', 'volunteer', 4, 1, '2025-11-26 08:37:25'),
(25, 4, 'New volunteer application from John Lloyd Romano (Organization: Red Sentinels Volleyball Team) for event: NO KID LEFT BEHIND: Virlanie FAITH launches Basic Learning Services.', 'volunteer', 4, 0, '2025-11-26 08:37:25'),
(26, 5, 'New volunteer application from John Lloyd Romano (Organization: Red Sentinels Volleyball Team) for event: NO KID LEFT BEHIND: Virlanie FAITH launches Basic Learning Services.', 'volunteer', 4, 0, '2025-11-26 08:37:25'),
(27, 6, 'New volunteer application from John Lloyd Romano (Organization: Red Sentinels Volleyball Team) for event: NO KID LEFT BEHIND: Virlanie FAITH launches Basic Learning Services.', 'volunteer', 4, 0, '2025-11-26 08:37:25'),
(28, 1, 'New in-kind donation: Ice Cream (20 g) from Anonymous - Pick-up requested', 'donation', 10, 1, '2025-11-26 08:38:55'),
(29, 4, 'New in-kind donation: Ice Cream (20 g) from Anonymous - Pick-up requested', 'donation', 10, 0, '2025-11-26 08:38:55'),
(30, 5, 'New in-kind donation: Ice Cream (20 g) from Anonymous - Pick-up requested', 'donation', 10, 0, '2025-11-26 08:38:55'),
(31, 6, 'New in-kind donation: Ice Cream (20 g) from Anonymous - Pick-up requested', 'donation', 10, 0, '2025-11-26 08:38:55'),
(32, 1, 'New in-kind donation: Hello Chocolate (20 packs) from Alteyah Marree Hausan - Drop-off', 'donation', 11, 1, '2025-11-26 08:40:25'),
(33, 4, 'New in-kind donation: Hello Chocolate (20 packs) from Alteyah Marree Hausan - Drop-off', 'donation', 11, 0, '2025-11-26 08:40:25'),
(34, 5, 'New in-kind donation: Hello Chocolate (20 packs) from Alteyah Marree Hausan - Drop-off', 'donation', 11, 0, '2025-11-26 08:40:25'),
(35, 6, 'New in-kind donation: Hello Chocolate (20 packs) from Alteyah Marree Hausan - Drop-off', 'donation', 11, 0, '2025-11-26 08:40:25'),
(36, 1, 'New financial donation: ₱2,000.00 from Alteyah Marree Hausan via UnionBank', 'donation', 12, 1, '2025-11-26 08:40:57'),
(37, 4, 'New financial donation: ₱2,000.00 from Alteyah Marree Hausan via UnionBank', 'donation', 12, 0, '2025-11-26 08:40:57'),
(38, 5, 'New financial donation: ₱2,000.00 from Alteyah Marree Hausan via UnionBank', 'donation', 12, 0, '2025-11-26 08:40:57'),
(39, 6, 'New financial donation: ₱2,000.00 from Alteyah Marree Hausan via UnionBank', 'donation', 12, 0, '2025-11-26 08:40:57');

-- --------------------------------------------------------

--
-- Table structure for table `admin_users`
--

CREATE TABLE `admin_users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `role` enum('super_admin','staff') DEFAULT 'staff',
  `archived` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_users`
--

INSERT INTO `admin_users` (`id`, `username`, `name`, `password`, `email`, `role`, `archived`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'Erica M. Velasco', '$2y$10$CIJN7KbKzz1LfDeZLC6xT.ftvsESDR0BRL6M7AP/g9hpt/rDMKHle', 'admin@virsprout.com', 'super_admin', 0, '2025-11-06 03:34:09', '2025-11-26 02:03:45'),
(4, 'staff1', 'James Opu-an', '$2y$10$mqpnv80e36TYeJW12hWOX.JFhXxPY3S9dS/E2S6SBWIm6AdUq4TQS', 'staff1@virsprout.com', 'staff', 0, '2025-11-26 08:21:15', '2025-11-26 08:21:15'),
(5, 'staff2', 'Ana Lou Del Sol', '$2y$10$GqTLxTksIrKtt/TLb9ly3OakHIwD3/SCy06ERSjtR.zf7cm5ss2aS', 'staff2@virsprout.com', 'staff', 0, '2025-11-26 08:22:05', '2025-11-26 08:22:05'),
(6, 'staff3', 'Michelle De Pedro', '$2y$10$jBQY9w.QWHAdO5XlTNw3L.lJ8DD6l6wZ3PEjKk4mj0.n6A8D9VhaS', 'staff3@virsprout.con', 'staff', 0, '2025-11-26 08:22:53', '2025-11-26 08:22:53');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `user_type` varchar(20) DEFAULT NULL,
  `action` varchar(255) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `user_type`, `action`, `details`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 5, 'admin', 'Created Event', 'Event: HIRAYA MANAWARI: Hopes, Dreams and Confidence for the Virlanie FAITH Women\'s Group', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-02 04:12:55'),
(2, 5, 'admin', 'Updated Event', 'Event ID: 1 - Status: upcoming', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-02 04:24:31'),
(3, 5, 'admin', 'Updated Event', 'Event ID: 1 - Status: upcoming', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-03 04:32:52'),
(4, 5, 'admin', 'Created Event', 'Event: Charity Marathon for a cause', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-03 04:37:22'),
(5, 5, 'admin', 'Updated Event', 'Event ID: 1 - Status: finished', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-03 04:37:36'),
(6, 5, 'admin', 'Updated Volunteer Status', 'Volunteer ID: 3 - Status: approved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-03 04:53:43'),
(7, 5, 'admin', 'Created Event', 'Event: HACLEAN', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-03 06:31:28'),
(8, 5, 'admin', 'Created Update', 'Update: Happy Birthday to our wonderful Board of Trustees member, Ms. Rose Jessica Octaviano!', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-05 04:52:24'),
(9, 5, 'admin', 'Archived User Account', 'User ID: 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-05 06:17:08'),
(10, 5, 'admin', 'Updated Volunteer Status', 'Volunteer ID: 4 - Status: approved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-05 13:17:55'),
(11, 1, 'admin', 'Created Event', 'Event: Fun run for a cause', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-06 11:23:04'),
(12, 1, 'admin', 'Updated Volunteer Status', 'Volunteer ID: 5 - Status: approved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-06 11:29:42'),
(13, 1, 'admin', 'Archived Event', 'Event ID: 1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-08 07:22:40'),
(14, 1, 'admin', 'Restored Event', 'Event ID: 1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-08 07:22:46'),
(15, 1, 'admin', 'Updated Volunteer Status', 'Volunteer ID: 7 - Status: approved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-08 07:23:08'),
(16, 1, 'admin', 'Archived Volunteer', 'Volunteer ID: 5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-08 07:23:18'),
(17, 17, 'user', 'Logout', 'User logged out: conefusionicecream@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-08 07:54:21'),
(18, 17, 'user', 'Logout', 'User logged out: conefusionicecream@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-08 08:06:15'),
(19, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-08 08:09:24'),
(20, 17, 'user', 'Logout', 'User logged out: conefusionicecream@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-08 08:24:10'),
(21, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-08 08:25:56'),
(22, 1, 'user', 'Logout', 'User logged out: Unknown', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-08 09:15:49'),
(23, 8, 'user', 'Logout', 'User logged out: raygor@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-08 09:22:51'),
(24, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-08 09:25:54'),
(25, 1, 'user', 'Logout', 'User logged out: Unknown', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-08 09:32:49'),
(26, 18, 'user', 'Logout', 'User logged out: verdaderojm31@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-08 09:43:08'),
(27, 17, 'user', 'Logout', 'User logged out: conefusionicecream@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-09 02:50:48'),
(28, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-09 04:03:37'),
(29, 17, 'user', 'Logout', 'User logged out: conefusionicecream@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-09 04:14:19'),
(30, 1, 'admin', 'Created Update', 'Update: HAPPY TEACHER\'S DAY!', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-09 04:15:15'),
(31, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-09 04:16:45'),
(32, 17, 'user', 'Logout', 'User logged out: conefusionicecream@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-09 04:19:00'),
(33, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-09 04:20:34'),
(34, 17, 'user', 'Logout', 'User logged out: conefusionicecream@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 06:07:54'),
(35, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 06:16:03'),
(36, 19, 'user', 'Logout', 'User logged out: delicanoaldrin06@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 06:22:31'),
(37, 19, 'user', 'Logout', 'User logged out: delicanoaldrin06@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 12:50:49'),
(38, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 12:51:59'),
(39, 19, 'user', 'Logout', 'User logged out: delicanoaldrin06@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 04:38:49'),
(40, 1, 'admin', 'Created Event', 'Event: A DREAM FULFILLED: Virlanie FAITH ODC and FAITH Farm come together for anniversary celebration', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 05:30:30'),
(41, 1, 'admin', 'Updated Event', 'Event ID: 5 - Status: upcoming', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 05:31:42'),
(42, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 05:31:57'),
(43, 19, 'user', 'Logout', 'User logged out: delicanoaldrin06@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 05:32:38'),
(44, 20, 'user', 'Logout', 'User logged out: randolfsuba4@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 06:20:10'),
(45, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 08:12:39'),
(46, 17, 'user', 'Logout', 'User logged out: conefusionicecream@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 08:15:03'),
(47, 1, 'admin', 'Created Staff Account', 'Staff: xtian (xtian@visprout.com)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 11:47:41'),
(48, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 11:47:52'),
(49, 2, 'admin', 'Created Event', 'Event: GROWTH AND LEARNING: Another school year begins at the Open Day Center.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 11:55:04'),
(50, 2, 'admin', 'Created Update', 'Update: Happy Birthday to our dear Founder and President, Kuya Dominique Lemay!', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 11:59:08'),
(51, 2, 'admin', 'Logout', 'Admin logged out: xtian@visprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 11:59:44'),
(52, 20, 'user', 'Logout', 'User logged out: randolfsuba4@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 12:01:10'),
(53, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 12:52:12'),
(54, 20, 'user', 'Logout', 'User logged out: randolfsuba4@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 12:55:37'),
(55, 2, 'admin', 'Logout', 'Admin logged out: xtian@visprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 13:04:05'),
(56, 20, 'user', 'Logout', 'User logged out: randolfsuba4@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 13:08:22'),
(57, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 13:09:50'),
(58, 19, 'user', 'Logout', 'User logged out: delicanoaldrin06@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 13:12:07'),
(59, 2, 'admin', 'Logout', 'Admin logged out: xtian@visprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 13:17:04'),
(60, 8, 'user', 'Logout', 'User logged out: raygor@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 14:18:17'),
(61, 17, 'user', 'Logout', 'User logged out: conefusionicecream@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-11 18:48:13'),
(62, 19, 'user', 'Logout', 'User logged out: delicanoaldrin06@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 05:14:52'),
(63, 19, 'user', 'Logout', 'User logged out: delicanoaldrin06@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 05:15:09'),
(64, 21, 'user', 'Logout', 'User logged out: hausanalteyahmarree@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 05:51:50'),
(65, 17, 'user', 'Logout', 'User logged out: conefusionicecream@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 05:52:14'),
(66, 1, 'admin', 'Updated Volunteer Status', 'Volunteer ID: 9 - Status: approved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 05:55:03'),
(67, 1, 'admin', 'Created Event', 'Event: PLASTICS FOR RICE: Arlyn\'s eco-errand to utilize the Farm\'s plastic waste.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 05:58:22'),
(68, 1, 'admin', 'Archived User Account', 'User ID: 20', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 05:59:58'),
(69, 1, 'admin', 'Restored User Account', 'User ID: 20', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 06:00:06'),
(70, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 06:03:00'),
(71, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 09:15:38'),
(72, 20, 'user', 'Logout', 'User logged out: randolfsuba4@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-12 09:20:10'),
(73, 1, 'admin', 'Changed Password', 'Admin changed their password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 02:43:15'),
(74, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 02:43:19'),
(75, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 03:26:13'),
(76, 20, 'user', 'Logout', 'User logged out: randolfsuba4@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 03:33:07'),
(77, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 03:40:38'),
(78, 17, 'user', 'Logout', 'User logged out: conefusionicecream@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 03:52:28'),
(79, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 04:04:38'),
(80, 1, 'admin', 'Archived Event', 'Event ID: 3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 04:05:56'),
(81, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 04:06:08'),
(82, 20, 'user', 'Logout', 'User logged out: randolfsuba4@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 04:10:55'),
(83, 1, 'admin', 'Updated Volunteer Status', 'Volunteer ID: 11 - Status: approved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 04:11:26'),
(84, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 04:15:32'),
(85, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 04:44:15'),
(86, 17, 'user', 'Logout', 'User logged out: conefusionicecream@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 04:47:53'),
(87, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 05:07:49'),
(88, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 06:13:06'),
(89, 1, 'user', 'Logout', 'User logged out: aagawinto845@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 06:34:14'),
(90, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 06:35:42'),
(91, 21, 'user', 'Logout', 'User logged out: hausanalteyahmarree@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 07:38:29'),
(92, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 07:45:42'),
(93, 21, 'user', 'Logout', 'User logged out: hausanalteyahmarree@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 07:56:10'),
(94, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 07:58:43'),
(95, 21, 'user', 'Logout', 'User logged out: hausanalteyahmarree@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 09:16:11'),
(96, 21, 'user', 'Logout', 'User logged out: hausanalteyahmarree@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 09:17:24'),
(97, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 09:22:45'),
(98, 20, 'user', 'Logout', 'User logged out: randolfsuba4@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 09:24:21'),
(99, 1, 'admin', 'Updated Volunteer Status', 'Volunteer ID: 12 - Status: approved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 09:25:16'),
(100, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 09:25:29'),
(101, 20, 'user', 'Logout', 'User logged out: randolfsuba4@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 09:27:45'),
(102, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 09:29:11'),
(103, 20, 'user', 'Logout', 'User logged out: randolfsuba4@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 09:31:04'),
(104, 23, 'user', 'Logout', 'User logged out: lanceabella001@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 09:36:07'),
(105, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 09:37:12'),
(106, 23, 'user', 'Logout', 'User logged out: lanceabella001@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 09:38:13'),
(107, 2, 'admin', 'Updated Volunteer Status', 'Volunteer ID: 13 - Status: approved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 09:38:55'),
(108, 2, 'admin', 'Logout', 'Admin logged out: xtian@visprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 09:38:59'),
(109, 23, 'user', 'Logout', 'User logged out: lanceabella001@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-13 09:41:03'),
(110, 20, 'user', 'Logout', 'User logged out: randolfsuba4@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 06:11:49'),
(111, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 06:23:52'),
(112, 20, 'user', 'Logout', 'User logged out: randolfsuba4@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 07:45:30'),
(113, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 07:52:52'),
(114, 17, 'user', 'Logout', 'User logged out: conefusionicecream@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 07:53:24'),
(115, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 08:07:31'),
(116, 20, 'user', 'Logout', 'User logged out: randolfsuba4@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 08:13:59'),
(117, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 08:42:53'),
(118, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-14 10:21:37'),
(119, 20, 'user', 'Logout', 'User logged out: randolfsuba4@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 01:37:58'),
(120, 20, 'user', 'Logout', 'User logged out: randolfsuba4@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 03:00:16'),
(121, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 03:03:12'),
(122, 25, 'user', 'Logout', 'User logged out: virlaniefaithinc@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 03:11:25'),
(123, 25, 'user', 'Logout', 'User logged out: virlaniefaithinc@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 03:16:06'),
(124, 25, 'user', 'Logout', 'User logged out: virlaniefaithinc@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 03:17:48'),
(125, 10, 'user', 'Logout', 'User logged out: miranashiraishi@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 03:18:38'),
(126, 10, 'user', 'Logout', 'User logged out: miranashiraishi@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 03:18:52'),
(127, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 03:45:19'),
(128, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 03:47:50'),
(129, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 03:48:35'),
(130, 20, 'user', 'Logout', 'User logged out: randolfsuba4@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 03:52:00'),
(131, 20, 'user', 'Logout', 'User logged out: randolfsuba4@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 07:47:52'),
(132, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', '2025-11-15 11:17:47'),
(133, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 12:56:02'),
(134, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 12:59:53'),
(135, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 16:16:09'),
(136, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-15 16:51:20'),
(137, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 01:44:20'),
(138, 1, 'admin', 'Updated Volunteer Status', 'Volunteer ID: 14 - Status: approved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 01:45:36'),
(139, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 01:45:40'),
(140, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 02:10:33'),
(141, 1, 'admin', 'Archived Event', 'Event ID: 2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 02:11:48'),
(142, 1, 'admin', 'Archived Event', 'Event ID: 4', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 02:12:03'),
(143, 1, 'admin', 'Archived Event', 'Event ID: 1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 02:12:31'),
(144, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-16 02:12:38'),
(145, 1, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 02:36:18'),
(146, 1, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 03:06:19'),
(147, 27, 'user', 'Logout', 'User logged out: tintinsoliva1995@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 05:25:06'),
(148, 1, 'admin', 'Updated Volunteer Status', 'Volunteer ID: 15 - Status: approved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 05:28:19'),
(149, 1, 'admin', 'Updated Volunteer Status', 'Volunteer ID: 6 - Status: rejected', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 05:28:26'),
(150, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 05:56:10'),
(151, 27, 'user', 'Logout', 'User logged out: tintinsoliva1995@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 06:55:53'),
(152, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 06:56:56'),
(153, 1, 'admin', 'Archived User Account', 'User ID: 20', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 07:15:47'),
(154, 1, 'admin', 'Restored User Account', 'User ID: 20', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 07:15:54'),
(155, 1, 'admin', 'Staff Account Deactivated', 'Staff ID: 2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 07:35:27'),
(156, 1, 'admin', 'Staff Account Activated', 'Staff ID: 2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 07:35:35'),
(157, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 10:55:32'),
(158, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 13:19:09'),
(159, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '192.168.1.12', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Mobile Safari/537.36', '2025-11-17 13:29:31'),
(160, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '192.168.1.13', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 13:30:21'),
(161, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '192.168.1.13', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 13:45:29'),
(162, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '192.168.1.13', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-17 13:48:42'),
(163, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '192.168.1.13', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-18 15:51:42'),
(164, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-20 07:22:44'),
(165, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-21 04:43:58'),
(166, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-22 06:12:46'),
(167, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-22 06:14:22'),
(168, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-22 06:14:48'),
(169, 21, 'user', 'Logout', 'User logged out: hausanalteyahmarree@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-22 06:25:01'),
(170, 1, 'admin', 'Updated Volunteer Status', 'Volunteer ID: 16 - Status: approved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-22 06:30:10'),
(171, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-22 06:33:59'),
(172, 21, 'user', 'Logout', 'User logged out: hausanalteyahmarree@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-22 07:08:11'),
(173, 1, 'admin', 'Created Staff Account', 'Staff: staff123 (staffadmin@gmail.com)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-22 07:20:49'),
(174, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-22 07:20:57'),
(175, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-22 10:17:43'),
(176, 21, 'user', 'Logout', 'User logged out: hausanalteyahmarree@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-22 10:47:37'),
(177, 1, 'admin', 'Updated Volunteer Status', 'Volunteer ID: 17 - Status: approved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-22 10:50:59'),
(178, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-23 08:00:28'),
(179, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-23 08:58:56'),
(180, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-24 06:38:49'),
(181, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-24 14:27:52'),
(182, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 03:24:27'),
(183, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 03:39:11'),
(184, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 03:55:01'),
(185, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 07:09:59'),
(186, 10, 'user', 'Logout', 'User logged out: miranashiraishi@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 07:11:02'),
(187, 20, 'user', 'Logout', 'User logged out: randolfsuba4@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 07:11:19'),
(188, 29, 'user', 'Logout', 'User logged out: kurtsimonclaridad00@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 07:14:34'),
(189, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 07:14:59'),
(190, 20, 'user', 'Logout', 'User logged out: randolfsuba4@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 07:16:33'),
(191, 26, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 07:20:47'),
(192, 1, 'admin', 'Archived User Account', 'User ID: 28', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 07:28:37'),
(193, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 07:45:14'),
(194, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-25 07:46:19'),
(195, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 01:59:02'),
(196, 1, 'admin', 'Created Event', 'Event: LITTLE BY LITTLE, BIT BY BIT: Help trickles in for Virlanie FAITH', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 02:16:22'),
(197, 1, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 02:19:47'),
(198, 1, 'admin', 'Created Event', 'Event: HEALTHY BODIES, HAPPY HEARTS: Virlanie FAITH celebrates National Nutrition Month', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 02:24:57'),
(199, 1, 'admin', 'Created Event', 'Event: THE MAGIC OF CHRISTMAS: Virlanie FAITH celebrates with gratitude', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 02:33:55'),
(200, 1, 'admin', 'Archived Update', 'Update ID: 3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 02:34:12'),
(201, 1, 'admin', 'Restored Update', 'Update ID: 3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 02:34:19'),
(202, 1, 'admin', 'Created Update', 'Update: DINNER SERVED WITH A SIDE OF KINDNESS: BACA\'s Dinner for A Cause for Virlanie FAITH', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 02:40:46'),
(203, 1, 'admin', 'Created Update', 'Update: Happy Birthday to our wonderful Board of Trustees member, Ms. Rose Jessica Octaviano!', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 02:42:37'),
(204, 1, 'admin', 'Created Event', 'Event: VIRLANIE FAITH FARM BAGO CITY, NEGROS OCC.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 02:52:47'),
(205, 1, 'admin', 'Updated Event', 'Event ID: 4 - Status: upcoming', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 02:54:14'),
(206, 1, 'admin', 'Created Event', 'Event: NO KID LEFT BEHIND: Virlanie FAITH launches Basic Learning Services.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 03:08:52'),
(207, 1, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 03:18:09'),
(208, 1, 'admin', 'Updated Event', 'Event ID: 5 - Status: upcoming', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 03:33:39'),
(209, 1, 'admin', 'Updated Event', 'Event ID: 5 - Status: upcoming', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 03:39:46'),
(210, 1, 'admin', 'Updated Event', 'Event ID: 5 - Status: upcoming', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 03:49:49'),
(211, 1, 'admin', 'Updated Event', 'Event ID: 3 - Status: upcoming', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 03:50:37'),
(212, 1, 'admin', 'Updated Event', 'Event ID: 4 - Status: upcoming', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 03:52:58'),
(213, 1, 'admin', 'Updated Volunteer Status', 'Volunteer ID: 1 - Status: approved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 03:53:32'),
(214, 1, 'admin', 'Updated Event', 'Event ID: 3 - Status: upcoming', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 03:59:25'),
(215, 1, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 07:28:47'),
(216, 1, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 07:40:26'),
(217, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 07:40:50'),
(218, 2, 'user', 'Logout', 'User logged out: hausanalteyahmarree@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 07:45:04'),
(219, 3, 'user', 'Logout', 'User logged out: johnlloyd.romano10@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 07:49:08'),
(220, 4, 'user', 'Logout', 'User logged out: tintinsoliva1995@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 07:55:12'),
(221, 1, 'admin', 'Created Staff Account', 'Staff: staff1 (staff1@virsprout.com)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 08:21:15'),
(222, 1, 'admin', 'Created Staff Account', 'Staff: staff2 (staff2@virsprout.com)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 08:22:05'),
(223, 1, 'admin', 'Created Staff Account', 'Staff: staff3 (staff3@virsprout.con)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 08:22:53'),
(224, 1, 'admin', 'Updated Volunteer Status', 'Volunteer ID: 2 - Status: approved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 08:31:01'),
(225, 2, 'user', 'Logout', 'User logged out: hausanalteyahmarree@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 08:31:18'),
(226, 1, 'admin', 'Updated Volunteer Status', 'Volunteer ID: 3 - Status: approved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 08:32:30'),
(227, 4, 'user', 'Logout', 'User logged out: tintinsoliva1995@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 08:32:46'),
(228, 1, 'admin', 'Updated Volunteer Status', 'Volunteer ID: 4 - Status: approved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 08:37:44');
INSERT INTO `audit_logs` (`id`, `user_id`, `user_type`, `action`, `details`, `ip_address`, `user_agent`, `created_at`) VALUES
(229, 3, 'user', 'Logout', 'User logged out: johnlloyd.romano10@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 08:39:17'),
(230, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 08:53:36'),
(231, 2, 'user', 'Logout', 'User logged out: hausanalteyahmarree@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 08:53:59'),
(232, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 09:19:03'),
(233, 2, 'user', 'Logout', 'User logged out: hausanalteyahmarree@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 09:19:27'),
(234, 2, 'user', 'Logout', 'User logged out: hausanalteyahmarree@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-26 11:07:33'),
(235, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-28 08:41:48'),
(236, 1, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-28 10:36:02'),
(237, 1, 'user', 'Logout', 'User logged out: yanri070103@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-02 04:24:57'),
(238, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-02 04:26:36'),
(239, 1, 'admin', 'Logout', 'Admin logged out: admin@virsprout.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-12-05 08:06:42');

-- --------------------------------------------------------

--
-- Table structure for table `charity_updates`
--

CREATE TABLE `charity_updates` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `author_id` int(11) NOT NULL,
  `author_name` varchar(255) NOT NULL,
  `date_posted` datetime DEFAULT current_timestamp(),
  `archived` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `charity_updates`
--

INSERT INTO `charity_updates` (`id`, `title`, `content`, `image`, `attachment`, `author_id`, `author_name`, `date_posted`, `archived`, `created_at`, `updated_at`) VALUES
(2, 'HAPPY TEACHER\'S DAY!', 'Today, we honor all teachers who dedicate their lives to shaping minds and hearts. Their patience, understanding, and guidance leave an impression that extends far beyond the classroom, influencing these youth to dream, strive, and achieve.\r\nEven though this year’s celebration falls on a weekend, we cannot let the day pass without shining the spotlight on  Ms. Ann. She is more than just our teacher; she is a mother figure whose care and compassion continue to nurture her learners at the Open Day Center. Thank you, Ms. Ann, for being a teacher, mentor, and second mom to those entrusted to your care. \r\nAlongside Ms. Ann, we also extend our heartfelt gratitude to our DepEd ALS Coordinator, Ms. Jenny Cantollino, for her constant support for the Virlanie FAITH learners. Your presence has bolstered not only the quality of education but also their confidence through your encouragement.\r\nOur thanks also go to the educators among our staff, as well as to the teachers in our partner schools and institutions. Your dedication and influence continue to inspire the youth entrusted to us.\r\nHappy Teacher’s Day!\r\n--The Open Day Center (ODC) in Bacolod City is one of Virlanie FAITH\'s two major projects.  Through the ODC, we provide support and opportunities for marginalized and at-risk children and youth. We run three main programs here: the Independent Living Program (ILP), where we equip young adults with essential life skills to help them transition into self-sufficiency; the Education Program, where we offer learning opportunities such as the Alternative Learning System (ALS) so that out-of-school youth can continue their studies; and Basic Services, where we provide case management and medical support not only to our beneficiaries but also to the community.--\r\n--The Virlanie FAITH Farm is a residential facility in Bago City, set on\r\n an organic farm, where we care for and empower young people with mental disabilities and special needs. Currently, the farm has 20 resident-members --', 'image_1762661715_6910155342a05.jpg', NULL, 1, 'Admin', '2025-11-09 04:14:00', 0, '2025-11-09 04:15:15', '2025-11-09 04:15:15'),
(3, 'Happy Birthday to our dear Founder and President, Kuya Dominique Lemay!', 'Whether it\'s sharing a good laugh with the staff or meaningful moments with our Farm residents, you make sure that Virlanie FAITH runs with heart and purpose. Your decades of dedication to social work have only deepened your resolve to help street children and care for our special-needs residents like family.\r\nThank you for leading with compassion!\r\nWishing you joy, health, and blessings today and always!', 'image_1762862348_6913250c4ab15.jpg', NULL, 2, 'Admin', '2025-11-11 11:55:00', 0, '2025-11-11 11:59:08', '2025-11-26 02:34:19'),
(4, 'DINNER SERVED WITH A SIDE OF KINDNESS: BACA\'s Dinner for A Cause for Virlanie FAITH', 'Last June 27, 2025, the Bacolod Academy for Culinary Arts (BACA) held its much-anticipated Dinner for a Cause: Banquet Gourmande at Benjamin Hall, with Virlanie FAITH as this year’s chosen beneficiary.\r\nThe evening was a true culinary showcase, with student-chefs presenting gourmet renditions of beloved favorites, from appetizers to drinks and desserts, each dish crafted with creativity.\r\nAs the event\'s beneficiary, Virlanie FAITH was able to share about our two core programs: the Open Day Center (ODC) and the FAITH Farm, and how we care for our children, youth, and street families. Guests also enjoyed special performances from the ODC\'s Hiraya Women’s Group and FAITH Farm residents.\r\nThank you to the talented chefs, organizers, and everyone at BACA for choosing to support our cause. Your generosity helps us continue building brighter futures for the beneficiaries we serve. \r\nThank you to our founder and President, Dominique Lemay for being present, our Vice President, Dr. Salve Regina Jesena, for the moving speech about Virlanie FAITH, our former staff, Elmeer Calimpos and Ranel Legaspi, for serenading the guests, and to our former student volunteer, Nigel Barredo, for sharing your personal experience with Virlanie FAITH, and to our hardworking staff, for the steadfast support of our beneficiaries who performed at the event. \r\n--The Open Day Center (ODC) in Bacolod City is one of two major programs for Virlanie FAITH, Inc. The ODC provides support and opportunities for marginalized and at-risk children and youth. It operates three sub- programs: the Independent Living Program (ILP), which equips young adults with essential life skills to transition into self-sufficiency, and the Education Program, which offers learning opportunities, including ALS (Alternative Learning System), to ensure that out-of-school youth can continue their education, and Basic Services that provide medical support and case management to the beneficiaries and the community.--', 'image_1764124846_692668ae38918.jpg', NULL, 1, 'Admin', '2025-11-26 02:38:00', 0, '2025-11-26 02:40:46', '2025-11-26 02:40:46'),
(5, 'Happy Birthday to our wonderful Board of Trustees member, Ms. Rose Jessica Octaviano!', 'Thank you for the light you shine on Virlanie FAITH! Wishing you joy, health, and blessings on your special day, Ms. Jet!\r\nLove,\r\nYour Virlanie FAITH Family', 'image_1764124957_6926691d806fb.jpg', NULL, 1, 'Admin', '2025-11-26 02:40:00', 0, '2025-11-26 02:42:37', '2025-11-26 02:42:37');

-- --------------------------------------------------------

--
-- Table structure for table `chat_conversations`
--

CREATE TABLE `chat_conversations` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `subject` varchar(255) DEFAULT 'General Inquiry',
  `status` enum('open','closed') DEFAULT 'open',
  `last_message_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chat_conversations`
--

INSERT INTO `chat_conversations` (`id`, `user_id`, `subject`, `status`, `last_message_at`, `created_at`, `updated_at`) VALUES
(12, 1, 'General Inquiry', 'open', '2025-12-02 04:26:09', '2025-11-26 07:39:56', '2025-12-02 04:26:09');

-- --------------------------------------------------------

--
-- Table structure for table `chat_messages`
--

CREATE TABLE `chat_messages` (
  `id` int(11) NOT NULL,
  `conversation_id` int(11) NOT NULL,
  `sender_type` enum('user','admin') NOT NULL,
  `sender_id` int(11) NOT NULL,
  `sender_name` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chat_messages`
--

INSERT INTO `chat_messages` (`id`, `conversation_id`, `sender_type`, `sender_id`, `sender_name`, `message`, `is_read`, `created_at`) VALUES
(1, 12, 'user', 1, 'Jan Rey U. Gorre', 'admin goodafternoon', 1, '2025-11-26 07:39:56'),
(2, 12, 'admin', 1, 'Erica M. Velasco', 'hi good afternoon', 1, '2025-11-26 08:46:20'),
(3, 12, 'admin', 1, 'Erica M. Velasco', 'hi', 1, '2025-12-02 04:26:09');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `contact` varchar(100) DEFAULT NULL,
  `favorite_size` varchar(10) DEFAULT NULL,
  `purchase_history` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`purchase_history`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `documents`
--

CREATE TABLE `documents` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `filename` varchar(255) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `donations`
--

CREATE TABLE `donations` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `donation_type` enum('in-kind','resource','financial','anonymous') DEFAULT NULL,
  `category` enum('Food','Clothes','Medicines','Hygiene','School Supplies','Other','Hygiene Kits','Medicine','Electronics','Furniture','Others','Financial') DEFAULT NULL,
  `item_name` varchar(255) DEFAULT NULL,
  `sub_category` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `unit_of_measurement` varchar(50) DEFAULT NULL,
  `preferred_date` date DEFAULT NULL,
  `mode_of_payment` enum('GCash','UnionBank','Other') DEFAULT NULL,
  `payment_method_id` int(11) DEFAULT NULL,
  `transaction_ref` varchar(255) DEFAULT NULL,
  `proof_path` varchar(255) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `status` enum('pending','received','used','completed') DEFAULT 'pending',
  `request_type` enum('pick-up','drop-off') DEFAULT 'drop-off',
  `pickup_address` text DEFAULT NULL,
  `archived` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `donations`
--

INSERT INTO `donations` (`id`, `user_id`, `donation_type`, `category`, `item_name`, `sub_category`, `description`, `quantity`, `unit_of_measurement`, `preferred_date`, `mode_of_payment`, `payment_method_id`, `transaction_ref`, `proof_path`, `amount`, `status`, `request_type`, `pickup_address`, `archived`, `created_at`) VALUES
(1, 1, 'resource', 'Food', 'Canned goods', NULL, 'Resource need donation for: Canned goods (Resource ID: 4)', 23, NULL, '2025-12-01', NULL, NULL, NULL, NULL, NULL, 'pending', 'drop-off', NULL, 0, '2025-11-26 06:52:04'),
(2, 1, 'in-kind', 'Food', 'Sardines', 'Dry Goods', '', 50, 'cans', '2025-11-29', NULL, NULL, NULL, NULL, NULL, 'pending', 'drop-off', NULL, 0, '2025-11-26 07:00:36'),
(3, 1, 'in-kind', 'Clothes', 'T-shirt', NULL, '', 30, 'pcs', '2025-11-30', NULL, NULL, NULL, NULL, NULL, 'pending', 'pick-up', 'Metro Hospital, Barangay Estefania Bacolod City', 0, '2025-11-26 07:02:33'),
(4, 1, 'in-kind', 'Hygiene Kits', 'Toothbrush and Toothpaste', NULL, '', 100, 'boxes', '2025-11-28', NULL, NULL, NULL, NULL, NULL, 'pending', 'drop-off', NULL, 0, '2025-11-26 07:03:49'),
(5, 1, 'in-kind', 'School Supplies', 'Notebook', NULL, '', 150, 'pcs', '2025-12-01', NULL, NULL, NULL, NULL, NULL, 'pending', 'drop-off', NULL, 0, '2025-11-26 07:04:38'),
(6, 1, 'in-kind', 'Medicine', 'Paracetamol', NULL, '', 100, 'boxes', '2025-12-03', NULL, NULL, NULL, NULL, NULL, 'pending', 'drop-off', NULL, 0, '2025-11-26 07:05:33'),
(7, 1, 'in-kind', 'Electronics', 'Speaker', NULL, '', 5, 'pcs', '2025-12-13', NULL, NULL, NULL, NULL, NULL, 'pending', 'pick-up', 'Lopues East, Bacolod City', 0, '2025-11-26 07:07:05'),
(8, 1, 'in-kind', 'Furniture', 'Office Chair', NULL, '', 10, 'pcs', '2025-12-03', NULL, NULL, NULL, NULL, NULL, 'pending', 'drop-off', NULL, 0, '2025-11-26 07:07:43'),
(9, 1, 'in-kind', 'Others', 'Necklace', 'Jewelry', '', 100, 'pcs', '2025-12-25', NULL, NULL, NULL, NULL, NULL, 'pending', 'pick-up', 'Sm City, Bacolod', 0, '2025-11-26 07:11:27'),
(10, NULL, 'in-kind', 'Food', 'Ice Cream', 'Wet Goods', 'Feed for kids in Virlanie Faith Inc.', 20, 'g', '2025-11-30', NULL, NULL, NULL, NULL, NULL, 'pending', 'pick-up', 'Beside STIWNU Gate', 0, '2025-11-26 08:38:55'),
(11, 2, 'in-kind', 'Food', 'Hello Chocolate', 'Dry Goods', 'Hello Chocolate for Kids', 20, 'packs', '2025-12-01', NULL, NULL, NULL, NULL, NULL, 'pending', 'drop-off', NULL, 0, '2025-11-26 08:40:25'),
(12, 2, 'financial', 'Financial', NULL, NULL, 'Financial donation via UnionBank. Transaction Ref: 4827638236', NULL, NULL, NULL, 'UnionBank', 1, '4827638236', 'proof_6926bd19c5426_1764146457.png', 2000.00, 'used', 'drop-off', NULL, 0, '2025-11-26 08:40:57');

-- --------------------------------------------------------

--
-- Table structure for table `donation_usage_reports`
--

CREATE TABLE `donation_usage_reports` (
  `id` int(11) NOT NULL,
  `donation_id` int(11) NOT NULL,
  `used_for` varchar(255) NOT NULL COMMENT 'Brief title of usage (e.g., "Food Distribution at Barangay Hope")',
  `usage_description` text DEFAULT NULL COMMENT 'Detailed narrative of how the donation was used',
  `distribution_date` date DEFAULT NULL COMMENT 'When the donation was distributed/used',
  `location` varchar(255) DEFAULT NULL COMMENT 'Where the donation was used',
  `event_id` int(11) DEFAULT NULL COMMENT 'Link to events table if donation was used for a specific event',
  `program_name` varchar(255) DEFAULT NULL COMMENT 'Name of the program/initiative',
  `num_beneficiaries` int(11) DEFAULT 0 COMMENT 'Number of people/families who benefited',
  `beneficiary_type` varchar(100) DEFAULT NULL COMMENT 'Type of beneficiaries (e.g., "Families", "Children", "Seniors")',
  `impact_description` text DEFAULT NULL COMMENT 'Description of the impact created',
  `photos` text DEFAULT NULL COMMENT 'JSON array of photo filenames',
  `documents` text DEFAULT NULL COMMENT 'JSON array of document filenames',
  `reported_by` int(11) DEFAULT NULL COMMENT 'Admin ID who created this report',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Stores transparency reports showing how donations were used';

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `category` varchar(50) DEFAULT 'Community',
  `status` enum('upcoming','ongoing','completed','cancelled') DEFAULT 'upcoming',
  `image1` varchar(255) DEFAULT NULL,
  `image2` varchar(255) DEFAULT NULL,
  `image3` varchar(255) DEFAULT NULL,
  `image4` varchar(255) DEFAULT NULL,
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `capacity` int(11) DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `archived` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`id`, `title`, `description`, `location`, `province`, `city`, `category`, `status`, `image1`, `image2`, `image3`, `image4`, `start_date`, `end_date`, `capacity`, `image_url`, `image_path`, `archived`, `created_at`, `updated_at`) VALUES
(1, 'LITTLE BY LITTLE, BIT BY BIT: Help trickles in for Virlanie FAITH', 'Yesterday, the Virlanie FAITH Farm received 100 native chicks from the Provincial Veterinary Office after they heard about the livestock losses we suffered during Typhoon Tino. These chicks will play a big part in helping us replenish what was lost and begin rebuilding our small farm ecosystem.\r\nWe’re deeply grateful for this support, and for those who have started reaching out. Last Friday, volunteers from Colegio Sta. Ana in Victorias City travelled all the way to the farm in Bago City to help with cleanup operations and to spend time with our residents-  a separate post on their visit is coming soon.\r\nEvery bit of help brings us one step closer to recovery. Thank you for thinking of Virlanie FAITH. \r\n--The Virlanie FAITH Farm is a residential facility in Bago City, set on\r\n an organic farm, where we care for and empower young people with mental disabilities and special needs. Currently, the farm has 20 resident-members --', 'Bago City', NULL, NULL, 'Community', 'completed', 'event_1764123382_1_692662f61b515.jpg', 'event_1764123382_2_692662f61c176.jpg', 'event_1764123382_3_692662f61c7b8.jpg', 'event_1764123382_4_692662f61cd32.jpg', '2025-11-25 08:00:00', '2025-11-25 17:00:00', 1, NULL, NULL, 0, '2025-11-26 02:16:22', '2025-11-26 03:52:22'),
(2, 'HEALTHY BODIES, HAPPY HEARTS: Virlanie FAITH celebrates National Nutrition Month', 'July is National Nutrition Month in the Philippines, a much-anticipated time in schools for its fun and meaningful activities...and Virlanie FAITH is proud to join the celebration! \r\nWith the theme “Food and Nutrition Security, Maging Priority! Sapat na Pagkain, Karapatan Natin!”, we highlight that access to nutritious food is a right, not a privilege.\r\nYesterday, our Educ Program learners and the Hiraya Women’s Group enjoyed activities that were both creative and educational, like headdress-making using natural materials and the hilarious (and spicy!) Vegetable Roulette. We closed the day with a high-energy Zumba session, reinforcing that good nutrition goes hand in hand with an active lifestyle. \r\nOur gratitude goes out to our dedicated staff: Ms. Ann del Sol of the Educ Program, Mommy Joy Vinco of the Hiraya Women\'s Group, Ms. Michelle de Pedro, our Social Worker, and our interns for making our Nutrition Month celebration one to remember.\r\n--The Open Day Center (ODC) in Bacolod City is one of two major programs for Virlanie FAITH, Inc. The ODC provides support and opportunities for marginalized and at-risk children and youth. It operates three sub- programs: the Independent Living Program (ILP), which equips young adults with essential life skills to transition into self-sufficiency, and the Education Program, which offers learning opportunities, including ALS (Alternative Learning System), to ensure that out-of-school youth can continue their education, and Basic Services that provide medical support and case management to the beneficiaries and the community.--', 'Open Day Center (ODC) in Bacolod City', NULL, NULL, 'Community', 'completed', 'event_1764123897_1_692664f961315.jpg', 'event_1764123897_2_692664f961c99.jpg', 'event_1764123897_3_692664f9626d7.jpg', 'event_1764123897_4_692664f962d2a.jpg', '2025-07-31 08:00:00', '2025-07-31 17:00:00', 20, NULL, NULL, 0, '2025-11-26 02:24:57', '2025-11-26 03:52:22'),
(3, 'THE MAGIC OF CHRISTMAS: Virlanie FAITH celebrates with gratitude', 'We are excited to celebrate the holiday season with our children this coming December 14! Thanks to the generosity of our sponsors and donors, the kids will enjoy a festive meal, snacks, refreshments, and special gifts to bring home.\r\n\r\nWe extend our heartfelt gratitude to STI West Negros University for hosting the event for the second year in a row. Their support—providing the venue, entertainment, and personal kits—helps make this celebration even more meaningful.\r\n\r\nThis event embodies the true spirit of Christmas: giving, connection, and joy. Our Virlanie FAITH team is preparing for a wonderful day filled with smiles and holiday cheer.', 'STI West Negros University', NULL, NULL, 'Community', 'upcoming', 'event_1764124435_1_6926671374285.jpg', NULL, NULL, NULL, '2025-12-14 08:00:00', '2025-12-14 17:00:00', 10, NULL, NULL, 0, '2025-11-26 02:33:55', '2025-11-26 03:59:25'),
(4, 'VIRLANIE FAITH FARM BAGO CITY, NEGROS OCC.', 'Rebuilding the FAITH Farm will take time and steady support. Donations of roofing materials, farm supplies, and seeds for replanting can help our residents and staff regain stability and restore the routines disrupted by Typhoon Tino.', 'Virlanie FAITH Farm- Villa Cristeta 1, Brgy Ma-ao, Bago City', NULL, NULL, 'Volunteer Drive', 'upcoming', 'event_1764125567_1_69266b7fcf8ae.jpg', NULL, NULL, NULL, '2025-11-29 10:00:00', '2025-11-29 17:00:00', 30, NULL, NULL, 0, '2025-11-26 02:52:47', '2025-11-26 03:52:58'),
(5, 'NO KID LEFT BEHIND: Virlanie FAITH launches Basic Learning Services.', 'Education remains the heart of Virlanie FAITH’s mission. This year, we are excited to begin a new cycle of our Basic Learning Services (BLS) program—an initiative designed to equip our youth with the academic readiness they need to succeed.\r\n\r\nWhile we continue offering the Alternative Learning System (ALS) for Elementary and Junior High School levels at the Open Day Center—and supporting learners pursuing Senior High School and College—we have seen that many beneficiaries need additional preparation. Many come from challenging backgrounds and have not yet reached the required competency levels to thrive in formal schooling.\r\n\r\nThe BLS Program aims to bridge this gap. Weekly classes will focus on strengthening essential literacy skills such as Reading, Writing, Comprehension, and Mathematics. Sessions will be held every Wednesday, 9 AM–3 PM, at the Open Day Center, and will be facilitated by Ms. Ann del Sol. This year’s program will run for 45 sessions across 10 months, giving learners the foundation they need to pass entrance exams and continue their education confidently.', 'Open Day Center (ODC) in Bacolod City', NULL, NULL, 'Community', 'upcoming', 'event_1764126532_1_69266f44ac526.jpg', NULL, NULL, NULL, '2026-01-04 08:00:00', '2026-01-04 17:00:00', 10, NULL, NULL, 0, '2025-11-26 03:08:52', '2025-11-26 03:52:22');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `from_role` enum('admin','user') DEFAULT NULL,
  `type` enum('email','update','inapp') DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `status` enum('queued','sent','seen') DEFAULT 'queued',
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `from_role`, `type`, `title`, `message`, `status`, `is_read`, `created_at`) VALUES
(1, 1, NULL, '', NULL, 'New event: HEALTHY BODIES, HAPPY HEARTS: Virlanie FAITH celebrates National Nutrition Month on Jul 31, 2025', 'queued', 0, '2025-11-26 02:24:57'),
(2, 1, NULL, '', NULL, 'New event: THE MAGIC OF CHRISTMAS: Virlanie FAITH celebrates with gratitude on Dec 14, 2025', 'queued', 0, '2025-11-26 02:33:55'),
(3, 1, NULL, '', NULL, 'New update posted: DINNER SERVED WITH A SIDE OF KINDNESS: BACA\'s Dinner for A Cause for Virlanie FAITH', 'queued', 0, '2025-11-26 02:40:46'),
(4, 1, NULL, '', NULL, 'New update posted: Happy Birthday to our wonderful Board of Trustees member, Ms. Rose Jessica Octaviano!', 'queued', 0, '2025-11-26 02:42:37'),
(5, 1, NULL, '', NULL, 'New event: VIRLANIE FAITH FARM BAGO CITY, NEGROS OCC. on Nov 29, 2025', 'queued', 0, '2025-11-26 02:52:47'),
(6, 1, NULL, '', NULL, 'New event: NO KID LEFT BEHIND: Virlanie FAITH launches Basic Learning Services. on Jan 04, 2026', 'queued', 0, '2025-11-26 03:08:52'),
(7, 1, NULL, '', NULL, 'Your volunteer registration for \"VIRLANIE FAITH FARM BAGO CITY, NEGROS OCC.\" has been submitted and is pending approval.', 'queued', 0, '2025-11-26 03:53:21'),
(8, 1, NULL, '', NULL, 'Your volunteer application for \'VIRLANIE FAITH FARM BAGO CITY, NEGROS OCC.\' has been approved! 🎉', 'queued', 0, '2025-11-26 03:53:32'),
(9, 2, NULL, '', NULL, 'Your volunteer registration for \"THE MAGIC OF CHRISTMAS: Virlanie FAITH celebrates with gratitude\" has been submitted and is pending approval.', 'queued', 0, '2025-11-26 08:30:49'),
(10, 2, NULL, '', NULL, 'Your volunteer application for \'THE MAGIC OF CHRISTMAS: Virlanie FAITH celebrates with gratitude\' has been approved! 🎉', 'queued', 0, '2025-11-26 08:31:01'),
(11, 4, NULL, '', NULL, 'Your volunteer registration for \"VIRLANIE FAITH FARM BAGO CITY, NEGROS OCC.\" has been submitted and is pending approval.', 'queued', 0, '2025-11-26 08:32:08'),
(12, 4, NULL, '', NULL, 'Your volunteer application for \'VIRLANIE FAITH FARM BAGO CITY, NEGROS OCC.\' has been approved! 🎉', 'queued', 0, '2025-11-26 08:32:30'),
(13, 3, NULL, '', NULL, 'Your volunteer registration for \"NO KID LEFT BEHIND: Virlanie FAITH launches Basic Learning Services.\" has been submitted and is pending approval.', 'queued', 0, '2025-11-26 08:37:25'),
(14, 3, NULL, '', NULL, 'Your volunteer application for \'NO KID LEFT BEHIND: Virlanie FAITH launches Basic Learning Services.\' has been approved! 🎉', 'queued', 0, '2025-11-26 08:37:44'),
(15, 1, NULL, '', NULL, 'Admin replied to your message: hi good afternoon...', 'queued', 0, '2025-11-26 08:46:20'),
(16, 2, NULL, '', NULL, 'Financial donation of ₱2,000.00 has been used for its intended purpose.', 'queued', 0, '2025-11-26 10:55:00'),
(17, 1, NULL, '', NULL, 'Admin replied to your message: hi...', 'queued', 0, '2025-12-02 04:26:09');

-- --------------------------------------------------------

--
-- Table structure for table `otp_codes`
--

CREATE TABLE `otp_codes` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `code` varchar(6) DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `used` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `otp_codes`
--

INSERT INTO `otp_codes` (`id`, `user_id`, `code`, `expires_at`, `used`) VALUES
(6, 4, '900564', '2025-11-01 04:25:45', 0),
(7, 4, '079349', '2025-11-01 04:25:53', 1),
(8, 7, '209300', '2025-11-01 18:35:08', 1),
(9, 8, '250985', '2025-11-01 18:41:41', 1),
(10, 10, '793175', '2025-11-05 11:11:02', 0),
(11, 10, '592053', '2025-11-05 11:42:47', 0),
(12, 11, '368327', '2025-11-05 13:25:03', 1),
(13, 10, '179619', '2025-11-06 09:48:57', 1),
(14, 12, '182500', '2025-11-06 12:11:00', 1),
(15, 13, '827337', '2025-11-08 07:02:49', 0),
(16, 14, '646426', '2025-11-08 07:02:52', 0),
(17, 15, '934007', '2025-11-08 07:03:28', 0),
(18, 16, '890186', '2025-11-08 07:05:04', 0),
(19, 17, '972655', '2025-11-08 07:09:52', 1),
(20, 18, '095812', '2025-11-08 09:50:12', 1),
(21, 19, '356543', '2025-11-10 06:30:15', 1),
(22, 20, '525243', '2025-11-11 06:24:35', 1),
(23, 21, '694468', '2025-11-12 05:56:22', 1),
(24, 22, '070483', '2025-11-13 06:24:14', 1),
(25, 23, '102764', '2025-11-13 09:42:59', 1),
(26, 24, '305440', '2025-11-14 07:49:28', 0),
(27, 26, '326184', '2025-11-15 03:54:45', 1),
(28, 26, '145346', '2025-11-15 03:55:25', 1),
(29, 27, '026563', '2025-11-17 05:14:56', 1),
(30, 21, '335536', '2025-11-22 06:28:07', 1),
(31, 28, '896733', '2025-11-25 04:03:38', 0),
(32, 26, '820714', '2025-11-25 04:07:06', 0),
(33, 26, '901196', '2025-11-25 04:07:11', 0),
(34, 29, '990731', '2025-11-25 07:22:25', 1),
(35, 26, '557010', '2025-11-25 15:34:59', 1),
(36, 1, '402549', '2025-11-26 02:29:03', 1),
(37, 2, '201225', '2025-11-26 07:53:40', 1),
(38, 3, '214194', '2025-11-26 07:56:51', 1),
(39, 4, '394448', '2025-11-26 08:00:10', 1);

-- --------------------------------------------------------

--
-- Table structure for table `payment_methods`
--

CREATE TABLE `payment_methods` (
  `id` int(11) NOT NULL,
  `method_type` enum('bank','gcash') NOT NULL,
  `method_name` varchar(100) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `account_name` varchar(255) DEFAULT NULL,
  `account_number` varchar(100) DEFAULT NULL,
  `swift_code` varchar(50) DEFAULT NULL,
  `branch_name` varchar(255) DEFAULT NULL,
  `gcash_name` varchar(255) DEFAULT NULL,
  `gcash_number` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment_methods`
--

INSERT INTO `payment_methods` (`id`, `method_type`, `method_name`, `is_active`, `account_name`, `account_number`, `swift_code`, `branch_name`, `gcash_name`, `gcash_number`, `created_at`, `updated_at`) VALUES
(1, 'bank', 'UnionBank', 1, 'Virlanie FAITH, Inc.', '000210033290', 'UBPHPHMM', 'Banago Branch', NULL, NULL, '2025-11-15 02:51:06', '2025-11-15 03:48:29'),
(2, 'gcash', 'GCash', 1, NULL, NULL, NULL, NULL, 'Virlanie FAITH Inc.', '09772648523', '2025-11-15 02:51:06', '2025-11-15 02:51:06');

-- --------------------------------------------------------

--
-- Table structure for table `po_items`
--

CREATE TABLE `po_items` (
  `id` int(11) NOT NULL,
  `po_id` int(11) NOT NULL,
  `shoe_id` int(11) NOT NULL,
  `size` varchar(10) NOT NULL,
  `color` varchar(50) NOT NULL,
  `qty` int(11) NOT NULL,
  `cost_price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `purchase_orders`
--

CREATE TABLE `purchase_orders` (
  `id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `total_cost` decimal(12,2) NOT NULL,
  `status` enum('pending','completed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `resource_needs`
--

CREATE TABLE `resource_needs` (
  `id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `category` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `target_qty` int(11) DEFAULT NULL,
  `current_qty` int(11) DEFAULT 0,
  `deadline` date DEFAULT NULL,
  `archived` tinyint(1) DEFAULT 0,
  `status` enum('active','completed','archived') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resource_needs`
--

INSERT INTO `resource_needs` (`id`, `title`, `category`, `description`, `target_qty`, `current_qty`, `deadline`, `archived`, `status`, `created_at`) VALUES
(1, 'Plywood sheets', 'Materials', 'for walls, temporary shelters, or roof repairs', 200, 0, '0000-00-00', 0, 'active', '2025-11-26 06:26:37'),
(2, 'Galvanized iron sheets', 'Materials', 'for roofing', 200, 0, '0000-00-00', 0, 'active', '2025-11-26 06:27:59'),
(3, 'rice ', 'Food', '', 20, 0, '2025-12-31', 0, 'active', '2025-11-26 06:49:46'),
(4, 'Canned goods', 'Food', '', 150, 23, '2025-12-31', 0, 'active', '2025-11-26 06:50:26'),
(5, 'Clean Drinking Water', 'Food', '', 30, 0, '2025-12-31', 0, 'active', '2025-11-26 06:51:07'),
(6, 'Used Clothes', 'Clothes', '', 30, 0, '2025-12-15', 0, 'active', '2025-11-26 06:53:10'),
(7, 'Toothpastes', 'Hygiene Kits', '', 50, 0, '2025-12-16', 0, 'active', '2025-11-26 06:53:47'),
(8, 'Pencils', 'School Supplies', '', 15, 0, '2025-11-30', 0, 'active', '2025-11-26 06:54:12'),
(9, 'Biogesic', 'Medicine', '', 50, 0, '2026-01-31', 0, 'active', '2025-11-26 06:54:54'),
(10, 'Used Micro USB Charger', 'Electronics', '', 5, 0, '2025-11-30', 0, 'active', '2025-11-26 06:55:36'),
(11, 'Plastic Tables', 'Furniture', '', 10, 0, '2025-12-13', 0, 'active', '2025-11-26 06:56:16');

-- --------------------------------------------------------

--
-- Table structure for table `shoes`
--

CREATE TABLE `shoes` (
  `id` int(11) NOT NULL,
  `model_name` varchar(255) NOT NULL,
  `brand` varchar(100) NOT NULL,
  `gender` enum('Men','Women','Unisex','Kids') NOT NULL,
  `category` varchar(100) NOT NULL,
  `cost_price` decimal(10,2) NOT NULL,
  `selling_price` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shoe_variants`
--

CREATE TABLE `shoe_variants` (
  `id` int(11) NOT NULL,
  `shoe_id` int(11) NOT NULL,
  `size` varchar(10) NOT NULL,
  `color` varchar(50) NOT NULL,
  `stock_qty` int(11) NOT NULL DEFAULT 0,
  `location` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `contact` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(150) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `email_verified` tinyint(1) DEFAULT 0,
  `google_id` varchar(255) DEFAULT NULL,
  `oauth_provider` varchar(50) DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `barangay` varchar(100) DEFAULT NULL,
  `address_detail` varchar(255) DEFAULT NULL,
  `profile_img` varchar(255) DEFAULT NULL,
  `archived` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `email_verified`, `google_id`, `oauth_provider`, `province`, `city`, `barangay`, `address_detail`, `profile_img`, `archived`, `created_at`) VALUES
(1, 'Jan Rey U. Gorre', 'yanri070103@gmail.com', '$2y$10$bFoULpdo1HixMm8EQF1wDunCByOLWrDwfZf.7wBGe8sj7cytiDSai', 1, '114044515778324401999', 'google', 'Negros Occidental', 'City of Bacolod', 'Tangub', 'San Lorenzo Homes Block 12 Lot 13', 'profile_1_1764319367.gif', 0, '2025-11-26 02:19:03'),
(2, 'Alteyah Marree Hausan', 'hausanalteyahmarree@gmail.com', '$2y$10$cYr0pKXXJFCH4IIE9LDq4Of7mUqmCgV038ROa0lXZXbPyfVeaYscO', 1, NULL, NULL, 'Negros Occidental', 'City of Bacolod', 'Estefania', 'Rosal', 'profile_2_1764156226.jpg', 0, '2025-11-26 07:43:40'),
(3, 'John Lloyd Romano', 'johnlloyd.romano10@gmail.com', '$2y$10$WDtZMCg3rZZr4rxV4rV4WehhtnMtWpqBP3c9KKB8YQfM1.Y15W7dm', 1, NULL, NULL, 'Negros Occidental', 'City of Bacolod', 'Taculing', 'Paglaum', NULL, 0, '2025-11-26 07:46:51'),
(4, 'Meljah Feve R. Soliva', 'tintinsoliva1995@gmail.com', '$2y$10$5uV8Z3ZpwFErAZ.PJLqLNugICGi4tbAYS5CNjPA0/T//UN2yTYTKi', 1, NULL, NULL, 'Negros Occidental', 'City of Bacolod', 'Estefania', 'Lopues St.', NULL, 0, '2025-11-26 07:50:10');

-- --------------------------------------------------------

--
-- Table structure for table `volunteers`
--

CREATE TABLE `volunteers` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `volunteer_type` enum('individual','organization') DEFAULT 'individual',
  `full_name` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `organization_name` varchar(255) DEFAULT NULL,
  `num_members` int(11) DEFAULT NULL,
  `organization_type` varchar(100) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `event_id` int(11) DEFAULT NULL,
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` enum('pending','approved','rejected','archived') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `volunteers`
--

INSERT INTO `volunteers` (`id`, `user_id`, `volunteer_type`, `full_name`, `email`, `phone`, `organization_name`, `num_members`, `organization_type`, `message`, `event_id`, `applied_at`, `created_at`, `updated_at`, `status`) VALUES
(1, 1, 'individual', NULL, NULL, NULL, '', 0, '', NULL, 4, '2025-11-26 03:53:21', '2025-11-26 03:53:21', '2025-11-26 03:53:32', 'approved'),
(2, 2, 'organization', NULL, NULL, NULL, '4MULA', 4, 'Educational Institution', NULL, 3, '2025-11-26 08:30:49', '2025-11-26 08:30:49', '2025-11-26 08:31:01', 'approved'),
(3, 4, 'organization', NULL, NULL, NULL, 'BSIT 4-A', 13, 'Educational Institution', NULL, 4, '2025-11-26 08:32:08', '2025-11-26 08:32:08', '2025-11-26 08:32:30', 'approved'),
(4, 3, 'organization', NULL, NULL, NULL, 'Red Sentinels Volleyball Team', 8, 'Student Organization', NULL, 5, '2025-11-26 08:37:25', '2025-11-26 08:37:25', '2025-11-26 08:37:44', 'approved');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_notifications`
--
ALTER TABLE `admin_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_admin_id` (`admin_id`),
  ADD KEY `idx_is_read` (`is_read`),
  ADD KEY `idx_type` (`type`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_admin_unread` (`admin_id`,`is_read`,`created_at`);

--
-- Indexes for table `admin_users`
--
ALTER TABLE `admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username_2` (`username`),
  ADD UNIQUE KEY `email_2` (`email`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_user_type` (`user_type`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `charity_updates`
--
ALTER TABLE `charity_updates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_date_posted` (`date_posted`),
  ADD KEY `idx_archived` (`archived`);

--
-- Indexes for table `chat_conversations`
--
ALTER TABLE `chat_conversations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_last_message` (`last_message_at`);

--
-- Indexes for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_conversation_id` (`conversation_id`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_is_read` (`is_read`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_name` (`name`),
  ADD KEY `idx_favorite_size` (`favorite_size`);

--
-- Indexes for table `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `donations`
--
ALTER TABLE `donations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_donation_type` (`donation_type`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_archived` (`archived`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_preferred_date` (`preferred_date`),
  ADD KEY `idx_payment_method_id` (`payment_method_id`);

--
-- Indexes for table `donation_usage_reports`
--
ALTER TABLE `donation_usage_reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_donation_id` (`donation_id`),
  ADD KEY `idx_distribution_date` (`distribution_date`),
  ADD KEY `idx_event_id` (`event_id`),
  ADD KEY `reported_by` (`reported_by`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_start_date` (`start_date`),
  ADD KEY `idx_end_date` (`end_date`),
  ADD KEY `idx_archived` (`archived`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `otp_codes`
--
ALTER TABLE `otp_codes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_expires_at` (`expires_at`),
  ADD KEY `idx_used` (`used`);

--
-- Indexes for table `payment_methods`
--
ALTER TABLE `payment_methods`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_method_type` (`method_type`),
  ADD KEY `idx_is_active` (`is_active`);

--
-- Indexes for table `po_items`
--
ALTER TABLE `po_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_po_id` (`po_id`),
  ADD KEY `idx_shoe_id` (`shoe_id`);

--
-- Indexes for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_supplier_id` (`supplier_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `resource_needs`
--
ALTER TABLE `resource_needs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_archived` (`archived`),
  ADD KEY `idx_deadline` (`deadline`);

--
-- Indexes for table `shoes`
--
ALTER TABLE `shoes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_brand` (`brand`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_gender` (`gender`);

--
-- Indexes for table `shoe_variants`
--
ALTER TABLE `shoe_variants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_variant` (`shoe_id`,`size`,`color`),
  ADD KEY `idx_shoe_id` (`shoe_id`),
  ADD KEY `idx_size` (`size`),
  ADD KEY `idx_color` (`color`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_name` (`name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `google_id` (`google_id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_email_verified` (`email_verified`),
  ADD KEY `idx_archived` (`archived`),
  ADD KEY `idx_google_id` (`google_id`);

--
-- Indexes for table `volunteers`
--
ALTER TABLE `volunteers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_event_id` (`event_id`),
  ADD KEY `idx_status` (`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_notifications`
--
ALTER TABLE `admin_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `admin_users`
--
ALTER TABLE `admin_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=240;

--
-- AUTO_INCREMENT for table `charity_updates`
--
ALTER TABLE `charity_updates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `chat_conversations`
--
ALTER TABLE `chat_conversations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `chat_messages`
--
ALTER TABLE `chat_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `documents`
--
ALTER TABLE `documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `donations`
--
ALTER TABLE `donations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `donation_usage_reports`
--
ALTER TABLE `donation_usage_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `otp_codes`
--
ALTER TABLE `otp_codes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `payment_methods`
--
ALTER TABLE `payment_methods`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `po_items`
--
ALTER TABLE `po_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `resource_needs`
--
ALTER TABLE `resource_needs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `shoes`
--
ALTER TABLE `shoes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shoe_variants`
--
ALTER TABLE `shoe_variants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `volunteers`
--
ALTER TABLE `volunteers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `chat_conversations`
--
ALTER TABLE `chat_conversations`
  ADD CONSTRAINT `chat_conversations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD CONSTRAINT `chat_messages_ibfk_1` FOREIGN KEY (`conversation_id`) REFERENCES `chat_conversations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `documents`
--
ALTER TABLE `documents`
  ADD CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `donations`
--
ALTER TABLE `donations`
  ADD CONSTRAINT `fk_donations_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `donation_usage_reports`
--
ALTER TABLE `donation_usage_reports`
  ADD CONSTRAINT `donation_usage_reports_ibfk_1` FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `donation_usage_reports_ibfk_2` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `donation_usage_reports_ibfk_3` FOREIGN KEY (`reported_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `po_items`
--
ALTER TABLE `po_items`
  ADD CONSTRAINT `po_items_ibfk_1` FOREIGN KEY (`po_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `po_items_ibfk_2` FOREIGN KEY (`shoe_id`) REFERENCES `shoes` (`id`);

--
-- Constraints for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD CONSTRAINT `purchase_orders_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`);

--
-- Constraints for table `shoe_variants`
--
ALTER TABLE `shoe_variants`
  ADD CONSTRAINT `shoe_variants_ibfk_1` FOREIGN KEY (`shoe_id`) REFERENCES `shoes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `volunteers`
--
ALTER TABLE `volunteers`
  ADD CONSTRAINT `fk_volunteers_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_volunteers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
