<?php

/*
 * Routeur principal de Go Pitchou!
 * Toutes les pages passent par ce fichier : index.php?action=...
 */

// Branche demo : la racine du site ouvre le catalogue au design de Lola
if (!isset($_GET['action'])) {
    header('Location: recherche-evenements.html');
    exit;
}

session_start();

require_once __DIR__ . '/app/Controllers/AccueilController.php';
require_once __DIR__ . '/app/Controllers/ConnexionController.php';

$action = $_GET['action'] ?? 'accueil';

switch ($action) {
    case 'accueil':
        $controleur = new AccueilController();
        $controleur->afficher();
        break;

    case 'connexion':
        $controleur = new ConnexionController();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controleur->traiterConnexion();
        } else {
            $controleur->afficher();
        }
        break;

    case 'compte':
        $controleur = new ConnexionController();
        $controleur->afficherCompte();
        break;

    default:
        http_response_code(404);
        echo 'Page introuvable';
}
