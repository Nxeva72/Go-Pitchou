<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Trouve une activité à partager près de chez toi ou propose la tienne avec Go Pitchou.">
    <title>Go Pitchou! | Accueil</title>
    <link rel="icon" href="logo.png" type="image/png">
    <link rel="stylesheet" href="public/css/style.css">
    <link rel="stylesheet" href="public/css/accueil.css">
    <script src="public/js/accueil.js" defer></script>
</head>
<body class="page-accueil">
    <header class="accueil-entete">
        <div class="accueil-largeur accueil-navigation">
            <a class="marque" href="index.php">
                <img src="logo.png" alt="" width="48" height="48">
                go pitchou!
            </a>
            <nav aria-label="Navigation principale">
                <a href="#catalogue" data-catalogue>Catalogue</a>
                <a href="index.php?action=catalogue">Recherche</a>
                <?php if (is_file(__DIR__ . '/../Controllers/MessageController.php')): ?>
                    <a href="index.php?action=messages">Messages</a>
                <?php endif; ?>
                <?php if (is_file(__DIR__ . '/../Controllers/AvisController.php')): ?>
                    <a href="index.php?action=avis">Avis</a>
                <?php endif; ?>
                <?php if (is_file(__DIR__ . '/../Controllers/CarteController.php')): ?>
                    <a href="index.php?action=carte">Carte</a>
                <?php endif; ?>
                <a href="#proposer" class="accueil-bouton">Ajouter une activité</a>
                <details class="accueil-compte">
                    <summary class="bouton-compte" aria-label="Menu du compte">
                        <span class="symbole-profil" aria-hidden="true"></span>
                    </summary>
                    <div class="accueil-compte-liens">
                    <?php if (is_file(__DIR__ . '/../../inscription.html')): ?>
                        <a href="inscription.html#form-title">S’inscrire</a>
                    <?php endif; ?>
                        <?php if (isset($_SESSION['utilisateur_id'])): ?>
                        <a href="index.php?action=compte">Mon compte</a>
                    <?php else: ?>
                        <a href="index.php?action=connexion">Se connecter</a>
                    <?php endif; ?>
                    </div>
                </details>
            </nav>
        </div>

        <div class="accueil-largeur accueil-hero">
            <div class="accueil-hero-texte">
                <p class="accueil-puce">Activités entre particuliers</p>
                <h1>Sors de chez toi,<br> rejoins le groupe.</h1>
                <p class="accueil-intro">Un foot du mercredi, un atelier peinture, une rando le week-end… Trouve une activité près de chez toi ou propose la tienne.</p>
                <form class="accueil-recherche" role="search" aria-label="Rechercher une activité" action="index.php#catalogue">
                    <label class="accueil-champ">
                        <span class="accueil-icone-recherche" aria-hidden="true"></span>
                        <input type="search" name="activite" aria-label="Quelle activité ?" placeholder="Quelle activité ?">
                    </label>
                    <label class="accueil-champ">
                        <span class="accueil-icone-lieu" aria-hidden="true"></span>
                        <input type="search" name="lieu" aria-label="Où ?" placeholder="Où ?">
                    </label>
                    <button class="accueil-bouton" type="submit">C’est parti</button>
                </form>
            </div>

            <div class="accueil-mascotte">
                <img src="logo.png" alt="La mascotte Go Pitchou, un oiseau avec un pinceau et un ballon" width="1098" height="1017">
                <div class="accueil-mascotte-activite">
                    <strong>Atelier peinture</strong>
                    <span>Plus que 1 place</span>
                </div>
            </div>
        </div>
    </header>

    <main class="accueil-largeur accueil-contenu">
        <section id="catalogue" class="accueil-section" aria-labelledby="titre-catalogue">
            <div class="accueil-section-entete">
                <h2 id="titre-catalogue" tabindex="-1">Cette semaine près de toi</h2>
                <a href="#catalogue" data-catalogue>Voir tout le catalogue</a>
            </div>
            <p class="accueil-exemples">Activités de démonstration</p>
            <p class="accueil-resultat" role="status" hidden></p>
            <ul class="accueil-grille" role="list">
                <li class="accueil-activite accueil-activite--sport" data-activite="sport football" data-lieu="Villeneuve-la-Garenne">
                    <article>
                        <div class="accueil-activite-visuel">
                            <time class="accueil-date" datetime="2026-10-21">OCT<strong>21</strong></time>
                            <img src="public/images/sport.webp" alt="" width="64" height="62" loading="lazy">
                            <span class="accueil-favori" aria-hidden="true">♡</span>
                            <span class="accueil-places accueil-places--complet">Complet · liste d’attente</span>
                        </div>
                        <h3>Foot à 5 entre voisins</h3>
                        <p>Villeneuve-la-Garenne · <time datetime="19:30">19:30</time></p>
                    </article>
                </li>
                <li class="accueil-activite accueil-activite--cuisine" data-activite="atelier cuisine" data-lieu="Asnières-sur-Seine">
                    <article>
                        <div class="accueil-activite-visuel">
                            <time class="accueil-date" datetime="2026-10-22">OCT<strong>22</strong></time>
                            <img src="public/images/cuisine.webp" alt="" width="64" height="62" loading="lazy">
                            <span class="accueil-favori" aria-hidden="true">♡</span>
                            <span class="accueil-places">3 places restantes</span>
                        </div>
                        <h3>Atelier pâtes fraîches</h3>
                        <p>Asnières-sur-Seine · <time datetime="18:30">18:30</time></p>
                    </article>
                </li>
                <li class="accueil-activite accueil-activite--randonnee" data-activite="nature randonnée montagne rando" data-lieu="Chamonix">
                    <article>
                        <div class="accueil-activite-visuel">
                            <time class="accueil-date" datetime="2026-10-24">OCT<strong>24</strong></time>
                            <img src="public/images/randonnee.webp" alt="" width="64" height="62" loading="lazy">
                            <span class="accueil-favori" aria-hidden="true">♡</span>
                            <span class="accueil-places">5 places restantes</span>
                        </div>
                        <h3>Randonnée au Mont-Blanc</h3>
                        <p>Chamonix · <time datetime="08:00">08:00</time></p>
                    </article>
                </li>
                <li class="accueil-activite accueil-activite--arts" data-activite="atelier arts peinture" data-lieu="Paris 11e">
                    <article>
                        <div class="accueil-activite-visuel">
                            <time class="accueil-date" datetime="2026-10-25">OCT<strong>25</strong></time>
                            <img src="public/images/arts.webp" alt="" width="64" height="62" loading="lazy">
                            <span class="accueil-favori" aria-hidden="true">♡</span>
                            <span class="accueil-places">1 place restante</span>
                        </div>
                        <h3>Atelier peinture aquarelle</h3>
                        <p>Paris 11e · <time datetime="14:00">14:00</time></p>
                    </article>
                </li>
                <li class="accueil-activite accueil-activite--photo" data-activite="photo photographie" data-lieu="Canal Saint-Martin, Paris" data-supplement>
                    <article>
                        <div class="accueil-activite-visuel">
                            <time class="accueil-date" datetime="2026-10-23">OCT<strong>23</strong></time>
                            <img src="public/images/photo.webp" alt="" width="64" height="62" loading="lazy">
                            <span class="accueil-favori" aria-hidden="true">♡</span>
                            <span class="accueil-places">12 places restantes</span>
                        </div>
                        <h3>Sortie photo au crépuscule</h3>
                        <p>Canal Saint-Martin, Paris · <time datetime="17:45">17:45</time></p>
                    </article>
                </li>
                <li class="accueil-activite accueil-activite--lecture" data-activite="lecture livres" data-lieu="Gennevilliers" data-supplement>
                    <article>
                        <div class="accueil-activite-visuel">
                            <time class="accueil-date" datetime="2026-10-25">OCT<strong>25</strong></time>
                            <img src="public/images/lecture.webp" alt="" width="64" height="62" loading="lazy">
                            <span class="accueil-favori" aria-hidden="true">♡</span>
                            <span class="accueil-places">2 places restantes · Privé</span>
                        </div>
                        <h3>Club de lecture du dimanche</h3>
                        <p>Gennevilliers · <time datetime="10:30">10:30</time></p>
                    </article>
                </li>
            </ul>
        </section>

        <section class="accueil-decouverte" aria-labelledby="titre-fonctionnement">
            <div class="accueil-carte">
                <div class="accueil-carte-dessin" aria-hidden="true">
                    <span style="--x: 36%; --y: 39%">3</span>
                    <span style="--x: 17%; --y: 70%">6</span>
                    <span style="--x: 55%; --y: 73%">11</span>
                    <span style="--x: 27%; --y: 87%">4</span>
                </div>
                <p class="accueil-puce">Aperçu de la carte</p>
                <a class="accueil-bouton" href="<?= is_file(__DIR__ . '/../Controllers/CarteController.php') ? 'index.php?action=carte' : 'public/images/carte.webp' ?>">Ouvrir la carte</a>
            </div>

            <div id="fonctionnement" class="accueil-fonctionnement">
                <h2 id="titre-fonctionnement">Comment ça marche</h2>
                <ol class="accueil-etapes" role="list">
                    <li><div><strong>Trouve une activité</strong><p>Par envie, par date ou sur la carte.</p></div></li>
                    <li><div><strong>Inscris-toi</strong><p>Vérifie les places ou les modalités de la liste d’attente.</p></div></li>
                    <li><div><strong>Retrouve le groupe</strong><p>Consulte le lieu et l’heure de ton rendez-vous.</p></div></li>
                </ol>
            </div>
        </section>

        <section id="proposer" class="accueil-proposition" aria-labelledby="titre-proposition">
            <div>
                <h2 id="titre-proposition">Une idée d’activité ?</h2>
                <p>Partage ta proposition avec l’équipe Go Pitchou.</p>
            </div>
            <a class="accueil-bouton accueil-bouton--vert" href="mailto:contact@gopitchou.com?subject=Proposition%20d%27activit%C3%A9">Proposer une activité</a>
        </section>
    </main>

    <footer class="accueil-pied">
        <div class="accueil-largeur">
            <strong>go pitchou!</strong>
            <nav aria-label="Pied de page">
                <a href="#fonctionnement">Comment ça marche</a>
                <a href="mailto:contact@gopitchou.com">Contact</a>
            </nav>
            <a href="mailto:contact@gopitchou.com">contact@gopitchou.com</a>
        </div>
    </footer>
</body>
</html>
