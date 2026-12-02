#!/usr/bin/env bash
# TicketFox installer (self-hosted)
#
#   curl -fsSL https://get.ticketfox.cloud | sudo bash
#
# Installs Docker when needed, asks for the domain and HTTPS, generates all keys, starts TicketFox and prints a
# one-time setup code. The rest (organisation, first administrator, language) happens in the browser.
#
# Options (environment variables):
#   TICKETFOX_DIR      install directory              (default /opt/ticketfox)
#   TICKETFOX_TAG      version to install             (default latest)
#   TICKETFOX_SOURCE   where compose.yaml/Caddyfile come from (default: the GitHub repository)
#   TICKETFOX_YES=1    no questions (use with TICKETFOX_HOST, TICKETFOX_HTTPS=auto|proxy, TICKETFOX_LANG=en|nl)
set -euo pipefail

DIR=${TICKETFOX_DIR:-/opt/ticketfox}
TAG=${TICKETFOX_TAG:-latest}
SOURCE=${TICKETFOX_SOURCE:-https://get.ticketfox.cloud}
TTY=/dev/tty
LANG_CHOICE=${TICKETFOX_LANG:-}

# ---------------------------------------------------------------- texts (English / Nederlands)

say() { # say <key> [args…]
  local key=$1; shift
  local en nl
  case $key in
    title)      en="TicketFox installer";                                   nl="TicketFox-installatie" ;;
    root)       en="Run this installer as root (sudo).";                   nl="Start de installatie als root (sudo)." ;;
    os)         en="Unsupported system. Install Docker yourself and run the installer again."; nl="Dit systeem wordt niet ondersteund. Installeer zelf Docker en start de installatie opnieuw." ;;
    docker_q)   en="Docker is not installed. Install it now? [Y/n] ";      nl="Docker is niet geïnstalleerd. Nu installeren? [J/n] " ;;
    docker_i)   en="Installing Docker…";                                    nl="Docker installeren…" ;;
    docker_ok)  en="Docker is available";                                   nl="Docker is aanwezig" ;;
    exists)     en="TicketFox is already installed in %s. Use the management page to update.";  nl="TicketFox staat al in %s. Bijwerken gaat via de beheerpagina." ;;
    host_q)     en="Address of your TicketFox (for example servicedesk.example.com): "; nl="Adres van je TicketFox (bijvoorbeeld servicedesk.voorbeeld.nl): " ;;
    host_bad)   en="Enter a domain name without https:// (for example servicedesk.example.com)."; nl="Vul een domeinnaam in zonder https:// (bijvoorbeeld servicedesk.voorbeeld.nl)." ;;
    https_q)    en="Web server and HTTPS:
  1) Install a web server with automatic HTTPS (recommended). Caddy requests and renews the certificate itself;
     ports 80 and 443 must be reachable and the domain must point to this server.
  2) I already have a reverse proxy (Nginx, Nginx Proxy Manager, Traefik, Cloudflare Tunnel…).
     TicketFox listens on port 8080; you get an example configuration.
  3) No domain yet: test on this network via http://<ip address>:8080 (without HTTPS, for testing only).
Choice [1]: "; nl="Webserver en HTTPS:
  1) Een webserver installeren met automatisch HTTPS (aanbevolen). Caddy vraagt het certificaat zelf aan en verlengt het;
     poort 80 en 443 moeten bereikbaar zijn en het domein moet naar deze server wijzen.
  2) Ik heb al een reverse proxy (Nginx, Nginx Proxy Manager, Traefik, Cloudflare Tunnel…).
     TicketFox luistert op poort 8080; je krijgt een voorbeeldconfiguratie.
  3) Nog geen domein: testen op dit netwerk via http://<ip-adres>:8080 (zonder HTTPS, alleen om te testen).
Keuze [1]: " ;;
    dns_warn)   en="Note: %s does not point to this server yet (%s). Let's Encrypt only works once it does; TicketFox retries automatically."; nl="Let op: %s wijst nog niet naar deze server (%s). Let's Encrypt werkt pas als dat zo is; TicketFox probeert het vanzelf opnieuw." ;;
    nginx)      en="Example for Nginx (also saved in %s/nginx-example.conf):"; nl="Voorbeeld voor Nginx (ook opgeslagen in %s/nginx-example.conf):" ;;
    testmode)   en="Test installation without HTTPS. For real use, install again with a domain name."; nl="Testinstallatie zonder HTTPS. Voor echt gebruik installeer je opnieuw met een domeinnaam." ;;
    download)   en="Downloading configuration…";                            nl="Configuratie ophalen…" ;;
    keys)       en="Generating keys…";                                      nl="Sleutels aanmaken…" ;;
    pull)       en="Downloading TicketFox (this can take a few minutes)…";  nl="TicketFox downloaden (dit kan een paar minuten duren)…" ;;
    start)      en="Starting…";                                             nl="Starten…" ;;
    db)         en="Preparing the database…";                               nl="Database klaarzetten…" ;;
    wait_fail)  en="TicketFox did not start. See: cd %s && docker compose logs app"; nl="TicketFox startte niet. Kijk met: cd %s && docker compose logs app" ;;
    done)       en="TicketFox is installed.";                               nl="TicketFox is geïnstalleerd." ;;
    open)       en="Open %s in your browser to finish the setup.";         nl="Open %s in je browser om de installatie af te ronden." ;;
    code)       en="Setup code (you need it once, in the browser):";        nl="Setupcode (heb je één keer nodig, in de browser):" ;;
    proxy)      en="Point your proxy to http://<this server>:8080 and pass the Host header and X-Forwarded-Proto."; nl="Laat je proxy doorsturen naar http://<deze server>:8080 en geef de Host-header en X-Forwarded-Proto door." ;;
    files)      en="Files: %s (configuration in .env, data in storage/ and pgsql/, backups in storage/backups)."; nl="Bestanden: %s (instellingen in .env, gegevens in storage/ en pgsql/, back-ups in storage/backups)." ;;
    addresses)  en="Addresses:";                                            nl="Adressen:" ;;
    a_prod)     en="TicketFox";                                             nl="TicketFox" ;;
    a_acc)      en="Acceptance (create it on the management page)";         nl="Acceptatie (aanmaken op de beheerpagina)" ;;
    a_mgr)      en="Management page";                                       nl="Beheerpagina" ;;
    mgr_pw)     en="Password of the management page:";                      nl="Wachtwoord van de beheerpagina:" ;;
    bk_pw)      en="Backup password (needed to restore a backup elsewhere; also in .env):"; nl="Back-upwachtwoord (nodig om een back-up elders terug te zetten; staat ook in .env):" ;;
    keep)       en="Store these passwords somewhere safe now.";             nl="Bewaar deze wachtwoorden nu op een veilige plek." ;;
  esac
  if [ "$LANG_CHOICE" = nl ]; then printf -- "$nl" "$@"; else printf -- "$en" "$@"; fi
}
line()  { say "$@"; printf '\n'; }
ok()    { printf '  \033[32m✓\033[0m '; line "$@"; }
ask()   { local answer; say "$@" >"$TTY"; read -r answer <"$TTY" || true; printf '%s' "$answer"; }
fail()  { printf '\033[31m'; line "$@"; printf '\033[0m'; exit 1; }
rand()  { openssl rand -hex "${1:-24}"; }

# ---------------------------------------------------------------- language

if [ -z "$LANG_CHOICE" ]; then
  if [ -n "${TICKETFOX_YES:-}" ]; then LANG_CHOICE=en; else
    printf 'Language / Taal: 1) English  2) Nederlands [1]: ' >"$TTY"
    read -r l <"$TTY" || true
    case $l in 2|nl|NL) LANG_CHOICE=nl ;; *) LANG_CHOICE=en ;; esac
  fi
fi

printf '\n\033[1m'; line title; printf '\033[0m\n'
[ "$(id -u)" -eq 0 ] || fail root
[ -f "$DIR/.env" ] && fail exists "$DIR"

# ---------------------------------------------------------------- Docker

if ! command -v docker >/dev/null 2>&1; then
  . /etc/os-release 2>/dev/null || true
  case "${ID:-}${ID_LIKE:-}" in *debian*|*ubuntu*) ;; *) fail os ;; esac
  if [ -z "${TICKETFOX_YES:-}" ]; then
    a=$(ask docker_q); case $a in n|N|nee|no) fail os ;; esac
  fi
  line docker_i
  curl -fsSL https://get.docker.com | sh >/dev/null
fi
docker compose version >/dev/null 2>&1 || fail os
ok docker_ok

# ---------------------------------------------------------------- questions

HTTPS=${TICKETFOX_HTTPS:-}
if [ -z "$HTTPS" ]; then
  if [ -n "${TICKETFOX_YES:-}" ]; then HTTPS=auto; else
    c=$(ask https_q); case $c in 2) HTTPS=proxy ;; 3) HTTPS=none ;; *) HTTPS=auto ;; esac
  fi
fi

IP=$(hostname -I 2>/dev/null | awk '{print $1}')
HOST=${TICKETFOX_HOST:-}
[ "$HTTPS" = none ] && HOST=${HOST:-$IP}
while [ -z "$HOST" ]; do
  HOST=$(ask host_q | tr 'A-Z' 'a-z' | sed 's#^https\?://##; s#/.*$##')
  if ! printf '%s' "$HOST" | grep -Eq '^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$'; then
    line host_bad; HOST=
  fi
done

# Automatisch HTTPS: wijst het domein al naar deze server?
if [ "$HTTPS" = auto ] && command -v getent >/dev/null; then
  RESOLVED=$(getent ahostsv4 "$HOST" | awk 'NR==1 {print $1}')
  PUBLIC=$(curl -fsS -4 --max-time 5 https://api.ipify.org 2>/dev/null || true)
  if [ -z "$RESOLVED" ] || { [ -n "$PUBLIC" ] && [ "$RESOLVED" != "$PUBLIC" ] && [ "$RESOLVED" != "$IP" ]; }; then
    line dns_warn "$HOST" "${RESOLVED:-?}"
  fi
fi

# ---------------------------------------------------------------- files

mkdir -p "$DIR" && cd "$DIR"
line download
curl -fsSL "$SOURCE/compose.yaml" -o compose.yaml
curl -fsSL "$SOURCE/Caddyfile" -o Caddyfile
curl -fsSL "$SOURCE/updater.sh" -o updater.sh
mkdir -p storage pgsql redis caddy/data caddy/config
# De app draait in de container als www-data (uid 33)
chown -R 33:33 storage

line keys
SETUP_CODE=$(openssl rand -hex 4 | tr 'a-f' 'A-F' | sed 's/\(....\)/\1-/; s/-$//')
MANAGER_PASSWORD=$(openssl rand -base64 18 | tr -d '/+=' | cut -c1-20)
BACKUP_PASSWORD=$(openssl rand -base64 24 | tr -d '/+=' | cut -c1-28)
case $HTTPS in
  auto)  URL="https://$HOST"; ACC_URL="https://$HOST:8443"; MGR_URL="https://$HOST:9443" ;;
  proxy) URL="https://$HOST"; ACC_URL="http://$IP:8081";    MGR_URL="http://$IP:9090" ;;
  *)     URL="http://$HOST:8080"; ACC_URL="http://$HOST:8081"; MGR_URL="http://$HOST:9090" ;;
esac
umask 077
cat > .env <<ENV
# TicketFox — eigen installatie. Gemaakt door de installer op $(date -u +%Y-%m-%d).
APP_NAME=TicketFox
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:$(openssl rand -base64 32)
APP_URL=$URL
APP_LOCALE=$LANG_CHOICE
APP_FALLBACK_LOCALE=en
APP_TIMEZONE=${TZ:-Europe/Amsterdam}

# Eén organisatie op dit adres (geen subdomeinen)
TICKETFOX_SINGLE=true
TICKETFOX_HOST=$HOST
TICKETFOX_DOMAIN=$HOST
TICKETFOX_TAG=$TAG
# Eenmalige code voor de installatiewizard in de browser
TICKETFOX_SETUP_CODE=$SETUP_CODE
# Achter Caddy of een eigen proxy: het bezoekers-IP komt uit X-Forwarded-For
TRUSTED_PROXIES=*
TICKETFOX_HTTPS=$HTTPS
TICKETFOX_HTTP_BIND=$([ "$HTTPS" = auto ] && echo 127.0.0.1 || echo 0.0.0.0)
# Poorten in de container: 8080 productie, 8081 acceptatie, 9090 beheerpagina
TICKETFOX_ACCEPTANCE_URL=$ACC_URL
TICKETFOX_MANAGER_URL=$MGR_URL
TICKETFOX_MANAGER_PASSWORD=$MANAGER_PASSWORD
TICKETFOX_BACKUP_PASSWORD=$BACKUP_PASSWORD
TICKETFOX_BACKUP_KEEP_DAYS=14

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_HOST=pgsql
DB_PORT=5432
DB_DATABASE=ticketfox_central
DB_USERNAME=ticketfox
DB_PASSWORD=$(rand)
TENANT_DB_PREFIX=tf_tenant_

SESSION_DRIVER=redis
SESSION_LIFETIME=480
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=$([ "$HTTPS" = none ] && echo false || echo true)
QUEUE_CONNECTION=redis
CACHE_STORE=redis
REDIS_CLIENT=phpredis
REDIS_HOST=redis
REDIS_PORT=6379

BROADCAST_CONNECTION=reverb
REVERB_APP_ID=ticketfox
REVERB_APP_KEY=$(rand 10)
REVERB_APP_SECRET=$(rand)
REVERB_HOST=reverb
REVERB_PORT=8080
REVERB_SCHEME=http
REVERB_SERVER_HOST=0.0.0.0
REVERB_SERVER_PORT=8080

MAIL_MAILER=log
ENV
umask 022

# ---------------------------------------------------------------- start

PROFILE=$([ "$HTTPS" = auto ] && echo "--profile https" || echo "")
line pull
docker compose $PROFILE pull -q
line start
docker compose $PROFILE up -d >/dev/null

for i in $(seq 1 60); do
  if docker compose exec -T app php -r 'exit(@file_get_contents("http://127.0.0.1:8080/up") === false ? 1 : 0);' 2>/dev/null; then break; fi
  [ "$i" -eq 60 ] && fail wait_fail "$DIR"
  sleep 3
done

line db
docker compose exec -T app php artisan migrate --force >/dev/null

# ---------------------------------------------------------------- done

printf '\n\033[1;32m'; line done; printf '\033[0m\n'
line open "$URL/setup"
[ "$HTTPS" = none ] && line testmode
if [ "$HTTPS" = proxy ]; then
  cat > nginx-example.conf <<NGINX
# TicketFox achter Nginx (pas het certificaat aan). Live updates gaan via dezelfde poort (websockets).
server {
    listen 443 ssl http2;
    server_name $HOST;
    # ssl_certificate     /etc/letsencrypt/live/$HOST/fullchain.pem;
    # ssl_certificate_key /etc/letsencrypt/live/$HOST/privkey.pem;
    client_max_body_size 50m;

    location / {
        proxy_pass http://$IP:8080;
        proxy_http_version 1.1;
        proxy_set_header Host \$host;
        proxy_set_header X-Real-IP \$remote_addr;
        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto \$scheme;
        proxy_set_header Upgrade \$http_upgrade;
        proxy_set_header Connection "upgrade";
        proxy_read_timeout 300s;
    }
}
NGINX
  printf '\n'; line nginx "$DIR"; printf '\n'; sed 's/^/    /' nginx-example.conf; printf '\n'
  line proxy
fi
printf '\n'; line code; printf '\n    \033[1m%s\033[0m\n\n' "$SETUP_CODE"
line addresses
printf '    %-46s %s\n' "$(say a_prod)" "$URL" "$(say a_acc)" "$ACC_URL" "$(say a_mgr)" "$MGR_URL"
printf '\n'; line mgr_pw; printf '    \033[1m%s\033[0m\n' "$MANAGER_PASSWORD"
line bk_pw; printf '    \033[1m%s\033[0m\n\n' "$BACKUP_PASSWORD"
line keep
line files "$DIR"
