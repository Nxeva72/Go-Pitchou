-- Activités À VENIR pour la démo (les activités de donnees_test.sql sont passées : elles servent aux avis).
-- Textes repris de la maquette de Lola. À lancer après donnees_test.sql. Rejouable sans doublon.

SET NAMES utf8mb4;
USE go_pitchou_demo;

INSERT IGNORE INTO categorie (nom, logo) VALUES ('Cuisine', 'cutlery'), ('Lecture', 'book');

CREATE TEMPORARY TABLE tmp_demo (
  titre VARCHAR(120), description TEXT, date_debut DATETIME, adresse VARCHAR(160), ville VARCHAR(80),
  latitude DECIMAL(9,6), longitude DECIMAL(9,6), places INT, organisateur VARCHAR(40), categorie VARCHAR(40)
);
INSERT INTO tmp_demo VALUES
 ('Foot à 5 entre voisins',
  'On se retrouve pour un match amical à cinq contre cinq. Les équipes se forment sur place et tous les niveaux sont les bienvenus. Pensez à prendre des baskets et une gourde.',
  '2027-01-13 19:30:00', 'Terrain de quartier, 12 rue des Sports', '92390 Villeneuve-la-Garenne', 48.936, 2.327, 3, 'lola', 'Foot'),
 ('Initiation foot en marchant',
  'Découvrez le football en marchant lors d’une séance d’initiation. On commence par un échauffement, puis on apprend les règles avant de jouer un petit match. Aucune expérience du football n’est nécessaire.',
  '2027-01-14 10:00:00', 'Stade municipal, 8 allée du Stade', '92230 Gennevilliers', 48.933, 2.293, 10, 'tristan', 'Foot'),
 ('Footing du dimanche matin',
  'Rendez-vous à l’entrée du parc pour une boucle de 5 km à un rythme tranquille. On adapte l’allure au groupe et on termine par quelques étirements.',
  '2027-01-17 09:00:00', 'Parc des Chanteraines, 10 avenue du Parc', '92390 Villeneuve-la-Garenne', 48.947, 2.302, 12, 'yegor', 'Course'),
 ('Tournoi de foot 5 vs 5',
  'Retrouvez-nous pour un après-midi de matchs courts à cinq contre cinq. Vous pouvez venir seul ou avec des amis. Les équipes et le déroulement du tournoi seront annoncés sur place à 14 h.',
  '2027-01-23 14:00:00', 'Complexe sportif, 15 rue du Stade', '92600 Asnières-sur-Seine', 48.914, 2.287, 8, 'lola', 'Foot'),
 ('Atelier cuisine du monde',
  'Chacun apporte une recette de chez lui et on cuisine ensemble. On partage le repas à la fin de l’atelier.',
  '2027-01-16 18:30:00', 'Maison de quartier, 3 rue Gallieni', '92390 Villeneuve-la-Garenne', 48.939, 2.330, 6, 'alex', 'Cuisine'),
 ('Club lecture du samedi',
  'Ce mois-ci, on discute d’un roman choisi ensemble. Venez même si vous n’avez pas fini le livre !',
  '2027-01-20 15:00:00', 'Médiathèque, 10 place de la Libération', '92230 Gennevilliers', 48.927, 2.296, 15, 'tristan', 'Lecture');

INSERT INTO activite (titre, description, prix, date_debut, adresse, ville, latitude, longitude, nb_places_max, est_publique, id_organisateur, id_categorie)
SELECT t.titre, t.description, 0, t.date_debut, t.adresse, t.ville, t.latitude, t.longitude, t.places, TRUE, u.id, c.id_categorie
FROM tmp_demo t
JOIN utilisateurs u ON u.nom_utilisateur = t.organisateur
JOIN categorie c ON c.nom = t.categorie
WHERE NOT EXISTS (SELECT 1 FROM activite a WHERE a.titre = t.titre AND a.date_debut = t.date_debut);

-- « Foot à 5 entre voisins » est complet (3 places, 3 inscrits) pour montrer ce cas pendant la démo
CREATE TEMPORARY TABLE tmp_demo_inscription (pseudo VARCHAR(40), titre VARCHAR(120), date_debut DATETIME);
INSERT INTO tmp_demo_inscription VALUES
 ('yegor',   'Foot à 5 entre voisins', '2027-01-13 19:30:00'),
 ('tristan', 'Foot à 5 entre voisins', '2027-01-13 19:30:00'),
 ('alex',    'Foot à 5 entre voisins', '2027-01-13 19:30:00'),
 ('yegor',   'Tournoi de foot 5 vs 5', '2027-01-23 14:00:00');
INSERT IGNORE INTO inscription (id_utilisateur, id_activite)
SELECT u.id, a.id_activite FROM tmp_demo_inscription t
JOIN utilisateurs u ON u.nom_utilisateur = t.pseudo
JOIN activite a ON a.titre = t.titre AND a.date_debut = t.date_debut;
