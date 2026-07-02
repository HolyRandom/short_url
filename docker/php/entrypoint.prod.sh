#!/bin/bash
set -e

cd /var/www/html

# APP_KEY обязателен в production и ДОЛЖЕН оставаться неизменным между деплоями (новый
# ключ сделает недействительными все сессии и все зашифрованные данные). Он задаётся
# через .env.production - мы никогда не генерируем его здесь автоматически.
if [ -z "${APP_KEY:-}" ]; then
    echo "FATAL: APP_KEY is not set." >&2
    echo "Generate one with:  php artisan key:generate --show" >&2
    echo "and put it in .env.production before deploying." >&2
    exit 1
fi

# Запускаем artisan от имени веб-пользователя, чтобы созданные файлы в storage/ никогда не оставались
# во владении root (Apache работает как www-data и должен иметь возможность в них писать).
run_web() { runuser -u www-data -- "$@"; }

# Ждём, пока база данных начнёт принимать подключения.
echo "Waiting for database ${DB_HOST}:${DB_PORT} ..."
until php -r '$h=getenv("DB_HOST");$p=(int)getenv("DB_PORT");exit(@fsockopen($h,$p)?0:1);' 2>/dev/null; do
    sleep 2
done
echo "Database is ready."

# Применяем только миграции - демо-данные НИКОГДА не загружаются в production.
run_web php artisan migrate --force

# Публикуем ассеты Filament (public/, во владении root) и собираем production-кеши.
php artisan filament:assets
run_web php artisan config:cache
run_web php artisan route:cache
run_web php artisan view:cache
run_web php artisan event:cache

# Для подстраховки: пути с правом записи принадлежат веб-пользователю.
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
