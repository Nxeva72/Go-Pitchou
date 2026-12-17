const fil = document.querySelector('#fil'); // zone des messages
if (fil) { // seulement si un groupe est ouvert
  fil.scrollTop = fil.scrollHeight; // montre le dernier message
  setInterval(async () => { // répète l'action
    if (document.hidden || fil.querySelector('details[open]')) return; // pause si onglet caché ou modification en cours
    const reponse = await fetch(location.href); // recharge la page en arrière-plan
    const page = new DOMParser().parseFromString(await reponse.text(), 'text/html'); // lit le HTML reçu
    const nouveau = page.querySelector('#fil'); // récupère les messages
    if (!nouveau || nouveau.innerHTML === fil.innerHTML) return; // rien de neuf
    const enBas = fil.scrollHeight - fil.scrollTop - fil.clientHeight < 50; // étais-je en bas ?
    fil.innerHTML = nouveau.innerHTML; // remplace les messages
    if (enBas) fil.scrollTop = fil.scrollHeight; // reste en bas
  }, 5000); // toutes les 5 secondes
} // fin
