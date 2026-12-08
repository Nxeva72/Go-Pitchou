<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Models/Utilisateur.php';

class ConnexionController
{
    public function afficher(?string $message = null): void
    {
        require __DIR__ . '/../views/connexion.php';
    }

    public function traiterConnexion(): void
    {
        $identifiant = $_POST['identifiant'] ?? '';
        $motDePasse = $_POST['mot_de_passe'] ?? '';

        if (!is_string($identifiant) || trim($identifiant) === ''
            || !is_string($motDePasse) || $motDePasse === '') {
            $this->afficher('Renseigne ton identifiant et ton mot de passe.');
            return;
        }

        $modele = new Utilisateur(connexionBase());
        $compte = $modele->trouverParIdentifiant(trim($identifiant));

        if ($compte === false || !password_verify($motDePasse, $compte['mot_de_passe_hash'])) {
            $this->afficher('Identifiant ou mot de passe incorrect.');
            return;
        }

        session_regenerate_id(true);
        $_SESSION['utilisateur_id'] = $compte['id'];
        $_SESSION['nom_utilisateur'] = $compte['nom_utilisateur'];

        header('Location: index.php?action=compte', true, 303);
        exit;
    }

    public function afficherCompte(): void
    {
        if (!isset($_SESSION['utilisateur_id'])) {
            header('Location: index.php?action=connexion');
            exit;
        }

        $pseudo = $_SESSION['nom_utilisateur'];
        require __DIR__ . '/../views/compte.php';
    }
}