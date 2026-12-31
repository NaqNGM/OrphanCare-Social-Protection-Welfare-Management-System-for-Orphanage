-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 28, 2026 at 05:10 AM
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
-- Database: `orphancaredb`
--

-- --------------------------------------------------------

--
-- Table structure for table `welfare assessment`
--

CREATE TABLE `welfare assessment` (
  `assessment-id` int(10) NOT NULL,
  `application_id` int(10) NOT NULL,
  `assessed_by` int(10) NOT NULL,
  `household_income` decimal(10,2) NOT NULL,
  `num_dependents` int(2) NOT NULL,
  `housing_status` varchar(30) NOT NULL,
  `parent_status` varchar(30) NOT NULL,
  `welfare-score` decimal(5,2) NOT NULL,
  `priority_level` varchar(10) NOT NULL,
  `notes` varchar(1000) NOT NULL,
  `assessed_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `welfare assessment`
--
ALTER TABLE `welfare assessment`
  ADD PRIMARY KEY (`assessment-id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
