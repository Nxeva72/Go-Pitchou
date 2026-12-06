// Page Carte : liste des événements, filtres, tri et carte. Recherche : search.js ; position : locate.js ; carte : map.js.
const SORT_OPTIONS = [{ id: "date", name: "Date" }, { id: "distance", name: "Distance" }, { id: "rating", name: "Mieux notés" }];

// Les notes viennent de la page Avis (même stockage du navigateur).
const reviewState = loadState(SEED_REVIEWS);
const sortedEvents = EVENTS
  .map((event) => {
    const reviews = reviewState.events.filter((review) => review.eventId === event.id);
    // photo : celle de l'événement si elle existe dans data/evenements.js, sinon la première photo d'un avis.
    return { ...event, rating: averageRating(reviews), photo: event.photo ?? reviews.flatMap((review) => review.photos ?? [])[0] };
  })
  .sort((a, b) => (a.date + a.time).localeCompare(b.date + b.time));
const mapView = showMap("map", sortedEvents); // null si Leaflet n'a pas pu se charger

const eventList = document.getElementById("event-list");
const resultCount = document.getElementById("result-count");
const keywordInput = document.getElementById("mot-cle");
const placeInput = document.getElementById("lieu");
const statusButtons = document.querySelectorAll("[data-status]");
const sortSelect = document.getElementById("sort-select");
const locateStatus = document.getElementById("locate-status");

let statusFilter = "all"; // all | upcoming | past
let sortMode = "date";
let userPosition = null; // { lat, lng } une fois l'utilisateur localisé

// ---- Filtres et tri

function matches(event) {
  const past = eventIsPast(event);
  if (statusFilter === "upcoming" && past) return false;
  if (statusFilter === "past" && !past) return false;
  return normalize(event.title + " " + event.category).includes(normalize(keywordInput.value.trim()))
    && normalize(event.address + " " + event.city).includes(normalize(placeInput.value.trim()));
}

// Distance à vol d'oiseau en km (formule de haversine).
function distanceKm(from, event) {
  const toRad = (degrees) => degrees * Math.PI / 180;
  const dLat = toRad(event.lat - from.lat);
  const dLng = toRad(event.lng - from.lng);
  const a = Math.sin(dLat / 2) ** 2
    + Math.cos(toRad(from.lat)) * Math.cos(toRad(event.lat)) * Math.sin(dLng / 2) ** 2;
  return 6371 * 2 * Math.asin(Math.sqrt(a));
}

function formatDistance(km) {
  return km < 0.1 ? "moins de 100 m" : km.toLocaleString("fr-FR", { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + " km";
}

// ---- Affichage

// Une ligne de la liste ; un clic centre la carte sur l'événement et ouvre sa fenêtre.
function createCard(event) {
  const item = createElement("li");
  const button = createElement("button", undefined, "place-card");
  const visual = createElement("span", undefined, "place-visual place-visual--" + event.color);
  const content = createElement("span", undefined, "place-content");
  const meta = createElement("span", undefined, "place-meta");
  const past = eventIsPast(event);

  const details = formatShortDate(event) + " · " + event.time + " · " + event.city.replace(/^\d+\s/, "")
    + (userPosition ? " · " + formatDistance(distanceKm(userPosition, event)) : "");
  meta.append(
    createElement("span", past ? "Terminé" : "À venir", "place-status" + (past ? " place-status--past" : "")),
    createElement("span", event.rating.count === 0 ? "Pas encore noté" : formatRatingWithCount(event.rating), "place-rating")
  );
  visual.append(createIcon(event.icon));
  content.append(createElement("strong", event.title), createElement("span", details, "place-details"), meta);
  button.type = "button";
  button.append(visual, content);
  button.addEventListener("click", () => {
    const marker = mapView?.markers.get(event.id);
    if (marker) {
      mapView.map.setView(marker.getLatLng(), 15);
      marker.openPopup();
    }
  });
  item.append(button);
  return item;
}

// Redessine la liste, le compteur et la carte selon les filtres et le tri.
function render() {
  const visible = sortedEvents.filter(matches);
  if (sortMode === "distance" && userPosition) {
    visible.sort((a, b) => distanceKm(userPosition, a) - distanceKm(userPosition, b));
  } else if (sortMode === "rating") {
    // Les événements sans avis passent après ceux qui sont notés.
    visible.sort((a, b) => (b.rating.average ?? -1) - (a.rating.average ?? -1));
  }
  eventList.replaceChildren(...visible.map(createCard));
  if (visible.length === 0) {
    eventList.append(createElement("li", "Aucun événement ne correspond à ta recherche.", "map-empty"));
  }
  resultCount.textContent = visible.length + (visible.length > 1 ? " événements" : " événement");
  mapView?.show(visible.map((event) => event.id));
}

// ---- Branchements

for (const button of statusButtons) {
  button.addEventListener("click", () => {
    statusFilter = button.dataset.status;
    for (const other of statusButtons) {
      other.setAttribute("aria-pressed", String(other === button));
    }
    render();
  });
}

setupSearchField(keywordInput, () => [...new Set(sortedEvents.flatMap((event) => [event.title, event.category]))], render);
setupSearchField(placeInput, () => [...new Set(sortedEvents.map((event) => event.city))], render);

// Position trouvée par le navigateur ou posée à la main : point bleu, distances, tri par distance.
function onPosition(lat, lng, message) {
  userPosition = { lat, lng };
  mapView?.setUser(lat, lng);
  locateStatus.textContent = message;
  if (sortMode !== "distance") {
    sortSelect.value = "distance";
    sortSelect.dispatchEvent(new Event("change"));
  } else {
    render();
  }
}

const locate = setupLocate(mapView?.map ?? null, locateStatus, onPosition);
document.getElementById("locate-button").addEventListener("click", locate);

enhanceSelect(sortSelect);
sortSelect.replaceChildren(...SORT_OPTIONS.map((option) => new Option(option.name, option.id, false, option.id === sortMode)));
sortSelect.addEventListener("change", () => {
  sortMode = sortSelect.value;
  if (sortMode === "distance" && !userPosition) {
    locate();
  }
  render();
});

document.getElementById("search-form").addEventListener("submit", (event) => {
  event.preventDefault();
  render();
});

render();
