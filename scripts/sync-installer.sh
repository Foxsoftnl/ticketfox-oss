#!/usr/bin/env bash
# Installatiebestanden (deploy/selfhosted) naar de docs-site kopiëren, die ze serveert op get.ticketfox.cloud:
#   https://get.ticketfox.cloud            → install.sh
#   https://get.ticketfox.cloud/<bestand>  → compose.yaml, Caddyfile, updater.sh
# Draai na elke wijziging in deploy/selfhosted en commit het resultaat mee.
set -euo pipefail
ROOT=$(cd "$(dirname "$0")/.." && pwd)
mkdir -p "$ROOT/documentatie/public/get"
cp "$ROOT"/deploy/selfhosted/{install.sh,compose.yaml,Caddyfile,updater.sh} "$ROOT/documentatie/public/get/"
echo "Bijgewerkt: documentatie/public/get"
