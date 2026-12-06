// Les deux formulaires de la page Avis : « donner mon avis » et « noter un participant ».
// Utilise l'état défini dans avis.js (reviewState, currentEvent, currentUserId, renderAll).
const eventForm = document.getElementById("event-form");
const eventStatus = document.getElementById("event-status");
const memberForm = document.getElementById("member-form");
const memberSelect = document.getElementById("member-select");
const memberStatus = document.getElementById("member-status");
const photoInput = document.getElementById("event-photos");
const photoPreviews = document.getElementById("photo-previews");

let pendingPhotos = []; // photos choisies mais pas encore publiées

// Les cinq étoiles cliquables (boutons radio) du formulaire.
function buildStars(container) {
  container.innerHTML = [1, 2, 3, 4, 5].map((value) => `
    <label class="star">
      <input class="sr-only" type="radio" name="rating" value="${value}">
      <span class="sr-only">${value} étoile${value > 1 ? "s" : ""} sur 5</span>
      <span class="star-shape" aria-hidden="true"><svg class="icon"><use href="#icon-star"></use></svg></span>
    </label>`).join("");
}

// Vide le formulaire, puis le bloque (avec un message) si blockedMessage n'est pas vide.
function setFormState(form, status, blockedMessage) {
  form.reset();
  form.querySelector("fieldset").disabled = blockedMessage !== "";
  form.classList.toggle("is-blocked", blockedMessage !== "");
  status.textContent = blockedMessage || "Choisissez une note de 1 à 5 étoiles.";
}

function renderPendingPhotos() {
  photoPreviews.replaceChildren(...pendingPhotos.map((src, index) => {
    const item = createElement("li", undefined, "photo-preview");
    const image = document.createElement("img");
    const remove = createElement("button", undefined, "photo-remove");

    image.src = src;
    image.alt = "Photo " + (index + 1);
    remove.type = "button";
    remove.setAttribute("aria-label", "Retirer la photo " + (index + 1));
    remove.append(createIcon("close"));
    remove.addEventListener("click", () => {
      pendingPhotos.splice(index, 1);
      renderPendingPhotos();
    });
    item.append(image, remove);
    return item;
  }));
  photoInput.disabled = pendingPhotos.length >= MAX_PHOTOS;
}

function renderEventForm() {
  const mine = reviewState.events.find(
    (review) => review.eventId === currentEvent.id && review.authorId === currentUserId
  );
  let blocked = "";
  if (!isPast(currentEvent)) {
    blocked = "Cet événement n’a pas encore eu lieu : les avis ouvriront après.";
  } else if (mine) {
    blocked = "Vous avez déjà donné votre avis : " + mine.rating + " / 5.";
  }
  // Les non-participants ne voient pas du tout les formulaires.
  eventForm.hidden = !currentEvent.participants.includes(currentUserId);
  setFormState(eventForm, eventStatus, blocked);
  pendingPhotos = [];
  renderPendingPhotos();
}

function renderMemberForm() {
  const others = currentEvent.participants.filter((id) => id !== currentUserId).map(findMember);
  const blocked = isPast(currentEvent) ? "" : "Cet événement n’a pas encore eu lieu : les notes ouvriront après.";
  fillSelect(memberSelect, others);
  memberForm.hidden = !currentEvent.participants.includes(currentUserId);
  setFormState(memberForm, memberStatus, blocked);
}

// addReview : addEventReview ou addMemberReview (reviews.js) ; extra : champs en plus (photos, targetId).
function submitReview(form, status, addReview, extra) {
  const error = addReview(reviewState, currentEvent, {
    authorId: currentUserId,
    rating: Number(form.elements.rating.value),
    comment: form.elements.comment.value,
    ...extra
  });

  if (error) {
    status.textContent = error;
    return;
  }
  const saved = saveState(reviewState);
  renderAll();
  status.textContent = saved
    ? "Merci, votre avis est enregistré."
    : "Avis publié, mais le navigateur n’a plus de place : il disparaîtra au rechargement. Essayez avec moins de photos.";
}

// Branche les formulaires (appelé une fois par avis.js au démarrage).
function setupForms() {
  document.querySelectorAll(".stars").forEach(buildStars);
  enhanceSelect(memberSelect);

  photoInput.addEventListener("change", async () => {
    const files = [...photoInput.files];
    const room = MAX_PHOTOS - pendingPhotos.length;
    photoInput.value = "";
    if (files.length > room) {
      eventStatus.textContent = MAX_PHOTOS + " photos maximum : les premières sont gardées.";
    }
    for (const file of files.slice(0, room)) {
      try {
        pendingPhotos.push(await resizePhoto(file));
      } catch {
        eventStatus.textContent = "Cette image n’a pas pu être lue.";
      }
    }
    renderPendingPhotos();
  });

  eventForm.addEventListener("submit", (event) => {
    event.preventDefault();
    submitReview(eventForm, eventStatus, addEventReview, { photos: pendingPhotos });
  });

  memberForm.addEventListener("submit", (event) => {
    event.preventDefault();
    submitReview(memberForm, memberStatus, addMemberReview, { targetId: memberSelect.value });
  });
}
