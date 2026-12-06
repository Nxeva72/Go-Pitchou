// Clé CARTO gratuite (carto.com). Elle est visible dans la page, comme toute clé de carte côté navigateur.
const CARTO_KEY = "cb1_5lxc_1_c32be2d2697d6a45821c187f";

// « ★ 4,5 », ou rien s'il n'y a pas d'avis. rating : { count, average } (voir averageRating dans reviews.js).
function formatRating(rating) {
  if (!rating || rating.count === 0) {
    return "";
  }
  return "★ " + rating.average.toLocaleString("fr-FR", { minimumFractionDigits: 1 });
}

// Vrai si l'événement a déjà commencé.
function eventIsPast(event) {
  return new Date(event.date + "T" + event.time) <= new Date();
}

// « mar. 21 oct. »
function formatShortDate(event) {
  return new Intl.DateTimeFormat("fr-FR", { weekday: "short", day: "numeric", month: "short", timeZone: "UTC" })
    .format(new Date(event.date + "T00:00:00Z"));
}

// « ★ 4,5 · 2 avis » (rating vient de averageRating dans reviews.js).
function formatRatingWithCount(rating) {
  return formatRating(rating) + " · " + rating.count + " avis";
}

// Pastille posée sur la carte : logo, puis nom/catégorie/date et photo selon le zoom (voir carte.css).
function createPin(event) {
  const pin = createElement("span", undefined, "map-pin" + (eventIsPast(event) ? " map-pin--past" : ""));
  const badge = createElement("span", undefined, "map-pin-badge map-pin-badge--" + event.color);
  const label = createElement("span", undefined, "map-pin-label");
  const rating = formatRating(event.rating);

  badge.append(createIcon(event.icon));
  label.append(
    createElement("strong", event.title),
    createElement("small", event.category + (rating ? " · " + rating : "")),
    createElement("small", formatShortDate(event) + " · " + event.time, "map-pin-when")
  );
  pin.append(badge, label);
  if (event.photo) {
    const photo = createElement("img", undefined, "map-pin-photo");
    photo.src = event.photo;
    photo.alt = "";
    pin.append(photo);
  }

  return L.divIcon({
    className: "map-pin-wrap",
    html: pin,
    iconSize: [0, 0],
    iconAnchor: [0, 0],
    popupAnchor: [0, -50]
  });
}

// Fenêtre qui s'ouvre au clic sur une pastille.
function createPopup(event) {
  const popup = createElement("div");
  const head = createElement("div", undefined, "popup-head");
  const tags = createElement("div", undefined, "popup-tags");
  const actions = createElement("div", undefined, "popup-actions");

  tags.append(createElement("span", event.category, "popup-tag"));
  if (event.rating && event.rating.count > 0) {
    tags.append(createElement("span", formatRatingWithCount(event.rating), "popup-tag"));
  }
  head.append(createElement("strong", event.title), tags);
  actions.append(
    createLink("Voir les avis", "avis.html?event=" + encodeURIComponent(event.id), false),
    createLink("Ouvrir dans Google Maps", "https://www.google.com/maps/search/?api=1&query=" + event.lat + "," + event.lng, true),
    createLink("Ouvrir dans Apple Plans", "https://maps.apple.com/?ll=" + event.lat + "," + event.lng + "&q=" + encodeURIComponent(event.title), true)
  );
  popup.append(head, createElement("p", formatEventDate(event) + " · " + event.time), createElement("p", event.address + ", " + event.city), actions);
  return popup;
}

// Lien ; external = true l'ouvre dans un nouvel onglet.
function createLink(text, href, external) {
  const link = createElement("a", text);
  link.href = href;
  if (external) {
    link.target = "_blank";
    link.rel = "noopener";
  }
  return link;
}

// Au-delà de ces zooms, les pastilles affichent le nom et la catégorie (vue quartier),
// puis la date et l'heure (vue rue), en plus du logo.
const LABEL_ZOOM = 14;
const DATE_ZOOM = 16;

// Dessine une carte avec une pastille par événement dans l'élément donné.
// Retourne { map, markers, show, setUser }, ou null si Leaflet n'a pas pu se charger.
// markers : id d'événement -> marqueur ; show(ids) n'affiche que ces événements et recadre la carte ;
// setUser(lat, lng) place le point bleu « tu es ici » (le recadrage suivant l'inclut).
// Le symbole #icon-<event.icon> doit exister dans la page.
function showMap(elementId, events) {
  const container = document.getElementById(elementId);
  if (typeof L === "undefined") {
    container.textContent = "La carte ne peut pas s’afficher sans connexion internet.";
    container.classList.add("map--offline");
    return null;
  }

  const map = L.map(container, { zoomControl: false });
  L.control.zoom({ position: "topright", zoomInTitle: "Zoom avant", zoomOutTitle: "Zoom arrière" }).addTo(map);
  L.tileLayer("https://basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png?key=" + CARTO_KEY, {
    // Sur un écran haute définition, on charge des tuiles plus détaillées pour éviter le flou.
    detectRetina: true,
    maxZoom: 19,
    // Au-delà, on agrandit les tuiles existantes au lieu d'en demander de nouvelles (sinon la carte reste verte).
    maxNativeZoom: 17,
    attribution: "&copy; les contributeurs d’<a href=\"https://www.openstreetmap.org/copyright\">OpenStreetMap</a> &copy; <a href=\"https://carto.com/attributions\">CARTO</a>"
  }).addTo(map);

  const markers = new Map();
  for (const event of events) {
    // Les événements à venir passent au-dessus des événements passés.
    const marker = L.marker([event.lat, event.lng], {
      icon: createPin(event),
      title: event.title,
      zIndexOffset: eventIsPast(event) ? 0 : 1000
    });
    marker.bindPopup(createPopup(event));
    markers.set(event.id, marker);
  }

  let userMarker = null;

  function updateLabels() {
    container.classList.toggle("map--labels", map.getZoom() >= LABEL_ZOOM);
    container.classList.toggle("map--dates", map.getZoom() >= DATE_ZOOM);
  }
  map.on("zoomend", updateLabels);

  function show(ids) {
    const shown = [];
    for (const [id, marker] of markers) {
      if (ids.includes(id)) {
        marker.addTo(map);
        shown.push(marker);
      } else {
        marker.remove();
      }
    }
    if (userMarker) {
      shown.push(userMarker);
    }
    if (shown.length > 0) {
      map.fitBounds(L.featureGroup(shown).getBounds(), { padding: [60, 60], maxZoom: 15 });
    }
  }

  function setUser(lat, lng) {
    if (userMarker) {
      userMarker.setLatLng([lat, lng]);
      return;
    }
    userMarker = L.marker([lat, lng], {
      icon: L.divIcon({ className: "user-dot-wrap", html: '<span class="user-dot"></span>', iconSize: [22, 22] }),
      title: "Ta position",
      zIndexOffset: 2000,
      keyboard: false
    }).addTo(map);
  }

  show(events.map((event) => event.id));
  updateLabels();
  return { map, markers, show, setUser };
}
