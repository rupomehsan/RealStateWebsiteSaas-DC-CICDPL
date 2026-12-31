#!/bin/sh
# Runs every migration, module folders included. Inside the app container:
#   docker compose --env-file .env.docker -f infrastructure/docker/docker-compose.yml \
#     run --rm -T app sh -s < infrastructure/scripts/migrate-all.sh
set -e
php artisan migrate --force
for p in 'Modules/Management/*/*/Database/Migrations' 'Modules/Management/*/*/*/Database/Migrations' \
         'Modules/Management/*/Migrations' 'Modules/Management/*/*/Migrations' 'Modules/Management/*/*/*/Migrations'; do
  php artisan migrate --force --path="$p"
done
