<?php // début du code PHP
class Message // regroupe les requêtes de la messagerie
{ // début de la classe
    public function __construct(private PDO $pdo) {} // garde la connexion à la base

    private function lancer(string $sql, array $valeurs): PDOStatement // exécute une requête sans risque d'injection
    { // début
        $requete = $this->pdo->prepare($sql); // prépare la requête
        $requete->execute($valeurs); // l'exécute avec les valeurs
        return $requete; // renvoie le résultat
    } // fin

    public function groupes(int $moi, bool $admin): array // liste des groupes visibles
    { // début
        return $this->lancer('SELECT a.id_activite, a.titre, a.date_debut, a.id_organisateur, u.email FROM activite a
            JOIN utilisateurs u ON u.id = a.id_organisateur
            WHERE ? OR a.id_organisateur = ? OR EXISTS (SELECT 1 FROM inscription i WHERE i.id_activite = a.id_activite AND i.id_utilisateur = ?)
            ORDER BY a.date_debut', [(int) $admin, $moi, $moi])->fetchAll(); // admin, organisateur ou inscrit ; u.email = adresse de l'organisateur
    } // fin

    public function membres(int $activite): array // membres d'un groupe
    { // début
        return $this->lancer('SELECT id, nom_utilisateur FROM utilisateurs
            WHERE id IN (SELECT id_organisateur FROM activite WHERE id_activite = ? UNION SELECT id_utilisateur FROM inscription WHERE id_activite = ?)',
            [$activite, $activite])->fetchAll(); // organisateur et inscrits
    } // fin

    public function messages(int $activite): array // messages d'un groupe avec le nombre de lecteurs
    { // début
        return $this->lancer('SELECT m.*, u.nom_utilisateur,
            (SELECT COUNT(*) FROM lecture_message l WHERE l.id_message = m.id_message AND l.id_utilisateur <> m.id_expediteur
              AND (l.id_utilisateur IN (SELECT id_utilisateur FROM inscription WHERE id_activite = m.id_activite)
              OR l.id_utilisateur = (SELECT id_organisateur FROM activite WHERE id_activite = m.id_activite))) AS lecteurs
            FROM message m JOIN utilisateurs u ON u.id = m.id_expediteur
            WHERE m.id_activite = ? ORDER BY m.id_message', [$activite])->fetchAll(); // ne compte que les membres, du plus ancien au plus récent
    } // fin

    public function marquerLus(int $activite, int $moi): void // note que j'ai lu le groupe
    { // début
        $this->lancer('INSERT IGNORE INTO lecture_message SELECT id_message, ? FROM message WHERE id_activite = ?', [$moi, $activite]); // ignore les doublons
    } // fin

    public function envoyer(int $activite, int $moi, string $texte): void // nouveau message
    { // début
        $this->lancer('INSERT INTO message (contenu, id_expediteur, id_activite) VALUES (?, ?, ?)', [$texte, $moi, $activite]); // ajoute la ligne
    } // fin

    public function modifier(int $id, int $activite, int $moi, string $texte): void // modification
    { // début
        $this->lancer('UPDATE message SET contenu = ?, date_modification = NOW() WHERE id_message = ? AND id_activite = ? AND id_expediteur = ?', [$texte, $id, $activite, $moi]); // seulement mon message
    } // fin

    public function supprimer(int $id, int $activite, int $moi): void // suppression
    { // début
        $this->lancer('DELETE FROM message WHERE id_message = ? AND id_activite = ? AND id_expediteur = ?', [$id, $activite, $moi]); // seulement mon message
    } // fin

    public function signaler(int $id, int $activite, int $moi): void // signalement
    { // début
        $this->lancer('INSERT IGNORE INTO signalement_message (id_message, id_utilisateur) SELECT id_message, ? FROM message WHERE id_message = ? AND id_activite = ? AND id_expediteur <> ?', [$moi, $id, $activite, $moi]); // pas mon propre message
    } // fin
} // fin de la classe
