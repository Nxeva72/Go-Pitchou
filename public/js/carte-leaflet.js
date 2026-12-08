// Dessin de la carte Leaflet : une pastille par événement, fenêtre d'information, point « tu es ici ».
// Clé CARTO gratuite (carto.com). Elle est visible dans la page, comme toute clé de carte côté navigateur.
const CLE_CARTO = "cb1_5lxc_1_c32be2d2697d6a45821c187f";

// « ★ 4,5 », ou rien s'il n'y a pas d'avis. note : { nombre, moyenne } (fourni par PHP).
function formaterNote(note) {
  if (!note || note.nombre === 0) {
    return "";
  }
  return "★ " + note.moyenne.toLocaleString("fr-FR", { minimumFractionDigits: 1 });
}

// « mar. 21 oct. »
function formaterDateCourte(evenement) {
  return new Intl.DateTimeFormat("fr-FR", { weekday: "short", day: "numeric", month: "short", timeZone: "UTC" })
    .format(new Date(evenement.date + "T00:00:00Z"));
}

// « 21 octobre 2026 »
function formaterDateLongue(evenement) {
  return new Intl.DateTimeFormat("fr-FR", { dateStyle: "long", timeZone: "UTC" })
    .format(new Date(evenement.date + "T00:00:00Z"));
}

// « ★ 4,5 · 2 avis »
function formaterNoteAvecNombre(note) {
  return formaterNote(note) + " · " + note.nombre + " avis";
}

// Pastille posée sur la carte : logo, puis nom/catégorie/date et photo selon le zoom (voir carte.css).
function creerPastille(evenement) {
  const pastille = creerElement("span", undefined, "map-pin" + (evenement.passee ? " map-pin--past" : ""));
  const badge = creerElement("span", undefined, "map-pin-badge map-pin-badge--" + evenement.couleur);
  const etiquette = creerElement("span", undefined, "map-pin-label");
  const note = formaterNote(evenement.note);

  badge.append(creerIcone(evenement.icone));
  etiquette.append(
    creerElement("strong", evenement.titre),
    creerElement("small", evenement.categorie + (note ? " · " + note : "")),
    creerElement("small", formaterDateCourte(evenement) + " · " + evenement.heure, "map-pin-when")
  );
  pastille.append(badge, etiquette);
  if (evenement.photo) {
    const photo = creerElement("img", undefined, "map-pin-photo");
    photo.src = evenement.photo;
    photo.alt = "";
    pastille.append(photo);
  }

  return L.divIcon({
    className: "map-pin-wrap",
    html: pastille,
    iconSize: [0, 0],
    iconAnchor: [0, 0],
    popupAnchor: [0, -50]
  });
}

// Lien ; externe = true l'ouvre dans un nouvel onglet.
function creerLien(texte, adresse, externe) {
  const lien = creerElement("a", texte);
  lien.href = adresse;
  if (externe) {
    lien.target = "_blank";
    lien.rel = "noopener";
  }
  return lien;
}

// Fenêtre qui s'ouvre au clic sur une pastille.
function creerFenetre(evenement) {
  const fenetre = creerElement("div");
  const entete = creerElement("div", undefined, "popup-head");
  const etiquettes = creerElement("div", undefined, "popup-tags");
  const actions = creerElement("div", undefined, "popup-actions");

  etiquettes.append(creerElement("span", evenement.categorie, "popup-tag"));
  if (evenement.note.nombre > 0) {
    etiquettes.append(creerElement("span", formaterNoteAvecNombre(evenement.note), "popup-tag"));
  }
  entete.append(creerElement("strong", evenement.titre), etiquettes);
  actions.append(
    creerLien("Voir les avis", "index.php?action=avis&evenement=" + encodeURIComponent(evenement.id), false),
    creerLien("Ouvrir dans Google Maps", "https://www.google.com/maps/search/?api=1&query=" + evenement.latitude + "," + evenement.longitude, true),
    creerLien("Ouvrir dans Apple Plans", "https://maps.apple.com/?ll=" + evenement.latitude + "," + evenement.longitude + "&q=" + encodeURIComponent(evenement.titre), true)
  );
  fenetre.append(entete, creerElement("p", formaterDateLongue(evenement) + " · " + evenement.heure), creerElement("p", evenement.adresse + ", " + evenement.ville), actions);
  return fenetre;
}

// Au-delà de ces zooms, les pastilles affichent le nom et la catégorie (vue quartier),
// puis la date et l'heure (vue rue), en plus du logo.
const ZOOM_NOMS = 14;
const ZOOM_DATES = 16;

// Dessine une carte avec une pastille par événement dans l'élément donné.
// Retourne { carte, marqueurs, afficher, placerUtilisateur }, ou null si Leaflet n'a pas pu se charger.
// marqueurs : id d'événement -> marqueur ; afficher(ids) n'affiche que ces événements et recadre la carte ;
// placerUtilisateur(lat, lng) place le point bleu « tu es ici » (le recadrage suivant l'inclut).
// Le symbole #icon-<evenement.icone> doit exister dans la page (voir SPRITE_ICONES dans app/views/commun/gabarit.php).
function afficherCarte(idElement, evenements) {
  const conteneur = document.getElementById(idElement);
  if (typeof L === "undefined") {
    conteneur.textContent = "La carte ne peut pas s’afficher sans connexion internet.";
    conteneur.classList.add("map--offline");
    return null;
  }

  const carte = L.map(conteneur, { zoomControl: false });
  L.control.zoom({ position: "topright", zoomInTitle: "Zoom avant", zoomOutTitle: "Zoom arrière" }).addTo(carte);
  L.tileLayer("https://basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png?key=" + CLE_CARTO, {
    // Sur un écran haute définition, on charge des tuiles plus détaillées pour éviter le flou.
    detectRetina: true,
    maxZoom: 19,
    // Au-delà, on agrandit les tuiles existantes au lieu d'en demander de nouvelles (sinon la carte reste verte).
    maxNativeZoom: 17,
    attribution: "&copy; les contributeurs d’<a href=\"https://www.openstreetmap.org/copyright\">OpenStreetMap</a> &copy; <a href=\"https://carto.com/attributions\">CARTO</a>"
  }).addTo(carte);

  const marqueurs = new Map();
  for (const evenement of evenements) {
    // Les événements à venir passent au-dessus des événements passés.
    const marqueur = L.marker([evenement.latitude, evenement.longitude], {
      icon: creerPastille(evenement),
      title: evenement.titre,
      zIndexOffset: evenement.passee ? 0 : 1000
    });
    marqueur.bindPopup(creerFenetre(evenement));
    marqueurs.set(evenement.id, marqueur);
  }

  let marqueurUtilisateur = null;

  function actualiserEtiquettes() {
    conteneur.classList.toggle("map--labels", carte.getZoom() >= ZOOM_NOMS);
    conteneur.classList.toggle("map--dates", carte.getZoom() >= ZOOM_DATES);
  }
  carte.on("zoomend", actualiserEtiquettes);

  function afficher(ids) {
    const affiches = [];
    for (const [id, marqueur] of marqueurs) {
      if (ids.includes(id)) {
        marqueur.addTo(carte);
        affiches.push(marqueur);
      } else {
        marqueur.remove();
      }
    }
    if (marqueurUtilisateur) {
      affiches.push(marqueurUtilisateur);
    }
    if (affiches.length > 0) {
      carte.fitBounds(L.featureGroup(affiches).getBounds(), { padding: [60, 60], maxZoom: 15 });
    }
  }

  function placerUtilisateur(lat, lng) {
    if (marqueurUtilisateur) {
      marqueurUtilisateur.setLatLng([lat, lng]);
      return;
    }
    marqueurUtilisateur = L.marker([lat, lng], {
      icon: L.divIcon({ className: "user-dot-wrap", html: '<span class="user-dot"></span>', iconSize: [22, 22] }),
      title: "Ta position",
      zIndexOffset: 2000,
      keyboard: false
    }).addTo(carte);
  }

  afficher(evenements.map((evenement) => evenement.id));
  actualiserEtiquettes();
  return { carte, marqueurs, afficher, placerUtilisateur };
}
