// Petits outils d'interface partagés par les pages Avis et Carte (fichier identique dans les deux branches) :
//  - creerElement / creerIcone : construire du HTML en JavaScript sans innerHTML ;
//  - habillerSelect : menu déroulant arrondi à la place d'un <select>.

// ---- Construire du HTML

// Crée <balise class="classe">texte</balise>. textContent évite d'injecter du HTML venant des données.
function creerElement(balise, texte, classe) {
  const noeud = document.createElement(balise);
  if (texte !== undefined) {
    noeud.textContent = texte;
  }
  if (classe) {
    noeud.className = classe;
  }
  return noeud;
}

// Pictogramme du sprite de la page (#icon-<nom>), sans passer par innerHTML avec des données.
function creerIcone(nom, classe = "icon") {
  const icone = document.createElementNS("http://www.w3.org/2000/svg", "svg");
  const usage = document.createElementNS("http://www.w3.org/2000/svg", "use");
  icone.setAttribute("class", classe);
  icone.setAttribute("aria-hidden", "true");
  usage.setAttribute("href", "#icon-" + nom);
  icone.append(usage);
  return icone;
}

// ---- Menu déroulant arrondi
// Habille un <select> d'un menu arrondi. Le <select> reste caché et garde la valeur :
// la page continue de lire select.value et d'écouter « change ».
function habillerSelect(select) {
  const enveloppe = document.createElement("div");
  const bouton = document.createElement("button");
  const texteBouton = document.createElement("span");
  const menu = document.createElement("ul");
  const etiquette = select.labels[0];

  enveloppe.className = "dropdown";
  bouton.type = "button";
  bouton.id = select.id + "-button";
  bouton.className = "dropdown-button";
  bouton.setAttribute("aria-haspopup", "listbox");
  bouton.setAttribute("aria-expanded", "false");
  menu.className = "dropdown-menu";
  menu.setAttribute("role", "listbox");
  menu.hidden = true;
  bouton.append(texteBouton);
  enveloppe.append(bouton, menu);

  select.classList.add("dropdown-source");
  select.tabIndex = -1;
  select.setAttribute("aria-hidden", "true");
  select.after(enveloppe);
  if (etiquette) {
    etiquette.htmlFor = bouton.id;
  }

  function lesOptions() {
    return [...menu.children];
  }

  function fermer(redonnerLeFocus) {
    menu.hidden = true;
    bouton.setAttribute("aria-expanded", "false");
    if (redonnerLeFocus) {
      bouton.focus();
    }
  }

  function ouvrir() {
    menu.hidden = false;
    bouton.setAttribute("aria-expanded", "true");
    (lesOptions().find((element) => element.getAttribute("aria-selected") === "true") ?? lesOptions()[0])?.focus();
  }

  function choisir(valeur) {
    select.value = valeur;
    select.dispatchEvent(new Event("change"));
    actualiser();
    fermer(true);
  }

  // Recopie les <option> du <select> dans le menu visible.
  function actualiser() {
    texteBouton.textContent = select.selectedOptions[0]?.textContent ?? "";
    menu.replaceChildren(...[...select.options].map((option) => {
      const element = document.createElement("li");
      element.className = "dropdown-option";
      element.setAttribute("role", "option");
      element.setAttribute("aria-selected", String(option.selected));
      element.tabIndex = -1;
      element.textContent = option.textContent;
      element.addEventListener("click", () => choisir(option.value));
      return element;
    }));
  }

  bouton.addEventListener("click", () => (menu.hidden ? ouvrir() : fermer(false)));
  bouton.addEventListener("keydown", (evenement) => {
    if (evenement.key === "ArrowDown" || evenement.key === "ArrowUp") {
      evenement.preventDefault();
      ouvrir();
    }
  });
  menu.addEventListener("keydown", (evenement) => {
    const elements = lesOptions();
    const indice = elements.indexOf(document.activeElement);
    if (evenement.key === "ArrowDown") {
      evenement.preventDefault();
      elements[Math.min(indice + 1, elements.length - 1)].focus();
    } else if (evenement.key === "ArrowUp") {
      evenement.preventDefault();
      elements[Math.max(indice - 1, 0)].focus();
    } else if (evenement.key === "Enter" || evenement.key === " ") {
      evenement.preventDefault();
      document.activeElement.click();
    } else if (evenement.key === "Escape") {
      fermer(true);
    } else if (evenement.key === "Tab") {
      fermer(false);
    }
  });
  document.addEventListener("click", (evenement) => {
    if (!enveloppe.contains(evenement.target)) {
      fermer(false);
    }
  });

  // La page remplit parfois le <select> après coup : on suit ses changements.
  new MutationObserver(actualiser).observe(select, { childList: true });
  select.addEventListener("change", actualiser);
  actualiser();
}
