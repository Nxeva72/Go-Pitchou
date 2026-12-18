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
| `index.php` ou `index.php?action=accueil` | Accueil et aperçu du catalogue (filtre local, aperçu de carte) |
| `index.php?action=connexion` | Formulaire de connexion (vérification avec `password_verify`) |
| `index.php?action=compte` | Page « Mon compte », accessible seulement une fois connecté (session) | 
| `index.php?action=catalogue` | Catalogue dynamique si le modèle Activite est présent, sinon maquette de recherche |
| `recherche-evenements.html` | Maquette de recherche (données de démonstration) |
| `detail-evenement.html?id=foot-en-marchant` | Fiche événement de démonstration |
| `inscription.html` / `inscription-groupe.html` | Maquettes d’inscription individuelle et en groupe |
| `connexion.php` | Variante de connexion de page_connexion, si présente |
| `index.php?action=avis` / `index.php?action=carte` / `index.php?action=messages` | Fonctionnalités accessibles quand leur contrôleur est présent |
| `index.php?action=changer-compte` / `index.php?action=tester` | Outils de test disponibles dans les branches intégrant la base complète, en local uniquement |

## Base de données complète

`database/go_pitchou_complet.sql` recrée la base `go_pitchou_demo` avec toutes les tables : `utilisateurs` (la table de connexion, avec une colonne `role` en plus), les tables des activités, des avis, des favoris, des messages… Les clés étrangères pointent vers `utilisateurs(id)`.

```bash
sudo mysql < database/go_pitchou_complet.sql       # ATTENTION : efface puis recrée la base
sudo mysql < database/donnees_test.sql             # 5 membres, 4 activités, des avis (rejouable)
sudo mysql < database/droits_pitchou_app.sql       # droits de pitchou_app (le compte doit exister : étape 2 ci-dessus)
```

Sous Windows (XAMPP), dans PowerShell, ne pas utiliser `<` ni `Get-Content … |` (les accents sont abîmés). Utiliser :

```powershell
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source database/go_pitchou_complet.sql"
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source database/donnees_test.sql"
```

Mot de passe de tous les comptes de test : `DemoPitchou2026!` (yegor, lola, tristan, alex), (le menu de test ne demande pas de mot de passe).

Vérifier que tout est en place : `php tests/tester.php` dans le terminal, ou http://127.0.0.1:8000/index.php?action=tester dans le navigateur (ordinateur local seulement).

Les tables `favori`, `interet`, `message`, `faq`, `page_legale` et `contact` ont été reconstituées à partir de leurs noms : chaque responsable de fonctionnalité doit corriger la sienne dans `go_pitchou_complet.sql` (en PR).

Ces fichiers sont disponibles sur les branches contenant le socle complet. Ne pas importer la base de démonstration simple après la base complète.

## Lancer le projet en local (Ubuntu)

Prérequis : PHP 8 avec `pdo_mysql`, et MariaDB.

**1. Créer la base et le compte de test** (si la base complète décrite plus haut n’est pas utilisée)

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

Si la base complète est utilisée, appliquer également `database/droits_pitchou_app.sql` avec le compte d’administration local.

**3. Lancer le serveur, depuis le même terminal**

```bash
php -S 127.0.0.1:8000
```

Ouvrir ensuite http://127.0.0.1:8000.

Compte de test (base simple) : `pitchou92` (ou `pitchou92@example.com`), mot de passe `DemoPitchou2026!`.

Si vous ouvrez un nouveau terminal, la variable est perdue (erreur 1045). Refaites alors l'étape 2.

## Lancer avec XAMPP (Windows)

Démarrer MySQL dans XAMPP. Sur les branches contenant les scripts Windows :

- `installer-windows.bat` prépare la base de démonstration et lance le serveur. Attention : une base existante peut être effacée après confirmation.
- `lancer-windows.bat` lance le serveur sans réinstaller la base.

Sinon, importer `database/go_pitchou_demo.sql` dans phpMyAdmin, créer le compte local `pitchou_app` et lui attribuer les droits indiqués ci-dessus. Dans PowerShell, depuis la racine :

```powershell
$env:PITCHOU_DB_PASSWORD = "MON_MOT_DE_PASSE"
C:\xampp\php\php.exe -S 127.0.0.1:8000
```

Ouvrir http://127.0.0.1:8000. La variante `connexion.php` peut aussi être ouverte directement lorsqu’elle est présente. Utiliser uniquement les comptes de démonstration correspondant à la base importée.

## Gestion des événements

### Présentation

Cette partie est consacrée au développement des pages de recherche et de consultation des événements du projet Go Pitchou !.

**Responsable :** Lola Sanchez

### Technologies utilisées

- HTML
- CSS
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
