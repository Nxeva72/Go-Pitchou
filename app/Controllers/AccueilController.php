<?php

class AccueilController
{
    public function afficher(): void
    {
        require __DIR__ . '/../views/accueil.php';
    }
}
