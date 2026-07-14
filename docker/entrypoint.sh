#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

mkdir -p \
    storage/framework/{cache,sessions,views} \
    storage/logs \
    bootstrap/cache

chmod -R ug+rwx storage bootstrap/cache || true

if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist --optimize-autoloader
fi

php artisan package:discover --ansi || true

wait_for_mysql() {
    if [ "${DB_CONNECTION:-sqlite}" != "mysql" ]; then
        return 0
    fi

    echo "Waiting for MySQL at ${DB_HOST:-mysql}:${DB_PORT:-3306}..."
    php -r '
        $host = getenv("DB_HOST") ?: "mysql";
        $port = (int) (getenv("DB_PORT") ?: 3306);
        $user = getenv("DB_USERNAME") ?: "ai_agent";
        $pass = getenv("DB_PASSWORD") ?: "secret";
        $db   = getenv("DB_DATABASE") ?: "ai_agent";
        $deadline = time() + 90;
        do {
            try {
                new PDO(
                    sprintf("mysql:host=%s;port=%d;dbname=%s", $host, $port, $db),
                    $user,
                    $pass,
                    [PDO::ATTR_TIMEOUT => 2]
                );
                echo "MySQL is ready.\n";
                exit(0);
            } catch (Throwable $e) {
                fwrite(STDERR, "MySQL not ready: ".$e->getMessage()."\n");
                sleep(2);
            }
        } while (time() < $deadline);
       fwrite(STDERR, "Timed out waiting for MySQL.\n");
        exit(1);
    '
}

role="${1:-app}"

if [ "$role" = "app" ]; then
    wait_for_mysql
    php artisan config:clear || true
    php artisan migrate --force --no-interaction
    php artisan db:seed --force --no-interaction || true
fi

case "$role" in
    app)
        # Avoid `artisan serve` — its php -S worker only keeps a tiny env set and
        # would fall back to REDIS_HOST from .env (127.0.0.1) instead of Docker DNS.
        cd public
        exec php -S 0.0.0.0:8000 \
            /var/www/html/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
        ;;
    horizon)
        wait_for_mysql
        exec php artisan horizon
        ;;
    scheduler|schedule)
        wait_for_mysql
        exec php artisan schedule:work
        ;;
    cron)
        wait_for_mysql
        # Persist container env for cron children (Laravel .env alone would point Redis/DB at localhost).
        printenv | awk -F= '
            NF >= 2 {
                key=$1
                val=substr($0, index($0, "=")+1)
                gsub(/"/, "\\\"", val)
                printf "export %s=\"%s\"\n", key, val
            }
        ' > /etc/container_env
        touch /var/www/html/storage/logs/scheduler.log
        exec cron -f
        ;;
    *)
        exec "$@"
        ;;
esac
