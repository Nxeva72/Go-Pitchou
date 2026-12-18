<?php // début du PHP
afficherDebutPage('Messagerie', 'messages', ['<link rel="stylesheet" href="public/css/messagerie.css">'], ['<script defer src="public/js/messagerie.js"></script>']); // haut de page du site
$champs = '<input type="hidden" name="jeton" value="' . echapper(jetonCsrf()) . '">'; // protection des formulaires
?>
<h1>Mes discussions</h1> <!-- titre -->
<p role="status"><?= echapper($info) ?></p> <!-- confirmation -->
<?php if (!$groupe): ?> <!-- rien à afficher -->
<p>Choisis un compte et inscris-toi à une activité pour discuter.</p> <!-- explication -->
<?php else: ?> <!-- sinon -->
<div class="messagerie"> <!-- deux colonnes -->
  <nav class="groupes" aria-label="Mes groupes"> <!-- liste à gauche -->
    <?php foreach ($groupes as $g): ?> <!-- chaque groupe -->
      <a href="index.php?action=messages&amp;groupe=<?= (int) $g['id_activite'] ?>" <?= $g === $groupe ? 'aria-current="true"' : '' ?>><?= echapper($g['titre']) ?></a> <!-- lien vers le groupe -->
    <?php endforeach; ?> <!-- fin de boucle -->
  </nav> <!-- fin de la liste -->
  <section class="discussion"> <!-- discussion à droite -->
    <h2><?= echapper($groupe['titre']) ?></h2> <!-- nom du groupe -->
    <details> <!-- bloc repliable -->
      <summary><?= count($membres) ?> membre(s)</summary> <!-- nombre -->
      <p><?= echapper(implode(', ', array_column($membres, 'nom_utilisateur'))) ?></p> <!-- noms -->
    </details> <!-- fin du bloc -->
    <?php if ((int) $groupe['id_organisateur'] !== $moi): ?> <!-- sauf si je suis l'organisateur -->
      <a class="contact" target="_blank" rel="noopener" href="https://mail.google.com/mail/?view=cm&amp;fs=1&amp;to=<?= rawurlencode($groupe['email']) ?>">Contacter l’organisateur</a> <!-- ouvre Gmail -->
    <?php endif; ?> <!-- fin du test -->
    <div id="fil"> <!-- zone actualisée par JavaScript -->
      <?php foreach ($messages as $m): $mien = (int) $m['id_expediteur'] === $moi; ?> <!-- chaque message -->
        <article class="bulle<?= $mien ? ' mienne' : '' ?>"> <!-- bulle -->
          <strong><?= echapper($m['nom_utilisateur']) ?></strong> <!-- auteur -->
          <p><?= nl2br(echapper($m['contenu'])) ?></p> <!-- texte protégé -->
          <small><?= dateCourte($m['date_envoi']) ?> à <?= heure($m['date_envoi']) ?><?= $m['date_modification'] ? ', modifié' : '' ?></small> <!-- date -->
          <?php if ($mien): ?> <!-- mes messages -->
            <small><?= $m['lecteurs'] ? 'Lu par ' . (int) $m['lecteurs'] : 'Pas encore lu' ?></small> <!-- état de lecture -->
            <details> <!-- options repliées -->
              <summary>Modifier ou supprimer</summary> <!-- titre -->
              <form method="post"> <!-- formulaire -->
                <?= $champs ?><input type="hidden" name="id" value="<?= (int) $m['id_message'] ?>"> <!-- jeton et numéro -->
                <textarea name="texte" maxlength="1000" aria-label="Nouveau texte"><?= echapper($m['contenu']) ?></textarea> <!-- texte à corriger -->
                <button name="faire" value="modifier">Enregistrer</button> <!-- modifier -->
                <button name="faire" value="supprimer">Supprimer</button> <!-- supprimer -->
              </form> <!-- fin -->
            </details> <!-- fin des options -->
          <?php else: ?> <!-- messages des autres -->
            <form method="post"> <!-- formulaire -->
              <?= $champs ?><input type="hidden" name="id" value="<?= (int) $m['id_message'] ?>"> <!-- jeton et numéro -->
              <button name="faire" value="signaler">Signaler</button> <!-- signaler -->
            </form> <!-- fin -->
          <?php endif; ?> <!-- fin du test -->
        </article> <!-- fin de la bulle -->
      <?php endforeach; ?> <!-- fin des messages -->
    </div> <!-- fin du fil -->
    <form method="post" class="envoi"> <!-- nouveau message -->
      <?= $champs ?> <!-- protection -->
      <textarea name="texte" maxlength="1000" required placeholder="Écris au groupe" aria-label="Message"></textarea> <!-- saisie -->
      <button name="faire" value="envoyer">Envoyer</button> <!-- envoi -->
    </form> <!-- fin -->
  </section> <!-- fin de la discussion -->
</div> <!-- fin des colonnes -->
<?php endif; ?> <!-- fin du test -->
<?php afficherFinPage(); // bas de page du site ?>
