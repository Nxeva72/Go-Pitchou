<?php
// Vérifications des règles de la page Avis, sur la base de test (database/donnees_test.sql).
// Elles créent quelques avis puis les suppriment : la base est laissée comme avant.
require_once __DIR__ . '/lancer.php';
require_once __DIR__ . '/../app/Models/Avis.php';
require_once __DIR__ . '/../app/Models/Membre.php';

function verificationsAvis(PDO $pdo): array
{
    $avis = new Avis($pdo);
    $resultats = [];
    $verifier = function (string $nom, bool $condition) use (&$resultats) {
        $resultats[] = [$nom, $condition];
    };
    $compter = fn(string $sql) => (int) $pdo->query($sql)->fetchColumn();

    $foot = idActiviteTest($pdo, 'Foot à 5');       // passé ; participants : lola (organisatrice), yegor, tristan, alex
    $tournoi = idActiviteTest($pdo, 'Tournoi');     // passé ; participants : lola, yegor
    $brunch = idActiviteTest($pdo, 'Brunch');       // à venir
    $yegor = idMembreTest($pdo, 'yegor'); $lola = idMembreTest($pdo, 'lola'); $tristan = idMembreTest($pdo, 'tristan'); $alex = idMembreTest($pdo, 'alex');
    $membre = fn(int $id) => (new Membre($pdo))->trouverParId($id);
    $admin = $membre(idMembreTest($pdo, 'admin'));
    $moderateur = ['id' => 0, 'role' => 'moderateur'];

    // ---- Avis sur un événement
    $verifier('refuse un avis sur un événement à venir', $avis->publier($brunch, $lola, 5, '', []) !== null);
    $verifier('refuse un non-participant', $avis->publier($tournoi, $alex, 5, '', []) !== null);
    $verifier('refuse la note 0', $avis->publier($foot, $tristan, 0, '', []) !== null);
    $verifier('refuse la note 6', $avis->publier($foot, $tristan, 6, '', []) !== null);
    $verifier('refuse une note absente', $avis->publier($foot, $tristan, false, '', []) !== null);
    $verifier('refuse un commentaire de plus de 300 caractères', $avis->publier($foot, $tristan, 4, str_repeat('a', 301), []) !== null);
    $verifier('refuse un deuxième avis du même utilisateur', $avis->publier($foot, $yegor, 3, '', []) !== null);
    $verifier('accepte un avis valide', $avis->publier($foot, $tristan, 4, 'Test des règles', []) === null);
    $verifier('refuse le doublon juste après', $avis->publier($foot, $tristan, 4, '', []) !== null);
    $idAvis = $compter("SELECT id_avis FROM avis WHERE id_utilisateur = $tristan AND id_activite = $foot");

    // ---- Likes
    $verifier('refuse de liker son propre avis', $avis->basculerLike($idAvis, $tristan) !== null);
    $verifier('accepte un like', $avis->basculerLike($idAvis, $lola) === null && $compter("SELECT COUNT(*) FROM avis_like WHERE id_avis = $idAvis") === 1);
    $verifier('un second clic retire le like', $avis->basculerLike($idAvis, $lola) === null && $compter("SELECT COUNT(*) FROM avis_like WHERE id_avis = $idAvis") === 0);

    // ---- Notes des participants
    $verifier('refuse de se noter soi-même', $avis->noterParticipant($foot, $tristan, $tristan, 5, '') !== null);
    $verifier('refuse de noter quelqu’un qui ne participe pas', $avis->noterParticipant($tournoi, $yegor, $alex, 5, '') !== null);
    $verifier('refuse la note d’un non-participant', $avis->noterParticipant($tournoi, $alex, $yegor, 5, '') !== null);
    $verifier('refuse sur un événement à venir', $avis->noterParticipant($brunch, $lola, $tristan, 5, '') !== null);
    $verifier('accepte une note valide', $avis->noterParticipant($foot, $tristan, $alex, 4, '') === null);
    $verifier('refuse le doublon', $avis->noterParticipant($foot, $tristan, $alex, 4, '') !== null);
    $idNote = $compter("SELECT id_avis_membre FROM avis_membre WHERE id_auteur = $tristan AND id_cible = $alex AND id_activite = $foot");

    // ---- Suppression
    $verifier('un autre membre ne peut pas supprimer un avis', $avis->supprimer($idAvis, $membre($lola)) !== null);
    $verifier('l’auteur peut supprimer son avis', $avis->supprimer($idAvis, $membre($tristan)) === null);
    $verifier('un modérateur peut supprimer un avis', $avis->publier($foot, $tristan, 2, '', []) === null
        && $avis->supprimer($compter("SELECT id_avis FROM avis WHERE id_utilisateur = $tristan AND id_activite = $foot"), $moderateur) === null);
    $verifier('un autre membre ne peut pas supprimer une note', $avis->supprimerNoteMembre($idNote, $membre($lola)) !== null);
    $verifier('un administrateur peut supprimer une note', $avis->supprimerNoteMembre($idNote, $admin) === null);

    // ---- Photos : faux fichier refusé ; vraie image acceptée, réduite, puis effacée avec l'avis
    if (!function_exists('imagepng')) {
        $verifier('l’extension PHP « gd » est activée (php.ini : extension=gd)', false);
        return $resultats;
    }
    $envoi = fn(string $chemin) => ['name' => ['a.jpg'], 'tmp_name' => [$chemin], 'size' => [filesize($chemin)], 'error' => [UPLOAD_ERR_OK]];
    $faux = tempnam(sys_get_temp_dir(), 'f');
    file_put_contents($faux, 'pas une image');
    $verifier('refuse un faux fichier image', $avis->publier($foot, $tristan, 4, '', $envoi($faux)) !== null);
    $vraie = tempnam(sys_get_temp_dir(), 'v');
    imagepng(imagecreatetruecolor(2000, 1000), $vraie);
    $verifier('accepte une vraie image', $avis->publier($foot, $tristan, 4, '', $envoi($vraie)) === null);
    $chemin = $pdo->query("SELECT chemin FROM avis_photo p JOIN avis v USING (id_avis) WHERE v.id_utilisateur = $tristan AND v.id_activite = $foot")->fetchColumn();
    $verifier('la photo est réduite à 1000 px', $chemin && getimagesize(__DIR__ . '/../' . $chemin)[0] === Avis::COTE_PHOTO_MAX);
    $avis->supprimer($compter("SELECT id_avis FROM avis WHERE id_utilisateur = $tristan AND id_activite = $foot"), $admin);
    $verifier('le fichier est effacé avec l’avis', $chemin && !file_exists(__DIR__ . '/../' . $chemin));
    unlink($faux);
    unlink($vraie);
    return $resultats;
}
