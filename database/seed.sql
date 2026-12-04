-- Optional starter data. Import only into EMPTY users/books tables after schema.sql.
-- Curator password is an unknown random hash; register a new account for your own books.
-- MySQL dump 10.13  Distrib 8.0.46, for Linux (aarch64)
--
-- Host: localhost    Database: folio
-- ------------------------------------------------------
-- Server version	8.0.46-0ubuntu0.24.04.5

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
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `created_at`) VALUES (1,'Folio curator','curator@example.invalid','$2y$10$3eZN8RFYcTZ0qqnwZbN5p.fPBLGUWrm34Evov5Fv1fl.GI/gE6OxK','2026-12-04 03:45:16');

--
-- Dumping data for table `books`
--

INSERT INTO `books` (`id`, `user_id`, `title`, `author`, `genre`, `publication_year`, `isbn`, `description`, `status`, `rating`, `cover_style`, `created_at`, `updated_at`) VALUES (1,1,'The Terraformers','Annalee Newitz','Sci-Fi',2023,NULL,'A team of environmental engineers confronts the question of who gets to shape a planet.','To read',NULL,'forest','2026-12-04 03:45:16','2026-12-04 03:45:16'),(2,1,'Translation State','Ann Leckie','Sci-Fi',2023,NULL,'Three lives converge in a story about identity, belonging and interstellar diplomacy.','Reading',NULL,'rust','2026-12-04 03:45:16','2026-12-04 03:45:16'),(3,1,'Some Desperate Glory','Emily Tesh','Sci-Fi',2023,NULL,'A young soldier begins to question the world she has been taught to defend.','Read',4,'blue','2026-12-04 03:45:16','2026-12-04 03:45:16'),(4,1,'Dune','Frank Herbert','Sci-Fi',1965,NULL,'Politics, ecology and destiny meet on the desert world of Arrakis.','To read',NULL,'gold','2026-12-04 03:45:16','2026-12-04 03:45:16'),(5,1,'The Left Hand of Darkness','Ursula K. Le Guin','Sci-Fi',1969,NULL,'An envoy travels to a cold world and discovers the limits of his own assumptions.','Reading',NULL,'plum','2026-12-04 03:45:16','2026-12-04 03:45:16'),(6,1,'Piranesi','Susanna Clarke','Fantasy',2020,NULL,'A solitary explorer records the tides and statues of an extraordinary house.','Read',5,'forest','2026-12-04 03:45:16','2026-12-04 03:45:16'),(7,1,'A Wizard of Earthsea','Ursula K. Le Guin','Fantasy',1968,NULL,'A gifted young magician learns the cost of power and the importance of balance.','To read',NULL,'blue','2026-12-04 03:45:16','2026-12-04 03:45:16'),(8,1,'The Hobbit','J. R. R. Tolkien','Fantasy',1937,NULL,'An unexpected journey leads a quiet homebody toward dragons, friendship and courage.','Reading',NULL,'rust','2026-12-04 03:45:16','2026-12-04 03:45:16'),(9,1,'The Thursday Murder Club','Richard Osman','Mystery',2020,NULL,'Four friends in a retirement village put their curiosity to work on a real investigation.','Read',4,'gold','2026-12-04 03:45:16','2026-12-04 03:45:16'),(10,1,'The Murder of Roger Ackroyd','Agatha Christie','Mystery',1926,NULL,'A village murder draws Hercule Poirot into a web of carefully kept secrets.','To read',NULL,'plum','2026-12-04 03:45:16','2026-12-04 03:45:16'),(11,1,'Pride and Prejudice','Jane Austen','Fiction',1813,NULL,'First impressions and family expectations complicate an enduring story of courtship.','Reading',NULL,'forest','2026-12-04 03:45:16','2026-12-04 03:45:16'),(12,1,'Tomorrow, and Tomorrow, and Tomorrow','Gabrielle Zevin','Fiction',2022,NULL,'Two friends build video games while navigating ambition, creativity and connection.','Read',5,'rust','2026-12-04 03:45:16','2026-12-04 03:45:16'),(13,1,'The Midnight Library','Matt Haig','Fiction',2020,NULL,'A woman considers the different lives that might have followed her choices.','To read',NULL,'blue','2026-12-04 03:45:16','2026-12-04 03:45:16'),(14,1,'The Creative Act','Rick Rubin','Non-fiction',2023,NULL,'Reflections on attention, practice and the everyday conditions that support creativity.','Reading',NULL,'gold','2026-12-04 03:45:16','2026-12-04 03:45:16'),(15,1,'A Brief History of Time','Stephen Hawking','Science',1988,NULL,'An introduction to questions about space, time and the origins of the universe.','Read',4,'plum','2026-12-04 03:45:16','2026-12-04 03:45:16'),(16,1,'Educated','Tara Westover','Biography',2018,NULL,'A memoir about education, family and finding an independent perspective.','To read',NULL,'forest','2026-12-04 03:45:16','2026-12-04 03:45:16'),(17,1,'A Short History of Nearly Everything','Bill Bryson','Science',2003,NULL,'A curious tour through the discoveries that help explain the natural world.','Reading',NULL,'blue','2026-12-04 03:45:16','2026-12-04 03:45:16'),(18,1,'Devotions','Mary Oliver','Poetry',2017,NULL,'Selected poems that attend closely to nature and the possibilities of ordinary life.','Read',5,'rust','2026-12-04 03:45:16','2026-12-04 03:45:16');
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-04  3:51:31
