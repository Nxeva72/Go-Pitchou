#!/usr/bin/env bash
# Installation et lancement de Go Pitchou! sous Linux (Ubuntu : PHP + MariaDB).
# Utilisation : ./installer-linux.sh (première fois), puis ./lancer-linux.sh.
# Prérequis (une seule fois) : sudo apt install php-cli php-mysql php-gd mariadb-server

cd "$(dirname "$0")/.." || exit 1

NOM_BASE="go_pitchou_demo"
COMPTE_APPLICATION="pitchou_app"
MOT_DE_PASSE_APPLICATION="pitchou_local"   # mot de passe local de test, jamais utilisé en ligne
PORT_DEPART=8000
SEULEMENT_LANCER=0
[ "$1" = "--lancer" ] && SEULEMENT_LANCER=1

arreter() {
    echo
    echo "ERREUR : $1" >&2
    exit 1
}

command -v php >/dev/null || arreter "PHP est introuvable. Lance : sudo apt install php-cli php-mysql php-gd"

# Premier port libre à partir de 8000.
port=$PORT_DEPART
while ss -ltn 2>/dev/null | grep -q ":$port "; do port=$((port + 1)); done

if [ "$SEULEMENT_LANCER" -eq 0 ]; then
    command -v mysql >/dev/null || arreter "MariaDB est introuvable. Lance : sudo apt install mariadb-server"
    php -m | grep -qi pdo_mysql || arreter "L'extension PHP pdo_mysql manque. Lance : sudo apt install php-mysql"
    php -m | grep -qi '^gd$' || echo "Attention : l'extension php-gd manque, les photos des avis ne marcheront pas (sudo apt install php-gd)."

    # Sous Ubuntu, root se connecte à MariaDB avec sudo (sans mot de passe MariaDB).
    if [ "$(id -u)" -eq 0 ]; then sql=(mysql --default-character-set=utf8mb4); else sql=(sudo mysql --default-character-set=utf8mb4); fi

    if ! "${sql[@]}" -e 'SELECT 1' >/dev/null 2>&1; then
        echo "MariaDB ne répond pas, essai de démarrage..."
        sudo systemctl start mariadb 2>/dev/null || sudo systemctl start mysql 2>/dev/null
        sleep 3
        "${sql[@]}" -e 'SELECT 1' >/dev/null 2>&1 || arreter "MariaDB ne répond pas. Vérifie avec : sudo systemctl status mariadb"
    fi

    # La base existe déjà : on prévient avant de l'effacer.
    existe=$("${sql[@]}" -N -e "SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='$NOM_BASE'")
    if [ "$existe" = "1" ]; then
        read -r -p "La base '$NOM_BASE' existe déjà et va être EFFACÉE puis recréée. Continuer ? (o/N) " reponse
        case "$reponse" in [oOyY]*) ;; *) echo "Annulé, rien n'a été modifié."; exit 0 ;; esac
    fi

    for fichier in database/go_pitchou_complet.sql database/donnees_test.sql; do
        echo "Chargement de $fichier ..."
        "${sql[@]}" < "$fichier" || arreter "Le fichier $fichier a échoué (voir le message ci-dessus)."
    done

    echo "Création du compte $COMPTE_APPLICATION ..."
    "${sql[@]}" -e "CREATE USER IF NOT EXISTS '$COMPTE_APPLICATION'@'localhost' IDENTIFIED BY '$MOT_DE_PASSE_APPLICATION'; ALTER USER '$COMPTE_APPLICATION'@'localhost' IDENTIFIED BY '$MOT_DE_PASSE_APPLICATION';" \
        || arreter "Création du compte $COMPTE_APPLICATION impossible (voir le message ci-dessus)."
    "${sql[@]}" < database/droits_pitchou_app.sql || arreter "Attribution des droits impossible (voir le message ci-dessus)."
fi

export PITCHOU_DB_PASSWORD="$MOT_DE_PASSE_APPLICATION"

if [ "$SEULEMENT_LANCER" -eq 0 ] && [ -f tests/tester.php ]; then
    echo "Vérifications ..."
    php tests/tester.php || echo "Certaines vérifications ont échoué (voir ci-dessus). Le site est lancé quand même."
fi

adresse="http://127.0.0.1:$port"
echo
echo "Site disponible sur $adresse (Ctrl+C pour l'arrêter)"
( sleep 2; xdg-open "$adresse" >/dev/null 2>&1 ) &
exec php -S "127.0.0.1:$port"
