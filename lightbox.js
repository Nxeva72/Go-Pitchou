// Photos en grand (fenêtre <dialog>) avec flèches précédent / suivant.
const lightbox = document.getElementById("lightbox");
const lightboxImage = document.getElementById("lightbox-image");
const lightboxCaption = document.getElementById("lightbox-caption");
const lightboxPrev = document.getElementById("lightbox-prev");
const lightboxNext = document.getElementById("lightbox-next");

let lightboxPhotos = []; // [{ src, caption }]
let lightboxIndex = 0;

function openLightbox(photos, index) {
  lightboxPhotos = photos;
  lightboxIndex = index;
  const photo = photos[index];
  lightboxImage.src = photo.src;
  lightboxImage.alt = photo.caption;
  lightboxCaption.textContent = photo.caption + " (" + (index + 1) + "/" + photos.length + ")";
  lightboxPrev.hidden = photos.length < 2;
  lightboxNext.hidden = photos.length < 2;
  if (!lightbox.open) {
    lightbox.showModal();
  }
}

function stepLightbox(step) {
  openLightbox(lightboxPhotos, (lightboxIndex + step + lightboxPhotos.length) % lightboxPhotos.length);
}

lightboxPrev.addEventListener("click", () => stepLightbox(-1));
lightboxNext.addEventListener("click", () => stepLightbox(1));
document.getElementById("lightbox-close").addEventListener("click", () => lightbox.close());
lightbox.addEventListener("click", (event) => {
  if (event.target === lightbox) {
    lightbox.close();
  }
});
lightbox.addEventListener("keydown", (event) => {
  if (lightboxPhotos.length < 2) {
    return;
  }
  if (event.key === "ArrowLeft") {
    stepLightbox(-1);
  } else if (event.key === "ArrowRight") {
    stepLightbox(1);
  }
});
