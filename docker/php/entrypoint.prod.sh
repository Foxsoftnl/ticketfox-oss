#!/bin/sh
# TicketFox productie: caches opbouwen bij het starten (configuratie komt uit .env van de server).
set -e
cd /app
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app/public
if [ "${TF_SKIP_CACHE:-0}" != "1" ]; then
  php artisan config:cache >/dev/null
  php artisan view:cache >/dev/null
  php artisan event:cache >/dev/null
fi
exec "$@"
