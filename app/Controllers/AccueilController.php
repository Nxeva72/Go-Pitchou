<?php

class AccueilController
{
    // La page d'accueil et son filtre local restent disponibles indépendamment de la base.
    public function afficher(): void
    {
        require __DIR__ . '/../views/accueil.php';
    }

    // Le catalogue utilise la base dès que son modèle et sa vue sont intégrés.
    public function catalogue(): void
    {
        if (!is_file(__DIR__ . '/../Models/Activite.php') || !is_file(__DIR__ . '/../views/catalogue.php')) {
            header('Location: recherche-evenements.html#resultats', true, 302);
            exit;
        }

        require_once __DIR__ . '/../../config/database.php';
        require_once __DIR__ . '/../Models/Activite.php';

        $motCle = trim((string) ($_GET['q'] ?? ''));
        $lieu = trim((string) ($_GET['lieu'] ?? ''));
        $activites = (new Activite(connexionBase()))->rechercher($motCle, $lieu);

        require __DIR__ . '/../views/catalogue.php';
    }
}
