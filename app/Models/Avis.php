<?php

require_once __DIR__ . '/../outils.php';
require_once __DIR__ . '/Activite.php';

// Avis sur les activités, likes, photos et notes entre participants.
// Toutes les règles sont vérifiées ICI, côté serveur (un formulaire modifié à la main ne contourne rien).
// Chaque action renvoie un message d'erreur, ou null si c'est fait.
class Avis
{
    public const NB_PHOTOS_MAX        = 3;
    public const LONGUEUR_COMMENTAIRE = 300;
    public const TAILLE_PHOTO_MAX     = 5 * 1024 * 1024; // 5 Mo avant réduction
    public const COTE_PHOTO_MAX       = 1000;            // pixels, côté le plus long
    public const ADRESSE_PHOTOS       = 'public/uploads/avis/';

    // Ordre SQL de chaque tri : pertinence (likes, puis avis étoffés, puis récents), récents, note croissante / décroissante.
    public const TRIS = [
        'pertinence'   => 'nombre_likes DESC, etoffe DESC, v.date_avis DESC',
        'recents'      => 'v.date_avis DESC',
        'croissante'   => 'v.note ASC, v.date_avis DESC',
        'decroissante' => 'v.note DESC, v.date_avis DESC',
    ];

    private Activite $activites;

    public function __construct(private PDO $pdo)
    {
        $this->activites = new Activite($pdo);
    }

    private static function dossierPhotos(): string
    {
        return __DIR__ . '/../../' . self::ADRESSE_PHOTOS;
    }

    // ---- Lecture

    // Avis d'une activité avec auteur, nombre de likes, « j'aime déjà » et photos.
    public function lister(int $idActivite, int $idUtilisateur, string $tri): array
    {
        $ordre = self::TRIS[$tri] ?? self::TRIS['pertinence'];
        $sql = "SELECT v.id_avis, v.note, v.commentaire, v.date_avis, v.id_utilisateur, u.nom_utilisateur AS pseudo,
                       (SELECT COUNT(*) FROM avis_like l WHERE l.id_avis = v.id_avis) AS nombre_likes,
                       (SELECT COUNT(*) FROM avis_like l WHERE l.id_avis = v.id_avis AND l.id_utilisateur = :moi) AS aime,
                       ((v.commentaire IS NOT NULL AND v.commentaire <> '') + EXISTS (SELECT 1 FROM avis_photo p WHERE p.id_avis = v.id_avis)) AS etoffe
                  FROM avis v JOIN utilisateurs u ON u.id = v.id_utilisateur
                 WHERE v.id_activite = :activite
                 ORDER BY $ordre";
        $requete = $this->pdo->prepare($sql);
        $requete->execute(['moi' => $idUtilisateur, 'activite' => $idActivite]);
        $avis = $requete->fetchAll();

        $photos = $this->pdo->prepare(
            'SELECT p.id_avis, p.chemin FROM avis_photo p JOIN avis v ON v.id_avis = p.id_avis WHERE v.id_activite = ? ORDER BY p.id_avis_photo'
        );
        $photos->execute([$idActivite]);
        $parAvis = [];
        foreach ($photos as $photo) {
            $parAvis[$photo['id_avis']][] = $photo['chemin'];
        }
        foreach ($avis as &$ligne) {
            $ligne['photos'] = $parAvis[$ligne['id_avis']] ?? [];
        }
        return $avis;
    }

    // Notes données aux participants pour cette activité, avec le nom de l'auteur.
    public function listerNotesMembres(int $idActivite): array
    {
        $requete = $this->pdo->prepare(
            "SELECT m.id_avis_membre, m.note, m.commentaire, m.date_avis, m.id_auteur, m.id_cible, ua.nom_utilisateur AS auteur
               FROM avis_membre m JOIN utilisateurs ua ON ua.id = m.id_auteur
              WHERE m.id_activite = ? ORDER BY m.date_avis DESC"
        );
        $requete->execute([$idActivite]);
        return $requete->fetchAll();
    }

    // [5 => nombre d'avis à 5 étoiles, ..., 1 => ...]
    public static function repartition(array $avis): array
    {
        $repartition = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($avis as $ligne) {
            $repartition[(int) $ligne['note']]++;
        }
        return $repartition;
    }

    public static function moyenne(array $notes): ?float
    {
        return $notes ? array_sum($notes) / count($notes) : null;
    }

    // Peut supprimer : l'auteur, un administrateur ou un modérateur.
    public static function peutSupprimer(array $membre, int $idAuteur): bool
    {
        return (int) $membre['id'] === $idAuteur || in_array($membre['role'], ['administrateur', 'moderateur'], true);
    }

    // ---- Règles communes

    private static function noteValide($note): bool
    {
        return is_int($note) && $note >= 1 && $note <= 5;
    }

    // Ce qui est commun à un avis sur l'activité et à une note de participant. Renvoie une erreur ou null.
    private function verifierSaisie(?array $activite, int $idAuteur, $note, string $commentaire): ?string
    {
        if (!$activite) {
            return 'Événement introuvable.';
        }
        if (!$activite['passee']) {
            return 'Cet événement n’a pas encore eu lieu.';
        }
        if (!$this->activites->estParticipant((int) $activite['id_activite'], $idAuteur)) {
            return 'Seuls les participants de l’événement peuvent donner leur avis.';
        }
        if (!self::noteValide($note)) {
            return 'Choisissez une note de 1 à 5 étoiles.';
        }
        if (mb_strlen(trim($commentaire)) > self::LONGUEUR_COMMENTAIRE) {
            return 'Le commentaire est limité à ' . self::LONGUEUR_COMMENTAIRE . ' caractères.';
        }
        return null;
    }

    // ---- Actions

    // $fichiers : tableau « $_FILES['photos'] » (ou []). Les photos ne sont enregistrées que si l'avis est accepté.
    public function publier(int $idActivite, int $idAuteur, $note, string $commentaire, array $fichiers): ?string
    {
        $erreur = $this->verifierSaisie($this->activites->trouverParId($idActivite), $idAuteur, $note, $commentaire);
        if ($erreur) {
            return $erreur;
        }
        $existant = $this->pdo->prepare('SELECT 1 FROM avis WHERE id_activite = ? AND id_utilisateur = ?');
        $existant->execute([$idActivite, $idAuteur]);
        if ($existant->fetch()) {
            return 'Vous avez déjà donné votre avis sur cet événement.';
        }
        $envoyes = self::listerFichiersEnvoyes($fichiers);
        if (count($envoyes) > self::NB_PHOTOS_MAX) {
            return self::NB_PHOTOS_MAX . ' photos maximum.';
        }
        $erreur = self::verifierPhotos($envoyes);
        if ($erreur) {
            return $erreur;
        }

        $chemins = [];
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('INSERT INTO avis (note, commentaire, id_utilisateur, id_activite) VALUES (?, ?, ?, ?)')
                ->execute([$note, trim($commentaire), $idAuteur, $idActivite]);
            $idAvis = (int) $this->pdo->lastInsertId();
            foreach ($envoyes as $fichier) {
                $chemin = self::enregistrerPhoto($fichier['tmp_name']);
                $chemins[] = $chemin;
                $this->pdo->prepare('INSERT INTO avis_photo (id_avis, chemin) VALUES (?, ?)')->execute([$idAvis, $chemin]);
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            foreach ($chemins as $chemin) {
                @unlink(self::dossierPhotos() . basename($chemin));
            }
            return 'L’avis n’a pas pu être enregistré.';
        }
        return null;
    }

    public function noterParticipant(int $idActivite, int $idAuteur, int $idCible, $note, string $commentaire): ?string
    {
        $erreur = $this->verifierSaisie($this->activites->trouverParId($idActivite), $idAuteur, $note, $commentaire);
        if ($erreur) {
            return $erreur;
        }
        if ($idCible === $idAuteur) {
            return 'Vous ne pouvez pas vous noter vous-même.';
        }
        if (!$this->activites->estParticipant($idActivite, $idCible)) {
            return 'Ce participant n’existe pas pour cet événement.';
        }
        $existant = $this->pdo->prepare('SELECT 1 FROM avis_membre WHERE id_activite = ? AND id_auteur = ? AND id_cible = ?');
        $existant->execute([$idActivite, $idAuteur, $idCible]);
        if ($existant->fetch()) {
            return 'Vous avez déjà noté ce participant.';
        }
        $this->pdo->prepare('INSERT INTO avis_membre (note, commentaire, id_auteur, id_cible, id_activite) VALUES (?, ?, ?, ?, ?)')
            ->execute([$note, trim($commentaire), $idAuteur, $idCible, $idActivite]);
        return null;
    }

    // Aimer / ne plus aimer. On ne peut pas aimer son propre avis.
    public function basculerLike(int $idAvis, int $idUtilisateur): ?string
    {
        $requete = $this->pdo->prepare('SELECT id_utilisateur FROM avis WHERE id_avis = ?');
        $requete->execute([$idAvis]);
        $avis = $requete->fetch();
        if (!$avis) {
            return 'Avis introuvable.';
        }
        if ((int) $avis['id_utilisateur'] === $idUtilisateur) {
            return 'Vous ne pouvez pas aimer votre propre avis.';
        }
        $suppression = $this->pdo->prepare('DELETE FROM avis_like WHERE id_avis = ? AND id_utilisateur = ?');
        $suppression->execute([$idAvis, $idUtilisateur]);
        if ($suppression->rowCount() === 0) {
            $this->pdo->prepare('INSERT INTO avis_like (id_avis, id_utilisateur) VALUES (?, ?)')->execute([$idAvis, $idUtilisateur]);
        }
        return null;
    }

    public function supprimer(int $idAvis, array $membre): ?string
    {
        $requete = $this->pdo->prepare('SELECT id_utilisateur FROM avis WHERE id_avis = ?');
        $requete->execute([$idAvis]);
        $avis = $requete->fetch();
        if (!$avis) {
            return 'Avis introuvable.';
        }
        if (!self::peutSupprimer($membre, (int) $avis['id_utilisateur'])) {
            return 'Vous ne pouvez supprimer que vos propres avis.';
        }
        $photos = $this->pdo->prepare('SELECT chemin FROM avis_photo WHERE id_avis = ?');
        $photos->execute([$idAvis]);
        $chemins = $photos->fetchAll(PDO::FETCH_COLUMN);
        $this->pdo->prepare('DELETE FROM avis WHERE id_avis = ?')->execute([$idAvis]); // likes et photos partent avec (ON DELETE CASCADE)
        foreach ($chemins as $chemin) {
            @unlink(self::dossierPhotos() . basename($chemin));
        }
        return null;
    }

    public function supprimerNoteMembre(int $idNote, array $membre): ?string
    {
        $requete = $this->pdo->prepare('SELECT id_auteur FROM avis_membre WHERE id_avis_membre = ?');
        $requete->execute([$idNote]);
        $note = $requete->fetch();
        if (!$note) {
            return 'Note introuvable.';
        }
        if (!self::peutSupprimer($membre, (int) $note['id_auteur'])) {
            return 'Vous ne pouvez supprimer que vos propres notes.';
        }
        $this->pdo->prepare('DELETE FROM avis_membre WHERE id_avis_membre = ?')->execute([$idNote]);
        return null;
    }

    // ---- Photos

    // Transforme le tableau « $_FILES['photos'] » (un tableau par champ) en liste de fichiers réellement envoyés.
    private static function listerFichiersEnvoyes(array $fichiers): array
    {
        $liste = [];
        foreach ((array) ($fichiers['name'] ?? []) as $i => $nom) {
            if (($fichiers['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue; // champ laissé vide
            }
            $liste[] = ['name' => $nom, 'tmp_name' => $fichiers['tmp_name'][$i], 'size' => $fichiers['size'][$i], 'error' => $fichiers['error'][$i]];
        }
        return $liste;
    }

    // Vrai type de l'image (lu dans le fichier, pas dans son nom) : JPEG, PNG ou WebP, 5 Mo maximum.
    private static function verifierPhotos(array $fichiers): ?string
    {
        foreach ($fichiers as $fichier) {
            if ($fichier['error'] !== UPLOAD_ERR_OK || $fichier['size'] > self::TAILLE_PHOTO_MAX) {
                return 'Une photo est trop lourde (5 Mo maximum).';
            }
            $type = @getimagesize($fichier['tmp_name'])['mime'] ?? '';
            if (!in_array($type, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                return 'Seules les images JPEG, PNG ou WebP sont acceptées.';
            }
        }
        return null;
    }

    // Réduit l'image (1000 px max), l'enregistre en JPEG dans public/uploads/avis/ et renvoie son adresse relative.
    private static function enregistrerPhoto(string $fichierTemporaire): string
    {
        [$largeur, $hauteur, $type] = getimagesize($fichierTemporaire);
        $source = match ($type) {
            IMAGETYPE_PNG  => imagecreatefrompng($fichierTemporaire),
            IMAGETYPE_WEBP => imagecreatefromwebp($fichierTemporaire),
            default        => imagecreatefromjpeg($fichierTemporaire),
        };
        $echelle = min(1, self::COTE_PHOTO_MAX / max($largeur, $hauteur));
        $nouvelleLargeur = max(1, (int) round($largeur * $echelle));
        $nouvelleHauteur = max(1, (int) round($hauteur * $echelle));
        $image = imagecreatetruecolor($nouvelleLargeur, $nouvelleHauteur);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255)); // fond blanc pour les PNG transparents
        imagecopyresampled($image, $source, 0, 0, 0, 0, $nouvelleLargeur, $nouvelleHauteur, $largeur, $hauteur);

        if (!is_dir(self::dossierPhotos())) {
            mkdir(self::dossierPhotos(), 0775, true);
        }
        $nom = bin2hex(random_bytes(12)) . '.jpg'; // nom aléatoire : celui du visiteur n'est jamais utilisé
        imagejpeg($image, self::dossierPhotos() . $nom, 80);
        return self::ADRESSE_PHOTOS . $nom;
    }
}
