<?php

class Utilisateur
{
    public function __construct(private PDO $pdo)
    {
    }

    public function trouverParIdentifiant(string $identifiant): array|false
    {
        $requete = $this->pdo->prepare(
            'SELECT id, nom_utilisateur, email, mot_de_passe_hash
             FROM utilisateurs
             WHERE nom_utilisateur = :pseudo OR email = :email'
        );

        $requete->execute([
            'pseudo' => $identifiant,
            'email' => $identifiant,
        ]);

        return $requete->fetch();
    }

    public function creer(string $pseudo, string $email, string $motDePasse): void
    {
        $hash = password_hash($motDePasse, PASSWORD_DEFAULT);

        $requete = $this->pdo->prepare(
            'INSERT INTO utilisateurs (nom_utilisateur, email, mot_de_passe_hash)
             VALUES (:pseudo, :email, :hash)'
        );

        $requete->execute([
            'pseudo' => $pseudo,
            'email' => $email,
            'hash' => $hash,
        ]);
    }
}