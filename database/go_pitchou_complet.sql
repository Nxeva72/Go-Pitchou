-- Base complète de Go Pitchou! : toutes les tables de l'équipe + celles d'Avis et Carte.
-- ATTENTION : supprime puis recrée la base « go_pitchou_demo » (toutes les données sont perdues).
-- Lancer avec : sudo mysql < database/go_pitchou_complet.sql
-- Puis charger les données de test : sudo mysql < database/donnees_test.sql
-- Puis donner les droits au compte de l'application : sudo mysql < database/droits_pitchou_app.sql

DROP DATABASE IF EXISTS go_pitchou_demo;
CREATE DATABASE go_pitchou_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE go_pitchou_demo;

-- ======================================================================
-- 1. Table de connexion de l'équipe (la même que database/go_pitchou_demo.sql, plus la colonne « role »)
-- ======================================================================

CREATE TABLE utilisateurs (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  nom_utilisateur   VARCHAR(50)  NOT NULL UNIQUE,
  email             VARCHAR(254) NOT NULL UNIQUE,
  mot_de_passe_hash VARCHAR(255) NOT NULL,
  role              ENUM('membre','association','moderateur','administrateur') NOT NULL DEFAULT 'membre'
) ENGINE=InnoDB;

-- ======================================================================
-- 2. Tables de l'équipe utilisées par Avis et Carte
-- ======================================================================

CREATE TABLE categorie (
  id_categorie INT AUTO_INCREMENT PRIMARY KEY,
  nom          VARCHAR(40) NOT NULL UNIQUE,
  logo         VARCHAR(80)
) ENGINE=InnoDB;

CREATE TABLE activite (
  id_activite     INT AUTO_INCREMENT PRIMARY KEY,
  titre           VARCHAR(120) NOT NULL,
  description     TEXT,
  prix            DECIMAL(6,2) NOT NULL DEFAULT 0 CHECK (prix >= 0),
  date_debut      DATETIME NOT NULL,
  adresse         VARCHAR(160),
  ville           VARCHAR(80),
  latitude        DECIMAL(9,6),
  longitude       DECIMAL(9,6),
  nb_places_max   INT NOT NULL CHECK (nb_places_max > 0),
  est_publique    BOOLEAN NOT NULL DEFAULT TRUE,
  id_organisateur INT NOT NULL,
  id_categorie    INT NOT NULL,
  FOREIGN KEY (id_organisateur) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  FOREIGN KEY (id_categorie)    REFERENCES categorie(id_categorie)
) ENGINE=InnoDB;

CREATE TABLE inscription (
  id_inscription   INT AUTO_INCREMENT PRIMARY KEY,
  date_inscription DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_utilisateur   INT NOT NULL,
  id_activite      INT NOT NULL,
  UNIQUE (id_utilisateur, id_activite),
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id)       ON DELETE CASCADE,
  FOREIGN KEY (id_activite)    REFERENCES activite(id_activite)  ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE avis (
  id_avis        INT AUTO_INCREMENT PRIMARY KEY,
  note           TINYINT NOT NULL CHECK (note BETWEEN 1 AND 5),
  commentaire    TEXT,
  date_avis      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_utilisateur INT NOT NULL,
  id_activite    INT NOT NULL,
  UNIQUE (id_utilisateur, id_activite),
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id)       ON DELETE CASCADE,
  FOREIGN KEY (id_activite)    REFERENCES activite(id_activite)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- ======================================================================
-- 3. Autres tables de l'équipe, reconstituées à partir de leurs noms.
--    À COMPARER avec ce que décide l'équipe (colonnes à corriger si besoin).
-- ======================================================================

CREATE TABLE favori (
  id_favori      INT AUTO_INCREMENT PRIMARY KEY,
  id_utilisateur INT NOT NULL,
  id_activite    INT NOT NULL,
  UNIQUE (id_utilisateur, id_activite),
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id)      ON DELETE CASCADE,
  FOREIGN KEY (id_activite)    REFERENCES activite(id_activite) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE interet (
  id_interet     INT AUTO_INCREMENT PRIMARY KEY,
  id_utilisateur INT NOT NULL,
  id_categorie   INT NOT NULL,
  UNIQUE (id_utilisateur, id_categorie),
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id)         ON DELETE CASCADE,
  FOREIGN KEY (id_categorie)   REFERENCES categorie(id_categorie)  ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE message (
  id_message    INT AUTO_INCREMENT PRIMARY KEY,
  contenu       TEXT NOT NULL,
  date_envoi    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_expediteur INT NOT NULL,
  id_activite   INT NOT NULL,
  FOREIGN KEY (id_expediteur) REFERENCES utilisateurs(id)      ON DELETE CASCADE,
  FOREIGN KEY (id_activite)   REFERENCES activite(id_activite) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE faq (
  id_faq   INT AUTO_INCREMENT PRIMARY KEY,
  question VARCHAR(200) NOT NULL,
  reponse  TEXT NOT NULL,
  ordre    INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE page_legale (
  id_page_legale INT AUTO_INCREMENT PRIMARY KEY,
  slug           VARCHAR(60) NOT NULL UNIQUE,
  titre          VARCHAR(120) NOT NULL,
  contenu        MEDIUMTEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE contact (
  id_contact INT AUTO_INCREMENT PRIMARY KEY,
  nom        VARCHAR(80)  NOT NULL,
  email      VARCHAR(120) NOT NULL,
  sujet      VARCHAR(120),
  message    TEXT NOT NULL,
  date_envoi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ======================================================================
-- 4. Tables ajoutées pour Avis et Carte (Yegor) : notes de participants, likes d'avis, photos d'avis
-- ======================================================================

CREATE TABLE avis_membre (
  id_avis_membre INT AUTO_INCREMENT PRIMARY KEY,
  note           TINYINT NOT NULL CHECK (note BETWEEN 1 AND 5),
  commentaire    TEXT,
  date_avis      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_auteur      INT NOT NULL,
  id_cible       INT NOT NULL,
  id_activite    INT NOT NULL,
  UNIQUE (id_auteur, id_cible, id_activite),
  CHECK (id_auteur <> id_cible),
  FOREIGN KEY (id_auteur)   REFERENCES utilisateurs(id)      ON DELETE CASCADE,
  FOREIGN KEY (id_cible)    REFERENCES utilisateurs(id)      ON DELETE CASCADE,
  FOREIGN KEY (id_activite) REFERENCES activite(id_activite) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE avis_like (
  id_avis_like   INT AUTO_INCREMENT PRIMARY KEY,
  id_avis        INT NOT NULL,
  id_utilisateur INT NOT NULL,
  UNIQUE (id_avis, id_utilisateur),
  FOREIGN KEY (id_avis)        REFERENCES avis(id_avis)     ON DELETE CASCADE,
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- Seul le chemin du fichier (dans public/uploads/avis/) est gardé en base.
CREATE TABLE avis_photo (
  id_avis_photo INT AUTO_INCREMENT PRIMARY KEY,
  id_avis       INT NOT NULL,
  chemin        VARCHAR(160) NOT NULL,
  FOREIGN KEY (id_avis) REFERENCES avis(id_avis) ON DELETE CASCADE
) ENGINE=InnoDB;

