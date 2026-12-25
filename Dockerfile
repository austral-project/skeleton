# Production images of the project, on the Austral images (https://github.com/austral-project/docker-php,
# https://github.com/austral-project/docker-nginx):
#
#   docker build --target php   -t my-project-php   .
#   docker build --target nginx -t my-project-nginx .
#
# or "docker compose build" with compose.yaml. Both images contain the same build of the project.

ARG PHP_IMAGE=australproject/php:8.4
ARG NGINX_IMAGE=australproject/nginx:1.28
ARG NODE_IMAGE=node:24-alpine

# ---------- PHP dependencies (no dev) ----------
FROM ${PHP_IMAGE} AS vendor
ENV APP_ENV=prod APP_DEBUG=0 COMPOSER_ALLOW_SUPERUSER=1
WORKDIR /home/www-data/website
# Dependencies first, for the Docker cache: they change less often than the code
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress --prefer-dist
COPY . .
RUN composer dump-autoload --no-dev --classmap-authoritative \
  && php bin/console assets:install public --no-debug

# ---------- Styles and scripts of the back office ----------
FROM ${NODE_IMAGE} AS assets
WORKDIR /home/www-data/website
COPY package.json package-lock.json* ./
# @austral/admin is installed from vendor/austral/admin-bundle ("file:" dependency)
COPY --from=vendor /home/www-data/website/vendor/austral ./vendor/austral
RUN if [ -f package-lock.json ]; then npm ci; else npm install; fi
# The whole project: webpack.config.mjs, and the assets/ of the project when it has some
COPY . .
RUN npm run build

# ---------- PHP-FPM ----------
FROM ${PHP_IMAGE} AS php
ENV APP_ENV=prod APP_DEBUG=0
WORKDIR /home/www-data/website
COPY --from=vendor --chown=www-data:www-data /home/www-data/website ./
COPY --from=assets --chown=www-data:www-data /home/www-data/website/public/build ./public/build
# Folders written at runtime (uploads, thumbnails and private files are volumes in compose.yaml)
RUN mkdir -p var public/uploads public/thumbnail storage \
  && chown -R www-data:www-data var public/uploads public/thumbnail storage \
  && chmod 0755 script-auto/run.sh
CMD ["php-fpm"]

# ---------- Nginx: the public folder only ----------
FROM ${NGINX_IMAGE} AS nginx
WORKDIR /home/www-data/website
COPY --from=php /home/www-data/website/public ./public
