# Go Pitchou!

Plateforme web pour proposer et rejoindre des activités entre particuliers. Projet de groupe du module APP Informatique de l'ISEP (2026-2027).

## Équipe

| Membre | Fonctionnalités |
|---|---|
| Omar MSA | Recherche, événements privés |
| Tristan de Cadoudal | Comptes, liste d'attente |
| Lola Sanchez | Gestion des événements |
| Sidoine Ouddane | Inscriptions |
| Marie-Alexandrine Roy | Messagerie de groupe, favoris et mails de rappel |
| Yegor Tsyro | Avis et notes, carte |

Avant de pousser du code, lire **[BONNES_PRATIQUES_GIT.md](BONNES_PRATIQUES_GIT.md)**.

## Organisation du code (MVC)

```
go-pitchou/
├── index.php                  Routeur : index.php?action=...
├── app/
│   ├── Controllers/           Logique : lit $_GET / $_POST, appelle le modèle, choisit la vue
│   │   ├── AccueilController.php
│   │   └── ConnexionController.php
│   ├── Models/                Accès à la base (PDO, requêtes préparées)
│   │   └── Utilisateur.php
│   └── views/                 Affichage HTML uniquement
│       ├── accueil.php
│       ├── connexion.php
│       └── compte.php
├── config/
│   └── database.php           Connexion PDO
├── public/
│   ├── css/style.css
│   ├── images/
│   └── js/
├── database/
│   └── go_pitchou_demo.sql    Création de la base locale de test
└── maquettes/                 Maquettes HTML statiques d'origine
```

Pour ajouter une page, il faut :

1. une méthode dans un contrôleur (ou un nouveau contrôleur) ;
2. si besoin, une méthode dans un modèle ;
3. une vue dans `app/views` ;
4. un `case` dans le `switch` de `index.php`.

## Pages disponibles

| URL | Rôle |
|---|---|
| `index.php` ou `index.php?action=accueil` | Accueil (catalogue, recherche statique, aperçu de carte) |
| `index.php?action=connexion` | Formulaire de connexion (vérification avec `password_verify`) |
| `index.php?action=compte` | Page « Mon compte », accessible seulement une fois connecté (session) |

## Lancer le projet en local (Ubuntu)

Prérequis : PHP 8 avec `pdo_mysql`, et MariaDB.

**1. Créer la base et le compte de test**

```bash
sudo mysql < database/go_pitchou_demo.sql
```

**2. Créer le compte MariaDB de l'application**

Le mot de passe n'est jamais écrit dans le code. Il est généré puis gardé dans une variable d'environnement :

```bash
export PITCHOU_DB_PASSWORD="$(php -r 'echo bin2hex(random_bytes(24));')"
printf "CREATE USER IF NOT EXISTS 'pitchou_app'@'localhost' IDENTIFIED BY '%s';
ALTER USER 'pitchou_app'@'localhost' IDENTIFIED BY '%s';
GRANT SELECT, INSERT ON go_pitchou_demo.utilisateurs TO 'pitchou_app'@'localhost';\n" \
  "$PITCHOU_DB_PASSWORD" "$PITCHOU_DB_PASSWORD" | sudo mysql
```

**3. Lancer le serveur, depuis le même terminal**

```bash
php -S 127.0.0.1:8000
```

Ouvrir ensuite http://127.0.0.1:8000.

Compte de test : `pitchou92` (ou `pitchou92@example.com`), mot de passe `DemoPitchou2026!`.

Si vous ouvrez un nouveau terminal, la variable est perdue (erreur 1045). Refaites alors l'étape 2.

## Gestion des événements

### Présentation

Cette branche est consacrée au développement des pages de recherche et de consultation des événements du projet Go Pitchou !.

**Responsable :** Lola Sanchez

### Technologies utilisées

- HTML5
- CSS3
- JavaScript

### Structure des fichiers

- `recherche-evenements.html` : page de recherche des activités.
- `recherche-evenements.css` : design de la page de recherche.
- `detail-evenement.html` : page détaillée d'un événement.
- `detail-evenement.css` : design de la fiche événement.
- `detail-evenement.js` : affichage dynamique des informations et gestion des notes.

### État d'avancement

#### Réalisé

- [x] Page statique de recherche des événements.
- [x] Barre de recherche et menu de tri statiques.
- [x] Affichage des cartes d'événements.
- [x] Page détaillée d'un événement.
- [x] Navigation entre les pages.
- [x] Système de notation par étoiles.
- [x] Design responsive et respect de la charte graphique.

#### À réaliser

- [ ] Recherche, filtres et tri dynamiques.
- [ ] Gestion des inscriptions et des places disponibles.
- [ ] Gestion des favoris.
- [ ] Gestion des avis et commentaires.
- [ ] Connexion à la base de données.
- [ ] Intégration dans l'architecture MVC.

### Lancement

Ouvrir `recherche-evenements.html` dans un navigateur ou utiliser l'extension Live Server de VS Code.

### Remarque

Cette version est un prototype front-end. Les données sont fictives et seront remplacées lors de l'intégration de PHP et de la base de données.
