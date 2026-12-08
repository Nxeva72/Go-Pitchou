<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Models/Membre.php';
require_once __DIR__ . '/../Models/Activite.php';
require_once __DIR__ . '/../Models/Avis.php';

// Page « Avis et notes ». Il faut avoir choisi un compte dans le menu en haut de page (voir CompteController).
// afficher() : lit la base et affiche la page.  traiter() : applique un formulaire, puis redirige (Post/Redirect/Get).
class AvisController
{
    private PDO $pdo;
    private array $membre;

    // Pas de compte choisi : page d'explication au lieu des avis.
    private function demanderUnCompte(): never
    {
        require_once __DIR__ . '/../views/commun/gabarit.php';
        afficherDebutPage('Avis', 'avis', [], []);
        echo '<p class="message-vide">Choisis un compte dans le menu en haut à droite pour voir et donner des avis.</p>';
        afficherFinPage();
        exit;
    }

    public function __construct()
    {
        if (!isset($_SESSION['utilisateur_id'])) {
            $this->demanderUnCompte();
        }
        $this->pdo = connexionBase();
        $membre = (new Membre($this->pdo))->trouverParId((int) $_SESSION['utilisateur_id']);
        if (!$membre) { // compte supprimé de la base
            $this->demanderUnCompte();
        }
        $this->membre = $membre;
    }

    public function afficher(): void
    {
        $idUtilisateur = (int) $this->membre['id'];
        $modeleActivite = new Activite($this->pdo);
        $modeleAvis = new Avis($this->pdo);

        $activites = $modeleActivite->listerPourAvis($idUtilisateur);
        if (!$activites) {
            exit('Aucune activité dans la base : chargez database/donnees_test.sql.');
        }
        $idActivite = $this->idActiviteChoisie($activites);
        $tri = $this->triChoisi();

        $message = $_SESSION['message'] ?? null; // affiché une seule fois, après la redirection
        unset($_SESSION['message']);

        $c = [
            'activite'       => $modeleActivite->trouverParId($idActivite),
            'activites'      => $activites,
            'participants'   => $modeleActivite->listerParticipants($idActivite),
            'avis'           => $modeleAvis->lister($idActivite, $idUtilisateur, $tri),
            'notesMembres'   => $modeleAvis->listerNotesMembres($idActivite),
            'membre'         => $this->membre,
            'idUtilisateur'  => $idUtilisateur,
            'estParticipant' => $modeleActivite->estParticipant($idActivite, $idUtilisateur),
            'tri'            => $tri,
            'jeton'          => jetonCsrf(),
        ];

        // Photos de tous les avis, dans l'ordre de la galerie ; et mon avis s'il existe.
        $photosGalerie = [];
        $monAvis = null;
        foreach ($c['avis'] as $avis) {
            foreach ($avis['photos'] as $chemin) {
                $photosGalerie[] = ['chemin' => $chemin, 'legende' => 'Photo de ' . $avis['pseudo'] . ' · ' . dateCourte($avis['date_avis'])];
            }
            if ((int) $avis['id_utilisateur'] === $idUtilisateur) {
                $monAvis = $avis;
            }
        }

        require __DIR__ . '/../views/avis.php';
    }

    public function traiter(): void
    {
        $idActivite = (int) ($_POST['id_activite'] ?? 0);
        $tri = $this->triChoisi();
        [$erreur, $succes, $ancre] = $this->appliquerAction($idActivite);

        $_SESSION['message'] = $erreur ? ['erreur', $erreur] : ($succes ? ['succes', $succes] : null);
        header('Location: index.php?action=avis&evenement=' . $idActivite . '&tri=' . urlencode($tri) . ($ancre ? '#' . $ancre : ''), true, 303);
        exit;
    }

    // Applique l'action d'un formulaire et renvoie [erreur, message de succès, ancre où revenir dans la page].
    private function appliquerAction(int $idActivite): array
    {
        $idUtilisateur = (int) $this->membre['id'];
        $modele = new Avis($this->pdo);
        $note = filter_var($_POST['note'] ?? null, FILTER_VALIDATE_INT);
        $commentaire = (string) ($_POST['commentaire'] ?? '');

        if (!jetonCsrfValide($_POST['jeton'] ?? null)) {
            return ['Session expirée : rechargez la page et réessayez.', null, ''];
        }
        switch ($_POST['action_avis'] ?? '') {
            case 'publier_avis':
                return [$modele->publier($idActivite, $idUtilisateur, $note, $commentaire, $_FILES['photos'] ?? []), 'Merci, votre avis est enregistré.', 'avis-liste'];
            case 'noter_participant':
                return [$modele->noterParticipant($idActivite, $idUtilisateur, (int) ($_POST['cible'] ?? 0), $note, $commentaire), 'Merci, votre note est enregistrée.', 'participants'];
            case 'aimer':
                return [$modele->basculerLike((int) ($_POST['id_avis'] ?? 0), $idUtilisateur), null, 'avis-liste'];
            case 'supprimer_avis':
                return [$modele->supprimer((int) ($_POST['id_avis'] ?? 0), $this->membre), 'Avis supprimé.', 'avis-liste'];
            case 'supprimer_note':
                return [$modele->supprimerNoteMembre((int) ($_POST['id_note'] ?? 0), $this->membre), 'Note supprimée.', 'participants'];
        }
        return ['Action inconnue.', null, ''];
    }

    // Activité demandée dans l'adresse (?evenement=3), sinon la première de la liste.
    private function idActiviteChoisie(array $activites): int
    {
        $ids = array_map('intval', array_column($activites, 'id_activite'));
        $demande = (int) ($_POST['id_activite'] ?? $_GET['evenement'] ?? 0);
        return in_array($demande, $ids, true) ? $demande : $ids[0];
    }

    private function triChoisi(): string
    {
        $tri = $_POST['tri'] ?? $_GET['tri'] ?? 'pertinence';
        return isset(Avis::TRIS[$tri]) ? $tri : 'pertinence';
    }
}
