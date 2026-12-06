// Mêmes événements que detail-evenement.js, avec en plus lat/lng (approximatifs), icon (pictogramme), category, organizerId (un des participants) et participants.
const EVENTS = [
  {
    id: "foot-entre-voisins",
    title: "Foot à 5 entre voisins",
    date: "2026-10-21",
    time: "19:30",
    address: "Terrain de quartier, 12 rue des Sports",
    city: "92390 Villeneuve-la-Garenne",
    lat: 48.936,
    lng: 2.327,
    color: "green",
    icon: "football",
    category: "Foot",
    organizerId: "lola",
    participants: ["yegor", "lola", "tristan", "alex"]
  },
  {
    id: "foot-en-marchant",
    title: "Initiation foot en marchant",
    date: "2026-10-22",
    time: "10:00",
    address: "Stade municipal, 8 allée du Stade",
    city: "92230 Gennevilliers",
    lat: 48.933,
    lng: 2.299,
    color: "lime",
    icon: "shoe",
    category: "Marche",
    organizerId: "omar",
    participants: ["lola", "omar", "sidoine"]
  },
  {
    id: "footing-du-dimanche",
    title: "Footing du dimanche matin",
    date: "2026-10-25",
    time: "09:00",
    address: "Parc des Chanteraines, 10 avenue du Parc",
    city: "92390 Villeneuve-la-Garenne",
    lat: 48.947,
    lng: 2.302,
    color: "sand",
    icon: "shoe",
    category: "Course",
    organizerId: "yegor",
    participants: ["yegor", "tristan", "omar"]
  },
  {
    id: "tournoi-foot",
    title: "Tournoi de foot 5 vs 5",
    date: "2026-10-31",
    time: "14:00",
    address: "Complexe sportif, 15 rue du Stade",
    city: "92600 Asnières-sur-Seine",
    lat: 48.914,
    lng: 2.287,
    color: "peach",
    icon: "football",
    category: "Foot",
    organizerId: "lola",
    participants: ["yegor", "lola", "alex", "sidoine"]
  },
  {
    id: "brunch-jeux",
    title: "Brunch et jeux de société",
    date: "2026-12-20",
    time: "11:00",
    address: "Café Le Pion, 4 place de la Mairie",
    city: "92700 Colombes",
    lat: 48.923,
    lng: 2.254,
    color: "lime",
    icon: "cutlery",
    category: "Brunch",
    organizerId: "tristan",
    participants: ["tristan", "omar", "sidoine"]
  }
];

function findEvent(id) {
  return EVENTS.find((event) => event.id === id);
}

function formatEventDate(event) {
  return new Intl.DateTimeFormat("fr-FR", { dateStyle: "long", timeZone: "UTC" })
    .format(new Date(event.date + "T00:00:00Z"));
}

if (typeof module !== "undefined") {
  module.exports = { EVENTS, findEvent, formatEventDate };
}
