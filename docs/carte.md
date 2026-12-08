# Carte (Yegor)

Page : `index.php?action=carte` (publique). Carte des activités publiques avec coordonnées, liste, filtres, tri, recherche, « Ma position ».

| Fichier | Rôle |
|---|---|
| `app/Controllers/CarteController.php` | appelle le modèle et affiche la vue |
| `app/Models/CarteActivites.php` | la requête SQL : activités publiques, catégorie, note moyenne, nombre d'avis, première photo d'avis |
| `app/views/carte.php` | la page ; écrit les événements dans la page en JSON (`const EVENEMENTS`) |
| `public/js/carte.js` | liste, filtres, tri (date / distance / notes), compteur |
| `public/js/carte-leaflet.js` | dessin de la carte (pastilles, fenêtre d'information, point bleu) ; clé CARTO `CLE_CARTO` |
| `public/js/recherche-carte.js`, `geolocalisation.js` | recherche avec suggestions ; bouton « Ma position » (jamais automatique, sinon clic sur la carte) |
| `public/css/carte.css` | styles de la page |
| `tests/verifications_carte.php` | vérifications de la requête |

« Voir les avis » dans la fenêtre d'un événement ouvre `index.php?action=avis&evenement=<id>`. Sans internet, la carte affiche un message mais la liste fonctionne.
