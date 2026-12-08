<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Models/Activite.php';

// Page d'accueil : catalogue des activités publiques avec recherche par mot-clé et par lieu.
class AccueilController
{
    public function afficher(): void
    {
        $motCle = trim((string) ($_GET['q'] ?? ''));
        $lieu = trim((string) ($_GET['lieu'] ?? ''));

        $activites = (new Activite(connexionBase()))->rechercher($motCle, $lieu);

        require __DIR__ . '/../views/accueil.php';
    }
}
