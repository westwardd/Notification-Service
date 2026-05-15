#!/usr/bin/env bash
set -euo pipefail

if [ ! -f /var/www/.env ]; then
  cp /var/www/.env.example /var/www/.env
fi

php -r "
$host = getenv('DB_HOST') ?: 'postgres';
$port = getenv('DB_PORT') ?: '5432';
$db = getenv('DB_DATABASE') ?: 'notifications';
$user = getenv('DB_USERNAME') ?: 'notifications';
$pass = getenv('DB_PASSWORD') ?: 'notifications';
for ($i=0; $i<30; $i++) {
  try {
    new PDO("pgsql:host=$host;port=$port;dbname=$db", $user, $pass);
    exit(0);
  } catch (Throwable $e) {
    usleep(500000);
  }
}
exit(1);
" || { echo "Postgres is not ready"; exit 1; }

php artisan key:generate --force
php artisan migrate --force

exec php artisan serve --host=0.0.0.0 --port=8000
