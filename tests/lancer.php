<?php
// Lance les vérifications de la base. Chaque fonctionnalité apporte son fichier tests/verifications_<nom>.php
// (il définit une fonction verifications<Nom>(PDO $pdo): array) : seuls les fichiers présents sont lancés.
// Utilisé par le terminal (php tests/tester.php) et par la page index.php?action=tester.
require_once __DIR__ . '/../config/database.php';

const TABLES_ATTENDUES = [
    'utilisateurs', 'categorie', 'activite', 'inscription', 'avis', 'favori', 'interet', 'message', 'faq', 'page_legale', 'contact',
    'avis_membre', 'avis_like', 'avis_photo',
];

// Renvoie la liste [[nom de la vérification, réussie ?], ...].
function lancerVerifications(PDO $pdo): array
{
    $resultats = verificationsBase($pdo);
    if (!end($resultats)[1]) {
        return $resultats; // inutile d'aller plus loin sans les données de test
    }
    foreach (['Avis' => 'avis', 'Carte' => 'carte'] as $nom => $fichier) {
        $chemin = __DIR__ . "/verifications_$fichier.php";
        if (is_file($chemin)) {
            require_once $chemin;
            $resultats = array_merge($resultats, ('verifications' . $nom)($pdo));
        }
    }
    return $resultats;
}

// Contenu de chaque table : [table => nombre de lignes].
function compterLignes(PDO $pdo): array
{
    $comptes = [];
    foreach (TABLES_ATTENDUES as $table) {
        $comptes[$table] = (int) $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
    }
    return $comptes;
}

// Identifiants des données de test, par pseudo ou par début de titre.
function idMembreTest(PDO $pdo, string $pseudo): int
{
    $requete = $pdo->prepare('SELECT id FROM utilisateurs WHERE nom_utilisateur = ?');
    $requete->execute([$pseudo]);
    return (int) $requete->fetchColumn();
}

function idActiviteTest(PDO $pdo, string $debutTitre): int
{
    $requete = $pdo->prepare('SELECT id_activite FROM activite WHERE titre LIKE ?');
    $requete->execute([$debutTitre . '%']);
    return (int) $requete->fetchColumn();
}
