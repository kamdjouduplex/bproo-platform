#!/bin/sh
set -e
cd /var/www/html

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/backups bootstrap/cache database
touch database/database.sqlite
chown -R www-data:www-data storage bootstrap/cache database
chmod -R ug+rwx storage bootstrap/cache database

php artisan migrate --force --no-interaction

empty=$(php -r '$db=new PDO("sqlite:/var/www/html/database/database.sqlite"); echo (int)$db->query("select count(*) from users")->fetchColumn();')
if [ "$empty" = "0" ]; then
  php artisan db:seed --force --no-interaction
fi

php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

exec "$@"
