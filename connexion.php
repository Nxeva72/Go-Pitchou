<?php
/*
 * Page de connexion (Tristan) : vérifie l'e-mail et le mot de passe dans la table utilisateurs.
 * Sécurité : requête préparée (pas d'injection SQL), password_verify, jeton anti-CSRF,
 * même message d'erreur si l'e-mail ou le mot de passe est faux, affichage échappé avec e().
 */
require_once __DIR__ . '/config/securite.php';

// Déjà connecté : on va directement sur la page du compte
if (isset($_SESSION['utilisateur_id'])) {
    header('Location: compte.php');
    exit;
}

$erreur = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = champ('email', 254);
    $motDePasse = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!jetonValide()) {
        $erreur = 'La page a expiré, réessaie.';
    } else {
        try {
            // On cherche l'utilisateur par son e-mail (requête préparée : pas d'injection SQL)
            $requete = connexionBase()->prepare(
                'SELECT id, nom_utilisateur, mot_de_passe_hash FROM utilisateurs WHERE email = ?'
            );
            $requete->execute([$email]);
            $utilisateur = $requete->fetch();
        } catch (PDOException $e) {
            baseIndisponible($e);
        }

        // password_verify compare le mot de passe saisi avec le hash stocké en base
        if ($utilisateur && password_verify($motDePasse, $utilisateur['mot_de_passe_hash'])) {
            connecter((int) $utilisateur['id'], $utilisateur['nom_utilisateur']);
            // Si on venait d'un bouton « S'inscrire », on y retourne (adresse fixée par participer.php)
            $retour = $_SESSION['retour'] ?? 'compte.php';
            unset($_SESSION['retour']);
            header('Location: ' . $retour, true, 303);
            exit;
        }

        // Même message dans les deux cas pour ne pas révéler si l'e-mail existe
        $erreur = 'E-mail ou mot de passe incorrect.';
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion | Go Pitchou!</title>
  <link rel="icon" type="image/png" href="logo.png">
  <link rel="stylesheet" href="connexion.css">
</head>
<body class="auth-page">

  <!--
    Bibliothèque d'icônes (SVG), invisible sur la page.
    - <symbol> : un modèle d'icône qu'on pourra réutiliser plus bas avec <use>
    - <circle> : dessine un cercle (ici la tête du bonhomme)
    - <path>   : dessine une forme avec des coordonnées (ici le corps, ou la flèche)
  -->
  <svg class="icon-library" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <symbol id="icon-profile" viewBox="0 0 24 24">
      <circle cx="12" cy="7" r="4"></circle>
      <path d="M4 21a8 8 0 0 1 16 0"></path>
    </symbol>
    <symbol id="icon-back" viewBox="0 0 24 24">
      <path d="m10 5-7 7 7 7M3 12h18"></path>
    </symbol>
  </svg>

  <!-- En-tête : logo + navigation -->
  <header class="site-header auth-header">
    <div class="page-width header-top">
      <a class="brand" href="recherche-evenements.php">
        <img src="logo.png" alt="logo" width="48" height="48">
        <span>go pitchou!</span>
      </a>

      <nav class="site-nav" aria-label="Navigation principale">
        <a href="recherche-evenements.php#resultats">Catalogue</a>
        
        <button class="icon-button" type="button" aria-label="Mon profil" disabled>
          <!-- <use> affiche l'icône "icon-profile" définie tout en haut -->
          <svg class="icon" aria-hidden="true"><use href="#icon-profile"></use></svg>
        </button>
      </nav>
    </div>
  </header>

  <!-- Contenu principal -->
  <main class="page-width auth-main">
    <a class="back-link" href="recherche-evenements.php#resultats">
      <svg class="icon" aria-hidden="true"><use href="#icon-back"></use></svg>
      Retour au catalogue
    </a>

    <section class="auth-panel" aria-labelledby="form-title">
      <h1 id="form-title">Connexion</h1>
      <p class="auth-subtitle">Content de te revoir ! Connecte-toi pour retrouver tes activités.</p>

      <form class="auth-form" action="connexion.php" method="post">
        <input type="hidden" name="jeton" value="<?= e(jeton()) ?>">
        <?php afficherMessage(); ?>
        <?php if ($erreur !== ''): ?>
          <p class="form-error" role="alert"><?= e($erreur) ?></p>
        <?php endif; ?>

        <div class="form-field">
          <label for="email">Adresse e-mail</label>
          <input id="email" name="email" type="email" autocomplete="email" placeholder="lola.martin@exemple.fr" value="<?= e($email) ?>" required>
        </div>

        <div class="form-field">
          <label for="password">Mot de passe</label>
          <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Ton mot de passe" required>
        </div>

        <button class="button button--green auth-submit" type="submit">Se connecter</button>
      </form>

      <p class="auth-switch">
        Pas encore de compte ? <a href="inscription.php">Créer un compte</a>
      </p>
    </section>
  </main>

  <!-- Pied de page -->
  <footer class="site-footer">
    <div class="page-width footer-content">
      <span class="brand">go pitchou!</span>
      <ul class="footer-links">
        <li><a aria-disabled="true">FAQ</a></li>
        <li><a href="mailto:contact@gopitchou.com">Contact</a></li>
        <li><a aria-disabled="true">CGU</a></li>
        <li><a aria-disabled="true">Mentions légales</a></li>
      </ul>
      <a href="mailto:contact@gopitchou.com">contact@gopitchou.com</a>
    </div>
  </footer>
</body>
</html>
