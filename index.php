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

    case 'messages': // page de la messagerie de groupe
        require_once __DIR__ . '/app/Controllers/MessageController.php'; // charge le contrôleur
        (new MessageController())->afficher(); // affiche la page
        break; // fin de ce cas

    case 'tester': // contrôle de la base, ordinateur local seulement
        require_once __DIR__ . '/app/Controllers/TesterController.php';
        (new TesterController())->afficher();
        break;

    default:
        http_response_code(404);
        echo 'Page introuvable';
}
