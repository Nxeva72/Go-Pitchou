<?php
/*
 * Déconnexion : seulement par le bouton de la page Mon compte (POST + jeton anti-CSRF).
 */
require_once __DIR__ . '/config/securite.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !jetonValide()) {
    header('Location: compte.php', true, 303);
    exit;
}

// On vide la session, on supprime le cookie, puis on détruit la session
$_SESSION = [];
$parametres = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => $parametres['path'],
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_destroy();

header('Location: recherche-evenements.html', true, 303);
exit;
