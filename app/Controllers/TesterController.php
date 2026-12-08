<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../outils.php';
require_once __DIR__ . '/../../tests/verifications_base.php';

// Page de contrôle : résultat de toutes les vérifications et contenu des tables. Réservée à l'ordinateur local.
class TesterController
{
    public function afficher(): void
    {
        if (!ordinateurLocal()) {
            http_response_code(403);
            exit('Page réservée à l’ordinateur local.');
        }
        try {
            $pdo = connexionBase();
            $resultats = lancerVerifications($pdo);
            $comptes = compterLignes($pdo);
        } catch (Throwable $e) {
            $resultats = [['Connexion ou requête impossible : ' . $e->getMessage(), false]];
            $comptes = [];
        }
        require __DIR__ . '/../views/tester.php';
    }
}
