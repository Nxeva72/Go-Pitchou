const recherche = document.querySelector(".accueil-recherche");
const titreCatalogue = document.querySelector("#titre-catalogue");
const activites = [...document.querySelectorAll("[data-activite]")];
const bilan = document.querySelector(".accueil-resultat");

function normaliser(texte) {
    return texte.trim().toLocaleLowerCase("fr").normalize("NFD").replace(/\p{Diacritic}/gu, "");
}

function afficherActivites(activite = "", lieu = "", afficherTout = false) {
    const motCle = normaliser(activite);
    const ville = normaliser(lieu);
    const filtreActif = Boolean(motCle || ville);
    let visibles = 0;

    for (const carte of activites) {
        const titre = carte.querySelector("h3").textContent;
        const description = normaliser(titre + " " + carte.dataset.activite);
        const localisation = normaliser(carte.dataset.lieu);
        const correspond = description.includes(motCle) && localisation.includes(ville);

        carte.hidden = !correspond || (!filtreActif && !afficherTout && carte.hasAttribute("data-supplement"));
        visibles += Number(!carte.hidden);
    }

    bilan.hidden = !filtreActif && !afficherTout;
    bilan.textContent = visibles === 0
        ? "Aucune activité ne correspond à cette recherche."
        : visibles + (visibles === 1 ? " activité affichée" : " activités affichées");
}

recherche.addEventListener("submit", (event) => {
    event.preventDefault();
    const champs = new FormData(recherche);
    afficherActivites(champs.get("activite"), champs.get("lieu"), true);
    titreCatalogue.focus({preventScroll: true});
    titreCatalogue.scrollIntoView({block: "start"});
});

for (const lien of document.querySelectorAll("[data-catalogue]")) {
    lien.addEventListener("click", () => {
        recherche.reset();
        afficherActivites("", "", true);
    });
}

const parametres = new URLSearchParams(location.search);
const activiteInitiale = parametres.get("activite") ?? "";
const lieuInitial = parametres.get("lieu") ?? "";

recherche.elements.namedItem("activite").value = activiteInitiale;
recherche.elements.namedItem("lieu").value = lieuInitial;
afficherActivites(activiteInitiale, lieuInitial, location.hash === "#catalogue");
