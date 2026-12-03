# syntax=docker/dockerfile:1
FROM ubuntu:24.04 AS php-local

ENV DEBIAN_FRONTEND=noninteractive

RUN \
    apt-get update && \
    apt-get install -y --no-install-recommends \
    ca-certificates \
    curl

RUN \
    # https://packages.sury.org/php/README.txt
    # ubuntu:24.04 only ships with PHP 8.3
    curl -fsSLo /tmp/debsuryorg-archive-keyring.deb https://packages.sury.org/debsuryorg-archive-keyring.deb && \
    dpkg -i /tmp/debsuryorg-archive-keyring.deb && \
    rm /tmp/debsuryorg-archive-keyring.deb && \
    echo "deb [signed-by=/usr/share/keyrings/debsuryorg-archive-keyring.gpg] https://packages.sury.org/php/ noble main" > /etc/apt/sources.list.d/php.list && \
    apt-get update

RUN \
    apt-get install -y --no-install-recommends \
    supervisor \
    apache2 \
    php8.5 \
    php8.5-curl \
    php8.5-fpm \
    php8.5-intl \
    php8.5-mbstring \
    php8.5-pgsql \
    php8.5-xml \
    php8.5-zip \
    php8.5-excimer

# Matches the release on Packagist (sentry/sentry-php-tracer)
ARG SENTRY_PHP_TRACER_VERSION=0.1.1

# The extension is enabled below with phpenmod, for both the CLI and FPM
RUN --mount=type=bind,from=ghcr.io/php/pie:1-bin,source=/pie,target=/usr/local/bin/pie \
    apt-get install -y --no-install-recommends \
    php8.5-dev \
    autoconf \
    make \
    gcc && \
    pie install --no-cache --skip-enable-extension "sentry/sentry-php-tracer:${SENTRY_PHP_TRACER_VERSION}" && \
    echo "extension=sentry.so" > /etc/php/8.5/mods-available/sentry.ini && \
    apt-get purge -y php8.5-dev autoconf make gcc && \
    apt-get autoremove -y && \
    rm -rf /var/lib/apt/lists/*

RUN rm /etc/apache2/sites-available/*.conf
COPY ./docker/backend/apache/gib-potato.conf /etc/apache2/sites-available/gib-potato.conf

RUN \
    a2ensite gib-potato && \
    a2enconf php8.5-fpm && \
    a2enmod proxy_fcgi && \
    a2enmod rewrite && \
    phpenmod -s fpm excimer && \
    phpenmod sentry && \
    # Enable zend.assertions
    # Development Value: 1
    sed -i "s/zend.assertions = -1/zend.assertions = 1/g" /etc/php/8.5/fpm/php.ini && \
    sed -i "s/zend.exception_ignore_args = On/zend.exception_ignore_args = Off/g" /etc/php/8.5/fpm/php.ini && \
    sed -i "s/;clear_env = no/clear_env = no/g" /etc/php/8.5/fpm/pool.d/www.conf && \
    sed -i "s/Listen 80/Listen 8080/g" /etc/apache2/ports.conf

RUN mkdir -p /run/php/
COPY ./docker/backend/supervisord/conf.d/ /etc/supervisor/conf.d/

WORKDIR /var/www/gib-potato

COPY ./docker/backend/run.sh /run.sh
RUN chmod +x /run.sh

EXPOSE 8080

CMD [ "/bin/bash", "/run.sh" ]

FROM node:26-bookworm AS js-build

WORKDIR /app

COPY ./frontend frontend
COPY ./templates templates
COPY ./package.json package.json
COPY ./package-lock.json package-lock.json
COPY ./vite.config.js vite.config.js

# Uploads source maps to Sentry when the SENTRY_AUTH_TOKEN secret is provided
RUN --mount=type=secret,id=SENTRY_AUTH_TOKEN,env=SENTRY_AUTH_TOKEN \
    npm ci && \
    npm run build

FROM php-local AS php-build

COPY --from=composer:latest /usr/bin/composer /usr/local/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install --no-dev

FROM php-local AS php-prod

# Disable zend.assertions again
# -1: Do not compile at all
RUN sed -i "s/zend.assertions = 1/zend.assertions = -1/g" /etc/php/8.5/fpm/php.ini

WORKDIR /var/www/gib-potato

COPY ./bin bin
COPY ./docker/backend/cli.sh docker/backend/cli.sh
COPY ./config config
COPY ./resources resources
COPY ./src src
COPY ./templates templates
COPY ./webroot webroot
COPY --from=js-build /app/webroot/assets webroot/assets
COPY --from=js-build /app/webroot/.vite/manifest.json webroot/.vite/manifest.json
COPY --from=php-build /app/vendor vendor
COPY ./composer.json composer.json
COPY ./composer.lock composer.lock
COPY index.php index.php

RUN \
    mkdir logs && \
    mkdir -p tmp/cache/models && \
    mkdir -p tmp/cache/persistent && \
    mkdir -p tmp/cache/views

COPY ./docker/backend/run.sh /run.sh
RUN chmod +x /run.sh

EXPOSE 8080

CMD [ "/bin/bash", "/run.sh" ]
