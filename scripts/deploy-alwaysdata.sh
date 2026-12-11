#!/usr/bin/env sh
# Deploy Pantau ke alwaysdata (shared hosting, gratis) dari laptop:
#   sh scripts/deploy-alwaysdata.sh
# 1. API: git pull + composer + migrate + cache di server (~/pantau, web root ~/www -> pantau/api/public)
# 2. Web: Nuxt dibangun sebagai SPA statis di laptop, lalu dikirim ke api/public (satu domain dengan API).
# Rahasia produksi hanya ada di server: ~/pantau/api/.env
set -e
cd "$(dirname "$0")/.."
SSH="ssh -i $HOME/.ssh/pantau_alwaysdata -o BatchMode=yes joyce@ssh-joyce.alwaysdata.net"

echo "==> Build frontend (SPA)"
(cd web && MSYS_NO_PATHCONV=1 NUXT_SSR=false NUXT_BUILD_DIR=.nuxt-spa NUXT_PUBLIC_API_BASE=/api npx nuxi generate >/dev/null)

echo "==> Update API di server"
$SSH '
  set -e
  cd ~/pantau && git pull --ff-only -q
  cd api
  composer install --no-dev --optimize-autoloader --no-interaction --no-progress -q
  php artisan migrate --force
  php artisan config:cache -q && php artisan route:cache -q && php artisan view:cache -q
  git log --oneline -1
'

echo "==> Kirim frontend"
tar -C web/.output/public -czf - _nuxt favicon.svg 200.html | $SSH '
  set -e
  cd ~/pantau/api/public
  rm -rf .spa-baru && mkdir .spa-baru && tar -xzf - -C .spa-baru
  rm -rf _nuxt && mv .spa-baru/_nuxt _nuxt
  mv .spa-baru/favicon.svg favicon.svg
  mv .spa-baru/200.html spa.html
  rm -rf .spa-baru
'

curl -fsS -o /dev/null -w "Cek /up: %{http_code}\n" https://joyce.alwaysdata.net/up
curl -fsS -o /dev/null -w "Cek /login: %{http_code}\n" https://joyce.alwaysdata.net/login
