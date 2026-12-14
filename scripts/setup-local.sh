#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

if [[ ! -f .env ]]; then
  umask 077
  admin_password="$(openssl rand -hex 16)"
  db_password="$(openssl rand -hex 16)"
  root_password="$(openssl rand -hex 16)"
  sed \
    -e "s/change-me-admin/$admin_password/" \
    -e "s/change-me-db/$db_password/" \
    -e "s/change-me-root/$root_password/" \
    .env.example > .env
  echo 'Создан Project/.env со случайными локальными паролями.'
fi

docker compose config --quiet
docker compose up -d --build --wait --wait-timeout 180
docker compose run --rm --no-deps --entrypoint sh wpcli /opt/bootstrap.sh

echo 'Готово. Адрес сайта — WP_URL, доступ администратора — WP_ADMIN_USER / WP_ADMIN_PASSWORD в Project/.env.'
