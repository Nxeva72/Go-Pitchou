// Lancer avec : node tests/reviews.test.js
const assert = require("node:assert/strict");
const { EVENTS } = require("../data/evenements.js");
const { SEED_REVIEWS } = require("../data/avis.js");
const {
  isPast, isValidRating, validateEventReview, addEventReview, addMemberReview, averageRating,
  ratingDistribution, sortReviews, toggleLike, removeReview
} = require("../reviews.js");

const past = EVENTS.find((e) => e.id === "foot-entre-voisins"); // participants : yegor, lola, tristan, alex
const future = EVENTS.find((e) => e.id === "brunch-jeux");
const now = new Date("2026-12-06T12:00:00");
const newState = () => structuredClone(SEED_REVIEWS);

// dates
assert.equal(isPast(past, now), true);
assert.equal(isPast(future, now), false);
assert.equal(isPast({ date: "2026-12-06", time: "11:59" }, now), true);
assert.equal(isPast({ date: "2026-12-06", time: "12:01" }, now), false);

// notes valides
assert.equal(isValidRating(5), true);
assert.equal(isValidRating(0), false);
assert.equal(isValidRating(6), false);
assert.equal(isValidRating(3.5), false);
assert.equal(isValidRating("4"), false);

// avis sur un événement
let state = newState();
assert.equal(addEventReview(state, past, { authorId: "tristan", rating: 4, comment: "  Top  " }, now), null);
assert.equal(state.events.at(-1).comment, "Top");
assert.match(addEventReview(state, past, { authorId: "tristan", rating: 2, comment: "" }, now), /déjà/);
assert.match(addEventReview(state, future, { authorId: "tristan", rating: 4, comment: "" }, now), /pas encore/);
assert.match(addEventReview(state, past, { authorId: "alex", rating: 0, comment: "" }, now), /1 à 5/);
assert.match(addEventReview(state, past, { authorId: "alex", rating: 5, comment: "x".repeat(301) }, now), /300/);
assert.match(validateEventReview(state, undefined, { authorId: "alex", rating: 5, comment: "" }, now), /introuvable/);
assert.equal(state.events.length, SEED_REVIEWS.events.length + 1);

// seuls les participants écrivent, photos limitées à 3
assert.match(addEventReview(state, past, { authorId: "sidoine", rating: 5, comment: "" }, now), /participants/);
const photo = "data:image/jpeg;base64,AAAA";
assert.equal(addEventReview(state, past, { authorId: "alex", rating: 5, comment: "", photos: [photo, photo, photo] }, now), null);
assert.equal(state.events.at(-1).photos.length, 3);
assert.match(addEventReview(state, past, { authorId: "lola", rating: 5, comment: "", photos: [photo, photo, photo, photo] }, now), /3 photos/);
assert.match(addEventReview(state, past, { authorId: "lola", rating: 5, comment: "", photos: ["http://x"] }, now), /3 photos/);

// avis sur un membre
state = newState();
assert.equal(addMemberReview(state, past, { authorId: "yegor", targetId: "tristan", rating: 5, comment: "" }, now), null);
assert.match(addMemberReview(state, past, { authorId: "yegor", targetId: "tristan", rating: 4, comment: "" }, now), /déjà/);
assert.match(addMemberReview(state, past, { authorId: "yegor", targetId: "yegor", rating: 4, comment: "" }, now), /vous-même/);
assert.match(addMemberReview(state, past, { authorId: "yegor", targetId: "sidoine", rating: 4, comment: "" }, now), /participants/);
assert.match(addMemberReview(state, future, { authorId: "tristan", targetId: "omar", rating: 4, comment: "" }, now), /pas encore/);

// moyenne
assert.deepEqual(averageRating([]), { count: 0, average: null });
assert.deepEqual(averageRating([{ rating: 5 }, { rating: 4 }, { rating: 4 }]), { count: 3, average: 4.3 });

// répartition et tri
assert.deepEqual(ratingDistribution([{ rating: 5 }, { rating: 5 }, { rating: 2 }]), { 5: 2, 4: 0, 3: 0, 2: 1, 1: 0 });
const sample = [
  { rating: 3, date: "2026-10-03", comment: "ok", likes: [] },
  { rating: 5, date: "2026-10-01", comment: "", likes: ["lola", "alex"] },
  { rating: 5, date: "2026-10-02", comment: "top", photos: ["data:image/jpeg;base64,AA"], likes: ["lola"] },
  { rating: 1, date: "2026-10-04", comment: "", likes: [] }
];
const dates = (mode) => sortReviews(sample, mode).map((r) => r.date);
assert.deepEqual(dates("recent"), ["2026-10-04", "2026-10-03", "2026-10-02", "2026-10-01"]);
assert.deepEqual(dates("desc"), ["2026-10-02", "2026-10-01", "2026-10-03", "2026-10-04"]);
assert.deepEqual(dates("asc"), ["2026-10-04", "2026-10-03", "2026-10-02", "2026-10-01"]);
assert.deepEqual(dates("relevance"), ["2026-10-01", "2026-10-02", "2026-10-03", "2026-10-04"]);
assert.equal(sample[0].date, "2026-10-03", "le tri ne modifie pas la liste d'origine");

// likes et suppression
const review = { authorId: "yegor", likes: [] };
assert.match(toggleLike(review, "yegor"), /propre avis/);
assert.equal(toggleLike(review, "lola"), null);
assert.deepEqual(review.likes, ["lola"]);
assert.equal(toggleLike(review, "lola"), null);
assert.deepEqual(review.likes, []);
state = newState();
const mine = state.events.find((r) => r.authorId === "yegor");
assert.match(removeReview(state.events, mine, "lola"), /propres avis/);
assert.equal(removeReview(state.events, mine, "yegor"), null);
assert.equal(state.events.includes(mine), false);
// après suppression, l'auteur peut de nouveau donner son avis
assert.equal(addEventReview(state, past, { authorId: "yegor", rating: 3, comment: "" }, now), null);

console.log("Tous les tests passent.");
