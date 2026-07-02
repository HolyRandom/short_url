#!/bin/bash
set -e

cd /var/www/html

# Файл .env должен существовать; host/port БД берутся из окружения контейнера
# (docker-compose), всё остальное - из этого файла.
if [ ! -f .env ]; then
    cp .env.example .env
fi
chown www-data:www-data .env

# Запускаем artisan от имени веб-пользователя (www-data), чтобы генерируемые
# файлы в storage/ (скомпилированные представления, кэш) никогда не оставались
# во владении root - иначе Apache, работающий как www-data, не смог бы их перезаписать.
run_web() { runuser -u www-data -- "$@"; }

# Генерируем ключ приложения при первом запуске, если он ещё не задан.
if ! grep -q '^APP_KEY=base64:' .env; then
    run_web php artisan key:generate --force
fi

# Ждём, пока MySQL начнёт принимать TCP-соединения.
echo "Waiting for database ${DB_HOST}:${DB_PORT} ..."
until php -r '$h=getenv("DB_HOST");$p=(int)getenv("DB_PORT");exit(@fsockopen($h,$p)?0:1);' 2>/dev/null; do
    sleep 2
done
echo "Database is ready."

# Схема, демо-данные (идемпотентно) и сброс кэша - от имени www-data.
run_web php artisan migrate --force
run_web php artisan db:seed --force
run_web php artisan optimize:clear

# Ассеты Filament находятся в public/ (принадлежат root); их публикация не
# затрагивает storage/, поэтому её можно выполнять от root.
php artisan filament:assets

# Для подстраховки: пути с правом на запись принадлежат веб-пользователю.
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
