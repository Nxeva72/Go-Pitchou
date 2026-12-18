<?php

/*
 * Accès aux activités (tables activite, categorie, inscription de la base de Yegor)
 * et petites fonctions d'affichage communes au catalogue, à la page détail et à Mon compte.
 * Toutes les requêtes sont préparées : les valeurs tapées par l'utilisateur ne sont jamais collées dans le SQL.
 */

require_once __DIR__ . '/securite.php';

// Colonnes lues pour une activité, avec le nombre d'inscrits et « est-ce que l'utilisateur est inscrit ? »
const SELECT_ACTIVITE = '
    SELECT a.id_activite, a.titre, a.description, a.date_debut, a.adresse, a.ville,
           a.nb_places_max, a.id_organisateur, c.id_categorie, c.nom AS categorie,
           u.nom_utilisateur AS organisateur,
           (SELECT COUNT(*) FROM inscription i WHERE i.id_activite = a.id_activite) AS inscrits,
           EXISTS (SELECT 1 FROM inscription i2
                   WHERE i2.id_activite = a.id_activite AND i2.id_utilisateur = :utilisateur) AS est_inscrit
    FROM activite a
    JOIN categorie c ON c.id_categorie = a.id_categorie
    JOIN utilisateurs u ON u.id = a.id_organisateur';

// Dans un LIKE, % et _ sont des jokers : on les échappe pour chercher le vrai caractère
function motifLike(string $texte): string
{
    return '%' . addcslashes($texte, '%_\\') . '%';
}

// Catalogue : activités publiques à venir, filtrées par mot-clé et lieu
function chercherActivites(PDO $pdo, string $motCle, string $lieu, string $tri): array
{
    $sql = SELECT_ACTIVITE . ' WHERE a.est_publique = TRUE AND a.date_debut >= NOW()';
    $parametres = ['utilisateur' => (int) ($_SESSION['utilisateur_id'] ?? 0)];

    if ($motCle !== '') {
        $sql .= ' AND (a.titre LIKE :mot1 OR c.nom LIKE :mot2 OR a.description LIKE :mot3)';
        $parametres['mot1'] = $parametres['mot2'] = $parametres['mot3'] = motifLike($motCle);
    }

    if ($lieu !== '') {
        if (preg_match('/\b(\d{5})\b/', $lieu, $chiffres)) {
            // Code postal complet : la colonne ville commence par le code postal (« 92390 Villeneuve-la-Garenne »)
            $sql .= ' AND a.ville LIKE :lieu';
            $parametres['lieu'] = $chiffres[1] . '%';
        } elseif (preg_match('/^(\d{2})$|\((\d{2})\)/', $lieu, $chiffres)) {
            // Département : « 92 » ou « Hauts-de-Seine (92) »
            $sql .= ' AND a.ville LIKE :lieu';
            $parametres['lieu'] = ($chiffres[1] !== '' ? $chiffres[1] : $chiffres[2]) . '%';
        } else {
            $sql .= ' AND (a.ville LIKE :lieu1 OR a.adresse LIKE :lieu2)';
            $parametres['lieu1'] = $parametres['lieu2'] = motifLike($lieu);
        }
    }

    // Le tri vient d'une liste fixe : on ne met jamais la valeur reçue dans le SQL
    $sql .= $tri === 'places'
        ? ' ORDER BY (a.nb_places_max - inscrits) DESC, a.date_debut'
        : ' ORDER BY a.date_debut';

    $requete = $pdo->prepare($sql);
    $requete->execute($parametres);

    return $requete->fetchAll();
}

// Une activité publique par son numéro (false si elle n'existe pas)
function trouverActivite(PDO $pdo, int $id): array|false
{
    $requete = $pdo->prepare(SELECT_ACTIVITE . ' WHERE a.id_activite = :id AND a.est_publique = TRUE');
    $requete->execute(['utilisateur' => (int) ($_SESSION['utilisateur_id'] ?? 0), 'id' => $id]);

    return $requete->fetch();
}

// Pseudos des inscrits à une activité
function listerParticipants(PDO $pdo, int $id): array
{
    $requete = $pdo->prepare(
        'SELECT u.nom_utilisateur FROM inscription i JOIN utilisateurs u ON u.id = i.id_utilisateur
         WHERE i.id_activite = ? ORDER BY i.date_inscription'
    );
    $requete->execute([$id]);

    return $requete->fetchAll(PDO::FETCH_COLUMN);
}

// Activités auxquelles l'utilisateur connecté est inscrit (page Mon compte)
function activitesDe(PDO $pdo, int $idUtilisateur): array
{
    $requete = $pdo->prepare(
        SELECT_ACTIVITE . ' WHERE EXISTS (SELECT 1 FROM inscription i3
                                          WHERE i3.id_activite = a.id_activite AND i3.id_utilisateur = :moi)
                            ORDER BY a.date_debut'
    );
    $requete->execute(['utilisateur' => $idUtilisateur, 'moi' => $idUtilisateur]);

    return $requete->fetchAll();
}

// Activités créées par l'utilisateur (page Mon compte), avec la liste de leurs inscrits
function activitesOrganiseesPar(PDO $pdo, int $idUtilisateur): array
{
    $requete = $pdo->prepare(SELECT_ACTIVITE . ' WHERE a.id_organisateur = :moi ORDER BY a.date_debut');
    $requete->execute(['utilisateur' => $idUtilisateur, 'moi' => $idUtilisateur]);
    $activites = $requete->fetchAll();

    foreach ($activites as $i => $activite) {
        $activites[$i]['participants'] = listerParticipants($pdo, (int) $activite['id_activite']);
    }

    return $activites;
}

// ---------- Affichage ----------

const JOURS = ['Dim.', 'Lun.', 'Mar.', 'Mer.', 'Jeu.', 'Ven.', 'Sam.'];
const MOIS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
const MOIS_PASTILLE = ['Janv', 'Févr', 'Mars', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sept', 'Oct', 'Nov', 'Déc'];
const MOIS_LONGS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

function dateCourte(string $dateHeure): string   // « Mer. 13 janv. »
{
    $d = new DateTime($dateHeure);
    return JOURS[(int) $d->format('w')] . ' ' . $d->format('j') . ' ' . MOIS[(int) $d->format('n') - 1];
}

function dateLongue(string $dateHeure): string   // « 13 janvier 2027 »
{
    $d = new DateTime($dateHeure);
    return $d->format('j') . ' ' . MOIS_LONGS[(int) $d->format('n') - 1] . ' ' . $d->format('Y');
}

function moisPastille(string $dateHeure): string { return MOIS_PASTILLE[(int) (new DateTime($dateHeure))->format('n') - 1]; }
function jour(string $dateHeure): string { return (new DateTime($dateHeure))->format('j'); }
function heure(string $dateHeure): string { return (new DateTime($dateHeure))->format('H:i'); }

// « 92390 Villeneuve-la-Garenne » → « Villeneuve-la-Garenne »
function villeSansCodePostal(?string $ville): string
{
    return trim(preg_replace('/^\d{5}\s*/', '', $ville ?? ''));
}

// Couleur de la carte (4 couleurs du design de Lola) et icône selon la catégorie
function couleurActivite(array $a): string
{
    return ['green', 'lime', 'sand', 'peach'][(int) $a['id_activite'] % 4];
}

function iconeActivite(array $a): string
{
    $nom = mb_strtolower($a['categorie']);
    if (preg_match('/course|marche|footing|randon/u', $nom)) {
        return 'shoe';
    }
    if (preg_match('/cuisine|brunch|repas/u', $nom)) {
        return 'cutlery';
    }
    if (preg_match('/lecture|livre/u', $nom)) {
        return 'book';
    }
    return 'football';
}

function placesRestantes(array $a): int
{
    return max(0, (int) $a['nb_places_max'] - (int) $a['inscrits']);
}

// Met le mot recherché en valeur avec <mark> ; chaque morceau est échappé
function surligner(string $texte, string $motCle): string
{
    if ($motCle === '') {
        return e($texte);
    }
    $morceaux = preg_split('/(' . preg_quote($motCle, '/') . ')/iu', $texte, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($morceaux === false) {
        return e($texte);
    }
    $html = '';
    foreach ($morceaux as $i => $morceau) {
        $html .= $i % 2 === 1 ? '<mark>' . e($morceau) . '</mark>' : e($morceau);
    }
    return $html;
}

// Menu de l'icône de compte, selon que l'utilisateur est connecté ou non
function afficherMenuCompte(): void
{
    $connecte = isset($_SESSION['utilisateur_id']);
    ?>
        <details class="account-menu">
          <summary class="icon-button" aria-label="Menu du compte">
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
              <circle cx="12" cy="7" r="4"></circle>
              <path d="M4 21a8 8 0 0 1 16 0"></path>
            </svg>
          </summary>
          <div class="account-menu-links">
            <?php if ($connecte): ?>
              <a href="compte.php">Mon compte (<?= e($_SESSION['nom_utilisateur']) ?>)</a>
              <a href="messagerie.php">Mes discussions</a>
              <form action="deconnexion.php" method="post">
                <input type="hidden" name="jeton" value="<?= e(jeton()) ?>">
                <button type="submit">Se déconnecter</button>
              </form>
            <?php else: ?>
              <a href="inscription.php#form-title">Créer un compte</a>
              <a href="connexion.php">Connexion</a>
            <?php endif; ?>
          </div>
        </details>
    <?php
}

// Bouton d'une activité : S'inscrire / Se désinscrire / Complet / Tu organises
function afficherBoutonParticipation(array $a, string $depuis, array $recherche = []): void
{
    $places = placesRestantes($a);
    $moi = (int) ($_SESSION['utilisateur_id'] ?? 0);

    if ($moi !== 0 && (int) $a['id_organisateur'] === $moi) {
        echo '<button class="button button--waiting" type="button" disabled>Tu organises</button>';
        return;
    }
    if (!$a['est_inscrit'] && $places === 0) {
        echo '<button class="button button--waiting" type="button" disabled>Liste d’attente</button>';
        return;
    }
    ?>
    <form class="participer-form" action="participer.php" method="post">
      <input type="hidden" name="jeton" value="<?= e(jeton()) ?>">
      <input type="hidden" name="id_activite" value="<?= (int) $a['id_activite'] ?>">
      <input type="hidden" name="depuis" value="<?= e($depuis) ?>">
      <?php foreach ($recherche as $nom => $valeur): ?>
        <input type="hidden" name="r_<?= e($nom) ?>" value="<?= e($valeur) ?>">
      <?php endforeach; ?>
      <?php if ($a['est_inscrit']): ?>
        <input type="hidden" name="choix" value="annuler">
        <button class="button button--waiting" type="submit">Se désinscrire</button>
      <?php else: ?>
        <input type="hidden" name="choix" value="inscrire">
        <button class="button" type="submit">S’inscrire</button>
      <?php endif; ?>
    </form>
    <?php
}
