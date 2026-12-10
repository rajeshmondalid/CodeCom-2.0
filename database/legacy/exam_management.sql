-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 25, 2024 at 07:01 AM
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
-- Database: `exam_management`
--

-- --------------------------------------------------------

--
-- Table structure for table `exams`
--

CREATE TABLE `exams` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `date` date NOT NULL,
  `available` tinyint(1) NOT NULL,
  `question_id` int(11) DEFAULT NULL,
  `total_marks` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exams`
--

INSERT INTO `exams` (`id`, `title`, `date`, `available`, `question_id`, `total_marks`) VALUES
(2, 'c test', '2024-11-28', 1, NULL, 20),
(5, 'hello, World', '2024-12-31', 1, NULL, 50),
(8, 'Corporate Metrics Agent', '2024-06-20', 1, NULL, 628);

-- --------------------------------------------------------

--
-- Table structure for table `exam_attempts`
--

CREATE TABLE `exam_attempts` (
  `id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `team_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_attempts`
--

INSERT INTO `exam_attempts` (`id`, `exam_id`, `team_id`) VALUES
(15, 2, 4);

-- --------------------------------------------------------

--
-- Table structure for table `questions`
--

CREATE TABLE `questions` (
  `id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `ex_in` text DEFAULT NULL,
  `ex_out` text DEFAULT NULL,
  `tc1` text DEFAULT NULL,
  `tc2` text DEFAULT NULL,
  `tc3` text DEFAULT NULL,
  `tc4` text DEFAULT NULL,
  `tc_out1` text DEFAULT NULL,
  `tc_out2` text NOT NULL,
  `tc_out3` text NOT NULL,
  `tc_out4` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `questions`
--

INSERT INTO `questions` (`id`, `exam_id`, `title`, `description`, `ex_in`, `ex_out`, `tc1`, `tc2`, `tc3`, `tc4`, `tc_out1`, `tc_out2`, `tc_out3`, `tc_out4`) VALUES
(1, 2, 'Product Tactics Orchestrator', 'Earum deleniti libero cumque.', 'Placeat exercitationem mollitia reiciendis quasi.', 'Delectus sint quibusdam necessitatibus accusamus nesciunt dignissimos. Impedit ducimus nihil at. Et assumenda repudiandae facilis architecto minima.\r\nNesciunt labore facilis illo possimus. Amet neque quos pariatur sed ad rem amet. Perspiciatis libero amet.\r\nNihil voluptate ab. Illum occaecati hic facere sit explicabo neque officia quisquam fugit. Sapiente aperiam sit saepe ipsa commodi.', '1', '1', '2', '2', '1', '1', '2', '2'),
(2, 2, 'Corporate Branding Facilitator', 'Sit rerum eaque.', 'Numquam excepturi maxime odit laboriosam a omnis.', 'Et neque neque pariatur. Possimus aliquid ipsa corrupti itaque quisquam architecto nulla eligendi reprehenderit. Asperiores pariatur molestiae facilis sit tempore accusantium aliquid.\r\nExpedita accusamus quaerat. Excepturi fugit nobis hic animi voluptates. Magnam provident aut voluptatum a optio commodi non.\r\nAspernatur esse soluta eum eius velit tenetur vero in. At perferendis ratione. Esse accusantium nulla quaerat.', 'Ipsa accusantium alias nisi nam.', 'Qui inventore commodi sequi ea sint.', 'Recusandae quos illo molestias praesentium officia.', 'Possimus nulla laboriosam aperiam quidem repellendus numquam maiores et.', 'Magni nisi repellendus eius.', '0000-00-00', '', ''),
(3, 2, 'International Communications Developer', 'Quae optio blanditiis quo nam libero.', 'Aperiam eius laboriosam repellat fugit ullam provident omnis amet.', 'Consequatur libero magnam laborum autem cupiditate voluptas minima. Delectus doloribus officiis dicta autem consectetur. At molestias adipisci.\r\nDoloribus vero accusamus quos. Reiciendis odio quos repudiandae. Iure rem adipisci soluta.\r\nAt beatae explicabo dignissimos minima cupiditate cum incidunt. Minima recusandae quidem laboriosam libero dolorum ipsa. Modi fugit error ipsa enim in quae accusantium placeat.', 'Itaque maxime cum maiores laudantium assumenda ullam rem.', 'Praesentium adipisci quisquam ea perferendis impedit nulla voluptate recusandae.', 'Vero harum aliquam laboriosam provident reiciendis natus quae voluptates.', 'Architecto porro consectetur ipsam corporis.', 'Ullam temporibus officia illo quod deleniti corporis quidem facere.', '0000-00-00', '', ''),
(4, 2, 'Legacy Solutions Representative', 'Fugit corrupti cum earum ipsum totam.', 'Aliquid ipsa enim consequuntur.', 'Occaecati rerum tempora dolores corrupti asperiores ex deserunt dicta occaecati. Dignissimos voluptate inventore cum fugit alias ullam fuga blanditiis iure. Deleniti neque facere mollitia quidem dolorem veniam fugiat magnam beatae.\r\nFacilis veniam voluptate facere ducimus. Hic ad labore provident dolorum dolor enim. Voluptas quibusdam et accusamus error doloribus est.\r\nPerferendis molestias suscipit quod possimus. Vel hic excepturi repellendus nihil alias molestias sunt praesentium iste. Incidunt dolores doloribus possimus dolores error.', 'Illum consequuntur doloribus laborum doloribus laborum.', 'Pariatur modi eligendi exercitationem iusto culpa reiciendis qui facilis fugit.', 'Ducimus nesciunt amet.', 'Expedita aliquam inventore.', 'Quae voluptatem explicabo distinctio voluptatum minus saepe.', '0000-00-00', '', ''),
(5, 2, 'Forward Interactions Liaison', 'Quibusdam porro corrupti rem necessitatibus tempora qui maxime cupiditate saepe.', 'Inventore repudiandae a voluptatum.', 'Ipsum magnam veritatis nihil impedit consectetur perferendis accusamus. Quo aliquid quae cupiditate quia laborum rerum laborum reiciendis laboriosam. Sit reiciendis tenetur nam quod laboriosam.\r\nBeatae eius quisquam placeat libero. Occaecati soluta animi quidem tenetur facilis velit impedit. Provident enim reprehenderit optio magnam qui quas magnam.\r\nDelectus doloribus eveniet repudiandae assumenda vero. Architecto ipsum hic animi quis. Inventore nobis suscipit.', 'Perferendis reprehenderit tempora natus nobis unde magnam fuga repellendus est.', 'Occaecati temporibus dolore non laudantium perspiciatis neque facilis ullam doloribus.', 'Esse doloribus soluta ipsa.', 'Asperiores ad tempora quis aperiam commodi cupiditate similique.', 'Inventore cupiditate sunt harum sit explicabo eligendi perferendis dicta.', '0000-00-00', '', ''),
(6, 2, 'Global Applications Liaison', 'Praesentium officia assumenda tenetur.', 'Fugiat velit ipsum veniam necessitatibus blanditiis aliquam incidunt saepe enim.', 'Nihil voluptates laboriosam. Officiis ab eum maiores laborum amet harum voluptates ducimus excepturi. In sit voluptate esse autem.\r\nIpsa cum sapiente aliquam vel minima quod deleniti. Esse illum amet odit temporibus at. Provident impedit unde nostrum illo blanditiis nemo tenetur.\r\nEaque labore et repellendus reprehenderit. Illum alias dolorem natus rerum occaecati. Quibusdam temporibus libero iure aliquam impedit officiis.', 'Facilis beatae natus accusantium hic optio molestiae error.', 'Repudiandae cupiditate voluptate ullam deleniti.', 'Placeat omnis numquam tempora laudantium praesentium ex.', 'Aperiam explicabo explicabo explicabo facilis voluptates rerum.', 'Dicta ipsa ut cum.', 'Dicta ipsa ut cum.', 'Dicta ipsa ut cum.', 'Dicta ipsa ut cum.'),
(7, 2, 'Global Applications Liaison', 'Praesentium officia assumenda tenetur.', 'Fugiat velit ipsum veniam necessitatibus blanditiis aliquam incidunt saepe enim.', 'Nihil voluptates laboriosam. Officiis ab eum maiores laborum amet harum voluptates ducimus excepturi. In sit voluptate esse autem.\r\nIpsa cum sapiente aliquam vel minima quod deleniti. Esse illum amet odit temporibus at. Provident impedit unde nostrum illo blanditiis nemo tenetur.\r\nEaque labore et repellendus reprehenderit. Illum alias dolorem natus rerum occaecati. Quibusdam temporibus libero iure aliquam impedit officiis.', 'Facilis beatae natus accusantium hic optio molestiae error.', 'Repudiandae cupiditate voluptate ullam deleniti.', 'Placeat omnis numquam tempora laudantium praesentium ex.', 'Aperiam explicabo explicabo explicabo facilis voluptates rerum.', 'Dicta ipsa ut cum.', 'Dicta ipsa ut cum.', 'Dicta ipsa ut cum.', 'Dicta ipsa ut cum.');

-- --------------------------------------------------------

--
-- Table structure for table `results`
--

CREATE TABLE `results` (
  `id` int(11) NOT NULL,
  `team_id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `result` float NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `submissions`
--

CREATE TABLE `submissions` (
  `id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `team_id` int(11) NOT NULL,
  `code` text NOT NULL,
  `pass` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `submissions`
--

INSERT INTO `submissions` (`id`, `question_id`, `exam_id`, `team_id`, `code`, `pass`) VALUES
(1, 1, 1, 5, '#include<stdio.h>\nint main() {\n    printf(\"stdio\");\n}', 1),
(4, 0, 2, 4, '#include <stdio.h>\n\n#define SIZE 10  // Define the fixed size of the array\n\nint main() {\n    int arr[SIZE];  // Declare the array\n    int reversed[SIZE]; // Array to store reversed elements\n\n    // Input: Take 10 elements\n    printf(\"Enter 10 integers:\\n\");\n    for (int i = 0; i < SIZE; i++) {\n        printf(\"Element %d: \", i + 1);\n        scanf(\"%d\", &arr[i]);\n    }\n\n    // Reverse the array\n    for (int i = 0; i < SIZE; i++) {\n        reversed[i] = arr[SIZE - i - 1];\n    }\n\n    // Output: Print the reversed array\n    printf(\"Reversed array:\\n\");\n    for (int i = 0; i < SIZE; i++) {\n        printf(\"%d \", reversed[i]);\n    }\n\n    printf(\"\\n\");\n    return 0;\n}\n', 0);

-- --------------------------------------------------------

--
-- Table structure for table `teams`
--

CREATE TABLE `teams` (
  `id` int(11) NOT NULL,
  `team_name` varchar(100) NOT NULL,
  `ld_name` varchar(100) NOT NULL,
  `ld_ph` varchar(15) NOT NULL,
  `ld_em` varchar(100) NOT NULL,
  `m1_name` varchar(100) DEFAULT NULL,
  `m1_ph` varchar(15) DEFAULT NULL,
  `m2_name` varchar(100) DEFAULT NULL,
  `m2_ph` varchar(15) DEFAULT NULL,
  `m3_name` varchar(100) DEFAULT NULL,
  `m3_ph` varchar(15) DEFAULT NULL,
  `psd` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teams`
--

INSERT INTO `teams` (`id`, `team_name`, `ld_name`, `ld_ph`, `ld_em`, `m1_name`, `m1_ph`, `m2_name`, `m2_ph`, `m3_name`, `m3_ph`, `psd`) VALUES
(4, 'Regan Pacocha', 'Waylon Hartmann', '846-229-7280', 'abc@gmail.com', 'Genesis Bailey', '210-889-4306', 'Ruthie Adams', '087-415-6251', 'Larissa Hahn', '690-228-5061', '123'),
(5, 'Hyper Devs', 'Soumyashis Karmakar ', '7029302717', 'Soumyashiy@gmail.com', 'Rajesh Mondal ', '7908971324', 'Rahul Shaw', '8001364881', 'Vance Bruen', '36669334', '1212');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `exams`
--
ALTER TABLE `exams`
  ADD PRIMARY KEY (`id`),
  ADD KEY `question_id` (`question_id`);

--
-- Indexes for table `exam_attempts`
--
ALTER TABLE `exam_attempts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `questions`
--
ALTER TABLE `questions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `results`
--
ALTER TABLE `results`
  ADD PRIMARY KEY (`id`),
  ADD KEY `team_id` (`team_id`),
  ADD KEY `exam_id` (`exam_id`);

--
-- Indexes for table `submissions`
--
ALTER TABLE `submissions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `teams`
--
ALTER TABLE `teams`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `exams`
--
ALTER TABLE `exams`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `exam_attempts`
--
ALTER TABLE `exam_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `questions`
--
ALTER TABLE `questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `results`
--
ALTER TABLE `results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `submissions`
--
ALTER TABLE `submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `teams`
--
ALTER TABLE `teams`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `exams`
--
ALTER TABLE `exams`
  ADD CONSTRAINT `exams_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`);

--
-- Constraints for table `results`
--
ALTER TABLE `results`
  ADD CONSTRAINT `results_ibfk_1` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`),
  ADD CONSTRAINT `results_ibfk_2` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
