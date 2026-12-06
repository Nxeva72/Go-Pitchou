// Menu déroulant arrondi. Fichier partagé : la copie dans l'autre dossier doit rester identique.
// Habille un <select> d'un menu arrondi. Le <select> reste caché et garde la valeur :
// la page continue de lire select.value et d’écouter « change ».
function enhanceSelect(select) {
  const wrapper = document.createElement("div");
  const button = document.createElement("button");
  const buttonLabel = document.createElement("span");
  const menu = document.createElement("ul");
  const label = select.labels[0];

  wrapper.className = "dropdown";
  button.type = "button";
  button.id = select.id + "-button";
  button.className = "dropdown-button";
  button.setAttribute("aria-haspopup", "listbox");
  button.setAttribute("aria-expanded", "false");
  menu.className = "dropdown-menu";
  menu.setAttribute("role", "listbox");
  menu.hidden = true;
  button.append(buttonLabel);
  wrapper.append(button, menu);

  select.classList.add("dropdown-source");
  select.tabIndex = -1;
  select.setAttribute("aria-hidden", "true");
  select.after(wrapper);
  if (label) {
    label.htmlFor = button.id;
  }

  function options() {
    return [...menu.children];
  }

  function close(refocus) {
    menu.hidden = true;
    button.setAttribute("aria-expanded", "false");
    if (refocus) {
      button.focus();
    }
  }

  function open() {
    menu.hidden = false;
    button.setAttribute("aria-expanded", "true");
    (options().find((item) => item.getAttribute("aria-selected") === "true") ?? options()[0])?.focus();
  }

  function choose(value) {
    select.value = value;
    select.dispatchEvent(new Event("change"));
    refresh();
    close(true);
  }

  function refresh() {
    buttonLabel.textContent = select.selectedOptions[0]?.textContent ?? "";
    menu.replaceChildren(...[...select.options].map((option) => {
      const item = document.createElement("li");
      item.className = "dropdown-option";
      item.setAttribute("role", "option");
      item.setAttribute("aria-selected", String(option.selected));
      item.tabIndex = -1;
      item.textContent = option.textContent;
      item.addEventListener("click", () => choose(option.value));
      return item;
    }));
  }

  button.addEventListener("click", () => (menu.hidden ? open() : close(false)));
  button.addEventListener("keydown", (event) => {
    if (event.key === "ArrowDown" || event.key === "ArrowUp") {
      event.preventDefault();
      open();
    }
  });
  menu.addEventListener("keydown", (event) => {
    const items = options();
    const index = items.indexOf(document.activeElement);
    if (event.key === "ArrowDown") {
      event.preventDefault();
      items[Math.min(index + 1, items.length - 1)].focus();
    } else if (event.key === "ArrowUp") {
      event.preventDefault();
      items[Math.max(index - 1, 0)].focus();
    } else if (event.key === "Enter" || event.key === " ") {
      event.preventDefault();
      document.activeElement.click();
    } else if (event.key === "Escape") {
      close(true);
    } else if (event.key === "Tab") {
      close(false);
    }
  });
  document.addEventListener("click", (event) => {
    if (!wrapper.contains(event.target)) {
      close(false);
    }
  });

  // la page remplit le <select> après coup : on suit ses changements.
  new MutationObserver(refresh).observe(select, { childList: true });
  select.addEventListener("change", refresh);
  refresh();
}
