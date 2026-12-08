<?php
// Page Carte : seulement de l'affichage. $evenements vient de CarteController.
if (!isset($evenements)) {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/commun/gabarit.php';

$scripts = [
    '<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js" defer></script>',
    '<script src="public/js/outils-interface.js?v=3" defer></script>',
    '<script src="public/js/recherche-carte.js?v=3" defer></script>',
    '<script src="public/js/carte-leaflet.js?v=3" defer></script>',
    '<script src="public/js/geolocalisation.js?v=3" defer></script>',
    // Les événements lus en base, donnés au JavaScript. JSON_HEX_* empêche de sortir de la balise <script>.
    '<script>const EVENEMENTS = ' . json_encode($evenements, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>',
    '<script src="public/js/carte.js?v=3" defer></script>',
];
$feuillesStyle = [
    '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css">',
    '<link rel="stylesheet" href="public/css/carte.css?v=3">',
];
afficherDebutPage('Carte des événements', 'carte', $feuillesStyle, $scripts);
?>
    <div class="page-head">
      <h1>Carte des événements</h1>
    </div>

    <form class="search-bar" id="search-form" role="search" aria-label="Rechercher sur la carte">
      <div class="search-field">
        <svg class="icon" aria-hidden="true"><use href="#icon-search"></use></svg>
        <label class="sr-only" for="mot-cle">Mot-clé</label>
        <input id="mot-cle" type="search" placeholder="Foot, footing, brunch…" autocomplete="off" aria-controls="suggest-mot-cle">
        <button class="clear-button" type="button" aria-label="Effacer le mot-clé" hidden>
          <svg class="icon" aria-hidden="true"><use href="#icon-close"></use></svg>
        </button>
        <ul class="suggestions" id="suggest-mot-cle" hidden></ul>
      </div>

      <div class="search-field">
        <svg class="icon" aria-hidden="true"><use href="#icon-location"></use></svg>
        <label class="sr-only" for="lieu">Lieu</label>
        <input id="lieu" type="text" placeholder="Ville ou code postal" autocomplete="off" aria-controls="suggest-lieu">
        <button class="clear-button" type="button" aria-label="Effacer le lieu" hidden>
          <svg class="icon" aria-hidden="true"><use href="#icon-close"></use></svg>
        </button>
        <ul class="suggestions" id="suggest-lieu" hidden></ul>
      </div>

      <button class="button" type="submit">Rechercher</button>
    </form>

    <div class="map-toolbar">
      <div class="filters" role="group" aria-label="Filtrer par date">
        <button class="filter" type="button" data-status="all" aria-pressed="true">Tous</button>
        <button class="filter" type="button" data-status="upcoming" aria-pressed="false">À venir</button>
        <button class="filter" type="button" data-status="past" aria-pressed="false">Terminés</button>
      </div>
    </div>

    <div class="map-layout">
      <div class="map-info">
        <p class="result-count" id="result-count" aria-live="polite"></p>
        <p class="locate-status" id="locate-status" role="status"></p>
      </div>
      <div class="sort list-sort">
        <label for="sort-select">Trier par</label>
        <select id="sort-select"></select>
      </div>
      <div class="map-frame">
        <div class="map" id="map" role="region" aria-label="Carte des lieux de rendez-vous"></div>
        <button class="icon-button locate-button" id="locate-button" type="button" aria-label="Ma position" title="Ma position">
          <svg class="icon" aria-hidden="true"><use href="#icon-locate"></use></svg>
        </button>
      </div>
      <section class="panel" aria-labelledby="list-title">
        <h2 id="list-title">Lieux de rendez-vous</h2>
        <ul class="map-list" id="event-list"></ul>
      </section>
    </div>
<?php afficherFinPage(); ?>
