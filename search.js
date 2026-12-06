// Barre de recherche : croix d'effacement et suggestions (à partir de 3 lettres) pour chaque champ.
const MIN_SUGGEST_LENGTH = 3;

// Sans accents ni majuscules : « Asnieres » trouve « Asnières ».
function normalize(text) {
  return text.normalize("NFD").replace(/\p{M}/gu, "").toLowerCase();
}

// input : le champ ; getOptions() : les mots proposés ; onChange() : appelé quand le texte change.
function setupSearchField(input, getOptions, onChange) {
  const field = input.closest(".search-field");
  const clearButton = field.querySelector(".clear-button");
  const suggestions = field.querySelector(".suggestions");

  function refreshClear() {
    clearButton.hidden = input.value === "";
  }

  function hideSuggestions() {
    suggestions.hidden = true;
  }

  function showSuggestions() {
    const typed = normalize(input.value.trim());
    const options = typed.length < MIN_SUGGEST_LENGTH
      ? []
      : getOptions().filter((option) => normalize(option).includes(typed) && normalize(option) !== typed);
    suggestions.replaceChildren(...options.map((option) => {
      const item = createElement("li");
      const button = createElement("button", option);
      button.type = "button";
      // mousedown : on garde le focus dans le champ pour que la liste ne se ferme pas avant le clic.
      button.addEventListener("mousedown", (event) => event.preventDefault());
      button.addEventListener("click", () => {
        input.value = option;
        refreshClear();
        hideSuggestions();
        onChange();
      });
      item.append(button);
      return item;
    }));
    suggestions.hidden = options.length === 0;
  }

  input.addEventListener("input", () => {
    refreshClear();
    showSuggestions();
    onChange();
  });
  input.addEventListener("focus", showSuggestions);
  input.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
      hideSuggestions();
    }
  });
  field.addEventListener("focusout", (event) => {
    if (!field.contains(event.relatedTarget)) {
      hideSuggestions();
    }
  });
  clearButton.addEventListener("click", () => {
    input.value = "";
    refreshClear();
    input.focus();
    onChange();
  });
}
