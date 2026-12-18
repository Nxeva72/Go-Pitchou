#!/usr/bin/env bash
# Relance simplement le site (la base doit déjà être installée).
exec "$(dirname "$0")/scripts/installer.sh" --lancer
