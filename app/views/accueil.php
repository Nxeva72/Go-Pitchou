<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Go Pitchou! | Accueil</title>
    <link rel="stylesheet" href="public/css/style.css">
</head>
<body>
    <header class="entete">
        <div class="conteneur navigation">
            <a class="marque" href="index.php">
                <img src="public/images/mascotte-accueil.webp" alt="" width="48" height="48">
                Go Pitchou!
            </a>
            <nav aria-label="Navigation principale">
                <a href="#catalogue">Catalogue</a>
                <button class="lien" type="button" disabled>＋ Ajouter une activité</button>
            </nav>
            <a class="bouton-compte" href="index.php?action=connexion" aria-label="Se connecter" title="Se connecter">
                <span class="symbole-profil" aria-hidden="true"></span>
            </a>
        </div>
    </header>

    <main class="conteneur accueil">
        <h1>Des activités à partager, près de chez vous</h1>
        <p class="introduction">Sport, cuisine, rando, peinture, lecture… proposées par des particuliers.</p>

        <form class="recherche" role="search" aria-label="Rechercher dans le catalogue">
            <input type="search" name="activite" aria-label="Rechercher une activité" placeholder="Rechercher une activité">
            <input type="search" name="localisation" aria-label="Localisation" placeholder="Localisation">
            <button class="bouton bouton-principal" type="submit" disabled>Rechercher</button>
        </form>

        <div class="catalogue-carte">
            <section id="catalogue" class="catalogue" aria-label="Catalogue d’activités">
                <article class="activite randonnee">
                    <div class="visuel-activite">
                        <span class="visibilite">Public</span>
                        <img src="public/images/randonnee.webp" alt="" width="64" height="61">
                        <button class="favori" type="button" aria-label="Ajouter aux favoris" disabled>♡</button>
                    </div>
                    <div class="details-activite">
                        <p class="categorie">Randonnée</p>
                        <h2>Randonnée au Mont-Blanc</h2>
                        <time datetime="2026-10-24T08:00">Sam. 24 oct. · 08:00</time>
                        <p>Chamonix (74)</p>
                        <div class="disponibilite">
                            <progress value="7" max="12" aria-label="Places réservées"></progress>
                            <p>5 places restantes sur 12</p>
                        </div>
                    </div>
                </article>
                <article class="activite arts">
                    <div class="visuel-activite">
                        <span class="visibilite">Public</span>
                        <img src="public/images/arts.webp" alt="" width="64" height="61">
                        <button class="favori" type="button" aria-label="Ajouter aux favoris" disabled>♡</button>
                    </div>
                    <div class="details-activite">
                        <p class="categorie">Arts</p>
                        <h2>Atelier peinture aquarelle</h2>
                        <time datetime="2026-10-25T14:00">Dim. 25 oct. · 14:00</time>
                        <p>Paris 11e</p>
                        <div class="disponibilite">
                            <progress value="9" max="10" aria-label="Places réservées"></progress>
                            <p>1 place restante sur 10</p>
                        </div>
                    </div>
                </article>
                <article class="activite sport">
                    <div class="visuel-activite">
                        <span class="visibilite">Public</span>
                        <img src="public/images/sport.webp" alt="" width="64" height="61">
                        <button class="favori" type="button" aria-label="Ajouter aux favoris" disabled>♡</button>
                    </div>
                    <div class="details-activite">
                        <p class="categorie">Sport</p>
                        <h2>Foot à 5 entre voisins</h2>
                        <time datetime="2026-10-21T19:30">Mer. 21 oct. · 19:30</time>
                        <p>Villeneuve-la-Garenne</p>
                        <div class="disponibilite">
                            <progress value="10" max="10" aria-label="Places réservées"></progress>
                            <p>Complet · rejoindre la liste d’attente</p>
                        </div>
                    </div>
                </article>
                <article class="activite cuisine">
                    <div class="visuel-activite">
                        <span class="visibilite">Public</span>
                        <img src="public/images/cuisine.webp" alt="" width="64" height="61">
                        <button class="favori" type="button" aria-label="Ajouter aux favoris" disabled>♡</button>
                    </div>
                    <div class="details-activite">
                        <p class="categorie">Cuisine</p>
                        <h2>Atelier pâtes fraîches</h2>
                        <time datetime="2026-10-22T18:30">Jeu. 22 oct. · 18:30</time>
                        <p>Asnières-sur-Seine</p>
                        <div class="disponibilite">
                            <progress value="5" max="8" aria-label="Places réservées"></progress>
                            <p>3 places restantes sur 8</p>
                        </div>
                    </div>
                </article>
                <article class="activite photo">
                    <div class="visuel-activite">
                        <span class="visibilite">Public</span>
                        <img src="public/images/photo.webp" alt="" width="64" height="61">
                        <button class="favori" type="button" aria-label="Ajouter aux favoris" disabled>♡</button>
                    </div>
                    <div class="details-activite">
                        <p class="categorie">Photo</p>
                        <h2>Sortie photo au crépuscule</h2>
                        <time datetime="2026-10-23T17:45">Ven. 23 oct. · 17:45</time>
                        <p>Canal Saint-Martin, Paris</p>
                        <div class="disponibilite">
                            <progress value="3" max="15" aria-label="Places réservées"></progress>
                            <p>12 places restantes sur 15</p>
                        </div>
                    </div>
                </article>
                <article class="activite lecture">
                    <div class="visuel-activite">
                        <span class="visibilite">Privé</span>
                        <img src="public/images/lecture.webp" alt="" width="64" height="61">
                        <button class="favori" type="button" aria-label="Ajouter aux favoris" disabled>♡</button>
                    </div>
                    <div class="details-activite">
                        <p class="categorie">Lecture</p>
                        <h2>Club de lecture du dimanche</h2>
                        <time datetime="2026-10-25T10:30">Dim. 25 oct. · 10:30</time>
                        <p>Gennevilliers</p>
                        <div class="disponibilite">
                            <progress value="6" max="8" aria-label="Places réservées"></progress>
                            <p>2 places restantes sur 8</p>
                        </div>
                    </div>
                </article>
            </section>

            <aside class="carte" aria-labelledby="titre-carte">
                <div class="titre-carte">
                    <h2 id="titre-carte">Autour de vous</h2>
                    <a href="public/images/carte.webp" target="_blank" rel="noopener">Plein écran</a>
                </div>
                <img src="public/images/carte.webp" alt="Aperçu de la carte des activités, avec le Foot à 5 entre voisins et sa liste d’attente" width="306" height="544">
            </aside>
        </div>
        <div class="plus-activites">
            <button class="bouton bouton-contour" type="button" disabled>Voir plus d’activités <span aria-hidden="true">⌄</span></button>
        </div>
    </main>

    <footer class="pied">
        <div class="conteneur">
            <strong>Go Pitchou!</strong>
            <a href="mailto:contact@gopitchou.com">contact@gopitchou.com</a>
        </div>
    </footer>
</body>
</html>
