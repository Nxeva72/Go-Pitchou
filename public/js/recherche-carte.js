// Barre de recherche : croix d'effacement et suggestions (à partir de 3 lettres) pour chaque champ.
const LONGUEUR_MIN_SUGGESTION = 3;

// Sans accents ni majuscules : « Asnieres » trouve « Asnières ».
function normaliser(texte) {
  return texte.normalize("NFD").replace(/\p{M}/gu, "").toLowerCase();
}

// champ : le <input> ; obtenirMots() : les mots proposés ; auChangement() : appelé quand le texte change.
function preparerChampRecherche(champ, obtenirMots, auChangement) {
  const zone = champ.closest(".search-field");
  const boutonEffacer = zone.querySelector(".clear-button");
  const suggestions = zone.querySelector(".suggestions");

  function actualiserCroix() {
    boutonEffacer.hidden = champ.value === "";
  }

  function cacherSuggestions() {
    suggestions.hidden = true;
  }

  function afficherSuggestions() {
    const saisi = normaliser(champ.value.trim());
    const mots = saisi.length < LONGUEUR_MIN_SUGGESTION
      ? []
      : obtenirMots().filter((mot) => normaliser(mot).includes(saisi) && normaliser(mot) !== saisi);
    suggestions.replaceChildren(...mots.map((mot) => {
      const ligne = creerElement("li");
      const bouton = creerElement("button", mot);
      bouton.type = "button";
      // mousedown : on garde le focus dans le champ pour que la liste ne se ferme pas avant le clic.
      bouton.addEventListener("mousedown", (evenement) => evenement.preventDefault());
      bouton.addEventListener("click", () => {
        champ.value = mot;
        actualiserCroix();
        cacherSuggestions();
        auChangement();
      });
      ligne.append(bouton);
      return ligne;
    }));
    suggestions.hidden = mots.length === 0;
  }

  champ.addEventListener("input", () => {
    actualiserCroix();
    afficherSuggestions();
    auChangement();
  });
  champ.addEventListener("focus", afficherSuggestions);
  champ.addEventListener("keydown", (evenement) => {
    if (evenement.key === "Escape") {
      cacherSuggestions();
    }
  });
  zone.addEventListener("focusout", (evenement) => {
    if (!zone.contains(evenement.relatedTarget)) {
      cacherSuggestions();
    }
  });
  boutonEffacer.addEventListener("click", () => {
    champ.value = "";
    actualiserCroix();
    champ.focus();
    auChangement();
  });
}
