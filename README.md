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
│   │   └── CompteController.php
│   ├── Models/                Accès à la base (PDO, requêtes préparées)
│   └── views/                 Affichage HTML uniquement
│       ├── accueil.php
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
| `index.php?action=changer-compte` | Menu « Changer de compte » en haut de page (sans mot de passe, ordinateur local seulement, pour tester) |

## Base de données complète (Avis, Carte et tables de l'équipe)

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

Mot de passe de tous les comptes de test : `DemoPitchou2026!` (yegor, lola, tristan, alex), (pour la future connexion ; le menu de compte n'en demande pas).

Vérifier que tout est en place : `php tests/tester.php` dans le terminal, ou http://127.0.0.1:8000/index.php?action=tester dans le navigateur (ordinateur local seulement).

Les tables `favori`, `interet`, `message`, `faq`, `page_legale` et `contact` ont été reconstituées à partir de leurs noms : chaque responsable de fonctionnalité doit corriger la sienne dans `go_pitchou_complet.sql` (en PR).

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

Comptes de test : voir `database/donnees_test.sql` (menu « Changer de compte » en haut de page).

Si vous ouvrez un nouveau terminal, la variable est perdue (erreur 1045). Refaites alors l'étape 2.
