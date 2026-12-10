-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Apr 02, 2026 at 09:38 AM
-- Server version: 10.11.16-MariaDB-cll-lve
-- PHP Version: 8.4.19

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `espyhqwn_codecom`
--

-- --------------------------------------------------------

--
-- Table structure for table `certificate_config`
--

CREATE TABLE `certificate_config` (
  `id` int(11) NOT NULL,
  `title_main` varchar(255) DEFAULT 'Certificate',
  `title_sub` varchar(255) DEFAULT 'of Achievement',
  `event_name` varchar(255) DEFAULT 'CODECOM26',
  `organizer_name` varchar(255) DEFAULT 'Supreme Knowledge Foundation',
  `event_date` varchar(100) DEFAULT '25th January 2026',
  `event_place` varchar(100) DEFAULT 'Mankundu',
  `sig1_name` varchar(100) DEFAULT 'Prof. (Dr.) Dhrubasish Sarkar',
  `sig1_title` varchar(255) DEFAULT 'Department Chair | CSE & IT Studies',
  `sig2_name` varchar(100) DEFAULT 'Prof. Sayon Ghosh',
  `sig2_title` varchar(255) DEFAULT 'Convener, IIC(SKFGI)',
  `logo_left` varchar(255) DEFAULT 'https://mic.gov.in/assets/img/MIC-Big.png',
  `logo_center` varchar(255) DEFAULT 'https://skf.edu.in/images/skf-newlogo-new1.jpg?v=3',
  `logo_right` varchar(255) DEFAULT 'https://iic.mic.gov.in/assets/img/iic-logo.png',
  `sig1_image` varchar(255) DEFAULT '',
  `sig2_image` varchar(255) DEFAULT '',
  `sig3_name` varchar(100) DEFAULT '',
  `sig3_title` varchar(255) DEFAULT '',
  `sig3_image` varchar(255) DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `certificate_config`
--

INSERT INTO `certificate_config` (`id`, `title_main`, `title_sub`, `event_name`, `organizer_name`, `event_date`, `event_place`, `sig1_name`, `sig1_title`, `sig2_name`, `sig2_title`, `logo_left`, `logo_center`, `logo_right`, `sig1_image`, `sig2_image`, `sig3_name`, `sig3_title`, `sig3_image`) VALUES
(1, 'Certificate', 'of Achievement', 'CODECOM \'26', 'Supreme Knowledge Foundation', '6th February 2026', 'Mankundu', 'Subrata Das', 'Convener, IIC(SIMT)', 'Sayon Ghosh', 'Convener, IIC(SKFGI)', 'https://mic.gov.in/assets/img/MIC-Big.png', 'https://skf.edu.in/images/skf-newlogo-new1.jpg?v=3', 'https://iic.mic.gov.in/assets/img/iic-logo.png', 'https://codecom.hyprdevs.com/images/Subrata_das.png', 'https://codecom.hyprdevs.com/images/Sayan_sir1.png', '', '', '');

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
  `total_marks` int(11) DEFAULT NULL,
  `start_time` datetime DEFAULT NULL,
  `duration_minutes` int(11) DEFAULT 60
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exams`
--

INSERT INTO `exams` (`id`, `title`, `date`, `available`, `question_id`, `total_marks`, `start_time`, `duration_minutes`) VALUES
(11, 'Codecom Test', '2026-01-25', 0, NULL, 100, NULL, 60),
(14, 'CodeCom \'26', '2026-02-06', 0, NULL, 100, NULL, 60);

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
(263, 14, 245),
(264, 14, 217),
(267, 14, 241),
(268, 14, 221),
(269, 14, 240),
(270, 14, 239),
(271, 14, 218),
(272, 14, 235),
(273, 14, 237),
(274, 14, 232),
(275, 14, 214),
(277, 14, 219),
(278, 14, 213),
(280, 14, 230),
(281, 11, 236),
(282, 14, 222),
(283, 14, 225),
(284, 14, 223),
(285, 14, 233),
(288, 14, 216),
(289, 14, 228),
(291, 14, 243),
(292, 14, 234),
(293, 14, 226),
(294, 14, 244),
(295, 14, 229),
(296, 14, 220),
(298, 14, 215);

-- --------------------------------------------------------

--
-- Table structure for table `notices`
--

CREATE TABLE `notices` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `link_text` varchar(50) DEFAULT NULL,
  `link_url` varchar(255) DEFAULT NULL,
  `type` enum('info','warning','success','danger') DEFAULT 'info',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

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
(16, 11, 'Addition of Two Numbers', 'Write a program to take two integers as input and print their sum.', '5 3', '8', '1 2', '10 20', '0 5', '-2 4', '3', '30', '5', '2'),
(17, 11, 'Addition of Three Numbers', 'Write a program to take three integers as input and print their sum.', '1 2 3', '6', '2 2 2', '5 10 15', '0 0 5', '-1 -2 -3', '6', '30', '5', '-6'),
(28, 11, 'Sum of Array Elements', 'Write a program to take N integers as input and print the sum of all elements.', '4\r\n1 2 3 4', '10', '3\r\n5 5 5', '1\r\n10', '5\r\n1 1 1 1 1', '2\r\n-1 1', '15', '10', '5', '0'),
(29, 14, 'Check Odd or Even', 'Write a program that takes an integer N as input and determines whether it is Odd or Even. Print \"Even\" if the number is divisible by 2, and \"Odd\" otherwise.', '4', 'Even', '7', '0', '-5', '100', 'Odd', 'Even', 'Odd', 'Even'),
(30, 14, 'Leap Year Checker', 'Write a program to check if a given year is a leap year. A year is a leap year if it is divisible by 4, except for end-of-century years, which must be divisible by 400. Print \"True\" for a leap year and \"False\" otherwise.', '2020', 'True', '2021', '1900', '2000', '2024', 'False', 'False', 'True', 'True'),
(31, 14, 'Simple Countdown', 'Write a program that accepts a positive integer N and prints numbers from N down to 0 separated by spaces.', '5', '5 4 3 2 1 0', '3', '0', '1', '6', '3 2 1 0', '0', '1 0', '6 5 4 3 2 1 0'),
(32, 14, 'Generate Fibonacci Series', 'Write a program to print the first N terms of the Fibonacci series. The series starts with 0 and 1, and each subsequent number is the sum of the previous two numbers (e.g., 0, 1, 1, 2, 3, 5, ...). Input Format: A single integer N (N >= 1). Output Format: The first N terms separated by spaces.', '5', '0 1 1 2 3', '1', '2', '7', '10', '0', '0 1', '0 1 1 2 3 5 8', '0 1 1 2 3 5 8 13 21 34'),
(33, 14, 'Reverse Array', 'Given an integer N followed by an array of N integers, print the elements of the array in reverse order.', '5\r\n1 2 3 4 5', '5 4 3 2 1', '3\r\n10 20 30', '1\r\n5', '4\r\n-1 -2 3 4', '2\r\n0 1', '30 20 10', '5', '4 3 -2 -1', '1 0'),
(34, 14, 'Find the Missing Number', 'You are given an array containing N distinct numbers taken from the range 0 to N. However, one number from the range is missing. Write a program to find the missing number. Input Format: First line N, Second line N integers.', '3\r\n3 0 1', '2', '1\r\n0', '1\r\n1', '2\r\n0 1', '4\r\n0 1 2 3', '1', '0', '2', '4'),
(35, 14, 'Sum of Diagonals', 'Write a program that uses a 2D array to store an $N \\times N$ matrix. Calculate the sum of the elements on both the primary diagonal (top-left to bottom-right) and the secondary diagonal (top-right to bottom-left).Note: If the matrix size N is odd, the center element belongs to both diagonals but must be added to the sum only once.', '3\r\n1 2 3\r\n4 5 6\r\n7 8 9', '25', '2\r\n1 1\r\n1 1', '1\r\n10', '3\r\n0 1 0\r\n1 1 1\r\n0 1 0', '4\r\n1 0 0 1\r\n0 1 1 0\r\n0 1 1 0\r\n1 0 0 1', '4', '10', '1', '8'),
(36, 14, 'Sort an Array', 'Write a program to sort an array of N integers in ascending order using any sorting algorithm (e.g., Bubble Sort). Input Format: N followed by N integers.', '5\r\n64 34 25 12 22', '12 22 25 34 64', '4\r\n5 1 4 2', '3\r\n3 2 1', '5\r\n-5 2 0 -1 5', '2\r\n10 10', '1 2 4 5', '1 2 3', '-5 -1 0 2 5', '10 10'),
(38, 14, 'Merge Sorted Arrays', 'Write a program that takes two arrays, which are already sorted in ascending order, and merges them into a single sorted array. You must print the final merged array. Input Format: Line 1: N (Size of first array) Line 2: N integers (First array elements) Line 3: M (Size of second array) Line 4: M integers (Second array elements)', '3\r\n1 3 5\r\n3\r\n2 4 6', '1 2 3 4 5 6', '2\r\n10 20\r\n2\r\n5 25', '3\r\n1 2 3\r\n0', '1\r\n1\r\n1\r\n1', '3\r\n-5 0 5\r\n2\r\n-10 10', '5 10 20 25', '1 2 3', '1 1', '-10 -5 0 5 10'),
(40, 14, 'Matrix Rotation by 90 Degrees', 'Write a C program to rotate a square matrix of size N × N by 90 degrees clockwise without using any extra matrix.\r\nThe rotation must be done in-place.', '3\r\n1 2 3\r\n4 5 6\r\n7 8 9', '7 4 1\r\n8 5 2\r\n9 6 3', '2\r\n1 2\r\n3 4', '1\r\n5', '4\r\n1  2  3  4\r\n5  6  7  8\r\n9 10 11 12\r\n13 14 15 16', '3\r\n9 8 7\r\n6 5 4\r\n3 2 1', '3 1\r\n4 2', '5', '13  9  5  1\r\n14 10  6  2\r\n15 11  7  3\r\n16 12  8  4', '3 6 9\r\n2 5 8\r\n1 4 7');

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
(287, 29, 14, 241, '#include<stdio.h>\n\nint main() {\n    int n;\n    scanf(\"%d\",&n);\n    \n    if(n%2 == 0){\n        printf(\"Even\\n\");\n    }\n    else{\n        printf(\"Odd\\n\");\n    }\n  return 0;\n}', 1),
(288, 29, 14, 218, '#include<stdio.h>\n\nint main() {\n  int N;\n  scanf(\"%d\",&N);\n  if(N%2==0){\n     printf(\"Even\");}\n  else{\n     printf(\"Odd\");}\n  return 0;\n}', 1),
(289, 16, 11, 236, '#include<stdio.h>\n\nint main() {\n  int a,b,sum;\n  scanf(\"%d%d\",&a,&b);\n  sum=a+b;\n  printf(\"%d\",sum);\n  return 0;\n}', 1),
(290, 31, 14, 217, '#include<stdio.h>\n\nint main() {\n    int x;\n    scanf(\"%d\", &x);\n    if (x > 0)\n    {\n        for(int i = x; i >=0 ;i--)\n        {\n            printf(\"%d \",i);\n        }\n    }\n    else{\n        printf(\"%d\",x);\n    }\n  // Write your code here\n  return 0;\n}', 1),
(291, 40, 14, 239, '#include<stdio.h>\n\nint main() {\n  int a,b,matrix,sum;\n  scanf(\"%d%d\",&a,&b);\n  sum=a*b;\n  scanf(\"%d\",&matrix);\n  printf(\"%d\",sum);\n  return 0;\n}', 0),
(292, 29, 14, 220, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int n;\n  scanf(\"%d\",&n);\n  if(n%2==0)\n  {\n      printf(\"Even\");\n  }\n  else\n  {\n      printf(\"Odd\");\n  }\n  return 0;\n}', 1),
(293, 29, 14, 235, '#include<stdio.h>\n\nint main() {\n int x;\n scanf(\"%d\", &x);\n if(x%2==0)\n {\n     printf(\"Even\");\n }else\n {\n     printf(\"Odd\");\n }\n  return 0;\n}', 1),
(294, 29, 14, 240, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int a;\n  scanf(\"%d\",&a);\n  if(a%2==0){\n  printf(\"Even\");\n  }\n  else\n  {\n  printf(\"Odd\");\n  }\n  return 0;\n}', 1),
(295, 30, 14, 222, '#include<stdio.h>\n\nint main() {\n  int year;\n  scanf(\"%d\",&year);\n  if((year%400==0)||(year%4==0&& year%100!=0))\n  printf(\"True\");\n  else\n  printf(\"False\");\n  return 0;\n}', 1),
(296, 30, 14, 221, '#include<stdio.h>\n\nint main() {\n    int y;\n  scanf(\"%d\",&y);\n  (y%4==0&& y%400==0)? printf(\"True\") : printf(\"False\");\n  \n  return 0;\n}', 1),
(298, 30, 14, 217, '#include<stdio.h>\n\nint main() {\n    int year;\n    scanf(\"%d\",&year);\n    if (year % 4 ==0 || year % 100 ==0 && year % 400 == 0)\n    {\n        printf(\"True\");\n    }\n    else{\n        printf(\"False\");\n    }\n  // Write your code here\n  return 0;\n}', 0),
(300, 33, 14, 222, '#include<stdio.h>\n\nint main() {\n  int n,i;\n  scanf(\"%d\",&n);\n  int arr[n];\n  for(i=0;i<n;i++)\n  scanf(\"%d\",&arr[i]);\n  for(i=n-1;i>=0;i--)\n  printf(\"%d \",arr[i]);\n  return 0;\n}', 1),
(301, 30, 14, 220, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int n;\n  scanf(\"%d\",&n);\n  if(n%4==0 && n%100!=0)\n  {\n      printf(\"True\");\n  }\n  else if(n%400==0)\n  {\n      printf(\"True\");\n  }\n  else\n  {\n      printf(\"False\");\n  }\n  return 0;\n}', 1),
(302, 32, 14, 216, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int x,y,z;\n  printf(\"5\");\n  scanf(\"%d\",&x);\n  while(\"\")\n  \n  \n  \n  x=y;\n  y=x;\n  z=x+y;\n  return 0;\n}', 0),
(303, 29, 14, 217, '#include<stdio.h>\n\nint main() {\n    int x;\n    scanf(\"%d\",&x);\n    if (x%2==0)\n    {\n        printf(\"Even\");\n    }\n    else{\n        printf(\"Odd\");\n    }\n  // Write your code here\n  return 0;\n}', 1),
(304, 34, 14, 241, '#include<stdio.h>\n\nint main() {\n    int n,i;\n    scanf(\"%d\",&n);\n    \n    int arr[n];\n    for(i=0;i<=n;i++){\n        scanf(\"%d\",&arr[i+1]);\n    }\n    for(i=0;i<=n;i++){\n        if (i!= arr[i]){\n            printf(\"%d\",i);\n        }\n    }\n    \n  return 0;\n}', 0),
(305, 29, 14, 222, '#include<stdio.h>\n\nint main() {\n  int n;\n  scanf(\"%d\",&n);\n  if(n%2==0)\n  printf(\"Even\");\n  else\n  printf(\"Odd\");\n  return 0;\n}', 1),
(306, 30, 14, 213, '#include<stdio.h>\n\nint main() {\n  int year;\n  scanf(\"%d\", &year);\n  if ( (year%4==0) && (year%100==0) && (year%400==0)){\n      printf(\"True\");\n  }\n  else{\n      printf(\"False\");\n  }\n  return 0;\n}', 1),
(307, 30, 14, 240, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int a;\n  scanf(\"%d\",&a);\n  if(a%4==0){\n      printf(\"True\");\n  }\n  else{\n      printf(\"False\");\n  }\n  return 0;\n}', 0),
(308, 30, 14, 234, '#include<stdio.h>\n\nint main() {\n  int a,b;\n  scanf (\"%d\",&b);\n  if(a=b%4 && a==0)\n  \n  { \n      printf(\"False\");\n  }\n  else\n  {\n      printf(\"True\");\n  }\n    \n  return 0;\n}', 0),
(309, 29, 14, 213, '#include<stdio.h>\n\nint main() {\n  int n;\n  scanf(\"%d\", &n);\n  if (n%2==0){\n      printf(\"Even\");\n  }\n  else {\n      printf(\"Odd\");\n  }\n  return 0;\n}', 1),
(310, 31, 14, 239, '#include<stdio.h>\n\nint main() {\n  char a,i;\n  scanf(\"%d\",&a);\n  for(i=0;i<5;i++){\n      printf(\"%d\",i);\n  }\n  return 0;\n}', 0),
(311, 31, 14, 222, '#include<stdio.h>\n\nint main() {\n  int n,i;\n  scanf(\"%d\",&n);\n  for(i=n;i>=0;i--)\n  printf(\"%d \",i);\n  return 0;\n}', 1),
(312, 30, 14, 219, '#include<stdio.h>\n\nint main() {\n  int y; \n  scanf(\"%d\",&y);\n  if(y%4==0 && y%400==0 && y%100 !=0){\n      printf(\"True\");\n  }\n  else\n  printf(\"False\");\n  return 0;\n}', 1),
(313, 17, 11, 236, '#include<stdio.h>\n\nint main() {\n  int a,b,c,sum;\n  scanf(\"%d%d%d\",&a,&b,&c);\n  sum=a+b+c;\n  printf(\"%d\",sum);\n  return 0;\n}', 1),
(314, 32, 14, 217, '#include<stdio.h>\n\nint main() {\n    int N;\n    scanf(\"%d\",&N);\n    int s = 0;\n    int e = 1;\n    if (N == 1){\n        printf(\"%d \", s);\n    }\n    if(N>1){\n        \n    \n    //printf(\"%d \", s);\n    printf(\"%d %d \",s, e);}\n    \n    for (int i=2; i<N ; i++)\n    {\n        int temp = s;\n        s = e;\n        e = temp+s;\n        printf(\"%d \", e);\n        \n    }\n    \n  // Write your code here\n  return 0;\n}', 1),
(315, 38, 14, 221, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int arr1[10],arr2[10],arr3[20],s1,s2,s3,i,j;\n  scanf(\"%d\",&s1);\n  for(i=0;i<s1;i++){\n      scanf(\"%d \",&arr1[i]);\n  }\n  scanf(\"%d\",&s2);\n  for(i=0;i<s2;i++){\n      scanf(\"%d \",&arr2[i]);\n  }\n  s3=s1+s2;\n  for(i=0;i<s1;i++,j++){\n      arr3[j]=arr1[i];\n  }\n  \n  for(i=0;i<s2;i++,j++){\n      arr3[j]=arr2[i];\n  }\n  for(j=0;j<s3;j++){\n      printf(\"%d\",arr3[j]);\n  }\n  return 0;\n}', 0),
(316, 29, 14, 234, '#include<stdio.h>\n\nint main() {\n  int a,b;\n  scanf(\"%d\",&b);\n  if (a=b%2)\n  {\n      printf(\"Odd\");\n  }\n  else\n  {\n      printf(\"Even\");\n  }\n  return 0;\n}', 1),
(317, 33, 14, 243, '#include<stdio.h>\nint main()\n{\n    int x[5],i,n,r=0;\n    \n    scanf(\"%d\",&n);\n    {\n        for(i=0;i<10;i++)\n    }\n      if(n=r-x[i])\n      {\n          for(i=0;i<10;i++)\n      }\n     printf(\"\\nThe reverse of an array: \");\n     \nreturn 0;    \n}', 0),
(318, 31, 14, 213, '#include<stdio.h>\n\nint main() {\n  int n, i;\n  scanf(\"%d\", &n);\n  for(i = n; i>=0; i--)\n  {\n      printf(\"%d \", i);\n  }\n  return 0;\n}', 1),
(319, 34, 14, 222, '#include<stdio.h>\n\nint main() {\n  int n,i,sum=0,x;\n  scanf(\"%d\",&n);\n  int arr[n];\n  for(i=0;i<n;i++){\n  scanf(\"%d\",&arr[i]);\n  sum+=arr[i];\n  }\n  x=n*(n+1)/2;\n  printf(\"%d\",x-sum);\n  return 0;\n}', 1),
(320, 32, 14, 235, '#include<stdio.h>\n\nint main() {\nint x,y,i,n,c;\nscanf(\"%d\", &n);\nx=0;\ny=1;\nif(n==0)\n{printf(\"%d \",x);\n}\nprintf(\"%d \",x);\nprintf(\"%d \",y);\nfor(i=0;i<n-2;i++)\n{\n    c=x+y;\n    printf(\"%d \", c);\n    x=y;\n    y=c;\n}\n  return 0;\n}', 0),
(321, 30, 14, 216, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int year;\n  printf(\"enter the year\");\n  scanf(\"%d\",&year);\n  {\n      if (year*4 );\n  printf(\"leap year\");\n  else (not leap year);\n  }\n  return 0;\n}', 0),
(322, 29, 14, 216, '#include<stdio.h>\n\nint main() {\n  int n;\n  printf(\"number\");\n  scanf(\"%d\",&n);\n  if (n=n/2 ){\n  printf(\"the number is even\");\n  scanf(\"%d\",&)\n  else(\"the number is odd\");}\n  return 0;\n}', 0),
(323, 31, 14, 241, '#include<stdio.h>\n\nint main() {\n    int n,i;\n    scanf(\"%d\",&n);\n    \n    for(i=n;i>=0;i--){\n        printf(\"%d \",i);\n    }\n  return 0;\n}', 1),
(324, 30, 14, 235, '#include<stdio.h>\n\nint main() {\n    int x;\n    scanf(\"%d\", &x);\n if(x%4&&x%100||x%400)\n {\n     printf(\"True\");\n }\n  return 0;\n}', 0),
(325, 30, 14, 233, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int n;\n  scanf(\"%d\",&n);\n  n%2;\n  if(n=1){\n      printf(\"true\");\n  }\n  else\n  {\n      printf(\"false\");\n  }\n  return 0;\n}', 0),
(327, 36, 14, 218, '#include<stdio.h>\n\nint main() {\n  int n,ar[5],i,j;\n  scanf(\"%d\",&n);\n  for(i=0;i<n;i++){\n      scanf(\"%d\",&ar[i]);\n  }\n  for(i=0;i<n-1;i++){\n      for(j=n-1;j<i;j++){\n          if(ar[i]>ar[j]){\n              ar[i]=ar[i]+ar[j];\n              ar[j]=ar[i]-ar[j];\n              ar[i]=ar[i]-ar[j];\n             \n          }\n      }\n      //printf(\"%d\",ar[i]);\n  }\n for(i=0;i<n;i++)\n     printf(\"%d \",ar[i]) ;\n  return 0;\n}', 0),
(328, 33, 14, 221, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int ar[10];\n  int n,x,i;\n  scanf(\"%d\",&n);\n  for(i=0;i<n;i++){\n  scanf(\"%d \",ar[i]);}\n  for(i=0;i<n/2;i++){\n  x=ar[i];\n  ar[i]=ar[n-1-i];\n  ar[n-1-i]=x;\n  }\n  for(i=0;i<n;i++){\n      printf(\"%d\",ar[i]);\n  }\n  return 0;\n}', 0),
(329, 29, 14, 232, '#include<stdio.h>\n\nint main() {\n  int a;\n  scanf(\"%d\",&a);\n  if(a%2==0)\n  printf(\"Even\");\n  else\n  printf(\"Odd\");\n  return 0;\n}', 1),
(330, 32, 14, 222, '#include<stdio.h>\n\nint main() {\n  int n,i,a=0,b=1,c;\n  scanf(\"%d\",&n);\n  for(i=0;i<n;i++){\n      printf(\"%d \",a);\n      c=a+b;\n      a=b;\n      b=c;\n      \n  }\n  return 0;\n}', 1),
(331, 35, 14, 219, '#include<stdio.h>\n\nint main() {\n  int n,i ,j,ar[10][10];\n  int sum =0;\n  scanf(\"%d\", &n);\n  for(i=0;i<n;i++){\n      for(j=0;j<n;j++){\n          scanf(\"%d\",ar[i][j]);\n      }\n  }\n  for(i=0;i<n;i++){\n      for(j=0;j<n;j++){\n          sum = sum+ ar[i][i];\n      }\n  }\n  printf(\"%d\",sum);\n  return 0;\n}', 0),
(332, 31, 14, 220, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int n,i;\n  scanf(\"%d\",&n);\n  for(i=n;i>=0;i--)\n  {\n      printf(\"%d \",i);\n  }\n  return 0;\n}', 1),
(333, 31, 14, 216, '#include<stdio.h>\n\nint main() {\nint n,rev,sum=0;\nprintf(\"enter n\");\nscanf(\"%d\",&n);\nn=0\nwhile(rev*10)\n  return 0;\n}', 0),
(334, 29, 14, 228, '#include<stdio.h>\n\nint main() {\n  int n;\n  scanf(\"%d\",&n);\n  if(n%2==0){\n      printf(\"Even\");\n  }else {\n      printf(\"Odd\");\n  }\n  return 0;\n}', 1),
(335, 32, 14, 221, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int n,i,a=0,b=1,c=0;\n  scanf(\"%d\",&n);\n  while(n>=1){\n      printf(\"%d \",c);\n      a=b;\n      b=c;\n      c=a+b;\n      n--;\n  }\n  return 0;\n}', 1),
(336, 31, 14, 232, '#include<stdio.h>\n\nint main() {\n  int i,n;\n  scanf(\"%d\",&n);\n  for(i=n;i>=0;i--)\n  printf(\"%d\\t\",i);\n  return 0;\n}', 0),
(337, 31, 14, 221, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int n; \n  scanf(\"%d\",&n);\n  while(n>=0){\n      printf(\"%d \",n);\n      n--;\n  }\n  return 0;\n}', 1),
(338, 35, 14, 216, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int i,j ;\n  printf(\"enter the number\");\n  scanf(\"%d\",&i);\n  \n  return 0;\n}', 0),
(339, 30, 14, 225, '#include<stdio.h>\n\nint main() {\n  int a,b,c;\n  scanf(\"%d\",&a);\n  if(a%4==0 && a%100==0 && a%400==0){\n      printf(\"True\");\n     } else {\n      printf(\"False\");\n  }\n  return 0;\n}', 1),
(340, 31, 14, 233, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int n,i;\n\n  scanf(\"%d\",&n);\n  for(i=5;i>=n;i--)\n  {\n      printf(\"%d\\t\",i);\n  }\n  return 0;\n}', 0),
(341, 33, 14, 225, '#include<stdio.h>\n\nint main() {\n  int a[50];\n  int i,n;\n  \n  scanf(\"%d\", & n);\n  for(i=0;i<n;i++)\n  {\n      scanf(\"%d\",&a[i]);\n  }\n  for(i=n-1;i>=0;i--)\n  {\n      printf(\"%d \",a[i]);\n  }\n  \n  return 0;\n}', 1),
(342, 29, 14, 221, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int n;\n  scanf(\"%d\",&n);\n  (n%2==0)? printf(\"Even\") : printf(\"Odd\");\n  return 0;\n}', 1),
(343, 38, 14, 216, '#include<stdio.h>\n\nint main() {\n  int n,i;\n  printf(\"\")\n  return 0;\n}', 0),
(344, 33, 14, 219, '#include<stdio.h>\n\nint main() {\n  int i,n,c ,j,ar[10];\n  scanf(\"%d\",&n);\n  for(i=0;i<n;i++){\n      scanf(\"%d\",ar[i]);\n  }\n  for(i=0;i<n;i++)\n  {\n      for(j=0;j<n;j++){\n          c =ar[i];\n          ar[i]=ar[j-i];\n          ar[j-i] = c;\n      }\n  }\n  for(i=0;i<n;i++){\n      printf(\"%d \",ar[i]);\n  }\n  \n  return 0;\n}', 0),
(345, 31, 14, 240, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int a,i;\n  scanf(\"%d \",&a);\n  for(i=a;i>=0;--i){\n  printf(\"%d \",i);\n  }\n  return 0;\n}', 1),
(346, 31, 14, 218, '#include<stdio.h>\n\nint main() {\n   int n,i,j;\n   scanf(\"%d\",&n);\n   for(i=n;i>=0;i--){\n      printf(\"%d \",i);}\n  return 0;\n}', 1),
(347, 31, 14, 237, '#include<stdio.h>\n\nint main() {\n  int i,a,j,count[0];\n  scanf(\"%d\",&a);\n  for(i=0;i<=1;i++){\n   scanf(\"\")   \n  }\n  \n  return 0;\n}', 0),
(348, 38, 14, 225, '#include<stdio.h>\n\nint main() {\n  int ar[100];\n  int arr[100];\n  int a[100];\n  int n,i;\n  scanf(\"%d\",&n);\n  for(i=0;i<n;i++)\n  {\n      scanf(\"%d\",&ar[i]);\n      a[i]=ar[i];\n  }\n  for(i=0;i<n;i++)\n  {\n      scanf(\"%d\",&arr[i]);\n      a[i+n]=arr[i];\n  }\n  for(i=0;i<n+n;i++)\n  {\n      printf(\"%d \",a[i]);\n  }\n  \n  return 0;\n}', 0),
(349, 29, 14, 219, '#include<stdio.h>\n\nint main() {\n  int n;\n  scanf(\"%d\",&n);\n  if(n%2 == 0){\n      printf(\"Even\");\n  }\n  else \n  printf(\"Odd\");\n  return 0;\n}', 1),
(350, 29, 14, 243, '#include<stdio.h>\nint main() \n{\n    int n,i;\n    \n    scanf(\"%d\",&n);\n    \n    if(n%i==0)\n    printf(\"\\nThe number is even %d: \");\n    else\n    printf(\"\\nThe number is odd %d: \");\n    \nreturn 0;\n}', 0),
(351, 31, 14, 225, '#include<stdio.h>\n\nint main() {\n  int i,n;\n  scanf(\"%d\",&n);\n  for(i=n;i>=0;i--)\n  {\n      printf(\"%d \",i);\n  }\n  return 0;\n}', 1),
(352, 33, 14, 237, '#include<stdio.h>\n\nint main() {\n  int i,n,r,x,ar[10];\n  \n  return 0;\n}', 0),
(353, 32, 14, 240, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int sum=0+1,a,i;\n  scanf(\"%d\",&a);\n  for(i=0;i<=a+1;i++)\n  printf(\"%d\",i);\n  return 0;\n}', 0),
(354, 29, 14, 226, '#include<stdio.h>\n\nint main() {\n    int n=10;\n    scanf(\"%d\", &n);\n    if(n%2==0)\n    printf(\"even\");\n    else\n    printf(\"odd\");\n  return 0;\n}', 1),
(355, 30, 14, 218, '#include<stdio.h>\n\nint main() {\n int year;\n scanf(\"%d\",&year);\n if((year%4==0&& year%100 !=0)||(year%400==0)){\n     printf(\"True\");\n }\n else{\n     printf(\"False\");\n }\n  return 0;\n}', 1),
(356, 29, 14, 225, '#include<stdio.h>\n\nint main() {\n  int a;\n  scanf(\"%d\",&a);\n  if(a%2==0)\n  {\n      printf(\"Even\");\n  }\n  else \n  {\n      printf(\"Odd\");\n  }\n  return 0;\n}', 1),
(357, 31, 14, 219, '#include<stdio.h>\n\nint main() {\n  int i,n;\n  scanf(\"%d\",&n);\n  for(i=n;i>=0;i--){\n      printf(\"%d \",i);\n  }\n  return 0;\n}', 1),
(358, 36, 14, 237, '#include<stdio.h>\n\nint main() {\n  int a,ar[70],i,j;\n  scanf(\"%d\",&a);\n  for(i=0;i<=1;i++){\n      scanf(\"%d\",&ar[i]);\n  }\n  for(i=0;i<=1;i--){\n  }\n      for(j=0;j<=1;j++){\n      }\n  for(ar[i];ar[j]){\n      ar[i];ar[1];ar[j];\n      ar[j];ar[1];ar[j];\n      ar[1];ar[j];ar[i];\n  }\n  printf(\"%d\",&ar[i]);\n  return 0;\n}', 0),
(359, 40, 14, 216, '#include<stdio.h>\n\nint main() {\n  \n  return 0;\n}', 0),
(360, 34, 14, 237, '#include<stdio.h>\n\nint main() {\n  int ar[60],n,i;\n  scanf(\"%d\",&n);\n  for(i=0;i<=3;i--){\n      scanf(\"%d\",&ar[i]);\n  }\n  for(i=1;i<=3;i--){\n      printf(\"%d\",&ar[i]);\n  }\n  return 0;\n}', 0),
(361, 31, 14, 228, '#include<stdio.h>\n\nint main() {\n  int n,i;\n  scanf(\"%d\",&n);\n  for(i=n;i>=0;--i){\n      \n      printf(\"%d \",i);\n      \n  }\n  return 0;\n}', 1),
(362, 36, 14, 222, '#include<stdio.h>\n\nint main() {\n  int n,i;\n  scanf(\"%d\",&n);\n  int arr[n];\n  for(i=0;i<n;i++)\n  {\n      scanf(\"%d\",&arr[i]);\n  }\n  for(i=n-1;i>=0;i--)\n  printf(\"%d \",arr[i]);\n  return 0;\n}', 0),
(363, 31, 14, 226, '#include<stdio.h>\n\nint main() {\n  int i;\n  for(i=5; i>=0; i--){\n      printf(\"%d\", i);\n  }\n  return 0;\n}', 1),
(364, 33, 14, 218, '#include<stdio.h>\n\nint main() {\n  int n,ar[10],i;\n  scanf(\"%d\",&n);\n  for(i=1;i<=n;i++){\n      scanf(\"%d\",&ar[i]);\n  }\n  for(i=n;i>=1;i--){\n      printf(\"%d \",ar[i]);\n  }\n  return 0;\n}', 1),
(365, 34, 14, 221, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int n ,i,ar[10];\n  scanf(\"%d\",&n);\n  for(i=0;i<n;i++){\n      scanf(\"%d\",&ar[i]);\n  }\n  for(i=0;i<n;i++){\n      if(ar[i]!=i){\n          printf(\"%d\",i);\n      }\n  }\n  return 0;\n}', 0),
(366, 29, 14, 214, '#include<stdio.h>\n\nint main() {\n  int  number;\n  scanf(\"%d\", &number);\n  if (number % 2==0)\n      printf(\"Even\");\n  else \n    printf(\"Odd\");\n  return 0;\n}', 1),
(367, 32, 14, 219, '#include<stdio.h>\n\nint main() {\n  int i, n, fib,a=0,b=1,c;\n  scanf(\"%d\",&n);\n  for(i=0;i<=n;i++){\n      printf(\"%d \",c);\n      c=a+b;\n      a=c;\n      b=a;\n  }\n\n  return 0;\n}', 0),
(368, 30, 14, 243, '#include<stdio.h>\nint main()\n{\n    int y,n;\n    \n    scanf(\"%d %d\",&n,&y);\n    \n    if(n=y/4)\n    printf(\"\\nTrue: \",n);\n    else \n    printf(\"\\nFalse: \",n);\n    \nreturn 0;\n}', 0),
(369, 40, 14, 244, '#include<stdio.h>\n\nint main() {\n  \n  return 0;\n}', 0),
(370, 36, 14, 219, '#include<stdio.h>\n\nint main() {\n  int n, i, ar[10],j,c ;\n  scanf(\"%d\",&n);\n  for(i=0;i<n;i++){\n      scanf(\"%d\",&ar[i]);\n       }\n       for(i=0;i<n;i++){\n           for(j=0;j<n-1-i;j++){\n               if(ar[i]>ar[j+1]){\n                   c=ar[j+1];\n                   ar[j+1]=ar[i];\n                   ar[i]=c;\n               }\n           }\n       }\n       for(i=0;i<n;i++){\n           printf(\"%d \",ar[i]);\n       }\n  return 0;\n}', 0),
(371, 36, 14, 225, '#include<stdio.h>\n\nint main() {\n  int ar[100];\n  int arr[100];\n  int n,i,j;\n  scanf(\"%d\",&n);\n  for(i=0;i<n;i++)\n  {\n      scanf(\"%d\",&ar[i]);\n  }for(j=0;j<n;j++)\n  {\n      \n  \n  for(i=0;i<n;i++)\n  {\n    if(ar[i]<arr[j])\n    arr[j]=ar[i];\n  }\n  }\n  for(j=0;j<n;j++)\n  \n  {\n  printf(\"%d\",arr[j]);\n  }\n  \n  return 0;\n}', 0),
(372, 30, 14, 241, '#include<stdio.h>\n\nint main() {\n    int y;\n    scanf(\"%d\",&y);\n    \n    if((y%4 == 0)&&(y%100==4)||(y%400==0)){\n        printf(\"True\");\n    }\n    else{\n        printf(\"False\");\n    }\nreturn 0;\n}', 1),
(373, 35, 14, 244, '#include<stdio.h>\n\nint main() {\n  \n  return 0;\n}', 0),
(374, 30, 14, 244, '#include<stdio.h>\n\nint main() {\n    scanf(\"%d\",leap year)\n  return 0;\n}', 0),
(375, 36, 14, 244, '#include<stdio.h>\n\nint main() {\n    \n    return 0;\n}', 0),
(376, 34, 14, 216, '#include<stdio.h>\n\nint main() {\n \n  return 0;\n}', 0),
(377, 31, 14, 223, '#include<stdio.h>\n\nint main() {\n  // Write yinour code here\n    int n;\n    scanf(\"%d\", &n);\n    for(int i=n; i<=n; i--){\n        printf(\"%d \", i);\n    }\n  return 0;\n}', 0),
(378, 30, 14, 232, '#include<stdio.h>\n\nint main() {\n  int a;\n  scanf(\"%d\",&a);\n  if(a%4==0 && a%400==0 || a%100!=0)\n  {\n  printf(\"True\");\n  }\n  else\n  {\n  printf(\"False\");\n  }\n  return 0;\n}', 0),
(379, 29, 14, 239, '#include<stdio.h>\n\nint main() {\n  int  num;\n  if(\"num % 2 == 0\")\n    printf(\"%d\",Even);\n  else\n    printf(\"%d\",Odd);\n  return 0;\n}', 0),
(380, 36, 14, 223, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int a[]={64, 34,25, 12, 22};\n  for(int i=0; i<5; i++){\n    if(a[i]<a[1] && a[i]< a[2] && a[i]< a[3] && a[i]< a[4] ){\n        printf(\"%d\", a[i]);\n    }\n    }\n  }\n  return 0;\n}', 0),
(381, 33, 14, 240, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int a[10],i,n;\n  scanf(\"%d\",n);\n  for(i=n;i>=0;--i){\n      printf(\"%d\",i);\n  }\n  return 0;\n}', 0),
(382, 30, 14, 223, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int year;\n  scanf(\"%d\", &year);\n  if(year%4==0){\n      printf(\"True\");\n  }\n  return 0;\n}', 0),
(383, 31, 14, 243, '#include<stdio.h>\nint main()\n{\n    int n=0,i;\n    \n    scanf(\"%d\",&n);\n    {\n        (i=0;i<10;i++)\n    }\n    \n    if(i=1)\n    n=n-i;\n     printf(\"\\nThe numbers are: \",n);\n     \nreturn 0;    \n}', 0),
(384, 34, 14, 223, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n    int n;\n    scanf(\"%d\", &n);\n    int a[];\n    for(int i=0; i<n; i++){\n        scanf(\"%d\", &a[i]);\n    }\n    \n    for(int j=0; j<n ; j++){\n        if(a[j]!=)\n    }\n  return 0;\n}', 0),
(385, 33, 14, 223, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n    int n;\n    scanf(\"%d\", &n);\n    int a[];\n    for(int i=0; i<n; i++){\n        scanf(\"%d \", &a[i]);\n    }\n    \n    for(int i=n; i; i--){\n        printf(\"%d\", a[i]);\n    }\n    \n    \n  return 0;\n}', 0),
(386, 29, 14, 223, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int n;\n  scanf(\"%d\", &n);\n  \n  if(n%2==0){\n  printf(\"even\", n);\n  }\n  return 0;\n}', 0),
(387, 34, 14, 244, '#include<stdio.h>\n\nint main() {\n    printf(\"%d\",)\n  return 0;\n}', 0),
(388, 32, 14, 243, '#include<stdio.h>\nint main()\n{\n    int n=0,i,r;\n    \n    scanf(\"%d,%d\",&n,&r);\n    \n    for(i=1;i<=10;i++)\n    \n    r=n+i;\n    printf(\"\\nThe number is: \",r);\n    \n return 0;  \n}', 0),
(390, 31, 14, 244, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  return 0;\n}', 0),
(391, 38, 14, 223, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n    int n1;\n    scanf(\"%d\", &n1);\n    int a[];\n    for(int i=0; i<n1; i++){\n        scanf(\"%d\", &a[i]);\n    }\n    \n    int n2;\n    scanf(\"%d\", &n2);\n    int b[];\n    for(int i=0; i<n2; i++){\n        scanf(\"%d\", &b[i]);\n    }\n    \n    for(int i=0; i<n1; i++){\n        for(int j=0; j<n2; j++){\n        printf(\"%d\", a[i]);\n    }\n    }\n  return 0;\n}', 0),
(392, 30, 14, 229, '#include<stdio.h>\n\nint main() {\n  //Write your code here\n  return 0;\n', 0),
(393, 32, 14, 244, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  return 0;\n}', 0),
(394, 40, 14, 213, '#include<stdio.h>\n\nint main() {\n  int n, arr[50][50];\n  scanf(\"%d\", n);\n  int i,j;\n  for(i=0; i<=n; i++)\n  {\n      for(j=0; j<=n; j++)\n      scanf(\"%d\", &arr[i][j]);\n  }\n  for(i=0; i<=n; i++)\n  {\n      for(j=0; j<=n; j++)\n      {\n          printf(\"%d\", arr[j][i]);\n      }\n  }\n  return 0;\n}', 0),
(395, 30, 14, 226, '#include<stdio.h>\n\nint main() {\n    int y;\n    scanf(\"%d\",&y);\n    if(y%4==0)\n    printf(\"leap year\");\n    else\n    printf(\"not a leap year\");\n  return 0;\n}', 0),
(396, 33, 14, 244, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  return 0;\n}', 0),
(397, 31, 14, 230, '#include<stdio.h>\n\nint main() {\n    a=5;\n    for a range (5,0);\n    a=0;\n    printf(\"dec(a)\")\n  return 0;\n}', 0),
(398, 29, 14, 244, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  return 0;\n}', 0),
(399, 28, 11, 236, '#include<stdio.h>\n\nint main() {\n  int n,i,sum=0;\n  int arr[100];\n  scanf(\"%d\",&n);\n  for(i=0;i<=n;i++){\n      scanf(\"%d\",&arr[i]);\n  }\n  sum=sum+arr[i];\n  printf(\"%d\",&sum);\n  \n  return 0;\n}', 0),
(400, 38, 14, 244, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  return 0;\n}', 0),
(401, 34, 14, 233, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int n,i;\n  int arr[50];\n  scanf(\"%d\",&n);\n  for(i=0;i<n;i++)\n  {\n      printf(\"%d\",arr);\n      scanf(\"%d\",&arr[i]);\n      \n  }\n  return 0;\n}', 0),
(402, 32, 14, 220, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  int n,a=0,b=1,i;\n  scanf(\"%d\",&n);\n  for(i=0;i<n;i++)\n  {\n      printf(\"%d \",a);\n      a=a+b;\n      b;\n      \n  }\n  return 0;\n}', 1),
(403, 32, 14, 234, '#include<stdio.h>\n\nint main() \n{\n  int a,b,c,fib;\n  scanf(\"%d\"&fib);\n  for(b=0;b<=fib;b++)\n  {\n      c=b+a;\n      a=c+b;\n      c=a+b;\n  }\n  printf(\"%d\",c);\n  return 0;\n}', 0),
(404, 31, 14, 215, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  return 0;\n}', 0),
(405, 32, 14, 215, '#include <stdio.h>\r\n\r\nint main() {\r\n    int num1 = 0;\r\n    int num2 = 1;\r\n    int num3 = 1;\r\n    int num4 = 2;\r\n    int num5 = 3;\r\n\r\n    printf(\"0,1,1,2,3\");\r\n    return 0;\r\n}\r\n', 0),
(406, 30, 14, 215, '#include <stdio.h>\r\n\r\nint main() {\r\n    int year;\r\n\r\n    // printf(\"enter a number\");\r\n    scanf(\"%d\", &year);\r\n\r\n    if (year / 4 == 0) {\r\n        printf(\"False\");\r\n    } else {\r\n        printf(\"True\");\r\n    }\r\n\r\n    // printf(\"enter a number\");\r\n    scanf(\"%d\", &year);\r\n\r\n    if (year / 2 == 0) {\r\n        printf(\"False\");\r\n    } else {\r\n        printf(\"false\");\r\n    }\r\n\r\n    return 0;\r\n}\r\n', 0),
(407, 29, 14, 215, '#include <stdio.h>\r\n\r\nint main() {\r\n    int num;\r\n    // printf(\"enter a number\");\r\n    scanf(\"%d\", &num);\r\n\r\n    if (num / 2 == 0) {\r\n        printf(\"Even\");\r\n    } else {\r\n        printf(\"Odd\");\r\n    }\r\n\r\n    return 0;\r\n}\r\n', 1),
(408, 34, 14, 215, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  return 0;\n}', 0),
(409, 38, 14, 215, '#include<stdio.h>\n\nint main() {\n  // Write your code here\n  return 0;\n}', 0);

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
  `psd` varchar(50) NOT NULL,
  `manual_score` int(11) DEFAULT 0,
  `ld_dept` varchar(50) DEFAULT NULL,
  `m1_dept` varchar(50) DEFAULT NULL,
  `m2_dept` varchar(50) DEFAULT NULL,
  `m3_dept` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teams`
--

INSERT INTO `teams` (`id`, `team_name`, `ld_name`, `ld_ph`, `ld_em`, `m1_name`, `m1_ph`, `m2_name`, `m2_ph`, `m3_name`, `m3_ph`, `psd`, `manual_score`, `ld_dept`, `m1_dept`, `m2_dept`, `m3_dept`) VALUES
(212, 'Team Lucifer', 'Soham Ghosh', '8145731337', 'sohammailid@gmail.com', 'Rahul Chakraborty', '9830717153', 'Utkarsh Yadav', '6289742877', '', '', '8145731337', 50, 'CSE', 'CSE', 'BCA', ''),
(213, 'CODE COMMRADE', 'Bikash Shaw', '6289258652', 'bshaw2886@gmail.com', 'Bitanu Sen', '8345870322', 'Rana Roy', '6290313021', '', '', '6289258652', 50, 'BCA', 'BCA', 'BCA', NULL),
(214, 'Logic Loopers', 'Sanchita Mahato', '8777809757', 'kushwahasanchita15@gmail.com', 'Anurag Kumar ', '8910983644', 'Ritik Pal', '8240393284', '', '', '8777809757', 50, 'BCA', 'BCA', 'BCA', NULL),
(215, 'NEXUS', 'Sunny Kumar Mahato ', '9330464866', 'chitti3e@gmail.com', 'Pusapati Chitti Babu ', '8309133770', 'Sneha Singh', '6291186173', '', '', '9330464866', 50, 'AIML', 'AIML', 'AIML', NULL),
(216, 'The Compilers ', 'Rupam Adhikari ', '9933460148', 'rupamadhikari993@gmail.com', 'Ankush Maity', '8926378919', 'Shambo majumder ', '', '', '', '9933460148', 50, 'Cyber Security', 'Cyber Security', 'Cyber Security', NULL),
(217, 'Fleet Coding Company (FCC)', 'Subhajit Roy ', '8101492690', 'sr6912985@gmail.com', 'Amitaksha Chakraborty ', '7601805594', '', '', '', '', '8101492690', 50, 'CSE', 'BCA', '', NULL),
(218, 'Syntax Squad', 'Ankita Prasad', '6297858335', 'ankitaprasad20070204@gmail.com', 'Ayushi Saha', '9830087788', 'Harshita Pathak', '9330858065', '', '', '6297858335', 50, 'BCA', 'BCA', 'BCA', NULL),
(219, 'Code starters ', 'Rehena Khatun ', '8145173013', 'khatunrehana58072@gmail.com', 'Aarohi Saha', '9830087702', '', '', '', '', '8145173013', 50, 'BCA', 'BCA', '', NULL),
(220, 'Coder Knight', 'Rupankar Das', '6297730145', 'rupankardas1975@gmail.com', 'Uma Shankar Das', '9339959270', 'Amit Santra', '9903223532', '', '', '6297730145', 50, 'CSE', 'CSE', 'CSE', NULL),
(221, 'illuminati', 'Arka Dutta ', '9831685005', 'arkadutta2023@gmail.com', 'Dhrubajyoti Sarkar ', '9875479297', 'Apurba Dolui', '7679782802', '', '', '9831685005', 50, 'BCA', 'BCA', 'BCA', NULL),
(222, 'Don\'t know ', 'Jatin Sahani ', '9831950841', 'sahanijatin91@gmail.com', 'Sounak Datta ', '6296544500', 'Akanksha Bharti                                                                                    ', '9835586078', '', '', '9831950841', 50, 'Cyber Security', 'Cyber Security', 'Cyber Security', ''),
(223, 'Neural Coders ', 'Suraj Kumar Shaw ', '6289494441', 'surajsatelier@gmail.com', 'Tanvi Srivastav', '6291205403', 'Ritika Singh ', '8777482366', '', '', '6289494441', 50, 'AIML', 'AIML', 'BCA', NULL),
(224, 'BREAKER', 'Shantanu giri ', '7857883909', 'demo1@gmail.com', 'Shivam Kumar Mishra ', '6291631958', '', '', '', '', '121212', 50, 'BCA', 'BCA', '', ''),
(225, 'CODE crew ', 'Pabitra Debnath ', '8100680834', 'pabitra62895@gmail.com', 'Subhra Sardar ', '8585810109', 'Hemant Pandit', '9748934046', '', '', '8100680834', 50, 'BCA', 'BCA', 'BCA', ''),
(226, 'Xcode', 'Faran Ali', '7439968900', 'mr.faran.06@gmail.com', 'Govind Upadhyay ', '7439968900', '', '', '', '', '7439968900', 50, 'BCA', 'BCA', '', NULL),
(227, 'Team trio', 'Anjalika Bannerjee ', '9433789677', 'anjalikabanerjee95@gmail.com', 'Ankit Chowdhury ', '7908964303', 'Ankita koley', '8250204776', '', '', '9433789677', 50, 'BCA', 'BCA', 'BCA', NULL),
(228, 'Binary Beasts', 'Arindam Das', '6297017612', 'darindam735@gmail.com', 'Arko Seth ', '93396664360', 'Tuhin Bhuiya ', '9903687078', '', '', '6297017612', 50, 'BCA', 'BCA', 'BCA', ''),
(229, 'Civic coders', 'Aryan Singh ', '8910475018', 'aryan1singh4@gmai.com', 'Yash Singh ', '9875546209', 'Palak Dubey ', '9875463720', '', '', '8910475018', 50, 'AIML', 'AIML', 'AIML', ''),
(230, 'Chromatics Creation', 'Aditya Shaw ', '891067790', 'shawaditya602@gmail.com', 'Balla Kiran', '9330398861', '', '', '', '', '891067790', 50, 'ECE', 'AIML', '', ''),
(231, 'Red ', 'Subhajit Kundu ', '6291361767', 'subhajitkundu220@gmail.com', 'Souvik khan ', '8910432928', '', '', '', '', '6291361767', 50, 'BCA', 'BCA', '', ''),
(232, 'Trio', 'Rudro Prasad', '9674587183', 'rudi0485504@gmail.com', 'Ritisha Pal ', '8902233522', 'Saptika Das', '6290874085', '', '', '9674587183', 50, 'BCA', 'BCA', 'BCA', ''),
(233, 'SSB ', 'Bikram Mandal ', '9547842819', 'mrbmandal001@gmail.com', 'Shrestha Roy', '9732423356', 'Shreya Ghosh ', '9064624988', '', '', '9547842819', 50, 'BCA', 'BCA', 'BCA', ''),
(234, 'Think Tank', 'Supriya Biswas', '8617810650', 'supriya2005biswas@gmail.com', 'Swastika Das', '8967852378', 'Tanushree Paul', '9382918726', '', '', '8617810650', 50, 'BCA', 'BCA', 'BCA', ''),
(235, 'The Linkers', 'Disha Saha', '7501311874', 'dishasaha857@gmail.com', 'Rachita Bera ', '8293378150', 'Moutusi Adak ', '9732872333', '', '', '7501311874', 50, 'BCA', 'BCA', 'BCA', ''),
(236, 'SSS Group ', 'Suprasanna Tarafter', '7439643683', 'suprasannatarafder33@gmail.com', 'Subham Modak ', '', 'Sourav Dey', '', '', '', '7439643683', 50, 'BCA', 'BCA', 'BCA', ''),
(237, 'SRR', 'Rumpa Pal', '6294815842', 'palrumpa662@gmail.com', 'Sabnam Parvin', '9332447262', 'Romana Parvin', '9242230690', '', '', '6294815842', 50, 'BCA', 'BCA', 'BCA', ''),
(239, 'Tanwe sharma', 'Tejaswi sharma', '6290418768', 'sharmatehaswi8768@gmail.com', 'Bhumika singh', '8910473540', '', '', '', '', '6290418768', 50, 'BCA', 'BCA', '', NULL),
(240, 'Total Coding ', 'Ranak Das', '9874785331', 'dasranak2005@gmail.com', 'Shubham Ghosh', '8509519940', 'Shubho Baruy', '8777243313', '', '', '9874785331', 50, 'BCA', 'BCA', 'BCA', ''),
(241, 'Code Breakers', 'Snehil Prasad', '8100168426', 'prasadsnehil777@gmail.com', 'Shivam Kumar Mishra', '6291631958', 'Shantanu Kumar Giri', '7857883909', '', '', '8100168426', 50, 'BCA', 'BCA', 'BCA', ''),
(242, 'ELITE ENTITY', 'Supratim Ghosal', '8348719559', 'suprotimghosal7@gmail.com', 'Madhupa Banik', '7811862219', '', '', '', '', '8348719559', 50, 'BCA', 'BCA', '', ''),
(243, 'AURA FARM', 'Somnath Prasad ', '6291444530', 'Snprasad2006@gmail.com', 'RAMASHAWER SHAW ', '6291444530', '', '', '', '', '6291444530', 50, 'BCA', 'BCA', '', ''),
(244, 'Kolkata Coder', 'Nawin Rao', '9330784292', 'nawinrao2021@gmail.com', 'Risikesh Roy', '8017940356', '', '', '', '', '123456', 50, 'BCA', 'BCA', '', ''),
(245, 'Demo', 'Rajesh Mondal', '7908971122', 'demo@gmail.com', '', '', '', '', '', '', 'demo', 0, 'BCA', '', '', '');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `certificate_config`
--
ALTER TABLE `certificate_config`
  ADD PRIMARY KEY (`id`);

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
-- Indexes for table `notices`
--
ALTER TABLE `notices`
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
-- AUTO_INCREMENT for table `certificate_config`
--
ALTER TABLE `certificate_config`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `exams`
--
ALTER TABLE `exams`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `exam_attempts`
--
ALTER TABLE `exam_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=299;

--
-- AUTO_INCREMENT for table `notices`
--
ALTER TABLE `notices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `questions`
--
ALTER TABLE `questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `results`
--
ALTER TABLE `results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `submissions`
--
ALTER TABLE `submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=410;

--
-- AUTO_INCREMENT for table `teams`
--
ALTER TABLE `teams`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=246;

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
