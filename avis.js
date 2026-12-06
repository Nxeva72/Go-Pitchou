// Page Avis : état de la page et affichage (événement choisi, avis, participants).
// Les formulaires sont dans avis-forms.js, les photos en grand dans lightbox.js.
const USER_KEY = "go-pitchou:utilisateur";
const AVATAR_COLORS = ["green", "lime", "sand", "peach"];
const SORT_OPTIONS = [
  { id: "relevance", name: "Pertinence" },
  { id: "recent", name: "Plus récents" },
  { id: "asc", name: "Note croissante" },
  { id: "desc", name: "Note décroissante" }
];

const reviewState = loadState(SEED_REVIEWS); // { events: avis sur événements, members: notes de participants }
const userSelect = document.getElementById("user-select");
const sortSelect = document.getElementById("sort-select");
const eventTabs = document.getElementById("event-tabs");
const eventHero = document.getElementById("event-hero");
const gallery = document.getElementById("gallery");
const galleryList = document.getElementById("gallery-list");
const eventReviews = document.getElementById("event-reviews");
const participantList = document.getElementById("participant-list");

let currentUserId = loadUserId();
let currentEvent = findEvent(new URLSearchParams(location.search).get("event")) ?? EVENTS[0];
let sortMode = "relevance";
let eventPhotos = []; // photos de l'événement affiché : { src, caption }

// Utilisateur choisi la dernière fois (premier membre par défaut).
function loadUserId() {
  try {
    const saved = localStorage.getItem(USER_KEY);
    if (findMember(saved)) {
      return saved;
    }
  } catch {
    // Stockage indisponible : on prend le premier membre.
  }
  return MEMBERS[0].id;
}

// Remplit un <select> avec des membres, des événements ou des options de tri.
function fillSelect(select, items, selectedId) {
  select.replaceChildren(
    ...items.map((item) => new Option(item.name ?? item.title, item.id, false, item.id === selectedId))
  );
}

// Cinq étoiles dessinées, les `value` premières remplies (la moyenne est arrondie à l'entier le plus proche).
function renderStars(value) {
  const stars = createElement("span", undefined, "stars-static");
  stars.setAttribute("role", "img");
  stars.setAttribute("aria-label", value + " sur 5");
  for (let position = 1; position <= 5; position += 1) {
    const star = createIcon("star");
    star.classList.toggle("is-on", position <= Math.round(value));
    stars.append(star);
  }
  return stars;
}

// Rond coloré avec l'initiale du membre.
function createAvatar(memberId) {
  const member = findMember(memberId);
  const color = AVATAR_COLORS[MEMBERS.indexOf(member) % AVATAR_COLORS.length];
  return createElement("span", member.name[0], "avatar avatar--" + color);
}

// « 4,5 / 5 · 2 avis » (ou « Pas encore noté »).
function formatAverage({ count, average }) {
  if (count === 0) {
    return "Pas encore noté";
  }
  const label = average.toLocaleString("fr-FR", { minimumFractionDigits: 1 });
  return label + " / 5 · " + count + " avis";
}

// « 22 oct. » à partir d'une date ISO.
function formatShortDate(isoDate) {
  return new Date(isoDate).toLocaleDateString("fr-FR", { day: "numeric", month: "short" });
}

// Avis laissés sur un événement.
function reviewsOf(event) {
  return reviewState.events.filter((review) => review.eventId === event.id);
}

// ---- Affichage

// Les cartes de choix de l'événement, en haut de la page.
function renderEventTabs() {
  const hadFocus = eventTabs.contains(document.activeElement);
  eventTabs.replaceChildren(...EVENTS.map((event) => {
    const item = createElement("li");
    const button = createElement("button", undefined, "event-tab");
    const visual = createElement("span", undefined, "event-tab-visual event-tab-visual--" + event.color);
    const text = createElement("span", undefined, "event-tab-text");

    visual.append(createIcon(event.icon));
    text.append(
      createElement("strong", event.title),
      createElement("span", formatShortDate(event.date) + " · " + (isPast(event) ? "Terminé" : "À venir")),
      createElement("span", formatAverage(averageRating(reviewsOf(event))), "event-tab-average")
    );
    button.type = "button";
    button.setAttribute("aria-pressed", String(event.id === currentEvent.id));
    button.append(visual, text);
    button.addEventListener("click", () => {
      currentEvent = event;
      renderAll();
    });
    item.append(button);
    return item;
  }));
  if (hadFocus) {
    eventTabs.querySelector('[aria-pressed="true"]').focus();
  }
}

// Bandeau de l'événement : infos, note moyenne et répartition des notes.
function renderHero() {
  const reviews = reviewsOf(currentEvent);
  const summary = averageRating(reviews);
  const counts = ratingDistribution(reviews);
  const info = createElement("div", undefined, "hero-info");
  const score = createElement("div", undefined, "hero-score");
  const bars = createElement("ul", undefined, "distribution");

  info.append(
    createElement("p", (isPast(currentEvent) ? "Terminé" : "À venir") + " · " + currentEvent.category, "hero-tag"),
    createElement("h2", currentEvent.title),
    createElement("p", formatEventDate(currentEvent) + " · " + currentEvent.time),
    createElement("p", currentEvent.address + ", " + currentEvent.city),
    createElement("p", currentEvent.participants.length + " participants · organisé par " + findMember(currentEvent.organizerId).name, "hero-participants")
  );

  for (const rating of [5, 4, 3, 2, 1]) {
    const row = createElement("li");
    const track = createElement("span", undefined, "distribution-track");
    const fill = createElement("span", undefined, "distribution-fill");
    fill.style.width = (reviews.length === 0 ? 0 : (counts[rating] / reviews.length) * 100) + "%";
    track.append(fill);
    row.append(createElement("span", rating + " ★"), track, createElement("span", String(counts[rating])));
    bars.append(row);
  }
  score.append(
    createElement("p", summary.count === 0 ? "–" : summary.average.toLocaleString("fr-FR", { minimumFractionDigits: 1 }), "hero-average"),
    renderStars(summary.average ?? 0),
    createElement("p", summary.count + " avis", "hero-count"),
    bars
  );

  eventHero.className = "event-hero event-hero--" + currentEvent.color;
  const visual = createElement("span", undefined, "hero-visual");
  visual.append(createIcon(currentEvent.icon));
  eventHero.replaceChildren(visual, info, score);
}

// Rassemble les photos de tous les avis. Renvoie, pour chaque avis, le rang de sa première photo.
function renderGallery() {
  eventPhotos = [];
  const photoIndex = new Map();
  for (const review of reviewsOf(currentEvent)) {
    photoIndex.set(review, eventPhotos.length);
    for (const src of review.photos ?? []) {
      eventPhotos.push({ src, caption: "Photo de " + findMember(review.authorId).name + " · " + formatShortDate(review.date) });
    }
  }

  gallery.hidden = eventPhotos.length === 0;
  galleryList.replaceChildren(...eventPhotos.map((photo, index) => createThumb(photo, index)));
  return photoIndex;
}

// Miniature cliquable qui ouvre la photo en grand.
function createThumb(photo, index) {
  const item = createElement("li");
  const button = createElement("button", undefined, "thumb");
  const image = document.createElement("img");

  image.src = photo.src;
  image.alt = photo.caption;
  button.type = "button";
  button.append(image);
  button.addEventListener("click", () => openLightbox(eventPhotos, index));
  item.append(button);
  return item;
}

// Pastille « Organisateur » si ce membre organise l'événement.
function organizerBadge(memberId) {
  return memberId === currentEvent.organizerId ? createElement("span", "Organisateur", "badge-organizer") : "";
}

// Bouton « Supprimer » en deux temps : un premier clic demande confirmation, le second supprime.
function createDeleteButton(onDelete) {
  const button = createElement("button", "Supprimer", "delete-button");
  let timer;

  function reset() {
    clearTimeout(timer);
    button.classList.remove("is-confirming");
    button.textContent = "Supprimer";
  }

  button.type = "button";
  button.addEventListener("click", () => {
    if (!button.classList.contains("is-confirming")) {
      button.classList.add("is-confirming");
      button.textContent = "Confirmer la suppression";
      timer = setTimeout(reset, 4000);
      return;
    }
    reset();
    onDelete();
  });
  button.addEventListener("blur", reset);
  return button;
}

// Bouton cœur : on peut aimer les avis des autres, pas le sien.
function createLikeButton(review) {
  const likes = review.likes ?? [];
  const liked = likes.includes(currentUserId);
  const own = review.authorId === currentUserId;
  const button = createElement("button", undefined, "like-button");

  button.type = "button";
  button.dataset.key = review.authorId;
  button.disabled = own;
  button.classList.toggle("is-liked", liked);
  button.setAttribute("aria-pressed", String(liked));
  button.setAttribute("aria-label", (liked ? "Retirer mon like" : "Aimer cet avis") + " (" + likes.length + ")");
  if (own) {
    button.title = "Vous ne pouvez pas aimer votre propre avis";
  }
  button.append(createIcon("heart"), createElement("span", String(likes.length)));
  button.addEventListener("click", () => {
    toggleLike(review, currentUserId);
    saveState(reviewState);
    renderEventReviews(renderGallery());
    eventReviews.querySelector('[data-key="' + review.authorId + '"]')?.focus();
  });
  return button;
}

// Liste des avis, triée selon sortMode.
function renderEventReviews(photoIndex) {
  const reviews = sortReviews(reviewsOf(currentEvent), sortMode);
  if (reviews.length === 0) {
    eventReviews.replaceChildren(createElement("li", "Aucun avis pour le moment.", "empty"));
    return;
  }

  eventReviews.replaceChildren(...reviews.map((review) => {
    const item = createElement("li", undefined, "review");
    const body = createElement("div", undefined, "review-body");
    const head = createElement("p", undefined, "review-head");
    const photos = review.photos ?? [];

    const actions = createElement("div", undefined, "review-actions");

    head.append(createElement("strong", findMember(review.authorId).name), organizerBadge(review.authorId), " · " + formatShortDate(review.date));
    body.append(head, renderStars(review.rating));
    if (review.comment) {
      body.append(createElement("p", review.comment, "review-comment"));
    }
    if (photos.length > 0) {
      const list = createElement("ul", undefined, "review-photos");
      const first = photoIndex.get(review);
      photos.forEach((src, offset) => {
        list.append(createThumb(eventPhotos[first + offset], first + offset));
      });
      body.append(list);
    }
    actions.append(createLikeButton(review));
    if (review.authorId === currentUserId) {
      actions.append(createDeleteButton(() => {
        removeReview(reviewState.events, review, currentUserId);
        saveState(reviewState);
        renderAll();
      }));
    }
    body.append(actions);
    item.append(createAvatar(review.authorId), body);
    return item;
  }));
}

// Les notes reçues par un participant ; l'auteur d'une note peut la supprimer.
function createReceivedNotes(received) {
  const notes = createElement("ul", undefined, "received-notes");
  for (const note of received) {
    const line = createElement("li");
    const head = createElement("p", undefined, "review-head");
    head.append(createElement("strong", findMember(note.authorId).name), organizerBadge(note.authorId), " · " + formatShortDate(note.date));
    line.append(head, renderStars(note.rating));
    if (note.comment) {
      line.append(createElement("p", note.comment, "review-comment"));
    }
    if (note.authorId === currentUserId) {
      line.append(createDeleteButton(() => {
        removeReview(reviewState.members, note, currentUserId);
        saveState(reviewState);
        renderAll();
      }));
    }
    notes.append(line);
  }
  return notes;
}

// Participants avec leur moyenne ; un clic déplie les notes reçues.
function renderParticipants() {
  participantList.replaceChildren(...currentEvent.participants.map((id) => {
    const received = reviewState.members.filter((review) => review.eventId === currentEvent.id && review.targetId === id);
    const item = createElement("li");
    const details = createElement("details");
    const summary = createElement("summary");
    const label = createElement("span", undefined, "participant-name");

    label.append(createAvatar(id), createElement("strong", findMember(id).name), organizerBadge(id));
    summary.append(label, createElement("span", formatAverage(averageRating(received)), "participant-average"));
    details.append(summary);

    details.append(received.length === 0 ? createElement("p", "Aucune note pour le moment.", "empty") : createReceivedNotes(received));
    item.append(details);
    return item;
  }));
}

// Redessine toute la page (appelé après chaque changement).
function renderAll() {
  renderEventTabs();
  renderHero();
  renderEventReviews(renderGallery());
  renderParticipants();
  renderEventForm();
  renderMemberForm();
}

// ---- Mise en route
enhanceSelect(userSelect);
enhanceSelect(sortSelect);
fillSelect(userSelect, MEMBERS, currentUserId);
fillSelect(sortSelect, SORT_OPTIONS, sortMode);
setupForms();

userSelect.addEventListener("change", () => {
  currentUserId = userSelect.value;
  try {
    localStorage.setItem(USER_KEY, currentUserId);
  } catch {
    // Pas grave : l'utilisateur choisi n'est simplement pas retenu au rechargement.
  }
  renderAll();
});

sortSelect.addEventListener("change", () => {
  sortMode = sortSelect.value;
  renderEventReviews(renderGallery());
});

renderAll();
