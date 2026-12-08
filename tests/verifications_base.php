<?php
// Vérifications de la base : les tables existent et les données de test sont chargées.
require_once __DIR__ . '/lancer.php';

// Le DERNIER résultat dit si les données de test sont là (lancer.php s'arrête sinon).
function verificationsBase(PDO $pdo): array
{
    $existantes = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $absentes = array_diff(TABLES_ATTENDUES, $existantes);
    $resultats = [['les 14 tables existent' . ($absentes ? ' (manque : ' . implode(', ', $absentes) . ')' : ''), !$absentes]];

    $donnees = !$absentes
        && idActiviteTest($pdo, 'Foot à 5') && idActiviteTest($pdo, 'Tournoi') && idActiviteTest($pdo, 'Brunch')
        && idMembreTest($pdo, 'tristan') && idMembreTest($pdo, 'admin');
    $resultats[] = ['les données de test sont chargées (database/donnees_test.sql)', (bool) $donnees];
    return $resultats;
}
