-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 16, 2026 at 12:33 PM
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
-- Database: `barber_saas`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `barbershop_id` int(11) DEFAULT NULL,
  `user_type` enum('admin','barber') NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `barbershop_id`, `user_type`, `user_id`, `action`, `details`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 3, 'admin', 1, 'activate_shop', 'تم تفعيل حساب محل: المتصيت', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-22 15:25:39'),
(2, 3, 'barber', 3, 'login', 'تسجيل دخول ناجح', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 15:26:39'),
(3, 3, 'barber', 3, 'add_customer', 'تم إضافة عميل جديد: عبدو سعيد - دور رقم 1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 15:27:08'),
(4, 3, 'barber', 3, 'complete_service', 'تم إنهاء خدمة العميل رقم 1 بقيمة 100 جنيه', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 15:27:34'),
(5, 3, 'admin', 1, 'toggle_shop_status', 'تم تغيير حالة المحل إلى: inactive', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-22 15:43:55'),
(6, 0, 'admin', 1, 'logout', 'تسجيل خروج', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-22 15:47:41'),
(7, 3, 'admin', 1, 'toggle_shop_status', 'تم تغيير حالة المحل إلى: active', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-22 15:49:57'),
(8, 3, 'barber', 3, 'logout', 'تسجيل خروج', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 15:50:05'),
(9, 3, 'barber', 3, 'login', 'تسجيل دخول ناجح', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 15:50:15'),
(10, 3, 'barber', 3, 'logout', 'تسجيل خروج', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 15:50:38'),
(11, 3, 'barber', 3, 'login', 'تسجيل دخول ناجح', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 15:50:55'),
(12, 3, 'barber', 3, 'add_customer', 'تم إضافة عميل جديد: احمد محمد - دور رقم 2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 15:52:18'),
(13, 3, 'barber', 3, 'add_customer', 'تم إضافة عميل جديد: محمد - دور رقم 3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 15:52:34'),
(14, 3, 'barber', 3, 'skip_customer', 'تم تخطي العميل رقم 2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 15:52:52'),
(15, 3, 'barber', 3, 'complete_service', 'تم إنهاء خدمة العميل رقم 3 بقيمة 300 جنيه', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 15:54:00'),
(16, 0, 'admin', 1, 'logout', 'تسجيل خروج', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-22 15:55:24'),
(17, 0, 'admin', 1, 'logout', 'تسجيل خروج', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-22 15:58:45'),
(18, 4, 'barber', 4, 'login', 'تسجيل دخول ناجح', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-22 15:58:57'),
(19, 4, 'barber', 4, 'add_customer', 'تم إضافة عميل جديد: سيسي - دور رقم 1', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-22 15:59:21'),
(20, 4, 'barber', 4, 'add_customer', 'تم إضافة عميل جديد: abdo - دور رقم 2', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-22 15:59:48'),
(21, 4, 'barber', 4, 'complete_service', 'تم إنهاء خدمة العميل رقم 5 بقيمة 20 جنيه', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-22 16:00:04'),
(22, 4, 'barber', 4, 'add_customer', 'تم إضافة عميل جديد: سي - دور رقم 3', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-22 16:00:21'),
(23, 4, 'barber', 4, 'add_customer', 'تم إضافة عميل جديد: محمد - دور رقم 4', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-22 16:00:43'),
(24, 4, 'barber', 4, 'complete_service', 'تم إنهاء خدمة العميل رقم 6 بقيمة 30 جنيه', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-22 16:01:05'),
(25, 4, 'barber', 4, 'add_customer', 'تم إضافة عميل جديد: محمد1 - دور رقم 1', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-22 16:02:34'),
(26, 4, 'barber', 4, 'logout', 'تسجيل خروج', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-22 16:04:56'),
(27, 0, 'admin', 1, 'logout', 'تسجيل خروج', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-22 16:11:22'),
(28, 3, 'barber', 3, 'login', 'تسجيل دخول ناجح', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 16:57:12'),
(29, 3, 'barber', 3, 'logout', 'تسجيل خروج', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 17:11:29'),
(30, 4, 'barber', 4, 'login', 'تسجيل دخول ناجح', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 17:11:41'),
(31, 4, 'barber', 4, 'logout', 'تسجيل خروج', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 17:24:19'),
(32, 5, 'admin', 1, 'activate_shop', 'تم تفعيل حساب محل: المتصيت23233223', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-22 17:25:50'),
(33, 5, 'barber', 5, 'login', 'تسجيل دخول ناجح', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 17:26:06'),
(34, 5, 'barber', 5, 'logout', 'تسجيل خروج', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 17:26:12'),
(35, 5, 'admin', 1, 'delete_shop', 'تم حذف المحل رقم: 5', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-22 17:26:24'),
(36, 0, 'admin', 1, 'logout', 'تسجيل خروج', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-22 17:26:40'),
(37, 3, 'barber', 3, 'login', 'تسجيل دخول ناجح', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 17:27:21'),
(38, 3, 'barber', 3, 'add_customer', 'تم إضافة عميل جديد: عبدو سعيد - دور رقم 4', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 17:32:58'),
(39, 3, 'barber', 3, 'add_customer', 'تم إضافة عميل جديد: محمد - دور رقم 5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 17:38:20'),
(40, 3, 'barber', 3, 'add_customer', 'تم إضافة عميل جديد: محمداللاللا - دور رقم 6', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 17:41:11'),
(41, 3, 'barber', 3, 'skip_customer', 'تم تخطي العميل رقم 11', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 17:41:18'),
(42, 3, 'barber', 3, 'add_customer', 'تم إضافة عميل جديد: محمداللاهعاهتمةمةممةم - دور رقم 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-22 18:17:27'),
(43, 3, 'barber', 3, 'login', 'تسجيل دخول ناجح', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-24 17:06:53'),
(44, 3, 'barber', 3, 'add_customer', 'تم إضافة عميل جديد: علا فتحي فتحي - دور رقم 1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-24 17:07:41'),
(45, 0, 'admin', 1, 'logout', 'تسجيل خروج', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 17:36:54'),
(46, 3, 'barber', 3, 'login', 'تسجيل دخول ناجح', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 17:37:27'),
(47, 3, 'barber', 3, 'login', 'تسجيل دخول ناجح', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 17:39:09'),
(48, 1, 'barber', 1, 'login', 'تسجيل دخول ناجح', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 17:40:24'),
(49, 0, 'admin', 1, 'login', 'تسجيل دخول مدير', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 17:40:48'),
(50, 1, 'admin', 1, 'logout', 'تسجيل خروج', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 17:41:16'),
(51, 3, 'barber', 3, 'login', 'تسجيل دخول ناجح', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 17:41:27'),
(52, 3, 'barber', 3, 'login', 'تسجيل دخول ناجح', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 17:51:35'),
(53, 3, 'barber', 3, 'login', 'تسجيل دخول ناجح', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-24 17:56:45'),
(54, 3, 'barber', 3, 'login', 'تسجيل دخول ناجح', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 18:00:43'),
(55, 3, 'barber', 3, 'logout', 'تسجيل خروج', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-24 18:03:17'),
(56, 3, 'barber', 3, 'login', 'تسجيل دخول ناجح', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-24 18:03:26'),
(57, 3, 'barber', 3, 'logout', 'تسجيل خروج', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 18:04:27'),
(58, 0, 'admin', 1, 'login', 'تسجيل دخول مدير', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 18:04:43'),
(59, 3, 'barber', 3, 'login', 'تسجيل دخول ناجح', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 18:13:16'),
(60, 3, 'barber', 3, 'logout', 'تسجيل خروج', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 18:13:23'),
(61, 0, 'admin', 1, 'login', 'تسجيل دخول مدير', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 22:52:02'),
(62, 6, 'admin', 1, 'activate_shop', 'تم تفعيل حساب محل: الجزيره', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 22:52:12'),
(63, 6, 'admin', 1, 'toggle_shop_status', 'تم تغيير حالة المحل إلى: inactive', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 22:53:18'),
(64, 6, 'admin', 1, 'toggle_shop_status', 'تم تغيير حالة المحل إلى: active', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 22:53:25'),
(65, 6, 'barber', 6, 'login', 'تسجيل دخول ناجح', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-24 22:57:03'),
(66, 6, 'barber', 6, 'logout', 'تسجيل خروج', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-24 22:57:15'),
(67, 3, 'barber', 3, 'login', 'تسجيل دخول ناجح', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-24 22:57:33'),
(68, 3, 'barber', 3, 'login', 'تسجيل دخول ناجح', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 22:46:54'),
(69, 3, 'barber', 3, 'add_customer', 'تم إضافة عميل جديد: abdo - دور رقم 1', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 22:51:46'),
(70, 0, 'admin', 1, 'login', 'تسجيل دخول مدير', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-28 22:55:28'),
(71, 3, 'barber', 3, 'add_customer', 'تم إضافة عميل جديد: abdo - دور رقم 2', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:01:32'),
(72, 3, 'barber', 3, 'logout', 'تسجيل خروج', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:47:56'),
(73, 3, 'barber', 3, 'login', 'تسجيل دخول ناجح', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:48:16'),
(74, 1, 'barber', 1, 'login', 'تسجيل دخول ناجح', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-29 02:12:37'),
(75, 1, 'barber', 1, 'logout', 'تسجيل خروج', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-29 02:12:46'),
(76, 0, 'admin', 1, 'login', 'تسجيل دخول مدير', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-29 02:12:51'),
(77, 0, 'admin', 1, 'logout', 'تسجيل خروج', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-29 02:23:13'),
(78, 3, 'barber', 3, 'login', 'تسجيل دخول ناجح', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 03:17:38'),
(79, 3, 'barber', 3, 'logout', 'تسجيل خروج', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 04:45:57'),
(80, 3, 'barber', 3, 'login', 'تسجيل دخول ناجح', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-04-02 12:35:22');

-- --------------------------------------------------------

--
-- Table structure for table `barbershops`
--

CREATE TABLE `barbershops` (
  `id` int(11) NOT NULL,
  `shop_name` varchar(100) NOT NULL,
  `owner_name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `subscription_status` enum('active','inactive','pending') DEFAULT 'pending',
  `subscription_start` date DEFAULT NULL,
  `subscription_end` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `admin_totp_secret` text DEFAULT NULL,
  `admin_totp_enabled` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `barbershops`
--

INSERT INTO `barbershops` (`id`, `shop_name`, `owner_name`, `phone`, `username`, `password`, `email`, `address`, `subscription_status`, `subscription_start`, `subscription_end`, `created_at`, `updated_at`, `admin_totp_secret`, `admin_totp_enabled`) VALUES
(1, 'Admin System', 'System Admin', '01000000000', 'admin', '$2y$10$bqWLRZQinQYlH22TUwbJjuLOUiHNoagPucSyppehpKoJeOTdXBiqO', NULL, NULL, 'active', NULL, NULL, '2026-03-22 15:24:37', '2026-03-22 15:24:37', NULL, 0),
(3, 'El Pasha', 'احمد', '01199319888', 'admin2', '$2y$10$yHybevhIfMO5vLCUNMWWVeu44foN2y.Gmew1PPsmvdO/FATQrLkh6', 'abdosaeedashour@gmail.com', 'بركة الحاج', 'active', '2026-03-22', '2026-04-22', '2026-03-22 15:25:39', '2026-03-29 03:44:16', NULL, 0),
(4, 'جمال', 'جمال1', '01165706885', 'abdo', '$2y$10$RpUpe.qc3ih8pw0DKpc9lu3/cOGK5w8iDRTGzllQ.ZEKZw0xKzVx.', 'tito.2024start@gmail.com', 'lwv', 'active', '2026-03-22', '2026-04-22', '2026-03-22 15:58:05', '2026-03-22 15:58:05', NULL, 0),
(6, 'الجزيره', 'مكي', '01099319899', 'abdo3', '$2y$10$NG0rKlRl6TsA6OcnMKEqDOCjXh7ufJQn7PE3cTkXDDS7JfT1tKOW.', 'tito.2024start@gmail.com', 'قاعة ليلتي', 'active', '2026-03-25', '2026-04-25', '2026-03-24 22:52:12', '2026-03-24 22:53:25', NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `barbershop_settings`
--

CREATE TABLE `barbershop_settings` (
  `id` int(11) NOT NULL,
  `barbershop_id` int(11) NOT NULL,
  `timezone` varchar(50) DEFAULT 'Africa/Cairo',
  `date_format` varchar(20) DEFAULT 'Y-m-d',
  `time_format` varchar(20) DEFAULT 'H:i',
  `working_hours_start` time DEFAULT '09:00:00',
  `working_hours_end` time DEFAULT '21:00:00',
  `break_time` int(11) DEFAULT 30,
  `max_queue_per_day` int(11) DEFAULT 50,
  `notification_email` tinyint(1) DEFAULT 1,
  `theme_color` varchar(7) DEFAULT '#4F46E5'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `barbershop_settings`
--

INSERT INTO `barbershop_settings` (`id`, `barbershop_id`, `timezone`, `date_format`, `time_format`, `working_hours_start`, `working_hours_end`, `break_time`, `max_queue_per_day`, `notification_email`, `theme_color`) VALUES
(2, 3, 'Africa/Cairo', 'Y-m-d', 'H:i', '13:00:00', '10:00:00', 30, 100, 1, '#cf500c'),
(3, 4, 'Africa/Cairo', 'Y-m-d', 'H:i', '09:00:00', '21:00:00', 30, 50, 1, '#4F46E5'),
(5, 6, 'Africa/Cairo', 'Y-m-d', 'H:i', '09:00:00', '21:00:00', 30, 50, 1, '#4F46E5');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `barbershop_id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `queue_number` int(11) NOT NULL,
  `appointment_date` date NOT NULL,
  `appointment_time` time NOT NULL,
  `status` enum('waiting','in_service','completed','skipped') DEFAULT 'waiting',
  `total_amount` decimal(10,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `barbershop_id`, `customer_name`, `customer_phone`, `queue_number`, `appointment_date`, `appointment_time`, `status`, `total_amount`, `notes`, `created_at`, `updated_at`) VALUES
(1, 3, 'عبدو سعيد', '01099319899', 1, '2026-03-22', '17:26:00', 'completed', 100.00, NULL, '2026-03-22 15:27:08', '2026-03-22 15:27:34'),
(2, 3, 'احمد محمد', '01099319899', 2, '2026-03-22', '17:51:00', 'completed', 50.00, NULL, '2026-03-22 15:52:18', '2026-03-22 17:51:03'),
(3, 3, 'محمد', '01111657575', 3, '2026-03-22', '17:52:00', 'completed', 300.00, NULL, '2026-03-22 15:52:34', '2026-03-22 15:54:00'),
(4, 4, 'سيسي', '01116570688', 1, '2026-03-22', '17:58:00', 'waiting', 0.00, NULL, '2026-03-22 15:59:21', '2026-03-22 15:59:21'),
(5, 4, 'abdo', '01116570688', 2, '2026-03-22', '17:59:00', 'completed', 20.00, NULL, '2026-03-22 15:59:48', '2026-03-22 16:00:04'),
(6, 4, 'سي', '01000232983', 3, '2026-03-22', '18:00:00', 'completed', 30.00, NULL, '2026-03-22 16:00:21', '2026-03-22 16:01:05'),
(7, 4, 'محمد', '01048875874', 4, '2026-03-22', '18:00:00', 'waiting', 0.00, NULL, '2026-03-22 16:00:43', '2026-03-22 16:00:43'),
(8, 4, 'محمد1', '01048875874', 1, '2026-03-25', '18:02:00', 'waiting', 0.00, NULL, '2026-03-22 16:02:34', '2026-03-22 16:02:34'),
(10, 3, 'عبدو سعيد', '01099319899', 4, '2026-03-22', '10:00:00', 'completed', 100.00, NULL, '2026-03-22 17:32:58', '2026-03-22 17:37:33'),
(11, 3, 'محمد', '01111657576', 5, '2026-03-22', '19:38:00', 'completed', 50.00, NULL, '2026-03-22 17:38:20', '2026-03-22 17:50:53'),
(12, 3, 'محمداللاللا', '01111657535', 6, '2026-03-22', '19:40:00', 'completed', 50.00, NULL, '2026-03-22 17:41:11', '2026-03-22 17:51:21'),
(13, 3, 'محمداللاهعاهتمةمةممةم', '01116570688', 7, '2026-03-22', '18:28:00', 'completed', 50.00, NULL, '2026-03-22 18:17:27', '2026-03-22 18:19:52'),
(14, 3, 'علا فتحي فتحي 2', '01111657575', 1, '2026-03-26', '19:00:00', 'completed', 500.00, NULL, '2026-03-24 17:07:41', '2026-03-28 22:52:45'),
(15, 3, 'abdo', '01000232983', 1, '2026-03-29', '12:51:00', 'skipped', 0.00, NULL, '2026-03-28 22:51:46', '2026-03-28 22:53:19'),
(16, 3, 'abdo', '01116570688', 2, '2026-03-29', '02:01:00', 'waiting', 0.00, NULL, '2026-03-29 00:01:32', '2026-03-29 00:01:32');

-- --------------------------------------------------------

--
-- Table structure for table `failed_attempts`
--

CREATE TABLE `failed_attempts` (
  `id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `identifier` varchar(255) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `details` text DEFAULT NULL,
  `attempt_time` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `id` int(11) NOT NULL,
  `barbershop_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `invoice_number` varchar(50) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('cash','card','online') DEFAULT 'cash',
  `payment_status` enum('paid','pending','cancelled') DEFAULT 'paid',
  `service_details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invoices`
--

INSERT INTO `invoices` (`id`, `barbershop_id`, `customer_id`, `invoice_number`, `amount`, `payment_method`, `payment_status`, `service_details`, `created_at`) VALUES
(1, 3, 1, 'INV-20260322-69C00A665141E', 100.00, 'cash', 'paid', 'شعر ', '2026-03-22 15:27:34'),
(2, 3, 3, 'INV-20260322-69C010988A0CF', 300.00, 'cash', 'paid', 'عغغعع', '2026-03-22 15:54:00'),
(3, 4, 5, 'INV-20260322-69C01204567BB', 20.00, 'cash', 'paid', '', '2026-03-22 16:00:04'),
(4, 4, 6, 'INV-20260322-69C0124156693', 30.00, 'cash', 'paid', 'rvtw', '2026-03-22 16:01:05'),
(5, 3, 10, 'INV-20260322-69C028DD7B650', 100.00, 'cash', 'paid', '', '2026-03-22 17:37:33'),
(6, 3, 11, 'INV-20260322-69C02BFDEF30C', 50.00, 'cash', 'paid', '', '2026-03-22 17:50:53'),
(7, 3, 2, 'INV-20260322-69C02C070DBB9', 50.00, 'cash', 'paid', '', '2026-03-22 17:51:03'),
(8, 3, 12, 'INV-20260322-69C02C195DBB3', 50.00, 'cash', 'paid', '', '2026-03-22 17:51:21'),
(9, 3, 13, 'INV-20260322-69C032C8DE5AF', 50.00, 'cash', 'paid', 'استشوار \r\n\r\n', '2026-03-22 18:19:52'),
(10, 3, 14, 'INV-20260329-69C85BBD66D65', 500.00, 'cash', 'paid', 'فرد\r\n', '2026-03-28 22:52:45');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempt_time` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscription_requests`
--

CREATE TABLE `subscription_requests` (
  `id` int(11) NOT NULL,
  `shop_name` varchar(100) NOT NULL,
  `owner_name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `request_status` enum('pending','approved','rejected') DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subscription_requests`
--

INSERT INTO `subscription_requests` (`id`, `shop_name`, `owner_name`, `phone`, `username`, `password`, `email`, `address`, `request_status`, `admin_notes`, `created_at`, `updated_at`) VALUES
(1, 'المتصيت', 'احمد', '01099319899', 'admin2', '$2y$10$iKDTFfdxE05baQbIF8hI/OHQXadeQWA43PIaYaCRpI79fWhNU.DL2', 'abdosaeedashour@gmail.com', 'بركة الحاج', 'approved', 'تم تفعيل الحساب بواسطة المدير في 2026-03-22 17:25:39', '2026-03-22 15:13:25', '2026-03-22 15:25:39'),
(2, 'جمال', 'جمال1', '01165706885', 'abdo', '$2y$10$RpUpe.qc3ih8pw0DKpc9lu3/cOGK5w8iDRTGzllQ.ZEKZw0xKzVx.', 'tito.2024start@gmail.com', 'lwv', 'approved', 'تم تفعيل الحساب بواسطة المدير في 2026-03-22 17:58:05', '2026-03-22 15:56:28', '2026-03-22 15:58:05'),
(3, 'المتصيت222', 'احمد22', '01099319898', 'admin3', '$2y$10$/zA8CV9ZA8thaRVtOqLtEupki5WQnBoiulvW0UaBOPlIjY0KSB1ne', 'abdosaeedashour@gmail.com', 'بركة الحاج', 'rejected', 'شمال\r\n', '2026-03-22 16:54:51', '2026-03-22 16:55:29'),
(4, 'المتصيت23233223', 'احمد233', '01099319833', 'admin4', '$2y$10$cPJXHk.7Xh7T.d.zWNPgVeOzqc7rRZypha7jzDFoAOnq/9ttgI2W6', 'abdosaeedashour@gmail.com', 'بركة الحاج', 'approved', 'تم تفعيل الحساب بواسطة المدير في 2026-03-22 19:25:50', '2026-03-22 17:24:50', '2026-03-22 17:25:50'),
(5, 'الجزيره', 'مكي', '01099319899', 'abdo3', '$2y$10$NG0rKlRl6TsA6OcnMKEqDOCjXh7ufJQn7PE3cTkXDDS7JfT1tKOW.', 'tito.2024start@gmail.com', 'قاعة ليلتي', 'approved', 'تم تفعيل الحساب بواسطة المدير في 2026-03-25 00:52:12', '2026-03-24 17:51:21', '2026-03-24 22:52:12');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_barbershop` (`barbershop_id`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_date` (`created_at`);

--
-- Indexes for table `barbershops`
--
ALTER TABLE `barbershops`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `phone` (`phone`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_status` (`subscription_status`),
  ADD KEY `idx_phone` (`phone`);

--
-- Indexes for table `barbershop_settings`
--
ALTER TABLE `barbershop_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `barbershop_id` (`barbershop_id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_queue` (`barbershop_id`,`queue_number`,`appointment_date`),
  ADD KEY `idx_queue` (`barbershop_id`,`queue_number`,`status`),
  ADD KEY `idx_date` (`appointment_date`);

--
-- Indexes for table `failed_attempts`
--
ALTER TABLE `failed_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_type_identifier` (`type`,`identifier`),
  ADD KEY `idx_time` (`attempt_time`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_number` (`invoice_number`),
  ADD KEY `barbershop_id` (`barbershop_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `idx_invoice_number` (`invoice_number`),
  ADD KEY `idx_date` (`created_at`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_time` (`attempt_time`);

--
-- Indexes for table `subscription_requests`
--
ALTER TABLE `subscription_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`request_status`),
  ADD KEY `idx_phone` (`phone`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=81;

--
-- AUTO_INCREMENT for table `barbershops`
--
ALTER TABLE `barbershops`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `barbershop_settings`
--
ALTER TABLE `barbershop_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `failed_attempts`
--
ALTER TABLE `failed_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `subscription_requests`
--
ALTER TABLE `subscription_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `barbershop_settings`
--
ALTER TABLE `barbershop_settings`
  ADD CONSTRAINT `barbershop_settings_ibfk_1` FOREIGN KEY (`barbershop_id`) REFERENCES `barbershops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `customers`
--
ALTER TABLE `customers`
  ADD CONSTRAINT `customers_ibfk_1` FOREIGN KEY (`barbershop_id`) REFERENCES `barbershops` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`barbershop_id`) REFERENCES `barbershops` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `invoices_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
