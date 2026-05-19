-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : mar. 05 mai 2026 à 18:36
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `restaurant_db`
--

-- --------------------------------------------------------

--
-- Structure de la table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `name`, `created_at`) VALUES
(1, 'admin', '0192023a7bbd73250516f069df18b500', 'المدير العام', '2026-03-17 19:49:07');

-- --------------------------------------------------------

--
-- Structure de la table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `work_date` date NOT NULL,
  `status` enum('present','absent','late') DEFAULT 'present',
  `note` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `attendance`
--

INSERT INTO `attendance` (`id`, `employee_id`, `work_date`, `status`, `note`, `created_at`) VALUES
(1, 1, '2026-03-27', 'present', 'good', '2026-03-27 13:43:42'),
(2, 1, '2026-04-07', 'late', 'no', '2026-04-07 17:48:46'),
(3, 2, '2026-04-17', 'late', 'no', '2026-04-17 17:42:29'),
(4, 3, '2026-05-01', 'late', '', '2026-05-01 22:15:06');

-- --------------------------------------------------------

--
-- Structure de la table `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `zone` varchar(50) DEFAULT '',
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `customers`
--

INSERT INTO `customers` (`id`, `name`, `address`, `zone`, `phone`, `password`, `created_at`) VALUES
(2, 'sasou', 'guelma', '', '0657076642', '$2y$10$WTTFo1iRJ7HrmoIW8AcjgOwc564UP5nGSijrNX85Qd0oBSSyEEpL.', '2026-03-12 22:58:02'),
(4, 'sonia', 'guelma', '', '06570766', '$2y$10$7dzgUgUk9CJG7IgMZX5UCu0Oip7o/FTXOu0NNoCwVLBWr0KUXCs3u', '2026-03-16 20:27:35'),
(5, 'sonia', 'guelma', '', '2', '$2y$10$BV1Z/mxvPvUnT31IOtxyf..usgf/NS4bmgVLtsHQzvgRuwRAIkid2', '2026-03-16 21:15:12'),
(6, 'fo', 'VHG', '', '11', '$2y$10$EwDc7Cz1kGHbZZeXqylv9O3BdI1wziaXJ9FBB6dmBeyxi/ibhvhvW', '2026-03-16 21:16:28'),
(7, 'sonia', 'HVH', '', '23', '$2y$10$GjDFB2xMnFqqBZJfB9.eTui.eR0O0KVWiKExiPALGTbr4BdnmT8Iq', '2026-03-17 18:34:59'),
(8, 'sonia', 'HVH', '', '3', '$2y$10$cGNRr9RuC/fouwZndQss9.PTtkYUz.CRTzQrTrFFI05t2EQGK2OrC', '2026-03-17 19:59:35'),
(9, 'sonia', ',', '', '24', '$2y$10$gDEau4.IXj78SuZIeQZws.s1TlEq0TYw4RNCe.jYpOLzwWBl5OaUK', '2026-03-27 13:39:59'),
(10, '2', 'VHGJUGY7T4Y7GG', '', 'Y7HUG', '$2y$10$3VFYQqJtgzzjYF5lUGOa7OLG.tpEiKoYQONSbipwD9fJ7joy9npwG', '2026-04-05 10:10:54'),
(11, 'sara', 'هيلوبوليس', '', '5', '$2y$10$ectm3fnpBovgCIisYOg/aeiNhMdDMzcmHgdsabP.cM5xpvBPYkymK', '2026-04-10 13:58:10'),
(12, 'sonia', 'جورودون', '', '1', '$2y$10$XeTOP9sDg8bNoNjAns9B5OHOV.bnxKVy4InCXAQaX1GEW2elKfnXm', '2026-04-10 22:03:37'),
(13, 'sara', 'هيلوبوليس', '', '8', '$2y$10$fW0TjAGgM0X8ljewbUVD0euI4h1UKb0j2D6cPOxCwCxKjWXGbhxra', '2026-04-10 22:06:31'),
(14, 's', 'هيلوبوليس', '', '9', '$2y$10$jVR/ADctE16ppf/wb0N8Je3xwdnKl2VUB6veqKzRgJvwdPqYnK.Ne', '2026-04-10 22:22:40'),
(15, 's', 'هيلوبوليس', 'بولفار', '66', '$2y$10$9peKapCxCNItDB7Oecp8RuSeumARunsqX2BcKQGnNxy5fBRaeNoaO', '2026-04-10 22:38:32'),
(17, 'sara', 'هيلوبوليس', '', '0657', '$2y$10$7BoxqJ86sbz9Or/j0o.KMu/ZtFd8.QJkBHpnl5VqEFdrCrxLqQbM6', '2026-04-15 19:50:57'),
(18, 'sousou', 'هيلوبوليس', '', '00', '$2y$10$jmEmfpHU1ZUWP42Drz7acO2fpsaWe6Fo82OVguXTGiC.zO6ncF8Ie', '2026-04-17 22:34:31'),
(19, 'bn', 'هيلوبوليس', '', '09', '$2y$10$KXJO4xUYe5694hUw8At6mONOKjTLWBoBLrLSlHb1ULhvJlSjPhVDq', '2026-05-01 16:17:12'),
(20, 'moh', 'guelma', '', '044', '$2y$10$Nup5v.A05ae5HF9AZxjo4OisfanUG1OiCEkj2CLBAYcnW2KDcHLSK', '2026-05-02 09:38:13');

-- --------------------------------------------------------

--
-- Structure de la table `delivery_points`
--

CREATE TABLE `delivery_points` (
  `id` int(11) NOT NULL,
  `employee_name` varchar(100) NOT NULL,
  `points` int(11) DEFAULT 0,
  `deliveries_count` int(11) DEFAULT 0,
  `earn` decimal(10,2) DEFAULT 0.00,
  `record_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `delivery_points`
--

INSERT INTO `delivery_points` (`id`, `employee_name`, `points`, `deliveries_count`, `earn`, `record_date`) VALUES
(1, 'علي', 2, 2, 100.00, '2026-03-12'),
(3, 'علي', 4, 4, 200.00, '2026-03-16'),
(7, 'علي', 2, 2, 100.00, '2026-03-17'),
(9, 'علي', 2, 2, 100.00, '2026-03-27'),
(11, 'علي', 3, 3, 150.00, '2026-03-29'),
(14, 'علي', 1, 1, 50.00, '2026-04-05'),
(15, 'علي', 4, 4, 200.00, '2026-04-10'),
(19, 'علي', 2, 2, 100.00, '2026-04-11'),
(21, 'علي', 2, 2, 100.00, '2026-04-12'),
(23, 'علي', 1, 1, 50.00, '2026-04-13'),
(24, 'علي', 4, 4, 200.00, '2026-04-15'),
(28, 'علي', 5, 5, 250.00, '2026-04-16'),
(33, 'علي', 11, 11, 550.00, '2026-04-17'),
(44, 'علي', 1, 1, 50.00, '2026-04-26'),
(45, 'علي', 5, 5, 250.00, '2026-05-01'),
(50, 'علي', 4, 4, 200.00, '2026-05-02');

-- --------------------------------------------------------

--
-- Structure de la table `employees`
--

CREATE TABLE `employees` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `role` enum('chef','delivery','manager') NOT NULL,
  `age` int(11) DEFAULT NULL,
  `years_exp` int(11) DEFAULT 0,
  `phone` varchar(20) DEFAULT NULL,
  `salary` decimal(10,2) DEFAULT 0.00,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `photo` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `is_on_shift` tinyint(1) DEFAULT 1,
  `shift_note` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `employees`
--

INSERT INTO `employees` (`id`, `name`, `role`, `age`, `years_exp`, `phone`, `salary`, `username`, `password`, `status`, `photo`, `created_at`, `is_on_shift`, `shift_note`) VALUES
(1, 'علي', 'chef', 30, 5, '0551000001', 45000.00, 'ali', '81dc9bdb52d04dc20036dbd8313ed055', 'active', NULL, '2026-03-12 20:56:27', 1, NULL),
(2, 'محمد', 'delivery', 27, 3, '0551000002', 35000.00, 'med', '81dc9bdb52d04dc20036dbd8313ed055', 'active', NULL, '2026-03-12 20:56:27', 1, NULL),
(3, 'سارة', 'manager', 35, 8, '0551000003', 60000.00, 'sara', '81dc9bdb52d04dc20036dbd8313ed055', 'active', NULL, '2026-03-12 20:56:27', 1, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `expenses`
--

CREATE TABLE `expenses` (
  `id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `category` enum('raw_material','rent','electricity','water','salaries','maintenance','other') DEFAULT 'other',
  `expense_date` date NOT NULL,
  `added_by` varchar(100) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `expenses`
--

INSERT INTO `expenses` (`id`, `title`, `amount`, `category`, `expense_date`, `added_by`, `note`, `created_at`) VALUES
(3, 'robo', 20.00, 'maintenance', '2026-03-12', 'علي', '', '2026-03-12 22:32:27'),
(4, 's', 0.01, 'electricity', '2026-03-16', 'علي', 'd', '2026-03-16 21:18:38'),
(6, 'nj', 0.10, 'maintenance', '2026-05-07', 'علي', 'jn', '2026-05-01 22:08:27');

-- --------------------------------------------------------

--
-- Structure de la table `machines`
--

CREATE TABLE `machines` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `status` enum('working','broken','maintenance') DEFAULT 'working',
  `issue_note` text DEFAULT NULL,
  `last_checked` date DEFAULT NULL,
  `added_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `machines`
--

INSERT INTO `machines` (`id`, `name`, `status`, `issue_note`, `last_checked`, `added_at`) VALUES
(1, 'فرن الطهي الرئيسي', 'working', NULL, '2026-03-12', '2026-03-12 21:53:08'),
(2, 'ثلاجة المواد الخام', 'working', '', '2026-05-04', '2026-03-12 21:53:08'),
(3, 'خلاط العصائر', 'broken', NULL, '2026-03-12', '2026-03-12 21:53:08'),
(4, 'طاولة التقطيع الكهربائية', 'maintenance', NULL, '2026-03-12', '2026-03-12 21:53:08'),
(5, 'ثلاجة العرض', 'working', NULL, '2026-03-12', '2026-03-12 21:53:08');

-- --------------------------------------------------------

--
-- Structure de la table `menu_items`
--

CREATE TABLE `menu_items` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `category` enum('traditional','salty','dessert','juice') NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `available` tinyint(1) DEFAULT 1,
  `description` text DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `menu_items`
--

INSERT INTO `menu_items` (`id`, `name`, `category`, `price`, `available`, `description`, `image_url`) VALUES
(1, 'شخشوخة بالدجاج', 'traditional', 11.00, 1, 'دجاج طري مع صلصة تقليدية', 'images/shakhshoukha.jpg'),
(2, 'شخشوخة بالخروف', 'traditional', 12.00, 1, 'خروف مع صلصة غنية', 'images/shakhshoukha_khrouf.jpg'),
(3, 'كسكس بالدجاج', 'traditional', 10.00, 1, 'كسكس مع دجاج وخضر', 'images/couscous dj.jpg'),
(4, 'كسكس بالخروف', 'traditional', 12.00, 1, 'كسكس بقطع الخروف', 'images/couscous khr.jpg'),
(5, 'ثوم صوص بيضاء', 'traditional', 5.00, 0, NULL, 'images/kefta.jpg'),
(6, 'زفيطي حار', 'traditional', 7.00, 1, NULL, 'images/zfiti.jpg'),
(7, 'بيتزا بالدجاج', 'salty', 9.00, 1, 'بيتزا مقرمشة بالدجاج', 'images/pizaa dja.jpg'),
(8, 'بيتزا بالتونة', 'salty', 10.00, 1, NULL, 'images/pizza ton.jpg'),
(9, 'بيتزا جبن مودزاريلا', 'salty', 10.00, 1, 'بيتزا بجبن الموزاريلا', 'images/pizza mod.jpg'),
(10, 'بيتزا بالخضر', 'salty', 9.00, 1, NULL, 'images/pizaa kh.jpg'),
(11, 'شورما دجاج', 'salty', 8.00, 1, 'شورما دجاج مقرمشة', 'images/chawerma.jpg'),
(12, 'طبق كبدة', 'salty', 11.00, 1, NULL, 'images/kebda.jpg'),
(13, 'بان كيك', 'dessert', 6.00, 1, NULL, 'images/gpj4.jpg'),
(14, 'كوكيز', 'dessert', 5.00, 1, NULL, 'images/kokiz.jpg'),
(15, 'باتسري', 'dessert', 6.00, 1, NULL, 'images/gpj2.jpg'),
(16, 'مقروظ', 'dessert', 5.00, 1, NULL, 'images/makrod.jpg'),
(17, 'حلويات', 'dessert', 6.00, 1, NULL, 'images/gateux.jpg'),
(18, 'قلب اللوز', 'dessert', 7.00, 1, NULL, 'images/kalb louz.jpg'),
(19, 'عصير كوكتيل', 'juice', 4.00, 1, 'عصير كوكتيل مشكل', 'images/frez.jpg'),
(20, 'عصير فراولة', 'juice', 4.00, 1, 'عصير فراولة طازج', 'images/frez.jpg'),
(21, 'عصير موز', 'juice', 4.00, 1, NULL, 'images/banan.jpg'),
(22, 'عصير حامض', 'juice', 4.00, 1, NULL, 'images/sitron.jpg');

-- --------------------------------------------------------

--
-- Structure de la table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `client_name` varchar(150) NOT NULL,
  `items` text NOT NULL,
  `order_date` date NOT NULL,
  `order_time` time NOT NULL,
  `status` varchar(50) DEFAULT 'قيد التحضير',
  `price` decimal(10,2) DEFAULT 0.00,
  `zone` varchar(100) DEFAULT '',
  `delivery_price` int(11) DEFAULT 0,
  `delivery_mins` int(11) DEFAULT 0,
  `order_type` varchar(20) DEFAULT 'delivery',
  `payment_method` varchar(20) DEFAULT 'cash',
  `accepted_by_chef` varchar(100) DEFAULT NULL,
  `accepted_at_chef` time DEFAULT NULL,
  `accepted_by_delivery` varchar(100) DEFAULT NULL,
  `delivery_started_at` time DEFAULT NULL,
  `delivered_at` time DEFAULT NULL,
  `client_arrived` tinyint(1) DEFAULT 0,
  `client_arrived_at` time DEFAULT NULL,
  `rating` tinyint(1) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `orders`
--

INSERT INTO `orders` (`id`, `client_name`, `items`, `order_date`, `order_time`, `status`, `price`, `zone`, `delivery_price`, `delivery_mins`, `order_type`, `payment_method`, `accepted_by_chef`, `accepted_at_chef`, `accepted_by_delivery`, `delivery_started_at`, `delivered_at`, `client_arrived`, `client_arrived_at`, `rating`, `notes`, `created_at`) VALUES
(1, 'moh', '[{\"id\":2,\"name\":\"شخشوخة بالخروف\",\"price\":12,\"quantity\":7,\"type\":\"menu\"},{\"id\":6,\"name\":\"زفيطي حار\",\"price\":7,\"quantity\":5,\"type\":\"menu\"}]', '2026-05-02', '17:08:26', 'تم التوصيل', 169.00, 'هيليوبوليس', 50, 5, 'delivery', 'transfer', 'علي', '17:08:41', 'علي', '17:08:46', '17:08:49', 0, NULL, NULL, NULL, '2026-05-02 16:08:26'),
(2, 'moh', '[{\"id\":6,\"name\":\"زفيطي حار\",\"price\":7,\"quantity\":4,\"type\":\"menu\"}]', '2026-05-03', '20:51:49', 'جاهز للاستلام', 28.00, '', 0, 10, 'pickup', 'cash', 'علي', '17:11:00', NULL, NULL, NULL, 1, '20:51:52', NULL, NULL, '2026-05-03 19:51:49');

-- --------------------------------------------------------

--
-- Structure de la table `salary_payments`
--

CREATE TABLE `salary_payments` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `month` varchar(7) NOT NULL COMMENT 'YYYY-MM',
  `paid_at` datetime DEFAULT current_timestamp(),
  `paid_by` varchar(100) DEFAULT NULL,
  `note` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `salary_payments`
--

INSERT INTO `salary_payments` (`id`, `employee_id`, `amount`, `month`, `paid_at`, `paid_by`, `note`) VALUES
(1, 1, 10.00, '2026-03', '2026-03-29 19:52:32', 'المدير العام', ''),
(2, 1, 5.00, '2026-04', '2026-04-03 18:35:50', 'المدير العام', ''),
(3, 3, 7.00, '2026-05', '2026-05-01 22:15:30', 'المدير العام', '');

-- --------------------------------------------------------

--
-- Structure de la table `tasks`
--

CREATE TABLE `tasks` (
  `id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `task_type` varchar(50) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `vacations`
--

CREATE TABLE `vacations` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `reason` varchar(200) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `vacations`
--

INSERT INTO `vacations` (`id`, `employee_id`, `start_date`, `end_date`, `reason`, `status`, `created_at`) VALUES
(1, 2, '2026-03-27', '2026-03-27', 'r', 'approved', '2026-03-27 13:44:00'),
(2, 2, '2026-04-02', '2026-04-02', '', 'approved', '2026-04-02 19:15:30'),
(3, 3, '2026-04-11', '2026-04-15', '', 'approved', '2026-04-03 18:36:54'),
(4, 3, '2026-04-11', '2026-04-15', '', 'approved', '2026-04-03 18:36:54'),
(5, 2, '2026-04-25', '2026-04-25', '', 'approved', '2026-04-25 23:45:02'),
(6, 1, '2026-05-01', '2026-05-03', 'la grippe', 'approved', '2026-05-01 22:14:48'),
(7, 1, '2026-05-03', '2026-05-08', '', 'approved', '2026-05-03 19:37:07'),
(8, 2, '2026-05-02', '2026-05-03', '', 'approved', '2026-05-03 19:38:18');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Index pour la table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_emp_date` (`employee_id`,`work_date`);

--
-- Index pour la table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `delivery_points`
--
ALTER TABLE `delivery_points`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_emp_date` (`employee_name`,`record_date`);

--
-- Index pour la table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Index pour la table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `machines`
--
ALTER TABLE `machines`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `menu_items`
--
ALTER TABLE `menu_items`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `salary_payments`
--
ALTER TABLE `salary_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- Index pour la table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- Index pour la table `vacations`
--
ALTER TABLE `vacations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT pour la table `delivery_points`
--
ALTER TABLE `delivery_points`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT pour la table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `machines`
--
ALTER TABLE `machines`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `menu_items`
--
ALTER TABLE `menu_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT pour la table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `salary_payments`
--
ALTER TABLE `salary_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `vacations`
--
ALTER TABLE `vacations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `salary_payments`
--
ALTER TABLE `salary_payments`
  ADD CONSTRAINT `salary_payments_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tasks_ibfk_2` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `vacations`
--
ALTER TABLE `vacations`
  ADD CONSTRAINT `vacations_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
