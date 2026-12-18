<?php
if (!isset($pseudo)) {
    http_response_code(404);
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Go Pitchou! | Mon compte</title>
    <link rel="stylesheet" href="public/css/style.css">
</head>
<body class="page-connexion">
    <main class="connexion">
        <section class="panneau-connexion">
            <h1>Bonjour <?= htmlspecialchars($pseudo, ENT_QUOTES, 'UTF-8') ?> !</h1>
            <p class="salutation">Tu es connecté à Go Pitchou!</p>
            <p class="salutation"><a href="index.php">Retour à l’accueil</a></p>
        </section>
    </main>
</body>
</html>