#!/bin/sh
# TicketFox update-hulpje (eigen installatie). Draait als aparte container met toegang tot Docker en /opt/ticketfox.
# De beheerpagina zet een opdracht klaar in storage/manager/requests/update.json; dit script voert hem uit:
# nieuwe versie ophalen, herstarten en de database bijwerken. Voortgang en log in storage/manager/status/update.json.
# Elke minuut ook de status van de containers (storage/manager/status/containers.json), als teken van leven.
#
# Alleen deze ene opdracht; de versie mag alleen letters, cijfers, punten en streepjes bevatten.
set -u
DIR=${TICKETFOX_DIR:-/opt/ticketfox}
cd "$DIR" || exit 1
REQ=storage/manager/requests/update.json
STATUS=storage/manager/status/update.json
CONTAINERS=storage/manager/status/containers.json
mkdir -p storage/manager/requests storage/manager/status

profile() { grep -q '^TICKETFOX_HTTPS=auto' .env && echo "--profile https" || echo ""; }

json_escape() { sed 's/\\/\\\\/g; s/"/\\"/g' | awk '{printf "%s\\n", $0}'; }

write_status() { # status tag log
  printf '{"status":"%s","tag":"%s","updated_at":"%s","log":"%s"}\n' "$1" "$2" "$(date -u +%Y-%m-%dT%H:%M:%SZ)" "$(printf '%s' "$3" | json_escape)" > "$STATUS.tmp" && mv "$STATUS.tmp" "$STATUS"
  chown 33:33 "$STATUS" 2>/dev/null || true
}

containers() {
  LIST=$(docker compose $(profile) ps --format '{{.Service}}|{{.State}}|{{.Status}}' 2>/dev/null | awk -F'|' 'BEGIN{printf "["} NR>1{printf ","} {printf "{\"service\":\"%s\",\"state\":\"%s\",\"status\":\"%s\"}", $1, $2, $3} END{printf "]"}')
  printf '{"at":"%s","containers":%s}\n' "$(date -u +%Y-%m-%dT%H:%M:%SZ)" "${LIST:-[]}" > "$CONTAINERS.tmp" && mv "$CONTAINERS.tmp" "$CONTAINERS"
  chown 33:33 "$CONTAINERS" 2>/dev/null || true
}

update() { # tag
  TAG=$1
  case "$TAG" in *[!A-Za-z0-9._-]*|'') write_status failed "$TAG" "Invalid version"; return ;; esac
  LOG=""
  run() { OUT=$("$@" 2>&1); RC=$?; LOG="$LOG
\$ $*
$OUT"; write_status running "$TAG" "$LOG"; return $RC; }
  write_status running "$TAG" "Starting update to $TAG"
  sed -i "s/^TICKETFOX_TAG=.*/TICKETFOX_TAG=$TAG/" .env
  if run docker compose $(profile) pull -q \
    && run docker compose $(profile) up -d \
    && run docker compose exec -T app php artisan migrate --force \
    && run docker compose exec -T app php artisan tenants:migrate --force; then
    write_status done "$TAG" "$LOG"
  else
    write_status failed "$TAG" "$LOG"
  fi
}

TICK=0
while true; do
  if [ -f "$REQ" ]; then
    TAG=$(sed -n 's/.*"tag" *: *"\([^"]*\)".*/\1/p' "$REQ")
    rm -f "$REQ"
    update "$TAG"
  fi
  if [ $((TICK % 12)) -eq 0 ]; then containers; fi
  TICK=$((TICK + 1))
  sleep 5
done
