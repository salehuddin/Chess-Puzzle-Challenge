#!/bin/sh
set -e

mkdir -p /app/storage/app/private/livewire-tmp
mkdir -p /app/storage/app/private/puzzle-uploads
mkdir -p /app/storage/framework/cache/data
mkdir -p /app/storage/framework/sessions
mkdir -p /app/storage/framework/views
mkdir -p /app/storage/logs
mkdir -p /app/bootstrap/cache

# Create the log before the chown: post-deploy commands run as root and would
# otherwise create it first, leaving www-data unable to write to it.
touch /app/storage/logs/laravel.log

chown -R www-data:www-data /app/storage /app/bootstrap/cache

exec "$@"
