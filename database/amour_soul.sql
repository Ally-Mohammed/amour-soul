-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: amour_soul
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `blocks`
--

DROP TABLE IF EXISTS `blocks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `blocks` (
  `blocker_id` int(11) NOT NULL,
  `blocked_id` int(11) NOT NULL,
  `reason` varchar(200) DEFAULT NULL,
  `is_report` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`blocker_id`,`blocked_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `blocks`
--

LOCK TABLES `blocks` WRITE;
/*!40000 ALTER TABLE `blocks` DISABLE KEYS */;
/*!40000 ALTER TABLE `blocks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chat_clears`
--

DROP TABLE IF EXISTS `chat_clears`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chat_clears` (
  `user_id` int(11) NOT NULL,
  `partner_id` int(11) NOT NULL,
  `cleared_before_id` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`user_id`,`partner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chat_clears`
--

LOCK TABLES `chat_clears` WRITE;
/*!40000 ALTER TABLE `chat_clears` DISABLE KEYS */;
/*!40000 ALTER TABLE `chat_clears` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chat_prefs`
--

DROP TABLE IF EXISTS `chat_prefs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chat_prefs` (
  `user_id` int(11) NOT NULL,
  `prefs_json` mediumtext DEFAULT NULL,
  `wallpaper_file` varchar(120) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chat_prefs`
--

LOCK TABLES `chat_prefs` WRITE;
/*!40000 ALTER TABLE `chat_prefs` DISABLE KEYS */;
INSERT INTO `chat_prefs` VALUES (17,'{\"theme\":\"ocean\",\"wallpaper\":\"none\",\"bubble\":\"modern\",\"button\":\"outline\",\"dim\":15}',NULL,'2026-12-07 12:58:31');
/*!40000 ALTER TABLE `chat_prefs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `comments`
--

DROP TABLE IF EXISTS `comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `comments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `post_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `body` varchar(400) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `post_id` (`post_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `comments`
--

LOCK TABLES `comments` WRITE;
/*!40000 ALTER TABLE `comments` DISABLE KEYS */;
INSERT INTO `comments` VALUES (1,1,10,'Higher hydration and an extra turn during bulk. Save me a slice!','2026-11-07 08:21:39'),(2,1,13,'That minaret sketch is beautiful.','2026-11-07 08:21:39'),(3,2,4,'Take me next time','2026-11-07 08:21:39');
/*!40000 ALTER TABLE `comments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `daily_answers`
--

DROP TABLE IF EXISTS `daily_answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `daily_answers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `question_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `answer` varchar(400) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `question_id` (`question_id`,`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `daily_answers`
--

LOCK TABLES `daily_answers` WRITE;
/*!40000 ALTER TABLE `daily_answers` DISABLE KEYS */;
INSERT INTO `daily_answers` VALUES (1,1,3,'Window open, taarab on low, kahawa chungu and dates. No phone until noon.','2026-11-07 08:21:39'),(2,1,10,'Sunrise on the dhow, then mandazi and tea with my mum.','2026-11-07 08:21:39');
/*!40000 ALTER TABLE `daily_answers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `daily_questions`
--

DROP TABLE IF EXISTS `daily_questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `daily_questions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `question` varchar(220) NOT NULL,
  `subtitle` varchar(220) DEFAULT NULL,
  `active_on` date NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `daily_questions`
--

LOCK TABLES `daily_questions` WRITE;
/*!40000 ALTER TABLE `daily_questions` DISABLE KEYS */;
INSERT INTO `daily_questions` VALUES (1,'What is your idea of an undeniably perfect Sunday morning?','From slow coffee on the balcony to a beach walk before church, share the quiet rituals that feed your spirit.','2026-11-07');
/*!40000 ALTER TABLE `daily_questions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `date_proposals`
--

DROP TABLE IF EXISTS `date_proposals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `date_proposals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `from_id` int(11) NOT NULL,
  `to_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `place` varchar(160) NOT NULL,
  `starts_at` datetime NOT NULL,
  `status` enum('pending','accepted','declined') DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `from_id` (`from_id`),
  KEY `to_id` (`to_id`),
  CONSTRAINT `date_proposals_ibfk_1` FOREIGN KEY (`from_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `date_proposals_ibfk_2` FOREIGN KEY (`to_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `date_proposals`
--

LOCK TABLES `date_proposals` WRITE;
/*!40000 ALTER TABLE `date_proposals` DISABLE KEYS */;
/*!40000 ALTER TABLE `date_proposals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `event_rsvps`
--

DROP TABLE IF EXISTS `event_rsvps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `event_rsvps` (
  `event_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  PRIMARY KEY (`event_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_rsvps`
--

LOCK TABLES `event_rsvps` WRITE;
/*!40000 ALTER TABLE `event_rsvps` DISABLE KEYS */;
INSERT INTO `event_rsvps` VALUES (1,3),(1,4),(1,5),(1,6),(2,7),(2,8);
/*!40000 ALTER TABLE `event_rsvps` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `events`
--

DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(120) NOT NULL,
  `venue` varchar(160) NOT NULL,
  `city` varchar(80) NOT NULL,
  `starts_at` datetime NOT NULL,
  `capacity` smallint(6) DEFAULT 30,
  `emoji` varchar(40) NOT NULL DEFAULT 'event',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `events`
--

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
INSERT INTO `events` VALUES (1,'Sunset Taarab & Kahawa Social','Fort Jesus Rooftop Terrace','Mombasa','2026-11-10 08:21:39',40,'music_note'),(2,'Nyama Choma & Poetry Night','Nyali Beach Garden','Mombasa','2026-11-13 08:21:39',30,'local_fire_department'),(3,'Jazz & Wine Evening','Alliance Française','Nairobi','2026-11-12 08:21:39',35,'wine_bar');
/*!40000 ALTER TABLE `events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `messages`
--

DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `from_id` int(11) NOT NULL,
  `to_id` int(11) NOT NULL,
  `kind` enum('text','voice','image','system','date') NOT NULL DEFAULT 'text',
  `body` text DEFAULT NULL,
  `media` varchar(255) DEFAULT NULL,
  `duration` smallint(6) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `read_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `from_id` (`from_id`,`to_id`),
  KEY `to_id` (`to_id`,`read_at`),
  CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`from_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`to_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `messages`
--

LOCK TABLES `messages` WRITE;
/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
INSERT INTO `messages` VALUES (12,15,17,'system','You matched. Say something that only you would say.',NULL,NULL,'2026-12-07 12:24:49','2026-12-07 12:25:22'),(13,15,17,'text','hii Rahma..',NULL,NULL,'2026-12-07 12:25:09','2026-12-07 12:25:22'),(14,17,15,'text','Hi2 Hassan.. how are u',NULL,NULL,'2026-12-07 12:25:43','2026-12-07 12:25:59'),(15,15,17,'text','am good thanks for asking, what about u',NULL,NULL,'2026-12-07 12:26:34','2026-12-07 12:44:16'),(16,17,15,'text','am great too, where are u from?',NULL,NULL,'2026-12-07 12:44:32','2026-12-07 13:02:16'),(17,17,15,'system','Message unsent',NULL,9,'2026-12-07 12:58:56','2026-12-07 13:02:16'),(18,17,15,'text','Just wanted to say, talking to you has been the best part of my day.',NULL,NULL,'2026-12-07 13:01:28','2026-12-07 13:02:16'),(19,17,15,'text','Deep question: what is one small thing that made you smile today?',NULL,NULL,'2026-12-07 13:01:38','2026-12-07 13:02:16'),(20,15,18,'system','You matched. Say something that only you would say.',NULL,NULL,'2026-12-08 09:04:53','2026-12-08 09:06:11'),(21,15,18,'text','Hello..',NULL,NULL,'2026-12-08 09:05:20','2026-12-08 09:06:11');
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `muted_chats`
--

DROP TABLE IF EXISTS `muted_chats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `muted_chats` (
  `user_id` int(11) NOT NULL,
  `partner_id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`,`partner_id`),
  CONSTRAINT `muted_chats_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `muted_chats`
--

LOCK TABLES `muted_chats` WRITE;
/*!40000 ALTER TABLE `muted_chats` DISABLE KEYS */;
/*!40000 ALTER TABLE `muted_chats` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `type` varchar(20) NOT NULL,
  `text` varchar(220) NOT NULL,
  `link` varchar(160) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`,`is_read`)
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (1,1,'match','It is a match! You and Amina Hassan liked each other.','messages.php?with=3',1,'2026-11-07 08:21:39'),(2,1,'match','It is a match! You and Zawadi Otieno liked each other.','messages.php?with=5',1,'2026-11-07 08:21:39'),(3,1,'like','Wanjiru Kamau sent you a Chemistry Spark.','matches.php',1,'2026-11-07 08:21:39'),(4,4,'match','It\'s a match! You and Demo Member liked each other.','messages.php?with=1',0,'2026-11-09 14:02:28'),(5,1,'match','It\'s a match! You and Wanjiru Kamau liked each other.','messages.php?with=4',1,'2026-11-09 14:02:28'),(6,6,'like','Demo Member sent you a Chemistry Spark.','matches.php?tab=likes',0,'2026-11-09 14:02:31'),(7,7,'match','It\'s a match! You and Demo Member liked each other.','messages.php?with=1',0,'2026-11-09 14:02:34'),(8,1,'match','It\'s a match! You and Neema Mwangi liked each other.','messages.php?with=7',1,'2026-11-09 14:02:34'),(9,10,'react','Demo Member reacted to your moment.','feed.php',0,'2026-11-11 14:22:54'),(10,15,'welcome','Welcome to Amour & Soul. Add a voice intro to get 3x more sparks.','profile.php',1,'2026-11-12 13:04:55'),(11,3,'like','Hassan Omar sent you a Chemistry Spark.','matches.php?tab=likes',0,'2026-11-12 13:05:34'),(12,5,'like','Hassan Omar sent you a Chemistry Spark.','matches.php?tab=likes',0,'2026-11-12 13:05:49'),(13,3,'react','Hassan Omar reacted to your moment.','feed.php',0,'2026-11-12 13:06:58'),(14,3,'react','Demo Member reacted to your moment.','feed.php',0,'2026-11-18 13:54:48'),(15,3,'react','Demo Member reacted to your moment.','feed.php',0,'2026-11-18 13:54:56'),(16,3,'react','Hassan Omar reacted to your moment.','feed.php',0,'2026-11-18 16:11:01'),(17,7,'react','Hassan Omar reacted to your moment.','feed.php',0,'2026-11-18 16:11:07'),(18,15,'react','Demo Member reacted to your moment.','feed.php',1,'2026-11-19 11:30:55'),(19,15,'react','Demo Member reacted to your moment.','feed.php',1,'2026-11-19 11:30:56'),(20,15,'react','Demo Member reacted to your moment.','feed.php',1,'2026-11-19 11:30:57'),(21,15,'react','Demo Member reacted to your moment.','feed.php',1,'2026-11-19 11:30:57'),(22,15,'react','Demo Member reacted to your moment.','feed.php',1,'2026-11-19 11:30:58'),(23,17,'welcome','Welcome to Amour & Soul. Add a voice intro to get 3x more sparks.','profile.php',1,'2026-11-25 08:15:52'),(24,15,'react','Rahma Omar reacted to your moment.','feed.php',1,'2026-11-25 09:32:15'),(25,15,'react','Rahma Omar reacted to your moment.','feed.php',1,'2026-11-25 09:32:17'),(26,15,'react','Rahma Omar reacted to your moment.','feed.php',1,'2026-11-25 09:32:17'),(27,15,'react','Rahma Omar reacted to your moment.','feed.php',1,'2026-11-25 09:32:18'),(28,15,'react','Rahma Omar reacted to your moment.','feed.php',1,'2026-11-25 09:32:18'),(29,15,'react','Rahma Omar reacted to your moment.','feed.php',1,'2026-11-25 09:32:19'),(30,3,'react','Rahma Omar reacted to your moment.','feed.php',0,'2026-11-25 09:32:21'),(31,3,'react','Rahma Omar reacted to your moment.','feed.php',0,'2026-11-25 09:32:22'),(32,3,'react','Rahma Omar reacted to your moment.','feed.php',0,'2026-11-25 09:32:23'),(33,14,'like','Rahma Omar sent you a Chemistry Spark.','matches.php?tab=likes',0,'2026-11-25 10:34:02'),(34,15,'react','Rahma Omar reacted to your moment.','feed.php',1,'2026-11-25 11:15:17'),(35,15,'react','Rahma Omar reacted to your moment.','feed.php',1,'2026-11-25 11:15:18'),(36,15,'react','Rahma Omar reacted to your moment.','feed.php',1,'2026-11-25 11:15:23'),(37,7,'react','Rahma Omar reacted to your moment.','feed.php',0,'2026-11-30 11:20:13'),(38,7,'react','Rahma Omar reacted to your moment.','feed.php',0,'2026-11-30 11:20:13'),(39,7,'react','Rahma Omar reacted to your moment.','feed.php',0,'2026-11-30 11:20:14'),(40,7,'react','Rahma Omar reacted to your moment.','feed.php',0,'2026-11-30 11:20:14'),(41,15,'react','Rahma Omar reacted to your moment.','feed.php',1,'2026-11-30 15:03:09'),(42,3,'react','Rahma Omar reacted to your moment.','feed.php',0,'2026-11-30 15:03:19'),(43,10,'react','Rahma Omar reacted to your moment.','feed.php',0,'2026-11-30 15:03:22'),(44,6,'react','Rahma Omar reacted to your moment.','feed.php',0,'2026-11-30 15:03:28'),(45,7,'react','Rahma Omar reacted to your moment.','feed.php',0,'2026-11-30 15:03:29'),(46,15,'like','Rahma Omar sent you a Chemistry Spark.','matches.php?tab=likes',1,'2026-12-07 12:23:53'),(47,17,'match','It\'s a match! You and Hassan Omar liked each other.','messages.php?with=15',1,'2026-12-07 12:24:49'),(48,15,'match','It\'s a match! You and Rahma Omar liked each other.','messages.php?with=17',1,'2026-12-07 12:24:49'),(49,18,'welcome','Welcome to Amour & Soul. Add a voice intro to get 3x more sparks.','profile.php',1,'2026-12-08 08:54:58'),(50,15,'like','Pinnah sent you a Super Spark','matches.php?tab=likes',1,'2026-12-08 09:03:52'),(51,16,'like','Pinnah sent you a Chemistry Spark.','matches.php?tab=likes',0,'2026-12-08 09:04:04'),(52,18,'match','It\'s a match! You and Hassan Omar liked each other.','messages.php?with=15',1,'2026-12-08 09:04:53'),(53,15,'match','It\'s a match! You and Pinnah liked each other.','messages.php?with=18',1,'2026-12-08 09:04:53');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `outbox`
--

DROP TABLE IF EXISTS `outbox`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `outbox` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kind` varchar(20) NOT NULL,
  `subject` varchar(160) NOT NULL,
  `payload` mediumtext NOT NULL,
  `status` enum('pending','sent','failed','needs_activation') NOT NULL DEFAULT 'pending',
  `response` varchar(500) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `attempts` smallint(6) NOT NULL DEFAULT 0,
  `last_try` datetime DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `sent_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  KEY `kind` (`kind`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `outbox`
--

LOCK TABLES `outbox` WRITE;
/*!40000 ALTER TABLE `outbox` DISABLE KEYS */;
INSERT INTO `outbox` VALUES (1,'signup','New member: Rahma Omar','{\"_subject\":\"New member: Rahma Omar\",\"_template\":\"table\",\"_captcha\":\"false\",\"name\":\"Rahma Omar\",\"email\":\"rahmaomar@gmail.com\",\"city\":\"Mombasa\",\"gender\":\"woman\",\"looking_for\":\"man\",\"intention\":\"friendship\",\"age\":23,\"whatsapp\":\"0796385214\"}','sent','The form was submitted successfully.','::1',1,'2026-11-25 08:15:55',0,'2026-11-25 08:15:52','2026-11-25 08:15:55'),(2,'signup','New member: Pinnah','{\"_subject\":\"New member: Pinnah\",\"_template\":\"table\",\"_captcha\":\"false\",\"name\":\"Pinnah\",\"email\":\"pinnah@gmail.com\",\"city\":\"Mombasa\",\"gender\":\"woman\",\"looking_for\":\"everyone\",\"intention\":\"friendship\",\"age\":23,\"whatsapp\":\"not given\"}','failed','Network problem: Operation timed out after 4001 milliseconds with 0 out of 0 bytes received','::1',1,'2026-12-08 08:55:04',0,'2026-12-08 08:54:58',NULL),(3,'contact','New message from Amour & Soul: General question','{\"_subject\":\"New message from Amour & Soul: General question\",\"_template\":\"table\",\"_captcha\":\"false\",\"name\":\"Pinnah\",\"email\":\"pinnah@gmail.com\",\"topic\":\"General question\",\"message\":\"hello, is there a recept afrter I upgrade to premium members\"}','failed','Network problem','::1',2,'2026-12-08 09:28:41',0,'2026-12-08 09:28:33',NULL),(4,'contact','New message from Amour & Soul: Safety or report','{\"_subject\":\"New message from Amour & Soul: Safety or report\",\"_template\":\"table\",\"_captcha\":\"false\",\"_replyto\":\"pinnah@gmail.com\",\"Name\":\"Pinnah\",\"Email\":\"pinnah@gmail.com\",\"Topic\":\"Safety or report\",\"Message\":\"testing mail\"}','failed','Server Error','::1',2,'2026-12-14 13:08:21',0,'2026-12-14 13:07:33',NULL),(5,'contact','New message from Amour & Soul: Safety or report','{\"_subject\":\"New message from Amour & Soul: Safety or report\",\"_template\":\"table\",\"_captcha\":\"false\",\"_replyto\":\"pinnah@gmail.com\",\"Name\":\"Pinnah\",\"Email\":\"pinnah@gmail.com\",\"Topic\":\"Safety or report\",\"Message\":\"testing mail\"}','sent','The form was submitted successfully.','::1',2,'2026-12-14 13:10:28',0,'2026-12-14 13:09:17','2026-12-14 13:10:28'),(6,'contact','New message from Amour & Soul: General question','{\"_subject\":\"New message from Amour & Soul: General question\",\"_template\":\"table\",\"_captcha\":\"false\",\"_replyto\":\"pinnah@gmail.com\",\"Name\":\"Pinnah\",\"Email\":\"pinnah@gmail.com\",\"Topic\":\"General question\",\"Message\":\"testing\"}','failed','FormSubmit timed out','::1',2,'2026-12-14 13:13:24',0,'2026-12-14 13:13:10',NULL),(7,'contact','New message from Amour & Soul: General question','{\"_subject\":\"New message from Amour & Soul: General question\",\"_template\":\"table\",\"_captcha\":\"false\",\"_replyto\":\"pinnah@gmail.com\",\"Name\":\"Pinnah\",\"Email\":\"pinnah@gmail.com\",\"Topic\":\"General question\",\"Message\":\"testing another time\"}','failed','FormSubmit timed out','::1',2,'2026-12-14 13:15:04',0,'2026-12-14 13:14:51',NULL),(8,'contact','New message from Amour & Soul: General question','{\"_subject\":\"New message from Amour & Soul: General question\",\"_template\":\"table\",\"_captcha\":\"false\",\"_replyto\":\"pinnah@gmail.com\",\"Name\":\"Pinnah\",\"Email\":\"pinnah@gmail.com\",\"Topic\":\"General question\",\"Message\":\"hello there,, need support\"}','sent','Submitted (FormSubmit response took longer than 20s)','::1',2,'2026-12-14 13:17:45',0,'2026-12-14 13:17:10','2026-12-14 13:17:45');
/*!40000 ALTER TABLE `outbox` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `plan` varchar(20) NOT NULL,
  `amount` int(11) NOT NULL,
  `mpesa_code` varchar(20) NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pinned_chats`
--

DROP TABLE IF EXISTS `pinned_chats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pinned_chats` (
  `user_id` int(11) NOT NULL,
  `partner_id` int(11) NOT NULL,
  `pinned_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`,`partner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pinned_chats`
--

LOCK TABLES `pinned_chats` WRITE;
/*!40000 ALTER TABLE `pinned_chats` DISABLE KEYS */;
/*!40000 ALTER TABLE `pinned_chats` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `poll_votes`
--

DROP TABLE IF EXISTS `poll_votes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `poll_votes` (
  `poll_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `choice` enum('a','b') NOT NULL,
  PRIMARY KEY (`poll_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `poll_votes`
--

LOCK TABLES `poll_votes` WRITE;
/*!40000 ALTER TABLE `poll_votes` DISABLE KEYS */;
INSERT INTO `poll_votes` VALUES (1,3,'a'),(1,4,'a'),(1,5,'a'),(1,6,'b'),(1,7,'a'),(1,8,'b'),(1,9,'a');
/*!40000 ALTER TABLE `poll_votes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `polls`
--

DROP TABLE IF EXISTS `polls`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `polls` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `question` varchar(200) NOT NULL,
  `option_a` varchar(100) NOT NULL,
  `option_b` varchar(100) NOT NULL,
  `active` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `polls`
--

LOCK TABLES `polls` WRITE;
/*!40000 ALTER TABLE `polls` DISABLE KEYS */;
INSERT INTO `polls` VALUES (1,'First date archetype: cozy coffee or candlelit dinner?','Coffee & Mandazi Walk','Evening Candlelit Dinner',1);
/*!40000 ALTER TABLE `polls` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `post_reactions`
--

DROP TABLE IF EXISTS `post_reactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `post_reactions` (
  `post_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `emoji` varchar(8) DEFAULT 'heart',
  PRIMARY KEY (`post_id`,`user_id`),
  CONSTRAINT `post_reactions_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `post_reactions`
--

LOCK TABLES `post_reactions` WRITE;
/*!40000 ALTER TABLE `post_reactions` DISABLE KEYS */;
INSERT INTO `post_reactions` VALUES (1,1,'toast'),(1,4,'heart'),(1,5,'fire'),(1,6,'spark'),(1,15,'heart'),(1,17,'heart'),(2,1,'fire'),(2,3,'heart'),(2,8,'heart'),(2,17,'heart'),(3,3,'heart'),(3,17,'heart'),(4,17,'heart'),(5,17,'toast');
/*!40000 ALTER TABLE `post_reactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `posts`
--

DROP TABLE IF EXISTS `posts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `posts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `body` varchar(1000) NOT NULL,
  `media` varchar(255) DEFAULT NULL,
  `mood` varchar(40) DEFAULT NULL,
  `audience` enum('everyone','matches') DEFAULT 'everyone',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `created_at` (`created_at`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `posts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `posts`
--

LOCK TABLES `posts` WRITE;
/*!40000 ALTER TABLE `posts` DISABLE KEYS */;
INSERT INTO `posts` VALUES (1,3,'Weekend market haul in Old Town: mangoes, cardamom, and a sketch of the minaret. Who has the best mahamri recipe?',NULL,'Artisan Sunday','everyone','2026-11-07 06:21:39'),(2,10,'Dawn on the dhow. Nothing resets the mind like salt air and a quiet engine.',NULL,'Coastal Escape','everyone','2026-11-07 03:21:39'),(3,6,'Wrote this at 2 a.m. and it still feels true: love is the quiet Sunday you do not want to end.',NULL,'Feeling Nostalgic','everyone','2026-11-06 21:14:59'),(4,7,'Testing a new coconut pilau. Taste-testers needed (apply within)',NULL,'Date Night Idea','everyone','2026-11-06 07:21:39'),(5,15,'HELLO.. any \"fundi\" in the house','61065541b7526ca32f4a.jpg',NULL,'everyone','2026-11-18 14:01:52');
/*!40000 ALTER TABLE `posts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `profile_views`
--

DROP TABLE IF EXISTS `profile_views`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `profile_views` (
  `viewer_id` int(11) NOT NULL,
  `viewed_id` int(11) NOT NULL,
  `day` date NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`viewer_id`,`viewed_id`,`day`),
  KEY `viewed_id` (`viewed_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `profile_views`
--

LOCK TABLES `profile_views` WRITE;
/*!40000 ALTER TABLE `profile_views` DISABLE KEYS */;
INSERT INTO `profile_views` VALUES (13,1,'2026-11-03','2026-11-03 05:16:40'),(10,1,'2026-11-03','2026-11-03 05:53:40'),(9,1,'2026-11-03','2026-11-03 06:30:40'),(4,1,'2026-11-03','2026-11-03 07:44:40'),(3,1,'2026-11-03','2026-11-03 08:21:40'),(13,1,'2026-11-04','2026-11-04 05:16:40'),(10,1,'2026-11-04','2026-11-04 05:53:40'),(5,1,'2026-11-04','2026-11-04 07:07:40'),(4,1,'2026-11-04','2026-11-04 07:44:40'),(9,1,'2026-11-05','2026-11-05 06:30:40'),(5,1,'2026-11-05','2026-11-05 07:07:40'),(3,1,'2026-11-05','2026-11-05 08:21:40'),(13,1,'2026-11-06','2026-11-06 05:16:40'),(10,1,'2026-11-06','2026-11-06 05:53:40'),(9,1,'2026-11-06','2026-11-06 06:30:40'),(4,1,'2026-11-06','2026-11-06 07:44:40'),(3,1,'2026-11-06','2026-11-06 08:21:40'),(13,1,'2026-11-07','2026-11-07 05:16:40'),(10,1,'2026-11-07','2026-11-07 05:53:40'),(5,1,'2026-11-07','2026-11-07 07:07:40'),(4,1,'2026-11-07','2026-11-07 07:44:40'),(15,1,'2026-11-19','2026-11-19 08:07:04'),(15,3,'2026-11-12','2026-11-12 13:05:20'),(15,3,'2026-11-18','2026-11-18 16:17:21'),(1,3,'2026-11-19','2026-11-19 11:31:03'),(17,3,'2026-11-30','2026-11-30 15:03:59'),(1,5,'2026-11-11','2026-11-11 08:21:20'),(1,6,'2026-11-07','2026-11-07 09:23:56'),(15,10,'2026-11-19','2026-11-19 10:25:48'),(17,15,'2026-11-25','2026-11-25 12:02:35'),(18,15,'2026-12-08','2026-12-08 09:26:40'),(17,16,'2026-11-25','2026-11-25 09:26:45');
/*!40000 ALTER TABLE `profile_views` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quiz_answers`
--

DROP TABLE IF EXISTS `quiz_answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quiz_answers` (
  `user_id` int(11) NOT NULL,
  `qid` tinyint(4) NOT NULL,
  `answer` tinyint(4) NOT NULL,
  PRIMARY KEY (`user_id`,`qid`),
  CONSTRAINT `quiz_answers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quiz_answers`
--

LOCK TABLES `quiz_answers` WRITE;
/*!40000 ALTER TABLE `quiz_answers` DISABLE KEYS */;
INSERT INTO `quiz_answers` VALUES (2,0,3),(2,1,1),(2,2,3),(2,3,1),(2,4,2),(2,5,0),(2,6,2),(2,7,0),(3,0,0),(3,1,2),(3,2,0),(3,3,2),(3,4,1),(3,5,3),(3,6,1),(3,7,3),(4,0,1),(4,1,3),(4,2,1),(4,3,3),(4,4,0),(4,5,2),(4,6,0),(4,7,2),(5,0,2),(5,1,0),(5,2,2),(5,3,0),(5,4,3),(5,5,1),(5,6,3),(5,7,1),(6,0,3),(6,1,1),(6,2,3),(6,3,1),(6,4,2),(6,5,0),(6,6,2),(6,7,0),(7,0,0),(7,1,2),(7,2,0),(7,3,2),(7,4,1),(7,5,3),(7,6,1),(7,7,3),(8,0,1),(8,1,3),(8,2,1),(8,3,3),(8,4,0),(8,5,2),(8,6,0),(8,7,2),(9,0,2),(9,1,0),(9,2,2),(9,3,0),(9,4,3),(9,5,1),(9,6,3),(9,7,1),(10,0,3),(10,1,1),(10,2,3),(10,3,1),(10,4,2),(10,5,0),(10,6,2),(10,7,0),(11,0,0),(11,1,2),(11,2,0),(11,3,2),(11,4,1),(11,5,3),(11,6,1),(11,7,3),(12,0,1),(12,1,3),(12,2,1),(12,3,3),(12,4,0),(12,5,2),(12,6,0),(12,7,2),(13,0,2),(13,1,0),(13,2,2),(13,3,0),(13,4,3),(13,5,1),(13,6,3),(13,7,1),(14,0,3),(14,1,1),(14,2,3),(14,3,1),(14,4,2),(14,5,0),(14,6,2),(14,7,0);
/*!40000 ALTER TABLE `quiz_answers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `safe_shares`
--

DROP TABLE IF EXISTS `safe_shares`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `safe_shares` (
  `token` char(24) NOT NULL,
  `user_id` int(11) NOT NULL,
  `partner_name` varchar(80) NOT NULL,
  `place` varchar(160) NOT NULL,
  `starts_at` datetime NOT NULL,
  `checked_in_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`token`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `safe_shares_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `safe_shares`
--

LOCK TABLES `safe_shares` WRITE;
/*!40000 ALTER TABLE `safe_shares` DISABLE KEYS */;
/*!40000 ALTER TABLE `safe_shares` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stories`
--

DROP TABLE IF EXISTS `stories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `caption` varchar(80) NOT NULL,
  `media` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `stories_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stories`
--

LOCK TABLES `stories` WRITE;
/*!40000 ALTER TABLE `stories` DISABLE KEYS */;
INSERT INTO `stories` VALUES (1,3,'Sunset in Old Town',NULL,'2026-11-07 08:21:39','2026-11-08 04:21:39'),(2,10,'Dawn sail',NULL,'2026-11-07 08:21:39','2026-11-08 04:21:39'),(3,7,'Pilau test',NULL,'2026-11-07 08:21:39','2026-11-08 04:21:39'),(4,13,'Golden hour',NULL,'2026-11-07 08:21:39','2026-11-08 04:21:39'),(5,6,'Lake views',NULL,'2026-11-07 08:21:39','2026-11-08 04:21:39');
/*!40000 ALTER TABLE `stories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `swipes`
--

DROP TABLE IF EXISTS `swipes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `swipes` (
  `from_id` int(11) NOT NULL,
  `to_id` int(11) NOT NULL,
  `action` enum('like','super','pass') NOT NULL,
  `note` varchar(200) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`from_id`,`to_id`),
  KEY `to_id` (`to_id`),
  CONSTRAINT `swipes_ibfk_1` FOREIGN KEY (`from_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `swipes_ibfk_2` FOREIGN KEY (`to_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `swipes`
--

LOCK TABLES `swipes` WRITE;
/*!40000 ALTER TABLE `swipes` DISABLE KEYS */;
INSERT INTO `swipes` VALUES (15,3,'like','We both love Coastal Walks. What\'s your favourite memory of it?','2026-11-12 13:05:34'),(15,4,'pass',NULL,'2026-11-12 13:05:53'),(15,5,'like',NULL,'2026-11-12 13:05:49'),(15,6,'pass',NULL,'2026-11-12 13:05:46'),(15,7,'pass',NULL,'2026-11-12 13:05:56'),(15,8,'pass',NULL,'2026-11-12 13:05:57'),(15,17,'super',NULL,'2026-12-07 12:24:49'),(15,18,'like',NULL,'2026-12-08 09:04:53'),(17,14,'like',NULL,'2026-11-25 10:34:02'),(17,15,'like',NULL,'2026-12-07 12:23:53'),(18,8,'pass',NULL,'2026-12-08 09:03:47'),(18,9,'pass',NULL,'2026-12-08 09:04:05'),(18,10,'pass',NULL,'2026-12-08 09:04:10'),(18,11,'pass',NULL,'2026-12-08 09:03:48'),(18,12,'pass',NULL,'2026-12-08 09:04:07'),(18,13,'pass',NULL,'2026-12-08 09:03:55'),(18,14,'pass',NULL,'2026-12-08 09:03:45'),(18,15,'super',NULL,'2026-12-08 09:03:52'),(18,16,'like',NULL,'2026-12-08 09:04:04');
/*!40000 ALTER TABLE `swipes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `typing`
--

DROP TABLE IF EXISTS `typing`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `typing` (
  `from_id` int(11) NOT NULL,
  `to_id` int(11) NOT NULL,
  `at` datetime NOT NULL,
  PRIMARY KEY (`from_id`,`to_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `typing`
--

LOCK TABLES `typing` WRITE;
/*!40000 ALTER TABLE `typing` DISABLE KEYS */;
INSERT INTO `typing` VALUES (1,5,'2026-11-07 10:37:11'),(1,7,'2026-11-18 13:45:58'),(15,17,'2026-12-07 12:44:04'),(15,18,'2026-12-08 09:05:17'),(17,15,'2026-12-07 12:44:32');
/*!40000 ALTER TABLE `typing` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_interests`
--

DROP TABLE IF EXISTS `user_interests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_interests` (
  `user_id` int(11) NOT NULL,
  `tag` varchar(40) NOT NULL,
  PRIMARY KEY (`user_id`,`tag`),
  CONSTRAINT `user_interests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_interests`
--

LOCK TABLES `user_interests` WRITE;
/*!40000 ALTER TABLE `user_interests` DISABLE KEYS */;
INSERT INTO `user_interests` VALUES (2,'Book Club'),(3,'Art Galleries'),(3,'Coastal Walks'),(3,'Film Photography'),(3,'Swahili Poetry'),(3,'Taarab Nights'),(4,'Cooking'),(4,'Faith & Gratitude'),(4,'Gardening'),(4,'Road Trips'),(4,'Sunset Hikes'),(5,'Art Galleries'),(5,'Book Club'),(5,'Film Photography'),(5,'Jazz Nights'),(5,'Travel'),(6,'Book Club'),(6,'Coastal Walks'),(6,'Cooking'),(6,'Faith & Gratitude'),(6,'Swahili Poetry'),(7,'Afrobeats'),(7,'Cooking'),(7,'Nyama Choma'),(7,'Taarab Nights'),(7,'Travel'),(8,'Coastal Walks'),(8,'Film Photography'),(8,'Gym & Wellness'),(8,'Sunset Hikes'),(8,'Travel'),(9,'Afrobeats'),(9,'Book Club'),(9,'Cooking'),(9,'Jazz Nights'),(9,'Travel'),(10,'Coastal Walks'),(10,'Faith & Gratitude'),(10,'Nyama Choma'),(10,'Swahili Poetry'),(10,'Taarab Nights'),(11,'Football'),(11,'Gym & Wellness'),(11,'Nyama Choma'),(11,'Road Trips'),(11,'Travel'),(12,'Cooking'),(12,'Faith & Gratitude'),(12,'Gardening'),(12,'Road Trips'),(12,'Sunset Hikes'),(13,'Art Galleries'),(13,'Coastal Walks'),(13,'Film Photography'),(13,'Taarab Nights'),(13,'Travel'),(14,'Afrobeats'),(14,'Book Club'),(14,'Gym & Wellness'),(14,'Road Trips'),(14,'Sunset Hikes'),(15,'Coastal Walks'),(15,'Nyama Choma'),(15,'Swahili Poetry'),(15,'Travel'),(16,'Afrobeats'),(16,'Cooking'),(16,'Football'),(16,'Road Trips'),(17,'Cooking'),(17,'Nyama Choma'),(17,'Sunset Hikes'),(17,'Taarab Nights'),(17,'Travel'),(18,'Book Club'),(18,'Film Photography'),(18,'Gym & Wellness'),(18,'Road Trips'),(18,'Sunset Hikes'),(18,'Travel');
/*!40000 ALTER TABLE `user_interests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_photos`
--

DROP TABLE IF EXISTS `user_photos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_photos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `file` varchar(255) NOT NULL,
  `sort` tinyint(4) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `user_photos_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_photos`
--

LOCK TABLES `user_photos` WRITE;
/*!40000 ALTER TABLE `user_photos` DISABLE KEYS */;
INSERT INTO `user_photos` VALUES (2,17,'9131d95399219e8e6bf2.jpg',0);
/*!40000 ALTER TABLE `user_photos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `email` varchar(160) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `gender` enum('woman','man','nonbinary') NOT NULL DEFAULT 'woman',
  `seeking` enum('woman','man','everyone') NOT NULL DEFAULT 'everyone',
  `dob` date NOT NULL,
  `city` varchar(80) DEFAULT 'Mombasa',
  `area` varchar(80) DEFAULT NULL,
  `occupation` varchar(120) DEFAULT NULL,
  `bio` varchar(500) DEFAULT NULL,
  `intent` enum('marriage','serious','casual','friendship','new_in_town') NOT NULL DEFAULT 'serious',
  `heart_compass` varchar(300) DEFAULT NULL,
  `dream_canvas` varchar(300) DEFAULT NULL,
  `voice_intro` varchar(255) DEFAULT NULL,
  `voice_caption` varchar(160) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `whatsapp` varchar(20) DEFAULT NULL,
  `verified` tinyint(1) NOT NULL DEFAULT 0,
  `is_vip` tinyint(1) NOT NULL DEFAULT 0,
  `vip_until` datetime DEFAULT NULL,
  `role` enum('member','admin') NOT NULL DEFAULT 'member',
  `incognito` tinyint(1) NOT NULL DEFAULT 0,
  `theme` enum('light','dark') NOT NULL DEFAULT 'light',
  `last_active` datetime DEFAULT current_timestamp(),
  `created_at` datetime DEFAULT current_timestamp(),
  `vibe` varchar(60) DEFAULT NULL,
  `boost_until` datetime DEFAULT NULL,
  `verify_selfie` varchar(255) DEFAULT NULL,
  `verify_status` enum('none','pending','approved','rejected') NOT NULL DEFAULT 'none',
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `city` (`city`),
  KEY `gender` (`gender`),
  KEY `last_active` (`last_active`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (2,'Admin','admin@amoursoul.test','$2y$10$0iAUXaRSz9c..T1PnWOnbOfXAhCnF840PwjXDdnSCfHUR/j.ie4ZS','man','everyone','1990-01-01','Mombasa','Tudor','Community Host','Keeping Amour & Soul safe and warm.','friendship','Kindness first.','A kind internet.',NULL,NULL,NULL,NULL,1,1,NULL,'admin',0,'light','2026-11-07 06:21:39','2026-11-07 08:21:39',NULL,NULL,NULL,'none'),(3,'Amina Hassan','amina@amoursoul.test','$2y$10$aiQbmJkiRbTO5/varor1tem88LhhBC5Ny9c/fBCymArSPvNwnmsie','woman','man','1998-03-21','Mombasa','Old Town','Graphic Designer & Storyteller','Old Town rooftops, kahawa chungu and a sketchbook in my bag.','marriage','A surprise dhow ride at sunset, then samosas on the jetty.','A sun-drenched studio above a spice shop where we cook, paint and host Friday dinners.','demo','What a Sunday morning at Fort Jesus feels like…',NULL,'254711000001',1,1,NULL,'member',0,'light','2026-11-07 05:21:39','2026-11-07 08:21:39','Open to coffee',NULL,NULL,'none'),(4,'Wanjiru Kamau','wanjiru@amoursoul.test','$2y$10$aiQbmJkiRbTO5/varor1tem88LhhBC5Ny9c/fBCymArSPvNwnmsie','woman','man','1996-09-02','Nyeri','Town','Agronomist','Tea fields, early mornings and honest laughter.','serious','A misty hike up Aberdares with hot chai in a flask.','A farmhouse with a big kitchen garden and a crowded dinner table.','demo','Why I talk to my tomatoes…',NULL,'254711000002',1,0,NULL,'member',0,'light','2026-11-07 04:21:39','2026-11-07 08:21:39','Sunset walk?',NULL,NULL,'none'),(5,'Zawadi Otieno','zawadi@amoursoul.test','$2y$10$aiQbmJkiRbTO5/varor1tem88LhhBC5Ny9c/fBCymArSPvNwnmsie','woman','man','1997-06-14','Nairobi','Kilimani','Architect','Reads buildings like poetry. Jazz on vinyl, always.','serious','Spontaneous matatu-free road trip to Naivasha with a perfect playlist.','Design our own place — arches, wood, and plants everywhere.','demo','My ideal museum date…',NULL,'254711000003',1,0,NULL,'member',0,'light','2026-11-07 08:20:39','2026-11-07 08:21:39','Book & chai',NULL,NULL,'none'),(6,'Faith Achieng','faith@amoursoul.test','$2y$10$aiQbmJkiRbTO5/varor1tem88LhhBC5Ny9c/fBCymArSPvNwnmsie','woman','man','1999-11-30','Kisumu','Milimani','Nurse & Poet','Lake Victoria sunsets and a notebook full of half-finished poems.','marriage','Fresh tilapia by the lake, shoes off, no phones.','A calm home, a loud family, and a ridiculous number of photo albums.','demo','A poem I wrote at 2 a.m.…',NULL,'254711000004',1,1,NULL,'member',0,'light','2026-11-07 02:21:39','2026-11-07 08:21:39','Weekend road trip',NULL,NULL,'none'),(7,'Neema Mwangi','neema@amoursoul.test','$2y$10$aiQbmJkiRbTO5/varor1tem88LhhBC5Ny9c/fBCymArSPvNwnmsie','woman','man','1995-01-18','Mombasa','Nyali','Chef de Partie','Spice whisperer. Will feed you before I understand you.','casual','A midnight street-food crawl from Mackinnon to Ganjoni.','Open a tiny supper club with candles and Swahili jazz.','demo','The secret to my pilau…',NULL,'254711000005',1,0,NULL,'member',0,'light','2026-11-07 01:21:39','2026-11-07 08:21:39','Cooking tonight',NULL,NULL,'none'),(8,'Salma Said','salma@amoursoul.test','$2y$10$aiQbmJkiRbTO5/varor1tem88LhhBC5Ny9c/fBCymArSPvNwnmsie','woman','everyone','1994-08-09','Mombasa','Bamburi','Marine Biologist','Underwater is my second home. Dry land is for coffee.','new_in_town','Snorkelling at Kisite then grilled octopus on the beach.','A boat, a book and a long, unplanned weekend.','demo','What a coral reef sounds like…',NULL,'254711000006',1,0,NULL,'member',0,'light','2026-11-07 00:21:39','2026-11-07 08:21:39','Taarab mood',NULL,NULL,'none'),(9,'Brian Mutua','brian@amoursoul.test','$2y$10$aiQbmJkiRbTO5/varor1tem88LhhBC5Ny9c/fBCymArSPvNwnmsie','man','woman','1994-02-25','Nairobi','Lavington','Product Designer','Coffee snob, sneaker nerd, soft-hearted overthinker.','serious','A Sunday brunch that turns into a bookshop wander.','A loft with a record player and a dog named Biscuit.','demo','The playlist I made for rainy days…',NULL,'254722000001',1,0,NULL,'member',0,'light','2026-11-07 08:20:39','2026-11-07 08:21:39','Open to coffee',NULL,NULL,'none'),(10,'Hassan Bakari','hassan@amoursoul.test','$2y$10$aiQbmJkiRbTO5/varor1tem88LhhBC5Ny9c/fBCymArSPvNwnmsie','man','woman','1993-12-05','Mombasa','Tudor','Dhow Captain & Tour Host','Born on the water. I know every sunset on this coast.','marriage','Sunset sail from Tudor creek with dates and kahawa.','A home near the sea with a courtyard, a kitten and Friday family lunches.','demo','The sound of the dhow at dawn…',NULL,'254722000002',1,1,NULL,'member',0,'light','2026-11-06 22:21:39','2026-11-07 08:21:39','Sunset walk?',NULL,NULL,'none'),(11,'Kevin Otieno','kevin@amoursoul.test','$2y$10$aiQbmJkiRbTO5/varor1tem88LhhBC5Ny9c/fBCymArSPvNwnmsie','man','woman','1996-05-17','Kisumu','Mamboleo','Civil Engineer','Bridges by day, football by night.','casual','A lakeside run followed by something fried and delicious.','Travel East Africa by road with a good camera.','demo','Why I support my team through everything…',NULL,'254722000003',0,0,NULL,'member',0,'light','2026-11-06 21:21:39','2026-11-07 08:21:39','Book & chai',NULL,NULL,'none'),(12,'Joseph Kariuki','joseph@amoursoul.test','$2y$10$aiQbmJkiRbTO5/varor1tem88LhhBC5Ny9c/fBCymArSPvNwnmsie','man','woman','1992-07-22','Nyeri','Karatina Rd','Veterinarian','Calm hands, loud laugh. Farm dogs are my love language.','marriage','Picnic with the whole family and a guitar.','A homestead with horses, hens and an open door for friends.','demo','What my dog taught me about patience…',NULL,'254722000004',1,0,NULL,'member',0,'light','2026-11-06 20:21:39','2026-11-07 08:21:39','Weekend road trip',NULL,NULL,'none'),(13,'Idris Juma','idris@amoursoul.test','$2y$10$aiQbmJkiRbTO5/varor1tem88LhhBC5Ny9c/fBCymArSPvNwnmsie','man','woman','1997-10-03','Mombasa','Likoni','Photographer','Chasing light on every coastline I can reach.','serious','Golden-hour photo walk through Old Town, then ice-cream by the sea.','A studio, a darkroom and a kitchen that smells like cardamom.','demo','The photograph I never took…',NULL,'254722000005',1,0,NULL,'member',0,'light','2026-11-07 08:20:39','2026-11-07 08:21:39','Cooking tonight',NULL,NULL,'none'),(14,'Daniel Kiprop','daniel@amoursoul.test','$2y$10$aiQbmJkiRbTO5/varor1tem88LhhBC5Ny9c/fBCymArSPvNwnmsie','man','woman','1995-03-08','Nakuru','Milimani','Data Analyst','Marathoner, spreadsheet romantic, secret poet.','friendship','A sunrise run at Lake Nakuru and a big breakfast.','Run a half marathon together somewhere beautiful.','demo','Why I run before sunrise…',NULL,'254722000006',1,0,NULL,'member',0,'light','2026-11-06 18:21:39','2026-11-07 08:21:39','Taarab mood',NULL,NULL,'none'),(15,'Hassan Omar','hassan@gmail.com','$2y$10$laC66HGbW.xx2PRZDGQwpuo4ZdYWE9vdinJFwd0lV8lF2x5vCbpb6','man','woman','2003-06-19','Mombasa',NULL,NULL,NULL,'serious',NULL,NULL,NULL,NULL,'4ef166a13127b3f0f887.jpg','254789562148',0,0,NULL,'member',0,'light','2026-12-08 09:05:56','2026-11-12 13:04:55',NULL,NULL,NULL,'none'),(16,'ALLY','allymohammed30112@gmail.com','$2y$10$lAWhdQREm4mrIEVGKkReBOPqmYMLh6Pk2uqTMIu6/HZalHNIkUOOu','man','woman','1998-01-01','Mombasa',NULL,NULL,NULL,'casual',NULL,NULL,NULL,NULL,NULL,NULL,0,0,NULL,'member',0,'light','2026-11-19 14:45:50','2026-11-19 14:45:50',NULL,NULL,NULL,'none'),(17,'Rahma Omar','rahmaomar@gmail.com','$2y$10$rY3wQyes3IALpBRKLIFUOuCdHTwLcY4jWL3IbZbebN75xOeJYNPDO','woman','man','2003-05-13','Mombasa',NULL,NULL,'Humble at best..','friendship','True love','make it real..',NULL,NULL,'a6ce29a9d6d97215cc23.jpg','0796385214',0,0,NULL,'member',0,'light','2026-12-07 13:02:05','2026-11-25 08:15:52','Sunset walk?',NULL,'1f1b34464b1afe6aa1e3.jpg','pending'),(18,'Pinnah','pinnah@gmail.com','$2y$10$t0WBSF6LZ8xZuQDeZMCj5uXhHGlywYoyYC34US5GAXRVZVGfKGOQy','woman','everyone','2003-03-08','Mombasa',NULL,NULL,NULL,'friendship',NULL,NULL,NULL,NULL,'77f7a33aa393c0803a40.jpg',NULL,0,0,NULL,'member',0,'light','2026-12-14 13:57:55','2026-12-08 08:54:58',NULL,NULL,NULL,'none');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `whatsapp_consent`
--

DROP TABLE IF EXISTS `whatsapp_consent`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `whatsapp_consent` (
  `user_id` int(11) NOT NULL,
  `partner_id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`,`partner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `whatsapp_consent`
--

LOCK TABLES `whatsapp_consent` WRITE;
/*!40000 ALTER TABLE `whatsapp_consent` DISABLE KEYS */;
/*!40000 ALTER TABLE `whatsapp_consent` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-14 14:21:21
