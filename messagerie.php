<?php
/*
 * Messagerie de groupe (Marie-Alexandrine) : une discussion par activité,
 * ouverte à l'organisateur et aux inscrits (et aux modérateurs / administrateurs).
 * Le modèle app/Models/Message.php est celui de sa branche, sans modification ;
 * cette page reprend son contrôleur et sa vue au format de la branche demo.
 * Sécurité : requêtes préparées (modèle), jeton anti-CSRF, accès vérifié pour chaque groupe,
 * on ne modifie / supprime que ses propres messages, texte échappé avec e().
 */
require_once __DIR__ . '/config/activites.php';
require_once __DIR__ . '/app/Models/Message.php';

if (!isset($_SESSION['utilisateur_id'])) {
    $_SESSION['retour'] = 'messagerie.php';
    $_SESSION['message'] = ['info', 'Connecte-toi pour voir les discussions de tes activités.'];
    header('Location: connexion.php');
    exit;
}

$moi = (int) $_SESSION['utilisateur_id'];

try {
    $pdo = connexionBase();
    $modele = new Message($pdo);

    $requete = $pdo->prepare('SELECT role FROM utilisateurs WHERE id = ?');
    $requete->execute([$moi]);
    $admin = in_array($requete->fetchColumn(), ['administrateur', 'moderateur'], true);

    // Mes groupes : activités que j'organise ou auxquelles je suis inscrit
    $groupes = $modele->groupes($moi, $admin);

    $demande = $_GET['groupe'] ?? '';
    $choix = is_string($demande) && ctype_digit($demande) ? (int) $demande : (int) ($groupes[0]['id_activite'] ?? 0);

    // Le groupe n'est ouvert que s'il fait partie de mes groupes : c'est le contrôle d'accès
    $groupe = null;
    foreach ($groupes as $g) {
        if ((int) $g['id_activite'] === $choix) {
            $groupe = $g;
        }
    }

    // Groupe demandé dont je ne fais pas partie : on ne montre rien de lui et on ouvre mes discussions
    if ($groupe === null && $groupes !== [] && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        $_SESSION['message'] = ['erreur', 'Cette discussion est réservée aux participants de l’activité.'];
        header('Location: messagerie.php?groupe=' . (int) $groupes[0]['id_activite'], true, 303);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if ($groupe === null || !jetonValide()) {
            http_response_code(403);
            exit('Action refusée.');
        }
        $id = (int) champ('id', 10);
        $texte = champ('texte', 1000);
        $action = champ('faire', 10);

        if ($action === 'envoyer' && $texte !== '') {
            $modele->envoyer($choix, $moi, $texte);
        } elseif ($action === 'modifier' && $texte !== '') {
            $modele->modifier($id, $choix, $moi, $texte);
        } elseif ($action === 'supprimer') {
            $modele->supprimer($id, $choix, $moi);
        } elseif ($action === 'signaler') {
            $modele->signaler($id, $choix, $moi);
            $_SESSION['message'] = ['succes', 'Signalement enregistré.'];
        }
        // On recharge la page en GET : actualiser ne renvoie pas le formulaire
        header('Location: messagerie.php?groupe=' . $choix, true, 303);
        exit;
    }

    if ($groupe !== null) {
        $modele->marquerLus($choix, $moi);
    }
    $messages = $groupe !== null ? $modele->messages($choix) : [];
    $membres = $groupe !== null ? $modele->membres($choix) : [];
} catch (PDOException $erreur) {
    baseIndisponible($erreur);
}

$jetonHtml = '<input type="hidden" name="jeton" value="' . e(jeton()) . '">';
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mes discussions | Go Pitchou!</title>
  <link rel="icon" type="image/png" href="logo.png">
  <link rel="stylesheet" href="recherche-evenements.css">
  <link rel="stylesheet" href="detail-evenement.css">
  <link rel="stylesheet" href="demo.css">
  <link rel="stylesheet" href="messagerie.css">
  <script defer src="messagerie.js"></script>
</head>
<body class="detail-page">
<?php require __DIR__ . '/inclus/icones.php'; ?>

  <header class="site-header detail-header">
    <div class="page-width header-top">
      <a class="brand" href="recherche-evenements.php">
        <img src="logo.png" alt="" width="48" height="48">
        go pitchou!
      </a>
      <nav class="site-nav" aria-label="Navigation principale">
        <a href="recherche-evenements.php#resultats">Catalogue</a>
        <a href="messagerie.php" aria-current="page">Messages</a>
        <a class="button" href="creer-activite.php">Ajouter une activité</a>
        <?php afficherMenuCompte(); ?>
      </nav>
    </div>
  </header>

  <main class="page-width detail-main">
    <h1 class="titre-messagerie">Mes discussions</h1>
    <?php afficherMessage(); ?>

    <?php if ($groupe === null): ?>
      <section class="message-vide">
        <h2>Aucune discussion pour l’instant</h2>
        <p>Inscris-toi à une activité (ou crée la tienne) pour discuter avec le groupe.</p>
        <a class="button" href="recherche-evenements.php#resultats">Voir le catalogue</a>
      </section>
    <?php else: ?>
      <div class="messagerie">
        <nav class="groupes" aria-label="Mes groupes">
          <?php foreach ($groupes as $g): ?>
            <a href="messagerie.php?groupe=<?= (int) $g['id_activite'] ?>"<?= (int) $g['id_activite'] === $choix ? ' aria-current="true"' : '' ?>><?= e($g['titre']) ?><span class="groupe-date"><?= dateCourte($g['date_debut']) ?></span></a>
          <?php endforeach; ?>
        </nav>

        <section class="discussion">
          <h2><a href="detail-evenement.php?id=<?= (int) $groupe['id_activite'] ?>"><?= e($groupe['titre']) ?></a></h2>
          <p class="groupe-date"><?= dateCourte($groupe['date_debut']) ?> à <?= heure($groupe['date_debut']) ?></p>
          <details>
            <summary><?= count($membres) ?> membre<?= count($membres) > 1 ? 's' : '' ?></summary>
            <p><?= e(implode(', ', array_column($membres, 'nom_utilisateur'))) ?></p>
          </details>
          <?php if ((int) $groupe['id_organisateur'] !== $moi): ?>
            <a class="contact" href="mailto:<?= e($groupe['email']) ?>">Contacter l’organisateur</a>
          <?php endif; ?>

          <div id="fil">
            <?php if ($messages === []): ?>
              <p class="fil-vide">Aucun message : lance la discussion !</p>
            <?php endif; ?>
            <?php foreach ($messages as $m): $mien = (int) $m['id_expediteur'] === $moi; ?>
              <article class="bulle<?= $mien ? ' mienne' : '' ?>">
                <strong><?= e($m['nom_utilisateur']) ?></strong>
                <p><?= nl2br(e($m['contenu'])) ?></p>
                <small><?= dateCourte($m['date_envoi']) ?> à <?= heure($m['date_envoi']) ?><?= $m['date_modification'] ? ', modifié' : '' ?></small>
                <?php if ($mien): ?>
                  <small><?= $m['lecteurs'] ? 'Lu par ' . (int) $m['lecteurs'] : 'Pas encore lu' ?></small>
                  <details>
                    <summary>Modifier ou supprimer</summary>
                    <form method="post" action="messagerie.php?groupe=<?= (int) $groupe['id_activite'] ?>">
                      <?= $jetonHtml ?><input type="hidden" name="id" value="<?= (int) $m['id_message'] ?>">
                      <textarea name="texte" maxlength="1000" aria-label="Nouveau texte"><?= e($m['contenu']) ?></textarea>
                      <button name="faire" value="modifier">Enregistrer</button>
                      <button name="faire" value="supprimer">Supprimer</button>
                    </form>
                  </details>
                <?php else: ?>
                  <form method="post" action="messagerie.php?groupe=<?= (int) $groupe['id_activite'] ?>">
                    <?= $jetonHtml ?><input type="hidden" name="id" value="<?= (int) $m['id_message'] ?>">
                    <button name="faire" value="signaler">Signaler</button>
                  </form>
                <?php endif; ?>
              </article>
            <?php endforeach; ?>
          </div>

          <form method="post" class="envoi" action="messagerie.php?groupe=<?= (int) $groupe['id_activite'] ?>">
            <?= $jetonHtml ?>
            <textarea name="texte" maxlength="1000" required placeholder="Écris au groupe" aria-label="Message"></textarea>
            <button name="faire" value="envoyer">Envoyer</button>
          </form>
        </section>
      </div>
    <?php endif; ?>
  </main>

<?php require __DIR__ . '/inclus/pied.php'; ?>
</body>
</html>
