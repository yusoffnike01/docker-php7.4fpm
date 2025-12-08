FROM php:7.4-fpm

# Set working directory to match host path
WORKDIR /home/myfisv2.tourism.gov.my

# Install dependencies
RUN apt-get update && apt-get install -y \
    build-essential \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libicu-dev \
    locales \
    zip \
    jpegoptim optipng pngquant gifsicle \
    vim \
    unzip \
    git \
    curl \
    libzip-dev \
    libonig-dev \
    libldap2-dev \
    telnet \
    iputils-ping

# Clear cache
RUN apt-get clean && rm -rf /var/lib/apt/lists/*

# Configure LDAP
RUN docker-php-ext-configure ldap --with-libdir=lib/x86_64-linux-gnu/

# Install extensions
RUN docker-php-ext-install pdo_mysql mysqli mbstring zip exif pcntl intl calendar ldap

# Configure and install GD
RUN docker-php-ext-configure gd --with-freetype --with-jpeg
RUN docker-php-ext-install gd

# Install opcache for performance
RUN docker-php-ext-install opcache

# Set timezone
ENV TZ=Asia/Kuala_Lumpur
RUN ln -snf /usr/share/zoneinfo/$TZ /etc/localtime && echo $TZ > /etc/timezone

# Create nginx group and user with matching UID/GID from host server
RUN groupadd -g 972 nginx && \
    useradd -u 973 -g nginx -s /bin/bash -m nginx

EXPOSE 9000
CMD ["php-fpm"]