<?php
/*
 * Créer une activité : réservé aux comptes « Organisateur » ou « Participant & organisateur ».
 * Un compte « Participant » peut changer de profil depuis cette page.
 * Sécurité : requêtes préparées, jeton anti-CSRF, valeurs vérifiées côté serveur, texte échappé avec e().
 */
require_once __DIR__ . '/config/activites.php';

// Il faut être connecté : on revient ici après la connexion
if (!isset($_SESSION['utilisateur_id'])) {
    $_SESSION['retour'] = 'creer-activite.php';
    $_SESSION['message'] = ['info', 'Connecte-toi pour proposer une activité.'];
    header('Location: connexion.php');
    exit;
}

$moi = (int) $_SESSION['utilisateur_id'];
$valeurs = ['titre' => '', 'categorie' => '', 'description' => '', 'date' => '', 'heure' => '',
            'adresse' => '', 'code_postal' => '', 'ville' => '', 'places' => '10'];
$erreurs = [];
$message = null;

try {
    $pdo = connexionBase();

    // Le profil est relu dans la base à chaque fois (il a pu changer)
    $requete = $pdo->prepare('SELECT profil FROM utilisateurs WHERE id = ?');
    $requete->execute([$moi]);
    $profil = (string) $requete->fetchColumn();

    // Un participant peut passer en « Participant & organisateur »
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && champ('devenir_organisateur', 3) === 'oui') {
        if (jetonValide()) {
            $pdo->prepare("UPDATE utilisateurs SET profil = 'les-deux' WHERE id = ?")->execute([$moi]);
            $_SESSION['message'] = ['succes', 'Ton profil est maintenant « Participant & organisateur ».'];
        }
        header('Location: creer-activite.php', true, 303);
        exit;
    }

    $estOrganisateur = in_array($profil, ['organisateur', 'les-deux'], true);
    $categories = $pdo->query('SELECT id_categorie, nom FROM categorie ORDER BY nom')->fetchAll();

    if ($estOrganisateur && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $valeurs = [
            'titre' => champ('titre', 120),
            'categorie' => champ('categorie', 10),
            'description' => champ('description', 1000),
            'date' => champ('date', 10),
            'heure' => champ('heure', 5),
            'adresse' => champ('adresse', 160),
            'code_postal' => champ('code_postal', 5),
            'ville' => champ('ville', 70),
            'places' => champ('places', 3),
        ];

        if (!jetonValide()) {
            $message = 'La page a expiré, réessaie.';
        } else {
            if (mb_strlen($valeurs['titre']) < 3) {
                $erreurs['titre'] = 'Donne un titre à ton activité (3 caractères minimum).';
            }
            if (!in_array((int) $valeurs['categorie'], array_map('intval', array_column($categories, 'id_categorie')), true)) {
                $erreurs['categorie'] = 'Choisis une catégorie.';
            }
            $debut = DateTime::createFromFormat('!Y-m-d H:i', $valeurs['date'] . ' ' . $valeurs['heure']);
            if ($debut === false || $debut->format('Y-m-d H:i') !== $valeurs['date'] . ' ' . $valeurs['heure']) {
                $erreurs['date'] = 'Indique une date et une heure valides.';
            } elseif ($debut <= new DateTime()) {
                $erreurs['date'] = 'L’activité doit avoir lieu dans le futur.';
            }
            if (mb_strlen($valeurs['adresse']) < 3) {
                $erreurs['adresse'] = 'Indique l’adresse du rendez-vous.';
            }
            if (!preg_match('/^\d{5}$/', $valeurs['code_postal'])) {
                $erreurs['code_postal'] = 'Code postal à 5 chiffres.';
            }
            if (mb_strlen($valeurs['ville']) < 2) {
                $erreurs['ville'] = 'Indique la ville.';
            }
            if (!ctype_digit($valeurs['places']) || (int) $valeurs['places'] < 1 || (int) $valeurs['places'] > 200) {
                $erreurs['places'] = 'Entre 1 et 200 places.';
            }

            if ($erreurs === []) {
                $requete = $pdo->prepare(
                    'INSERT INTO activite (titre, description, prix, date_debut, adresse, ville, nb_places_max, est_publique, id_organisateur, id_categorie)
                     VALUES (?, ?, 0, ?, ?, ?, ?, TRUE, ?, ?)'
                );
                $requete->execute([
                    $valeurs['titre'],
                    $valeurs['description'],
                    $debut->format('Y-m-d H:i:00'),
                    $valeurs['adresse'],
                    $valeurs['code_postal'] . ' ' . $valeurs['ville'],
                    (int) $valeurs['places'],
                    $moi,
                    (int) $valeurs['categorie'],
                ]);
                $_SESSION['message'] = ['succes', 'Ton activité est en ligne ! Elle apparaît maintenant dans le catalogue.'];
                header('Location: detail-evenement.php?id=' . (int) $pdo->lastInsertId(), true, 303);
                exit;
            }
            $message = 'Certains champs comportent des erreurs. Vérifie les informations saisies.';
        }
    }
} catch (PDOException $erreur) {
    baseIndisponible($erreur);
}

$erreur = fn (string $champ): string => e($erreurs[$champ] ?? '');
$invalide = fn (string $champ): string => isset($erreurs[$champ]) ? ' aria-invalid="true"' : '';
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Proposer une activité | Go Pitchou!</title>
  <link rel="icon" type="image/png" href="logo.png">
  <link rel="stylesheet" href="recherche-evenements.css">
  <link rel="stylesheet" href="inscription.css">
  <link rel="stylesheet" href="demo.css">
</head>
<body class="auth-page">
<?php require __DIR__ . '/inclus/icones.php'; ?>

  <header class="site-header auth-header">
    <div class="page-width header-top">
      <a class="brand" href="recherche-evenements.php">
        <img src="logo.png" alt="" width="48" height="48">
        <span>go pitchou!</span>
      </a>
      <nav class="site-nav" aria-label="Navigation principale">
        <a href="recherche-evenements.php#resultats">Catalogue</a>
        <a class="button" href="creer-activite.php" aria-current="page">Ajouter une activité</a>
        <?php afficherMenuCompte(); ?>
      </nav>
    </div>
  </header>

  <main class="page-width auth-main">
    <a class="back-link" href="recherche-evenements.php#resultats">
      <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m10 5-7 7 7 7M3 12h18"></path></svg>
      Retour au catalogue
    </a>

    <?php afficherMessage(); ?>

    <?php if (!$estOrganisateur): ?>
      <section class="auth-panel compte-seul" aria-labelledby="titre-profil">
        <h1 id="titre-profil">Proposer une activité</h1>
        <p class="auth-subtitle">Ton profil est « Participant ». Pour créer des activités, passe en profil « Participant &amp; organisateur » : tu pourras toujours t’inscrire aux activités des autres.</p>
        <form action="creer-activite.php" method="post">
          <input type="hidden" name="jeton" value="<?= e(jeton()) ?>">
          <input type="hidden" name="devenir_organisateur" value="oui">
          <button class="button button--green auth-submit" type="submit">Devenir organisateur</button>
        </form>
      </section>
    <?php else: ?>
      <section class="auth-panel compte-seul" aria-labelledby="form-title">
        <h1 id="form-title">Proposer une activité</h1>
        <p class="auth-subtitle">Tous les champs marqués d’un astérisque (*) sont obligatoires.</p>

        <?php if ($message !== null): ?>
          <div class="form-feedback form-feedback--error" role="alert"><?= e($message) ?></div>
        <?php endif; ?>

        <form class="auth-form" action="creer-activite.php" method="post" novalidate>
          <input type="hidden" name="jeton" value="<?= e(jeton()) ?>">

          <div class="form-field">
            <label for="titre">Titre <span aria-hidden="true">*</span></label>
            <input id="titre" name="titre" type="text" maxlength="120" placeholder="Ex. Foot à 5 entre voisins" value="<?= e($valeurs['titre']) ?>" required<?= $invalide('titre') ?>>
            <p class="field-error"><?= $erreur('titre') ?></p>
          </div>

          <div class="form-row">
            <div class="form-field">
              <label for="categorie">Catégorie <span aria-hidden="true">*</span></label>
              <select id="categorie" name="categorie" required<?= $invalide('categorie') ?>>
                <option value="">Choisir…</option>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= (int) $c['id_categorie'] ?>"<?= (string) $c['id_categorie'] === $valeurs['categorie'] ? ' selected' : '' ?>><?= e($c['nom']) ?></option>
                <?php endforeach; ?>
              </select>
              <p class="field-error"><?= $erreur('categorie') ?></p>
            </div>
            <div class="form-field">
              <label for="places">Nombre de places <span aria-hidden="true">*</span></label>
              <input id="places" name="places" type="number" min="1" max="200" value="<?= e($valeurs['places']) ?>" required<?= $invalide('places') ?>>
              <p class="field-error"><?= $erreur('places') ?></p>
            </div>
          </div>

          <div class="form-row">
            <div class="form-field">
              <label for="date">Date <span aria-hidden="true">*</span></label>
              <input id="date" name="date" type="date" min="<?= date('Y-m-d') ?>" value="<?= e($valeurs['date']) ?>" required<?= $invalide('date') ?>>
              <p class="field-error"><?= $erreur('date') ?></p>
            </div>
            <div class="form-field">
              <label for="heure">Heure <span aria-hidden="true">*</span></label>
              <input id="heure" name="heure" type="time" value="<?= e($valeurs['heure']) ?>" required<?= $invalide('date') ?>>
            </div>
          </div>

          <div class="form-field">
            <label for="adresse">Adresse du rendez-vous <span aria-hidden="true">*</span></label>
            <input id="adresse" name="adresse" type="text" maxlength="160" placeholder="Ex. Stade municipal, 8 allée du Stade" value="<?= e($valeurs['adresse']) ?>" required<?= $invalide('adresse') ?>>
            <p class="field-error"><?= $erreur('adresse') ?></p>
          </div>

          <div class="form-row">
            <div class="form-field">
              <label for="code_postal">Code postal <span aria-hidden="true">*</span></label>
              <input id="code_postal" name="code_postal" type="text" inputmode="numeric" maxlength="5" placeholder="92390" value="<?= e($valeurs['code_postal']) ?>" required<?= $invalide('code_postal') ?>>
              <p class="field-error"><?= $erreur('code_postal') ?></p>
            </div>
            <div class="form-field">
              <label for="ville">Ville <span aria-hidden="true">*</span></label>
              <input id="ville" name="ville" type="text" maxlength="70" placeholder="Villeneuve-la-Garenne" value="<?= e($valeurs['ville']) ?>" required<?= $invalide('ville') ?>>
              <p class="field-error"><?= $erreur('ville') ?></p>
            </div>
          </div>

          <div class="form-field">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="4" maxlength="1000" placeholder="Ce qu’on va faire, ce qu’il faut apporter…"><?= e($valeurs['description']) ?></textarea>
          </div>

          <button class="button button--green auth-submit" type="submit">Publier l’activité</button>
        </form>
      </section>
    <?php endif; ?>
  </main>

<?php require __DIR__ . '/inclus/pied.php'; ?>
</body>
</html>
