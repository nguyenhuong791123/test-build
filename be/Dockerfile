FROM php:8.2-cli

# 必要な拡張をインストール
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpq-dev \
    libzip-dev \
    zip \
    unzip \
    && docker-php-ext-install pdo pdo_pgsql zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/*

# Composerをインストール
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY . .

RUN chmod +x artisan && \
    composer install --no-interaction --prefer-dist --optimize-autoloader --no-blocking 2>/dev/null || true

EXPOSE 8000
