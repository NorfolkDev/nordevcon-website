#!/bin/sh
# Runs before serversideup's Laravel automations (50-*), so the database file
# exists on the persistent volume before migrations and the config cache.
set -e

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ -n "$DB_DATABASE" ]; then
    mkdir -p "$(dirname "$DB_DATABASE")" /var/www/html/storage/app/public /var/www/html/storage/app/private
    [ -f "$DB_DATABASE" ] || touch "$DB_DATABASE"
fi
