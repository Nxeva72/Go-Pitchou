<?php

// Le membre connecté (table utilisateurs) : seulement ce dont Avis et Carte ont besoin, .
class Membre
{
    public function __construct(private PDO $pdo)
    {
    }

    // [id, pseudo, role] ou null si l'identifiant n'existe pas.
    public function trouverParId(int $id): ?array
    {
        $requete = $this->pdo->prepare('SELECT id, nom_utilisateur AS pseudo, role FROM utilisateurs WHERE id = ?');
        $requete->execute([$id]);
        return $requete->fetch() ?: null;
    }

    // Tous les comptes, pour le menu « Changer de compte » (outil de test local).
    public function lister(): array
    {
        return $this->pdo->query('SELECT id, nom_utilisateur AS pseudo, role FROM utilisateurs ORDER BY nom_utilisateur')->fetchAll();
    }
}
