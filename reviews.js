const STORAGE_KEY = "go-pitchou:avis:v2"; // v2 : les anciens avis (autres prénoms) ne sont plus lus
const MAX_COMMENT_LENGTH = 300;
const MAX_PHOTOS = 3;

let memoryState = null;

function isPast(event, now = new Date()) {
  return new Date(event.date + "T" + event.time) <= now;
}

function isValidRating(rating) {
  return Number.isInteger(rating) && rating >= 1 && rating <= 5;
}

function checkReview(event, review, now) {
  if (!event) {
    return "Événement introuvable.";
  }
  if (!isPast(event, now)) {
    return "Cet événement n’a pas encore eu lieu.";
  }
  if (!isValidRating(review.rating)) {
    return "Choisissez une note de 1 à 5 étoiles.";
  }
  if (review.comment.trim().length > MAX_COMMENT_LENGTH) {
    return "Le commentaire est limité à " + MAX_COMMENT_LENGTH + " caractères.";
  }
  return null;
}

function validateEventReview(state, event, review, now = new Date()) {
  const error = checkReview(event, review, now);
  if (error) {
    return error;
  }
  if (!event.participants.includes(review.authorId)) {
    return "Seuls les participants de l’événement peuvent donner leur avis.";
  }
  const photos = review.photos ?? [];
  if (photos.length > MAX_PHOTOS || !photos.every((photo) => photo.startsWith("data:image/"))) {
    return "Vous pouvez ajouter jusqu’à " + MAX_PHOTOS + " photos.";
  }
  const alreadyDone = state.events.some(
    (saved) => saved.eventId === event.id && saved.authorId === review.authorId
  );
  return alreadyDone ? "Vous avez déjà donné votre avis sur cet événement." : null;
}

function validateMemberReview(state, event, review, now = new Date()) {
  const error = checkReview(event, review, now);
  if (error) {
    return error;
  }
  if (review.authorId === review.targetId) {
    return "Vous ne pouvez pas vous noter vous-même.";
  }
  const { participants } = event;
  if (!participants.includes(review.authorId) || !participants.includes(review.targetId)) {
    return "Seuls les participants de l’événement peuvent se noter.";
  }
  const alreadyDone = state.members.some(
    (saved) =>
      saved.eventId === event.id &&
      saved.authorId === review.authorId &&
      saved.targetId === review.targetId
  );
  return alreadyDone ? "Vous avez déjà noté ce participant pour cet événement." : null;
}

// Retournent le message d'erreur, ou null si l'avis a été ajouté à state.
function addEventReview(state, event, review, now = new Date()) {
  const error = validateEventReview(state, event, review, now);
  if (!error) {
    state.events.push({
      eventId: event.id,
      authorId: review.authorId,
      rating: review.rating,
      comment: review.comment.trim(),
      photos: review.photos ?? [],
      likes: [],
      date: now.toISOString()
    });
  }
  return error;
}

function addMemberReview(state, event, review, now = new Date()) {
  const error = validateMemberReview(state, event, review, now);
  if (!error) {
    state.members.push({
      eventId: event.id,
      authorId: review.authorId,
      targetId: review.targetId,
      rating: review.rating,
      comment: review.comment.trim(),
      date: now.toISOString()
    });
  }
  return error;
}

function averageRating(reviews) {
  if (reviews.length === 0) {
    return { count: 0, average: null };
  }
  const total = reviews.reduce((sum, review) => sum + review.rating, 0);
  return { count: reviews.length, average: Math.round((total / reviews.length) * 10) / 10 };
}

// Nombre d'avis pour chaque note, de 5 à 1 : { 5: n, 4: n, ... }.
function ratingDistribution(reviews) {
  const counts = { 5: 0, 4: 0, 3: 0, 2: 0, 1: 0 };
  for (const review of reviews) {
    counts[review.rating] += 1;
  }
  return counts;
}

// mode : « relevance » (likes, puis avis étoffés, puis récents), « recent », « asc » ou « desc » (par note).
// Renvoie une copie triée.
function sortReviews(reviews, mode) {
  const byDate = (a, b) => b.date.localeCompare(a.date);
  const richness = (review) => (review.comment ? 1 : 0) + ((review.photos ?? []).length > 0 ? 1 : 0);
  const compare = {
    recent: byDate,
    asc: (a, b) => a.rating - b.rating || byDate(a, b),
    desc: (a, b) => b.rating - a.rating || byDate(a, b),
    relevance: (a, b) => (b.likes ?? []).length - (a.likes ?? []).length || richness(b) - richness(a) || byDate(a, b)
  }[mode] ?? byDate;
  return [...reviews].sort(compare);
}

// Retournent le message d'erreur, ou null si c'est fait.
function toggleLike(review, userId) {
  if (review.authorId === userId) {
    return "Vous ne pouvez pas aimer votre propre avis.";
  }
  review.likes = review.likes ?? [];
  const index = review.likes.indexOf(userId);
  if (index === -1) {
    review.likes.push(userId);
  } else {
    review.likes.splice(index, 1);
  }
  return null;
}

// list : state.events ou state.members. Seul l'auteur peut supprimer son avis.
function removeReview(list, review, userId) {
  if (review.authorId !== userId) {
    return "Vous ne pouvez supprimer que vos propres avis.";
  }
  list.splice(list.indexOf(review), 1);
  return null;
}

function loadState(seed) {
  try {
    const saved = JSON.parse(localStorage.getItem(STORAGE_KEY));
    if (saved && Array.isArray(saved.events) && Array.isArray(saved.members)) {
      return saved;
    }
  } catch {
    // Stockage bloqué (fichier ouvert en local) ou contenu illisible : on repart des données de départ.
  }
  return memoryState ?? structuredClone(seed);
}

// Retourne false si le navigateur refuse (stockage plein ou bloqué) : les avis restent alors en mémoire jusqu'au rechargement.
function saveState(state) {
  memoryState = state;
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
    return true;
  } catch {
    return false;
  }
}

if (typeof module !== "undefined") {
  module.exports = {
    isPast, isValidRating, validateEventReview, validateMemberReview,
    addEventReview, addMemberReview, averageRating, ratingDistribution, sortReviews, toggleLike, removeReview, loadState, saveState, MAX_PHOTOS
  };
}
