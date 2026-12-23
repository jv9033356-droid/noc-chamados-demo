SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS noc_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE noc_demo;

-- Versão reduzida das tabelas do GLPI, só com as colunas usadas no painel.
CREATE TABLE glpi_entities (id INT PRIMARY KEY, name VARCHAR(255), completename TEXT);
CREATE TABLE glpi_locations (id INT PRIMARY KEY, name VARCHAR(255));
CREATE TABLE glpi_users (id INT PRIMARY KEY, name VARCHAR(255), locations_id INT);
CREATE TABLE glpi_tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    entities_id INT NOT NULL,
    name VARCHAR(255),
    content TEXT,
    date DATETIME,
    status INT NOT NULL DEFAULT 1,
    priority INT NOT NULL DEFAULT 3,
    is_deleted TINYINT NOT NULL DEFAULT 0
);
CREATE TABLE glpi_tickets_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tickets_id INT NOT NULL,
    users_id INT NOT NULL,
    type INT NOT NULL DEFAULT 1
);
