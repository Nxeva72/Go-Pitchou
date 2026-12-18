<?php

/*
 * Démarrage de la session et petits outils de sécurité communs
 * à connexion.php, inscription.php, compte.php et deconnexion.php.
 */

// Cookie de session illisible en JavaScript (httponly) et non envoyé par les autres sites (samesite)
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

require_once __DIR__ . '/database.php';

// Protège un texte avant de l'afficher dans la page (empêche d'injecter du HTML ou du JavaScript)
function e(?string $texte): string
{
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}

// Lit un champ texte envoyé par un formulaire : texte seulement (pas de tableau), sans espaces autour
function champ(string $nom, int $longueurMax = 255): string
{
    $valeur = $_POST[$nom] ?? '';

    if (!is_string($valeur) || !mb_check_encoding($valeur, 'UTF-8')) {
        return '';
    }

    return mb_substr(trim($valeur), 0, $longueurMax);
}

// Jeton anti-CSRF : un nombre aléatoire gardé en session et recopié dans chaque formulaire.
// Un autre site ne le connaît pas, donc il ne peut pas envoyer nos formulaires à notre place.
function jeton(): string
{
    if (empty($_SESSION['jeton'])) {
        $_SESSION['jeton'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['jeton'];
}

function jetonValide(): bool
{
    $jeton = $_POST['jeton'] ?? '';

    return is_string($jeton) && isset($_SESSION['jeton']) && hash_equals($_SESSION['jeton'], $jeton);
}

// Connecte l'utilisateur (nouvel identifiant de session pour éviter le vol de session)
function connecter(int $id, string $pseudo): void
{
    session_regenerate_id(true);
    $_SESSION['utilisateur_id'] = $id;
    $_SESSION['nom_utilisateur'] = $pseudo;
}

// Affiche une page d'erreur propre si la base est inaccessible, au lieu d'une page blanche
function baseIndisponible(Throwable $erreur): never
{
    error_log('Go Pitchou! : ' . $erreur->getMessage());
    http_response_code(500);
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Base indisponible | Go Pitchou!</title>'
        . '<link rel="stylesheet" href="recherche-evenements.css"><link rel="stylesheet" href="inscription.css"></head>'
        . '<body class="auth-page"><main class="page-width auth-main"><section class="auth-panel">'
        . '<h1>Base de données indisponible</h1>'
        . '<p class="auth-subtitle">Le site n’arrive pas à se connecter à la base de données.</p>'
        . (getenv('PITCHOU_DB_PASSWORD') === false
            ? '<p class="auth-subtitle">En local : la variable PITCHOU_DB_PASSWORD n’est pas définie dans ce terminal. Relance le serveur avec ./lancer-demo.sh.</p>'
            : '')
        . '<p><a class="button" href="recherche-evenements.php">Retour au catalogue</a></p>'
        . '</section></main></body></html>';
    exit;
}

// Message affiché une seule fois après une action (inscription à une activité, etc.)
function afficherMessage(): void
{
    if (!isset($_SESSION['message'])) {
        return;
    }
    [$type, $texte] = $_SESSION['message'];
    unset($_SESSION['message']);
    echo '<p class="message-flash message-flash--' . e($type) . '" role="status">' . e($texte) . '</p>';
}
