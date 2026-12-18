<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Go Pitchou! | Connexion</title>
    <link rel="stylesheet" href="public/css/style.css">
</head>
<body class="page-connexion">
    <header class="entete">
        <div class="conteneur navigation">
            <a class="marque" href="index.php">
                <img src="public/images/mascotte-connexion.webp" alt="" width="40" height="42">
                go pitchou!
            </a>
            <nav aria-label="Navigation principale">
                <a href="index.php">Retour à l’accueil</a>
            </nav>
        </div>
    </header>

    <main class="connexion">
        <section class="panneau-connexion" aria-labelledby="titre-connexion">
            <img class="icone-profil" src="public/images/profil.webp" alt="" width="56" height="58">
            <h1 id="titre-connexion">Connexion</h1>
            <p class="salutation">Content de te revoir !</p>

            <form action="index.php?action=connexion" method="post">
                <?php if ($message !== null): ?>
                    <p role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <label for="identifiant">Nom d’utilisateur ou e-mail</label>
                <input type="text" id="identifiant" name="identifiant"
                       autocomplete="username" placeholder="pitchou92 ou prenom@exemple.fr" required>

                <label for="mot-de-passe">Mot de passe</label>
                <input type="password" id="mot-de-passe" name="mot_de_passe"
                       autocomplete="current-password" required>

                <div class="options-connexion">
                    <label for="souvenir">
                        <input type="checkbox" id="souvenir" name="souvenir">
                        Se souvenir de moi
                    </label>
                    <button class="lien" type="button" disabled>Mot de passe oublié ?</button>
                </div>

                <button class="bouton bouton-principal" type="submit">Continuer</button>
            </form>

            <p class="inscription">
                Pas encore de compte ?
                <a class="lien" href="inscription.html#form-title">Créer un compte</a>
            </p>
        </section>
    </main>
</body>
</html>
