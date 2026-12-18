<?php
/*
 * Détail d'une activité (maquette de Lola) : lu dans la base à partir de ?id=…
 * Montre les places restantes, les inscrits et le bouton « S'inscrire » / « Se désinscrire ».
 */
require_once __DIR__ . '/config/activites.php';

$id = $_GET['id'] ?? '';
$activite = false;
$participants = [];

try {
    // L'id doit être un nombre entier : sinon, « Événement introuvable »
    if (is_string($id) && ctype_digit($id)) {
        $pdo = connexionBase();
        $activite = trouverActivite($pdo, (int) $id);
        if ($activite !== false) {
            $participants = listerParticipants($pdo, (int) $id);
        }
    }
} catch (PDOException $erreur) {
    baseIndisponible($erreur);
}

if ($activite === false) {
    http_response_code(404);
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $activite ? e($activite['titre']) : 'Événement introuvable' ?> | Go Pitchou!</title>
  <link rel="icon" type="image/png" href="logo.png">
  <link rel="stylesheet" href="recherche-evenements.css">
  <link rel="stylesheet" href="detail-evenement.css">
  <link rel="stylesheet" href="demo.css">
</head>
<body class="detail-page">
<?php require __DIR__ . '/inclus/icones.php'; ?>

  <header class="site-header detail-header">
    <div class="page-width header-top">
      <a class="brand" href="recherche-evenements.php">
        <img src="logo.png" alt="" width="48" height="48">
        go pitchou!
      </a>

      <nav class="site-nav" aria-label="Navigation principale">
        <a href="recherche-evenements.php#resultats">Catalogue</a>
        <a class="button" href="creer-activite.php">Ajouter une activité</a>
        <?php afficherMenuCompte(); ?>
      </nav>
    </div>
  </header>

  <main class="page-width detail-main">
    <a class="back-link" href="recherche-evenements.php#resultats">
      <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
        <path d="m10 5-7 7 7 7M3 12h18"></path>
      </svg>
      Retour aux résultats
    </a>

    <?php afficherMessage(); ?>

    <?php if ($activite === false): ?>
      <section class="detail-panel" id="event-not-found">
        <h1>Événement introuvable</h1>
        <p>Choisissez un événement dans le catalogue pour consulter ses détails.</p>
      </section>
    <?php else: ?>
      <?php
      $places = placesRestantes($activite);
      $passee = strtotime($activite['date_debut']) < time();
      ?>
      <article id="event-detail" aria-labelledby="event-title">
        <header class="detail-hero">
          <div class="detail-heading">
            <h1 id="event-title"><?= e($activite['titre']) ?></h1>
            <p>Organisé par <strong><?= e($activite['organisateur']) ?></strong></p>
          </div>
          <div class="detail-hero-visual event-visual--<?= couleurActivite($activite) ?>" aria-hidden="true">
            <svg class="icon event-icon"><use href="#icon-<?= iconeActivite($activite) ?>"></use></svg>
          </div>
        </header>

        <div class="detail-grid">
          <section class="detail-panel detail-info" aria-labelledby="info-title">
            <h2 id="info-title">Informations pratiques</h2>
            <dl class="detail-facts">
              <div class="detail-fact">
                <dt><svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                  <rect x="3" y="5" width="18" height="16" rx="3"></rect>
                  <path d="M7 3v4m10-4v4M3 10h18"></path>
                </svg> Date</dt>
                <dd><time datetime="<?= e(substr($activite['date_debut'], 0, 10)) ?>"><?= dateLongue($activite['date_debut']) ?></time></dd>
              </div>
              <div class="detail-fact">
                <dt><svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                  <circle cx="12" cy="12" r="9"></circle>
                  <path d="M12 7v5l3 2"></path>
                </svg> Heure</dt>
                <dd><time datetime="<?= heure($activite['date_debut']) ?>"><?= heure($activite['date_debut']) ?></time></dd>
              </div>
              <div class="detail-fact">
                <dt><svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M18 10c0 4-6 10-6 10S6 14 6 10a6 6 0 1 1 12 0Z"></path>
                  <circle cx="12" cy="10" r="1.5"></circle>
                </svg> Adresse</dt>
                <dd><?= e($activite['adresse']) ?><br><?= e($activite['ville']) ?></dd>
              </div>
              <div class="detail-fact">
                <dt><svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M20 3h-7L3 13a2 2 0 0 0 0 3l5 5a2 2 0 0 0 3 0L21 11V4a1 1 0 0 0-1-1Z"></path>
                  <circle cx="16.5" cy="7.5" r="1"></circle>
                </svg> Tarif</dt>
                <dd><span class="price-badge">Gratuit</span></dd>
              </div>
              <div class="detail-fact">
                <dt><svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                  <circle cx="9" cy="7.5" r="3"></circle>
                  <path d="M3 20v-1a6 6 0 0 1 12 0v1M16 5a3 3 0 0 1 0 5.5m2 3a5 5 0 0 1 3 4.5v2"></path>
                </svg> Places restantes</dt>
                <dd><?= $places === 0 ? '0 (complet)' : $places ?> sur <?= (int) $activite['nb_places_max'] ?></dd>
              </div>
            </dl>
          </section>

          <div class="detail-story">
            <section class="detail-panel" aria-labelledby="description-title">
              <h2 id="description-title">À propos de l’événement</h2>
              <p class="detail-description"><?= e($activite['description'] ?: 'L’organisateur n’a pas encore ajouté de description.') ?></p>
            </section>

            <section class="detail-panel" aria-labelledby="participation-title">
              <h2 id="participation-title">Participer</h2>
              <?php if ($passee): ?>
                <p>Cette activité a déjà eu lieu.</p>
              <?php else: ?>
                <p>
                  <?php if ((int) $activite['id_organisateur'] === (int) ($_SESSION['utilisateur_id'] ?? 0)): ?>
                    <strong>Tu organises cette activité.</strong>
                  <?php elseif ($activite['est_inscrit']): ?>
                    <strong>Tu es inscrit à cette activité ✓</strong>
                  <?php elseif (!isset($_SESSION['utilisateur_id'])): ?>
                    Connecte-toi pour réserver ta place.
                  <?php elseif ($places === 0): ?>
                    C’est complet pour le moment.
                  <?php else: ?>
                    Il reste <?= $places ?> place<?= $places > 1 ? 's' : '' ?>.
                  <?php endif; ?>
                </p>
                <div class="detail-actions">
                  <?php afficherBoutonParticipation($activite, 'detail'); ?>
                </div>
              <?php endif; ?>

              <?php if ((int) $activite['id_organisateur'] === (int) ($_SESSION['utilisateur_id'] ?? 0)): ?>
                <form class="detail-actions" action="participer.php" method="post"
                      onsubmit="return confirm('Supprimer cette activité ? Les inscriptions seront aussi supprimées.');">
                  <input type="hidden" name="jeton" value="<?= e(jeton()) ?>">
                  <input type="hidden" name="id_activite" value="<?= (int) $activite['id_activite'] ?>">
                  <input type="hidden" name="choix" value="supprimer">
                  <input type="hidden" name="depuis" value="detail">
                  <button class="button button--danger" type="submit">Supprimer l’activité</button>
                </form>
              <?php endif; ?>

              <?php if ($activite['est_inscrit'] || (int) $activite['id_organisateur'] === (int) ($_SESSION['utilisateur_id'] ?? 0)): ?>
                <p class="detail-actions"><a class="button button--green" href="messagerie.php?groupe=<?= (int) $activite['id_activite'] ?>">Discuter avec le groupe</a></p>
              <?php endif; ?>

              <h3 class="participants-titre">Inscrits (<?= count($participants) ?>)</h3>
              <?php if ($participants === []): ?>
                <p>Personne pour l’instant : sois le premier !</p>
              <?php else: ?>
                <ul class="participants">
                  <?php foreach ($participants as $pseudo): ?>
                    <li><?= e($pseudo) ?></li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </section>
          </div>
        </div>
      </article>
    <?php endif; ?>
  </main>

<?php require __DIR__ . '/inclus/pied.php'; ?>
</body>
</html>
