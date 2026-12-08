# Bonnes pratiques Git – Go Pitchou!

Ce document explique comment travailler à six sur le dépôt sans casser le travail des autres. À lire avant votre premier push.

## Les règles

1. **On ne travaille jamais directement sur `main`.** On n'y fait pas de commit et on n'y pousse rien. `main` contient uniquement du code relu et validé.
2. **Une branche par fonctionnalité.** Chaque nouvelle tâche part de la dernière version de `main` dans une branche à elle.
3. **On ne pousse jamais une branche dans une autre.** Pour faire entrer son travail dans `main`, on ouvre une **Pull Request (PR)** sur GitHub, et un autre membre de l'équipe la relit avant de la fusionner.
4. **Un commit = une étape cohérente,** avec un message clair (format ci-dessous).
5. **Rien de secret dans le dépôt :** pas de mot de passe, de clé ni de fichier `.env`. Les mots de passe de base de données passent par une variable d'environnement (voir `README.md`).
6. **Rien d'inutile non plus :** pas de fichiers de test ou de debug (`test.php`, `debug.txt`, `cookies.txt`…), ni de `.DS_Store`. Le `.gitignore` en bloque déjà une partie.
7. **On récupère `main` avant de commencer à travailler** pour partir de la version à jour.

## Nommer sa branche

Format : `type/sujet-court`, en minuscules, avec des tirets.

| Type | Quand | Exemple |
|---|---|---|
| `feature/` | nouvelle fonctionnalité | `feature/recherche-activites` |
| `fix/` | correction d'un bug | `fix/lien-connexion` |
| `docs/` | documentation | `docs/readme-installation` |

Une fois la PR fusionnée, on ne retravaille plus sur cette branche : on en crée une nouvelle pour la tâche suivante.

## Écrire un message de commit

Format : **`Catégorie : ce qui a changé`**. Il y a quatre catégories :

- `Ajout : …` pour un nouveau fichier ou une nouvelle fonctionnalité ;
- `Modification : …` pour un changement dans quelque chose d'existant ;
- `Correction : …` pour un bug corrigé ;
- `Suppression : …` pour du code ou des fichiers retirés.

Exemples :

```
Ajout : page de connexion en MVC avec vérification du mot de passe
Correction : chemin du fichier CSS dans la vue compte
Modification : renommage des contrôleurs selon la convention du projet
```

À éviter : `update`, `fix`, `test`, `aaa`, `dernière version`. On ne doit pas avoir besoin d'ouvrir le commit pour savoir ce qu'il contient.

## Conventions de code

- Organisation MVC : `index.php` (routeur), `app/Controllers`, `app/Models`, `app/views`, `config`, `public/css`, `public/images`, `public/js`, `database`.
- Les noms de variables et de fonctions sont en **camelCase** (`trouverParIdentifiant`, `$motDePasse`). Les classes sont en **PascalCase** (`ConnexionController`).
- Aucune requête SQL dans les vues ni dans les contrôleurs : le SQL va dans les modèles, avec des requêtes préparées.
- On applique `htmlspecialchars()` à chaque affichage d'une donnée dans une vue.

---

## Mettre en place Git une seule fois (sur son PC)

### 1. Installer Git et l'outil GitHub (Ubuntu)

```bash
sudo apt install git gh
```

### 2. Dire à Git qui on est

Utilisez l'adresse e-mail de votre compte GitHub.

```bash
git config --global user.name "Prénom Nom"
git config --global user.email "adresse@exemple.com"
git config --global init.defaultBranch main
```

### 3. Connecter son PC à GitHub

```bash
gh auth login
```

Répondez : **GitHub.com** → **HTTPS** → **Yes** (authentifier Git) → **Login with a web browser**. Copiez le code affiché, validez dans le navigateur, et c'est fait.

### 4. Connecter VS Code

Dans VS Code, cliquez sur l'icône **Comptes** en bas à gauche, puis **Se connecter avec GitHub**, et acceptez dans le navigateur. L'onglet **Contrôle de code source** (Ctrl+Shift+G) affiche alors les branches, les fichiers modifiés et les boutons de commit et de push.

### 5. Récupérer le dépôt

```bash
cd ~/Bureau/ecole-inge/A1/s1/app_informatique
git clone https://github.com/Nxeva72/Go-Pitchou.git
cd Go-Pitchou
code .
```

---

## Le cycle de travail, à chaque tâche

```bash
# 1. Partir de la dernière version de main
git switch main
git pull

# 2. Créer sa branche
git switch -c feature/ma-fonctionnalite

# 3. Coder, tester… puis voir ce qui a changé
git status

# 4. Choisir les fichiers à enregistrer (vérifier qu'il n'y a rien de secret ni d'inutile)
git add app/ public/ index.php
#    ou tout d'un coup, après avoir bien vérifié git status :
git add .

# 5. Enregistrer avec un message clair
git commit -m "Ajout : formulaire de recherche d'activités"

# 6. Envoyer la branche sur GitHub (le -u ne sert qu'au premier push de la branche)
git push -u origin feature/ma-fonctionnalite
```

Ensuite, sur GitHub, cliquez sur **Compare & pull request**. Choisissez `main` ← `feature/ma-fonctionnalite`, puis décrivez **ce qui a été fait** et **comment le tester**. Ajoutez au moins un membre de l'équipe en **Reviewer**.

Le relecteur teste la branche, commente si besoin, puis clique sur **Merge**. Ensuite, chacun refait un `git switch main` suivi d'un `git pull`.

### La même chose dans VS Code, sans terminal

1. En bas à gauche, cliquez sur le nom de la branche, puis **Créer une branche…**, et tapez le nom.
2. Dans **Contrôle de code source**, cliquez sur **+** à côté des fichiers pour les ajouter.
3. Écrivez le message en haut et cliquez sur **Valider (Commit)**.
4. Cliquez sur **Publier la branche** (ou **Synchroniser**).

## Problèmes courants

**J'ai codé sur `main` sans faire exprès, mais je n'ai pas encore fait de commit.**
Créez la branche maintenant : vos modifications la suivent.
```bash
git switch -c feature/mon-travail
```

**J'ai fait un commit sur `main` mais je ne l'ai pas encore poussé.**
```bash
git switch -c feature/mon-travail    # la branche garde le commit
git switch main
git reset --hard origin/main         # main revient comme sur GitHub
git switch feature/mon-travail
```

**`main` a avancé pendant que je travaillais sur ma branche.**
```bash
git switch main && git pull
git switch feature/mon-travail
git merge main          # résoudre les conflits s'il y en a, puis commit
```

**Conflit lors d'un merge.**
VS Code surligne les zones `<<<<<<<` / `>>>>>>>`. Choisissez la bonne version (ou gardez les deux), enregistrez, puis lancez `git add` et `git commit`. En cas de doute, demandez à la personne qui a écrit l'autre partie.

**J'ai poussé un mot de passe par erreur.**
Prévenez l'équipe tout de suite et **changez ce mot de passe**. Le supprimer dans un nouveau commit ne suffit pas : il reste visible dans l'historique.
