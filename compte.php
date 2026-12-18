<?php
/*
 * Page « Mon compte » : montre que l'utilisateur est bien connecté (données lues dans la base).
 * On y arrive après la connexion ou après la création du compte.
 */
require_once __DIR__ . '/config/activites.php';

if (!isset($_SESSION['utilisateur_id'])) {
    header('Location: connexion.php');
    exit;
}

try {
    // Requête préparée : l'id vient de la session, jamais de l'URL
    $requete = connexionBase()->prepare(
        'SELECT nom_utilisateur, email, prenom, nom, ville, profil FROM utilisateurs WHERE id = ?'
    );
    $requete->execute([(int) $_SESSION['utilisateur_id']]);
    $utilisateur = $requete->fetch();
    $mesActivites = $utilisateur ? activitesDe(connexionBase(), (int) $_SESSION['utilisateur_id']) : [];
    $mesOrganisations = $utilisateur ? activitesOrganiseesPar(connexionBase(), (int) $_SESSION['utilisateur_id']) : [];
} catch (PDOException $erreur) {
    baseIndisponible($erreur);
}

// Compte supprimé entre-temps : on déconnecte
if ($utilisateur === false) {
    $_SESSION = [];
    session_destroy();
    header('Location: connexion.php');
    exit;
}

// Message affiché une seule fois, juste après la création du compte
$bienvenue = $_SESSION['bienvenue'] ?? null;
unset($_SESSION['bienvenue']);

$profils = ['participant' => 'Participant', 'organisateur' => 'Organisateur d’activités', 'les-deux' => 'Participant & organisateur'];
$nomAffiche = $utilisateur['prenom'] !== '' ? $utilisateur['prenom'] : $utilisateur['nom_utilisateur'];
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mon compte | Go Pitchou!</title>
  <link rel="icon" type="image/png" href="logo.png">
  <link rel="stylesheet" href="recherche-evenements.css">
  <link rel="stylesheet" href="inscription.css">
  <link rel="stylesheet" href="demo.css">
  <style>
    .compte-panel { width: min(100%, 34rem); margin-inline: auto; }
    .compte-infos { display: grid; gap: 0.75rem; margin-block: 1.5rem; }
    .compte-infos div { display: flex; justify-content: space-between; gap: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--line, #e3dfc8); }
    .compte-infos dt { color: var(--muted); }
    .compte-infos dd { margin: 0; font-weight: 600; text-align: right; }
    .compte-actions { display: flex; flex-wrap: wrap; gap: 0.75rem; margin-top: 1.75rem; }
    .compte-actions form { margin: 0; }
    .mes-activites { margin-top: 2rem; }
    .mes-activites h2 { font-size: 1.25rem; margin-bottom: 0.75rem; }
    .mes-activites ul { display: grid; gap: 0.75rem; margin: 0; padding: 0; list-style: none; }
    .mes-activites li { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.875rem 1rem; border-radius: 1rem; background: var(--background); }
    .mes-activites li a { font-weight: 700; color: var(--ink); }
    .mes-activites li span { display: block; color: var(--muted); font-size: 0.875rem; }
    .compte-actions .button { min-height: 3.25rem; padding-inline: 1.75rem; display: inline-flex; align-items: center; text-decoration: none; cursor: pointer; }
  </style>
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
        <a class="icon-button" href="compte.php" aria-label="Mon compte" aria-current="page">
          <svg class="icon" aria-hidden="true"><use href="#icon-profile"></use></svg>
        </a>
      </nav>
    </div>
  </header>

  <main class="page-width auth-main">
    <a class="back-link" href="recherche-evenements.php#resultats">
      <svg class="icon" aria-hidden="true"><use href="#icon-back"></use></svg>
      Retour au catalogue
    </a>

    <?php afficherMessage(); ?>

    <section class="auth-panel compte-panel" aria-labelledby="titre-compte">
      <h1 id="titre-compte">Bonjour <?= e($nomAffiche) ?> !</h1>
      <p class="auth-subtitle">Tu es connecté à Go Pitchou!</p>

      <?php if ($bienvenue !== null): ?>
        <div class="form-feedback form-feedback--success" role="status"><?= e($bienvenue) ?></div>
      <?php endif; ?>

      <dl class="compte-infos">
        <div><dt>Nom d’utilisateur</dt><dd><?= e($utilisateur['nom_utilisateur']) ?></dd></div>
        <div><dt>Adresse e-mail</dt><dd><?= e($utilisateur['email']) ?></dd></div>
        <?php if ($utilisateur['prenom'] !== '' || $utilisateur['nom'] !== ''): ?>
          <div><dt>Nom</dt><dd><?= e(trim($utilisateur['prenom'] . ' ' . $utilisateur['nom'])) ?></dd></div>
        <?php endif; ?>
        <?php if ($utilisateur['ville'] !== ''): ?>
          <div><dt>Ville</dt><dd><?= e($utilisateur['ville']) ?></dd></div>
        <?php endif; ?>
        <div><dt>Profil</dt><dd><?= e($profils[$utilisateur['profil']] ?? 'Participant') ?></dd></div>
      </dl>

      <section class="mes-activites" aria-labelledby="titre-activites">
        <h2 id="titre-activites">Mes activités (<?= count($mesActivites) ?>)</h2>
        <?php if ($mesActivites === []): ?>
          <p class="auth-subtitle">Tu n’es inscrit à aucune activité pour l’instant. Va voir le catalogue !</p>
        <?php else: ?>
          <ul>
            <?php foreach ($mesActivites as $a): ?>
              <li>
                <div>
                  <a href="detail-evenement.php?id=<?= (int) $a['id_activite'] ?>"><?= e($a['titre']) ?></a>
                  <span><?= dateCourte($a['date_debut']) ?> · <?= heure($a['date_debut']) ?> · <?= e(villeSansCodePostal($a['ville'])) ?></span>
                </div>
                <?php if (strtotime($a['date_debut']) >= time()): ?>
                  <?php afficherBoutonParticipation($a, 'compte'); ?>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>

      <?php if ($mesOrganisations !== [] || in_array($utilisateur['profil'], ['organisateur', 'les-deux'], true)): ?>
        <section class="mes-activites" aria-labelledby="titre-organise">
          <h2 id="titre-organise">Activités que j’organise (<?= count($mesOrganisations) ?>)</h2>
          <?php if ($mesOrganisations === []): ?>
            <p class="auth-subtitle">Tu n’as pas encore créé d’activité. <a href="creer-activite.php">Proposer une activité</a></p>
          <?php else: ?>
            <ul>
              <?php foreach ($mesOrganisations as $a): ?>
                <li>
                  <div>
                    <a href="detail-evenement.php?id=<?= (int) $a['id_activite'] ?>"><?= e($a['titre']) ?></a>
                    <span><?= dateCourte($a['date_debut']) ?> · <?= heure($a['date_debut']) ?> · <?= count($a['participants']) ?>/<?= (int) $a['nb_places_max'] ?> inscrits</span>
                    <span><?= $a['participants'] === [] ? 'Personne pour l’instant' : 'Inscrits : ' . e(implode(', ', $a['participants'])) ?></span>
                  </div>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </section>
      <?php endif; ?>

      <div class="compte-actions">
        <a class="button button--green" href="recherche-evenements.php#resultats">Voir le catalogue</a>
        <form action="deconnexion.php" method="post">
          <input type="hidden" name="jeton" value="<?= e(jeton()) ?>">
          <button class="button" type="submit">Se déconnecter</button>
        </form>
      </div>
    </section>
  </main>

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
