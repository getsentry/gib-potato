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
    php8.6 \
    php8.6-curl \
    php8.6-fpm \
    php8.6-intl \
    php8.6-mbstring \
    php8.6-pgsql \
    php8.6-xml \
    php8.6-zip

RUN \
    apt-get install -y --no-install-recommends \
    php8.6-dev \
    git \
    autoconf \
    make \
    gcc \
    g++ && \
    git clone --branch main --single-branch https://github.com/getsentry/sentry-php-tracer.git /tmp/sentry-php-tracer && \
    cd /tmp/sentry-php-tracer && \
    phpize && \
    ./configure --enable-sentry && \
    make -j"$(nproc)" && \
    make install && \
    echo "extension=sentry.so" > /etc/php/8.6/mods-available/sentry.ini && \
    # ppa:ondrej/php does not ship php8.6-excimer yet
    # Excimer 1.2.7 does not build on PHP 8.6, use the commit with the fix
    git clone https://github.com/wikimedia/mediawiki-php-excimer.git /tmp/excimer && \
    cd /tmp/excimer && \
    git checkout 34183f9487bf95cd5b8dab50af737d19de5179f7 && \
    phpize && \
    ./configure --enable-excimer && \
    make -j"$(nproc)" && \
    make install && \
    echo "extension=excimer.so" > /etc/php/8.6/mods-available/excimer.ini && \
    cd / && rm -rf /tmp/sentry-php-tracer /tmp/excimer && \
    apt-get purge -y php8.6-dev autoconf make gcc g++ && \
    apt-get autoremove -y && \
    rm -rf /var/lib/apt/lists/*

RUN rm /etc/apache2/sites-available/*.conf
COPY ./docker/backend/apache/gib-potato.conf /etc/apache2/sites-available/gib-potato.conf

RUN \
    a2ensite gib-potato && \
    a2enconf php8.6-fpm && \
    a2enmod proxy_fcgi && \
    a2enmod rewrite && \
    phpenmod excimer && \
    phpenmod sentry && \
    # Enable zend.assertions
    # Development Value: 1
    sed -i "s/zend.assertions = -1/zend.assertions = 1/g" /etc/php/8.6/fpm/php.ini && \
    sed -i "s/zend.exception_ignore_args = On/zend.exception_ignore_args = Off/g" /etc/php/8.6/fpm/php.ini && \
    sed -i "s/;clear_env = no/clear_env = no/g" /etc/php/8.6/fpm/pool.d/www.conf && \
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

RUN \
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
RUN sed -i "s/zend.assertions = 1/zend.assertions = -1/g" /etc/php/8.6/fpm/php.ini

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
