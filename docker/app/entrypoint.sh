#!/bin/bash

set -e

echo "Starting application setup..."

# Wait for MySQL to be ready
echo "Waiting for MySQL..."
while ! php -r "new PDO('mysql:host=mysql;port=3306', 'root', 'password');" 2>/dev/null; do
    echo "MySQL is unavailable - sleeping"
    sleep 2
done
echo "MySQL is ready!"

# Install dependencies
if [ ! -d "vendor" ]; then
    echo "Installing Composer dependencies..."
    composer install --no-interaction --optimize-autoloader
fi

# Generate app key if not exists
if ! grep -q "APP_KEY=base64:" .env 2>/dev/null; then
    echo "Generating application key..."
    php artisan key:generate --force
fi

# Generate JWT secret if not exists
if ! grep -q "JWT_SECRET=" .env 2>/dev/null || [ -z "$(grep JWT_SECRET= .env | cut -d'=' -f2)" ]; then
    echo "Generating JWT secret..."
    php artisan jwt:secret --force
fi

# Clear config cache
echo "Clearing config cache..."
php artisan config:clear

# Run migrations
echo "Running database migrations..."
php artisan migrate --force

# Set permissions
echo "Setting permissions..."
chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache
chmod -R 775 /var/www/storage /var/www/bootstrap/cache

echo "Setup completed successfully!"

# Start PHP-FPM
exec php-fpm
