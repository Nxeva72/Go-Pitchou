<?php
/*
 * Catalogue des activités (maquette de Lola) : les activités viennent de la base,
 * la barre de recherche fonctionne et le bouton « S'inscrire » inscrit vraiment l'utilisateur connecté.
 */
require_once __DIR__ . '/config/activites.php';

// Paramètres de l'adresse : texte uniquement (pas de tableau), 50 caractères maximum
$lire = function (string $nom): string {
    $valeur = $_GET[$nom] ?? '';
    return is_string($valeur) && mb_check_encoding($valeur, 'UTF-8') ? mb_substr(trim($valeur), 0, 50) : '';
};
$motCle = $lire('q');
$lieu = $lire('lieu');
$tri = $lire('tri') === 'places' ? 'places' : 'date';

try {
    $activites = chercherActivites(connexionBase(), $motCle, $lieu, $tri);
} catch (PDOException $erreur) {
    baseIndisponible($erreur);
}

$nombre = count($activites);
$recherche = array_filter(['q' => $motCle, 'lieu' => $lieu, 'tri' => $tri === 'places' ? 'places' : ''], fn ($v) => $v !== '');
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Recherche d’événements | Go Pitchou!</title>
  <link rel="icon" type="image/png" href="logo.png">
  <link rel="stylesheet" href="recherche-evenements.css">
  <link rel="stylesheet" href="demo.css">
</head>
<body>
<?php require __DIR__ . '/inclus/icones.php'; ?>

  <header class="site-header">
    <div class="page-width">
      <div class="header-top">
        <a class="brand" href="recherche-evenements.php">
          <img src="logo.png" alt="" width="48" height="48">
          go pitchou!
        </a>

        <nav class="site-nav" aria-label="Navigation principale">
          <a href="recherche-evenements.php#resultats">Catalogue</a>
          <button class="button" type="button" disabled>Ajouter une activité</button>
          <?php afficherMenuCompte(); ?>
        </nav>
      </div>

      <form class="search-bar" role="search" aria-label="Recherche d’événements" method="get" action="recherche-evenements.php">
        <div class="search-field">
          <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="10.5" cy="10.5" r="7"></circle>
            <path d="m16 16 5 5"></path>
          </svg>
          <input id="mot-cle" type="search" name="q" value="<?= e($motCle) ?>" placeholder="Foot, cuisine, lecture…" aria-label="Mot-clé" maxlength="50">
        </div>

        <div class="search-field">
          <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M18 10c0 4-6 10-6 10S6 14 6 10a6 6 0 1 1 12 0Z"></path>
            <circle cx="12" cy="10" r="1.5"></circle>
          </svg>
          <input id="lieu" type="text" name="lieu" value="<?= e($lieu) ?>" placeholder="Ville, code postal ou département" aria-label="Lieu" maxlength="50">
        </div>

        <button class="button" type="submit">Rechercher</button>
      </form>
    </div>
  </header>

  <main class="page-width results" id="resultats">
    <?php afficherMessage(); ?>

    <div class="results-header">
      <h1>
        <?= $nombre ?> <?= $motCle !== '' ? 'résultat' : 'activité' ?><?= $nombre > 1 ? 's' : '' ?>
        <?php if ($motCle !== ''): ?>pour «&nbsp;<?= e($motCle) ?>&nbsp;»<?php else: ?>à venir<?php endif; ?>
      </h1>
      <form class="sort" method="get" action="recherche-evenements.php">
        <?php if ($motCle !== ''): ?><input type="hidden" name="q" value="<?= e($motCle) ?>"><?php endif; ?>
        <?php if ($lieu !== ''): ?><input type="hidden" name="lieu" value="<?= e($lieu) ?>"><?php endif; ?>
        <label for="tri">Trier par</label>
        <select id="tri" name="tri" onchange="this.form.submit()">
          <option value="date"<?= $tri === 'date' ? ' selected' : '' ?>>Date la plus proche</option>
          <option value="places"<?= $tri === 'places' ? ' selected' : '' ?>>Places disponibles</option>
        </select>
        <noscript><button class="button" type="submit">Trier</button></noscript>
      </form>
    </div>

    <?php if ($nombre === 0): ?>
      <section class="message-vide">
        <h2>Aucune activité ne correspond à ta recherche</h2>
        <p>Essaie un autre mot-clé, une autre ville ou un département (par exemple 92).</p>
        <a class="button" href="recherche-evenements.php#resultats">Voir toutes les activités</a>
      </section>
    <?php else: ?>
      <ul class="event-grid">
        <?php foreach ($activites as $a): ?>
          <?php $places = placesRestantes($a); ?>
          <li>
            <article class="event-card">
              <div class="event-visual event-visual--<?= couleurActivite($a) ?>">
                <div class="event-date"><?= moisPastille($a['date_debut']) ?><strong><?= jour($a['date_debut']) ?></strong></div>
                <svg class="icon event-icon" aria-hidden="true"><use href="#icon-<?= iconeActivite($a) ?>"></use></svg>
                <button class="icon-button favorite" type="button" aria-label="Ajouter <?= e($a['titre']) ?> aux favoris" disabled>
                  <svg class="icon" aria-hidden="true"><use href="#icon-heart"></use></svg>
                </button>
              </div>

              <div class="event-content">
                <h2><a class="event-card-link" href="detail-evenement.php?id=<?= (int) $a['id_activite'] ?>"><?= surligner($a['titre'], $motCle) ?></a></h2>
                <p class="event-details"><?= dateCourte($a['date_debut']) ?> · <time datetime="<?= heure($a['date_debut']) ?>"><?= heure($a['date_debut']) ?></time> · <?= e(villeSansCodePostal($a['ville'])) ?></p>
                <div class="event-actions">
                  <p>
                    <?php if ($a['est_inscrit']): ?>
                      <strong>Tu es inscrit ✓</strong>
                    <?php elseif ($places === 0): ?>
                      Complet
                    <?php else: ?>
                      <?= $places ?> place<?= $places > 1 ? 's' : '' ?> restante<?= $places > 1 ? 's' : '' ?>
                    <?php endif; ?>
                  </p>
                  <?php afficherBoutonParticipation($a, 'catalogue', $recherche); ?>
                </div>
              </div>
            </article>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <aside class="suggestion" aria-labelledby="titre-suggestion">
      <div>
        <h2 id="titre-suggestion">Tu n'as pas trouvé ton bonheur ?</h2>
        <p>Crée ton activité ! D'autres la cherchent peut-être aussi.</p>
      </div>
      <button class="button button--green" type="button" disabled>Proposer une activité</button>
    </aside>
  </main>

<?php require __DIR__ . '/inclus/pied.php'; ?>
</body>
</html>
