# Bonnes pratiques Git – Go Pitchou!

Ce document explique comment travailler à six sur le dépôt. À lire avant votre premier push.

## Les règles

1. **Une issue, une branche, une pull request (PR)** par fonctionnalité. L’issue décrit le besoin et les critères de validation.
2. **`pre-prod` est la branche d’intégration.** Les PR de fonctionnalités, de corrections et de documentation ciblent `pre-prod`. L’équipe y teste les changements ensemble.
3. **`pre-prod` et `main` sont protégées.** Toute intégration passe par une PR; les pushs directs, les pushs forcés et la suppression de ces branches sont bloqués. Seule Nxeva72 peut fusionner une PR vers l’une de ces branches. Les PR de fonctionnalités ciblent `pre-prod`; seule une PR de `pre-prod` vers `main` sert à promouvoir une version validée. Demandez une relecture avant la fusion.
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

## Comprendre les pull requests

Une pull request (PR) propose d’intégrer les changements d’une branche dans une autre. La branche de destination est la **base** et votre branche de travail est la **compare**. Pour une fonctionnalité, la base est `pre-prod`; pour une livraison, la base est `main` et la compare est `pre-prod`.

Une PR permet de voir les changements, d’en discuter, de demander une relecture et de vérifier les tests avant l’intégration. Elle ne modifie pas la branche de base tant qu’elle n’est pas fusionnée. Laissez-la en brouillon si le travail est incomplet ou dépend d’une autre tâche. Dans ce dépôt, les PR vers `pre-prod` et `main` sont obligatoires et seule Nxeva72 peut les fusionner.

Dans la description d’une PR de fonctionnalité, indiquez le numéro de l’issue (`Refs #42`), le résumé des changements et les tests effectués. `Refs #42` lie la PR à l’issue sans la fermer. Réservez `Closes #42` à la PR de livraison vers `main` lorsque l’issue est réellement terminée : une PR fusionnée uniquement dans `pre-prod` ne ferme pas automatiquement l’issue.

## Le parcours complet d’une issue

1. Choisissez une issue ouverte, vérifiez qu’elle n’est pas déjà prise, assignez-vous l’issue dans le champ **Assignees** et passez-la en cours. GitHub ne permet pas de changer l’auteur d’une issue existante : l’assignation indique qui s’en charge.
2. Actualisez votre copie locale de `pre-prod`, puis créez une branche dédiée à l’issue.
3. Faites des commits cohérents, lancez les vérifications utiles et publiez la branche.
4. Ouvrez une PR de votre branche vers `pre-prod`, liez l’issue et demandez une relecture.
5. Répondez aux commentaires, mettez à jour la PR et rebasez-la sur `pre-prod` si cette branche avance.
6. Après validation, Nxeva72 fusionne la PR. L’issue reste en cours jusqu’à ce que le travail soit testé et livré; mettez son statut à jour au moment de la livraison.

```bash
# Partir de la dernière version de pre-prod
git fetch origin
git switch pre-prod
git pull --ff-only origin pre-prod

# Créer une branche liée à l’issue
git switch -c feature/issue-42-recherche-activites

# Modifier, vérifier et enregistrer le travail
git status
git add chemin/du/fichier
git commit -m "Ajout : formulaire de recherche d’activités"

# Publier la branche (à faire une seule fois pour cette branche)
git push -u origin feature/issue-42-recherche-activites
```

Sur GitHub, choisissez **base** `pre-prod` et **compare** `feature/issue-42-recherche-activites`. Donnez un titre explicite, ajoutez `Refs #42`, décrivez le comportement et les étapes de test, puis demandez une relecture. Ajoutez les commits suivants à cette même branche et PR; ne créez pas une nouvelle PR pour chaque commit.

Après la fusion, ne réutilisez pas la branche de fonctionnalité pour une autre issue. Mettez à jour `pre-prod` et créez une nouvelle branche pour la prochaine tâche.

### Promouvoir la version dans main

Une fois les PR fusionnées dans `pre-prod`, testez ensemble les fonctionnalités, les parcours principaux et la base de données. Ouvrez ensuite une PR **base** `main` ← **compare** `pre-prod`. Indiquez les tests effectués et ajoutez `Closes #42` uniquement pour les issues effectivement livrées. GitHub ferme automatiquement ces issues quand la PR fusionne dans la branche par défaut. Le contrôle **source-pre-prod** vérifie le nom et le dépôt de la branche source. Confirmez aussi ces deux informations lors de la relecture.

Après la promotion, synchronisez `pre-prod` avec `main` avant le prochain cycle. Si les deux branches ont avancé, intégrez `origin/main` dans `pre-prod` par un merge coordonné avec l’équipe. Gardez `pre-prod` et `main` comme branches partagées.

## Garder sa branche à jour avec `pre-prod`

Chaque fois qu’une PR est fusionnée dans `pre-prod`, cette branche avance. Avant de continuer votre travail ou de demander la fusion de votre PR, actualisez votre copie locale de `pre-prod`, revenez sur votre branche personnelle et rebasez-la. Cela rejoue vos commits au-dessus des nouveautés et permet de traiter les conflits tôt. Le rebase crée de nouveaux identifiants de commits.

```text
Avant                     Après
A---B---C  pre-prod        A---B---C  pre-prod
     \                            \
      X---Y  feature               X'---Y'  feature
```

Sur votre branche de fonctionnalité personnelle, enregistrez d’abord vos changements locaux ou mettez-les de côté. Ne rebasez pas une branche partagée sans vous coordonner avec les autres personnes qui y travaillent.

```bash
git status
git fetch origin
git switch pre-prod
git pull --ff-only origin pre-prod
git switch feature/issue-42-recherche-activites
git rebase pre-prod
```

- En cas de conflit, corrigez les fichiers concernés, vérifiez le résultat, puis marquez-les comme résolus et continuez :

  ```bash
  git add chemin/du/fichier
  git rebase --continue
  ```

  Répétez si d’autres conflits apparaissent. Pour annuler le rebase et revenir à son état initial, lancez `git rebase --abort`.
- Relancez les tests après le rebase. Comme les identifiants des commits ont changé, mettez à jour votre PR existante avec :

  ```bash
  git push --force-with-lease origin feature/issue-42-recherche-activites
  ```

  Utilisez `--force-with-lease`, jamais `--force`. Le lease empêche d’écraser des commits distants que vous n’avez pas récupérés. Si Git refuse le push, arrêtez-vous, faites `git fetch origin` et vérifiez avec l’équipe avant toute nouvelle tentative.
- Réservez rebase et `--force-with-lease` aux branches personnelles. Si plusieurs personnes poussent sur la même branche, coordonnez-vous et intégrez `pre-prod` par un merge plutôt que de réécrire l’historique.
- Ne poussez jamais directement sur `pre-prod` ou `main` et ne rebasez jamais ces branches partagées. Leur mise à jour passe par une PR fusionnée par Nxeva72.

## Problèmes courants

**J’ai modifié `main` sans faire de commit.** Lancez `git switch -c feature/mon-travail` pour mettre les modifications sur une nouvelle branche. Enregistrez le travail, puis intégrez `pre-prod` avant d’ouvrir la PR.

**J’ai commité sur `main` en local.** Créez d’abord une branche de travail qui conserve le commit avec `git switch -c feature/mon-travail`. Publiez uniquement la branche de travail. Réalignez ensuite votre branche locale `main` sur `origin/main` après avoir vérifié que votre travail est sauvegardé.

**J’ai poussé un secret.** Prévenez l’équipe et révoquez ou remplacez le secret immédiatement. Une suppression dans un nouveau commit laisse l’ancienne valeur dans l’historique.
