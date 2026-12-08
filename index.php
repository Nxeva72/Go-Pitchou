<?php

/*
 * Routeur principal de Go Pitchou!
 * Toutes les pages passent par ce fichier : index.php?action=...
 */

session_start();

require_once __DIR__ . '/app/Controllers/AccueilController.php';

$action = $_GET['action'] ?? 'accueil';

switch ($action) {
    case 'accueil':
        $controleur = new AccueilController();
        $controleur->afficher();
        break;

    case 'changer-compte': // menu de test : changer de compte sans mot de passe (ordinateur local seulement)
        require_once __DIR__ . '/app/Controllers/CompteController.php';
        (new CompteController())->changer();
        break;

    case 'tester': // contrôle de la base, ordinateur local seulement
        require_once __DIR__ . '/app/Controllers/TesterController.php';
        (new TesterController())->afficher();
        break;

    case 'avis':
        require_once __DIR__ . '/app/Controllers/AvisController.php';
        $controleur = new AvisController();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controleur->traiter();
        } else {
            $controleur->afficher();
        }
        break;

    case 'carte':
        require_once __DIR__ . '/app/Controllers/CarteController.php';
        $controleur = new CarteController();
        $controleur->afficher();
        break;

    default:
        http_response_code(404);
        echo 'Page introuvable';
}
