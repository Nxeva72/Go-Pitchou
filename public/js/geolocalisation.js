// Géolocalisation partielle : la position n'est demandée qu'au clic de l'utilisateur (pas de localisation automatique,
// hors périmètre du cahier des charges). Si elle échoue, l'utilisateur la place d'un clic sur la carte.
const DELAI_LOCALISATION_MS = 8000; // au-delà, on propose de placer la position à la main
const ERREURS_LOCALISATION = {
  1: "Position refusée pour ce site : clique sur le cadenas à gauche de l’adresse, puis autorise la localisation.",
  2: "Ton ordinateur ne trouve pas ta position (Windows : Paramètres, Confidentialité, Localisation).",
  3: "La recherche de ta position a pris trop de temps."
};
const CONSEIL_PLACEMENT = " Tu peux aussi cliquer sur la carte pour placer ta position.";

// carte : la carte Leaflet (ou null si elle n'a pas pu se charger) ; zoneMessage : où écrire les messages ;
// quandPosition(lat, lng, message) : appelé quand la position est connue.
// Renvoie la fonction localiser() à appeler quand l'utilisateur clique sur « Ma position ».
function preparerLocalisation(carte, zoneMessage, quandPosition) {
  const elementCarte = document.getElementById("map");
  let placementEnCours = false; // vrai tant qu'un clic sur la carte doit poser la position
  let minuterie;

  function commencerPlacement(message) {
    placementEnCours = true;
    elementCarte.classList.add("map--placing");
    zoneMessage.textContent = message + CONSEIL_PLACEMENT;
  }

  function fixerPosition(lat, lng, message) {
    clearTimeout(minuterie);
    placementEnCours = false;
    elementCarte.classList.remove("map--placing");
    quandPosition(lat, lng, message);
  }

  function localiser() {
    if (!navigator.geolocation) {
      commencerPlacement("Ton navigateur ne sait pas te localiser.");
      return;
    }
    zoneMessage.textContent = "Recherche de ta position…";
    minuterie = setTimeout(() => commencerPlacement("La recherche est longue."), DELAI_LOCALISATION_MS);
    navigator.geolocation.getCurrentPosition((position) => {
      fixerPosition(position.coords.latitude, position.coords.longitude, "Triés du plus proche au plus loin.");
    }, (erreur) => {
      clearTimeout(minuterie);
      commencerPlacement(ERREURS_LOCALISATION[erreur.code] ?? "Position indisponible.");
    }, { timeout: 15000, maximumAge: 60000 });
  }

  carte?.on("click", (evenement) => {
    if (placementEnCours) {
      fixerPosition(evenement.latlng.lat, evenement.latlng.lng, "Position placée à la main. Triés du plus proche au plus loin.");
    }
  });

  return localiser;
}
