<?php
// Petits outils communs aux pages Avis et Carte : texte protégé, jeton de sécurité, dates en français, couleur et icône d'une activité.
// La session est déjà démarrée par index.php.

date_default_timezone_set('Europe/Paris');

// Protège un texte avant de l'écrire dans la page (empêche d'injecter du HTML).
function echapper(?string $texte): string
{
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}

// Jeton secret de la session : il est glissé dans chaque formulaire pour qu'un autre site ne puisse pas le soumettre à ta place.
function jetonCsrf(): string
{
    if (empty($_SESSION['jeton_csrf'])) {
        $_SESSION['jeton_csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['jeton_csrf'];
}

function jetonCsrfValide(?string $jeton): bool
{
    return $jeton !== null && hash_equals($_SESSION['jeton_csrf'] ?? '', $jeton);
}

// ---- Dates en français

const JOURS_COURTS = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
const MOIS_COURTS  = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
const MOIS_LONGS   = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

// « 22 oct. »
function dateCourte(string $dateHeure): string
{
    $d = new DateTime($dateHeure);
    return $d->format('j') . ' ' . MOIS_COURTS[(int) $d->format('n') - 1];
}

// « mer. 21 oct. »
function dateCourteAvecJour(string $dateHeure): string
{
    $d = new DateTime($dateHeure);
    return JOURS_COURTS[(int) $d->format('w')] . ' ' . dateCourte($dateHeure);
}

// « 21 octobre 2026 »
function dateLongue(string $dateHeure): string
{
    $d = new DateTime($dateHeure);
    return $d->format('j') . ' ' . MOIS_LONGS[(int) $d->format('n') - 1] . ' ' . $d->format('Y');
}

// « 19:30 »
function heure(string $dateHeure): string
{
    return (new DateTime($dateHeure))->format('H:i');
}

// Vrai si la page est ouverte depuis cet ordinateur (127.0.0.1) : réserve les outils de test (menu de compte, page tester).
function ordinateurLocal(): bool
{
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

// ---- Apparence d'une activité (couleur et pictogramme)
// Le schéma n'a pas de colonne pour ça : on les déduit du nom de la catégorie.

const COULEURS_ACTIVITE = ['green', 'lime', 'sand', 'peach'];

// Renvoie ['couleur' => ..., 'icone' => ...) pour une catégorie.
function apparenceCategorie(string $nomCategorie, int $idCategorie): array
{
    $nom = mb_strtolower($nomCategorie, 'UTF-8');
    $icone = 'football';
    if (preg_match('/marche|randon|course|footing|running|trail/u', $nom)) {
        $icone = 'shoe';
    } elseif (preg_match('/brunch|repas|cuisine|resto|diner|dîner|caf/u', $nom)) {
        $icone = 'cutlery';
    }
    return ['couleur' => COULEURS_ACTIVITE[$idCategorie % count(COULEURS_ACTIVITE)], 'icone' => $icone];
}

// Ajoute « apparence » (couleur, icone) et « passee » (l'activité a déjà commencé) à une ligne d'activité de la base.
function completerActivite(array $activite): array
{
    $apparence = apparenceCategorie($activite['categorie'], (int) $activite['id_categorie']);
    $activite['couleur'] = $apparence['couleur'];
    $activite['icone']   = $apparence['icone'];
    $activite['passee']  = strtotime($activite['date_debut']) <= time();
    return $activite;
}
