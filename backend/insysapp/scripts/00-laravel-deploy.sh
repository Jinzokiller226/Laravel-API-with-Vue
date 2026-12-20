#!/usr/bin/env bash
echo "Running composer"
composer install --no-dev --working-dir=/var/www/html

echo "Caching config..."
php artisan config:cache

echo "Caching routes..."
php artisan route:cache

echo "Caching Views" 
php artisan view:cache

echo "Running migrations..."
php artisan migrate --force

echo "Running Super Admin Seeder"
php artisan db:seed 
