<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Models/CarteActivites.php';

// Page « Carte des événements » : PHP lit les événements dans la base, le JavaScript les affiche (carte, liste, filtres).
class CarteController
{
    public function afficher(): void
    {
        $evenements = (new CarteActivites(connexionBase()))->lister();
        require __DIR__ . '/../views/carte.php';
    }
}
