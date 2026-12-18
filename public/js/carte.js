// Page Carte : liste des événements, filtres, tri et carte.
// Les événements (EVENEMENTS) sont écrits dans la page par carte.php (lus dans la base de données).
// Recherche : recherche-carte.js ; position : geolocalisation.js ; carte : carte-leaflet.js.
const OPTIONS_TRI = [{ id: "date", nom: "Date" }, { id: "distance", nom: "Distance" }, { id: "note", nom: "Mieux notés" }];

const evenementsTries = [...EVENEMENTS].sort((a, b) => (a.date + a.heure).localeCompare(b.date + b.heure));
const vueCarte = afficherCarte("map", evenementsTries); // null si Leaflet n'a pas pu se charger

const listeEvenements = document.getElementById("event-list");
const compteur = document.getElementById("result-count");
const champMotCle = document.getElementById("mot-cle");
const champLieu = document.getElementById("lieu");
const boutonsStatut = document.querySelectorAll("[data-status]");
const selectTri = document.getElementById("sort-select");
const messagePosition = document.getElementById("locate-status");

let filtreStatut = "tous"; // tous | avenir | passes
let modeTri = "date";
let positionUtilisateur = null; // { lat, lng } une fois l'utilisateur localisé

// ---- Filtres et tri

function correspond(evenement) {
  if (filtreStatut === "avenir" && evenement.passee) return false;
  if (filtreStatut === "passes" && !evenement.passee) return false;
  return normaliser(evenement.titre + " " + evenement.categorie).includes(normaliser(champMotCle.value.trim()))
    && normaliser(evenement.adresse + " " + evenement.ville).includes(normaliser(champLieu.value.trim()));
}

// Distance à vol d'oiseau en km (formule de haversine).
function distanceKm(depart, evenement) {
  const enRadians = (degres) => degres * Math.PI / 180;
  const dLat = enRadians(evenement.latitude - depart.lat);
  const dLng = enRadians(evenement.longitude - depart.lng);
  const a = Math.sin(dLat / 2) ** 2
    + Math.cos(enRadians(depart.lat)) * Math.cos(enRadians(evenement.latitude)) * Math.sin(dLng / 2) ** 2;
  return 6371 * 2 * Math.asin(Math.sqrt(a));
}

function formaterDistance(km) {
  return km < 0.1 ? "moins de 100 m" : km.toLocaleString("fr-FR", { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + " km";
}

// ---- Affichage

// Une ligne de la liste ; un clic centre la carte sur l'événement et ouvre sa fenêtre.
function creerCarteLieu(evenement) {
  const ligne = creerElement("li");
  const bouton = creerElement("button", undefined, "place-card");
  const visuel = creerElement("span", undefined, "place-visual place-visual--" + evenement.couleur);
  const contenu = creerElement("span", undefined, "place-content");
  const meta = creerElement("span", undefined, "place-meta");

  const details = formaterDateCourte(evenement) + " · " + evenement.heure + " · " + evenement.ville.replace(/^\d+\s/, "")
    + (positionUtilisateur ? " · " + formaterDistance(distanceKm(positionUtilisateur, evenement)) : "");
  meta.append(
    creerElement("span", evenement.passee ? "Terminé" : "À venir", "place-status" + (evenement.passee ? " place-status--past" : "")),
    creerElement("span", evenement.note.nombre === 0 ? "Pas encore noté" : formaterNoteAvecNombre(evenement.note), "place-rating")
  );
  visuel.append(creerIcone(evenement.icone));
  contenu.append(creerElement("strong", evenement.titre), creerElement("span", details, "place-details"), meta);
  bouton.type = "button";
  bouton.append(visuel, contenu);
  bouton.addEventListener("click", () => {
    const marqueur = vueCarte?.marqueurs.get(evenement.id);
    if (marqueur) {
      vueCarte.carte.setView(marqueur.getLatLng(), 15);
      marqueur.openPopup();
    }
  });
  ligne.append(bouton);
  return ligne;
}

// Redessine la liste, le compteur et la carte selon les filtres et le tri.
function afficherListe() {
  const visibles = evenementsTries.filter(correspond);
  if (modeTri === "distance" && positionUtilisateur) {
    visibles.sort((a, b) => distanceKm(positionUtilisateur, a) - distanceKm(positionUtilisateur, b));
  } else if (modeTri === "note") {
    // Les événements sans avis passent après ceux qui sont notés.
    visibles.sort((a, b) => (b.note.moyenne ?? -1) - (a.note.moyenne ?? -1));
  }
  listeEvenements.replaceChildren(...visibles.map(creerCarteLieu));
  if (visibles.length === 0) {
    listeEvenements.append(creerElement("li", "Aucun événement ne correspond à ta recherche.", "map-empty"));
  }
  compteur.textContent = visibles.length + (visibles.length > 1 ? " événements" : " événement");
  vueCarte?.afficher(visibles.map((evenement) => evenement.id));
}

// ---- Branchements

// data-status dans le HTML : all | upcoming | past (traduits ici en tous | avenir | passes).
const STATUTS = { all: "tous", upcoming: "avenir", past: "passes" };
for (const bouton of boutonsStatut) {
  bouton.addEventListener("click", () => {
    filtreStatut = STATUTS[bouton.dataset.status];
    for (const autre of boutonsStatut) {
      autre.setAttribute("aria-pressed", String(autre === bouton));
    }
    afficherListe();
  });
}

preparerChampRecherche(champMotCle, () => [...new Set(evenementsTries.flatMap((evenement) => [evenement.titre, evenement.categorie]))], afficherListe);
preparerChampRecherche(champLieu, () => [...new Set(evenementsTries.map((evenement) => evenement.ville))], afficherListe);

// Position trouvée par le navigateur ou posée à la main : point bleu, distances, tri par distance.
function quandPosition(lat, lng, message) {
  positionUtilisateur = { lat, lng };
  vueCarte?.placerUtilisateur(lat, lng);
  messagePosition.textContent = message;
  if (modeTri !== "distance") {
    selectTri.value = "distance";
    selectTri.dispatchEvent(new Event("change"));
  } else {
    afficherListe();
  }
}

const localiser = preparerLocalisation(vueCarte?.carte ?? null, messagePosition, quandPosition);
document.getElementById("locate-button").addEventListener("click", localiser);

habillerSelect(selectTri);
selectTri.replaceChildren(...OPTIONS_TRI.map((option) => new Option(option.nom, option.id, false, option.id === modeTri)));
selectTri.addEventListener("change", () => {
  modeTri = selectTri.value;
  if (modeTri === "distance" && !positionUtilisateur) {
    localiser();
  }
  afficherListe();
});

document.getElementById("search-form").addEventListener("submit", (evenement) => {
  evenement.preventDefault();
  afficherListe();
});

afficherListe();
