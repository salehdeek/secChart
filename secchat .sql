-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 17, 2026 at 10:46 PM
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
-- Database: `secchat`
--

-- --------------------------------------------------------

--
-- Table structure for table `conversations`
--

CREATE TABLE `conversations` (
  `id` int(11) NOT NULL,
  `user1_id` int(11) NOT NULL,
  `user2_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `user1_hidden` tinyint(1) NOT NULL DEFAULT 0,
  `user2_hidden` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `conversations`
--

INSERT INTO `conversations` (`id`, `user1_id`, `user2_id`, `created_at`, `user1_hidden`, `user2_hidden`) VALUES
(13, 2, 3, '2026-01-13 22:35:50', 0, 0),
(16, 3, 4, '2026-01-15 21:35:42', 0, 0),
(17, 2, 4, '2026-01-15 21:38:00', 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `conversation_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `body` text NOT NULL,
  `sent_at` datetime NOT NULL DEFAULT current_timestamp(),
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `sender_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `receiver_deleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `conversation_id`, `sender_id`, `receiver_id`, `body`, `sent_at`, `is_read`, `read_at`, `sender_deleted`, `receiver_deleted`) VALUES
(23, 13, 3, 2, '{\"type\":\"enc_v3\",\"salt\":\"m2lKCvM/V/vejB6MemBrxw==\",\"iv\":\"siIEY5+iVoK9Sdrs\",\"ciphertext\":\"C6O6vK4BbnEK6OIwBzBnqiKw\"}', '2026-01-13 22:47:28', 0, NULL, 1, 1),
(24, 13, 3, 2, '{\"type\":\"enc_v3\",\"salt\":\"K98cLoEsHilQjjSoYgtolA==\",\"iv\":\"M4n18ZQB5yvCCgTB\",\"ciphertext\":\"0uGkAhOWR8kZByB8osVCWiAE4F/M6Zfdsg==\"}', '2026-01-13 22:47:43', 0, NULL, 1, 1),
(25, 13, 3, 2, '{\"type\":\"enc_v3\",\"salt\":\"9rgXnUQoH27BQiL6K8WcHA==\",\"iv\":\"5qTfgSOykFm7QGS7\",\"ciphertext\":\"FM8HrXMzxYbprLjpt32d5Ssh\"}', '2026-01-13 22:50:27', 1, '2026-01-13 22:50:31', 1, 1),
(26, 13, 3, 2, '{\"type\":\"enc_v3\",\"salt\":\"z0PL6BBfOjm8ITOLjdzNpA==\",\"iv\":\"2Uet/1IzeWSFe64R\",\"ciphertext\":\"3aWU4yzvKLSSaE3eOZwHdcqW\"}', '2026-01-13 22:58:05', 1, '2026-01-13 22:58:24', 1, 1),
(36, 13, 3, 2, '{\"type\":\"enc_v3\",\"salt\":\"mi0jOoWJufm4xJI0fuTwLQ==\",\"iv\":\"p7ySLmahFBDNcApu\",\"ciphertext\":\"5whJidNu3g1X4bEky8RKc3J/9/2yFxFc\"}', '2026-01-14 21:37:42', 1, '2026-01-14 21:38:19', 0, 1),
(39, 13, 2, 3, '{\"type\":\"enc_v3\",\"salt\":\"r6Qqki9nCaozeqy0D7uK6g==\",\"iv\":\"qOaB/N2dBbfnqidb\",\"ciphertext\":\"FX3M9vpC6wiuPYF6rQ5zJFSc\"}', '2026-01-15 20:29:23', 0, NULL, 1, 0),
(44, 16, 4, 3, '{\"type\":\"enc_v3\",\"salt\":\"SqW48BC/5AMVhIKm1hgM0g==\",\"iv\":\"ktASIhRDyrXgHqc9\",\"ciphertext\":\"4QIaAH9jqJyShrwm5LUt3ROR\"}', '2026-01-15 21:35:46', 0, NULL, 1, 0),
(45, 17, 4, 2, '{\"type\":\"enc_v3\",\"salt\":\"/evO3J/Wat0lo+TCM/bcow==\",\"iv\":\"f+XOr6Px9byeBecV\",\"ciphertext\":\"Od9a1liXd3kAgVrDeJq++q8i\"}', '2026-01-15 21:38:04', 1, '2026-01-15 21:38:28', 1, 1),
(46, 17, 4, 2, '{\"type\":\"enc_v3\",\"salt\":\"brMBK25KZ9wJRYIC1Z2IzA==\",\"iv\":\"Epg7uCHMSR1eLjuf\",\"ciphertext\":\"w4wtOnGWPXo0vkhL1adJRdKu\"}', '2026-01-15 22:19:08', 1, '2026-01-15 22:19:08', 1, 1),
(47, 17, 4, 2, '{\"type\":\"enc_v3\",\"salt\":\"WR9wnzyOjAzOl67e04JbhQ==\",\"iv\":\"H8hQq8luJJySdm6q\",\"ciphertext\":\"SN9pJVtS0u+1jf0XNq3oeqZz\"}', '2026-01-15 22:19:33', 1, '2026-01-15 22:19:34', 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `otp_codes`
--

CREATE TABLE `otp_codes` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `is_used` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `otp_codes`
--

INSERT INTO `otp_codes` (`id`, `user_id`, `code_hash`, `expires_at`, `is_used`, `created_at`) VALUES
(2, 2, '$2y$10$1Hr1r2QoH0s1u6SRGcSYC.64j6zcktsW7DGtb1ouXe7JvtKlGKKOO', '2026-01-13 01:46:49', 1, '2026-01-13 02:41:49'),
(6, 2, '$2y$10$rBpUBOGrYp1oicq3TAifTeahpnNaGU7AEjHMWrPxylmZqVw11uQ46', '2026-01-13 18:51:56', 1, '2026-01-13 19:46:56'),
(11, 2, '$2y$10$t05c4jelLlRLMo1Ihn6ECeuYWEO43rG7gIkqmRHUbwEXhcVDs.Q9i', '2026-01-13 21:19:12', 1, '2026-01-13 22:14:12'),
(12, 3, '$2y$10$tlTnRO6wNjHGzcs5Eu9zA.YtArxJX4b9JQSUfcNOt2WzPIqLhxQNS', '2026-01-13 21:40:10', 1, '2026-01-13 22:35:10'),
(13, 3, '$2y$10$TKpIkiv0RkcLEJTmSuSG/Oxo4VnzAqic3.qbCNqNipptgpw6l/xre', '2026-01-13 21:53:58', 1, '2026-01-13 22:48:58'),
(14, 2, '$2y$10$TRFuSDc85wU4P4BMr/CAUe6mc.2piZnzTQKmkOE8yDkSSXk.dtNkm', '2026-01-13 21:56:07', 1, '2026-01-13 22:51:07'),
(15, 2, '$2y$10$UfJ.W2pGbfNCfUS39hTqEua6apZFvROf/n2E16N6Fqd4rHNo8CH6e', '2026-01-13 22:03:53', 1, '2026-01-13 22:58:53'),
(17, 2, '$2y$10$DolJM9DRdAttdICP3NWCl.VHRYAB9ILqu/Rmk4fMo.VvTgRuEnySS', '2026-01-14 17:16:39', 1, '2026-01-14 17:06:39'),
(18, 2, '$2y$10$sAUmn2/vVITHIJn5gKQlceNdwn1q7kTkAVsvoI.k41ejv8jRQ81oW', '2026-01-14 17:16:39', 1, '2026-01-14 17:06:39'),
(19, 2, '$2y$10$.1mo15o5.PO.Twpfycsnie6Nmnnfmy1F6bu4lYAJu4.OZlKYnHTqi', '2026-01-14 17:17:42', 1, '2026-01-14 17:07:42'),
(23, 2, '$2y$10$aJM3KinducKY7qG4bC/iteBQF/H.skia9ETjpqHiuuz.cxX.In.Jy', '2026-01-14 17:24:43', 1, '2026-01-14 17:14:43'),
(24, 2, '$2y$10$1atviRiNnFfjGopYrkBqkuHagHebtrPwM/Ru2Np582uS3BvGQ.5tu', '2026-01-14 17:24:43', 1, '2026-01-14 17:14:43'),
(25, 2, '$2y$10$OJ4Cc2NK431iBSTqzS8BQeBP5nejk5eggJzXBo7nsf//o7NjdneKK', '2026-01-14 17:10:01', 1, '2026-01-14 18:05:01'),
(26, 2, '$2y$10$fvwfob.NsiBWPzBauYzzleb0apB61p.Q5/0vh6fvJ.ejxUZRVfqFG', '2026-01-14 17:37:52', 1, '2026-01-14 18:32:52'),
(27, 2, '$2y$10$5E.ySAODQOwaS1JHeUadWOhm8..33VTvnkLwsljq9CetxV/SKjJHi', '2026-01-14 17:49:22', 1, '2026-01-14 18:44:22'),
(29, 2, '$2y$10$mhDTf3Uwef2fL5YG/10feOqRwsqNNhYFsFEAyI1l963uzrm5gUxc.', '2026-01-14 20:22:08', 1, '2026-01-14 21:17:08'),
(30, 2, '$2y$10$7cIs.W6hP5xBSqiSRaxeCewnV2VlAffApHRAiNBzfJwCQmdPqD.UC', '2026-01-14 20:23:36', 1, '2026-01-14 21:18:36'),
(31, 2, '$2y$10$A/t7hFTsKyPMwH9LnXv9J.Dy2gvAGoaXL7b2J8ZRMN/UEOVS6xYuC', '2026-01-14 20:32:12', 1, '2026-01-14 21:27:12'),
(32, 2, '$2y$10$ZxyNMEEKC086Vo0Oimait.SIvZiszBN0tt0e/eMHfmdfuPhmYS6.W', '2026-01-14 20:33:04', 1, '2026-01-14 21:28:04'),
(34, 3, '$2y$10$11mEmjv0T.8K9E5yue4uI.B.OWkCn8AzLDvXTk2cKZmUROmNoA.xu', '2026-01-14 20:40:35', 1, '2026-01-14 21:35:35'),
(35, 2, '$2y$10$egzU64AOmfxB/srjc7QxlugOVr0eb4gn2VdX8GtAr/v/ZAN4GI8iO', '2026-01-15 19:32:34', 1, '2026-01-15 20:27:34'),
(36, 2, '$2y$10$SlxjfdHCbf4fv5Fq4iSEFOL9sl5m9uQP1i69uEO4TU/p2knL.1zwW', '2026-01-15 19:33:28', 1, '2026-01-15 20:28:28'),
(42, 2, '$2y$10$UWOK0HXdhKpMXmjI9IUBIuNEBRiq5fW9vwjAhJJ4d3vmIW30L1Q4K', '2026-01-15 20:36:36', 1, '2026-01-15 21:31:36'),
(43, 4, '$2y$10$ZcaQYpwWhqi7/H7W1Bt25.6g4BgcuT/Lu5Vb77S7ALzWC2qQO/fX6', '2026-01-15 20:39:56', 1, '2026-01-15 21:34:56'),
(44, 2, '$2y$10$FyXYVZuFF71q8axFuKjv0.3ioOPVBCFPto.ObXrbeHMq2b5GuMApq', '2026-01-16 16:22:51', 1, '2026-01-16 17:17:51');

-- --------------------------------------------------------

--
-- Table structure for table `trusted_devices`
--

CREATE TABLE `trusted_devices` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `last_seen` datetime NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  `revoked` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `trusted_devices`
--

INSERT INTO `trusted_devices` (`id`, `user_id`, `token_hash`, `user_agent`, `created_at`, `last_seen`, `expires_at`, `revoked`) VALUES
(1, 2, '7c3ce795240bdc45c78ad96bdba8e584a1b8a13632af6fd08855f1bc313e1e7c', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36 Edg/143.0.0.0', '2026-01-14 18:34:20', '2026-01-14 18:37:49', '2026-02-13 17:34:20', 1),
(2, 2, 'bb0da340c409cd2f53fc313b06168891fcfb82e66b39bbddb618342b3f3876c0', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36 Edg/143.0.0.0', '2026-01-14 18:45:50', '2026-01-14 18:46:14', '2026-02-13 17:45:50', 1),
(3, 4, 'cff1ed61b3e9b6b5fa8276c1881be5c7adb788faa4495c251b2754362b004634', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36 Edg/143.0.0.0', '2026-01-14 21:19:00', '2026-01-15 22:20:36', '2026-02-14 20:35:19', 0),
(6, 3, '1650b40e42adf0361a85a61550da8ca388460b191a4683c7cd6576030d6f5779', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-14 21:37:12', '2026-01-14 21:37:12', '2026-02-13 20:37:12', 0),
(10, 2, '942faaebefcc446bd5b49c8922bc2e4bfd22f5b22d4a43bf338c80e655b570d8', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-15 21:32:24', '2026-01-16 20:17:18', '2026-02-14 20:32:24', 0);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(190) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password_hash`, `is_verified`, `created_at`) VALUES
(2, 'salah', 'salehdeek97@gmail.com', '0000000000', '$2y$10$fobtCHe1nlxc0k/uWk7NeenyMLV2ZiHD.Wp.IEsbPf8l1g7yc/9Mi', 1, '2026-01-13 02:41:40'),
(3, 'firas', 'salehdeek90@gmail.com', '0000000000', '$2y$10$RdTB9/mcn1sJvZMzniRNLezCtj3xXDA4djt.sHL2bbmHrvfvyBZTS', 1, '2026-01-13 22:34:57'),
(4, 'saleh', 'salehdeek98@gmail.com', NULL, '$2y$10$gu3qj4ANMp1YaiXUpEtFgeK5Locb/zGg9mjVjQm5UKKzFlCpQ6rfS', 1, '2026-01-15 21:34:55');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `conversations`
--
ALTER TABLE `conversations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_pair` (`user1_id`,`user2_id`),
  ADD KEY `user1_id` (`user1_id`),
  ADD KEY `user2_id` (`user2_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `conversation_id` (`conversation_id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`);

--
-- Indexes for table `otp_codes`
--
ALTER TABLE `otp_codes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `expires_at` (`expires_at`);

--
-- Indexes for table `trusted_devices`
--
ALTER TABLE `trusted_devices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_token_hash` (`token_hash`),
  ADD KEY `idx_user` (`user_id`);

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
-- AUTO_INCREMENT for table `conversations`
--
ALTER TABLE `conversations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `otp_codes`
--
ALTER TABLE `otp_codes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT for table `trusted_devices`
--
ALTER TABLE `trusted_devices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `conversations`
--
ALTER TABLE `conversations`
  ADD CONSTRAINT `fk_conv_u1` FOREIGN KEY (`user1_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_conv_u2` FOREIGN KEY (`user2_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `fk_msg_conv` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_msg_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `otp_codes`
--
ALTER TABLE `otp_codes`
  ADD CONSTRAINT `fk_otp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `trusted_devices`
--
ALTER TABLE `trusted_devices`
  ADD CONSTRAINT `fk_trusted_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
