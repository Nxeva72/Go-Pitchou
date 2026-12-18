const form = document.getElementById("inscription-form");
const feedback = document.getElementById("form-feedback");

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

// Vérification avant l'envoi : si un champ est faux, on bloque l'envoi et on affiche les erreurs.
// Si tout est bon, le formulaire part vers inscription.php, qui refait les mêmes vérifications
// et enregistre le compte dans la base.
form.addEventListener("submit", (event) => {
  feedback.hidden = true;

  let isValid = true;

  const prenom = document.getElementById("prenom").value.trim();
  const nom = document.getElementById("nom").value.trim();
  const pseudo = document.getElementById("pseudo").value.trim();
  const email = document.getElementById("email").value.trim();
  const ville = document.getElementById("ville").value.trim();
  const profil = document.getElementById("profil").value;
  const password = document.getElementById("password").value;
  const passwordConfirm = document.getElementById("password-confirm").value;
  const cguAccepted = document.getElementById("cgu").checked;

  if (prenom.length < 2) {
    setFieldError("prenom", "Saisis ton prénom (2 caractères minimum).");
    isValid = false;
  } else {
    clearFieldError("prenom");
  }

  if (nom.length < 2) {
    setFieldError("nom", "Saisis ton nom (2 caractères minimum).");
    isValid = false;
  } else {
    clearFieldError("nom");
  }

  if (!/^[a-zA-Z0-9._-]{3,30}$/.test(pseudo)) {
    setFieldError("pseudo", "De 3 à 30 caractères : lettres sans accents, chiffres, point, tiret ou tiret bas.");
    isValid = false;
  } else {
    clearFieldError("pseudo");
  }

  const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  if (!emailPattern.test(email)) {
    setFieldError("email", "Saisis une adresse e-mail valide.");
    isValid = false;
  } else {
    clearFieldError("email");
  }

  if (ville.length < 2) {
    setFieldError("ville", "Indique ta ville ou ton code postal.");
    isValid = false;
  } else {
    clearFieldError("ville");
  }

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

  if (!cguAccepted) {
    setFieldError("cgu", "Tu dois accepter les conditions d’utilisation pour t’inscrire.");
    isValid = false;
  } else {
    clearFieldError("cgu");
  }

  if (!isValid) {
    event.preventDefault();
    showFeedback("error", "Certains champs comportent des erreurs. Vérifie les informations saisies.");
  }
});
