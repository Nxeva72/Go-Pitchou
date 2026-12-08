<?php
// Page de contrôle de la base. Les variables ($resultats, $comptes) viennent de TesterController.
if (!isset($resultats)) {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/commun/gabarit.php';

$reussies = count(array_filter($resultats, fn($r) => $r[1]));
afficherDebutPage('Test de la base', 'tester', [], []);
?>
    <div class="page-head"><h1>Test de la base</h1></div>
    <p class="panel flash flash--<?= $reussies === count($resultats) ? 'succes' : 'erreur' ?>" role="status">
      <?= $reussies ?> vérification<?= $reussies > 1 ? 's' : '' ?> réussie<?= $reussies > 1 ? 's' : '' ?> sur <?= count($resultats) ?>
    </p>
    <section class="panel">
      <h2>Vérifications</h2>
      <ul>
<?php foreach ($resultats as [$nom, $ok]): ?>
        <li><?= $ok ? '✅' : '❌' ?> <?= echapper($nom) ?></li>
<?php endforeach; ?>
      </ul>
    </section>
<?php if ($comptes): ?>
    <section class="panel">
      <h2>Contenu des tables</h2>
      <ul>
<?php foreach ($comptes as $table => $nombre): ?>
        <li><?= echapper($table) ?> : <?= $nombre ?></li>
<?php endforeach; ?>
      </ul>
    </section>
<?php endif; ?>
<?php afficherFinPage(); ?>
