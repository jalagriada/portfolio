-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 02, 2025 at 05:24 AM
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
-- Database: `admin_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `admin_id`, `action`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, 'Updated website content', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-02 04:09:41'),
(2, 1, 'Updated website content', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-02 04:09:46'),
(3, 1, 'Updated website content', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-02 04:16:07'),
(4, 1, 'Updated website content', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-02 04:16:34');

-- --------------------------------------------------------

--
-- Table structure for table `admin_users`
--

CREATE TABLE `admin_users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_users`
--

INSERT INTO `admin_users` (`id`, `username`, `password`, `created_at`) VALUES
(1, 'admin', 'admin123', '2025-12-02 04:08:22');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `subject` varchar(200) DEFAULT NULL,
  `message` text NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('unread','read','replied') DEFAULT 'unread'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `name`, `email`, `subject`, `message`, `ip_address`, `user_agent`, `created_at`, `status`) VALUES
(1, 'John Albert Lagriada', 'captaincaps256@gmail.com', 'fsdf', 'sf', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-02 04:23:22', 'unread');

-- --------------------------------------------------------

--
-- Table structure for table `website_content`
--

CREATE TABLE `website_content` (
  `id` int(11) NOT NULL,
  `section` varchar(100) NOT NULL,
  `content_key` varchar(100) NOT NULL,
  `content_value` text DEFAULT NULL,
  `content_type` enum('text','json','list') DEFAULT 'text',
  `sort_order` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `website_content`
--

INSERT INTO `website_content` (`id`, `section`, `content_key`, `content_value`, `content_type`, `sort_order`) VALUES
(1, 'hero', 'name', 'John Lagriada', 'text', 0),
(2, 'hero', 'profession', 'Security Researcher', 'text', 0),
(3, 'hero', 'specialization', 'Bug Bounty Hunting', 'text', 0),
(4, 'hero', 'platforms', '\"HackerOne\", \"Google VRP\"', 'text', 0),
(5, 'hero', 'status', 'Actively hunting for vulnerabilities', 'text', 0),
(6, 'hero', 'cta_text', 'Connect With Me', 'text', 0),
(7, 'about', 'background', 'Security Researcher with focus on web application security', 'text', 0),
(8, 'about', 'experience', 'Active bug bounty hunter on HackerOne with valid bug reports submitted to Google', 'text', 0),
(9, 'about', 'methodology', 'Comprehensive security testing using manual techniques and automated tools', 'text', 0),
(10, 'about', 'passion', 'Making the internet safer by identifying and reporting security vulnerabilities', 'text', 0),
(11, 'about', 'para1', 'I\'m a dedicated security researcher specializing in identifying vulnerabilities in web applications. My journey in cybersecurity began with a curiosity about how systems can be secured and has evolved into a professional pursuit of finding and responsibly disclosing security flaws.', 'text', 0),
(12, 'about', 'para2', 'Through platforms like HackerOne, I\'ve honed my skills in vulnerability assessment and penetration testing, successfully identifying valid security issues in high-profile targets including Google. While competition is fierce in bug bounty programs, each discovery contributes to a more secure digital ecosystem.', 'text', 0),
(13, 'about', 'para3', 'My approach combines systematic testing methodologies with creative thinking to uncover vulnerabilities that automated scanners might miss.', 'text', 0),
(14, 'skills', 'primary_os', 'Linux', 'text', 0),
(15, 'skills', 'primary_tool', 'Burp Suite', 'text', 0),
(16, 'skills', 'testing_focus', '\"Web Applications\", \"APIs\"', 'text', 0),
(17, 'skills', 'vulnerability_specialties', '\"XSS\", \"IDOR\", \"SQLi\", \"Authentication Bypass\"', 'text', 0),
(18, 'skills', 'description1', 'I\'m experienced in web application security testing with a focus on discovering issues that automated scanners may miss. I combine manual techniques with targeted automation to validate findings and produce high-quality reports.', 'text', 0),
(19, 'skills', 'description2', 'My testing focuses on authentication, access control, data exposure, and injection flaws. I routinely use Burp Suite and Linux security tools during assessments and participate in bug bounty programs to stay sharp.', 'text', 0),
(20, 'experience', 'title1', 'Security Researcher / Bug Bounty Hunter', 'text', 0),
(21, 'experience', 'company1', 'HackerOne & Various Bug Bounty Programs', 'text', 0),
(22, 'experience', 'date1', '2025 - Present', 'text', 0),
(23, 'experience', 'description1', 'Actively participating in bug bounty programs, with a focus on web application security. Successfully identified and reported valid security vulnerabilities to multiple organizations including Google. Developed systematic approaches to vulnerability discovery and reporting.', 'text', 0),
(24, 'experience', 'title2', 'Independent Security Research', 'text', 0),
(25, 'experience', 'company2', 'Personal Projects & Learning', 'text', 0),
(26, 'experience', 'date2', '2018 - 2025', 'text', 0),
(27, 'experience', 'description2', 'Self-directed study and practice in cybersecurity fundamentals, web application security, and penetration testing methodologies. Built home lab environments for testing and honing security assessment skills.', 'text', 0),
(28, 'experience', 'bug_bounty_platform', '\"HackerOne\", \"Google\"', 'text', 0),
(29, 'experience', 'top_achievement', 'Valid bug reports to Google', 'text', 0),
(30, 'experience', 'cv_button_text', 'Download CV', 'text', 0),
(31, 'contact', 'email', 'johnlagriada@gmail.com', 'text', 0),
(32, 'contact', 'response_time', 'Within 24 hours', 'text', 0),
(33, 'contact', 'availability', 'Open to security collaboration and bug bounty tips', 'text', 0),
(34, 'contact', 'form_button_text', 'Send Message', 'text', 0),
(35, 'social', 'github', 'https://github.com/jalagriada', 'text', 0),
(36, 'social', 'facebook', 'https://facebook.com/johnlagriada', 'text', 0),
(37, 'footer', 'copyright', '&copy; 2025 John Lagriada. All rights reserved.', 'text', 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `admin_users`
--
ALTER TABLE `admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `website_content`
--
ALTER TABLE `website_content`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_section_key` (`section`,`content_key`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `admin_users`
--
ALTER TABLE `admin_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `website_content`
--
ALTER TABLE `website_content`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=186;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
