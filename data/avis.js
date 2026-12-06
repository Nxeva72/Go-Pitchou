const MEMBERS = [
  { id: "yegor", name: "Yegor" },
  { id: "lola", name: "Lola" },
  { id: "tristan", name: "Tristan" },
  { id: "alex", name: "Alex" },
  { id: "omar", name: "Omar" },
  { id: "sidoine", name: "Sidoine" }
];

// Avis déjà présents au premier affichage.
const SEED_REVIEWS = {
  events: [
    { eventId: "foot-entre-voisins", authorId: "yegor", rating: 5, comment: "Super ambiance, on remet ça !", likes: ["lola", "tristan", "alex"], date: "2026-10-22T08:00:00.000Z" },
    { eventId: "foot-entre-voisins", authorId: "lola", rating: 4, comment: "Bon match, le terrain était un peu petit.", likes: ["yegor"], date: "2026-10-22T09:30:00.000Z" },
    { eventId: "footing-du-dimanche", authorId: "tristan", rating: 5, comment: "Un rythme tranquille, parfait pour débuter.", date: "2026-10-25T12:00:00.000Z" },
    { eventId: "tournoi-foot", authorId: "alex", rating: 3, comment: "Bien organisé mais trop d’attente entre les matchs.", date: "2026-11-01T10:00:00.000Z" }
  ],
  members: [
    { eventId: "foot-entre-voisins", authorId: "lola", targetId: "yegor", rating: 5, comment: "Très bon coéquipier.", date: "2026-10-22T09:35:00.000Z" },
    { eventId: "tournoi-foot", authorId: "yegor", targetId: "alex", rating: 4, comment: "", date: "2026-11-01T11:00:00.000Z" }
  ]
};

function findMember(id) {
  return MEMBERS.find((member) => member.id === id);
}

if (typeof module !== "undefined") {
  module.exports = { MEMBERS, SEED_REVIEWS, findMember };
}
