<?php

require_once __DIR__ . '/../outils.php';

// Les événements affichés sur la carte : un tableau prêt à être converti en JSON pour le JavaScript.
class CarteActivites
{
    public function __construct(private PDO $pdo)
    {
    }

    // Activités publiques avec coordonnées, leur catégorie, leur note moyenne et la photo du premier avis qui en a une.
    public function lister(): array
    {
        $sql = "SELECT a.id_activite, a.titre, a.date_debut, a.adresse, a.ville, a.latitude, a.longitude,
                       c.id_categorie, c.nom AS categorie,
                       COUNT(v.id_avis) AS nombre_avis, AVG(v.note) AS moyenne,
                       (SELECT p.chemin
                          FROM avis_photo p JOIN avis v2 ON v2.id_avis = p.id_avis
                         WHERE v2.id_activite = a.id_activite
                         ORDER BY v2.date_avis, p.id_avis_photo LIMIT 1) AS photo
                  FROM activite a
                  JOIN categorie c ON c.id_categorie = a.id_categorie
                  LEFT JOIN avis v ON v.id_activite = a.id_activite
                 WHERE a.est_publique = TRUE AND a.latitude IS NOT NULL AND a.longitude IS NOT NULL
                 GROUP BY a.id_activite
                 ORDER BY a.date_debut";
        $evenements = [];
        foreach ($this->pdo->query($sql) as $ligne) {
            $activite = completerActivite([
                'categorie'    => $ligne['categorie'],
                'id_categorie' => (int) $ligne['id_categorie'],
                'date_debut'   => $ligne['date_debut'],
            ]);
            $evenements[] = [
                'id'        => (int) $ligne['id_activite'],
                'titre'     => $ligne['titre'],
                'categorie' => $ligne['categorie'],
                'adresse'   => $ligne['adresse'],
                'ville'     => $ligne['ville'],
                'latitude'  => (float) $ligne['latitude'],
                'longitude' => (float) $ligne['longitude'],
                'date'      => substr($ligne['date_debut'], 0, 10),
                'heure'     => heure($ligne['date_debut']),
                'couleur'   => $activite['couleur'],
                'icone'     => $activite['icone'],
                'passee'    => $activite['passee'],
                'note'      => [
                    'nombre'  => (int) $ligne['nombre_avis'],
                    'moyenne' => $ligne['moyenne'] === null ? null : round((float) $ligne['moyenne'], 1),
                ],
                'photo'     => $ligne['photo'],
            ];
        }
        return $evenements;
    }
}
