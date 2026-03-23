FROM php:7.4-apache

# Расширения: mysqli для БД, zip для экспорта в Word (ZipArchive)
RUN apt-get update && apt-get install -y libzip-dev zip \
    && docker-php-ext-install mysqli zip \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Включить mod_rewrite
RUN a2enmod rewrite

# Передать переменные окружения Docker в PHP (PassEnv)
RUN echo 'PassEnv DB_HOST DB_USER DB_PASS DB_NAME' > /etc/apache2/conf-available/docker-env.conf \
    && a2enconf docker-env
