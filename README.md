# Go Pitchou! – branche demo (réunion client du 18 décembre)

Cette branche réunit pour la démonstration :

- le design de Lola : **catalogue** et **page détail** maintenant lus dans la base, avec une vraie recherche ;
- l'**inscription aux activités** : bouton « S'inscrire » / « Se désinscrire » pour l'utilisateur connecté ;
- la **connexion dynamique** de Tristan (`connexion.php`) ;
- l'**inscription dynamique** de Sidoine (`inscription.php`) : le compte est enregistré dans la base ;
- la base de données de Yegor (`database/go_pitchou_complet.sql` et `donnees_test.sql`).

## Lancer la démo (Ubuntu, PHP 8 + MariaDB)

Première fois (crée la base, **efface** une base `go_pitchou_demo` existante) :

```bash
./lancer-demo.sh --installer
```

Les fois suivantes :

```bash
./lancer-demo.sh
```

Puis ouvrir http://localhost:8000 (la racine ouvre le catalogue).

Comptes de test : `yegor@example.fr`, `lola@example.fr`, `tristan@example.fr`, mot de passe `DemoPitchou2026!`.

## Parcours de la démo

0. Catalogue : taper un mot-clé (foot, cuisine…) ou un lieu (Gennevilliers, 92390, 92), trier par date ou par places.
1. Catalogue → icône de compte → **Créer un compte** : le formulaire vérifie les champs (JavaScript puis PHP), refuse un e-mail ou un nom d'utilisateur déjà pris, puis enregistre le compte et connecte l'utilisateur.
2. Page **Mon compte** : affiche les informations lues dans la base, bouton **Se déconnecter**.
3. Icône de compte → **Connexion** : mauvais mot de passe refusé, bon mot de passe → Mon compte.
4. Connecté, cliquer **S'inscrire** sur une activité : la place est réservée, les places restantes baissent,
   le pseudo apparaît dans « Inscrits » sur la page détail et l'activité dans « Mes activités » (Mon compte).
   « Foot à 5 entre voisins » est complet ; on ne peut pas s'inscrire à sa propre activité ni deux fois.
   Sans être connecté, « S'inscrire » mène à la connexion puis revient sur la page.
5. **Ajouter une activité** : réservé aux profils « Organisateur » ou « Participant & organisateur »
   (un participant peut changer de profil sur cette page). L'activité apparaît tout de suite dans le catalogue.
   Dans Mon compte, « Activités que j'organise » montre qui s'est inscrit ; l'organisateur peut supprimer son activité.

6. **Messagerie de groupe** (Marie-Alexandrine) : menu du compte → « Mes discussions », ou « Discuter avec le groupe »
   sur la page d'une activité. Une discussion par activité, réservée à l'organisateur et aux inscrits ;
   envoyer, modifier ou supprimer ses messages, signaler ceux des autres, « Lu par », actualisation toutes les 5 secondes.

Attention : un même navigateur garde **une seule session** pour tous ses onglets. Pour tester deux comptes
en même temps, ouvrir le deuxième dans une fenêtre de navigation privée.

## Sécurité

- Requêtes SQL préparées partout (pas d'injection SQL).
- Mots de passe hachés (`password_hash` / `password_verify`), jamais stockés en clair.
- Jeton anti-CSRF sur les formulaires, cookie de session HttpOnly et SameSite.
- Tout ce qui est réaffiché passe par `htmlspecialchars` (fonction `e()` de `config/securite.php`).
- Le mot de passe de la base n'est pas dans le code : il est généré au lancement (`PITCHOU_DB_PASSWORD`).

## Fichiers ajoutés pour la démo

| Fichier | Rôle |
|---|---|
| `connexion.php` | Connexion (page de Tristan, sécurisée) |
| `inscription.php` | Inscription (page de Sidoine, enregistrée en base) |
| `compte.php`, `deconnexion.php` | Page Mon compte (avec « Mes activités ») et déconnexion |
| `recherche-evenements.php`, `detail-evenement.php` | Catalogue et détail de Lola, lus dans la base |
| `messagerie.php`, `app/Models/Message.php`, `messagerie.css`, `messagerie.js` | Messagerie de groupe de Marie-Alexandrine (modèle, CSS et JS de sa branche) |
| `database/messagerie.sql` | Tables de lecture et de signalement des messages + 3 messages de démo |
| `creer-activite.php` | Formulaire « Proposer une activité » (organisateurs) |
| `participer.php` | Inscription / désinscription à une activité (règles vérifiées côté serveur) |
| `config/activites.php`, `inclus/` | Requêtes sur les activités, affichage, icônes, pied de page |
| `database/demo_activites.sql` | 6 activités à venir (textes de la maquette) |
| `demo.css` | Styles ajoutés (messages, menu du compte, inscrits) |
| `config/securite.php` | Session, jeton anti-CSRF, échappement, page d'erreur si la base est inaccessible |
| `database/demo_comptes.sql` | Colonnes prénom, nom, ville, profil dans `utilisateurs` |
| `lancer-demo.sh` | Installation de la base et lancement du serveur |

Encore statique : l'inscription de groupe, les favoris, la liste d'attente.

---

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

- HTML
- CSS
- JavaScript

### Structure des fichiers

- `recherche-evenements.php` : page de recherche des activités.
- `recherche-evenements.css` : design de la page de recherche.
- `detail-evenement.php` : page détaillée d'un événement.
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

Ouvrir `recherche-evenements.php` dans un navigateur ou utiliser l'extension Live Server de VS Code.

### Remarque

Cette version est un prototype front-end. Les données sont fictives et seront remplacées lors de l'intégration de PHP et de la base de données.
