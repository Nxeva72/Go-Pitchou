<?php
// Test dans le terminal : php tests/tester.php   (avec la variable PITCHOU_DB_PASSWORD, voir README.md)
// Mêmes vérifications que la page index.php?action=tester.
require_once __DIR__ . '/verifications_base.php';

$echecs = 0;
foreach (lancerVerifications(connexionBase()) as [$nom, $reussie]) {
    echo ($reussie ? 'OK    ' : 'ÉCHEC ') . $nom . "\n";
    $echecs += $reussie ? 0 : 1;
}
echo $echecs === 0 ? "\nTout est bon.\n" : "\n$echecs échec(s).\n";
exit($echecs === 0 ? 0 : 1);
