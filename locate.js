// Géolocalisation partielle : la position n'est demandée qu'au clic de l'utilisateur (pas de localisation automatique,
// hors périmètre du cahier des charges). Si elle échoue, l'utilisateur la place d'un clic sur la carte.
const LOCATE_TIMEOUT_MS = 8000; // au-delà, on propose de placer la position à la main
const LOCATE_ERRORS = {
  1: "Position refusée pour ce site : clique sur le cadenas à gauche de l’adresse, puis autorise la localisation.",
  2: "Ton ordinateur ne trouve pas ta position (Windows : Paramètres, Confidentialité, Localisation).",
  3: "La recherche de ta position a pris trop de temps."
};
const PLACE_HINT = " Tu peux aussi cliquer sur la carte pour placer ta position.";

// map : la carte Leaflet (ou null si elle n'a pas pu se charger) ; statusElement : où écrire les messages ; onPosition(lat, lng, message) : position trouvée.
// Renvoie la fonction locate() à appeler quand l'utilisateur clique sur « Ma position ».
function setupLocate(map, statusElement, onPosition) {
  const mapElement = document.getElementById("map");
  let placing = false; // vrai tant qu'un clic sur la carte doit poser la position
  let timer;

  function startPlacing(message) {
    placing = true;
    mapElement.classList.add("map--placing");
    statusElement.textContent = message + PLACE_HINT;
  }

  function setPosition(lat, lng, message) {
    clearTimeout(timer);
    placing = false;
    mapElement.classList.remove("map--placing");
    onPosition(lat, lng, message);
  }

  function locate() {
    if (!navigator.geolocation) {
      startPlacing("Ton navigateur ne sait pas te localiser.");
      return;
    }
    statusElement.textContent = "Recherche de ta position…";
    timer = setTimeout(() => startPlacing("La recherche est longue."), LOCATE_TIMEOUT_MS);
    navigator.geolocation.getCurrentPosition((position) => {
      setPosition(position.coords.latitude, position.coords.longitude, "Triés du plus proche au plus loin.");
    }, (error) => {
      clearTimeout(timer);
      startPlacing(LOCATE_ERRORS[error.code] ?? "Position indisponible.");
    }, { timeout: 15000, maximumAge: 60000 });
  }

  map?.on("click", (event) => {
    if (placing) {
      setPosition(event.latlng.lat, event.latlng.lng, "Position placée à la main. Triés du plus proche au plus loin.");
    }
  });

  return locate;
}
