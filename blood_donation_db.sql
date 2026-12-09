-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 09, 2026 at 09:18 PM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `blood_donation_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `blood_requests`
--

CREATE TABLE `blood_requests` (
  `request_id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `hospital_id` int(10) UNSIGNED NOT NULL,
  `blood_group` enum('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
  `quantity_bags` smallint(5) UNSIGNED NOT NULL,
  `status` enum('Pending','Approved','Rejected','Fulfilled','Cancelled') NOT NULL DEFAULT 'Pending',
  `request_date` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `blood_requests`
--

INSERT INTO `blood_requests` (`request_id`, `patient_id`, `hospital_id`, `blood_group`, `quantity_bags`, `status`, `request_date`) VALUES
(1, 5, 1, 'B+', 2, 'Fulfilled', '2026-12-02 20:37:09'),
(2, 11, 1, 'AB+', 2, 'Approved', '2026-12-05 20:23:34'),
(3, 4, 2, 'O+', 1, 'Fulfilled', '2026-12-08 19:25:23'),
(4, 12, 7, 'O+', 2, 'Approved', '2026-12-09 17:24:56'),
(5, 3, 1, 'B-', 1, 'Fulfilled', '2026-12-09 19:46:41'),
(6, 3, 1, 'B-', 2, 'Approved', '2026-12-09 20:12:34');

-- --------------------------------------------------------

--
-- Table structure for table `donations`
--

CREATE TABLE `donations` (
  `donation_id` int(10) UNSIGNED NOT NULL,
  `donor_id` int(10) UNSIGNED NOT NULL,
  `request_id` int(10) UNSIGNED NOT NULL,
  `recorded_by_hospital_id` int(10) UNSIGNED DEFAULT NULL,
  `donation_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `donations`
--

INSERT INTO `donations` (`donation_id`, `donor_id`, `request_id`, `recorded_by_hospital_id`, `donation_date`) VALUES
(1, 15, 3, 2, '2026-12-09'),
(2, 17, 5, 1, '2026-12-10'),
(3, 8, 6, 1, '2026-12-10');

-- --------------------------------------------------------

--
-- Table structure for table `donors`
--

CREATE TABLE `donors` (
  `donor_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `age` tinyint(3) UNSIGNED NOT NULL,
  `blood_group` enum('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
  `district` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `availability` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `donors`
--

INSERT INTO `donors` (`donor_id`, `user_id`, `age`, `blood_group`, `district`, `phone`, `availability`) VALUES
(1, 1, 24, 'A+', 'Dhaka', '01647893221', 0),
(2, 5, 24, 'O+', 'Dhaka', '+8801885208429', 1),
(3, 6, 22, 'A+', 'Dhaka', '+8801885374409', 1),
(4, 7, 28, 'B+', 'Gazipur', '+8801885329109', 1),
(5, 8, 25, 'AB+', 'Narayanganj', '+8801885885899', 1),
(6, 9, 30, 'O-', 'Khulna', '+8801419987917', 1),
(7, 10, 26, 'A-', 'Chattogram', '+8801770149663', 1),
(8, 11, 27, 'B-', 'Cumilla', '+8801844973925', 1),
(9, 12, 23, 'AB+', 'Rajshahi', '+8801622424954', 1),
(10, 20, 25, 'O+', 'Bogra', '01700000001', 1),
(11, 21, 22, 'A+', 'Dhaka', '01725555555', 0),
(12, 24, 27, 'O-', 'Rangpur', '01700000005', 1),
(13, 25, 26, 'A-', 'Barishal', '01600000007', 1),
(14, 27, 21, 'B-', 'Barishal', '01800001003', 0),
(15, 37, 26, 'O+', 'Khulna', '01700001006', 1),
(16, 40, 29, 'A-', 'Rajshahi', '01603004006', 1),
(17, 42, 29, 'B-', 'Dhaka', '01700030002', 1);

-- --------------------------------------------------------

--
-- Stand-in structure for view `donor_details`
-- (See below for the actual view)
--
CREATE TABLE `donor_details` (
`donor_id` int(10) unsigned
,`user_id` int(10) unsigned
,`name` varchar(100)
,`email` varchar(150)
,`age` tinyint(3) unsigned
,`blood_group` enum('A+','A-','B+','B-','AB+','AB-','O+','O-')
,`district` varchar(100)
,`phone` varchar(20)
,`availability` tinyint(1)
);

-- --------------------------------------------------------

--
-- Table structure for table `hospitals`
--

CREATE TABLE `hospitals` (
  `hospital_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `hospital_name` varchar(150) NOT NULL,
  `district` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hospitals`
--

INSERT INTO `hospitals` (`hospital_id`, `user_id`, `hospital_name`, `district`, `phone`) VALUES
(1, 19, 'Dhaka Medical College Hospital', 'Dhaka', '0000000000'),
(2, 29, 'Khulna Medical College Hospital', 'Khulna', '00000000001'),
(3, 30, 'Khulna 250 Bed General Hospital', 'Khulna', '00000000002'),
(4, 31, 'Sher-E-Bangla Medical College Hospital', 'Barishal', '00000000003'),
(5, 32, 'Barishal General Hospital', 'Barishal', '00000000004'),
(6, 33, 'Chattogram Medical College Hospital', 'Chattogram', '00000000005'),
(7, 34, 'Chattogram General Hospital', 'Chattogram', '00000000006'),
(8, 35, 'Rangpur Medical College and Hospital', 'Rangpur', '00000000007'),
(9, 36, 'Rangpur Community Medical College & Hospital', 'Rangpur', '00000000008'),
(10, 39, 'Rajshahi Medical College Hospital', 'Rajshahi', '01600020002');

-- --------------------------------------------------------

--
-- Stand-in structure for view `hospital_details`
-- (See below for the actual view)
--
CREATE TABLE `hospital_details` (
`hospital_id` int(10) unsigned
,`user_id` int(10) unsigned
,`name` varchar(100)
,`email` varchar(150)
,`hospital_name` varchar(150)
,`district` varchar(100)
,`phone` varchar(20)
);

-- --------------------------------------------------------

--
-- Table structure for table `patients`
--

CREATE TABLE `patients` (
  `patient_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `age` tinyint(3) UNSIGNED DEFAULT NULL,
  `blood_group` enum('A+','A-','B+','B-','AB+','AB-','O+','O-') DEFAULT NULL,
  `district` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `patients`
--

INSERT INTO `patients` (`patient_id`, `user_id`, `age`, `blood_group`, `district`, `phone`) VALUES
(1, 3, 34, NULL, 'Dhaka', '01714582301'),
(2, 13, 32, NULL, 'Dhaka', '+8801728119996'),
(3, 14, 52, 'B-', 'Gazipur', '+8801911000004'),
(4, 15, 39, 'O+', 'Khulna', '+8801711000004'),
(5, 16, 45, 'B+', 'Cumilla', '+8801811000004'),
(6, 17, 29, NULL, 'Chattogram\'', '+8801611000007'),
(7, 18, 64, NULL, 'Narayanganj', '+8801811000009'),
(8, 22, 45, 'AB-', 'Rajshahi', '01600000006'),
(9, 23, 34, 'A+', 'Rangpur', '01700000002'),
(10, 26, 48, 'O+', 'Chattogram', '01600000008'),
(11, 28, 34, 'AB+', 'Khulna', '01700330001'),
(12, 41, 55, 'A-', 'Barishal', '01802090006');

-- --------------------------------------------------------

--
-- Stand-in structure for view `patient_details`
-- (See below for the actual view)
--
CREATE TABLE `patient_details` (
`patient_id` int(10) unsigned
,`user_id` int(10) unsigned
,`name` varchar(100)
,`email` varchar(150)
,`age` tinyint(3) unsigned
,`blood_group` enum('A+','A-','B+','B-','AB+','AB-','O+','O-')
,`district` varchar(100)
,`phone` varchar(20)
);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('donor','patient','hospital','admin') NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `name`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'Sarah Zaman', 'sarahzamam5@gmail.com', '$2y$12$Tcp/JWuiRYWQlEzaePPGn.dGVyA6LP1Kkdbgy.BeveeQEqHhTXg9K', 'donor', '2026-11-18 21:31:02'),
(3, 'Roza Ahmed', 'rozahmed77@gmail.com', '$2y$12$kp2EqninnvAkYgdv8X2I4.haBqGiMy5IwJZPtC5WmeF41cppjTjwS', 'patient', '2026-11-18 22:28:18'),
(5, 'Arif Rahman', 'arifrahman1@gmail.com', '$2y$12$GRbgIL5LAVG7.CN0t9pe9eHbdiWq/6SqZDgbjg83qjcsiuRwMVWtu', 'donor', '2026-11-19 08:50:03'),
(6, 'Nusrat Jahan', 'nusratjahan5@gmail.com', '$2y$12$LynpZveoVXeoFrSQWAb.O.ezpeA2Y2Z3wWyBrjbjckhMTCNAMCXvi', 'donor', '2026-11-19 08:51:14'),
(7, 'Tanvir Ahmed', 'tanvirahmed7@gmail.com', '$2y$12$OgS6WKgF.60X9Iqh6KQPwe66Gdjs/TEgmyQvfRT4GCDtr1Y2wvz2e', 'donor', '2026-11-19 08:53:45'),
(8, 'Sabiha Islam', 'sabihaislam8@gmail.com', '$2y$12$2imouXeUnIBn/pkt5jXCj.82mSXhTd.60k8Daa2Tr5jtMlz03iE.O', 'donor', '2026-11-19 08:55:08'),
(9, 'Rafiul Hasan', 'rafiulhasan9@gmail.com', '$2y$12$w1uQrk87gRmhOLhb0wSvoup6ca7PmM5kZLXa1nviSpetYKjA68jZq', 'donor', '2026-11-19 09:01:07'),
(10, 'Farzana Karim', 'farzankarim3@gmail.com', '$2y$12$52.tzr4Kgvnn4daulq9Vxe3T37lmmVMkHKiKwLpmhjJl6425Y/Tsm', 'donor', '2026-11-19 09:02:27'),
(11, 'Mahin Chowdhury', 'mahinchow67@gmail.com', '$2y$12$d2S9sNh0Z5GgdlFhQqMA2ewc.HDqFc654K.7Z0jEQJyCwTWAiX0SS', 'donor', '2026-11-19 09:03:45'),
(12, 'Tania Sultana', 'taniasultana900@gmail.com', '$2y$12$rrEIvXZ8DcZTVea.EkfqJ.eIG/C5fxY6MGM78Lf9geC.mqr7hD0ve', 'donor', '2026-11-19 09:05:45'),
(13, 'Rima Khatun', 'rimakhatun1@gmail.com', '$2y$12$b00ChejcrBUz9w6KjR4fGOrt3NxCte.rFITeVFLDrEIO3EEAH2LB6', 'patient', '2026-11-19 09:12:24'),
(14, 'Sadia Noor', 'sadianoor88@gmail.com', '$2y$12$5XC5I4JHJSWAYprbxhKXv.osAY4pBlaXLKU09JgHedXiLmmvd0Kwm', 'patient', '2026-11-19 15:32:00'),
(15, 'Fahim Kabir', 'fahimkabir667@gmail.com', '$2y$12$0QOwcGq/FwqGdbiOprazUuPNTdkrfIZE2/6vRyLtLP1HgpUiPMQuC', 'patient', '2026-11-19 15:33:09'),
(16, 'Imran Ali', 'imramali56@gmail.com', '$2y$12$VtCqsmUruirUHb8TupFS7.5JoKbs8cTFWPyV24kff3WHoE3wiPwsi', 'patient', '2026-11-19 15:36:24'),
(17, 'Nabila Akter', 'nabilakter89@gmail.com', '$2y$12$2JpY4k/R4NrSFLebCNUoTuQ9xXqbgs9hbllIw5.ffEEKuaTDLSKWu', 'patient', '2026-11-19 15:37:47'),
(18, 'Suhana Hossain', 'suhana32@gmail.com', '$2y$12$JtMl985AobfiKOmvgoNTtODGg0nOPY2r/jjn.xUKLnI70JC98M5sW', 'patient', '2026-11-19 16:09:55'),
(19, 'Rahmat Karim', 'dmch.test@example.com', '$2y$12$VcIAKIvj7559d9yJUPwDou5liBB4M0pRfnbKZUI40A.zeSp9SKDYq', 'hospital', '2026-11-24 21:53:09'),
(20, 'Nusrat Mahjabin', 'nusratmahjabin@gmail.com', '$2y$12$ISUcyHMqesqgQVGqhstVqu62DtxlzP7rjtP3be2GGtNcAAZ45aFMK', 'donor', '2026-11-29 09:42:08'),
(21, 'Sumaiya Zerin', 'sumaiyazerin9@gmail.com', '$2y$12$Ux4pdM81sVnNI./rmj5dIeovvp8gpKxK4tmZYh0trQNx3RrQdytnm', 'donor', '2026-11-29 10:07:36'),
(22, 'Monika Saha', 'monika8saha@gmail.com', '$2y$12$OJz1jt4.rjsJ0zXD9REFeOrHe0qS1Qa5ZZOurvRqYjOEqmPC4LAJi', 'patient', '2026-12-02 20:51:55'),
(23, 'Sabiha Parvin', 'sabiha@gmail.com', '$2y$12$KaLFNjAn4G395xqGP67Un.x7XP6UL1eRS4wJaKqJcniw5njsVygSe', 'patient', '2026-12-02 21:50:26'),
(24, 'Rupa Saha', 'rupasaha7@gmail.com', '$2y$12$kCeUJezju9VBemjFxvfPPeF25fIPwHZHY7DcoqKO3Mtn8qHaM4O9C', 'donor', '2026-12-02 21:56:49'),
(25, 'Bela Bose', 'belabose22@gmail.com', '$2y$12$LlIysWU5bss77WZUhs7hKuZ70RlWBo4bWIBjt/8.053fbDkkfjJIW', 'donor', '2026-12-05 19:54:23'),
(26, 'Rahima Begum', 'rahimabegum9@gmail.com', '$2y$12$9o0swTAvAMUh9xKcVcTetus54URPVsZCgj8MsB8M1BMVOhC6ZUWF.', 'patient', '2026-12-05 19:56:21'),
(27, 'Mashfi Haider', 'mashfi88@gmail.com', '$2y$12$ZZqg0Wu2Jahdrbt6/vsoNOSsAakFUi2xw1x3lLlzrWRMNt5R7JieO', 'donor', '2026-12-05 20:05:29'),
(28, 'Sonali Rashid', 'sonali22@gmail.com', '$2y$12$BfbJIxIH06HO8L9EPv5pFOrwz9AsThEJRg/mjljuXh.uvpDz5jjmy', 'patient', '2026-12-05 20:11:52'),
(29, 'Khulna Demo Admin 01', 'demo.khmc@example.com', '$2y$12$NUqbkQimyru3abQed73cG.5Va3AsrTIj.5ijzDXh5RZzcD8V4s7bC', 'hospital', '2026-12-05 21:15:46'),
(30, 'Khulna Demo Admin 02', 'demo.khulgeneral@example.com', '$2y$12$NUqbkQimyru3abQed73cG.5Va3AsrTIj.5ijzDXh5RZzcD8V4s7bC', 'hospital', '2026-12-05 21:15:46'),
(31, 'Barishal Demo Admin 01', 'demo.sbmcbarishal@example.com', '$2y$12$NUqbkQimyru3abQed73cG.5Va3AsrTIj.5ijzDXh5RZzcD8V4s7bC', 'hospital', '2026-12-05 21:15:46'),
(32, 'Barishal Demo Admin 02', 'demo.barishalgeneral@example.com', '$2y$12$NUqbkQimyru3abQed73cG.5Va3AsrTIj.5ijzDXh5RZzcD8V4s7bC', 'hospital', '2026-12-05 21:15:46'),
(33, 'Chattogram Demo Admin 01', 'demo.cmch@example.com', '$2y$12$NUqbkQimyru3abQed73cG.5Va3AsrTIj.5ijzDXh5RZzcD8V4s7bC', 'hospital', '2026-12-05 21:15:46'),
(34, 'Chattogram Demo Admin 02', 'demo.chattogramgeneral@example.com', '$2y$12$NUqbkQimyru3abQed73cG.5Va3AsrTIj.5ijzDXh5RZzcD8V4s7bC', 'hospital', '2026-12-05 21:15:46'),
(35, 'Rangpur Demo Admin 01', 'demo.rpmch@example.com', '$2y$12$NUqbkQimyru3abQed73cG.5Va3AsrTIj.5ijzDXh5RZzcD8V4s7bC', 'hospital', '2026-12-05 21:15:46'),
(36, 'Rangpur Demo Admin 02', 'demo.rcmch@example.com', '$2y$12$NUqbkQimyru3abQed73cG.5Va3AsrTIj.5ijzDXh5RZzcD8V4s7bC', 'hospital', '2026-12-05 21:15:46'),
(37, 'Imtiaz Hossain', 'imtiazhossain9@gmail.com', '$2y$12$9gFlM1TKMA3Jd1YgYR2pC.oRkBsVUojd0/0dPs6QXDstwEJLTEtQS', 'donor', '2026-12-08 19:37:37'),
(38, 'System Administrator', 'admin@gmail.com', '$2y$12$x5pfNveCPjkvsGRn7lLSN.mX0pElVSosoFzNqS47dYP.ESI0nnIpC', 'admin', '2026-12-08 20:27:24'),
(39, 'Rajshahi Demo Admin', 'demo.rmch@example.com', '$2y$12$JDHJeXgaL3X5x7qoWsUvSuaCIlYzfJ0w13yVO4s5P29L8w4NmUga.', 'hospital', '2026-12-08 20:50:36'),
(40, 'Moyna Rahman', 'moynarahman@gmail.com', '$2y$12$EZtE5Sbp6CYC9X660fKdZ.AC.hdE8.Oidw/SH9ZTvnRau9BQ.Js5C', 'donor', '2026-12-08 23:01:53'),
(41, 'Faisal Ahmed', 'faisalahmed@gmail.com', '$2y$12$H33e6u4gH6ph7Ca4nK1EReYr/jl7oTtbX2qZLMiV4DCenfsQlHKIi', 'patient', '2026-12-08 23:10:08'),
(42, 'Jesmin Ahmed', 'jesminahmed4@gmail.com', '$2y$12$Y42uF2Ge02jeXroq8Gu.guRDtblZcImoekF5JeH75mbjV9AmuCyZi', 'donor', '2026-12-09 19:49:41');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `blood_requests`
--
ALTER TABLE `blood_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `hospital_id` (`hospital_id`);

--
-- Indexes for table `donations`
--
ALTER TABLE `donations`
  ADD PRIMARY KEY (`donation_id`),
  ADD KEY `donor_id` (`donor_id`),
  ADD KEY `request_id` (`request_id`),
  ADD KEY `recorded_by_hospital_id` (`recorded_by_hospital_id`);

--
-- Indexes for table `donors`
--
ALTER TABLE `donors`
  ADD PRIMARY KEY (`donor_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `hospitals`
--
ALTER TABLE `hospitals`
  ADD PRIMARY KEY (`hospital_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `patients`
--
ALTER TABLE `patients`
  ADD PRIMARY KEY (`patient_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `blood_requests`
--
ALTER TABLE `blood_requests`
  MODIFY `request_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `donations`
--
ALTER TABLE `donations`
  MODIFY `donation_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `donors`
--
ALTER TABLE `donors`
  MODIFY `donor_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `hospitals`
--
ALTER TABLE `hospitals`
  MODIFY `hospital_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `patients`
--
ALTER TABLE `patients`
  MODIFY `patient_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

-- --------------------------------------------------------

--
-- Structure for view `donor_details`
--
DROP TABLE IF EXISTS `donor_details`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `donor_details`  AS SELECT `d`.`donor_id` AS `donor_id`, `d`.`user_id` AS `user_id`, `u`.`name` AS `name`, `u`.`email` AS `email`, `d`.`age` AS `age`, `d`.`blood_group` AS `blood_group`, `d`.`district` AS `district`, `d`.`phone` AS `phone`, `d`.`availability` AS `availability` FROM (`donors` `d` join `users` `u` on(`d`.`user_id` = `u`.`user_id`)) ;

-- --------------------------------------------------------

--
-- Structure for view `hospital_details`
--
DROP TABLE IF EXISTS `hospital_details`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `hospital_details`  AS SELECT `h`.`hospital_id` AS `hospital_id`, `h`.`user_id` AS `user_id`, `u`.`name` AS `name`, `u`.`email` AS `email`, `h`.`hospital_name` AS `hospital_name`, `h`.`district` AS `district`, `h`.`phone` AS `phone` FROM (`hospitals` `h` join `users` `u` on(`h`.`user_id` = `u`.`user_id`)) ;

-- --------------------------------------------------------

--
-- Structure for view `patient_details`
--
DROP TABLE IF EXISTS `patient_details`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `patient_details`  AS SELECT `p`.`patient_id` AS `patient_id`, `p`.`user_id` AS `user_id`, `u`.`name` AS `name`, `u`.`email` AS `email`, `p`.`age` AS `age`, `p`.`blood_group` AS `blood_group`, `p`.`district` AS `district`, `p`.`phone` AS `phone` FROM (`patients` `p` join `users` `u` on(`p`.`user_id` = `u`.`user_id`)) ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `blood_requests`
--
ALTER TABLE `blood_requests`
  ADD CONSTRAINT `blood_requests_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`),
  ADD CONSTRAINT `blood_requests_ibfk_2` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`hospital_id`);

--
-- Constraints for table `donations`
--
ALTER TABLE `donations`
  ADD CONSTRAINT `donations_ibfk_1` FOREIGN KEY (`donor_id`) REFERENCES `donors` (`donor_id`),
  ADD CONSTRAINT `donations_ibfk_2` FOREIGN KEY (`request_id`) REFERENCES `blood_requests` (`request_id`),
  ADD CONSTRAINT `donations_ibfk_3` FOREIGN KEY (`recorded_by_hospital_id`) REFERENCES `hospitals` (`hospital_id`);

--
-- Constraints for table `donors`
--
ALTER TABLE `donors`
  ADD CONSTRAINT `donors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `hospitals`
--
ALTER TABLE `hospitals`
  ADD CONSTRAINT `hospitals_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `patients`
--
ALTER TABLE `patients`
  ADD CONSTRAINT `patients_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
