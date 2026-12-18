<?php
/*
 * Création de compte : page d'inscription de Sidoine (même HTML, même CSS),
 * mais le compte est vraiment enregistré dans la table utilisateurs.
 * Sécurité : requêtes préparées (pas d'injection SQL), mot de passe haché (password_hash),
 * jeton anti-CSRF, et tout ce qui est réaffiché passe par e() (htmlspecialchars).
 */
require_once __DIR__ . '/config/securite.php';

// Déjà connecté : pas besoin de créer un compte
if (isset($_SESSION['utilisateur_id'])) {
    header('Location: compte.php');
    exit;
}

const PROFILS = ['participant', 'organisateur', 'les-deux'];

$valeurs = ['prenom' => '', 'nom' => '', 'pseudo' => '', 'email' => '', 'ville' => '', 'profil' => 'participant'];
$erreurs = [];
$message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!jetonValide()) {
        $message = 'La page a expiré, réessaie.';
    } else {
        $valeurs = [
            'prenom' => champ('prenom', 50),
            'nom' => champ('nom', 50),
            'pseudo' => champ('pseudo', 30),
            'email' => champ('email', 254),
            'ville' => champ('ville', 80),
            'profil' => champ('profil', 20),
        ];
        $motDePasse = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirmation = is_string($_POST['password-confirm'] ?? null) ? $_POST['password-confirm'] : '';

        // Mêmes règles et mêmes messages que inscription.js, revérifiées ici
        // (le JavaScript peut être désactivé ou contourné).
        if (mb_strlen($valeurs['prenom']) < 2) {
            $erreurs['prenom'] = 'Saisis ton prénom (2 caractères minimum).';
        }
        if (mb_strlen($valeurs['nom']) < 2) {
            $erreurs['nom'] = 'Saisis ton nom (2 caractères minimum).';
        }
        if (!preg_match('/^[a-zA-Z0-9._-]{3,30}$/', $valeurs['pseudo'])) {
            $erreurs['pseudo'] = 'De 3 à 30 caractères : lettres sans accents, chiffres, point, tiret ou tiret bas.';
        }
        if (filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL) === false) {
            $erreurs['email'] = 'Saisis une adresse e-mail valide.';
        }
        if (mb_strlen($valeurs['ville']) < 2) {
            $erreurs['ville'] = 'Indique ta ville ou ton code postal.';
        }
        if (!in_array($valeurs['profil'], PROFILS, true)) {
            $valeurs['profil'] = 'participant';
        }
        if (mb_strlen($motDePasse) < 8) {
            $erreurs['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($confirmation === '' || $confirmation !== $motDePasse) {
            $erreurs['password-confirm'] = 'Les deux mots de passe ne correspondent pas.';
        }
        if (!isset($_POST['cgu'])) {
            $erreurs['cgu'] = 'Tu dois accepter les conditions d’utilisation pour t’inscrire.';
        }

        try {
            $pdo = connexionBase();

            // Nom d'utilisateur et e-mail doivent être uniques (requêtes préparées)
            if (!isset($erreurs['pseudo'])) {
                $requete = $pdo->prepare('SELECT 1 FROM utilisateurs WHERE nom_utilisateur = ?');
                $requete->execute([$valeurs['pseudo']]);
                if ($requete->fetch()) {
                    $erreurs['pseudo'] = 'Ce nom d’utilisateur est déjà pris.';
                }
            }
            if (!isset($erreurs['email'])) {
                $requete = $pdo->prepare('SELECT 1 FROM utilisateurs WHERE email = ?');
                $requete->execute([$valeurs['email']]);
                if ($requete->fetch()) {
                    $erreurs['email'] = 'Cette adresse e-mail est déjà associée à un compte.';
                }
            }

            if ($erreurs === []) {
                $requete = $pdo->prepare(
                    'INSERT INTO utilisateurs (nom_utilisateur, email, mot_de_passe_hash, prenom, nom, ville, profil)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $requete->execute([
                    $valeurs['pseudo'],
                    $valeurs['email'],
                    password_hash($motDePasse, PASSWORD_DEFAULT),
                    $valeurs['prenom'],
                    $valeurs['nom'],
                    $valeurs['ville'],
                    $valeurs['profil'],
                ]);

                // Le compte est créé : on connecte directement l'utilisateur
                connecter((int) $pdo->lastInsertId(), $valeurs['pseudo']);
                $_SESSION['bienvenue'] = 'Bienvenue ' . $valeurs['prenom'] . ' ! Ton compte Go Pitchou! est prêt.';
                $retour = $_SESSION['retour'] ?? 'compte.php';
                unset($_SESSION['retour']);
                header('Location: ' . $retour, true, 303);
                exit;
            }
        } catch (PDOException $erreur) {
            baseIndisponible($erreur);
        }

        $message = 'Certains champs comportent des erreurs. Vérifie les informations saisies.';
    }
}

// Message d'erreur d'un champ, et aria-invalid pour l'entourer (CSS de Sidoine)
$erreur = fn (string $champ): string => e($erreurs[$champ] ?? '');
$invalide = fn (string $champ): string => isset($erreurs[$champ]) ? ' aria-invalid="true"' : '';
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Inscription | Go Pitchou!</title>
  <link rel="icon" type="image/png" href="logo.png">
  <link rel="stylesheet" href="recherche-evenements.css">
  <link rel="stylesheet" href="inscription.css">
  <link rel="stylesheet" href="demo.css">
  <script src="inscription.js" defer></script>
</head>
<body class="auth-page">
  <svg class="icon-library" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <symbol id="icon-profile" viewBox="0 0 24 24">
      <circle cx="12" cy="7" r="4"></circle>
      <path d="M4 21a8 8 0 0 1 16 0"></path>
    </symbol>
    <symbol id="icon-back" viewBox="0 0 24 24">
      <path d="m10 5-7 7 7 7M3 12h18"></path>
    </symbol>
    <symbol id="icon-eye" viewBox="0 0 24 24">
      <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"></path>
      <circle cx="12" cy="12" r="3"></circle>
    </symbol>
    <symbol id="icon-eye-off" viewBox="0 0 24 24">
      <path d="M17.9 17.9A10.9 10.9 0 0 1 12 19c-6.5 0-10-7-10-7a18.5 18.5 0 0 1 5.1-5.9M9.9 4.2A10.4 10.4 0 0 1 12 4c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.2 3.2M14.1 14.1a3 3 0 1 1-4.2-4.2M3 3l18 18"></path>
    </symbol>
    <symbol id="icon-check" viewBox="0 0 24 24">
      <path d="m5 12 5 5L20 7"></path>
    </symbol>
  </svg>

  <header class="site-header auth-header">
    <div class="page-width header-top">
      <a class="brand" href="recherche-evenements.php">
        <img src="logo.png" alt="" width="48" height="48">
        <span>go pitchou!</span>
      </a>

      <nav class="site-nav" aria-label="Navigation principale">
        <a href="recherche-evenements.php#resultats">Catalogue</a>
        <a class="button" href="creer-activite.php">Ajouter une activité</a>
        <details class="account-menu">
          <summary class="icon-button" aria-label="Menu du compte">
            <svg class="icon" aria-hidden="true"><use href="#icon-profile"></use></svg>
          </summary>
          <div class="account-menu-links">
            <a href="#form-title">S’inscrire</a>
            <a href="connexion.php">Se connecter</a>
          </div>
        </details>
      </nav>
    </div>
  </header>

  <main class="page-width auth-main">
    <a class="back-link" href="recherche-evenements.php#resultats">
      <svg class="icon" aria-hidden="true"><use href="#icon-back"></use></svg>
      Retour au catalogue
    </a>

    <div class="auth-layout">
      <aside class="auth-intro" aria-labelledby="auth-intro-title">
        <span class="auth-badge">Nouveau sur Go Pitchou!</span>
        <h1 id="auth-intro-title">Rejoins les activités sportives près de chez toi</h1>
        <p>Inscris-toi gratuitement pour réserver ta place aux événements de quartier ou proposer tes propres sessions.</p>

        <ul class="auth-perks">
          <li>
            <span class="perk-icon" aria-hidden="true">
              <svg class="icon"><use href="#icon-check"></use></svg>
            </span>
            <span>Inscription en un clic aux matchs et sorties</span>
          </li>
          <li>
            <span class="perk-icon" aria-hidden="true">
              <svg class="icon"><use href="#icon-check"></use></svg>
            </span>
            <span>Sauvegarde de tes activités favorites</span>
          </li>
          <li>
            <span class="perk-icon" aria-hidden="true">
              <svg class="icon"><use href="#icon-check"></use></svg>
            </span>
            <span>Organisation d’événements locaux ouverte à tous</span>
          </li>
        </ul>
      </aside>

      <section class="auth-panel" aria-labelledby="form-title">
        <h2 id="form-title">Créer un compte</h2>
        <p class="auth-subtitle">Tous les champs marqués d’un astérisque (*) sont obligatoires.</p>

        <div class="form-feedback<?= $message !== null ? ' form-feedback--error' : '' ?>" id="form-feedback" role="status" aria-live="polite"<?= $message === null ? ' hidden' : '' ?>><?= e($message) ?></div>

        <form class="auth-form" id="inscription-form" action="inscription.php" method="post" novalidate>
          <input type="hidden" name="jeton" value="<?= e(jeton()) ?>">
          <div class="form-row">
            <div class="form-field">
              <label for="prenom">Prénom <span aria-hidden="true">*</span></label>
              <input id="prenom" name="prenom" type="text" autocomplete="given-name" placeholder="Ex. Lola" maxlength="50" value="<?= e($valeurs['prenom']) ?>" required<?= $invalide('prenom') ?>>
              <p class="field-error" id="error-prenom" aria-live="polite"><?= $erreur('prenom') ?></p>
            </div>

            <div class="form-field">
              <label for="nom">Nom <span aria-hidden="true">*</span></label>
              <input id="nom" name="nom" type="text" autocomplete="family-name" placeholder="Ex. Martin" maxlength="50" value="<?= e($valeurs['nom']) ?>" required<?= $invalide('nom') ?>>
              <p class="field-error" id="error-nom" aria-live="polite"><?= $erreur('nom') ?></p>
            </div>
          </div>

          <div class="form-row">
          <div class="form-field">
            <label for="pseudo">Nom d’utilisateur <span aria-hidden="true">*</span></label>
            <input id="pseudo" name="pseudo" type="text" autocomplete="username" placeholder="Ex. lola92" maxlength="30" value="<?= e($valeurs['pseudo']) ?>" required<?= $invalide('pseudo') ?>>
            <p class="field-error" id="error-pseudo" aria-live="polite"><?= $erreur('pseudo') ?></p>
          </div>

          <div class="form-field">
            <label for="email">Adresse e-mail <span aria-hidden="true">*</span></label>
            <input id="email" name="email" type="email" autocomplete="email" placeholder="lola.martin@exemple.fr" maxlength="254" value="<?= e($valeurs['email']) ?>" required<?= $invalide('email') ?>>
            <p class="field-error" id="error-email" aria-live="polite"><?= $erreur('email') ?></p>
          </div>
          </div>

          <div class="form-row">
            <div class="form-field">
              <label for="ville">Ville ou code postal <span aria-hidden="true">*</span></label>
              <input id="ville" name="ville" type="text" autocomplete="address-level2" placeholder="Ex. Asnières-sur-Seine (92)" maxlength="80" value="<?= e($valeurs['ville']) ?>" required<?= $invalide('ville') ?>>
              <p class="field-error" id="error-ville" aria-live="polite"><?= $erreur('ville') ?></p>
            </div>

            <div class="form-field">
              <label for="profil">Profil principal</label>
              <select id="profil" name="profil">
                <option value="participant"<?= $valeurs['profil'] === 'participant' ? ' selected' : '' ?>>Participant</option>
                <option value="organisateur"<?= $valeurs['profil'] === 'organisateur' ? ' selected' : '' ?>>Organisateur d’activités</option>
                <option value="les-deux"<?= $valeurs['profil'] === 'les-deux' ? ' selected' : '' ?>>Participant &amp; organisateur</option>
              </select>
            </div>
          </div>

          <div class="form-field">
            <label for="password">Mot de passe <span aria-hidden="true">*</span></label>
            <div class="password-field">
              <input id="password" name="password" type="password" autocomplete="new-password" placeholder="8 caractères minimum" required<?= $invalide('password') ?>>
              <button class="password-toggle" type="button" data-target="password" aria-label="Afficher le mot de passe" aria-pressed="false">
                <svg class="icon" aria-hidden="true"><use href="#icon-eye"></use></svg>
              </button>
            </div>
            <p class="field-error" id="error-password" aria-live="polite"><?= $erreur('password') ?></p>
          </div>

          <div class="form-field">
            <label for="password-confirm">Confirmer le mot de passe <span aria-hidden="true">*</span></label>
            <div class="password-field">
              <input id="password-confirm" name="password-confirm" type="password" autocomplete="new-password" placeholder="Répète ton mot de passe" required<?= $invalide('password-confirm') ?>>
              <button class="password-toggle" type="button" data-target="password-confirm" aria-label="Afficher la confirmation du mot de passe" aria-pressed="false">
                <svg class="icon" aria-hidden="true"><use href="#icon-eye"></use></svg>
              </button>
            </div>
            <p class="field-error" id="error-password-confirm" aria-live="polite"><?= $erreur('password-confirm') ?></p>
          </div>

          <div class="form-checkbox">
            <input id="cgu" name="cgu" type="checkbox" required<?= $invalide('cgu') ?>>
            <label for="cgu">J’accepte les <a href="#cgu-info">conditions générales d’utilisation</a> et la politique de confidentialité de Go Pitchou! <span aria-hidden="true">*</span></label>
          </div>
          <p class="field-error" id="error-cgu" aria-live="polite"><?= $erreur('cgu') ?></p>

          <button class="button button--green auth-submit" type="submit">Créer mon compte</button>
        </form>

        <p class="auth-switch">
          Tu as déjà un compte ? <a href="connexion.php">Se connecter</a>
        </p>
      </section>
    </div>
  </main>

  <footer class="site-footer">
    <div class="page-width footer-content">
      <span class="brand">go pitchou!</span>
      <ul class="footer-links">
        <li><a aria-disabled="true">FAQ</a></li>
        <li><a href="mailto:contact@gopitchou.com">Contact</a></li>
        <li><a id="cgu-info" aria-disabled="true">CGU</a></li>
        <li><a aria-disabled="true">Mentions légales</a></li>
      </ul>
      <a href="mailto:contact@gopitchou.com">contact@gopitchou.com</a>
    </div>
  </footer>
</body>
</html>
