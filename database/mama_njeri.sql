-- Mama Njeri's Kitchen Database Schema

CREATE DATABASE IF NOT EXISTS mama_njeri_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE mama_njeri_db;

CREATE TABLE IF NOT EXISTS reservations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  reservation_date DATE NOT NULL,
  guests TINYINT UNSIGNED NOT NULL,
  preferred_meal VARCHAR(80) DEFAULT NULL,
  special_requests TEXT DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_reservation_date (reservation_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
