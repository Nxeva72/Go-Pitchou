// Photos en grand (fenêtre <dialog>) avec flèches précédent / suivant.
// Les photos sont les miniatures de la galerie (boutons .thumb avec data-indice) ; celles des avis ouvrent la même visionneuse.
const visionneuse = document.getElementById("lightbox");
const imageVisionneuse = document.getElementById("lightbox-image");
const legendeVisionneuse = document.getElementById("lightbox-caption");
const boutonPrecedent = document.getElementById("lightbox-prev");
const boutonSuivant = document.getElementById("lightbox-next");

// [{ src, legende }] dans l'ordre de la galerie
const photosVisionneuse = [...document.querySelectorAll("#gallery-list .thumb img")]
  .map((image) => ({ src: image.src, legende: image.alt }));
let indiceVisionneuse = 0;

function ouvrirVisionneuse(indice) {
  indiceVisionneuse = indice;
  const photo = photosVisionneuse[indice];
  imageVisionneuse.src = photo.src;
  imageVisionneuse.alt = photo.legende;
  legendeVisionneuse.textContent = photo.legende + " (" + (indice + 1) + "/" + photosVisionneuse.length + ")";
  boutonPrecedent.hidden = photosVisionneuse.length < 2;
  boutonSuivant.hidden = photosVisionneuse.length < 2;
  if (!visionneuse.open) {
    visionneuse.showModal();
  }
}

function changerPhoto(pas) {
  ouvrirVisionneuse((indiceVisionneuse + pas + photosVisionneuse.length) % photosVisionneuse.length);
}

for (const miniature of document.querySelectorAll(".thumb")) {
  miniature.addEventListener("click", () => ouvrirVisionneuse(Number(miniature.dataset.indice)));
}
boutonPrecedent.addEventListener("click", () => changerPhoto(-1));
boutonSuivant.addEventListener("click", () => changerPhoto(1));
document.getElementById("lightbox-close").addEventListener("click", () => visionneuse.close());
visionneuse.addEventListener("click", (evenement) => {
  if (evenement.target === visionneuse) {
    visionneuse.close();
  }
});
visionneuse.addEventListener("keydown", (evenement) => {
  if (photosVisionneuse.length < 2) {
    return;
  }
  if (evenement.key === "ArrowLeft") {
    changerPhoto(-1);
  } else if (evenement.key === "ArrowRight") {
    changerPhoto(1);
  }
});
