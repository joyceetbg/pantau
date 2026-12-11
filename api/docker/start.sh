#!/bin/sh
# Dijalankan setiap container start (deploy maupun bangun dari tidur).
set -e

php artisan config:cache
php artisan route:cache
php artisan migrate --force
php artisan db:seed --force   # aman diulang: dilewati jika akun demo sudah ada

exec frankenphp php-server --root public/ --listen ":${PORT}"
