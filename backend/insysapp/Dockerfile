FROM richarvey/nginx-php-fpm:3.1.6

# Copy all project files into the container's web root
COPY . /var/www/html

# Image configuration for Laravel & Render
ENV SKIP_COMPOSER 1
ENV WEBROOT /var/www/html/public
ENV PHP_ERRORS_STDERR 1
ENV RUN_SCRIPTS 1
ENV REAL_IP_HEADER 1

# Laravel production environment defaults
ENV APP_ENV production
ENV APP_DEBUG false
ENV LOG_CHANNEL stderr

# Allow composer to run as root inside the container
ENV COMPOSER_ALLOW_SUPERUSER 1

# Start Nginx and PHP-FPM (automatically runs scripts/00-laravel-deploy.sh first)
CMD ["/start.sh"]