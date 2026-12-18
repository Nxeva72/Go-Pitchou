<?php
/*
 * Inscription / désinscription à une activité, et suppression par son organisateur (bouton « S'inscrire » du catalogue, de la page détail et de Mon compte).
 * Règles vérifiées ici, côté serveur : être connecté, activité publique et à venir, places restantes,
 * pas d'inscription à sa propre activité, une seule inscription par personne (clé UNIQUE de la table).
 */
require_once __DIR__ . '/config/activites.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: recherche-evenements.php');
    exit;
}

$idActivite = (int) champ('id_activite', 10);
$choix = champ('choix', 10);

// Page où revenir : construite ici à partir d'une liste fixe (jamais une adresse reçue telle quelle)
$recherche = array_filter([
    'q' => champ('r_q', 50),
    'lieu' => champ('r_lieu', 50),
    'tri' => champ('r_tri', 10),
], fn ($valeur) => $valeur !== '');
$retour = match (champ('depuis', 20)) {
    'detail' => 'detail-evenement.php?id=' . $idActivite,
    'compte' => 'compte.php',
    default => 'recherche-evenements.php' . ($recherche ? '?' . http_build_query($recherche) : '') . '#resultats',
};

function revenir(string $adresse, string $type, string $texte): never
{
    $_SESSION['message'] = [$type, $texte];
    header('Location: ' . $adresse, true, 303);
    exit;
}

if (!jetonValide()) {
    revenir($retour, 'erreur', 'La page a expiré, réessaie.');
}

// Pas connecté : on demande de se connecter, puis on revient sur la même page
if (!isset($_SESSION['utilisateur_id'])) {
    $_SESSION['retour'] = $retour;
    revenir('connexion.php', 'info', 'Connecte-toi pour t’inscrire à une activité.');
}

$moi = (int) $_SESSION['utilisateur_id'];

try {
    $pdo = connexionBase();
    $pdo->beginTransaction();

    // FOR UPDATE : bloque l'activité le temps de compter les places (deux personnes ne prennent pas la dernière place en même temps)
    $requete = $pdo->prepare(
        'SELECT titre, nb_places_max, id_organisateur, est_publique, date_debut >= NOW() AS a_venir
         FROM activite WHERE id_activite = ? FOR UPDATE'
    );
    $requete->execute([$idActivite]);
    $activite = $requete->fetch();

    if ($activite === false || !$activite['est_publique']) {
        $pdo->rollBack();
        revenir('recherche-evenements.php', 'erreur', 'Cette activité n’existe pas.');
    }
    // L'organisateur peut supprimer son activité (les inscriptions sont supprimées avec : ON DELETE CASCADE)
    if ($choix === 'supprimer') {
        if ((int) $activite['id_organisateur'] !== $moi) {
            $pdo->rollBack();
            revenir($retour, 'erreur', 'Seul l’organisateur peut supprimer cette activité.');
        }
        $pdo->prepare('DELETE FROM activite WHERE id_activite = ? AND id_organisateur = ?')->execute([$idActivite, $moi]);
        $pdo->commit();
        revenir('compte.php', 'succes', 'L’activité « ' . $activite['titre'] . ' » a été supprimée.');
    }

    if (!$activite['a_venir']) {
        $pdo->rollBack();
        revenir($retour, 'erreur', 'Cette activité a déjà eu lieu.');
    }

    if ($choix === 'annuler') {
        $requete = $pdo->prepare('DELETE FROM inscription WHERE id_utilisateur = ? AND id_activite = ?');
        $requete->execute([$moi, $idActivite]);
        $pdo->commit();
        revenir($retour, 'succes', 'Tu es désinscrit de « ' . $activite['titre'] . ' ».');
    }

    if ((int) $activite['id_organisateur'] === $moi) {
        $pdo->rollBack();
        revenir($retour, 'erreur', 'Tu organises cette activité : tu y participes déjà.');
    }

    $requete = $pdo->prepare('SELECT COUNT(*) FROM inscription WHERE id_activite = ?');
    $requete->execute([$idActivite]);
    if ((int) $requete->fetchColumn() >= (int) $activite['nb_places_max']) {
        $pdo->rollBack();
        revenir($retour, 'erreur', 'Désolé, cette activité est complète.');
    }

    $requete = $pdo->prepare('INSERT INTO inscription (id_utilisateur, id_activite) VALUES (?, ?)');
    try {
        $requete->execute([$moi, $idActivite]);
    } catch (PDOException $erreur) {
        // 23000 = doublon (clé UNIQUE id_utilisateur + id_activite) : déjà inscrit
        $pdo->rollBack();
        if ($erreur->getCode() === '23000') {
            revenir($retour, 'info', 'Tu es déjà inscrit à « ' . $activite['titre'] . ' ».');
        }
        throw $erreur;
    }

    $pdo->commit();
    revenir($retour, 'succes', 'C’est noté : tu es inscrit à « ' . $activite['titre'] . ' » !');
} catch (PDOException $erreur) {
    baseIndisponible($erreur);
}
