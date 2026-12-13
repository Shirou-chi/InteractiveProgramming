-- Author: TAR UMT FBS team (M1-M4)
-- MySQL dump 10.13  Distrib 8.4.13, for Linux (aarch64)
--
-- Host: localhost    Database: tarumt_fbs
-- ------------------------------------------------------
-- Server version	8.4.13

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `tarumt_fbs`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `tarumt_fbs` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `tarumt_fbs`;

--
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admins` (
  `user_id` bigint unsigned NOT NULL,
  `granted_at` datetime NOT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `role` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'facility_admin',
  `must_change_password` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`user_id`),
  CONSTRAINT `admins_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admins`
--

LOCK TABLES `admins` WRITE;
/*!40000 ALTER TABLE `admins` DISABLE KEYS */;
INSERT INTO `admins` VALUES (2,'2026-12-11 16:12:17',NULL,'2026-12-11 16:12:17','2026-12-11 16:12:17','super_admin',0);
/*!40000 ALTER TABLE `admins` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `alumni_profiles`
--

DROP TABLE IF EXISTS `alumni_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `alumni_profiles` (
  `member_id` bigint unsigned NOT NULL,
  `graduation_year` smallint unsigned NOT NULL,
  `former_programme` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alumni_id` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `verified_at` datetime DEFAULT NULL,
  `verified_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `rejected_by` bigint unsigned DEFAULT NULL,
  `review_reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`member_id`),
  UNIQUE KEY `alumni_profiles_alumni_id_unique` (`alumni_id`),
  KEY `alumni_profiles_verified_by_foreign` (`verified_by`),
  KEY `alumni_profiles_rejected_by_foreign` (`rejected_by`),
  CONSTRAINT `alumni_profiles_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `alumni_profiles_rejected_by_foreign` FOREIGN KEY (`rejected_by`) REFERENCES `admins` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `alumni_profiles_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `admins` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alumni_profiles`
--

LOCK TABLES `alumni_profiles` WRITE;
/*!40000 ALTER TABLE `alumni_profiles` DISABLE KEYS */;
INSERT INTO `alumni_profiles` VALUES (4,2020,'Software Engineering','A20-09003','2026-12-11 16:12:18',2,'2026-12-11 16:12:18','2026-12-11 16:12:18',NULL,NULL,NULL);
/*!40000 ALTER TABLE `alumni_profiles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `action` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `target` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `booking_participants`
--

DROP TABLE IF EXISTS `booking_participants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `booking_participants` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint unsigned NOT NULL,
  `member_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `booking_participants_booking_id_foreign` (`booking_id`),
  KEY `booking_participants_member_id_foreign` (`member_id`),
  CONSTRAINT `booking_participants_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `booking_participants_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `booking_participants`
--

LOCK TABLES `booking_participants` WRITE;
/*!40000 ALTER TABLE `booking_participants` DISABLE KEYS */;
/*!40000 ALTER TABLE `booking_participants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `booking_reminders`
--

DROP TABLE IF EXISTS `booking_reminders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `booking_reminders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `starts_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `booking_reminders_booking_id_user_id_starts_at_unique` (`booking_id`,`user_id`,`starts_at`),
  KEY `booking_reminders_user_id_foreign` (`user_id`),
  CONSTRAINT `booking_reminders_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `booking_reminders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `booking_reminders`
--

LOCK TABLES `booking_reminders` WRITE;
/*!40000 ALTER TABLE `booking_reminders` DISABLE KEYS */;
/*!40000 ALTER TABLE `booking_reminders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bookings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `member_id` bigint unsigned NOT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `unit_id` bigint unsigned NOT NULL,
  `booking_as` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `qr_token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `checked_in_at` datetime DEFAULT NULL,
  `purpose` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `reject_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bookings_qr_token_unique` (`qr_token`),
  KEY `bookings_member_id_foreign` (`member_id`),
  KEY `bookings_approved_by_foreign` (`approved_by`),
  KEY `bookings_unit_id_foreign` (`unit_id`),
  CONSTRAINT `bookings_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `admins` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `bookings_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`user_id`),
  CONSTRAINT `bookings_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bookings`
--

LOCK TABLES `bookings` WRITE;
/*!40000 ALTER TABLE `bookings` DISABLE KEYS */;
INSERT INTO `bookings` VALUES (1,1,NULL,1,'student','2026-12-12 19:00:00','2026-12-12 20:00:00','confirmed','GcK3P9w8hzvH5ONqaoH1k3ekljzVOXty',NULL,NULL,'2026-12-11 16:12:17','2026-12-11 16:12:17',NULL);
INSERT INTO `bookings` VALUES (2,1,NULL,2,'student','2026-12-13 19:00:00','2026-12-13 20:00:00','confirmed','u4cTg1lNXc9FXikFOwzK575gMra1dBlZ',NULL,NULL,'2026-12-11 16:12:17','2026-12-11 16:12:17',NULL);
INSERT INTO `bookings` VALUES (3,1,NULL,3,'student','2026-12-14 19:00:00','2026-12-14 20:00:00','confirmed','6CCKdmGPlgZgVSyhk9NkvzErY7JAjV4R',NULL,NULL,'2026-12-11 16:12:17','2026-12-11 16:12:17',NULL);
INSERT INTO `bookings` VALUES (4,1,2,4,'student','2027-01-10 09:00:00','2027-01-10 13:00:00','confirmed','dXvgTrQvlJrklmI0oLcdNr5SXUaLuZJh',NULL,'Club tournament','2026-12-11 16:12:17','2026-12-11 16:12:17',NULL);
INSERT INTO `bookings` VALUES (5,4,NULL,2,'alumni','2026-12-16 10:00:00','2026-12-16 11:00:00','pending','9dwOszo26VOq4MHVfIIF5BoHHF0PRgx6',NULL,NULL,'2026-12-11 16:12:18','2026-12-11 16:12:18',NULL);
INSERT INTO `bookings` VALUES (6,3,NULL,4,'student','2026-12-15 20:00:00','2026-12-15 21:00:00','confirmed','vg38Qg9NQeW7EqOAXWey2sQt2t5zbHU5',NULL,NULL,'2026-12-11 16:12:18','2026-12-11 16:12:18',NULL);
INSERT INTO `bookings` VALUES (7,3,NULL,1,'student','2026-12-31 14:00:00','2026-12-31 18:00:00','pending','9Bhi5oBEmWVZnXyemqaXTIlKDyuWuOpB',NULL,'Inter-faculty badminton friendly','2026-12-11 16:12:18','2026-12-11 16:12:18',NULL);
/*!40000 ALTER TABLE `bookings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Sports','2026-12-11 16:12:17','2026-12-11 16:12:17');
INSERT INTO `categories` VALUES (2,'Fitness','2026-12-11 16:12:17','2026-12-11 16:12:17');
INSERT INTO `categories` VALUES (3,'Aquatics','2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `categories` VALUES (4,'Recreation','2026-12-11 16:12:18','2026-12-11 16:12:18');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `closures`
--

DROP TABLE IF EXISTS `closures`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `closures` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `facility_id` bigint unsigned NOT NULL,
  `unit_id` bigint unsigned DEFAULT NULL,
  `damage_report_id` bigint unsigned DEFAULT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `closures_facility_id_foreign` (`facility_id`),
  KEY `closures_unit_id_foreign` (`unit_id`),
  KEY `closures_damage_report_id_foreign` (`damage_report_id`),
  CONSTRAINT `closures_damage_report_id_foreign` FOREIGN KEY (`damage_report_id`) REFERENCES `damage_reports` (`id`) ON DELETE CASCADE,
  CONSTRAINT `closures_facility_id_foreign` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`),
  CONSTRAINT `closures_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `closures`
--

LOCK TABLES `closures` WRITE;
/*!40000 ALTER TABLE `closures` DISABLE KEYS */;
/*!40000 ALTER TABLE `closures` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `damage_reports`
--

DROP TABLE IF EXISTS `damage_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `damage_reports` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `unit_id` bigint unsigned NOT NULL,
  `reported_by` bigint unsigned NOT NULL,
  `assigned_to` bigint unsigned DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `damage_reports_unit_id_foreign` (`unit_id`),
  KEY `damage_reports_reported_by_foreign` (`reported_by`),
  KEY `damage_reports_assigned_to_foreign` (`assigned_to`),
  CONSTRAINT `damage_reports_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `admins` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `damage_reports_reported_by_foreign` FOREIGN KEY (`reported_by`) REFERENCES `members` (`user_id`),
  CONSTRAINT `damage_reports_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `damage_reports`
--

LOCK TABLES `damage_reports` WRITE;
/*!40000 ALTER TABLE `damage_reports` DISABLE KEYS */;
/*!40000 ALTER TABLE `damage_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `email_otps`
--

DROP TABLE IF EXISTS `email_otps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `email_otps` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(254) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `email_otps`
--

LOCK TABLES `email_otps` WRITE;
/*!40000 ALTER TABLE `email_otps` DISABLE KEYS */;
/*!40000 ALTER TABLE `email_otps` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `equipment`
--

DROP TABLE IF EXISTS `equipment`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `equipment` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `facility_id` bigint unsigned NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stock` int unsigned NOT NULL,
  `rental_price` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `equipment_facility_id_foreign` (`facility_id`),
  CONSTRAINT `equipment_facility_id_foreign` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `equipment`
--

LOCK TABLES `equipment` WRITE;
/*!40000 ALTER TABLE `equipment` DISABLE KEYS */;
/*!40000 ALTER TABLE `equipment` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `facilities`
--

DROP TABLE IF EXISTS `facilities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `facilities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint unsigned NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `allow_alumni` tinyint(1) NOT NULL DEFAULT '0',
  `allow_public` tinyint(1) NOT NULL DEFAULT '0',
  `building` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `booking_mode` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `opens_at` time NOT NULL,
  `closes_at` time NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gallery_photos` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `facilities_category_id_foreign` (`category_id`),
  CONSTRAINT `facilities_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `facilities`
--

LOCK TABLES `facilities` WRITE;
/*!40000 ALTER TABLE `facilities` DISABLE KEYS */;
INSERT INTO `facilities` VALUES (1,1,'Badminton',1,1,'Sports Complex','unit','09:00:00','21:00:00','2026-12-11 16:12:17','2026-12-11 16:12:18','badminton1.jpg',NULL,1);
INSERT INTO `facilities` VALUES (2,2,'Gymnasium',1,0,'Sports Complex','shared','09:00:00','21:00:00','2026-12-11 16:12:17','2026-12-11 16:12:18','gym2.jpg',NULL,1);
INSERT INTO `facilities` VALUES (3,1,'Squash',1,1,'Sports Complex','unit','09:00:00','21:00:00','2026-12-11 16:12:18','2026-12-11 16:12:18','squash.jpg',NULL,1);
INSERT INTO `facilities` VALUES (4,1,'Tennis',1,1,'Sports Complex','unit','09:00:00','21:00:00','2026-12-11 16:12:18','2026-12-11 16:12:18','tennis1.jpg',NULL,1);
INSERT INTO `facilities` VALUES (5,1,'Pickleball',1,0,'Sports Complex','unit','09:00:00','21:00:00','2026-12-11 16:12:18','2026-12-11 16:12:18','pickleball-sportcomplex1.jpg',NULL,1);
INSERT INTO `facilities` VALUES (6,1,'Futsal',1,1,'Skyfield Arena','unit','09:00:00','21:00:00','2026-12-11 16:12:18','2026-12-11 16:12:18','futsal1.jpg',NULL,1);
INSERT INTO `facilities` VALUES (7,1,'Pickleball',1,1,'Skyfield Arena','unit','09:00:00','21:00:00','2026-12-11 16:12:18','2026-12-11 16:12:18','pickleball1.jpg',NULL,1);
INSERT INTO `facilities` VALUES (8,2,'Track',1,1,'Skyfield Arena','shared','07:00:00','22:00:00','2026-12-11 16:12:18','2026-12-11 16:12:18','track1.jpg',NULL,1);
INSERT INTO `facilities` VALUES (9,1,'Football',0,0,'Skyfield Arena','unit','09:00:00','21:00:00','2026-12-11 16:12:18','2026-12-11 16:12:18','football1.jpg',NULL,1);
INSERT INTO `facilities` VALUES (10,2,'Gymnasium',0,0,'Skyfield Arena','shared','09:00:00','21:00:00','2026-12-11 16:12:18','2026-12-11 16:12:18','gym-arenaskyfield1.jpg',NULL,1);
INSERT INTO `facilities` VALUES (11,3,'Swimming Pool',1,0,'Club House','shared','09:00:00','21:00:00','2026-12-11 16:12:18','2026-12-11 16:12:18','swimming2.jpg',NULL,1);
INSERT INTO `facilities` VALUES (12,1,'Squash',1,0,'Club House','unit','09:00:00','21:00:00','2026-12-11 16:12:18','2026-12-11 16:12:18','squash1.jpg',NULL,1);
INSERT INTO `facilities` VALUES (13,4,'Snooker',0,0,'Club House','unit','09:00:00','21:00:00','2026-12-11 16:12:18','2026-12-11 16:12:18','snooker1.jpg',NULL,1);
INSERT INTO `facilities` VALUES (14,1,'Martial Art Foyer',0,0,'Club House','shared','09:00:00','21:00:00','2026-12-11 16:12:18','2026-12-11 16:12:18','martialartfoyer1.jpg',NULL,1);
INSERT INTO `facilities` VALUES (15,2,'Gymnasium',1,0,'Club House','shared','09:00:00','21:00:00','2026-12-11 16:12:18','2026-12-11 16:12:18','gym1.jpg',NULL,1);
INSERT INTO `facilities` VALUES (16,4,'Karaoke Room',0,0,'Club House','unit','09:00:00','21:00:00','2026-12-11 16:12:18','2026-12-11 16:12:18',NULL,NULL,1);
INSERT INTO `facilities` VALUES (17,1,'Basketball 3x3',1,1,'Outdoor Facilities','unit','09:00:00','21:00:00','2026-12-11 16:12:18','2026-12-11 16:12:18','basketball3x31.jpg',NULL,1);
INSERT INTO `facilities` VALUES (18,1,'Basketball',0,0,'Outdoor Facilities','unit','09:00:00','21:00:00','2026-12-11 16:12:18','2026-12-11 16:12:18','basketballfull1.jpg',NULL,1);
INSERT INTO `facilities` VALUES (19,1,'Sports Complex (Whole Hall)',0,0,'Sports Complex','unit','09:00:00','21:00:00','2026-12-11 16:12:18','2026-12-11 16:12:18',NULL,NULL,1);
/*!40000 ALTER TABLE `facilities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `facility_admin`
--

DROP TABLE IF EXISTS `facility_admin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `facility_admin` (
  `facility_id` bigint unsigned NOT NULL,
  `admin_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`facility_id`,`admin_id`),
  KEY `facility_admin_admin_id_foreign` (`admin_id`),
  CONSTRAINT `facility_admin_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `facility_admin_facility_id_foreign` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `facility_admin`
--

LOCK TABLES `facility_admin` WRITE;
/*!40000 ALTER TABLE `facility_admin` DISABLE KEYS */;
/*!40000 ALTER TABLE `facility_admin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `members`
--

DROP TABLE IF EXISTS `members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `members` (
  `user_id` bigint unsigned NOT NULL,
  `member_no` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `joined_at` datetime NOT NULL,
  `phone_number` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(254) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `members_member_no_unique` (`member_no`),
  CONSTRAINT `members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `members`
--

LOCK TABLES `members` WRITE;
/*!40000 ALTER TABLE `members` DISABLE KEYS */;
INSERT INTO `members` VALUES (1,'M0001','2026-12-11 16:12:17',NULL,'demo@student.tarc.edu.my','2026-12-11 16:12:17','2026-12-11 16:12:17');
INSERT INTO `members` VALUES (3,'M9002','2026-12-11 16:12:17',NULL,'demo2@student.tarc.edu.my','2026-12-11 16:12:17','2026-12-11 16:12:17');
INSERT INTO `members` VALUES (4,'M9010','2026-12-11 16:12:17',NULL,'demo.alumni@example.com','2026-12-11 16:12:17','2026-12-11 16:12:17');
/*!40000 ALTER TABLE `members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'2026_12_07_000001_create_users_table',1);
INSERT INTO `migrations` VALUES (2,'2026_12_07_000002_create_members_table',1);
INSERT INTO `migrations` VALUES (3,'2026_12_07_000003_create_admins_table',1);
INSERT INTO `migrations` VALUES (4,'2026_12_07_000004_create_student_profiles_table',1);
INSERT INTO `migrations` VALUES (5,'2026_12_07_000005_create_staff_profiles_table',1);
INSERT INTO `migrations` VALUES (6,'2026_12_07_000006_create_alumni_profiles_table',1);
INSERT INTO `migrations` VALUES (7,'2026_12_07_000007_create_public_profiles_table',1);
INSERT INTO `migrations` VALUES (8,'2026_12_07_000008_create_categories_table',1);
INSERT INTO `migrations` VALUES (9,'2026_12_07_000009_create_facilities_table',1);
INSERT INTO `migrations` VALUES (10,'2026_12_07_000010_create_facility_admin_table',1);
INSERT INTO `migrations` VALUES (11,'2026_12_07_000011_create_units_table',1);
INSERT INTO `migrations` VALUES (12,'2026_12_07_000012_create_equipment_table',1);
INSERT INTO `migrations` VALUES (13,'2026_12_07_000013_create_prices_table',1);
INSERT INTO `migrations` VALUES (14,'2026_12_07_000014_create_closures_table',1);
INSERT INTO `migrations` VALUES (15,'2026_12_07_000015_create_damage_reports_table',1);
INSERT INTO `migrations` VALUES (16,'2026_12_07_000016_create_bookings_table',1);
INSERT INTO `migrations` VALUES (17,'2026_12_07_000017_create_booking_participants_table',1);
INSERT INTO `migrations` VALUES (18,'2026_12_07_000018_create_open_matches_table',1);
INSERT INTO `migrations` VALUES (19,'2026_12_07_000019_create_rentals_table',1);
INSERT INTO `migrations` VALUES (20,'2026_12_07_000020_create_penalties_table',1);
INSERT INTO `migrations` VALUES (21,'2026_12_07_000021_create_penalty_appeals_table',1);
INSERT INTO `migrations` VALUES (22,'2026_12_07_000022_create_promo_codes_table',1);
INSERT INTO `migrations` VALUES (23,'2026_12_07_000023_create_payments_table',1);
INSERT INTO `migrations` VALUES (24,'2026_12_07_000024_create_payment_shares_table',1);
INSERT INTO `migrations` VALUES (25,'2026_12_07_000025_create_refunds_table',1);
INSERT INTO `migrations` VALUES (26,'2026_12_07_000026_create_notifications_table',1);
INSERT INTO `migrations` VALUES (27,'2026_12_07_000027_create_notification_preferences_table',1);
INSERT INTO `migrations` VALUES (28,'2026_12_07_000028_create_audit_logs_table',1);
INSERT INTO `migrations` VALUES (29,'2026_12_07_000029_create_email_otps_table',1);
INSERT INTO `migrations` VALUES (30,'2026_12_07_050908_create_sessions_table',1);
INSERT INTO `migrations` VALUES (31,'2026_12_07_100000_add_card_last4_to_payments_table',1);
INSERT INTO `migrations` VALUES (32,'2026_12_07_100001_add_reference_to_payment_shares_table',1);
INSERT INTO `migrations` VALUES (33,'2026_12_08_000001_widen_stripe_reference_columns',1);
INSERT INTO `migrations` VALUES (34,'2026_12_08_000002_add_last_reminded_at_to_payments_table',1);
INSERT INTO `migrations` VALUES (35,'2026_12_08_000002_add_reason_to_audit_logs_table',1);
INSERT INTO `migrations` VALUES (36,'2026_12_08_000002_add_reject_reason_to_bookings_table',1);
INSERT INTO `migrations` VALUES (37,'2026_12_08_000003_add_alumni_review_fields',1);
INSERT INTO `migrations` VALUES (38,'2026_12_08_100000_add_photo_to_facilities_and_damage_reports',1);
INSERT INTO `migrations` VALUES (39,'2026_12_08_200000_add_role_to_admins_table',1);
INSERT INTO `migrations` VALUES (40,'2026_12_08_210000_add_must_change_password_to_admins_table',1);
INSERT INTO `migrations` VALUES (41,'2026_12_08_220000_add_action_url_to_notifications_table',1);
INSERT INTO `migrations` VALUES (42,'2026_12_08_220000_add_gallery_photos_to_facilities',1);
INSERT INTO `migrations` VALUES (43,'2026_12_08_230000_add_is_active_to_facilities',1);
INSERT INTO `migrations` VALUES (44,'2026_12_09_000001_add_payment_and_price_to_rentals_table',1);
INSERT INTO `migrations` VALUES (45,'2026_12_09_000002_add_damage_report_id_to_closures_table',1);
INSERT INTO `migrations` VALUES (46,'2026_12_11_000001_create_booking_reminders_table',1);
INSERT INTO `migrations` VALUES (47,'2026_12_11_000002_add_paid_at_to_payment_shares_table',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notification_preferences`
--

DROP TABLE IF EXISTS `notification_preferences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notification_preferences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `type` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `send_email` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notification_preferences_user_id_foreign` (`user_id`),
  CONSTRAINT `notification_preferences_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notification_preferences`
--

LOCK TABLES `notification_preferences` WRITE;
/*!40000 ALTER TABLE `notification_preferences` DISABLE KEYS */;
/*!40000 ALTER TABLE `notification_preferences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` datetime DEFAULT NULL,
  `type` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `action_url` varchar(2048) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_user_id_foreign` (`user_id`),
  CONSTRAINT `notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `open_matches`
--

DROP TABLE IF EXISTS `open_matches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `open_matches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint unsigned NOT NULL,
  `status` enum('open','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `target_pax` int unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `open_matches_booking_id_unique` (`booking_id`),
  CONSTRAINT `open_matches_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `open_matches`
--

LOCK TABLES `open_matches` WRITE;
/*!40000 ALTER TABLE `open_matches` DISABLE KEYS */;
INSERT INTO `open_matches` VALUES (1,6,'open',4,'2026-12-11 16:12:18','2026-12-11 16:12:18');
/*!40000 ALTER TABLE `open_matches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payment_shares`
--

DROP TABLE IF EXISTS `payment_shares`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `payment_shares` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `payment_id` bigint unsigned NOT NULL,
  `member_id` bigint unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `paid_at` datetime DEFAULT NULL,
  `reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payment_shares_payment_id_foreign` (`payment_id`),
  KEY `payment_shares_member_id_foreign` (`member_id`),
  CONSTRAINT `payment_shares_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`user_id`),
  CONSTRAINT `payment_shares_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payment_shares`
--

LOCK TABLES `payment_shares` WRITE;
/*!40000 ALTER TABLE `payment_shares` DISABLE KEYS */;
/*!40000 ALTER TABLE `payment_shares` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `penalty_id` bigint unsigned DEFAULT NULL,
  `promo_code_id` bigint unsigned DEFAULT NULL,
  `type` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `method` varchar(24) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `card_last4` varchar(4) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `receipt_no` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `sst` decimal(10,2) NOT NULL,
  `fee` decimal(10,2) NOT NULL,
  `discount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `due_at` datetime DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `last_reminded_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payments_receipt_no_unique` (`receipt_no`),
  KEY `payments_booking_id_foreign` (`booking_id`),
  KEY `payments_penalty_id_foreign` (`penalty_id`),
  KEY `payments_promo_code_id_foreign` (`promo_code_id`),
  CONSTRAINT `payments_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  CONSTRAINT `payments_penalty_id_foreign` FOREIGN KEY (`penalty_id`) REFERENCES `penalties` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payments_promo_code_id_foreign` FOREIGN KEY (`promo_code_id`) REFERENCES `promo_codes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `penalties`
--

DROP TABLE IF EXISTS `penalties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `penalties` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint unsigned DEFAULT NULL,
  `rental_id` bigint unsigned DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `member_id` bigint unsigned NOT NULL,
  `type` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ends_at` datetime DEFAULT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `penalties_booking_id_unique` (`booking_id`),
  UNIQUE KEY `penalties_rental_id_unique` (`rental_id`),
  KEY `penalties_member_id_foreign` (`member_id`),
  CONSTRAINT `penalties_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL,
  CONSTRAINT `penalties_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`user_id`),
  CONSTRAINT `penalties_rental_id_foreign` FOREIGN KEY (`rental_id`) REFERENCES `rentals` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `penalties`
--

LOCK TABLES `penalties` WRITE;
/*!40000 ALTER TABLE `penalties` DISABLE KEYS */;
/*!40000 ALTER TABLE `penalties` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `penalty_appeals`
--

DROP TABLE IF EXISTS `penalty_appeals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `penalty_appeals` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `penalty_id` bigint unsigned NOT NULL,
  `explanation` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `penalty_appeals_penalty_id_foreign` (`penalty_id`),
  KEY `penalty_appeals_reviewed_by_foreign` (`reviewed_by`),
  CONSTRAINT `penalty_appeals_penalty_id_foreign` FOREIGN KEY (`penalty_id`) REFERENCES `penalties` (`id`),
  CONSTRAINT `penalty_appeals_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `admins` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `penalty_appeals`
--

LOCK TABLES `penalty_appeals` WRITE;
/*!40000 ALTER TABLE `penalty_appeals` DISABLE KEYS */;
/*!40000 ALTER TABLE `penalty_appeals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `prices`
--

DROP TABLE IF EXISTS `prices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `prices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `facility_id` bigint unsigned NOT NULL,
  `role` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `day_type` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `prices_facility_id_foreign` (`facility_id`),
  CONSTRAINT `prices_facility_id_foreign` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=101 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `prices`
--

LOCK TABLES `prices` WRITE;
/*!40000 ALTER TABLE `prices` DISABLE KEYS */;
INSERT INTO `prices` VALUES (1,1,'student','weekday',0.00,'2026-12-11 16:12:17','2026-12-11 16:12:17');
INSERT INTO `prices` VALUES (2,1,'alumni','weekday',15.00,'2026-12-11 16:12:17','2026-12-11 16:12:17');
INSERT INTO `prices` VALUES (3,1,'student','weekend',0.00,'2026-12-11 16:12:17','2026-12-11 16:12:17');
INSERT INTO `prices` VALUES (4,1,'alumni','weekend',15.00,'2026-12-11 16:12:17','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (5,1,'staff','weekday',0.00,'2026-12-11 16:12:17','2026-12-11 16:12:17');
INSERT INTO `prices` VALUES (6,1,'staff','weekend',0.00,'2026-12-11 16:12:17','2026-12-11 16:12:17');
INSERT INTO `prices` VALUES (7,2,'student','weekday',0.00,'2026-12-11 16:12:17','2026-12-11 16:12:17');
INSERT INTO `prices` VALUES (8,2,'student','weekend',0.00,'2026-12-11 16:12:17','2026-12-11 16:12:17');
INSERT INTO `prices` VALUES (9,2,'staff','weekday',0.00,'2026-12-11 16:12:17','2026-12-11 16:12:17');
INSERT INTO `prices` VALUES (10,2,'staff','weekend',0.00,'2026-12-11 16:12:17','2026-12-11 16:12:17');
INSERT INTO `prices` VALUES (11,2,'alumni','weekday',2.50,'2026-12-11 16:12:17','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (12,2,'alumni','weekend',2.50,'2026-12-11 16:12:17','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (13,1,'public','weekday',25.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (14,1,'public','weekend',25.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (15,3,'student','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (16,3,'student','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (17,3,'staff','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (18,3,'staff','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (19,3,'alumni','weekday',40.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (20,3,'alumni','weekend',40.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (21,3,'public','weekday',70.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (22,3,'public','weekend',70.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (23,4,'student','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (24,4,'student','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (25,4,'staff','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (26,4,'staff','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (27,4,'alumni','weekday',10.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (28,4,'alumni','weekend',10.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (29,4,'public','weekday',20.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (30,4,'public','weekend',20.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (31,5,'student','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (32,5,'student','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (33,5,'staff','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (34,5,'staff','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (35,5,'alumni','weekday',20.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (36,5,'alumni','weekend',20.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (37,6,'student','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (38,6,'student','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (39,6,'staff','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (40,6,'staff','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (41,6,'alumni','weekday',125.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (42,6,'alumni','weekend',125.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (43,6,'public','weekday',150.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (44,6,'public','weekend',150.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (45,7,'student','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (46,7,'student','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (47,7,'staff','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (48,7,'staff','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (49,7,'alumni','weekday',40.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (50,7,'alumni','weekend',40.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (51,7,'public','weekday',50.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (52,7,'public','weekend',50.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (53,8,'staff','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (54,8,'staff','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (55,8,'alumni','weekday',2.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (56,8,'alumni','weekend',2.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (57,8,'public','weekday',2.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (58,8,'public','weekend',2.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (59,10,'student','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (60,10,'student','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (61,10,'staff','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (62,10,'staff','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (63,11,'student','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (64,11,'student','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (65,11,'staff','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (66,11,'staff','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (67,11,'alumni','weekday',2.50,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (68,11,'alumni','weekend',2.50,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (69,12,'student','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (70,12,'student','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (71,12,'staff','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (72,12,'staff','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (73,12,'alumni','weekday',10.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (74,12,'alumni','weekend',10.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (75,13,'student','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (76,13,'student','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (77,13,'staff','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (78,13,'staff','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (79,14,'student','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (80,14,'student','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (81,14,'staff','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (82,14,'staff','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (83,15,'student','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (84,15,'student','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (85,15,'staff','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (86,15,'staff','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (87,15,'alumni','weekday',2.50,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (88,15,'alumni','weekend',2.50,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (89,16,'student','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (90,16,'student','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (91,16,'staff','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (92,16,'staff','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (93,17,'student','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (94,17,'student','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (95,17,'staff','weekday',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (96,17,'staff','weekend',0.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (97,17,'alumni','weekday',50.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (98,17,'alumni','weekend',50.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (99,17,'public','weekday',100.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `prices` VALUES (100,17,'public','weekend',100.00,'2026-12-11 16:12:18','2026-12-11 16:12:18');
/*!40000 ALTER TABLE `prices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `promo_codes`
--

DROP TABLE IF EXISTS `promo_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `promo_codes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `discount_type` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `discount_value` decimal(10,2) NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `max_uses` int unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `promo_codes_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `promo_codes`
--

LOCK TABLES `promo_codes` WRITE;
/*!40000 ALTER TABLE `promo_codes` DISABLE KEYS */;
INSERT INTO `promo_codes` VALUES (1,'WELCOME10','percent',10.00,'2026-12-11 16:12:18','2027-03-11 16:12:18',100,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `promo_codes` VALUES (2,'RM5OFF','fixed',5.00,'2026-12-11 16:12:18','2027-03-11 16:12:18',100,'2026-12-11 16:12:18','2026-12-11 16:12:18');
/*!40000 ALTER TABLE `promo_codes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `public_profiles`
--

DROP TABLE IF EXISTS `public_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `public_profiles` (
  `member_id` bigint unsigned NOT NULL,
  `organisation` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ic_number` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`member_id`),
  CONSTRAINT `public_profiles_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `public_profiles`
--

LOCK TABLES `public_profiles` WRITE;
/*!40000 ALTER TABLE `public_profiles` DISABLE KEYS */;
/*!40000 ALTER TABLE `public_profiles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `refunds`
--

DROP TABLE IF EXISTS `refunds`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `refunds` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `payment_id` bigint unsigned NOT NULL,
  `payment_share_id` bigint unsigned DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `requested_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `refunds_payment_id_foreign` (`payment_id`),
  KEY `refunds_payment_share_id_foreign` (`payment_share_id`),
  KEY `refunds_reviewed_by_foreign` (`reviewed_by`),
  CONSTRAINT `refunds_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`),
  CONSTRAINT `refunds_payment_share_id_foreign` FOREIGN KEY (`payment_share_id`) REFERENCES `payment_shares` (`id`) ON DELETE SET NULL,
  CONSTRAINT `refunds_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `admins` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `refunds`
--

LOCK TABLES `refunds` WRITE;
/*!40000 ALTER TABLE `refunds` DISABLE KEYS */;
/*!40000 ALTER TABLE `refunds` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rentals`
--

DROP TABLE IF EXISTS `rentals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rentals` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint unsigned NOT NULL,
  `equipment_id` bigint unsigned NOT NULL,
  `payment_id` bigint unsigned DEFAULT NULL,
  `quantity` int unsigned NOT NULL,
  `unit_price` decimal(10,2) DEFAULT NULL,
  `return_status` varchar(16) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rentals_booking_id_foreign` (`booking_id`),
  KEY `rentals_equipment_id_foreign` (`equipment_id`),
  KEY `rentals_payment_id_foreign` (`payment_id`),
  CONSTRAINT `rentals_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `rentals_equipment_id_foreign` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`),
  CONSTRAINT `rentals_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rentals`
--

LOCK TABLES `rentals` WRITE;
/*!40000 ALTER TABLE `rentals` DISABLE KEYS */;
/*!40000 ALTER TABLE `rentals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_profiles`
--

DROP TABLE IF EXISTS `staff_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff_profiles` (
  `member_id` bigint unsigned NOT NULL,
  `staff_id` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `department` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`member_id`),
  UNIQUE KEY `staff_profiles_staff_id_unique` (`staff_id`),
  CONSTRAINT `staff_profiles_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_profiles`
--

LOCK TABLES `staff_profiles` WRITE;
/*!40000 ALTER TABLE `staff_profiles` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_profiles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_profiles`
--

DROP TABLE IF EXISTS `student_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `student_profiles` (
  `member_id` bigint unsigned NOT NULL,
  `student_id` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `programme` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`member_id`),
  UNIQUE KEY `student_profiles_student_id_unique` (`student_id`),
  CONSTRAINT `student_profiles_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_profiles`
--

LOCK TABLES `student_profiles` WRITE;
/*!40000 ALTER TABLE `student_profiles` DISABLE KEYS */;
INSERT INTO `student_profiles` VALUES (1,'24WMR00001','Software Engineering','2026-12-11 16:12:17','2026-12-11 16:12:17');
INSERT INTO `student_profiles` VALUES (3,'24WMR09002','Software Engineering','2026-12-11 16:12:17','2026-12-11 16:12:17');
/*!40000 ALTER TABLE `student_profiles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `units`
--

DROP TABLE IF EXISTS `units`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `units` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `facility_id` bigint unsigned NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `floor` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `min_pax` int unsigned NOT NULL,
  `max_pax` int unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `units_facility_id_name_unique` (`facility_id`,`name`),
  CONSTRAINT `units_facility_id_foreign` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `units`
--

LOCK TABLES `units` WRITE;
/*!40000 ALTER TABLE `units` DISABLE KEYS */;
INSERT INTO `units` VALUES (1,1,'Court 1','Ground Floor',2,8,1,'2026-12-11 16:12:17','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (2,1,'Court 2','Ground Floor',2,8,1,'2026-12-11 16:12:17','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (3,1,'Court 3','Ground Floor',2,8,1,'2026-12-11 16:12:17','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (4,1,'Court 4','Ground Floor',2,8,1,'2026-12-11 16:12:17','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (5,2,'Gym floor 1','1st Floor',1,20,1,'2026-12-11 16:12:17','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (6,1,'Court 6','Ground Floor',2,8,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (7,3,'Court 1','Ground Floor',1,6,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (8,3,'Court 2','Ground Floor',1,6,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (9,3,'Court 3','Ground Floor',1,6,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (10,4,'Court 1','Roof Top',1,8,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (11,4,'Court 2','Roof Top',1,8,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (12,5,'Court 1','Roof Top',2,8,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (13,5,'Court 2','Roof Top',2,8,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (14,5,'Court 3','Roof Top',2,8,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (15,5,'Court 4','Roof Top',2,8,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (16,6,'Court 1','6th Floor',10,15,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (17,7,'Court 1','6th Floor',2,4,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (18,7,'Court 2','6th Floor',2,4,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (19,7,'Court 3','6th Floor',2,4,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (20,7,'Court 4','6th Floor',2,4,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (21,8,'Track 1','6th Floor',1,300,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (22,9,'Football Field','6th Floor',1,50,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (23,10,'Gym floor 1','1st Floor',1,40,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (24,11,'Pool 1','Ground Floor',1,50,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (25,12,'Court 1','Ground Floor',1,4,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (26,12,'Court 2','Ground Floor',1,4,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (27,13,'Snooker','Ground Floor',1,6,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (28,14,'Foyer 1','Ground Floor',1,30,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (29,15,'Gym floor 1','Ground & 1st Floor',1,20,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (30,16,'Karaoke Room','1st Floor',1,10,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (31,17,'Court 1','Ground Floor',6,10,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (32,18,'Court 1','Ground Floor',1,15,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (33,18,'Court 2','Ground Floor',1,15,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
INSERT INTO `units` VALUES (34,19,'Whole hall','Ground Floor',1,200,1,'2026-12-11 16:12:18','2026-12-11 16:12:18');
/*!40000 ALTER TABLE `units` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(254) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` datetime DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Demo Student','demo@student.tarc.edu.my','$2y$12$gCLQrMlrIPPUVnqC.XdoQenEuvG8Y.A2cHjActGsALjwq.xF.HBTC','active','2026-12-11 16:12:17',NULL,'2026-12-11 16:12:17','2026-12-11 16:12:17');
INSERT INTO `users` VALUES (2,'Demo Admin','admin@tarc.edu.my','$2y$12$uGhaqYOq1dC333kTZ2xLlOKVBEoeZQ1XILd4dLCCieabOxSvLtqAy','active','2026-12-11 16:12:17',NULL,'2026-12-11 16:12:17','2026-12-11 16:12:17');
INSERT INTO `users` VALUES (3,'Demo Student Two','demo2@student.tarc.edu.my','$2y$12$WJWv2R6BbljzX6aGZ72At.dxmc6/MAsjEeHpmiFYjVDgTUdsLV0ra','active','2026-12-11 16:12:17',NULL,'2026-12-11 16:12:17','2026-12-11 16:12:17');
INSERT INTO `users` VALUES (4,'Demo Alumni','demo.alumni@example.com','$2y$12$ujIyg77ssEOdbG4LvlsYQOSL/DptTt3MmVp9VtcFzP0vWbwN4v5TC','active','2026-12-11 16:12:17',NULL,'2026-12-11 16:12:17','2026-12-11 16:12:17');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'tarumt_fbs'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed
