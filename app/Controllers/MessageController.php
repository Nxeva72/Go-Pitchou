<?php // début du code PHP
require_once __DIR__ . '/../../config/database.php'; // connexion à la base
require_once __DIR__ . '/../views/commun/gabarit.php'; // en-tête, pied et outils du site
require_once __DIR__ . '/../Models/Message.php'; // requêtes de la messagerie
require_once __DIR__ . '/../Models/Membre.php'; // comptes utilisateurs

class MessageController // gère la page messagerie
{ // début de la classe
    public function afficher(): void // traite la demande puis affiche
    { // début
        $pdo = connexionBase(); // ouvre la base
        $moi = (int) ($_SESSION['utilisateur_id'] ?? 0); // numéro de la personne connectée
        $membre = (new Membre($pdo))->trouverParId($moi); // son compte
        $modele = new Message($pdo); // accès aux messages
        $admin = in_array($membre['role'] ?? '', ['administrateur', 'moderateur'], true); // est-ce un modérateur ?
        $groupes = $membre ? $modele->groupes($moi, $admin) : []; // aucun groupe si déconnecté
        $choix = (int) ($_GET['groupe'] ?? ($groupes[0]['id_activite'] ?? 0)); // groupe demandé, sinon le premier
        $groupe = null; // groupe ouvert
        foreach ($groupes as $g) { // parcourt mes groupes
            if ((int) $g['id_activite'] === $choix) { // c'est celui demandé
                $groupe = $g; // on l'ouvre : l'accès est donc autorisé
            } // fin du test
        } // fin de la boucle
        if ($_SERVER['REQUEST_METHOD'] === 'POST') { // un formulaire a été envoyé
            if (!$groupe || !jetonCsrfValide($_POST['jeton'] ?? '')) { // accès interdit ou faux formulaire
                http_response_code(403); // code « refusé »
                exit('Action refusée.'); // on arrête
            } // fin du test
            $id = (int) ($_POST['id'] ?? 0); // message visé
            $texte = mb_substr(trim($_POST['texte'] ?? ''), 0, 1000); // texte nettoyé, 1000 caractères maximum
            $action = $_POST['faire'] ?? ''; // bouton utilisé
            if ($action === 'envoyer' && $texte !== '') { // envoi non vide
                $modele->envoyer($choix, $moi, $texte); // enregistre
            } elseif ($action === 'modifier' && $texte !== '') { // modification non vide
                $modele->modifier($id, $choix, $moi, $texte); // met à jour
            } elseif ($action === 'supprimer') { // suppression
                $modele->supprimer($id, $choix, $moi); // efface
            } elseif ($action === 'signaler') { // signalement
                $modele->signaler($id, $choix, $moi); // enregistre
                $_SESSION['info'] = 'Signalement enregistré.'; // message de confirmation
            } // fin des actions
            header('Location: index.php?action=messages&groupe=' . $choix, true, 303); // recharge sans renvoyer le formulaire
            exit; // fin
        } // fin du formulaire
        if ($groupe) { // un groupe est ouvert
            $modele->marquerLus($choix, $moi); // je l'ai lu
        } // fin du test
        $messages = $groupe ? $modele->messages($choix) : []; // ses messages
        $membres = $groupe ? $modele->membres($choix) : []; // ses membres
        $info = $_SESSION['info'] ?? ''; // confirmation éventuelle
        unset($_SESSION['info']); // affichée une seule fois
        require __DIR__ . '/../views/messagerie.php'; // affiche la page
    } // fin
} // fin de la classe
