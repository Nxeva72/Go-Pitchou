-- Droits du compte « pitchou_app » sur la base complète (le compte est créé avant, voir README.md).
-- Lancer avec : sudo mysql < database/droits_pitchou_app.sql
-- L'application lit et écrit les données mais ne crée ni ne supprime jamais de table.

GRANT SELECT, INSERT, UPDATE, DELETE ON go_pitchou_demo.* TO 'pitchou_app'@'localhost';
FLUSH PRIVILEGES;
