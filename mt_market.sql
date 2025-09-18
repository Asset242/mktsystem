-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 18, 2025 at 03:34 PM
-- Server version: 10.6.19-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `mt_market`
--

-- --------------------------------------------------------

--
-- Table structure for table `transaction_logs`
--

CREATE TABLE `transaction_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `msisdn` varchar(30) NOT NULL,
  `activation` tinyint(1) DEFAULT NULL,
  `productID` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `timestamp_ms` bigint(20) DEFAULT NULL,
  `event_time` datetime DEFAULT NULL,
  `trxId` varchar(100) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transaction_logs`
--

INSERT INTO `transaction_logs` (`id`, `msisdn`, `activation`, `productID`, `description`, `timestamp_ms`, `event_time`, `trxId`, `name`, `created_at`) VALUES
(1, '2348102326583', 1, '23410220000028102', 'Success', 1618408913277, '2021-04-14 15:01:53', 'QUIBNXT8K8XRNACZIA49RBJIPITKJVT', 'Examprimed', '2025-09-18 11:41:33'),
(3, '2348102326583', 1, '23410220000028102', 'Success', 1618408913277, '2021-04-14 15:01:53', 'QUIBNXT8K8XRNACZIA49RBJIPITKJVO', 'Examprimed', '2025-09-18 11:44:31'),
(5, '2348102326583', 1, '23410220000028102', 'Success', 1618408913277, '2021-04-14 15:01:53', 'QUIBNXT8K8XRNACZIA49RBJIPITKYVO', 'Examprimed', '2025-09-18 11:45:11'),
(6, '2348102326583', 1, '23410220000028102', 'Success', 1618408913277, '2021-04-14 15:01:53', 'QUIBNXT8K8X1NACZIA49RBJIPITKYVO', 'Examprimed', '2025-09-18 11:45:24'),
(8, '2348102326583', 1, '23410220000028102', 'Success', 1618408913277, '2021-04-14 15:01:53', 'QUIBNXT8K8X1NAZIA49RBJIPITKYVO', 'Examprimed', '2025-09-18 11:45:45'),
(9, '2348102326583', 1, '23410220000028102', 'Success', 1618408913277, '2021-04-14 15:01:53', 'QUIBPXT8K8X1NAZIA49RBJIPITKYVO', 'Screenclass', '2025-09-18 11:48:33'),
(11, '2348102326583', 1, '2341020000028102', 'Success', 1618408913277, '2021-04-14 15:01:53', 'QUIBPXT8K8X1NAZIA49RBJIPITKpVO', 'Brainbuilder', '2025-09-18 11:54:45');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `transaction_logs`
--
ALTER TABLE `transaction_logs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_trx` (`trxId`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `transaction_logs`
--
ALTER TABLE `transaction_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
