// Petits outils pour construire le HTML en JavaScript.
// Fichier partagé : la copie dans le dossier de la carte doit rester identique.

// Crée <tag class="className">text</tag>. textContent évite d'injecter du HTML venant des données.
function createElement(tag, text, className) {
  const node = document.createElement(tag);
  if (text !== undefined) {
    node.textContent = text;
  }
  if (className) {
    node.className = className;
  }
  return node;
}

// Icône du sprite de la page (#icon-<nom>), sans passer par innerHTML avec des données.
function createIcon(name, className = "icon") {
  const icon = document.createElementNS("http://www.w3.org/2000/svg", "svg");
  const use = document.createElementNS("http://www.w3.org/2000/svg", "use");
  icon.setAttribute("class", className);
  icon.setAttribute("aria-hidden", "true");
  use.setAttribute("href", "#icon-" + name);
  icon.append(use);
  return icon;
}
