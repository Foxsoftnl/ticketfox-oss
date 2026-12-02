#!/usr/bin/env bash
# Meekijken vanaf een andere pc in hetzelfde netwerk.
# Zoekt je huidige IP, zet TICKETFOX_LAN_DOMAIN in .env, herstart de app en start Vite op het netwerk.
# Gebruik:  ./scripts/meekijken.sh        (stoppen: Ctrl+C, daarna gewoon weer `npm run dev`)
set -euo pipefail
cd "$(dirname "$0")/.."

IFACE=$(route -n get default 2>/dev/null | awk '/interface:/{print $2}')
IP=$(ipconfig getifaddr "${IFACE:-en0}")
[ -z "$IP" ] && { echo "Geen IP-adres gevonden."; exit 1; }
DOMAIN="${IP//./-}.nip.io"

if grep -q '^TICKETFOX_LAN_DOMAIN=' .env; then
  sed -i '' "s/^TICKETFOX_LAN_DOMAIN=.*/TICKETFOX_LAN_DOMAIN=${DOMAIN}/" .env
else
  printf '\nTICKETFOX_LAN_DOMAIN=%s\n' "$DOMAIN" >> .env
fi
docker compose up -d app >/dev/null
docker compose exec -T app php artisan config:clear >/dev/null

echo ""
echo "  Laat je collega openen:  http://foxsoft.${DOMAIN}:8095"
echo "  (andere omgeving: vervang 'foxsoft' door de naam van de omgeving)"
echo ""
TF_LAN_IP="$IP" npm run dev
