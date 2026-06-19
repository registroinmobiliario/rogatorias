# syntax=docker/dockerfile:1.7

ARG PHP_VERSION=8.3

FROM composer:2 AS composer_bin

FROM php:${PHP_VERSION}-cli-alpine AS build

COPY --from=composer_bin /usr/bin/composer /usr/bin/composer

WORKDIR /app

RUN apk add --no-cache \
    git \
    unzip \
    patch \
    icu-dev \
    libzip-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libwebp-dev \
    libxml2-dev \
    libxslt-dev \
    oniguruma-dev \
    curl-dev \
    zlib-dev \
    linux-headers \
  && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
  && docker-php-ext-install -j"$(nproc)" \
    bcmath \
    curl \
    exif \
    gd \
    intl \
    mbstring \
    opcache \
    pdo_mysql \
    soap \
    xsl \
    zip

COPY composer.json composer.lock ./
COPY . .

RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-progress \
    --optimize-autoloader \
  && composer dump-autoload \
    --no-dev \
    --classmap-authoritative


FROM php:${PHP_VERSION}-fpm-alpine AS production

ARG UID=1000
ARG GID=1000

ENV APP_HOME=/var/www/html \
    WEB_ROOT=/var/www/html/web \
    PHP_FPM_LISTEN=127.0.0.1:9000

WORKDIR ${APP_HOME}

RUN apk add --no-cache \
    nginx \
    supervisor \
    bash \
    curl \
    wget \
    tzdata \
    shadow \
    icu-libs \
    libzip \
    libpng \
    libjpeg-turbo \
    freetype \
    libwebp \
    libxml2 \
    libxslt \
    oniguruma \
    zlib \
  && apk add --no-cache --virtual .build-deps \
    $PHPIZE_DEPS \
    icu-dev \
    libzip-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libwebp-dev \
    libxml2-dev \
    libxslt-dev \
    oniguruma-dev \
    curl-dev \
    zlib-dev \
    linux-headers \
  && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
  && docker-php-ext-install -j"$(nproc)" \
    bcmath \
    curl \
    exif \
    gd \
    intl \
    mbstring \
    opcache \
    pdo_mysql \
    soap \
    xsl \
    zip \
  && pecl install redis apcu \
  && docker-php-ext-enable redis apcu \
  && apk del .build-deps \
  && addgroup -g "${GID}" -S app \
  && adduser -u "${UID}" -S -D -H -G app app \
  && mkdir -p \
    /run \
    /var/cache/nginx \
    /var/lib/nginx/tmp \
    /tmp/drupal \
    /var/log/supervisor \
    ${APP_HOME} \
  && chown -R app:app \
    /run \
    /var/cache/nginx \
    /var/lib/nginx \
    /tmp/drupal \
    /var/log/supervisor \
    ${APP_HOME}

COPY --from=build --chown=app:app /app ${APP_HOME}

COPY docker/nginx/nginx.conf /etc/nginx/nginx.conf
COPY docker/php/conf.d/drupal.ini /usr/local/etc/php/conf.d/zz-drupal.ini
COPY docker/php/php-fpm.d/www.conf /usr/local/etc/php-fpm.d/www.conf
COPY docker/supervisord.conf /etc/supervisord.conf

RUN mkdir -p ${WEB_ROOT}/sites/default/files \
  && chown -R app:app ${WEB_ROOT}/sites/default/files \
  && find ${APP_HOME} -type d -exec chmod 0755 {} \; \
  && find ${APP_HOME} -type f -exec chmod 0644 {} \;

USER app

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --retries=5 \
  CMD wget -qO- http://127.0.0.1:8080/healthz | grep -q ok || exit 1

CMD ["supervisord", "-c", "/etc/supervisord.conf"]
