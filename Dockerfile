# syntax=docker/dockerfile:1
# Akaunting Docker Image - Multi-Stage Build
#
# Stages:
#   builder      - Node.js + PHP/Composer base (used for dev container)
#   build        - Runs npm/composer install and builds assets
#   runtime-base - PHP/Apache without app code (for dev container app service)
#   runtime      - Complete production image with built app
#
# For development:  docker build --target builder (dev container)
#                   docker build --target runtime-base (app container, mount code via volume)
# For production:   docker build (defaults to runtime, self-contained)
#
# BuildKit cache mounts speed up rebuilds by caching npm/composer packages.

ARG PHP_VERSION=8.3
ARG NODE_VERSION=22

#=============================================================================
# STAGE 1: Builder Base
# Node.js with PHP CLI and Composer - the development environment
# Can be used standalone for dev containers with source mounted
#=============================================================================
FROM node:${NODE_VERSION}-bookworm-slim AS builder

# Install PHP CLI, extensions, and dev tools
RUN apt update && apt install -y --no-install-recommends \
    php-cli \
    php-curl \
    php-zip \
    php-intl \
    php-gd \
    php-bcmath \
    php-mbstring \
    php-xml \
    php-mysql \
    git \
    curl \
    unzip \
    zip \
    vim \
    default-mysql-client \
    && apt clean && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /workspace


#=============================================================================
# STAGE 2: Build
# Extends builder, installs dependencies and builds production assets
#=============================================================================
FROM builder AS build

WORKDIR /build

# Copy dependency files first (for better caching)
COPY composer.json composer.lock ./
COPY package.json package-lock.json ./

# Install PHP dependencies with cache mount for faster rebuilds
RUN --mount=type=cache,target=/root/.composer/cache \
    composer install --no-dev --optimize-autoloader --no-interaction --no-scripts

# Install Node dependencies with cache mount for faster rebuilds
RUN --mount=type=cache,target=/root/.npm \
    npm ci --prefer-offline --no-audit

# Copy application source
COPY . .

# Run Composer scripts now that we have full source
RUN --mount=type=cache,target=/root/.composer/cache \
    composer dump-autoload --optimize

# Build production assets
RUN npm run production

# Clean up node_modules (not needed in final image)
RUN rm -rf node_modules


#=============================================================================
# STAGE 3: Runtime Base
# PHP/Apache with all extensions configured, but NO application code.
# Used by devcontainer: mount app code via volume from dev container.
#=============================================================================
FROM php:${PHP_VERSION}-apache AS runtime-base

ARG AKAUNTING_DOCKERFILE_VERSION=0.1
ARG SUPPORTED_LOCALES="en_US.UTF-8"

LABEL maintainer="Akaunting" \
      version="${AKAUNTING_DOCKERFILE_VERSION}" \
      description="Akaunting - Free Accounting Software"

# Install runtime dependencies and build PHP extensions in one layer
# Note: We need both -dev packages (for building) and runtime libs (for running)
RUN apt update && apt install -y --no-install-recommends \
    # Runtime dependencies (must be kept)
    imagemagick \
    libfreetype6 \
    libicu76 \
    libjpeg62-turbo \
    libonig5 \
    libpng16-16 \
    libxrender1 \
    libzip5 \
    locales \
    netcat-openbsd \
    # Dev packages for building extensions (will be removed)
    libfreetype6-dev \
    libicu-dev \
    libjpeg62-turbo-dev \
    libonig-dev \
    libpng-dev \
    libxml2-dev \
    libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd bcmath intl mbstring pcntl pdo pdo_mysql zip \
    # Clean up dev packages only (runtime libs explicitly installed above stay)
    && apt purge -y libfreetype6-dev libicu-dev libjpeg62-turbo-dev libonig-dev libpng-dev libxml2-dev libzip-dev \
    && apt autoremove -y --purge \
    && apt upgrade -y --no-install-recommends \
    && apt clean && rm -rf /var/lib/apt/lists/*

# Generate locales
RUN for locale in ${SUPPORTED_LOCALES}; do \
        sed -i 's/^# '"${locale}/${locale}/" /etc/locale.gen; \
    done && locale-gen

# Change www-data to UID/GID 1000 to match typical host user
# This makes bind mounts work seamlessly in development
ARG HOST_UID=1000
ARG HOST_GID=1000
RUN usermod -u ${HOST_UID} www-data && groupmod -g ${HOST_GID} www-data

# Configure Apache
RUN a2enmod rewrite \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && echo '<Directory /var/www/html/public>\n\
    Options Indexes FollowSymLinks\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>' > /etc/apache2/conf-available/akaunting.conf \
    && a2enconf akaunting

# Set document root to project root (Akaunting uses root .htaccess for routing)
ENV APACHE_DOCUMENT_ROOT=/var/www/html
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

WORKDIR /var/www/html

# Copy entrypoint script
COPY files/akaunting.sh /usr/local/bin/akaunting.sh
RUN chmod +x /usr/local/bin/akaunting.sh

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/akaunting.sh"]
CMD ["--start"]


#=============================================================================
# STAGE 4: Runtime (Production)
# Complete production image with built application code baked in.
# For production: docker build . (defaults to this stage)
#=============================================================================
FROM runtime-base AS runtime

# Copy application from build stage (excludes node_modules which was deleted)
COPY --from=build --chown=www-data:www-data /build /var/www/html

# Ensure storage directories exist with correct permissions
RUN mkdir -p storage/app/public \
    && mkdir -p storage/framework/cache \
    && mkdir -p storage/framework/sessions \
    && mkdir -p storage/framework/views \
    && mkdir -p storage/logs \
    && mkdir -p bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 755 storage bootstrap/cache
