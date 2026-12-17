USE go_pitchou_demo; -- choisit la base du site
ALTER TABLE message ADD date_modification DATETIME NULL; -- retient quand un message a été modifié
CREATE TABLE lecture_message ( -- table qui note qui a lu quoi
  id_message INT NOT NULL, -- le message lu
  id_utilisateur INT NOT NULL, -- la personne qui l'a lu
  PRIMARY KEY (id_message, id_utilisateur), -- une seule ligne par personne et par message
  FOREIGN KEY (id_message) REFERENCES message(id_message) ON DELETE CASCADE, -- effacée avec le message
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id) ON DELETE CASCADE -- effacée avec le compte
) ENGINE=InnoDB; -- fin de la table
CREATE TABLE signalement_message ( -- table des signalements
  id_message INT NOT NULL, -- le message signalé
  id_utilisateur INT NOT NULL, -- la personne qui signale
  date_signalement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, -- date du signalement
  PRIMARY KEY (id_message, id_utilisateur), -- un seul signalement par personne
  FOREIGN KEY (id_message) REFERENCES message(id_message) ON DELETE CASCADE, -- effacé avec le message
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id) ON DELETE CASCADE -- effacé avec le compte
) ENGINE=InnoDB; -- fin de la table
