<?php
// Page Avis et notes : seulement de l'affichage. Les variables ($c, $message, $monAvis, $photosGalerie) viennent d'AvisController.
if (!isset($c)) {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/commun/gabarit.php';
require_once __DIR__ . '/avis_blocs.php';

afficherDebutPage('Avis et notes', 'avis', ['<link rel="stylesheet" href="public/css/avis.css?v=3">'], [
    '<script src="public/js/outils-interface.js?v=3" defer></script>',
    '<script src="public/js/visionneuse.js?v=3" defer></script>',
    '<script src="public/js/avis.js?v=3" defer></script>',
]);
?>
    <div class="page-head">
      <h1>Avis et notes</h1>
    </div>
<?php
afficherMessage($message);
afficherOnglets($c);
afficherBandeau($c);
afficherGalerie($photosGalerie);
?>

    <div class="reviews-layout">
      <div class="reviews-col">
<?php afficherAvis($c, $photosGalerie); afficherFormulaireAvis($c, $monAvis); ?>
      </div>
      <div class="reviews-col">
<?php afficherParticipants($c); afficherFormulaireNote($c); ?>
      </div>
    </div>
<?php afficherFinPage(fenetrePhoto()); ?>
