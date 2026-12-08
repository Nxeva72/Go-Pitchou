<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../outils.php';
require_once __DIR__ . '/../Models/Membre.php';

// Changement de compte sans mot de passe, pour tester. Réservé à l'ordinateur local.
class CompteController
{
    public function changer(): void
    {
        if (!ordinateurLocal() || $_SERVER['REQUEST_METHOD'] !== 'POST' || !jetonCsrfValide($_POST['jeton'] ?? '')) {
            http_response_code(403);
            exit('Action refusée.');
        }

        $membre = (new Membre(connexionBase()))->trouverParId((int) ($_POST['utilisateur_id'] ?? 0));
        if ($membre) {
            $_SESSION['utilisateur_id'] = (int) $membre['id'];
            $_SESSION['nom_utilisateur'] = $membre['pseudo'];
        } else {
            unset($_SESSION['utilisateur_id'], $_SESSION['nom_utilisateur']);
        }

        // On revient sur la page d'où l'on vient (adresse relative du site seulement).
        $retour = (string) ($_POST['retour'] ?? '');
        $retour = preg_match('#^/?[A-Za-z0-9_./?&=%#-]*$#', $retour) ? ltrim($retour, '/') : '';
        header('Location: ' . ($retour !== '' ? $retour : 'index.php'), true, 303);
        exit;
    }
}
