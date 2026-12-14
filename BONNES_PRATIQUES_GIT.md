# Bonnes pratiques Git – Go Pitchou!

Ce document explique comment travailler à six sur le dépôt. À lire avant votre premier push.

## Les règles

1. **Une issue, une branche, une pull request (PR)** par fonctionnalité. L’issue décrit le besoin et les critères de validation.
2. **`pre-prod` est la branche d’intégration.** Les PR de fonctionnalités, de corrections et de documentation ciblent `pre-prod`. L’équipe y teste les changements ensemble.
3. **`main` est protégée.** Seule une PR issue de `pre-prod` dans le dépôt Go Pitchou peut servir à promouvoir la version validée. Les pushs directs, les pushs forcés et la suppression de `main` sont bloqués. Une autre personne relit et approuve la PR.
4. **Un commit = une étape cohérente**, avec un message clair.
5. **Gardez les secrets hors du dépôt.** Les mots de passe et les clés passent par des variables d’environnement (voir `README.md`). Vérifiez aussi que la PR ne contient pas de fichiers de débogage ou de fichiers propres à votre machine.

```text
Issue → branche de fonctionnalité → PR vers pre-prod
pre-prod validée en équipe → PR vers main
```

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

## Le cycle de travail

1. Ouvrez ou réutilisez l’issue de la fonctionnalité. Décrivez le résultat attendu et comment vérifier qu’il fonctionne.
2. Créez la branche à partir de la version actuelle de `pre-prod`. Si la branche existe déjà, utilisez-la et vérifiez ses dépendances.
3. Codez et testez, puis publiez la branche.

```bash
git fetch origin
git switch -c feature/ma-fonctionnalite origin/pre-prod
git status
git add chemin/du/fichier
git commit -m "Ajout : formulaire de recherche d’activités"
git push -u origin feature/ma-fonctionnalite
```

Sur GitHub, choisissez **base** `pre-prod` et **compare** votre branche. Mettez `Refs #42` dans la description, avec le vrai numéro d’issue, le résumé des changements et les étapes de test. Laissez la PR en brouillon tant qu’elle dépend d’un autre travail ou que les tests sont en cours. Demandez ensuite une relecture. Le bouton **Merge** crée un commit de fusion qui conserve les liens entre les branches et leurs dépendances.

### Promouvoir la version dans main

Une fois les PR fusionnées dans `pre-prod`, testez ensemble les fonctionnalités, les parcours principaux et la base de données. Ouvrez ensuite une PR **base** `main` ← **compare** `pre-prod`. Indiquez les tests effectués et ajoutez `Closes #42` pour les issues effectivement livrées. GitHub traite cette fermeture automatique quand la PR cible la branche par défaut. Le contrôle **source-pre-prod** vérifie le nom et le dépôt de la branche source. Confirmez aussi ces deux informations lors de la relecture.

Après la promotion, synchronisez `pre-prod` avec `main` avant le prochain cycle. Si les deux branches ont avancé, intégrez `origin/main` dans `pre-prod` par un merge coordonné avec l’équipe. Gardez `pre-prod` et `main` comme branches partagées.

## Comprendre le rebase

Quand `pre-prod` avance pendant votre travail, `git rebase origin/pre-prod` rejoue les commits propres à votre branche au-dessus de la nouvelle version de `pre-prod`. Votre PR se compare ainsi à l’intégration actuelle. Git recrée les commits rejoués avec de nouveaux identifiants.

```text
Avant                     Après
A---B---C  pre-prod        A---B---C  pre-prod
     \                            \
      X---Y  feature               X'---Y'  feature
```

Sur votre branche de fonctionnalité personnelle, enregistrez d’abord vos changements locaux ou mettez-les de côté. Vérifiez que personne n’a ajouté de commits sur la branche distante.

```bash
git switch feature/ma-fonctionnalite
git status
git fetch origin
git rebase origin/pre-prod
```

- En cas de conflit, corrigez chaque fichier, ajoutez-le avec `git add chemin/du/fichier`, puis lancez `git rebase --continue`. Utilisez `git rebase --abort` pour retrouver l’état d’avant le rebase.
- Retestez après le rebase. Si la branche est déjà publiée, utilisez `git push --force-with-lease origin feature/ma-fonctionnalite`. Vérifiez les commits distants avant de le faire et arrêtez-vous si Git refuse. La protection du lease vérifie que la branche distante pointe encore vers le commit attendu.
- Si plusieurs personnes travaillent sur la branche, intégrez `origin/pre-prod` avec un merge, en vous coordonnant avec l’équipe. Réservez le rebase aux branches personnelles. Les branches `pre-prod` et `main` gardent leur historique.

## Problèmes courants

**J’ai modifié `main` sans faire de commit.** Lancez `git switch -c feature/mon-travail` pour mettre les modifications sur une nouvelle branche. Enregistrez le travail, puis intégrez `pre-prod` avant d’ouvrir la PR.

**J’ai commité sur `main` en local.** Créez d’abord une branche de travail qui conserve le commit avec `git switch -c feature/mon-travail`. Publiez uniquement la branche de travail. Réalignez ensuite votre branche locale `main` sur `origin/main` après avoir vérifié que votre travail est sauvegardé.

**J’ai poussé un secret.** Prévenez l’équipe et révoquez ou remplacez le secret immédiatement. Une suppression dans un nouveau commit laisse l’ancienne valeur dans l’historique.
