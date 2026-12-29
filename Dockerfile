FROM php:8.5.12-fpm-trixie AS base

RUN apt-get update && apt-get install -y --no-install-recommends \
    nginx supervisor \
    curl wget git unzip \
    libpng-dev libjpeg-dev libfreetype6-dev libwebp-dev \
    libzip-dev libonig-dev libxml2-dev libicu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j2 \
        pdo_mysql bcmath gd zip intl pcntl \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN printf '%s\n' \
    '[supervisord]' \
    'nodaemon=true' \
    'logfile=/dev/stdout' \
    'logfile_maxbytes=0' \
    'pidfile=/var/run/supervisord.pid' \
    '' \
    '[program:php-fpm]' \
    'command=php-fpm -F' \
    'stdout_logfile=/dev/stdout' \
    'stdout_logfile_maxbytes=0' \
    'stderr_logfile=/dev/stderr' \
    'stderr_logfile_maxbytes=0' \
    '' \
    '[program:nginx]' \
    'command=nginx -g "daemon off;"' \
    'stdout_logfile=/dev/stdout' \
    'stdout_logfile_maxbytes=0' \
    'stderr_logfile=/dev/stderr' \
    'stderr_logfile_maxbytes=0' \
    > /etc/supervisor/conf.d/supervisord.conf

RUN printf '%s\n' \
    'server {' \
    '    listen 80 default_server;' \
    '    root /app/public;' \
    '    index index.php;' \
    '    client_max_body_size 30M;' \
    '    server_tokens off;' \
    'add_header X-Content-Type-Options nosniff always;' \
    'add_header X-Frame-Options SAMEORIGIN always;' \
    'add_header Referrer-Policy strict-origin-when-cross-origin always;' \
    '' \
    '    location / {' \
    '        try_files $uri $uri/ /index.php?$query_string;' \
    '    }' \
    '' \
    '    location ~ \.php$ {' \
    '        fastcgi_pass 127.0.0.1:9000;' \
    '        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;' \
    '        include fastcgi_params;' \
    '        fastcgi_param HTTP_X_FORWARDED_FOR $http_x_forwarded_for;' \
    '        fastcgi_param HTTP_X_FORWARDED_HOST $http_x_forwarded_host;' \
    '        fastcgi_param HTTP_X_FORWARDED_PORT $http_x_forwarded_port;' \
    '        fastcgi_param HTTP_X_FORWARDED_PROTO $http_x_forwarded_proto;' \
    '        fastcgi_param HTTP_X_FORWARDED_SSL $http_x_forwarded_ssl;' \
    '    }' \
    '' \
    '    location ~ /\.(?!well-known).* {' \
    '        deny all;' \
    '    }' \
    '}' \
    > /etc/nginx/sites-available/default \
    && rm -f /etc/nginx/sites-enabled/default \
    && ln -s /etc/nginx/sites-available/default /etc/nginx/sites-enabled/default

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini

FROM base AS build

COPY --from=node:22 /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22 /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm && \
    ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-scripts --no-autoloader

COPY . .
RUN npm ci && npm run build
RUN composer dump-autoload --optimize --no-dev --no-scripts \
    && php artisan package:discover --ansi

# ──────────────────────────────────────────────────────────────────────
# Dev image — same base/PHP/extensions/php.ini as production, plus Node
# and a Vite dev server + queue worker running under supervisord.
# Source is bind-mounted via docker-compose (no code baked in here).
# Only built when docker-compose targets `dev` explicitly.
# ──────────────────────────────────────────────────────────────────────
FROM base AS dev

COPY --from=node:22 /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22 /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm && \
    ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

RUN printf '\n%s\n' \
    '[program:vite]' \
    'command=npm run dev -- --host 0.0.0.0' \
    'directory=/app' \
    'stdout_logfile=/dev/stdout' \
    'stdout_logfile_maxbytes=0' \
    'stderr_logfile=/dev/stderr' \
    'stderr_logfile_maxbytes=0' \
    'autorestart=true' \
    'priority=20' \
    '' \
    '[program:queue]' \
    'command=php artisan queue:work --tries=3 --timeout=90' \
    'directory=/app' \
    'stdout_logfile=/dev/stdout' \
    'stdout_logfile_maxbytes=0' \
    'stderr_logfile=/dev/stderr' \
    'stderr_logfile_maxbytes=0' \
    'autorestart=true' \
    'priority=30' \
    '' \
    '[program:scheduler]' \
    'command=php artisan schedule:work' \
    'directory=/app' \
    'stdout_logfile=/dev/stdout' \
    'stdout_logfile_maxbytes=0' \
    'stderr_logfile=/dev/stderr' \
    'stderr_logfile_maxbytes=0' \
    'autorestart=true' \
    'priority=40' \
    >> /etc/supervisor/conf.d/supervisord.conf

WORKDIR /app

COPY docker/entrypoint-dev.sh /usr/local/bin/entrypoint-dev.sh
RUN chmod +x /usr/local/bin/entrypoint-dev.sh

EXPOSE 80 5173
ENTRYPOINT ["/usr/local/bin/entrypoint-dev.sh"]
CMD ["supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]

# ──────────────────────────────────────────────────────────────────────
# Production image — the FINAL stage so it is the default build target
# when `docker build` runs without --target (e.g. on Coolify).
# ──────────────────────────────────────────────────────────────────────
FROM base AS production

WORKDIR /app
COPY --from=build /app /app

RUN mkdir -p /app/storage/framework/cache \
             /app/storage/framework/sessions \
             /app/storage/framework/views \
             /app/bootstrap/cache \
             /app/storage/app/public \
             /app/storage/app/private/livewire-tmp \
             /app/storage/app/private/puzzle-uploads \
             /app/storage/logs \
    && mkdir -p /app/public \
    && ln -sf /app/storage/app/public /app/public/storage \
    && chown -R www-data:www-data /app/storage /app/bootstrap/cache

# Queue worker (production only; the dev stage defines its own above).
# - sleep 10: throttles restarts, e.g. while the first deploy's post-deploy
#   migrations have not run yet. startsecs=0 means supervisor never goes FATAL.
# - tries=1: courier jobs book real shipments, so never retry them blindly.
# - timeout=80 must stay below retry_after (90) in config/queue.php, and
#   stopwaitsecs above timeout. Needs the pcntl extension (see base stage).
RUN printf '%s\n' \
    '' \
    '[program:queue]' \
    "command=sh -c 'sleep 10 && exec php artisan queue:work --sleep=3 --tries=1 --timeout=80 --max-time=3600'" \
    'directory=/app' \
    'user=www-data' \
    'environment=HOME="/var/www",USER="www-data"' \
    'autostart=true' \
    'autorestart=true' \
    'startsecs=0' \
    'stopwaitsecs=90' \
    'stopasgroup=true' \
    'killasgroup=true' \
    'stdout_logfile=/dev/stdout' \
    'stdout_logfile_maxbytes=0' \
    'stderr_logfile=/dev/stderr' \
    'stderr_logfile_maxbytes=0' \
    >> /etc/supervisor/conf.d/supervisord.conf

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
