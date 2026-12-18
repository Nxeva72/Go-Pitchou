// Page Avis : petits confort en JavaScript. La page fonctionne aussi sans (formulaires classiques, PHP fait tout).
//  1. le menu de tri se valide dès qu'on change de valeur ;
//  2. les menus sont habillés (outils-interface.js) ;
//  3. « Supprimer » demande une confirmation avant d'envoyer ;
//  4. aperçu des photos choisies, 3 maximum (la vraie vérification est faite par PHP).
const NB_PHOTOS_MAX = 3;

// 1 et 2
for (const select of document.querySelectorAll("select")) {
  habillerSelect(select);
  if (select.hasAttribute("data-envoi-auto")) {
    select.addEventListener("change", () => select.form.requestSubmit());
  }
}
// Sans JavaScript, le bouton « Changer / Trier » reste visible ; ici il est inutile.

// 3. Premier clic : demande confirmation (4 s). Second clic : le formulaire part.
for (const bouton of document.querySelectorAll("[data-confirmer]")) {
  let minuterie;

  function reinitialiser() {
    clearTimeout(minuterie);
    bouton.classList.remove("is-confirming");
    bouton.textContent = "Supprimer";
  }

  bouton.addEventListener("click", (evenement) => {
    if (!bouton.classList.contains("is-confirming")) {
      evenement.preventDefault();
      bouton.classList.add("is-confirming");
      bouton.textContent = "Confirmer la suppression";
      minuterie = setTimeout(reinitialiser, 4000);
    }
  });
  bouton.addEventListener("blur", reinitialiser);
}

// 4. Aperçu des photos du formulaire.
const champPhotos = document.getElementById("event-photos");
const apercus = document.getElementById("photo-previews");
const messagePhotos = document.getElementById("event-status");

if (champPhotos) {
  champPhotos.addEventListener("change", () => {
    let fichiers = [...champPhotos.files];
    if (fichiers.length > NB_PHOTOS_MAX) {
      // On ne garde que les premières : DataTransfer permet de réécrire la liste du champ.
      const transfert = new DataTransfer();
      fichiers.slice(0, NB_PHOTOS_MAX).forEach((fichier) => transfert.items.add(fichier));
      champPhotos.files = transfert.files;
      fichiers = [...champPhotos.files];
      messagePhotos.textContent = NB_PHOTOS_MAX + " photos maximum : les premières sont gardées.";
    }
    apercus.replaceChildren(...fichiers.map((fichier, indice) => {
      const element = creerElement("li", undefined, "photo-preview");
      const image = document.createElement("img");
      image.src = URL.createObjectURL(fichier);
      image.alt = "Photo " + (indice + 1);
      image.onload = () => URL.revokeObjectURL(image.src);
      element.append(image);
      return element;
    }));
  });
}
