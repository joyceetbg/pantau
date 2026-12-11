#!/usr/bin/env sh
# Update Pantau API di alwaysdata ke commit terbaru di GitHub (jalankan dari laptop).
#   sh scripts/deploy-alwaysdata.sh
# Server: ~/pantau (git clone), ~/www -> pantau/api/public, ~/pantau/api/.env (rahasia, hanya di server).
set -e
ssh -i "$HOME/.ssh/pantau_alwaysdata" joyce@ssh-joyce.alwaysdata.net '
  set -e
  cd ~/pantau && git pull --ff-only
  cd api
  composer install --no-dev --optimize-autoloader --no-interaction --no-progress
  php artisan down --retry=15 || true
  php artisan migrate --force
  php artisan config:cache && php artisan route:cache && php artisan view:cache
  php artisan up
  git log --oneline -1
'
curl -fsS -o /dev/null -w "Health check /up: %{http_code}\n" https://joyce.alwaysdata.net/up
