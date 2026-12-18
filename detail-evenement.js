const activities = {
  "foot-entre-voisins": {
    title: "Foot à 5 entre voisins",
    organizer: "Collectif des voisins",
    date: "2026-10-21",
    time: "19:30",
    address: "Terrain de quartier, 12 rue des Sports",
    city: "92390 Villeneuve-la-Garenne",
    places: 0,
    color: "green",
    description: "On se retrouve pour un match amical à cinq contre cinq. Les équipes se forment sur place et tous les niveaux sont les bienvenus. Pensez à prendre des baskets et une gourde."
  },
  "foot-en-marchant": {
    title: "Initiation foot en marchant",
    organizer: "Club Marche et Ballon",
    date: "2026-10-22",
    time: "10:00",
    address: "Stade municipal, 8 allée du Stade",
    city: "92230 Gennevilliers",
    places: 10,
    color: "lime",
    description: "Découvrez le football en marchant lors d’une séance d’initiation. On commence par un échauffement, puis on apprend les règles avant de jouer un petit match. Aucune expérience du football n’est nécessaire."
  },
  "footing-du-dimanche": {
    title: "Footing du dimanche matin",
    organizer: "Les Coureurs des Chanteraines",
    date: "2026-10-25",
    time: "09:00",
    address: "Parc des Chanteraines, 10 avenue du Parc",
    city: "92390 Villeneuve-la-Garenne",
    places: 12,
    color: "sand",
    description: "Rendez-vous à l’entrée du parc pour une boucle de 5 km à un rythme tranquille. On adapte l’allure au groupe et on termine par quelques étirements."
  },
  "tournoi-foot": {
    title: "Tournoi de foot 5 vs 5",
    organizer: "Collectif Foot Asnières",
    date: "2026-10-31",
    time: "14:00",
    address: "Complexe sportif, 15 rue du Stade",
    city: "92600 Asnières-sur-Seine",
    places: 8,
    color: "peach",
    description: "Retrouvez-nous pour un après-midi de matchs courts à cinq contre cinq. Vous pouvez venir seul ou avec des amis. Les équipes et le déroulement du tournoi seront annoncés sur place à 14 h."
  }
};

const activityId = new URLSearchParams(location.search).get("id") ?? "foot-entre-voisins";
const activity = Object.hasOwn(activities, activityId) ? activities[activityId] : null;

if (activity) {
  showActivity(activity);
  setUpRating(activityId);
} else {
  document.getElementById("event-not-found").hidden = false;
  document.title = "Événement introuvable | Go Pitchou!";
}

function showActivity({ title, organizer, date, time, address, city, places, color, description }) {
  const dateLabel = new Intl.DateTimeFormat("fr-FR", {
    dateStyle: "long",
    timeZone: "UTC"
  }).format(new Date(date + "T00:00:00Z"));

  document.title = title + " | Go Pitchou!";
  document.getElementById("event-title").textContent = title;
  document.getElementById("event-organizer").textContent = organizer;
  document.getElementById("event-address").textContent = address;
  document.getElementById("event-city").textContent = city;
  document.getElementById("event-description").textContent = description;
  document.getElementById("event-places").textContent = places === 0 ? "0 (complet)" : places;
  document.getElementById("event-visual").classList.add("event-visual--" + color);

  const dateElement = document.getElementById("event-date");
  dateElement.dateTime = date;
  dateElement.textContent = dateLabel;

  const timeElement = document.getElementById("event-time");
  timeElement.dateTime = time;
  timeElement.textContent = time;

  document.getElementById("event-detail").hidden = false;
}

function setUpRating(id) {
  const storageKey = "go-pitchou:note:" + id;
  const form = document.getElementById("rating-form");
  const rating = form.elements.namedItem("event-rating");
  const confirmButton = form.querySelector('button[type="submit"]');
  const status = document.getElementById("rating-status");
  let confirmedRating = null;
  let isStored = false;

  try {
    const savedRating = localStorage.getItem(storageKey);
    if (/^[1-5]$/.test(savedRating)) {
      confirmedRating = savedRating;
      rating.value = savedRating;
      isStored = true;
    }
  } catch {
    // Some browsers restrict storage for locally opened files.
  }

  function showConfirmedRating() {
    status.textContent = isStored
      ? "Votre note de " + confirmedRating + " sur 5 est enregistrée."
      : "Votre note de " + confirmedRating + " sur 5 est confirmée pour cette visite.";
  }

  if (confirmedRating !== null) {
    showConfirmedRating();
  }

  form.addEventListener("change", () => {
    confirmButton.disabled = rating.value === confirmedRating;
    if (confirmButton.disabled) {
      showConfirmedRating();
    } else {
      status.textContent = "Confirmez votre note de " + rating.value + " sur 5.";
    }
  });

  form.addEventListener("submit", (event) => {
    event.preventDefault();
    const value = rating.value;
    if (!/^[1-5]$/.test(value) || value === confirmedRating) {
      return;
    }

    confirmedRating = value;
    confirmButton.disabled = true;
    try {
      localStorage.setItem(storageKey, value);
      isStored = true;
    } catch {
      isStored = false;
    }
    showConfirmedRating();
  });
}
