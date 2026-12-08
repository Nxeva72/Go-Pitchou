<?php
// Vérifications de la page Carte, sur la base de test (database/donnees_test.sql).
require_once __DIR__ . '/lancer.php';
require_once __DIR__ . '/../app/Models/CarteActivites.php';

function verificationsCarte(PDO $pdo): array
{
    $evenements = (new CarteActivites($pdo))->lister();
    $incomplets = array_filter($evenements, fn($e) => !isset($e['note'], $e['couleur'], $e['icone'], $e['latitude'], $e['longitude']));
    return [
        ['la carte lit les 4 événements publics de test', count($evenements) >= 4],
        ['chaque événement a une note, une couleur, une icône et des coordonnées', !$incomplets],
    ];
}
