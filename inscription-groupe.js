const form = document.getElementById("inscription-groupe-form");
const feedback = document.getElementById("form-feedback");
const typeStructureSelect = document.getElementById("type-structure");
const siretGroup = document.getElementById("siret-group");
const siretInput = document.getElementById("siret");

// Masque automatiquement le champ SIRET si "Groupe particulier" est sélectionné
function updateSiretVisibility() {
  const isPrivateGroup = typeStructureSelect.value === "groupe";
  siretGroup.hidden = isPrivateGroup;
  if (isPrivateGroup) {
    siretInput.value = "";
    clearFieldError("siret");
  }
}

typeStructureSelect.addEventListener("change", updateSiretVisibility);
updateSiretVisibility();

// Affichage / masquage des mots de passe
document.querySelectorAll(".password-toggle").forEach((button) => {
  button.addEventListener("click", () => {
    const input = document.getElementById(button.dataset.target);
    if (!input) return;

    const showPassword = input.type === "password";
    input.type = showPassword ? "text" : "password";
    button.setAttribute("aria-pressed", String(showPassword));
    button.setAttribute(
      "aria-label",
      showPassword ? "Masquer le mot de passe" : "Afficher le mot de passe"
    );

    const iconUse = button.querySelector("use");
    if (iconUse) {
      iconUse.setAttribute("href", showPassword ? "#icon-eye-off" : "#icon-eye");
    }
  });
});

function setFieldError(inputId, message) {
  const input = document.getElementById(inputId);
  const error = document.getElementById("error-" + inputId);
  if (input) {
    input.setAttribute("aria-invalid", "true");
  }
  if (error) {
    error.textContent = message;
  }
}

function clearFieldError(inputId) {
  const input = document.getElementById(inputId);
  const error = document.getElementById("error-" + inputId);
  if (input) {
    input.removeAttribute("aria-invalid");
  }
  if (error) {
    error.textContent = "";
  }
}

function showFeedback(type, message) {
  feedback.className = "form-feedback form-feedback--" + type;
  feedback.textContent = message;
  feedback.hidden = false;
}

form.addEventListener("submit", (event) => {
  event.preventDefault();
  feedback.hidden = true;

  let isValid = true;

  const typeStructure = typeStructureSelect.value;
  const nomStructure = document.getElementById("nom-structure").value.trim();
  const siret = siretInput.value.replace(/\s+/g, "");
  const tailleGroupe = document.getElementById("taille-groupe").value;
  const ville = document.getElementById("ville").value.trim();
  const referentPrenom = document.getElementById("referent-prenom").value.trim();
  const referentNom = document.getElementById("referent-nom").value.trim();
  const email = document.getElementById("email").value.trim();
  const telephone = document.getElementById("telephone").value.trim();
  const password = document.getElementById("password").value;
  const passwordConfirm = document.getElementById("password-confirm").value;
  const cguAccepted = document.getElementById("cgu").checked;

  // 1. Nom de l'entreprise ou du groupe
  if (nomStructure.length < 2) {
    setFieldError("nom-structure", "Indique le nom de la structure ou du groupe (2 caractères min.).");
    isValid = false;
  } else {
    clearFieldError("nom-structure");
  }

  // 2. SIRET (optionnel, mais 14 chiffres obligatoires s'il est rempli)
  if (typeStructure !== "groupe" && siret !== "" && !/^\d{14}$/.test(siret)) {
    setFieldError("siret", "Le numéro SIRET doit comporter exactement 14 chiffres.");
    isValid = false;
  } else {
    clearFieldError("siret");
  }

  // 3. Ville
  if (ville.length < 2) {
    setFieldError("ville", "Indique la ville ou le code postal.");
    isValid = false;
  } else {
    clearFieldError("ville");
  }

  // 4. Référent Prénom & Nom
  if (referentPrenom.length < 2) {
    setFieldError("referent-prenom", "Saisis le prénom du référent.");
    isValid = false;
  } else {
    clearFieldError("referent-prenom");
  }

  if (referentNom.length < 2) {
    setFieldError("referent-nom", "Saisis le nom du référent.");
    isValid = false;
  } else {
    clearFieldError("referent-nom");
  }

  // 5. E-mail
  const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  if (!emailPattern.test(email)) {
    setFieldError("email", "Saisis une adresse e-mail valide.");
    isValid = false;
  } else {
    clearFieldError("email");
  }

  // 6. Téléphone
  const phonePattern = /^[0-9+\s().-]{8,20}$/;
  if (!phonePattern.test(telephone)) {
    setFieldError("telephone", "Saisis un numéro de téléphone valide.");
    isValid = false;
  } else {
    clearFieldError("telephone");
  }

  // 7. Mot de passe
  if (password.length < 8) {
    setFieldError("password", "Le mot de passe doit contenir au moins 8 caractères.");
    isValid = false;
  } else {
    clearFieldError("password");
  }

  if (passwordConfirm === "" || passwordConfirm !== password) {
    setFieldError("password-confirm", "Les deux mots de passe ne correspondent pas.");
    isValid = false;
  } else {
    clearFieldError("password-confirm");
  }

  // 8. CGU
  if (!cguAccepted) {
    setFieldError("cgu", "Tu dois accepter les conditions d’utilisation pour créer le compte.");
    isValid = false;
  } else {
    clearFieldError("cgu");
  }

  if (!isValid) {
    showFeedback("error", "Certains champs comportent des erreurs. Vérifie les informations saisies.");
    return;
  }

  const storageKey = "go-pitchou:groups";
  let groups = [];
  try {
    groups = JSON.parse(localStorage.getItem(storageKey) || "[]");
  } catch {
    groups = [];
  }

  if (groups.some((g) => g.email.toLowerCase() === email.toLowerCase())) {
    setFieldError("email", "Un compte structure existe déjà avec cette adresse e-mail.");
    showFeedback("error", "Cette adresse e-mail est déjà utilisée.");
    return;
  }

  groups.push({
    id: Date.now(),
    typeStructure,
    nomStructure,
    siret: typeStructure === "groupe" ? "" : siret,
    tailleGroupe,
    ville,
    referent: {
      prenom: referentPrenom,
      nom: referentNom,
      email,
      telephone
    },
    createdAt: new Date().toISOString()
  });

  try {
    localStorage.setItem(storageKey, JSON.stringify(groups));
  } catch {
    // Stockage bloqué en local
  }

  showFeedback(
    "success",
    "Le compte de « " + nomStructure + " » est créé ! Redirection vers le catalogue..."
  );
  form.reset();
  updateSiretVisibility();

  setTimeout(() => {
    window.location.href = "recherche-evenements.html";
  }, 1800);
});
