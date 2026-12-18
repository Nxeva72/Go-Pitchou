-- Colonnes du formulaire d'inscription (prénom, nom, ville, profil) ajoutées à la table utilisateurs.
-- À lancer après go_pitchou_complet.sql. On peut le relancer sans risque (IF NOT EXISTS).

SET NAMES utf8mb4;
USE go_pitchou_demo;

ALTER TABLE utilisateurs
    ADD COLUMN IF NOT EXISTS prenom VARCHAR(50) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS nom VARCHAR(50) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS ville VARCHAR(80) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS profil ENUM('participant', 'organisateur', 'les-deux') NOT NULL DEFAULT 'participant',
    ADD COLUMN IF NOT EXISTS date_inscription DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;

-- Prénoms des comptes de test, pour que la page Mon compte les affiche
UPDATE utilisateurs SET prenom = 'Yegor', ville = 'Villeneuve-la-Garenne' WHERE nom_utilisateur = 'yegor' AND prenom = '';
UPDATE utilisateurs SET prenom = 'Lola', ville = 'Asnières-sur-Seine' WHERE nom_utilisateur = 'lola' AND prenom = '';
UPDATE utilisateurs SET prenom = 'Tristan', ville = 'Colombes' WHERE nom_utilisateur = 'tristan' AND prenom = '';
UPDATE utilisateurs SET prenom = 'Alex', ville = 'Gennevilliers' WHERE nom_utilisateur = 'alex' AND prenom = '';

-- Les organisateurs des activités de démo ont un profil d'organisateur (ils peuvent créer des activités)
UPDATE utilisateurs SET profil = 'les-deux' WHERE nom_utilisateur IN ('lola', 'tristan', 'alex', 'yegor');
