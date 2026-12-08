# Avis et notes (Yegor)

Page : `index.php?action=avis` (il faut être connecté). Avis sur une activité, likes, photos, notes entre participants.

| Fichier | Rôle |
|---|---|
| `app/Controllers/AvisController.php` | lit `$_GET` / `$_POST`, appelle le modèle, redirige après un formulaire (Post/Redirect/Get) |
| `app/Models/Avis.php` | tout le SQL et **toutes les règles** (côté serveur) |
| `app/Models/Activite.php`, `Membre.php` | activités, participants, membre connecté |
| `app/views/avis.php`, `avis_blocs.php` | l'affichage (une fonction par bloc de la page) |
| `public/js/avis.js`, `visionneuse.js` | confort : menu de tri, confirmation avant suppression, aperçu des photos, photo en grand |
| `public/css/avis.css` | styles de la page |
| `tests/verifications_avis.php` | 29 vérifications des règles |

## Règles

- Seuls les participants (inscrits + organisateur) peuvent donner un avis ou noter un participant, et seulement après le début de l'événement.
- Un seul avis par utilisateur et par activité ; une seule note par participant noté.
- Note de 1 à 5, commentaire de 300 caractères maximum.
- On ne peut pas aimer son propre avis, ni se noter soi-même.
- Suppression : l'auteur, un administrateur ou un modérateur.
- Photos : JPEG, PNG ou WebP (type lu dans le fichier), 5 Mo maximum, 3 par avis ; réduites à 1000 px, enregistrées dans `public/uploads/avis/` sous un nom aléatoire, effacées avec l'avis. Demande l'extension PHP `gd`.
- Formulaires protégés par un jeton CSRF ; requêtes SQL préparées ; tout texte affiché est échappé.

## Tester

1. Base et données de test : voir « Base de données complète » dans le README.
2. Se connecter avec `tristan` / `DemoPitchou2026!` puis ouvrir `index.php?action=avis`.
3. `php tests/tester.php` ou `index.php?action=tester`.
