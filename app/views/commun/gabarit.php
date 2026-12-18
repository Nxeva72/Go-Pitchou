<?php
// Gabarit commun des pages Avis et Carte : début de page (<head>, bandeau), fin de page (pied) et pictogrammes.
// Utilisation :   afficherDebutPage('Titre', 'avis', $feuillesStyle, $scripts);
//                 ... contenu de la page ...
//                 afficherFinPage();
require_once __DIR__ . '/../../outils.php';

// $pageCourante : 'avis' ou 'carte' (souligne le bon lien du menu).
// $feuillesStyle et $scripts : lignes HTML <link> / <script> propres à la page.
function afficherDebutPage(string $titre, string $pageCourante, array $feuillesStyle, array $scripts): void
{
    $lien = fn(string $texte, string $adresse, string $page) =>
        '<a href="' . $adresse . '"' . ($page === $pageCourante ? ' aria-current="page"' : '') . '>' . $texte . '</a>';
    ?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= echapper($titre) ?> | Go Pitchou!</title>
  <link rel="stylesheet" href="public/css/recherche-evenements.css">
  <link rel="stylesheet" href="public/css/mise-en-page.css?v=3">
<?= implode("\n", array_map(fn($ligne) => '  ' . $ligne, array_merge($feuillesStyle, $scripts))) ?>

</head>
<body class="app-page">
  <?= SPRITE_ICONES ?>

  <header class="site-header compact-header">
    <div class="page-width header-top">
      <a class="brand" href="index.php">
        <img src="public/images/logo.png" alt="" width="48" height="48">
        <span>go pitchou!</span>
      </a>

      <nav class="site-nav" aria-label="Navigation principale">
        <a href="index.php?action=catalogue#resultats">Catalogue</a>
        <?php if (is_file(__DIR__ . '/../../Controllers/MessageController.php')): ?>
            <?= $lien('Messages', 'index.php?action=messages', 'messages') ?>
        <?php endif; ?>
        <?php if (is_file(__DIR__ . '/../../Controllers/AvisController.php')): ?>
            <?= $lien('Avis', 'index.php?action=avis', 'avis') ?>
        <?php endif; ?>
        <?php if (is_file(__DIR__ . '/../../Controllers/CarteController.php')): ?>
            <?= $lien('Carte', 'index.php?action=carte', 'carte') ?>
        <?php endif; ?>
        <a href="index.php?action=connexion">Connexion</a>

        <button class="button" type="button" disabled>Ajouter une activité</button>
        <?php afficherSelecteurCompte(); ?>

      </nav>
    </div>
  </header>

  <main class="page-width app-main">
<?php
}

// Menu « Changer de compte » (pas de mot de passe, ordinateur local seulement : voir CompteController).
// shortcut: lit la base depuis la vue, à remplacer par la vraie connexion quand elle sera prête.
function afficherSelecteurCompte(): void
{
    if (!ordinateurLocal()) {
        return;
    }
    require_once __DIR__ . '/../../../config/database.php';
    require_once __DIR__ . '/../../Models/Membre.php';
    $comptes = (new Membre(connexionBase()))->lister();
    $courant = (int) ($_SESSION['utilisateur_id'] ?? 0);
    ?>
<form class="selecteur-compte" method="post" action="index.php?action=changer-compte">
  <input type="hidden" name="jeton" value="<?= echapper(jetonCsrf()) ?>">
  <input type="hidden" name="retour" value="<?= echapper($_SERVER['REQUEST_URI'] ?? 'index.php') ?>">
  <label class="sr-only" for="compte">Compte</label>
  <select id="compte" name="utilisateur_id" onchange="this.form.submit()">
    <option value="0">Visiteur (déconnecté)</option>
<?php foreach ($comptes as $c): ?>
    <option value="<?= (int) $c['id'] ?>"<?= (int) $c['id'] === $courant ? ' selected' : '' ?>><?= echapper($c['pseudo']) ?> (<?= echapper($c['role']) ?>)</option>
<?php endforeach; ?>
  </select>
  <noscript><button class="button" type="submit">OK</button></noscript>
</form>
<?php
}

// $apresPied : HTML à placer après le pied de page (ex. la fenêtre de photo en grand).
function afficherFinPage(string $apresPied = ''): void
{
    ?>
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
<?= $apresPied ?>
</body>
</html>
<?php
}

// Une icône = un <symbol> utilisé avec <use href="#icon-nom">.
const SPRITE_ICONES = <<<'SVG'
<svg class="icon-library" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
  <symbol id="icon-search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="7"></circle><path d="m16 16 5 5"></path></symbol>
  <symbol id="icon-location" viewBox="0 0 24 24"><path d="M18 10c0 4-6 10-6 10S6 14 6 10a6 6 0 1 1 12 0Z"></path><circle cx="12" cy="10" r="1.5"></circle></symbol>
  <symbol id="icon-profile" viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></symbol>
  <symbol id="icon-football" viewBox="0 0 48 48"><circle cx="24" cy="24" r="21.5"></circle><path d="m24 14 9 6.5-3.5 10.6h-11L15 20.5Z M24 14V2.5 M33 20.5l11-3.6 M29.5 31.1l7 9.7 M18.5 31.1l-7 9.7 M15 20.5 4 16.9"></path></symbol>
  <symbol id="icon-shoe" viewBox="0 0 48 48"><path d="M5 33V14h8l3 7c3 0 6 1 9 3l12 3c4 1 6 3 6 6v0H5Z"></path><path d="M5 33v4h38v-4 M15 21l3-3 M20 24l3-3"></path></symbol>
  <symbol id="icon-cutlery" viewBox="0 0 48 48"><path d="M12 5v11a5 5 0 0 0 10 0V5 M17 5v38 M35 43V5c-5 2-8 8-8 17h8"></path></symbol>
  <symbol id="icon-locate" viewBox="0 0 24 24"><path d="m3 11 18-8-8 18-2-8Z"></path></symbol>
  <symbol id="icon-close" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"></path></symbol>
  <symbol id="icon-heart" viewBox="0 0 24 24"><path d="M12 20S3.5 14.5 3.5 8.5a4.5 4.5 0 0 1 8.5-2 4.5 4.5 0 0 1 8.5 2C20.5 14.5 12 20 12 20Z"></path></symbol>
  <symbol id="icon-star" viewBox="0 0 24 24"><path d="m12 2.5 2.9 5.9 6.5 1-4.7 4.6 1.1 6.5-5.8-3.1-5.8 3.1 1.1-6.5-4.7-4.6 6.5-1Z"></path></symbol>
</svg>
SVG;
