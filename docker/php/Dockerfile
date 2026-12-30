# The development image: PHP 8.6 with the extensions Laravel, PostgreSQL and Redis need,
# Composer, and the PostgreSQL 18 client for backups. The app code is mounted in, not copied.
FROM php:8.6-cli-bookworm

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
# Redis is compiled here: install-php-extensions gets it with pecl, which PHP 8.6 images don't have.
RUN install-php-extensions pdo_pgsql intl zip bcmath pcntl gd exif opcache sockets \
    && docker-php-source extract \
    && mkdir /usr/src/php/ext/redis \
    && curl -fsSL -o /tmp/redis.tgz https://pecl.php.net/get/redis-6.4.0.tgz \
    && echo "d57629a0f312a0b5e6ff7c8b68c57774c743904682ee0e7ac13a2f050cd1a97a  /tmp/redis.tgz" | sha256sum -c - \
    && tar -xzf /tmp/redis.tgz -C /usr/src/php/ext/redis --strip-components=1 \
    && rm /tmp/redis.tgz \
    && docker-php-ext-install redis \
    && docker-php-source delete \
    && apt-get update && apt-get install -y --no-install-recommends git unzip postgresql-common \
    && /usr/share/postgresql-common/pgdg/apt.postgresql.org.sh -y \
    && apt-get install -y --no-install-recommends postgresql-client-18 \
    && rm -rf /var/lib/apt/lists/*

# CV files and LinkedIn exports are bigger than PHP's 2 MB upload default.
COPY uploads.ini /usr/local/etc/php/conf.d/uploads.ini
COPY opcache.ini /usr/local/etc/php/conf.d/opcache.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Node and the system libraries Chromium needs, for the browser tests (tests/Browser). The
# browser itself comes with the project's Playwright: `npx playwright install chromium`.
COPY --from=node:24-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx \
    && npx -y playwright@1 install-deps chromium \
    && rm -rf /var/lib/apt/lists/* /root/.npm
ENV PLAYWRIGHT_BROWSERS_PATH=/app/.playwright

# Files the app writes belong to the host user, not root.
ARG UID=1000
ARG GID=1000
RUN groupadd -g ${GID} app && useradd -m -u ${UID} -g app app
USER app

WORKDIR /app
