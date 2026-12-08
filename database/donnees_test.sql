-- Données de test d'Avis et Carte (base go_pitchou_demo) : 5 utilisateurs, 3 catégories, 4 événements, 4 avis, 3 likes, 1 note de participant.
-- Rejouable sans doublon. À lancer après go_pitchou_complet.sql.
SET NAMES utf8mb4;
USE go_pitchou_demo;

-- Les anciens comptes admin_test et pitchou92 sont retirés (admin les remplace).
DELETE FROM utilisateurs WHERE nom_utilisateur IN ('admin_test', 'pitchou92');

-- Utilisateurs de test (mot de passe de tous : DemoPitchou2026!). admin (mot de passe 1234) montre la suppression d'un avis par un administrateur.
INSERT IGNORE INTO utilisateurs (nom_utilisateur, email, mot_de_passe_hash, role) VALUES
 ('yegor', 'yegor@example.fr', '$2y$10$W2P0y37rQexNNgaJiMDUmOBLQitdH2CmvdbsVaFvzJhCdXiIWEII.', 'membre'),
 ('lola', 'lola@example.fr', '$2y$10$W2P0y37rQexNNgaJiMDUmOBLQitdH2CmvdbsVaFvzJhCdXiIWEII.', 'membre'),
 ('tristan', 'tristan@example.fr', '$2y$10$W2P0y37rQexNNgaJiMDUmOBLQitdH2CmvdbsVaFvzJhCdXiIWEII.', 'membre'),
 ('alex', 'alex@example.fr', '$2y$10$W2P0y37rQexNNgaJiMDUmOBLQitdH2CmvdbsVaFvzJhCdXiIWEII.', 'membre'),
 ('admin', 'admin@example.fr', '$2y$10$sWJG4rguPWYRevrWIlUhFuVnXGZ6eDIvYpHTR5Z2Wih6U6rZXRz4C', 'administrateur');

INSERT IGNORE INTO categorie (nom, logo) VALUES
 ('Foot', 'football'), ('Course', 'shoe'), ('Brunch', 'cutlery');

-- Activités : 3 passées (2 avec des avis, 1 sans) et 1 à venir. Ajoutées seulement si leur titre n'existe pas déjà.
CREATE TEMPORARY TABLE tmp_activite (
  titre VARCHAR(120), date_debut DATETIME, adresse VARCHAR(160), ville VARCHAR(80),
  latitude DECIMAL(9,6), longitude DECIMAL(9,6), organisateur VARCHAR(40), categorie VARCHAR(40)
);
INSERT INTO tmp_activite VALUES
 ('Foot à 5 entre voisins',    '2026-10-21 19:30:00', 'Terrain de quartier, 12 rue des Sports',   '92390 Villeneuve-la-Garenne', 48.936, 2.327, 'lola',    'Foot'),
 ('Footing du dimanche matin', '2026-10-25 09:00:00', 'Parc des Chanteraines, 10 avenue du Parc', '92390 Villeneuve-la-Garenne', 48.947, 2.302, 'yegor',   'Course'),
 ('Tournoi de foot 5 vs 5',    '2026-10-31 14:00:00', 'Complexe sportif, 15 rue du Stade',        '92600 Asnières-sur-Seine',    48.914, 2.287, 'lola',    'Foot'),
 ('Brunch et jeux de société', '2026-12-20 11:00:00', 'Café Le Pion, 4 place de la Mairie',       '92700 Colombes',              48.923, 2.254, 'tristan', 'Brunch');

INSERT INTO activite (titre, description, prix, date_debut, adresse, ville, latitude, longitude, nb_places_max, est_publique, id_organisateur, id_categorie)
SELECT t.titre, 'Activité de test (Avis et Carte).', 0, t.date_debut, t.adresse, t.ville, t.latitude, t.longitude, 12, TRUE, u.id, c.id_categorie
FROM tmp_activite t
JOIN utilisateurs u ON u.nom_utilisateur = t.organisateur
JOIN categorie c   ON c.nom = t.categorie
WHERE NOT EXISTS (SELECT 1 FROM activite a WHERE a.titre = t.titre);

-- Participants (l'organisateur est compté automatiquement, inutile de l'inscrire).
-- alex n'est pas inscrit au Tournoi : il sert à tester « un non-participant ne peut pas donner d'avis ».
CREATE TEMPORARY TABLE tmp_inscription (pseudo VARCHAR(40), titre VARCHAR(120));
INSERT INTO tmp_inscription VALUES
 ('yegor','Foot à 5 entre voisins'),('tristan','Foot à 5 entre voisins'),('alex','Foot à 5 entre voisins'),
 ('tristan','Footing du dimanche matin'),('alex','Footing du dimanche matin'),
 ('yegor','Tournoi de foot 5 vs 5'),
 ('lola','Brunch et jeux de société');
INSERT IGNORE INTO inscription (id_utilisateur, id_activite)
SELECT u.id, a.id_activite FROM tmp_inscription t
JOIN utilisateurs u ON u.nom_utilisateur = t.pseudo JOIN activite a ON a.titre = t.titre;

-- Avis : tristan n'a pas encore donné le sien sur « Foot à 5 » (pour pouvoir le publier pendant les tests).
CREATE TEMPORARY TABLE tmp_avis (titre VARCHAR(120), pseudo VARCHAR(40), note TINYINT, commentaire TEXT, date_avis DATETIME);
INSERT INTO tmp_avis VALUES
 ('Foot à 5 entre voisins',    'yegor', 5, 'Super ambiance, on remet ça !',                 '2026-10-22 08:00:00'),
 ('Foot à 5 entre voisins',    'lola',  4, 'Bon match, le terrain était un peu petit.',      '2026-10-22 09:30:00'),
 ('Foot à 5 entre voisins',    'alex',  3, 'Bien, mais trop d’attente entre les actions.',   '2026-10-23 10:00:00'),
 ('Footing du dimanche matin', 'alex',  5, 'Un rythme tranquille, parfait pour débuter.',    '2026-10-25 12:00:00');
INSERT IGNORE INTO avis (note, commentaire, date_avis, id_utilisateur, id_activite)
SELECT t.note, t.commentaire, t.date_avis, u.id, a.id_activite FROM tmp_avis t
JOIN utilisateurs u ON u.nom_utilisateur = t.pseudo JOIN activite a ON a.titre = t.titre;

-- « J'aime » : (activité, auteur de l'avis, personne qui aime).
CREATE TEMPORARY TABLE tmp_like (titre VARCHAR(120), auteur VARCHAR(40), liker VARCHAR(40));
INSERT INTO tmp_like VALUES
 ('Foot à 5 entre voisins','yegor','lola'),('Foot à 5 entre voisins','yegor','tristan'),('Foot à 5 entre voisins','lola','yegor');
INSERT IGNORE INTO avis_like (id_avis, id_utilisateur)
SELECT v.id_avis, l.id FROM tmp_like t
JOIN activite a     ON a.titre = t.titre
JOIN utilisateurs ua ON ua.nom_utilisateur = t.auteur
JOIN avis v         ON v.id_activite = a.id_activite AND v.id_utilisateur = ua.id
JOIN utilisateurs l  ON l.nom_utilisateur = t.liker;

-- Une note entre participants.
CREATE TEMPORARY TABLE tmp_note_membre (titre VARCHAR(120), auteur VARCHAR(40), cible VARCHAR(40), note TINYINT, commentaire TEXT, date_avis DATETIME);
INSERT INTO tmp_note_membre VALUES
 ('Foot à 5 entre voisins','lola','yegor',5,'Très bon coéquipier.','2026-10-22 09:35:00');
INSERT IGNORE INTO avis_membre (note, commentaire, date_avis, id_auteur, id_cible, id_activite)
SELECT t.note, t.commentaire, t.date_avis, ua.id, uc.id, a.id_activite FROM tmp_note_membre t
JOIN activite a     ON a.titre = t.titre
JOIN utilisateurs ua ON ua.nom_utilisateur = t.auteur
JOIN utilisateurs uc ON uc.nom_utilisateur = t.cible;
