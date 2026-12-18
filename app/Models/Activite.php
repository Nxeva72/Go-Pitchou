<?php

require_once __DIR__ . '/../outils.php';

// Les activités et leurs participants. Partagé par les pages Avis et Carte.
class Activite
{
    public function __construct(private PDO $pdo)
    {
    }

    public function trouverParId(int $idActivite): ?array
    {
        $requete = $this->pdo->prepare(
            'SELECT a.*, c.nom AS categorie FROM activite a JOIN categorie c ON c.id_categorie = a.id_categorie WHERE a.id_activite = ?'
        );
        $requete->execute([$idActivite]);
        $activite = $requete->fetch();
        return $activite ? completerActivite($activite) : null;
    }

    // Activités proposées dans la page Avis : publiques, ou privées auxquelles l'utilisateur participe. Avec note moyenne et nombre d'avis.
    public function listerPourAvis(int $idUtilisateur): array
    {
        $sql = "SELECT a.id_activite, a.titre, a.date_debut, a.adresse, a.ville, a.id_organisateur,
                       c.id_categorie, c.nom AS categorie,
                       COUNT(v.id_avis) AS nombre_avis, AVG(v.note) AS moyenne
                  FROM activite a
                  JOIN categorie c ON c.id_categorie = a.id_categorie
                  LEFT JOIN avis v ON v.id_activite = a.id_activite
                 WHERE a.est_publique = TRUE OR a.id_organisateur = :u1
                    OR EXISTS (SELECT 1 FROM inscription i WHERE i.id_activite = a.id_activite AND i.id_utilisateur = :u2)
                 GROUP BY a.id_activite
                 ORDER BY a.date_debut";
        $requete = $this->pdo->prepare($sql);
        $requete->execute(['u1' => $idUtilisateur, 'u2' => $idUtilisateur]);
        return array_map('completerActivite', $requete->fetchAll());
    }

    // Catalogue de la page d'accueil : activités publiques, à venir d'abord, filtrées par mot-clé (titre, catégorie, description) et lieu (ville, adresse).
    public function rechercher(string $motCle, string $lieu): array
    {
        $sql = "SELECT a.id_activite, a.titre, a.date_debut, a.adresse, a.ville, a.nb_places_max,
                       c.id_categorie, c.nom AS categorie,
                       (SELECT COUNT(*) FROM inscription i WHERE i.id_activite = a.id_activite) AS inscrits
                  FROM activite a
                  JOIN categorie c ON c.id_categorie = a.id_categorie
                 WHERE a.est_publique = TRUE
                   AND (:mot1 = '' OR a.titre LIKE :mot2 OR c.nom LIKE :mot3 OR a.description LIKE :mot4)
                   AND (:lieu1 = '' OR a.ville LIKE :lieu2 OR a.adresse LIKE :lieu3)
                 ORDER BY (a.date_debut < NOW()), a.date_debut";
        $requete = $this->pdo->prepare($sql);
        $motLike = '%' . addcslashes($motCle, '%_\\') . '%';
        $lieuLike = '%' . addcslashes($lieu, '%_\\') . '%';
        $requete->execute([
            'mot1' => $motCle, 'mot2' => $motLike, 'mot3' => $motLike, 'mot4' => $motLike,
            'lieu1' => $lieu, 'lieu2' => $lieuLike, 'lieu3' => $lieuLike,
        ]);
        return array_map('completerActivite', $requete->fetchAll());
    }

    // Participants = utilisateurs inscrits + organisateur (sans doublon), l'organisateur en premier.
    public function listerParticipants(int $idActivite): array
    {
        $sql = "SELECT u.id AS id_utilisateur, u.nom_utilisateur AS pseudo, (u.id = a.id_organisateur) AS est_organisateur
                  FROM utilisateurs u JOIN activite a ON a.id_activite = :a1
                 WHERE u.id = a.id_organisateur
                    OR u.id IN (SELECT id_utilisateur FROM inscription WHERE id_activite = :a2)
                 ORDER BY est_organisateur DESC, u.nom_utilisateur";
        $requete = $this->pdo->prepare($sql);
        $requete->execute(['a1' => $idActivite, 'a2' => $idActivite]);
        return $requete->fetchAll();
    }

    public function estParticipant(int $idActivite, int $idUtilisateur): bool
    {
        foreach ($this->listerParticipants($idActivite) as $participant) {
            if ((int) $participant['id_utilisateur'] === $idUtilisateur) {
                return true;
            }
        }
        return false;
    }
}
