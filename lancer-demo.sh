#!/usr/bin/env bash
# Lance la démo Go Pitchou! sur Ubuntu (PHP 8 + MariaDB).
#   ./lancer-demo.sh --installer   1re fois : crée la base (ATTENTION : efface go_pitchou_demo), puis lance le site
#   ./lancer-demo.sh               les fois suivantes : lance seulement le site
set -e
cd "$(dirname "$0")"

if [ "$1" = "--installer" ]; then
  echo "Création de la base go_pitchou_demo (tables + comptes de test)…"
  sudo mysql < database/go_pitchou_complet.sql
  sudo mysql < database/donnees_test.sql
  sudo mysql < database/demo_comptes.sql
  sudo mysql < database/demo_activites.sql
  sudo mysql < database/messagerie.sql
fi

# Mot de passe de la base : généré à chaque lancement, jamais écrit dans le code
export PITCHOU_DB_PASSWORD="$(php -r 'echo bin2hex(random_bytes(24));')"
printf "CREATE USER IF NOT EXISTS 'pitchou_app'@'localhost' IDENTIFIED BY '%s';\nALTER USER 'pitchou_app'@'localhost' IDENTIFIED BY '%s';\n" \
  "$PITCHOU_DB_PASSWORD" "$PITCHOU_DB_PASSWORD" | sudo mysql
sudo mysql < database/droits_pitchou_app.sql

echo
echo "Site prêt : http://localhost:8000"
echo "Comptes de test : yegor@example.fr, lola@example.fr, tristan@example.fr (mot de passe DemoPitchou2026!)"
echo "Ctrl+C pour arrêter."
echo
php -S localhost:8000
