<?php
// Catalogue dynamique (design de Lola : recherche-evenements). Variables : $activites, $motCle, $lieu.
require_once __DIR__ . '/commun/gabarit.php';

// Le mot-clé trouvé dans le texte est entouré de <mark>. Le texte est échappé ici.
function surlignerMotCle(string $texte, string $motCle): string
{
    if ($motCle === '') {
        return echapper($texte);
    }
    $morceaux = preg_split('/(' . preg_quote($motCle, '/') . ')/iu', $texte, -1, PREG_SPLIT_DELIM_CAPTURE);
    $html = '';
    foreach ($morceaux as $i => $morceau) {
        $html .= $i % 2 === 1 ? '<mark>' . echapper($morceau) . '</mark>' : echapper($morceau);
    }
    return $html;
}

$nombre = count($activites);
$titreResultats = $motCle !== ''
    ? $nombre . ' résultat' . ($nombre > 1 ? 's' : '') . ' pour «&nbsp;' . echapper($motCle) . '&nbsp;»'
    : $nombre . ' activité' . ($nombre > 1 ? 's' : '');
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Go Pitchou! | Catalogue</title>
  <link rel="stylesheet" href="public/css/recherche-evenements.css">
  <link rel="stylesheet" href="public/css/mise-en-page.css?v=3">
</head>
<body>
  <?= SPRITE_ICONES ?>

  <header class="site-header">
    <div class="page-width">
      <div class="header-top">
        <a class="brand" href="index.php">
          <img src="public/images/logo.png" alt="" width="48" height="48">
          <span>go pitchou!</span>
        </a>

        <nav class="site-nav" aria-label="Navigation principale">
          <a href="#resultats" aria-current="page">Catalogue</a>
          <?php if (is_file(__DIR__ . '/../Controllers/AvisController.php')): ?>
          <a href="index.php?action=avis">Avis</a>
          <?php endif; ?>
          <?php if (is_file(__DIR__ . '/../Controllers/CarteController.php')): ?>
          <a href="index.php?action=carte">Carte</a>
          <?php endif; ?>
          <?php if (is_file(__DIR__ . '/../Controllers/MessageController.php')): ?>
          <a href="index.php?action=messages">Messages</a>
          <?php endif; ?>
          <a href="index.php?action=connexion">Connexion</a>
          <button class="button" type="button" disabled>Ajouter une activité</button>
          <?php afficherSelecteurCompte(); ?>
        </nav>
      </div>

      <form class="search-bar" method="get" action="index.php" role="search" aria-label="Recherche d’événements">
        <input type="hidden" name="action" value="catalogue">
        <div class="search-field">
          <svg class="icon" aria-hidden="true"><use href="#icon-search"></use></svg>
          <label class="sr-only" for="mot-cle">Mot-clé</label>
          <input id="mot-cle" type="search" name="q" value="<?= echapper($motCle) ?>" placeholder="Foot, brunch, course…">
        </div>

        <div class="search-field">
          <svg class="icon" aria-hidden="true"><use href="#icon-location"></use></svg>
          <label class="sr-only" for="lieu">Lieu</label>
          <input id="lieu" type="text" name="lieu" value="<?= echapper($lieu) ?>" placeholder="Ville ou adresse">
        </div>

        <button class="button" type="submit">Rechercher</button>
      </form>
    </div>
  </header>

  <main class="page-width results" id="resultats">
    <div class="results-header">
      <h1><?= $titreResultats ?></h1>
      <div class="sort">
        <label for="tri">Trier par</label>
        <select id="tri" disabled>
          <option>Date la plus proche</option>
        </select>
      </div>
    </div>

<?php if (!$activites): ?>
    <p>Aucune activité ne correspond à ta recherche. <a href="index.php?action=catalogue">Voir tout le catalogue</a></p>
<?php else: ?>
    <ul class="event-grid">
<?php foreach ($activites as $a):
        $date = new DateTime($a['date_debut']);
        $places = max(0, (int) $a['nb_places_max'] - (int) $a['inscrits']);
        $complet = $places === 0;
        $lieuActivite = $a['ville'] ?: $a['adresse'];
?>
      <li>
        <article class="event-card">
          <div class="event-visual event-visual--<?= echapper($a['couleur']) ?>">
            <div class="event-date"><span><?= echapper(ucfirst(rtrim(MOIS_COURTS[(int) $date->format('n') - 1], '.'))) ?></span><strong><?= $date->format('j') ?></strong></div>
            <svg class="icon event-icon" aria-hidden="true"><use href="#icon-<?= echapper($a['icone']) ?>"></use></svg>
            <button class="icon-button favorite" type="button" aria-label="Ajouter <?= echapper($a['titre']) ?> aux favoris" disabled>
              <svg class="icon" aria-hidden="true"><use href="#icon-heart"></use></svg>
            </button>
          </div>
          <div class="event-content">
            <h2><?php if (is_file(__DIR__ . '/../Controllers/AvisController.php')): ?><a class="event-card-link" href="index.php?action=avis&amp;evenement=<?= (int) $a['id_activite'] ?>"><?= surlignerMotCle($a['titre'], $motCle) ?></a><?php else: ?><?= surlignerMotCle($a['titre'], $motCle) ?><?php endif; ?></h2>
            <p class="event-details"><?= echapper(dateCourteAvecJour($a['date_debut'])) ?> · <time datetime="<?= $date->format('H:i') ?>"><?= echapper(heure($a['date_debut'])) ?></time> · <?= echapper($lieuActivite) ?></p>
            <div class="event-actions">
<?php if ($a['passee']): ?>
              <p>Terminée</p>
              <?php if (is_file(__DIR__ . '/../Controllers/AvisController.php')): ?>
              <a class="button" href="index.php?action=avis&amp;evenement=<?= (int) $a['id_activite'] ?>">Voir les avis</a>
<?php endif; ?>
<?php elseif ($complet): ?>
              <p>Complet</p>
              <button class="button button--waiting" type="button" disabled>Liste d’attente</button>
<?php else: ?>
              <p><?= $places ?> place<?= $places > 1 ? 's' : '' ?> restante<?= $places > 1 ? 's' : '' ?></p>
              <button class="button" type="button" disabled>S’inscrire</button>
<?php endif; ?>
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
<?php afficherFinPage(); ?>
