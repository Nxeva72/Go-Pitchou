-- Base locale de démonstration de Go Pitchou!
-- Lancer avec : sudo mysql < database/go_pitchou_demo.sql
-- Le mot de passe du compte pitchou_app n'est PAS dans ce fichier :
-- le créer à la main (voir README.md) et le garder dans la variable PITCHOU_DB_PASSWORD.

CREATE DATABASE IF NOT EXISTS go_pitchou_demo CHARACTER SET utf8mb4;
USE go_pitchou_demo;

CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom_utilisateur VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(254) NOT NULL UNIQUE,
    mot_de_passe_hash VARCHAR(255) NOT NULL
);

-- Compte de test : pitchou92 / DemoPitchou2026!
INSERT IGNORE INTO utilisateurs (nom_utilisateur, email, mot_de_passe_hash)
VALUES ('pitchou92', 'pitchou92@example.com', '$2y$10$W2P0y37rQexNNgaJiMDUmOBLQitdH2CmvdbsVaFvzJhCdXiIWEII.');
