-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : lun. 12 mai 2025 à 03:38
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
-- Base de données : `espritjavafx`
--

-- --------------------------------------------------------

--
-- Structure de la table `adhd_responses`
--

CREATE TABLE `adhd_responses` (
  `id` int(11) NOT NULL,
  `category` varchar(50) NOT NULL,
  `pregnancy_complicated` tinyint(1) NOT NULL,
  `premature_birth` tinyint(1) NOT NULL,
  `birth_complications` tinyint(1) NOT NULL,
  `learning_delay` tinyint(1) NOT NULL,
  `hyperactive` tinyint(1) NOT NULL,
  `sleep_issues` tinyint(1) NOT NULL,
  `family_tensions` tinyint(1) NOT NULL,
  `family_adhd` tinyint(1) NOT NULL,
  `screen_time` tinyint(1) NOT NULL,
  `concentration_issue` tinyint(1) NOT NULL,
  `loses_items` tinyint(1) NOT NULL,
  `impatience` tinyint(1) NOT NULL,
  `impulsive` tinyint(1) NOT NULL,
  `emotional_issues` tinyint(1) NOT NULL,
  `user_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `adhd_responses`
--

INSERT INTO `adhd_responses` (`id`, `category`, `pregnancy_complicated`, `premature_birth`, `birth_complications`, `learning_delay`, `hyperactive`, `sleep_issues`, `family_tensions`, `family_adhd`, `screen_time`, `concentration_issue`, `loses_items`, `impatience`, `impulsive`, `emotional_issues`, `user_id`) VALUES
(16, 'Parent', 1, 1, 0, 1, 1, 1, 0, 0, 0, 1, 1, 0, 0, 1, 123456),
(17, 'Adult', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 123456),
(18, 'Parent', 1, 1, 1, 0, 1, 1, 0, 1, 0, 0, 1, 1, 1, 1, 123456),
(19, 'Parent', 1, 1, 1, 1, 0, 0, 0, 0, 1, 0, 1, 1, 0, 1, 12345),
(20, 'Parent', 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 0);

-- --------------------------------------------------------

--
-- Structure de la table `admin`
--

CREATE TABLE `admin` (
  `admin_id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(100) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `image` varchar(500) NOT NULL,
  `gender` varchar(50) NOT NULL,
  `date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `admin`
--

INSERT INTO `admin` (`admin_id`, `email`, `username`, `password`, `full_name`, `image`, `gender`, `date`) VALUES
(1, 'admin@gmail.com', 'admin', 'admin123', '', '', 'Male', '2025-02-16'),
(2, 'test', 'test', 'testfefeaz', '', '', '', '2025-02-16'),
(3, 'nada.slama', '12345678', '12345678', '', '', '', '2025-03-21');

-- --------------------------------------------------------

--
-- Structure de la table `appointment`
--

CREATE TABLE `appointment` (
  `id` int(11) NOT NULL,
  `appointment_id` int(50) NOT NULL,
  `patient_id` bigint(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `gender` varchar(50) NOT NULL,
  `description` varchar(200) NOT NULL,
  `diagnosis` varchar(255) NOT NULL,
  `treatment` varchar(255) NOT NULL,
  `mobile_number` bigint(50) NOT NULL,
  `address` varchar(500) NOT NULL,
  `date` date NOT NULL,
  `date_modify` date NOT NULL,
  `date_delete` date NOT NULL,
  `status` varchar(50) NOT NULL,
  `doctor` varchar(50) NOT NULL,
  `specialized` varchar(100) NOT NULL,
  `schedule` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `appointment`
--

INSERT INTO `appointment` (`id`, `appointment_id`, `patient_id`, `name`, `gender`, `description`, `diagnosis`, `treatment`, `mobile_number`, `address`, `date`, `date_modify`, `date_delete`, `status`, `doctor`, `specialized`, `schedule`) VALUES
(0, 0, 123, 'nada', 'Female', 'nada', 'Ophthalmologist', 'Ophthalmologist', 234567, 'GKL', '2025-03-16', '0000-00-00', '0000-00-00', 'Active', '123', 'Ophthalmologist', '2025-03-16'),
(1, 13, 13, 'ib', '', 'nnnn', 'Ophthalmologist', 'Ophthalmologist', 0, '', '2025-05-13', '0000-00-00', '0000-00-00', 'Active', '12', 'Ophthalmologist', '2025-05-11'),
(2, 22, 22, 'azerty', '', 'dddd', 'Ophthalmologist', 'Ophthalmologist', 0, '', '2025-05-06', '0000-00-00', '0000-00-00', 'Active', '12', 'Ophthalmologist', '2025-05-18'),
(23, 23, 981678, 'Foulen Foulen', 'Male', 'rzerazer', 'razeraz', 'rrazerar', 1234567890, 'nada123', '2025-05-14', '2025-05-12', '2025-05-12', 'Waiting', '0', '', '2025-05-14');

-- --------------------------------------------------------

--
-- Structure de la table `doctor`
--

CREATE TABLE `doctor` (
  `id` int(11) NOT NULL,
  `doctor_id` varchar(50) NOT NULL,
  `password` varchar(100) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `gender` varchar(100) NOT NULL,
  `mobile_number` bigint(20) NOT NULL,
  `specialized` varchar(100) NOT NULL,
  `address` varchar(200) NOT NULL,
  `image` varchar(500) NOT NULL,
  `date` date NOT NULL,
  `modify_date` date NOT NULL,
  `delete_date` date NOT NULL,
  `status` varchar(50) NOT NULL,
  `price` double NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `doctor`
--

INSERT INTO `doctor` (`id`, `doctor_id`, `password`, `full_name`, `email`, `gender`, `mobile_number`, `specialized`, `address`, `image`, `date`, `modify_date`, `delete_date`, `status`, `price`) VALUES
(0, '12', 'nada123', 'nada123', 'nada123', '', 55555555, '', 'nada123', '', '2025-05-26', '0000-00-00', '0000-00-00', 'Active', 12),
(1, '123', 'doctor123', 'hi', 'fqs@fad.com', 'men', 9876543, 'Ophthalmologist', 'GEZRE323AZ', '', '2025-02-19', '2025-02-20', '0000-00-00', 'Active', 12),
(2, '1234', 'doctor1234', 'DOCTEST', 'LGGJK@JM.C', 'men', 5343, 'Dermatologist', 'FGDSFD', '', '2025-02-19', '0000-00-00', '0000-00-00', 'Active', 12),
(3, '12', 'nada123', 'nada123', 'nada123', '', 0, '55555555', 'nada123', 'nada123', '2025-05-22', '0000-00-00', '0000-00-00', 'Active', 12);

-- --------------------------------------------------------

--
-- Structure de la table `doctrine_migration_versions`
--

CREATE TABLE `doctrine_migration_versions` (
  `version` varchar(191) NOT NULL,
  `executed_at` datetime DEFAULT NULL,
  `execution_time` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `messenger_messages`
--

CREATE TABLE `messenger_messages` (
  `id` bigint(20) NOT NULL,
  `body` longtext NOT NULL,
  `headers` longtext NOT NULL,
  `queue_name` varchar(190) NOT NULL,
  `created_at` datetime NOT NULL COMMENT '(DC2Type:datetime_immutable)',
  `available_at` datetime NOT NULL COMMENT '(DC2Type:datetime_immutable)',
  `delivered_at` datetime DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `patient`
--

CREATE TABLE `patient` (
  `id` int(11) NOT NULL,
  `patient_id` bigint(50) NOT NULL,
  `password` varchar(100) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `gender` varchar(100) NOT NULL,
  `mobile_number` bigint(20) NOT NULL,
  `address` varchar(200) NOT NULL,
  `image` varchar(500) DEFAULT NULL,
  `description` varchar(200) NOT NULL,
  `diagnosis` varchar(200) NOT NULL,
  `treatment` varchar(200) NOT NULL,
  `doctor` varchar(100) NOT NULL,
  `specialized` varchar(100) NOT NULL,
  `date` date NOT NULL,
  `date_modify` date NOT NULL,
  `date_delete` date NOT NULL,
  `status` varchar(100) NOT NULL,
  `status_pay` varchar(255) NOT NULL,
  `first_time` varchar(50) NOT NULL,
  `price` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `patient`
--

INSERT INTO `patient` (`id`, `patient_id`, `password`, `full_name`, `gender`, `mobile_number`, `address`, `image`, `description`, `diagnosis`, `treatment`, `doctor`, `specialized`, `date`, `date_modify`, `date_delete`, `status`, `status_pay`, `first_time`, `price`) VALUES
(0, 123, '123', '123', 'Male', 0, 'mestir', '', '', '', '', '12', 'Ophthalmologist', '2025-03-21', '2025-03-21', '0000-00-00', 'Active', '', 'NO', ''),
(18, 123, '123', 'nada slama', 'Female', 95885335, 'sousse', '', '', '', '', '12', '', '2025-03-15', '2025-05-21', '0000-00-00', 'Active', '', 'rezaraz', ''),
(31, 123456, '123456', 'rezarazer', '', 0, '', '', '', '', '', '12', '', '2025-03-16', '2025-05-13', '0000-00-00', 'Active', '', 'rezaraz', ''),
(32, 123852, '12852', 'raezrazer', '', 0, '', '', '', '', '', '12', '', '2025-03-16', '2025-05-13', '0000-00-00', 'Active', '', 'rezara', ''),
(33, 123456, '123456', 'raezrazer', '', 0, '', '', '', '', '', '12', '', '2025-03-19', '2025-05-13', '0000-00-00', 'Active', '', 'rzearaz', ''),
(34, 123456, '1123456', 'razerazer', 'razerazeraz', 0, '', '', '', '', '', '12', '', '2025-03-19', '2025-05-21', '0000-00-00', 'Active', '', 'rzaeraz', ''),
(35, 12345, '12345', 'nada', 'Female', 88451552, 'bsjhvd', '', '', '', '', '123', 'Ophthalmologist', '2025-03-21', '2025-03-21', '0000-00-00', 'Active', '', 'NO', ''),
(117348, 117348, '00000000', 'Foulen Foulen', 'Male', 1234567890, '123 Main Street', 'default_image.png', 'No description available.', 'No diagnosis.', 'No treatment.', '12', 'General Practitioner', '2025-05-12', '2025-05-12', '2025-05-12', 'Active', 'Unpaid', '1', '0.00'),
(981678, 981678, '00000000', 'Foulen Foulen', 'Male', 1234567890, '123 Main Street', 'default_image.png', 'No description available.', 'No diagnosis.', 'No treatment.', '12', 'General Practitioner', '2025-05-12', '2025-05-12', '2025-05-12', 'Active', 'Unpaid', '1', '0.00');

-- --------------------------------------------------------

--
-- Structure de la table `payment`
--

CREATE TABLE `payment` (
  `id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `doctor` varchar(250) NOT NULL,
  `total_days` double NOT NULL,
  `total_price` double NOT NULL,
  `date` date NOT NULL,
  `date_checkout` date NOT NULL,
  `date_pay` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `payment`
--

INSERT INTO `payment` (`id`, `patient_id`, `doctor`, `total_days`, `total_price`, `date`, `date_checkout`, `date_pay`) VALUES
(1, 4123231, '', -7, -143.5, '2025-02-20', '2025-02-13', '2025-02-23'),
(2, 321, '', 10, 205, '2025-02-20', '2025-03-02', '2025-02-23');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `adhd_responses`
--
ALTER TABLE `adhd_responses`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`admin_id`);

--
-- Index pour la table `appointment`
--
ALTER TABLE `appointment`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `doctor`
--
ALTER TABLE `doctor`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `doctrine_migration_versions`
--
ALTER TABLE `doctrine_migration_versions`
  ADD PRIMARY KEY (`version`);

--
-- Index pour la table `messenger_messages`
--
ALTER TABLE `messenger_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_75EA56E0FB7336F0` (`queue_name`),
  ADD KEY `IDX_75EA56E0E3BD61CE` (`available_at`),
  ADD KEY `IDX_75EA56E016BA31DB` (`delivered_at`);

--
-- Index pour la table `patient`
--
ALTER TABLE `patient`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `messenger_messages`
--
ALTER TABLE `messenger_messages`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
