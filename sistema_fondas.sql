-- MySQL dump 10.13  Distrib 8.0.46, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: sistema_fondas
-- ------------------------------------------------------
-- Server version	9.7.0

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
SET @MYSQLDUMP_TEMP_LOG_BIN = @@SESSION.SQL_LOG_BIN;
SET @@SESSION.SQL_LOG_BIN= 0;

--
-- GTID state at the beginning of the backup 
--

SET @@GLOBAL.GTID_PURGED=/*!80000 '+'*/ '0eea7e04-3f39-11f1-b48c-6c0b846a2ca4:1-1390';

--
-- Table structure for table `asistencia_historico`
--

DROP TABLE IF EXISTS `asistencia_historico`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `asistencia_historico` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_especialista` int NOT NULL,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `fecha_inicio` date DEFAULT NULL,
  `fecha_fin_permiso` date DEFAULT NULL,
  `hora_regreso_estimada` time DEFAULT NULL,
  `fecha_fin` date DEFAULT NULL,
  `tipo_movimiento` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `detalle` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `reposo_archivo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id_especialista` (`id_especialista`),
  CONSTRAINT `asistencia_historico_ibfk_1` FOREIGN KEY (`id_especialista`) REFERENCES `especialista` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `asistencia_historico`
--

LOCK TABLES `asistencia_historico` WRITE;
/*!40000 ALTER TABLE `asistencia_historico` DISABLE KEYS */;
INSERT INTO `asistencia_historico` VALUES (1,49,'2026-05-26','08:35:33','2026-05-26','2026-05-27',NULL,NULL,'Reposo Médico','reposo','uploads/reposos/reposo_49_1779798933.jpg','2026-05-26 12:35:33'),(2,49,'2026-05-26','10:25:49',NULL,NULL,NULL,NULL,'Activo','Activo',NULL,'2026-05-26 14:25:49'),(3,44,'2026-05-26','10:38:03',NULL,NULL,NULL,NULL,'Inactivo','',NULL,'2026-05-26 14:38:03'),(4,44,'2026-05-26','10:38:04',NULL,NULL,NULL,NULL,'Inactivo','',NULL,'2026-05-26 14:38:04'),(5,44,'2026-05-26','11:40:21',NULL,NULL,NULL,NULL,'Activo','Activa',NULL,'2026-05-26 15:40:21'),(11,39,'2026-05-27','09:43:25','2026-04-20','2026-05-14',NULL,NULL,'Vacaciones','Vacaciones Institucional',NULL,'2026-05-27 13:43:25'),(12,39,'2026-05-27','09:43:43',NULL,NULL,NULL,NULL,'Activo','Activa',NULL,'2026-05-27 13:43:43'),(13,44,'2026-05-27','09:44:18','2026-05-27','2026-05-27',NULL,NULL,'Permiso Institucional','Reunión en el Colegio de mi Hijo',NULL,'2026-05-27 13:44:18'),(14,44,'2026-05-27','09:44:31',NULL,NULL,NULL,NULL,'Activo','Activa',NULL,'2026-05-27 13:44:31'),(15,32,'2026-06-09','13:12:44',NULL,NULL,NULL,NULL,'Inactivo','',NULL,'2026-06-09 17:12:44'),(16,32,'2026-06-09','14:32:59',NULL,NULL,NULL,NULL,'Activo','',NULL,'2026-06-09 18:32:59');
/*!40000 ALTER TABLE `asistencia_historico` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `auditoria_general`
--

DROP TABLE IF EXISTS `auditoria_general`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `auditoria_general` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tipo_movimiento` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `usuario` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `direccion_ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=146 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `auditoria_general`
--

LOCK TABLES `auditoria_general` WRITE;
/*!40000 ALTER TABLE `auditoria_general` DISABLE KEYS */;
INSERT INTO `auditoria_general` VALUES (1,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','Edgar Daniel','::1','2026-05-26 09:18:13'),(2,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Edgar Daniel','::1','2026-05-26 09:19:41'),(3,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-26 09:26:14'),(4,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-05-26 09:38:27'),(5,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-05-26 09:38:28'),(6,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Brian Berrios','::1','2026-05-26 09:38:52'),(7,'Login Fallido','Cédula no registrada','14046686','::1','2026-05-26 09:51:19'),(8,'Login Fallido','Cédula no registrada','14046686','::1','2026-05-26 09:51:19'),(9,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-05-26 09:51:32'),(10,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-05-26 09:53:04'),(11,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-26 10:24:38'),(12,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-05-26 10:27:04'),(13,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-05-26 10:28:03'),(14,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Edgar Daniel','::1','2026-05-26 10:28:47'),(15,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-26 10:37:51'),(16,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Brian Berrios','::1','2026-05-26 10:39:33'),(17,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-26 10:40:30'),(18,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-05-26 10:57:01'),(19,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-26 10:57:35'),(20,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-05-26 11:24:04'),(21,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-26 11:39:56'),(22,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-26 12:36:19'),(23,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-05-26 12:50:52'),(24,'Login Fallido','Cédula no registrada','14046686','::1','2026-05-26 12:51:05'),(25,'Login Fallido','Cédula no registrada','14046686','::1','2026-05-26 12:51:06'),(26,'Login Fallido','Cédula no registrada','14046686','::1','2026-05-26 12:51:29'),(27,'Login Fallido','Cédula no registrada','14046686','::1','2026-05-26 12:51:29'),(28,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-05-26 12:51:39'),(29,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-05-26 12:51:39'),(30,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-26 15:01:38'),(31,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-26 15:37:09'),(32,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-26 15:50:05'),(33,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-27 09:28:28'),(34,'Login Fallido','Cédula no registrada','14046686','::1','2026-05-27 09:29:52'),(35,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-05-27 09:30:03'),(36,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-05-27 09:30:04'),(37,'Login Fallido','Cédula no registrada','14046686','::1','2026-05-27 09:34:30'),(38,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-05-27 09:34:41'),(39,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-27 09:37:41'),(40,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-05-27 09:45:37'),(41,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-27 09:46:45'),(42,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-05-27 09:48:49'),(43,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-05-27 09:49:05'),(44,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-05-27 09:49:05'),(45,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-05-27 09:51:16'),(46,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-05-27 09:51:43'),(47,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-05-27 09:52:45'),(48,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-27 09:54:31'),(49,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-05-27 09:58:25'),(50,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-27 10:03:56'),(51,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-05-27 10:24:32'),(52,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-27 10:24:45'),(53,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-27 11:00:33'),(54,'Login Fallido','Cédula no registrada','14046686','::1','2026-05-27 11:06:04'),(55,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-05-27 11:06:14'),(56,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-27 11:06:41'),(57,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-05-27 11:07:02'),(58,'Login Fallido','Cédula no registrada','14046686','::1','2026-05-27 11:07:50'),(59,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-05-27 11:08:16'),(60,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-05-27 11:09:21'),(61,'Login Fallido','Cédula no registrada','14046686','::1','2026-05-27 12:07:09'),(62,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-05-27 12:07:18'),(63,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-05-27 12:09:16'),(64,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Carolina Martínez','::1','2026-05-27 12:10:17'),(65,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-05-27 12:11:02'),(66,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-27 14:35:36'),(67,'Login Fallido','Cédula no registrada','14046686','::1','2026-05-27 15:24:03'),(68,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-05-27 15:24:26'),(69,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-05-27 15:25:32'),(70,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-27 15:26:46'),(71,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-29 09:22:02'),(72,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-29 10:51:59'),(73,'Login Fallido','Cédula no registrada','14046686','::1','2026-05-29 11:01:03'),(74,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-05-29 11:01:10'),(75,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-05-29 11:01:53'),(76,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-05-29 11:02:47'),(77,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-02 10:14:34'),(78,'Login Fallido','Cédula no registrada','14046686','::1','2026-06-02 11:04:06'),(79,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-06-02 11:04:14'),(80,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-02 11:04:29'),(81,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-06-02 11:10:26'),(82,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-02 11:11:07'),(83,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-06-02 11:17:41'),(84,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-06-02 11:18:00'),(85,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-02 11:22:18'),(86,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-06-02 11:22:40'),(87,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-06-02 11:39:26'),(88,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-06-02 11:47:07'),(89,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-06-02 11:47:16'),(90,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-06-02 11:47:48'),(91,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-06-02 12:06:41'),(92,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-06-02 13:08:24'),(93,'Login Fallido','Usuario sin contraseña registrada','Jonas Ruíz','::1','2026-06-02 13:09:45'),(94,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-02 13:17:34'),(95,'Login Fallido','Cédula no registrada','14046686','::1','2026-06-02 14:02:35'),(96,'Login Fallido','Cédula no registrada','14046686','::1','2026-06-02 14:02:46'),(97,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-06-02 14:02:56'),(98,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-02 14:15:32'),(99,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-06-02 14:15:58'),(100,'Login Fallido','Cédula no registrada','14046686','::1','2026-06-02 14:21:17'),(101,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-06-02 14:21:25'),(102,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-06-02 14:21:54'),(103,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-02 14:35:22'),(104,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-02 15:12:58'),(105,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-08 13:35:17'),(106,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-09 10:15:49'),(107,'Login Fallido','Cédula no registrada','14046686','::1','2026-06-09 13:07:35'),(108,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-06-09 13:07:47'),(109,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Jonas Ruíz','::1','2026-06-09 13:10:34'),(110,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-09 13:15:19'),(111,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-09 13:24:06'),(112,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-09 13:35:32'),(113,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-09 13:36:18'),(114,'Login Fallido','Cédula no registrada','14046686','::1','2026-06-09 14:07:30'),(115,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-06-09 14:07:38'),(116,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-09 14:08:13'),(117,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-09 14:08:13'),(118,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-09 14:40:16'),(119,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-09 15:17:03'),(120,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-06-09 15:18:59'),(121,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-06-09 15:19:00'),(122,'Login Fallido','Cédula no registrada','14046686','::1','2026-06-09 15:19:13'),(123,'Login Fallido','Cédula no registrada','14046686','::1','2026-06-09 15:19:13'),(124,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-06-09 15:19:49'),(125,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-09 15:32:53'),(126,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-06-09 15:33:44'),(127,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-06-09 15:33:44'),(128,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-09 15:34:37'),(129,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-09 15:34:37'),(130,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-09 16:06:19'),(131,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-12 08:39:33'),(132,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-06-12 08:44:34'),(133,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-12 09:07:52'),(134,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-06-12 09:10:51'),(135,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-12 09:14:58'),(136,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-06-12 11:21:15'),(137,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-12 11:30:34'),(138,'Inicio de Sesión','Acceso exitoso al sistema (Solicitante)','ROSA CABRERA','::1','2026-06-12 14:37:39'),(139,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-12 14:39:09'),(140,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-12 15:17:44'),(141,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-12 15:23:42'),(142,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-12 15:26:17'),(143,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-17 13:35:01'),(144,'Cambio de Contraseña','El usuario actualizó/recuperó su contraseña exitosamente.','24981558','::1','2026-06-17 13:36:40'),(145,'Inicio de Sesión','Acceso exitoso al sistema (Especialista)','Luis Ramirez','::1','2026-06-17 13:36:53');
/*!40000 ALTER TABLE `auditoria_general` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `auditoria_solicitudes`
--

DROP TABLE IF EXISTS `auditoria_solicitudes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `auditoria_solicitudes` (
  `id_auditoria` int NOT NULL AUTO_INCREMENT,
  `id_solicitud` int DEFAULT NULL,
  `estatus_anterior` varchar(50) DEFAULT NULL,
  `estatus_nuevo` varchar(50) DEFAULT NULL,
  `usuario_que_cambio` varchar(100) DEFAULT NULL,
  `cedula_usuario` varchar(20) DEFAULT NULL,
  `rol_usuario` varchar(50) DEFAULT NULL,
  `direccion_ip` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `fecha_movimiento` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_auditoria`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `auditoria_solicitudes`
--

LOCK TABLES `auditoria_solicitudes` WRITE;
/*!40000 ALTER TABLE `auditoria_solicitudes` DISABLE KEYS */;
INSERT INTO `auditoria_solicitudes` VALUES (1,25,'ABIERTO','EN PROCESO','Jonas Ruíz','32','Tecnico','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-27 09:45:43'),(2,24,'ABIERTO','EN PROCESO','Jonas Ruíz','32','Tecnico','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-27 09:45:45'),(3,27,'ABIERTO','EN PROCESO','Jonas Ruíz','32','Tecnico','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 OPR/131.0.0.0','2026-05-27 09:54:41'),(4,24,'EN PROCESO','CERRADO','Jonas Ruíz','32','Tecnico','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 OPR/131.0.0.0','2026-05-27 09:56:57'),(5,26,'ABIERTO','EN PROCESO','Jonas Ruíz','32','Tecnico','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 OPR/131.0.0.0','2026-05-27 11:12:45'),(6,29,'ABIERTO','EN PROCESO','Jonas Ruíz','32','Tecnico','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 OPR/131.0.0.0','2026-05-27 11:12:48'),(7,28,'ABIERTO','EN PROCESO','Jonas Ruíz','32','Tecnico','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 OPR/131.0.0.0','2026-05-27 11:12:51'),(8,30,'ABIERTO','EN PROCESO','Jonas Ruíz','32','Tecnico','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 OPR/131.0.0.0','2026-05-27 11:12:53'),(9,31,'ABIERTO','EN PROCESO','Jonas Ruíz','32','Tecnico','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36 OPR/131.0.0.0','2026-05-27 11:12:55');
/*!40000 ALTER TABLE `auditoria_solicitudes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `avances`
--

DROP TABLE IF EXISTS `avances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `avances` (
  `id` int DEFAULT NULL,
  `estatus` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `especialista` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `fecha` datetime DEFAULT NULL,
  `observacion` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `avances`
--

LOCK TABLES `avances` WRITE;
/*!40000 ALTER TABLE `avances` DISABLE KEYS */;
/*!40000 ALTER TABLE `avances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bienes`
--

DROP TABLE IF EXISTS `bienes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bienes` (
  `id_bien` int NOT NULL AUTO_INCREMENT,
  `cod_bien` varchar(50) NOT NULL,
  `serial_bien` varchar(150) NOT NULL,
  `id_area` int NOT NULL,
  `id_tipo_bien` int NOT NULL,
  PRIMARY KEY (`id_bien`),
  KEY `fk_bienes_area` (`id_area`),
  KEY `fk_bienes_tipo` (`id_tipo_bien`),
  CONSTRAINT `fk_bienes_area` FOREIGN KEY (`id_area`) REFERENCES `area` (`id_area`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bienes_tipo` FOREIGN KEY (`id_tipo_bien`) REFERENCES `tipo_bien` (`id_tipo_bien`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bienes`
--

LOCK TABLES `bienes` WRITE;
/*!40000 ALTER TABLE `bienes` DISABLE KEYS */;
/*!40000 ALTER TABLE `bienes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `equipos`
--

DROP TABLE IF EXISTS `equipos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `equipos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tipo` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `marca` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `modelo` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `serial` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `b_nac` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `observaciones` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=248 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `equipos`
--

LOCK TABLES `equipos` WRITE;
/*!40000 ALTER TABLE `equipos` DISABLE KEYS */;
INSERT INTO `equipos` VALUES (2,'pc','HP','Hp Compac 8200','MXL128052R','08908','Deposito 1 de Tecnología'),(3,'pc','HP','Hp Compac 6200','MXL21608HP','016149','Deposito 1 de Tecnología'),(4,'pc','HP','Hp compac4000','MXL114OCWZ','08398','Deposito 1 de Tecnología'),(5,'pc','HP','Hp Compac dc 5700','MXJ8040306','018766','Deposito 1 de Tecnología'),(6,'pc','HP','Hp Compac dc 5700','MXJ804046','04671','Deposito 1 de Tecnología'),(7,'pc','HP','Hp Compac dc 5700','MXJ80402MQ','02948','Deposito 1 de Tecnología'),(8,'pc','HP','Hp Compac 500','MXL0251KLT','007144','Deposito 1 de Tecnología'),(9,'pc','Sentey','Sentey','X','013259','Deposito 1 de Tecnología'),(10,'pc','Sentey','Sentey','X','013304','Deposito 1 de Tecnología'),(11,'pc','HP','Hp Compac dc 5700','MXJ80402RK','04556','Deposito 1 de Tecnología'),(12,'pc','HP','Hp Compac dc 5700','MXJ80403ZY','02520','Deposito 1 de Tecnología'),(13,'pc','HP','Hp Compac dc 5700','MXJ8040304','014492','Deposito 1 de Tecnología'),(14,'pc','HP','Hp Compac dc 5700','MXJ80402M8','013305','Deposito 1 de Tecnología'),(15,'pc','HP','Hp Compac dc 5700','MXJJ804025W','00236','Deposito 1 de Tecnología'),(16,'pc','HP','Hp Compac dc 5700','MXJ80403Y0','000920','Deposito 1 de Tecnología'),(17,'pc','HP','Hp Compac dc 5700','MXJ8040455','009323','Deposito 1 de Tecnología'),(18,'pc','HP','Hp Compac dc 5700','MXJ8040305','X','Deposito 1 de Tecnología'),(19,'pc','HP','Hp Compac dc 5700','MXJ804030P','00923','Deposito 1 de Tecnología'),(20,'pc','HP','Hp Compac dc 5700','MXJ80402R7','01589','Deposito 1 de Tecnología'),(21,'pc','HP','Hp Compac dc 5700','MXJ80402M9','00240','Deposito 1 de Tecnología'),(22,'pc','HP','Hp Compac 4000','MXL114CY3','008403','Deposito 1 de Tecnología'),(23,'pc','HP','Hp Compac 500','MXL0370V05','009076','Deposito 1 de Tecnología'),(24,'pc','HP','Hp Compac 500','MXL037134P','X','Deposito 1 de Tecnología'),(25,'pc','HP','Hp Compac dc 7700','MXJ73905M3','02296','Deposito 1 de Tecnología'),(26,'pc','HP','Hp Compac dc 7700','MXJ73905HP','X','Deposito 1 de Tecnología'),(27,'pc','HP','Hp Compac dc 7700','MXJ73905J3','018818','Deposito 1 de Tecnología'),(28,'pc','HP','Hp Compac dc 7700','MXJ73905NP','00765','Deposito 1 de Tecnología'),(29,'pc','HP','Hp Compac dc 7700','MXJ73905H7','12325','Deposito 1 de Tecnología'),(30,'pc','HP','Hp Compac 5100','MXJ60804C1','08637','Deposito 1 de Tecnología'),(31,'pc','HP','Hp Compac dc 7700','MXJ73905V0','016469','Deposito 1 de Tecnología'),(32,'pc','HP','Hp Compac dc 7700','MXJ73905PZ','00175','Deposito 1 de Tecnología'),(33,'pc','Dell','Dccy1F ','8X5J2A01','020734','Deposito 1 de Tecnología'),(34,'pc','Dell','Dccy1F ','8X5J2A01','21306','Deposito 1 de Tecnología'),(35,'pc','Lenovo','J6S','LKMMXP1','010562','Deposito 1 de Tecnología'),(36,'pc','Lenovo','J6S','LKMMZK2','00246','Deposito 1 de Tecnología'),(37,'pc','Lenovo','Q2S','LKBYXHH','014247','Deposito 1 de Tecnología'),(38,'pc','Lenovo','J6S','LKMMXY7','09368','Deposito 1 de Tecnología'),(39,'pc','Lenovo','J6S','LKMNA7','09412','Deposito 1 de Tecnología'),(40,'pc','Dell','Dccy1F','X','020696','Deposito 1 de Tecnología'),(41,'pc','Dell','Dccy1F','8X5J2A01','020733','Deposito 1 de Tecnología'),(42,'pc','Lenovo','AZ5','LKN7LBB','x','Deposito 1 de Tecnología'),(43,'pc','Lenovo','J6S','LKMMXP6','018875','Deposito 1 de Tecnología'),(44,'pc','HP','Hp Compac Q 2000','MXX0070MFS','008188','Deposito 1 de Tecnología'),(45,'pc','HP','Hp Compac 7700','MXJ73905L5','005392','Deposito 1 de Tecnología'),(46,'pc','HP','Hp Compac 7700','MXJ73905GV','011444','Deposito 1 de Tecnología'),(47,'pc','HP','Compac cq 2000','MXX0070MC5','008178','Deposito 1 de Tecnología'),(48,'pc','HP','Compac cq 2000','MXX0070MC5','x','Deposito 1 de Tecnología'),(49,'pc','HP','Compac cq 2000','MXX0070MFF','008348','Deposito 1 de Tecnología'),(50,'pc','HP','Compac cq 2000','4CE9531HT2','x','Deposito 1 de Tecnología'),(51,'pc','HP','Compac cq 2000','MXX0070MH7','008196','Deposito 1 de Tecnología'),(52,'pc','HP','Compac cq 2000','MXX005019H','008366','Deposito 1 de Tecnología'),(53,'pc','HP','Compac cq 2000','MXX0070MBW','008184','Deposito 1 de Tecnología'),(54,'pc','HP','Compac cq 2000','MXX0070MFS','X','Deposito 1 de Tecnología'),(55,'pc','HP','Compac cq 2000','MXX0070MB7','008199','Deposito 1 de Tecnología'),(56,'pc','HP','Hp Compac dc 5700','MXJ80402V2','00290','Servicio Medico'),(57,'Monitor','Samsung','B1930N','YC5RH9LB702577A','010034','Servicio Medico'),(58,'pc','HP','Hp Compac dc 5700','MXJ80402X2','00583','Servicio Medico'),(59,'Monitor','HP','HPL1710','CNC746RP33','00584','Servicio Medico'),(60,'pc','Lenovo','EKS','S7FBM62','015217','Bienes Nacionales'),(61,'Monitor','HP','HPV185ES','CNT933668K','007559','Bienes Nacionales'),(62,'pc','HP','Hp Compac dc 5700','MXJ80402WZ','009348','Bienes Nacionales'),(63,'Monitor','Benq','G925HDA','ET93B00065S0','009652','Bienes Nacionales'),(64,'pc','HP','Hp Compac dc 5700','MXJ80402R4','07247','Bienes Nacionales'),(65,'Monitor','Samsung','B1930','YC5RH9LB702031H','010026','Bienes Nacionales'),(66,'pc','HP','Hp Compac dc 5700','MXJ804045F','008847','Bienes Nacionales'),(67,'Monitor','HP','HPL1710','CNC746R7KK','00128','Archivo'),(68,'pc','HP','Hp Compac','MXJ73905P3','02147','Archivo'),(69,'Monitor','HP','HPL1706','CNN7163TBB','012358','Archivo'),(70,'pc','HP','Hp compaq 7700','MXJ73905','012143','Archivo'),(71,'Monitor','HP','HPL1706','CNN7163NPQ','00785','Archivo'),(72,'pc','HP','Hp Compaq dc 5700','MXJ80402PW','012359','Archivo'),(73,'Monitor','HP','HPL1710','CNC746RNRL','011303','Sala de Usos Múltiples'),(74,'pc','HP','Hp Compaq dc 5700','MXJ80402Y9','00217','Sala de Usos Múltiples'),(75,'Monitor','HP','HPZR22W','CN41250FM4','010326','Sala de Usos Múltiples'),(76,'pc','HP','Hp Compaq dc 5700','MXJ80403XP','013509','Sala de Usos Múltiples'),(77,'pc','HP','Hp Compaq dc 5700','MXJ6080470','016776','Sala de Usos Múltiples'),(78,'Monitor','HP','HPS1933','CNC106PL17','008365','Servicios Generales'),(79,'pc','HP','HP Compaq 5100','MXJ73905PS','06346','Servicios Generales'),(80,'Monitor','Samsung','S1913300','ZUHJHTLC403728X','014225','Servicios Generales'),(81,'pc','Dell','DCCY1F','X','021315','Servicios Generales'),(82,'Monitor','HP','HPL1851W','CNC112NT3B','00995','Atención al Ciudadano'),(83,'pc','HP','Hp Compaq dc 5700','MXJ80403TP','13257 ','Atención al Ciudadano'),(84,'Monitor','HP','HPL1710','CNC796R2W','009482','Atención al Ciudadano'),(85,'pc','HP','X','X','09637','Atención al Ciudadano'),(86,'Monitor','HP','HPL1710','CNC746R7XZ','15092','Atención al Ciudadano'),(87,'pc','HP','Hp Compaq dc 7700','MXJ73905SZ','08952','Atención al Ciudadano'),(88,'Monitor','HP','HPL1706','CNC7163NR4','00574','Atención al Ciudadano'),(89,'pc','HP','Hp Compaq dc 7700','MXJ73905RQ','05665','Atención al Ciudadano'),(90,'Monitor','HP','HPV185ES','CNT93365WH','007564','Atención al Ciudadano'),(91,'pc','HP','Hp Compaq dc 5700','MXJ8040456','018877','Atención al Ciudadano'),(92,'Monitor','Samsung','B1930N','YC5RH9LB703633H','010021','Atención al Ciudadano'),(93,'pc','HP','Hp Compaq dc 5700','MXJ80402X1','010388','Atención al Ciudadano'),(94,'Monitor','HP','HPL171710','CND8100YY1','00287','Recepcion'),(95,'pc','HP','X','MXL1140CVS','008399','Recepción'),(96,'Monitor','HP','HPL1706','CNC6410DB0','01130','Recepción'),(97,'pc','Compacq','X','MXL02421F6','07149','Recepción'),(98,'Monitor','VIT','190LM00006','C18D7BA008419','017656','Sala Situacional'),(99,'pc','HP','Hp Compaq dc 5700','MXJ80402N9','00923','Sala Situacional'),(100,'Monitor','HP','HPL1710','CNC746R7ZB','011258','Sala Situacional'),(101,'pc','HP','Hp Compaq dc 5700','MXJ80402X7','00582','Sala Situacional'),(102,'Monitor','HP','HPL1710','CNC746R7RM','00264','Sala Situacional'),(103,'pc','HP','Hp Compaq dc 5700','MXJ80403Z8','010725','Sala Situacional'),(104,'Monitor','HP','HPLV1911','6CM2070RJ6','016153','Sala Situacional'),(105,'pc','HP','Hp Compaq dc 5700','MXJ81709FG','013528','Sala Situacional'),(106,'Monitor','Lenovo','EKS','S1FBZ21','015215','Sala Situacional'),(107,'Monitor','Lenovo','EKS','S1FBP45','015220','Sala Situacional'),(108,'Monitor','Lenovo','EKS','S1FBM76','015231','Sala Situacional'),(109,'Monitor','VIT','TFT20W90PS1','GLOH9HA011885','020800','Sala Situacional'),(110,'pc','HP','Hp Compaq dc 5700','MXJ80403XM','06588','Sala Situacional'),(111,'Monitor','VIT','190LM00006','A96D6BA004900','017654','Sala Situacional'),(112,'pc','HP','Hp Compaq dc 5700','MXJ804040Z','01586','Sala Situacional'),(113,'Monitor','VIT','90LM00006','A96D6BA006978','017655','Sala Situacional'),(114,'pc','HP','Hp Compaq dc 5700','MXJ80402LZ','01442','Sala Situacional'),(115,'Monitor','Lenovo','EKS','S1FBK09','015139','Oficinas Regionales Fondas (ORF)'),(116,'Monitor','HP','HPL1710','CNB81002JF','019667','Gerencia General'),(117,'pc','HP','Hp Compaq dc 5700','MXJ80407B','011430','Gerencia General'),(118,'Monitor','VIT','TFT20W90PS1','GRQHAHA010646','020818','Gerencia General'),(119,'pc','HP','Hp Compaq dc 5700','MXJ80402MB','13305','Gerencia General'),(120,'Monitor','VIT','TFT20W90PS1','GLTH9HA01147','020823','Gerencia General'),(121,'pc','HP','Hp Compaq dc 5700','MXJ80403YN','00259','Gerencia General'),(122,'Monitor','Lenovo','A43','MJTPMKT','014798','Gerencia General'),(123,'Monitor','HP','Hp L1710','CNC746RNX5','00971','Financiamiento'),(124,'pc','HP','Hp Compaq dc 5700','MXJ804030F','00119','Financiamiento'),(125,'Monitor','HP','Hp L1706','CNN7163NY','01422','Financiamiento'),(126,'pc','HP','Hp Compaq dc 5700','MXJ81709JS','008565','Financiamiento'),(127,'Monitor','Samsung','B1930N','YCSRH9L809673L','007539','Financiamiento'),(128,'pc','HP','Hp Compaq dc 5700','MXJ804029J','010718','Financiamiento'),(129,'Monitor','Samsung','19B300','ZUHJHTLC403796Y','014183','Financiamiento'),(130,'pc','HP','Hp Compaq dc 5700','MXJ804044G','00248','Financiamiento'),(131,'Monitor','Lenovo','EKS','S1FBY75','015218','Financiamiento'),(132,'Monitor','HP','HP L1706','CNN7163NRW','03584','Financiamiento'),(133,'pc','HP','Hp Compaq dc 5700','MXJ804003XB','08538','Financiamiento'),(134,'Monitor','Lenovo','EKS','S1FBY78','015222','Financiamiento'),(135,'Monitor','Lenovo','A43','MJRPATG','014800','Financiamiento'),(136,'Monitor','Lenovo','A43','MJTPKZC','014807','Cobranza'),(137,'Monitor','HP','Hp L 1706','CNN62914Y9','0273','Cobranza'),(138,'pc','HP','Hp Compaq dc 5700','MXJ804002QH','X','Cobranza'),(139,'Monitor','Samsung','740N0','HA17N9NP50558IL','02328','Cobranza'),(140,'pc','HP','X','MXJ739056S','01413','Cobranza'),(141,'Monitor','Lenovo','EKS','S1FBZ02','015078','Cobranza'),(142,'Monitor','Lenovo','EKS','S1FBZ33','015077','Cobranza'),(143,'Monitor','Lenovo','A43','MJTPLCZ','014813','Cobranza'),(144,'Monitor','HP','HPL1706','CNN7163W6T','013061','Consultoría Jurídica'),(145,'pc','HP','Hp Compaq dc 7700','MXJ73905N4','013062','Consultoría Jurídica'),(146,'Monitor','HP','HP L1706','CNN7163W6T','012509','Consultoría Jurídica'),(147,'pc','HP','Hp Compaq dc 5700','MXJ60804CN','013057','Consultoría Jurídica'),(148,'Monitor','HP','HP L1706','CNN7150KKG','012494','Consultoría Jurídica'),(149,'pc','HP','Hp Compaq dc 7700','MXJ73905HW','012495','Consultoría Jurídica'),(150,'Monitor','HP','HP L1710','CNC46RNTP','00258','Consultoría Jurídica'),(151,'pc','Compaq','x','MXL03605BS','007566','Consultoría Jurídica'),(152,'Monitor','Compaq','S1922A','CNC021Q6HP','009123','Consultoría Jurídica'),(153,'pc','Compaq','X','MXL03712XV','009121','Consultoría Jurídica'),(154,'Monitor','Compaq','S1922A','CNC021Q6JR','009087','Consultoría Jurídica'),(155,'pc','HP','Hp Compaq dc 5700','MXJ80403XG','00261','Consultoría Jurídica'),(156,'Monitor','Compaq','Compaq W1859','CNT008V62L','X','Consultoría Jurídica'),(157,'pc','HP','Hp compaq 7700','MXJ73905L3','01463','Consultoría Jurídica'),(158,'Monitor','Lenovo','EKS','S1FBN01','015224','Consultoría Jurídica'),(159,'Monitor','Lenovo','A43','MJTPMHT','014787','Consultoría Jurídica documentación'),(160,'Monitor','Compaq','S1922A','CNC02106K2','009089','Consultoría Jurídica documentación'),(161,'pc','HP','Hp Compaq dc 5700','MXJ80402LP','04718','Consultoría Jurídica documentación'),(162,'Monitor','Benq','G925ADA','ETE73B07636SL0','009655','Consultoría Jurídica documentación'),(163,'pc','HP','Hp Compaq dc 5700','MXJ80400478','01162','Consultoría Jurídica documentación'),(164,'Monitor','HP','HP L1710','CNC746RMZQ','00979','Distribución'),(165,'pc','HP','Hp Compaq dc 5700','MXJ81709HY','007209','Distribución'),(166,'Monitor','HP','HP L1710','CND8101548','01053','Distribución'),(167,'pc','HP','Hp Compaq dc 5700','MXJ8040D45G','007216','Distribución'),(168,'Monitor','HP','HP L1710','CNC746RP0F','020401','Distribución'),(169,'pc','HP','Hp Compaq dc 5700','X','011141','Distribución'),(170,'Monitor','HP','HP L1706','CNN70228CM','01145','Distribución'),(171,'pc','HP','Hp Compaq dc 7700','MXJ804002LR','005035','Distribución'),(172,'Monitor','HP','HP L1710','CNC746RN09','007208','Distribución'),(173,'pc','HP','Hp Compaq dc 5700','MXJ804047P','00230','Distribución'),(174,'Monitor','VIT','TFT20W90PS1','GLDH9HA011926','020776','Distribución'),(175,'pc','HP','Hp Compaq dc 5700','MXJ804D3VF','007389','Distribución'),(176,'Monitor','HP','HP L1710','CNC746R7ZQ','015096','Distribución'),(177,'pc','HP','Hp Compaq dc 5700','MXJ80402YV','03586','Distribución'),(178,'Monitor','Samsung','B1930N','YE5R9LB702570Y','010018','Distribución'),(179,'pc','HP','Hp Compaq dc 5700','MXJ80402QX','007222','Distribución'),(180,'Monitor','HP','HPL1710','CNC746RP5G','00983','Distribución'),(181,'Monitor','HP','HP L1710','CNC746QHOD','07520','Distribución'),(182,'Monitor','HP','HP L1710','CNC746R7TL','009449','Distribución'),(183,'pc','HP','Hp Compaq dc 5700','MXJ73905ND','01150','Distribución'),(184,'Monitor','Compaq','Compaq W1859','CNT008VFHY','007135','Distribución'),(185,'pc','HP','Hp Compaq dc 5700','MXJ80402Y8','009222','Distribución'),(186,'Monitor','HP','HP L1706','CNC733Q5NP','011144','Distribución'),(187,'pc','HP','Hp Compaq dc 5700','MXJ8040479','09316','Distribución'),(188,'Monitor','HP','HP LE1851W','CNC112NT37','009984','Distribución'),(189,'pc','HP','HP Compaq dc 6200','MXL21608AX','016150','Distribución'),(190,'Monitor','VIT','TFT20W90PS1','GLDH9HA011845','020812','Distribución'),(191,'Monitor','HP','HP W1858','CNC02202LN','00940','Distribución'),(192,'pc','HP','Hp Compaq dc 5700','MXJ60804GV','014427','Distribución'),(193,'Monitor','HP','HP L1710','CNC746RMZ4','007217','Distribución'),(194,'pc','HP','Hp Compaq dc 5700','MXJ80402NP','01386','Distribución'),(195,'Monitor','HP','HP L1710','CNC745R8QB','007234','Distribución'),(196,'pc','HP','Hp Compaq dc 5700','MXJ804044P','00299','Distribución'),(197,'Monitor','HP','HP LE1851W','CNC112NT5M','009998','Trasporte'),(198,'pc','HP','Hp Compaq dc 5700','MXJ80402SR','013510','Trasporte'),(199,'Monitor','HP','HPS1933','CNC106PKTF','008356','Trasporte'),(200,'pc','HP','Hp Compaq dc 7700','MXJ73905HH','010379','Trasporte'),(201,'Monitor','HP','HPL1710','CNC746R7YW','008535','Trasporte'),(202,'pc','HP','Hp Compaq dc 5700','MXJ8040432','014466','Trasporte'),(203,'Monitor','HP','HP L1710','CNC746R7WG','00569','Trasporte'),(204,'pc','HP','Hp Compaq dc 5700','MXJ8040455K','04669','Trasporte'),(205,'Monitor','Lenovo','A43','MJRPAPE','014808','Trasporte'),(206,'Monitor','Samsung','S19B300N','ZUHJHTJC30933Z','014547','Seguridad'),(207,'pc','HP','Hp Compaq dc 4000','MXL1140CYF','008405','Seguridad'),(208,'Monitor','Samsung','B1930N','YC5RH9LB7025860','010024','Seguridad'),(209,'pc','HP','Hp Compaq dc 4000','MXL1140CWY','008397','Seguridad'),(210,'Monitor','Lenovo','EKS','S1FBZ16','015221','Seguridad'),(211,'Monitor','Lenovo','EKS','S1FBR55','015237','Seguridad'),(212,'Monitor','Lenovo','A43','MJTPMLW','014802','Seguridad'),(213,'Monitor','Lenovo','X','X','X','Seguridad'),(214,'Monitor','Samsung','S19B300','ZUHJHTJC30682M','014546','Seguridad'),(215,'pc','AON','X','X','022490','Seguridad'),(216,'Monitor','Samsung','B2230','YC5TH9LZ8012005','006779','Seguridad'),(217,'Monitor','Samsung','B1930N','YC5RH9LB702575N','010027','Finanzas'),(218,'pc','HP','Hp Compaq dc 5700','MXJ80402Y6','X','Finanzas'),(219,'Monitor','HP','HP L1710','CNC746RP2Q','00556','Finanzas'),(220,'pc','HP','Hp Compac dc 5700','MXJ80402ZX','00137','Finanzas'),(221,'Monitor','HP','HP L1710','CND81015HX','009288','Finanzas'),(222,'pc','HP','HP Compaq dc 6200','MXL2280DFY','014337','Finanzas'),(223,'Monitor','Samsung','B1930N','YC5RH9LB70255P','010032','Finanzas'),(224,'pc','HP','Hp Compaq dc 5700','MXJ80402LF','00263','Finanzas'),(225,'Monitor','HP','HP L1710','CND8100YKV','X','Finanzas'),(226,'pc','HP','Hp Compaq dc 5700','MXJ80402QS','00650','Finanzas'),(227,'Monitor','HP','HP L1710','CNC746RMZZ','00655','Finanzas'),(228,'pc','HP','Hp Compaq dc 7700','MXJ73905KT','009310','Finanzas'),(229,'Monitor','HP','HP L1710','CNC746RP03','01556','Finanzas'),(230,'pc','HP','Hp Compaq dc 5700','MXJ804045C','FONDAFA 14370','Finanzas'),(231,'Monitor','Lenovo','A43','MJTPMCV','014769','Finanzas'),(232,'Monitor','HP','HPS1933','CNC202NQPR','014332','Finanzas'),(233,'pc','HP','Hp Compaq dc 5700','MXJ80402TS','01588','Finanzas'),(234,'Monitor','Compaq','Compaq W185Q','CNT008VF01','006437','Finanzas'),(235,'pc','HP','Hp Compaq dc 5700','MXJ804045','FONDAFA 13385','Finanzas'),(236,'Monitor','Lenovo','A43','MJRPAXD','00709','Finanzas'),(237,'Monitor','HP','HP L1706','CNN7163TXN','03581','Contabilidad'),(238,'pc','HP','Hp Compaq dc 5700','MXJ73905Q2','FONDAFA 012120','Contabilidad'),(239,'Monitor','Samsung','S19B300','ZUHHTLC403770Y','014209','Contabilidad'),(240,'pc','HP','Hp Compaq dc 5700','MXJ804035SD','00709','Contabilidad'),(241,'Monitor','Compaq','S19229','CNC02Q6DL','009085','Contabilidad'),(242,'pc','HP','Hp Compaq dc 5100','MXJ60804KW','04014','Contabilidad'),(243,'Monitor','HP','HP L1706','CNN7163NMB','00992','Contabilidad'),(244,'pc','HP','Hp Compaq dc 5700','MXJ804047R','03575','Contabilidad'),(245,'Monitor','HP','HP L1706','CNN7150KSF','01404','Contabilidad'),(246,'pc','HP','Hp Compaq dc 5700','MXJ80402QV','X','Contabilidad'),(247,'Monitor','HP','HP L1710','CNC746R7ZM','006577','Contabilidad');
/*!40000 ALTER TABLE `equipos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `especialista`
--

DROP TABLE IF EXISTS `especialista`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `especialista` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ci` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `especialista` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `rol` enum('Jefe','Tecnico') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'Tecnico',
  `area_especifica` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'General',
  `correo` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tickets_activos` int DEFAULT '0',
  `disponibilidad` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'Activo',
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `estado_asistencia` enum('Disponible','Inactivo','Permiso','Activo','Marcar Salida','Reposo Médico','Vacaciones','Permiso Institucional') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'Inactivo',
  `hora_salida_permiso` time DEFAULT NULL,
  `motivo_permiso` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ci` (`ci`),
  UNIQUE KEY `correo` (`correo`)
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `especialista`
--

LOCK TABLES `especialista` WRITE;
/*!40000 ALTER TABLE `especialista` DISABLE KEYS */;
INSERT INTO `especialista` VALUES (32,'30925784','Jonas Ruíz','Tecnico','Desarrollo','jonasruizdavidcaceres@gmail.com',24,'Activo','$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q','Activo',NULL,''),(38,'15403323','Oriana Rangel','Jefe','Coordinadora','oriana1540@gmail.com',0,'Activo','$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q','Disponible',NULL,NULL),(39,'6122349','Carolina Martínez','Tecnico','Analista',NULL,0,'Activo','$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q','Activo',NULL,'Activa'),(40,'30978278','Wendy Perez','Tecnico','Soporte Técnico','perezmoralesw169@gmail.com',5,'Activo','$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q','Disponible',NULL,NULL),(42,'6369186','Luis Ramirez','Jefe','Gerente','luis.ramirez63@gmail.com',0,'Activo','$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q','Disponible',NULL,NULL),(43,'27006716','Efrain Rosales','Tecnico','Soporte Técnico','efrainrosales27@gmail.com',5,'Activo','$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q','Activo',NULL,'Entrada'),(44,'14775820','Jorge Luis García','Tecnico','Infraestructura','ing.jorge.luis.garcia.m@gmail.com',8,'Activo','$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q','Activo',NULL,'Activa'),(45,'12756655','Reinaldo Blanco','Tecnico','Soporte Técnico','djandres756@hotmail.com',0,'Vacaciones','$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q','Vacaciones','08:51:09','vacaciones'),(48,'5598152','Oswaldo Martinez','Tecnico','Impresoras y Toner','osgeralgrec@hotmail.com',8,'Activo','$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q','Activo',NULL,'Hora de Entrada'),(49,'5610415','Benjamin Acevedo','Tecnico','Analista Funcional','bgag0604@gmail.com',5,'Activo','$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q','Activo',NULL,'Activo'),(50,'24981558','Lira Luis Carlos','Tecnico','Infraestructura','lclp13@gmail.com',0,'Activo','$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q','Inactivo',NULL,NULL);
/*!40000 ALTER TABLE `especialista` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `estatus`
--

DROP TABLE IF EXISTS `estatus`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `estatus` (
  `id` int NOT NULL AUTO_INCREMENT,
  `estatus` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `estatus`
--

LOCK TABLES `estatus` WRITE;
/*!40000 ALTER TABLE `estatus` DISABLE KEYS */;
INSERT INTO `estatus` VALUES (1,'Asignado'),(2,'En Proceso'),(3,'Pendiente'),(4,'Cerrado'),(5,'Por Asignar');
/*!40000 ALTER TABLE `estatus` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `marca`
--

DROP TABLE IF EXISTS `marca`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `marca` (
  `id` int NOT NULL AUTO_INCREMENT,
  `marca` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1215 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `marca`
--

LOCK TABLES `marca` WRITE;
/*!40000 ALTER TABLE `marca` DISABLE KEYS */;
INSERT INTO `marca` VALUES (1,'Lenovo'),(2,'HP'),(3,'Sentey'),(4,'Dell'),(5,'Samsung'),(6,'Benq'),(8,'VIT'),(9,'Compaq'),(10,'AON'),(11,'grandstream'),(1147,'HP'),(1148,'HP'),(1149,'HP'),(1150,'HP'),(1151,'HP'),(1152,'Dell'),(1153,'Dell'),(1154,'HP'),(1155,'Dell'),(1156,'HP'),(1157,'HP'),(1158,'HP'),(1159,'HP'),(1160,'HP'),(1161,'HP'),(1162,'HP'),(1163,'HP'),(1164,'HP'),(1165,'HP'),(1166,'HP'),(1167,'HP'),(1168,'HP'),(1169,'HP'),(1170,'Dell'),(1171,'HP'),(1172,'HP'),(1173,'HP'),(1174,'HP'),(1175,'VIT'),(1176,'HP'),(1177,'HP'),(1178,'HP'),(1179,'Dell'),(1180,'HP'),(1181,'HP'),(1182,'HP'),(1183,'Dell'),(1184,'HP'),(1185,'HP'),(1186,'HP'),(1187,'HP'),(1188,'HP'),(1189,'Dell'),(1190,'Dell'),(1191,'AON'),(1192,'Dell'),(1193,'Dell'),(1194,'Dell'),(1195,'Seguridad'),(1196,'Contabilidad'),(1197,'Tesorería y Banco'),(1198,'Nómina y Personal'),(1199,'Presupuesto'),(1200,'Viáticos'),(1201,'Cisco'),(1202,'Netgear'),(1203,'Microsoft'),(1204,'IBM'),(1205,'Oracle'),(1206,'Canon'),(1207,'Epson'),(1208,'Brother'),(1209,'Lexmark'),(1210,'Sharp'),(1211,'Ricoh'),(1212,'Kyocera'),(1213,'Xerox'),(1214,'Konica Minolta');
/*!40000 ALTER TABLE `marca` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mnotificacion`
--

DROP TABLE IF EXISTS `mnotificacion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `mnotificacion` (
  `id` int NOT NULL AUTO_INCREMENT,
  `mnotificacion` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mnotificacion`
--

LOCK TABLES `mnotificacion` WRITE;
/*!40000 ALTER TABLE `mnotificacion` DISABLE KEYS */;
INSERT INTO `mnotificacion` VALUES (1,'Portal'),(2,'Telefonica'),(3,'Personal');
/*!40000 ALTER TABLE `mnotificacion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary view structure for view `reporte_final_fondas`
--

DROP TABLE IF EXISTS `reporte_final_fondas`;
/*!50001 DROP VIEW IF EXISTS `reporte_final_fondas`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `reporte_final_fondas` AS SELECT 
 1 AS `Ticket #`,
 1 AS `Solicitante`,
 1 AS `Detalle de la Falla`,
 1 AS `Técnico Asignado`,
 1 AS `Estatus Actual`,
 1 AS `Fecha de Reporte`*/;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `solicitante`
--

DROP TABLE IF EXISTS `solicitante`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `solicitante` (
  `ci` int DEFAULT NULL,
  `nombre` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `ubicacion` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `extension` int DEFAULT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  UNIQUE KEY `ci` (`ci`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `solicitante`
--

LOCK TABLES `solicitante` WRITE;
/*!40000 ALTER TABLE `solicitante` DISABLE KEYS */;
INSERT INTO `solicitante` VALUES (6122349,'CAROLINA MARTINEZ','Tecnologia de la Información',5006,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(6342876,'Mercedes','Gestión Humana',3004,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(14407683,'ROSA CABRERA','Gestión Humana',3004,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(12071871,'Maria Alexandra Figueroa','Gestión Humana',3001,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(3987043,'Sol Gonzales Picher','Gestión Administrativa',2101,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(6441036,'juan iteriago','Atención Ciudadana',301,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(6952839,'Calixta Guzman','Consultoria Juridica',1309,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(10806430,'Nereida Medina','Consultoria Juridica',1310,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(13872838,'Fabiola Martinez','Gerencia General',1004,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(26272738,'Gabriel','Tecnologia de la Información',5022,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(30712185,'Barbara gonzalez','Gerencia de Intercambio y Distribución',1501,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(13609390,'Flor teran','Gerencia de Intercambio y Distribución',1508,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(14875693,'Isabel Perez','Gestión Administrativa',2000,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(14991848,'Monica Arteaga','Seguridad y Resguardo Institucional',2,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(11559356,'yuruan ortega','Sala Situacional',1918,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(17935619,'Andreina Bravo','Gerencia General',1014,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(16575711,'MARTHA BERBESI','Gestión Administrativa',2002,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(6233808,'Nora Peña','Gestión Administrativa',2004,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(24703197,'Roberto Contreras','Gestión Comunicacional',2004,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(6907067,'Antonio Carmona','Servicios Generales (Coordinación)',2004,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(30098363,'GABRIEL SANGUINO','Gerencia de Intercambio y Distribución',1501,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(16374922,'Sandra Cortez','Gerencia de Cobranzas',1710,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(11668160,'KLARELIS LUGO','Gerencia de Cobranzas',1707,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(1444317,'LIGNEY CARRERO','Gerencia de Cobranzas',1712,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(14444317,'LIGNEY CARRERO','Gerencia de Cobranzas',1712,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(11639791,'ZELIM AVENDAÑO','Despacho de la Presidencia',1004,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(13125729,'Eduardo Hernandez','Gestión Administrativa',2202,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(29533521,'dalianny para','Gestión Administrativa',2202,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(11939571,'Maritza Rondón','Gestión Administrativa',2202,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(15505553,'ANGELICA MARQUINA','Gestión Administrativa',2202,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(14835293,'ANGELA','Gerencia de Cobranzas',1706,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(14018365,'TATIANA ACOSTA ','Gestión Administrativa',2202,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(15821819,'TAYURISETH CARRASQUEL','Gestión Administrativa',2202,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(6890819,'miguel romero','Gestión Administrativa',2202,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(19464565,'ERIKA ESCOBAR','Despacho de la Presidencia',1010,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(25444127,'aILY','Seguridad y Resguardo Institucional',1201,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(13580142,'CAROLINA PEREZ','Seguridad y Resguardo Institucional',1202,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(15820338,'JULIANYS GONZALEZ','Gestión Administrativa',2021,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(13190066,'vanessa marcano','Gerencia de Desarrollo Agrario',500,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(19220359,'Vanessa','Gerencia de Cobranzas',1004,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(17851562,'piñero carmen','Gerencia de Desarrollo Agrario',501,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(18814057,'Eymi Prieto','Gerencia de Producción',431,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(10485126,'Carmen','Gestión Humana',3006,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(6374931,'aureliano parra','Gerencia de Desarrollo Agrario',501,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(18197762,'JHONNY','Planificación y Presupuesto',3105,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(11920681,'Yamilet lopez','Planificación y Presupuesto',3104,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(14015324,'veronica','Gestión Humana',3003,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(13088609,'Sikiu','Tecnologia de la Información',5001,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(20518960,'YORLEY BERBRCI','Gerencia de Intercambio y Distribución',1509,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(18913798,'Harold Melo','Gestión Comunicacional',1102,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(17356761,'MARILENDY YUSTIS','Gerencia General',1004,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(81602501,'karen Arrindell','Planificación y Presupuesto',3100,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(14274309,'Melania ','Gestión Administrativa',2102,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(5517073,'haydde Nodas','Gestión Comunicacional',1103,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(9690259,'MIRIAM BERRIOS','Gestión Administrativa',2003,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(6244171,'Marlene machado','Gestión Administrativa',2100,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(15725215,'NOEMI DEL CARMEN','Gestión Administrativa',2101,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(19562960,'Alejandra Missirlian','Gerencia de Financiamiento',1809,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(30115868,'Abraham Duran','Gerencia de Financiamiento',1810,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(11237229,'MIGDALIA NACARI NARVAEZ MALDONADO','Consultoria Juridica',1305,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(22770326,'Betzabeth','Seguridad y Resguardo Institucional',1200,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(18597533,'ELWIN ROMERO','Gerencia de Producción',400,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(30356694,'Andreina Lopez','Gerencia de Financiamiento',1811,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(14014675,'Betsy Flores','Gerencia de Financiamiento',1806,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(10723862,'Elvis Veliz','Gerencia de Financiamiento',1806,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(6639188,'Marlene Guillen','Gestión Humana',1302,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(6693188,' Marlene Guillen','Gestión Humana',255,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(18911404,'ALEXANDRA ROJAS ','Gestión Humana',3005,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(9959830,'Iris Yanes','Consultoria Juridica',1305,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(13872822,'dayana martinez','Gerencia de Financiamiento',1803,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(18739171,'MAGLIS MORA','Despacho de la Presidencia',1002,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(16570242,'Desire Campos','Gerencia de Intercambio y Distribución',1504,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(17255833,'ANGEL MORA','Gerencia de Producción',431,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(16554234,'FRANCIS','Gestión Humana',3004,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(27309219,'Deylig Acost','Gestión Administrativa',2100,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(29951964,'Ezequiel','Gerencia de Financiamiento',1803,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(17514880,'aryelin yanez','Gestión Humana',3003,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(13872823,'CARLA MARTINEZ','Planificación y Presupuesto',3102,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(13533870,'MARIA UROSA','Gestión Administrativa',251,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(20870774,'KEVIN SALAS','Gestión Humana',3004,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(11939852,'Trina Zamora','Gestión Humana',255,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(15573928,'Yosaida Avendano','Seguridad y Resguardo Institucional',1,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(20870776,'Kevin Salas','Servicios Generales (Coordinación)',3005,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(16030125,'Desiree Ovalles','Planificación y Presupuesto',3102,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(30700103,'Luisana Rojas','Tecnologia de la Información',5001,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(13472677,'Roxy González','Planificación y Presupuesto',3103,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(18041094,'Astrid Molina','Gestión Comunicacional',1102,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(6452169,'joel andrade','Gestión Administrativa',200,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(10694248,'TANIA','Atención Ciudadana',302,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(13247460,'Yelitza Fuentes','Atención Ciudadana',300,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(15166721,'yesenia lopez','Auditoria Interna',4301,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(24656773,'YALEXIS BASTIDAS','Gestión Humana',3005,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(16600358,'EDYMAR GOMES','Gestión Humana',3005,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(9096067,'Pedro Casique','Gerencia de Producción',400,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(19509630,'Maikerlyn Ortiz','Gerencia de Financiamiento',1806,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(14472347,'Lesbia Hidalgo','Gestión Humana',3002,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(31248837,'EMMA HERNANDEZ','Gerencia General',3006,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(18059112,'Eukarys Torres','Gestión Humana',255,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(7997780,'Juan Carlos Graterol','Gerencia General',1012,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(13086556,'Elena Rojas','Planificación y Presupuesto',3101,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(17387658,'Andrea D\'Pablo','Gerencia General',1004,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(7951313,'NANCY MANAURE','Planificación y Presupuesto',3001,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(27427765,'Alexander Rivero','Planificación y Presupuesto',3101,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(11993254,'César Ovejero','Gerencia de Financiamiento',1800,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(20871853,'yessy torres','Consultoria Juridica',1309,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(12168288,'Hector','Consultoria Juridica',1309,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(17168237,'Mirian Ramirez','Gerencia de Producción',400,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(17230887,'Yelitza Camacho','Gestión Humana',3003,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(17610786,'Katiuska Blandin','Gestión Administrativa',2005,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(9657404,'Anais Morales','Gestión Comunicacional',1100,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(12419006,'jhonny gonzalez','Gerencia de Producción',455,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(13716854,'Joseph Rodriguez','Servicios Generales (Coordinación)',251,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(24214897,'MARIA ACOSTA','Seguridad y Resguardo Institucional',1201,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(11923172,'Owe MILANO','Gerencia de Intercambio y Distribución',1500,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(6925817,'Carolina Rojas','Gestión Humana',5022,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(10381782,'Francisco Tovar','Seguridad y Resguardo Institucional',1205,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(11554167,'SULEIKA PEREZ','Gestión Humana',2040,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(6729789,'Jose balza','Auditoria Interna',4301,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(11676392,'Daylis Castilla','Auditoria Interna',4301,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(10471442,'Mary Carmen Nodas','Gestión Humana',3006,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(31090029,'keyderly viera','Gestión Administrativa',2202,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(17100826,'daniel flores','Gerencia de Producción',452,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(4579442,'Pedro Nieves','Gerencia de Intercambio y Distribución',1501,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(12235294,'Pablo Araque','Servicios Generales (Coordinación)',251,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(20561323,'Maria zafra','Consultoria Juridica',1304,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(12756655,'Reinaldo Blanco','Tecnologia de la Información',5022,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(22015330,'Rosangela Perez','Tecnologia de la Información',5022,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(18367663,'keila alejos','Gestión Administrativa',2002,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(27474935,'Marbelys Avilez','Consultoria Juridica',1309,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(7282678,'CARLOS NIEVES ','Gerencia de Producción',437,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(13043353,'Liliana Gonzalez','Gestión Administrativa',2101,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(14528054,'judith muñoz','Gestión Humana',3005,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(19659297,'kimberlin','Atención Ciudadana',305,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(30925784,'Jonas Ruíz','Técnologia de la Información',NULL,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(27006716,'Efrain Rosales','Tecnología de la Información',NULL,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(5598152,'Oswaldo Martínez','Tecnología de la Información',NULL,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(6369186,'Luis Ramirez','Tecnología de la Información',NULL,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(15403323,'Oriana Rangel','Tecnología de la Información',NULL,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q'),(5610415,'Benjamin Acevedo','Tecnología de la Información',5000,'$2y$10$7C2Na4tH8gwhkpgV8bHQDO7p0APpgFN5vqYZMTNcaLarmkPMxhN3q');
/*!40000 ALTER TABLE `solicitante` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `solicitud`
--

DROP TABLE IF EXISTS `solicitud`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `solicitud` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ci` int DEFAULT NULL,
  `area_problema` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tsolicitud` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `marca_id` int DEFAULT NULL,
  `mnotificacion` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `descripcion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `estatus` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `fechainicial` datetime DEFAULT NULL,
  `fechafinal` datetime DEFAULT NULL,
  `especialista` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `especialista_id` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `solicitud`
--

LOCK TABLES `solicitud` WRITE;
/*!40000 ALTER TABLE `solicitud` DISABLE KEYS */;
INSERT INTO `solicitud` VALUES (2,31127633,NULL,'5',4,NULL,'Verificar la Laptop que no enciende | SOLUCIÓN: Solucionado','CERRADO','2026-05-26 15:49:54','2026-05-26 10:30:15',NULL,40),(3,31127633,NULL,'5',4,NULL,'Verificar la Laptop que no enciende | SOLUCIÓN: solucionado','CERRADO','2026-05-26 15:49:55','2026-05-26 10:30:29',NULL,43),(4,14407683,NULL,'9',4,NULL,'Problema con el Router | SOLUCIÓN: solucionado','CERRADO','2026-05-26 15:52:06','2026-05-26 10:30:51',NULL,43),(5,30925784,'Infraestructura','32',4,NULL,'Problemas de Internet | SOLUCIÓN: Ya solucionado la falla de internet','CERRADO','2026-05-26 16:21:27','2026-05-26 10:29:45',NULL,44),(6,30925784,'SIGA','35',4,NULL,'Problemas en el sistema | SOLUCIÓN: Solucionado | SOLUCIÓN: Solucionado','CERRADO','2026-05-26 16:21:59','2026-05-26 10:31:14',NULL,49),(7,30925784,'Impresoras y Toner','4',6,NULL,'Recargar Tonel | SOLUCIÓN: Tonel Recargado','CERRADO','2026-05-26 16:22:19','2026-05-26 10:23:35',NULL,48),(8,30925784,'Soporte','2',4,NULL,'No enciende el monitor | SOLUCIÓN: Solucionado | SOLUCIÓN: Solucionado','CERRADO','2026-05-26 16:22:43','2026-05-26 10:23:17',NULL,47),(9,30925784,'SIGA','35',4,NULL,'Problemas | SOLUCIÓN: solucionado','CERRADO','2026-05-26 16:25:19','2026-05-26 10:26:07',NULL,49),(10,30925784,'SIGA','35',4,NULL,'Problemas | SOLUCIÓN: listo | SOLUCIÓN: listo','CERRADO','2026-05-26 16:25:19','2026-05-26 10:26:30',NULL,49),(11,14407683,'Soporte','2',4,NULL,'El Monitor no enciende | SOLUCIÓN: Solucionado','CERRADO','2026-05-26 16:27:35','2026-05-26 10:29:13',NULL,47),(12,14407683,'Infraestructura','9',4,NULL,'Problemas con el Router | SOLUCIÓN: Solucionado','CERRADO','2026-05-26 16:38:51','2026-05-26 10:40:07',NULL,34),(13,14407683,'Soporte','5',9,NULL,'No enciende la pc | SOLUCIÓN: Listo','CERRADO','2026-05-26 16:56:11','2026-05-26 15:08:09',NULL,40),(14,14407683,'Infraestructura','9',4,NULL,'Problemas de internet | SOLUCIÓN: Listo | SOLUCIÓN: Listo','CERRADO','2026-05-26 16:56:33','2026-05-26 15:08:25',NULL,32),(15,14407683,'Impresoras y Toner','4',10,NULL,'La hoja salió en blanco se debe recargar en tonel | SOLUCIÓN: Listo','CERRADO','2026-05-26 17:23:13','2026-05-26 15:07:50',NULL,48),(16,14407683,'Impresoras y Toner','4',10,NULL,'La hoja salió en blanco se debe recargar en tonel | SOLUCIÓN: Listo','CERRADO','2026-05-26 17:23:13','2026-05-26 15:07:58',NULL,48),(17,14407683,'Soporte','33',4,NULL,'Problemas | SOLUCIÓN: Listo','CERRADO','2026-05-26 17:25:47','2026-05-26 15:07:42',NULL,43),(18,14407683,'Desarrollo','36',6,NULL,'Problemas de sotfware | SOLUCIÓN: Listo','CERRADO','2026-05-26 17:30:28','2026-05-26 15:07:35',NULL,32),(19,14407683,'Desarrollo','36',6,NULL,'Problemas de sotfware | SOLUCIÓN: Listo','CERRADO','2026-05-26 17:30:28','2026-05-26 15:07:26',NULL,32),(20,14407683,'Infraestructura','32',9,NULL,'Problema de la red | SOLUCIÓN: Listo','CERRADO','2026-05-26 17:33:14','2026-05-26 15:07:17',NULL,32),(21,14407683,'Soporte','5',4,NULL,'Problemas | SOLUCIÓN: Listo','CERRADO','2026-05-26 17:37:28','2026-05-26 15:07:08',NULL,34),(22,14407683,'Soporte','2',9,NULL,'No enciende el monitor | SOLUCIÓN: Listo','CERRADO','2026-05-26 18:52:02','2026-05-26 15:06:58',NULL,40),(23,14407683,'Soporte','5',4,NULL,'La pantalla se ve negra | SOLUCIÓN: Listo','CERRADO','2026-05-26 21:39:29','2026-06-02 14:20:13',NULL,40),(24,14407683,'Infraestructura','9',4,NULL,'Tiene un ruido estraño | SOLUCIÓN: solucionado','CERRADO','2026-05-26 21:45:12','2026-05-27 09:56:57',NULL,32),(25,14407683,'Infraestructura','9',4,NULL,'Tiene un ruido estraño | SOLUCIÓN: Listo','CERRADO','2026-05-26 21:45:13','2026-06-02 14:20:35',NULL,48),(26,14407683,'Soporte','5',4,NULL,'Problemas con un archivo de la Pc que no abre  | SOLUCIÓN: Listo','CERRADO','2026-05-27 15:33:14','2026-06-02 14:20:48',NULL,40),(27,14407683,'Soporte','5',4,NULL,'Problemas con un archivo de la Pc que no abre ','EN PROCESO','2026-05-27 15:33:14',NULL,NULL,32),(28,14407683,'Impresoras y Toner','4',6,NULL,'Se necesita recargar el Tonel de la Impresora','EN PROCESO','2026-05-27 15:34:03',NULL,NULL,32),(29,14407683,'SIGA','35',9,NULL,'Error con el sistema | SOLUCIÓN: Listo','CERRADO','2026-05-27 15:50:38','2026-06-02 14:20:26',NULL,43),(30,14407683,'Impresoras y Toner','4',9,NULL,'Recargar Tonel','EN PROCESO','2026-05-27 15:51:59',NULL,NULL,32),(31,14407683,'Infraestructura','32',4,NULL,'Problema en el sistema | SOLUCIÓN: Listo','CERRADO','2026-05-27 15:58:54','2026-06-02 14:18:00',NULL,32),(32,14407683,'Desarrollo','36',4,NULL,'Necesito un software nuevo  | SOLUCIÓN: Lito','CERRADO','2026-05-27 16:02:22','2026-06-02 14:17:46',NULL,32),(33,14407683,'Soporte','5',4,NULL,'Pruebas | SOLUCIÓN: Listo','CERRADO','2026-05-27 17:06:26','2026-06-02 14:17:29',NULL,32),(34,14407683,'Impresoras y Toner','4',4,NULL,'Recarga de Tonel | SOLUCIÓN: listo','CERRADO','2026-05-27 17:09:59','2026-06-02 14:17:13',NULL,32),(35,14407683,'Desarrollo','5',4,NULL,'Prueba | SOLUCIÓN: listo','CERRADO','2026-05-27 17:13:55','2026-06-02 14:17:00',NULL,32),(36,14407683,'SIGA','35',4,NULL,'Prueba | SOLUCIÓN: Listo','CERRADO','2026-05-27 17:14:31','2026-06-02 14:20:59',NULL,49),(37,14407683,'Impresoras y Toner','4',4,NULL,'Prueba 3','ABIERTO','2026-05-27 18:08:11',NULL,NULL,48),(38,14407683,'Soporte','2',4,NULL,'Prueba 4','ABIERTO','2026-05-27 18:11:22',NULL,NULL,43),(39,14407683,'Soporte','8',1188,NULL,'En Regulador tiene un ruido extraño | SOLUCIÓN: Listo','CERRADO','2026-06-02 17:38:49','2026-06-02 14:19:14',NULL,47),(40,14407683,'Impresoras y Toner','61',1194,NULL,'Recarga de Tonel | SOLUCIÓN: Listo','CERRADO','2026-06-02 17:40:10','2026-06-02 14:19:41',NULL,49),(41,14407683,'Infraestructura','32',4,NULL,'Problemas de internet | SOLUCIÓN: Listo','CERRADO','2026-06-02 17:48:11','2026-06-02 14:19:52',NULL,44),(42,14407683,'Infraestructura','32',4,NULL,'Problemas de internet | SOLUCIÓN: Listo','CERRADO','2026-06-02 17:48:11','2026-06-02 14:18:47',NULL,40),(43,14407683,'SIGA','42',1195,NULL,'Prueba 1 | SOLUCIÓN: Listo','CERRADO','2026-06-02 17:50:00','2026-06-02 14:19:27',NULL,47),(44,14407683,'Infraestructura','32',4,NULL,'Problemas de internet | SOLUCIÓN: Listo','CERRADO','2026-06-02 17:57:05','2026-06-02 14:20:03',NULL,44),(45,14407683,'Soporte','3',1191,NULL,'No suena el teléfono | SOLUCIÓN: Listo','CERRADO','2026-06-02 18:00:52','2026-06-02 14:18:34',NULL,40),(46,14407683,'Soporte','3',1191,NULL,'No suena el teléfono | SOLUCIÓN: Listo','CERRADO','2026-06-02 18:00:52','2026-06-02 14:18:21',NULL,34),(47,14407683,'Soporte','6',1,NULL,'Prueba 2 | SOLUCIÓN: Listo','CERRADO','2026-06-02 18:02:07','2026-06-02 14:18:13',NULL,34),(48,14407683,'Soporte','2',1,NULL,'Prueba 3 | SOLUCIÓN: Listo','CERRADO','2026-06-02 12:07:06','2026-06-02 14:19:00',NULL,43),(49,14407683,'Soporte','35',1201,NULL,'Prueba','ABIERTO','2026-06-02 14:21:41',NULL,NULL,40),(50,14407683,'Soporte','1',1194,NULL,'Prueba 1','ABIERTO','2026-06-09 13:09:52',NULL,NULL,34);
/*!40000 ALTER TABLE `solicitud` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tipo`
--

DROP TABLE IF EXISTS `tipo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tipo` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tipo` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=66 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tipo`
--

LOCK TABLES `tipo` WRITE;
/*!40000 ALTER TABLE `tipo` DISABLE KEYS */;
INSERT INTO `tipo` VALUES (1,'CPU'),(2,'Monitor'),(3,'Telefono'),(4,'Impresora'),(5,'Laptop'),(6,'Mause'),(7,'Teclado'),(8,'Regulador'),(9,'Router'),(10,'Escáner'),(11,'Modem'),(29,'UPS / Protector de Voltaje'),(30,'Cámara Web'),(31,'Punto de Red / Jack'),(32,'Cable de Red (Patch Cord)'),(33,'Switch'),(34,'Teléfono IP / Analógico'),(35,'Sistema Operativo'),(36,'Software Administrativo'),(37,'Correo Electrónico'),(38,'Ofimática'),(39,'Instalación / Mudanza'),(40,'Mantenimiento Preventivo'),(41,'CCTV / Cámaras'),(42,'Seguridad'),(43,'Contabilidad'),(44,'Tesorería y Banco'),(45,'Nómina y Personal'),(46,'Presupuesto'),(47,'Viáticos'),(48,'Servidor'),(49,'Firewall'),(50,'NAS'),(51,'PC'),(52,'Estación'),(53,'Bases de Datos'),(54,'IDE / Desarrollo'),(55,'Aplicación Web'),(56,'Aplicación Móvil'),(57,'Control de Versiones'),(58,'Integración Continua'),(59,'Multifuncional'),(60,'Plotter'),(61,'Tóner'),(62,'Cartucho'),(63,'Mantenimiento de Impresora'),(64,'Reparación de Impresora'),(65,'Servicio de Impresora');
/*!40000 ALTER TABLE `tipo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tipo_bien`
--

DROP TABLE IF EXISTS `tipo_bien`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tipo_bien` (
  `id_tipo_bien` int NOT NULL AUTO_INCREMENT,
  `nombre_tipo_bien` varchar(150) NOT NULL,
  PRIMARY KEY (`id_tipo_bien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tipo_bien`
--

LOCK TABLES `tipo_bien` WRITE;
/*!40000 ALTER TABLE `tipo_bien` DISABLE KEYS */;
/*!40000 ALTER TABLE `tipo_bien` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transact`
--

DROP TABLE IF EXISTS `transact`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transact` (
  `SolId` int DEFAULT NULL,
  `EqId` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transact`
--

LOCK TABLES `transact` WRITE;
/*!40000 ALTER TABLE `transact` DISABLE KEYS */;
INSERT INTO `transact` VALUES (231,1),(231,1);
/*!40000 ALTER TABLE `transact` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tsolicitud`
--

DROP TABLE IF EXISTS `tsolicitud`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tsolicitud` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tsolicitud` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tsolicitud`
--

LOCK TABLES `tsolicitud` WRITE;
/*!40000 ALTER TABLE `tsolicitud` DISABLE KEYS */;
INSERT INTO `tsolicitud` VALUES (1,'consulta'),(2,'requerimiento'),(3,'falla');
/*!40000 ALTER TABLE `tsolicitud` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ubicacion`
--

DROP TABLE IF EXISTS `ubicacion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ubicacion` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ubicacion` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ubicacion`
--

LOCK TABLES `ubicacion` WRITE;
/*!40000 ALTER TABLE `ubicacion` DISABLE KEYS */;
INSERT INTO `ubicacion` VALUES (1,'Sala Situacional'),(2,'Seguridad y Resguardo Institucional'),(3,'Despacho de la Presidencia'),(4,'Consultoria Juridica'),(5,'Auditoria Interna'),(6,'Atención Ciudadana'),(7,'Gestión Comunicacional'),(8,'Planificación y Presupuesto'),(9,'Gestión Humana'),(10,'Gestión Administrativa'),(11,'Tecnologia de la Información'),(12,'Gerencia General'),(13,'Gerencia de Financiamiento'),(14,'Gerencia de Producción'),(15,'Gerencia de Desarrollo Agrario'),(16,'Gerencia de Cobranzas'),(17,'Gerencia de Intercambio y Distribución'),(18,'Servicios Generales (Coordinación)');
/*!40000 ALTER TABLE `ubicacion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary view structure for view `vista_carga_tecnicos`
--

DROP TABLE IF EXISTS `vista_carga_tecnicos`;
/*!50001 DROP VIEW IF EXISTS `vista_carga_tecnicos`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `vista_carga_tecnicos` AS SELECT 
 1 AS `Nombre_Tecnico`,
 1 AS `Casos_Pendientes`,
 1 AS `Estado_Operativo`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `vista_monitoreo_tecnico`
--

DROP TABLE IF EXISTS `vista_monitoreo_tecnico`;
/*!50001 DROP VIEW IF EXISTS `vista_monitoreo_tecnico`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `vista_monitoreo_tecnico` AS SELECT 
 1 AS `Nro_Ticket`,
 1 AS `Nombre_Solicitante`,
 1 AS `Departamento`,
 1 AS `Tecnico_Asignado`,
 1 AS `Requerimiento`,
 1 AS `Estatus_Actual`,
 1 AS `Fecha_Inicio`,
 1 AS `Semaforo`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `vista_prioridades_pendientes`
--

DROP TABLE IF EXISTS `vista_prioridades_pendientes`;
/*!50001 DROP VIEW IF EXISTS `vista_prioridades_pendientes`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `vista_prioridades_pendientes` AS SELECT 
 1 AS `Prioridad`,
 1 AS `Cantidad`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `vista_resumen_estatus`
--

DROP TABLE IF EXISTS `vista_resumen_estatus`;
/*!50001 DROP VIEW IF EXISTS `vista_resumen_estatus`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `vista_resumen_estatus` AS SELECT 
 1 AS `Estado_Actual`,
 1 AS `Cantidad_Tickets`,
 1 AS `Porcentaje_Total`*/;
SET character_set_client = @saved_cs_client;

--
-- Final view structure for view `reporte_final_fondas`
--

/*!50001 DROP VIEW IF EXISTS `reporte_final_fondas`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `reporte_final_fondas` AS select `s`.`id` AS `Ticket #`,`sol`.`nombre` AS `Solicitante`,`s`.`descripcion` AS `Detalle de la Falla`,`s`.`especialista` AS `Técnico Asignado`,(case when (`s`.`estatus` = 'Abierto') then '🔴 Pendiente' when (`s`.`estatus` = 'En Proceso') then '🟡 En Curso' when (`s`.`estatus` = 'Cerrado') then '🟢 Finalizado' else '⚪ Sin Estado' end) AS `Estatus Actual`,`s`.`fechainicial` AS `Fecha de Reporte` from (`solicitud` `s` left join `solicitante` `sol` on((`s`.`ci` = `sol`.`ci`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `vista_carga_tecnicos`
--

/*!50001 DROP VIEW IF EXISTS `vista_carga_tecnicos`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `vista_carga_tecnicos` AS select `especialista`.`especialista` AS `Nombre_Tecnico`,`especialista`.`tickets_activos` AS `Casos_Pendientes`,(case when (`especialista`.`tickets_activos` = 0) then 'Disponible' when (`especialista`.`tickets_activos` between 1 and 3) then 'Carga Moderada' else 'Saturado' end) AS `Estado_Operativo` from `especialista` where (`especialista`.`rol` = 'Tecnico') */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `vista_monitoreo_tecnico`
--

/*!50001 DROP VIEW IF EXISTS `vista_monitoreo_tecnico`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `vista_monitoreo_tecnico` AS select `s`.`id` AS `Nro_Ticket`,`sol`.`nombre` AS `Nombre_Solicitante`,`sol`.`ubicacion` AS `Departamento`,`e`.`especialista` AS `Tecnico_Asignado`,`s`.`descripcion` AS `Requerimiento`,`s`.`estatus` AS `Estatus_Actual`,`s`.`fechainicial` AS `Fecha_Inicio`,(case when ((to_days(now()) - to_days(`s`.`fechainicial`)) <= 2) then 'Verde (Al dia)' when ((to_days(now()) - to_days(`s`.`fechainicial`)) between 3 and 5) then 'Amarillo (Pendiente)' else 'Rojo (Urgente)' end) AS `Semaforo` from ((`solicitud` `s` left join `solicitante` `sol` on((`s`.`ci` = `sol`.`ci`))) left join `especialista` `e` on((`s`.`especialista_id` = `e`.`id`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `vista_prioridades_pendientes`
--

/*!50001 DROP VIEW IF EXISTS `vista_prioridades_pendientes`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `vista_prioridades_pendientes` AS select `t`.`tipo` AS `Prioridad`,count(`s`.`id`) AS `Cantidad` from (`solicitud` `s` join `tipo` `t` on((`s`.`tsolicitud` = `t`.`id`))) where (`s`.`estatus` <> 'Finalizado') group by `t`.`tipo` order by `Cantidad` desc */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `vista_resumen_estatus`
--

/*!50001 DROP VIEW IF EXISTS `vista_resumen_estatus`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `vista_resumen_estatus` AS select `solicitud`.`estatus` AS `Estado_Actual`,count(0) AS `Cantidad_Tickets`,round(((count(0) * 100) / (select count(0) from `solicitud`)),2) AS `Porcentaje_Total` from `solicitud` group by `solicitud`.`estatus` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
SET @@SESSION.SQL_LOG_BIN = @MYSQLDUMP_TEMP_LOG_BIN;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-06-17 13:39:23
