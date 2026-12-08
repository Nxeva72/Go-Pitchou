<?php
// Blocs HTML de la page Avis : une fonction par bloc. Elles écrivent du HTML et ne touchent pas à la base.
// $c (contexte) : activite, activites, participants, avis, notesMembres, membre, idUtilisateur, tri, jeton, estParticipant (voir AvisController).
require_once __DIR__ . '/../Models/Avis.php';

const TRIS_AFFICHES = ['pertinence' => 'Pertinence', 'recents' => 'Plus récents', 'croissante' => 'Note croissante', 'decroissante' => 'Note décroissante'];
const MESSAGE_NOTE = 'Choisissez une note de 1 à 5 étoiles.';

// ---- Petits morceaux de HTML

// « 4,5 / 5 · 2 avis » ou « Pas encore noté ».
function formaterMoyenne(int $nombre, ?float $moyenne): string
{
    return $nombre === 0 ? 'Pas encore noté' : number_format($moyenne, 1, ',', '') . ' / 5 · ' . $nombre . ' avis';
}

// Cinq étoiles dessinées, les premières remplies (la moyenne est arrondie à l'entier le plus proche).
function etoiles(?float $valeur): string
{
    $remplies = (int) round((float) $valeur);
    $html = '<span class="stars-static" role="img" aria-label="' . $remplies . ' sur 5">';
    for ($position = 1; $position <= 5; $position++) {
        $html .= '<svg class="icon' . ($position <= $remplies ? ' is-on' : '') . '" aria-hidden="true"><use href="#icon-star"></use></svg>';
    }
    return $html . '</span>';
}

// Les cinq étoiles cliquables (boutons radio) d'un formulaire.
function etoilesFormulaire(): string
{
    $html = '<div class="stars">';
    for ($valeur = 1; $valeur <= 5; $valeur++) {
        $html .= '<label class="star"><input class="sr-only" type="radio" name="note" value="' . $valeur . '">'
            . '<span class="sr-only">' . $valeur . ' étoile' . ($valeur > 1 ? 's' : '') . ' sur 5</span>'
            . '<span class="star-shape" aria-hidden="true"><svg class="icon"><use href="#icon-star"></use></svg></span></label>';
    }
    return $html . '</div>';
}

// Rond coloré avec l'initiale.
function pastille(string $pseudo, int $idUtilisateur): string
{
    return '<span class="avatar avatar--' . COULEURS_ACTIVITE[$idUtilisateur % count(COULEURS_ACTIVITE)] . '">'
        . echapper(mb_strtoupper(mb_substr($pseudo, 0, 1))) . '</span>';
}

function badgeOrganisateur(int $idUtilisateur, array $c): string
{
    return $idUtilisateur === (int) $c['activite']['id_organisateur'] ? '<span class="badge-organizer">Organisateur</span>' : '';
}

// Champs cachés communs à tous les formulaires : jeton de sécurité, action, activité affichée, tri en cours.
function champsCaches(string $action, array $c, array $en_plus = []): string
{
    $champs = ['jeton' => $c['jeton'], 'action_avis' => $action, 'id_activite' => $c['activite']['id_activite'], 'tri' => $c['tri']] + $en_plus;
    $html = '';
    foreach ($champs as $nom => $valeur) {
        $html .= '<input type="hidden" name="' . $nom . '" value="' . echapper((string) $valeur) . '">';
    }
    return $html;
}

// Petit formulaire d'un seul bouton (aimer, supprimer…).
function boutonAction(string $action, array $en_plus, string $bouton, array $c): string
{
    return '<form method="post" action="index.php?action=avis" class="action-form">' . champsCaches($action, $c, $en_plus) . $bouton . '</form>';
}

function boutonSupprimer(string $action, array $en_plus, array $c): string
{
    return boutonAction($action, $en_plus, '<button type="submit" class="delete-button" data-confirmer>Supprimer</button>', $c);
}

function boutonLike(array $avis, array $c): string
{
    $aime = (int) $avis['aime'] > 0;
    $proprio = (int) $avis['id_utilisateur'] === $c['idUtilisateur'];
    $texte = ($aime ? 'Retirer mon like' : 'Aimer cet avis') . ' (' . (int) $avis['nombre_likes'] . ')';
    $bouton = '<button type="submit" class="like-button' . ($aime ? ' is-liked' : '') . '" aria-pressed="' . ($aime ? 'true' : 'false') . '" aria-label="' . $texte . '"'
        . ($proprio ? ' disabled title="Vous ne pouvez pas aimer votre propre avis"' : '') . '>'
        . '<svg class="icon" aria-hidden="true"><use href="#icon-heart"></use></svg><span>' . (int) $avis['nombre_likes'] . '</span></button>';
    return boutonAction('aimer', ['id_avis' => $avis['id_avis']], $bouton, $c);
}

// ---- Blocs de la page

function afficherMessage(?array $message): void
{
    if ($message) {
        echo '<p class="panel flash flash--' . $message[0] . '" role="status">' . echapper($message[1]) . "</p>\n";
    }
}

// Les cartes de choix de l'événement, en haut de la page.
function afficherOnglets(array $c): void
{
    echo '<section class="panel event-picker" aria-labelledby="event-picker-title"><h2 id="event-picker-title">Choisir un événement</h2><ul class="event-tabs" id="event-tabs">';
    foreach ($c['activites'] as $a) {
        $courant = (int) $a['id_activite'] === (int) $c['activite']['id_activite'] ? ' aria-current="true"' : '';
        $note = formaterMoyenne((int) $a['nombre_avis'], $a['moyenne'] === null ? null : (float) $a['moyenne']);
        echo '<li><a class="event-tab" href="index.php?action=avis&amp;evenement=' . (int) $a['id_activite'] . '&amp;tri=' . echapper($c['tri']) . '"' . $courant . '>'
            . '<span class="event-tab-visual event-tab-visual--' . $a['couleur'] . '"><svg class="icon" aria-hidden="true"><use href="#icon-' . $a['icone'] . '"></use></svg></span>'
            . '<span class="event-tab-text"><strong>' . echapper($a['titre']) . '</strong>'
            . '<span>' . dateCourte($a['date_debut']) . ' · ' . ($a['passee'] ? 'Terminé' : 'À venir') . '</span>'
            . '<span class="event-tab-average">' . $note . '</span></span></a></li>';
    }
    echo "</ul></section>\n";
}

// Bandeau de l'événement : infos, note moyenne et répartition des notes.
function afficherBandeau(array $c): void
{
    $a = $c['activite'];
    $notes = array_map('intval', array_column($c['avis'], 'note'));
    $moyenne = Avis::moyenne($notes);
    $nombre = count($notes);
    ?>
    <section class="event-hero event-hero--<?= $a['couleur'] ?>" id="event-hero" aria-label="Événement choisi">
      <span class="hero-visual"><svg class="icon" aria-hidden="true"><use href="#icon-<?= $a['icone'] ?>"></use></svg></span>
      <div class="hero-info">
        <p class="hero-tag"><?= $a['passee'] ? 'Terminé' : 'À venir' ?> · <?= echapper($a['categorie']) ?></p>
        <h2><?= echapper($a['titre']) ?></h2>
        <p><?= dateLongue($a['date_debut']) ?> · <?= heure($a['date_debut']) ?></p>
        <p><?= echapper($a['adresse']) ?>, <?= echapper($a['ville']) ?></p>
        <p class="hero-participants"><?= count($c['participants']) ?> participants · organisé par <?= echapper($c['participants'][0]['pseudo'] ?? '') ?></p>
      </div>
      <div class="hero-score">
        <p class="hero-average"><?= $moyenne === null ? '–' : number_format($moyenne, 1, ',', '') ?></p>
        <?= etoiles($moyenne) ?>
        <p class="hero-count"><?= $nombre ?> avis</p>
        <ul class="distribution">
<?php foreach (Avis::repartition($c['avis']) as $etoile => $combien): ?>
          <li><span><?= $etoile ?> ★</span><span class="distribution-track"><span class="distribution-fill" style="width: <?= $nombre ? round($combien / $nombre * 100) : 0 ?>%"></span></span><span><?= $combien ?></span></li>
<?php endforeach; ?>
        </ul>
      </div>
    </section>
<?php
}

// Miniature cliquable ; $indice = rang de la photo dans la galerie (utilisé par visionneuse.js).
function miniature(array $photo, int $indice): string
{
    return '<li><button class="thumb" type="button" data-indice="' . $indice . '"><img src="' . echapper($photo['chemin']) . '" alt="' . echapper($photo['legende']) . '"></button></li>';
}

function afficherGalerie(array $photos): void
{
    if (!$photos) {
        return;
    }
    echo '<section class="panel gallery" id="gallery" aria-labelledby="gallery-title"><h2 id="gallery-title">Photos de l’événement</h2><ul class="gallery-grid" id="gallery-list">';
    foreach ($photos as $indice => $photo) {
        echo miniature($photo, $indice);
    }
    echo "</ul></section>\n";
}

// Une ligne de la liste d'avis. $premierePhoto : rang de sa première photo dans la galerie.
function afficherUnAvis(array $avis, array $c, array $photosGalerie, int $premierePhoto): void
{
    $idAuteur = (int) $avis['id_utilisateur'];
    echo '<li class="review" id="avis-' . (int) $avis['id_avis'] . '">' . pastille($avis['pseudo'], $idAuteur) . '<div class="review-body">'
        . '<p class="review-head"><strong>' . echapper($avis['pseudo']) . '</strong>' . badgeOrganisateur($idAuteur, $c) . ' · ' . dateCourte($avis['date_avis']) . '</p>'
        . etoiles((float) $avis['note']);
    if ($avis['commentaire']) {
        echo '<p class="review-comment">' . echapper($avis['commentaire']) . '</p>';
    }
    if ($avis['photos']) {
        echo '<ul class="review-photos">';
        foreach ($avis['photos'] as $decalage => $chemin) {
            echo miniature($photosGalerie[$premierePhoto + $decalage], $premierePhoto + $decalage);
        }
        echo '</ul>';
    }
    echo '<div class="review-actions">' . boutonLike($avis, $c);
    if (Avis::peutSupprimer($c['membre'], $idAuteur)) {
        echo boutonSupprimer('supprimer_avis', ['id_avis' => $avis['id_avis']], $c);
    }
    echo '</div></div></li>';
}

// Liste des avis avec le choix du tri.
function afficherAvis(array $c, array $photosGalerie): void
{
    ?>
        <section class="panel" id="avis-liste" aria-labelledby="reviews-title">
          <div class="section-head">
            <h2 id="reviews-title">Avis des participants</h2>
            <form class="sort" method="get" action="index.php">
              <input type="hidden" name="action" value="avis">
              <input type="hidden" name="evenement" value="<?= (int) $c['activite']['id_activite'] ?>">
              <label for="sort-select">Trier par</label>
              <select id="sort-select" name="tri" data-envoi-auto>
<?php foreach (TRIS_AFFICHES as $valeur => $nom): ?>
                <option value="<?= $valeur ?>"<?= $valeur === $c['tri'] ? ' selected' : '' ?>><?= $nom ?></option>
<?php endforeach; ?>
              </select>
              <noscript><button class="button button--light" type="submit">Trier</button></noscript>
            </form>
          </div>
          <ul class="review-list" id="event-reviews">
<?php
    if (!$c['avis']) {
        echo '<li class="empty">Aucun avis pour le moment.</li>';
    }
    $premierePhoto = 0;
    foreach ($c['avis'] as $avis) {
        afficherUnAvis($avis, $c, $photosGalerie, $premierePhoto);
        $premierePhoto += count($avis['photos']);
    }
?>
          </ul>
        </section>
<?php
}

// Formulaire « Donner mon avis » (masqué pour les non-participants, bloqué avec un message si l'événement n'a pas eu lieu ou si l'avis existe déjà).
function afficherFormulaireAvis(array $c, ?array $monAvis): void
{
    if (!$c['estParticipant']) {
        return;
    }
    $blocage = '';
    if (!$c['activite']['passee']) {
        $blocage = 'Cet événement n’a pas encore eu lieu : les avis ouvriront après.';
    } elseif ($monAvis) {
        $blocage = 'Vous avez déjà donné votre avis : ' . (int) $monAvis['note'] . ' / 5.';
    }
    ?>
        <form class="panel<?= $blocage ? ' is-blocked' : '' ?>" id="event-form" method="post" action="index.php?action=avis" enctype="multipart/form-data" autocomplete="off">
          <?= champsCaches('publier_avis', $c) ?>
          <fieldset class="review-fieldset"<?= $blocage ? ' disabled' : '' ?>>
            <legend>Donner mon avis</legend>
            <?= etoilesFormulaire() ?>
            <label class="field-label" for="event-comment">Commentaire (facultatif)</label>
            <textarea id="event-comment" name="commentaire" rows="3" maxlength="<?= Avis::LONGUEUR_COMMENTAIRE ?>"></textarea>
            <div class="photo-field">
              <span class="field-label">Photos (facultatif, <?= Avis::NB_PHOTOS_MAX ?> maximum)</span>
              <input class="sr-only" type="file" id="event-photos" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple>
              <label class="button button--light photo-add" for="event-photos">Ajouter des photos</label>
              <ul class="photo-previews" id="photo-previews"></ul>
            </div>
            <button class="button" type="submit">Publier mon avis</button>
            <p class="form-status" id="event-status" role="status"><?= echapper($blocage ?: MESSAGE_NOTE) ?></p>
          </fieldset>
        </form>
<?php
}

// Participants avec leur moyenne ; un clic déplie les notes reçues.
function afficherParticipants(array $c): void
{
    echo '<section class="panel" id="participants" aria-labelledby="participants-title"><h2 id="participants-title">Participants</h2><ul class="participant-list" id="participant-list">';
    foreach ($c['participants'] as $p) {
        $idP = (int) $p['id_utilisateur'];
        $recues = array_values(array_filter($c['notesMembres'], fn($n) => (int) $n['id_cible'] === $idP));
        $moyenne = Avis::moyenne(array_map('intval', array_column($recues, 'note')));
        echo '<li><details><summary><span class="participant-name">' . pastille($p['pseudo'], $idP) . '<strong>' . echapper($p['pseudo']) . '</strong>' . badgeOrganisateur($idP, $c) . '</span>'
            . '<span class="participant-average">' . formaterMoyenne(count($recues), $moyenne) . '</span></summary>';
        echo $recues ? notesRecues($recues, $c) : '<p class="empty">Aucune note pour le moment.</p>';
        echo '</details></li>';
    }
    echo "</ul></section>\n";
}

function notesRecues(array $notes, array $c): string
{
    $html = '<ul class="received-notes">';
    foreach ($notes as $note) {
        $html .= '<li><p class="review-head"><strong>' . echapper($note['auteur']) . '</strong>' . badgeOrganisateur((int) $note['id_auteur'], $c) . ' · ' . dateCourte($note['date_avis']) . '</p>'
            . etoiles((float) $note['note']);
        if ($note['commentaire']) {
            $html .= '<p class="review-comment">' . echapper($note['commentaire']) . '</p>';
        }
        if (Avis::peutSupprimer($c['membre'], (int) $note['id_auteur'])) {
            $html .= boutonSupprimer('supprimer_note', ['id_note' => $note['id_avis_membre']], $c);
        }
        $html .= '</li>';
    }
    return $html . '</ul>';
}

// Formulaire « Noter un participant ».
function afficherFormulaireNote(array $c): void
{
    if (!$c['estParticipant']) {
        return;
    }
    $blocage = $c['activite']['passee'] ? '' : 'Cet événement n’a pas encore eu lieu : les notes ouvriront après.';
    ?>
        <form class="panel<?= $blocage ? ' is-blocked' : '' ?>" id="member-form" method="post" action="index.php?action=avis" autocomplete="off">
          <?= champsCaches('noter_participant', $c) ?>
          <fieldset class="review-fieldset"<?= $blocage ? ' disabled' : '' ?>>
            <legend>Noter un participant</legend>
            <div class="sort">
              <label for="member-select">Participant</label>
              <select id="member-select" name="cible">
<?php foreach ($c['participants'] as $p): if ((int) $p['id_utilisateur'] === $c['idUtilisateur']) continue; ?>
                <option value="<?= (int) $p['id_utilisateur'] ?>"><?= echapper($p['pseudo']) ?></option>
<?php endforeach; ?>
              </select>
            </div>
            <?= etoilesFormulaire() ?>
            <label class="field-label" for="member-comment">Commentaire (facultatif)</label>
            <textarea id="member-comment" name="commentaire" rows="3" maxlength="<?= Avis::LONGUEUR_COMMENTAIRE ?>"></textarea>
            <button class="button" type="submit">Publier ma note</button>
            <p class="form-status" id="member-status" role="status"><?= echapper($blocage ?: MESSAGE_NOTE) ?></p>
          </fieldset>
        </form>
<?php
}

// Fenêtre « photo en grand » (ouverte par visionneuse.js).
function fenetrePhoto(): string
{
    return '<dialog class="lightbox" id="lightbox" aria-label="Photo en grand">'
        . '<button class="lightbox-close" id="lightbox-close" type="button" aria-label="Fermer"><svg class="icon" aria-hidden="true"><use href="#icon-close"></use></svg></button>'
        . '<button class="lightbox-nav lightbox-prev" id="lightbox-prev" type="button" aria-label="Photo précédente">‹</button>'
        . '<figure class="lightbox-figure"><img id="lightbox-image" alt=""><figcaption id="lightbox-caption"></figcaption></figure>'
        . '<button class="lightbox-nav lightbox-next" id="lightbox-next" type="button" aria-label="Photo suivante">›</button></dialog>';
}
