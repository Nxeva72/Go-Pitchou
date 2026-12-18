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
        // Compatibilité avec les anciens liens de recherche du catalogue.
        if (isset($_GET['q']) || (isset($_GET['lieu']) && !isset($_GET['activite']))) {
            $controleur->catalogue();
        } else {
            $controleur->afficher();
        }
        break;

    case 'catalogue':
        (new AccueilController())->catalogue();
        break;

    case 'connexion':
        require_once __DIR__ . '/app/Controllers/ConnexionController.php';
        $controleur = new ConnexionController();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controleur->traiterConnexion();
        } else {
            $controleur->afficher();
        }
        break;

    case 'compte':
        require_once __DIR__ . '/app/Controllers/ConnexionController.php';
        (new ConnexionController())->afficherCompte();
        break;

    case 'changer-compte':
        if (!is_file(__DIR__ . '/app/Controllers/CompteController.php')) {
            http_response_code(404);
            echo 'Fonctionnalité non disponible sur cette branche.';
            break;
        }
        require_once __DIR__ . '/app/Controllers/CompteController.php';
        (new CompteController())->changer();
        break;

    case 'tester':
        if (!is_file(__DIR__ . '/app/Controllers/TesterController.php')) {
            http_response_code(404);
            echo 'Fonctionnalité non disponible sur cette branche.';
            break;
        }
        require_once __DIR__ . '/app/Controllers/TesterController.php';
        (new TesterController())->afficher();
        break;

    case 'avis':
        if (!is_file(__DIR__ . '/app/Controllers/AvisController.php')) {
            http_response_code(404);
            echo 'Fonctionnalité non disponible sur cette branche.';
            break;
        }
        require_once __DIR__ . '/app/Controllers/AvisController.php';
        $controleur = new AvisController();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controleur->traiter();
        } else {
            $controleur->afficher();
        }
        break;

    case 'carte':
        if (!is_file(__DIR__ . '/app/Controllers/CarteController.php')) {
            http_response_code(404);
            echo 'Fonctionnalité non disponible sur cette branche.';
            break;
        }
        require_once __DIR__ . '/app/Controllers/CarteController.php';
        (new CarteController())->afficher();
        break;

    case 'messages':
        if (!is_file(__DIR__ . '/app/Controllers/MessageController.php')) {
            http_response_code(404);
            echo 'Fonctionnalité non disponible sur cette branche.';
            break;
        }
        require_once __DIR__ . '/app/Controllers/MessageController.php';
        (new MessageController())->afficher();
        break;

    default:
        http_response_code(404);
        echo 'Page introuvable';
}
