-- Messagerie de groupe (Marie-Alexandrine) : tables en plus de la table « message » de go_pitchou_complet.sql.
-- Version relançable sans erreur (IF NOT EXISTS). À lancer après go_pitchou_complet.sql.
SET NAMES utf8mb4;
USE go_pitchou_demo; -- choisit la base du site
ALTER TABLE message ADD COLUMN IF NOT EXISTS date_modification DATETIME NULL; -- retient quand un message a été modifié
CREATE TABLE IF NOT EXISTS lecture_message ( -- table qui note qui a lu quoi
  id_message INT NOT NULL, -- le message lu
  id_utilisateur INT NOT NULL, -- la personne qui l'a lu
  PRIMARY KEY (id_message, id_utilisateur), -- une seule ligne par personne et par message
  FOREIGN KEY (id_message) REFERENCES message(id_message) ON DELETE CASCADE, -- effacée avec le message
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id) ON DELETE CASCADE -- effacée avec le compte
) ENGINE=InnoDB; -- fin de la table
CREATE TABLE IF NOT EXISTS signalement_message ( -- table des signalements
  id_message INT NOT NULL, -- le message signalé
  id_utilisateur INT NOT NULL, -- la personne qui signale
  date_signalement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, -- date du signalement
  PRIMARY KEY (id_message, id_utilisateur), -- un seul signalement par personne
  FOREIGN KEY (id_message) REFERENCES message(id_message) ON DELETE CASCADE, -- effacé avec le message
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id) ON DELETE CASCADE -- effacé avec le compte
) ENGINE=InnoDB; -- fin de la table

-- Quelques messages de démonstration dans le groupe « Foot à 5 entre voisins » (ajoutés une seule fois)
CREATE TEMPORARY TABLE tmp_message (pseudo VARCHAR(40), contenu TEXT, date_envoi DATETIME);
INSERT INTO tmp_message VALUES
 ('lola',    'Salut tout le monde ! Rendez-vous à 19h20 devant le terrain pour faire les équipes.', '2026-12-16 18:02:00'),
 ('yegor',   'Parfait, je ramène un ballon.', '2026-12-16 18:10:00'),
 ('tristan', 'Je serai là, quelqu’un peut prendre des chasubles ?', '2026-12-16 18:25:00');
INSERT INTO message (contenu, date_envoi, id_expediteur, id_activite)
SELECT t.contenu, t.date_envoi, u.id, a.id_activite
FROM tmp_message t
JOIN utilisateurs u ON u.nom_utilisateur = t.pseudo
JOIN activite a ON a.titre = 'Foot à 5 entre voisins' AND a.date_debut = '2027-01-13 19:30:00'
WHERE NOT EXISTS (SELECT 1 FROM message m WHERE m.id_activite = a.id_activite AND m.contenu = t.contenu);
