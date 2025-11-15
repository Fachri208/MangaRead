-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Nov 15, 2025 at 04:47 AM
-- Server version: 5.7.39
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `manga`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `created_at`) VALUES
(1, 'DIABLO', '$2y$10$g.92FHRhAmmy5BHSlrrgHOIfsT19Q/UrzTZfL6Gd1L3V1Wll.K9Xe', '2025-09-12 03:14:31');

-- --------------------------------------------------------

--
-- Table structure for table `chapters`
--

CREATE TABLE `chapters` (
  `id` int(11) NOT NULL,
  `manga_id` int(11) NOT NULL,
  `chapter_number` decimal(5,1) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `pages` json NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `chapters`
--

INSERT INTO `chapters` (`id`, `manga_id`, `chapter_number`, `title`, `pages`, `created_at`) VALUES
(1, 2, 1.0, 'Transformasi Subjek Manusia A', '[\"page1jnr.jpg\", \"page2jnr.jpg\", \"page3jnr.jpg\", \"page4jnr.jpg\", \"page5jnr.jpg\", \"page6jnr.jpg\", \"page7jnr.jpg\", \"page8jnr.jpg\", \"page9jnr.jpg\", \"page10jnr.jpg\", \"page11jnr.jpg\", \"page12jnr.jpg\", \"page13jnr.jpg\", \"page14jnr.jpg\", \"page15jnr.jpg\", \"page16jnr.jpg\", \"page17jnr.jpg\", \"page18jnr.jpg\", \"page19jnr.jpg\", \"page20jnr.jpg\", \"page21jnr.jpg\", \"page22jnr.jpg\", \"page23jnr.jpg\", \"page24jnr.jpg\", \"page25jnr.jpg\", \"page26jnr.jpg\", \"page27jnr.jpg\", \"page28jnr.jpg\", \"page29jnr.jpg\", \"page30jnr.jpg\", \"page31jnr.jpg\", \"page32jnr.jpg\", \"page33jnr.jpg\", \"page34jnr.jpg\", \"page35jnr.jpg\"]', '2025-09-19 02:01:06');

-- --------------------------------------------------------

--
-- Table structure for table `chapter_comments`
--

CREATE TABLE `chapter_comments` (
  `id` int(11) NOT NULL,
  `chapter_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `comment` text NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `chapter_comments`
--

INSERT INTO `chapter_comments` (`id`, `chapter_id`, `user_id`, `comment`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Waw dark banget', '2025-09-25 11:52:01', '2025-09-25 11:52:01'),
(2, 1, 2, 'my favorite', '2025-09-25 12:25:17', '2025-09-25 12:25:17'),
(3, 1, 4, 'it\'s me', '2025-10-08 07:55:41', '2025-10-08 07:55:41'),
(8, 1, 4, 'it\'s me', '2025-10-08 08:01:23', '2025-10-08 08:01:23'),
(9, 1, 6, 'hahahahahaa', '2025-10-15 07:57:49', '2025-10-15 07:57:49'),
(10, 1, 9, 'tes', '2025-11-09 02:46:31', '2025-11-09 02:46:31');

-- --------------------------------------------------------

--
-- Table structure for table `favorites`
--

CREATE TABLE `favorites` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `manga_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `favorites`
--

INSERT INTO `favorites` (`id`, `user_id`, `manga_id`, `created_at`) VALUES
(1, 1, 2, '2025-09-23 12:27:56'),
(6, 2, 2, '2025-09-25 12:24:19'),
(7, 8, 2, '2025-10-29 06:53:49'),
(8, 9, 2, '2025-11-09 02:46:03');

-- --------------------------------------------------------

--
-- Table structure for table `history`
--

CREATE TABLE `history` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `manga_id` int(11) NOT NULL,
  `chapter_id` int(11) NOT NULL,
  `last_read_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `history`
--

INSERT INTO `history` (`id`, `user_id`, `manga_id`, `chapter_id`, `last_read_at`) VALUES
(1, 1, 2, 1, '2025-09-25 11:52:01'),
(7, 2, 2, 1, '2025-09-25 12:25:17'),
(12, 4, 2, 1, '2025-10-08 08:01:23'),
(13, 6, 2, 1, '2025-10-15 07:57:49'),
(14, 7, 2, 1, '2025-10-24 01:25:38'),
(15, 8, 2, 1, '2025-10-29 06:56:12'),
(16, 9, 2, 1, '2025-11-09 02:46:31');

-- --------------------------------------------------------

--
-- Table structure for table `manga`
--

CREATE TABLE `manga` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text,
  `cover_url` varchar(500) DEFAULT NULL,
  `genre` varchar(255) DEFAULT NULL,
  `author` varchar(100) DEFAULT NULL,
  `rating` float DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `manga`
--

INSERT INTO `manga` (`id`, `title`, `description`, `cover_url`, `genre`, `author`, `rating`, `created_at`, `updated_at`) VALUES
(2, 'Juujika no rokunin', 'Dicap \"Eksperimen A\" oleh lima teman sekelasnya dan disiksa sepanjang kelas enam, Shun Uruma bertahan hidup di ujung tanduk. Ketika para perundung mengincar keluarganya, meninggalkannya sendirian tanpa seorang pun kecuali kakeknya, itu adalah titik puncaknya—Uruma sudah cukup menderita. Bertekad untuk membalas dendam pada musuh-musuhnya, Uruma memohon kepada kakeknya, seorang veteran Perang Dunia II, untuk membimbingnya di jalan balas dendam.', '68d13c162bf1c_Juujika.jpg', 'Mystery,Gore,Psychological', 'Shiryuu Nakatake', 0, '2025-09-17 12:30:01', '2025-09-22 12:07:50');

-- --------------------------------------------------------

--
-- Table structure for table `ratings`
--

CREATE TABLE `ratings` (
  `id` int(11) NOT NULL,
  `manga_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `ratings`
--

INSERT INTO `ratings` (`id`, `manga_id`, `user_id`, `rating`, `created_at`) VALUES
(1, 2, 1, 5, '2025-09-24 12:07:44'),
(2, 3, 1, 4, '2025-09-24 12:12:35'),
(3, 2, 2, 5, '2025-09-25 12:24:18'),
(4, 3, 3, 3, '2025-10-08 06:50:08');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `avatar_url` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `avatar_url`, `created_at`) VALUES
(1, 'Yorichi', 'fachrialmira08@gmail.com', '$2y$10$d4QOmC8RzSFKgnZRGVmQ0OUsPxBBcowK6Ejlr1p/4ucJLbnnXfDiK', 'uploads/avatars/68ccb2f519b58_1758245621.png', '2025-09-19 01:33:41'),
(2, 'Almira', 'almira.fch15@gmail.com', '$2y$10$jBoHWFaJACBNqTwKMJQz8.AzWWlsnm9dj0yGIiZ7rXLFD9LUT7y5K', 'uploads/avatars/68d53456ef133_1758803030.jpg', '2025-09-25 12:23:51'),
(4, 'It\'s Me', 'itsme@gmail.com', '$2y$10$5seEsJ8GuhmOhjxLlLo.oeZ865qDFojefhWfSQhWs3flv73vj6ZPS', 'uploads/avatars/68e618e189cf2_1759910113.jpg', '2025-10-08 07:55:13'),
(5, 'pahri', 'wkwkwk@gmail.com', '$2y$10$Zra02hN0/TwL0Cvvq2QzDeb27TGnA.alP43czgjNZVfdvOLZoPbp2', 'backend/uploads/avatars/user_5.png', '2025-10-15 07:41:59'),
(6, 'niga', 'niga@gmail.com', '$2y$10$yrtlzo8sb2ml5SjaG3ZIS.CI/qB7JD7t5xHUPPxbo7ZHNq42.pZQK', 'uploads/avatars/68ef53bf0b9c1_1760515007.jpg', '2025-10-15 07:56:47'),
(7, 'Furina', 'furina@gmail.com', '$2y$10$ivZhB.8o.DiWpBekAEANme7GJPzt5JdqUUXQoRpQw/6ArM3reHPzi', 'uploads/avatars/68fad57819bf9_1761269112.png', '2025-10-24 01:25:12'),
(8, 'Aether', 'aether123@gmail.com', '$2y$10$MJeY0O/N7XBIm8uoO2/DQuJyek7OCvIW.hGU7C78fR9DMmUfZsxIS', 'uploads/avatars/6901b99f2fb8d_1761720735.jpeg', '2025-10-29 06:52:15'),
(9, 'Kinich', 'kinich@gmail.com', '$2y$10$CCgE57Wa2nvV5gMhYgohr.yPmIEsMtI9qXv4ZhrWY8F76gjudM.Ym', 'uploads/avatars/690b3e52ef65c_1762344530.jpg', '2025-11-05 12:08:51');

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
-- Indexes for table `chapters`
--
ALTER TABLE `chapters`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_chapter` (`manga_id`,`chapter_number`);

--
-- Indexes for table `chapter_comments`
--
ALTER TABLE `chapter_comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `chapter_id` (`chapter_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `favorites`
--
ALTER TABLE `favorites`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_user_manga` (`user_id`,`manga_id`),
  ADD KEY `manga_id` (`manga_id`);

--
-- Indexes for table `history`
--
ALTER TABLE `history`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_user_manga` (`user_id`,`manga_id`),
  ADD KEY `manga_id` (`manga_id`),
  ADD KEY `chapter_id` (`chapter_id`);

--
-- Indexes for table `manga`
--
ALTER TABLE `manga`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ratings`
--
ALTER TABLE `ratings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `chapters`
--
ALTER TABLE `chapters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `chapter_comments`
--
ALTER TABLE `chapter_comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `favorites`
--
ALTER TABLE `favorites`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `history`
--
ALTER TABLE `history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `manga`
--
ALTER TABLE `manga`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `ratings`
--
ALTER TABLE `ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `chapters`
--
ALTER TABLE `chapters`
  ADD CONSTRAINT `chapters_ibfk_1` FOREIGN KEY (`manga_id`) REFERENCES `manga` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chapter_comments`
--
ALTER TABLE `chapter_comments`
  ADD CONSTRAINT `chapter_comments_ibfk_1` FOREIGN KEY (`chapter_id`) REFERENCES `chapters` (`id`),
  ADD CONSTRAINT `chapter_comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `favorites`
--
ALTER TABLE `favorites`
  ADD CONSTRAINT `favorites_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `favorites_ibfk_2` FOREIGN KEY (`manga_id`) REFERENCES `manga` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `history`
--
ALTER TABLE `history`
  ADD CONSTRAINT `history_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `history_ibfk_2` FOREIGN KEY (`manga_id`) REFERENCES `manga` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `history_ibfk_3` FOREIGN KEY (`chapter_id`) REFERENCES `chapters` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
