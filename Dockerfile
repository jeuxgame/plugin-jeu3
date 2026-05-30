# ===============================
# 🔥 PHP 8.3 FPM
# ===============================

FROM php:8.3-fpm

# ===============================
# 🔧 INSTALL DEPENDENCIES
# ===============================

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    curl \
    libzip-dev \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip

# ===============================
# 🔧 PHP EXTENSIONS
# ===============================

RUN docker-php-ext-install \
    pdo \
    pdo_mysql \
    mysqli

# ===============================
# 📦 COMPOSER
# ===============================

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# ===============================
# 📁 WORKDIR
# ===============================

WORKDIR /var/www/html

# ===============================
# 📦 COPY APP
# ===============================

COPY . .

# ===============================
# 🔐 PERMISSIONS
# ===============================

RUN chown -R www-data:www-data /var/www/html

# ===============================
# 🚀 EXPOSE
# ===============================

EXPOSE 9000

CMD ["php-fpm"]