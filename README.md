**Тестовое задание. Разработчик Артур ТГ @arti55web**

# Сократитель ссылок

Сервис коротких ссылок на **Laravel 11** с личным кабинетом на **Filament v3**.
Зарегистрированный пользователь создаёт короткие ссылки и видит статистику
переходов (IP и время каждого клика). Анонимный посетитель по короткой ссылке
перенаправляется на исходный URL, каждый переход записывается.

## Стек

- **PHP 8.2+** (нужно расширение `intl`, требуется Filament)
- **Laravel 11**
- **Filament v3** (админ-панель = личный кабинет)
- **MySQL 8** в **Docker**
- **PHPUnit** (тесты)
- Интерфейс на русском (`APP_LOCALE=ru`)

## Быстрый старт (Docker)

Нужен только **Docker + Docker Compose**. Одна команда собирает образ
(PHP 8.4 + Apache), поднимает MySQL, применяет миграции и наполняет демо-данными:

```bash
docker compose up -d --build
```

Открыть:

- Лендинг: http://localhost:8000
- Кабинет: http://localhost:8000/dashboard
- Регистрация: http://localhost:8000/dashboard/register

Демо-аккаунт (создаётся автоматически):

```
email:    demo@example.com
password: password
```

Полезные команды:

```bash
docker compose logs -f app                              # логи приложения
docker compose exec -u www-data app php artisan test    # тесты в контейнере
docker compose down                                     # остановить (данные сохранятся)
docker compose down -v                                  # остановить и удалить БД
```

## Локальный запуск (БД остаётся в Docker)

Нужны **PHP 8.2+ с расширением `intl`** и **Composer 2**.

```bash
docker compose up -d mysql      # только база данных
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Для локального запуска в `.env` укажите `DB_HOST=127.0.0.1` (приложение вне Docker).

## Тесты

Набор из 34 тестов гоняется по базе `url_shorter_testing` (см. `phpunit.xml`).

```bash
docker compose exec -u www-data app php artisan test   # в Docker
php artisan test                                        # или локально
```

## Продакшн (VPS, HTTPS)

Отдельный защищённый стек (app + MySQL + **Caddy** с авто-HTTPS) описан в
[DEPLOY.md](DEPLOY.md).

## Настройки

`config/shortener.php` (переопределяется через env):

- `SHORTENER_CODE_LENGTH` - длина кода (по умолчанию 6)
- `SHORTENER_MAX_ATTEMPTS` - число попыток при коллизии (по умолчанию 10)

## Схема БД

```
users        стандартная таблица Laravel
short_links  id, user_id -> users, code (уникальный), original_url, timestamps
clicks       id, short_link_id -> short_links, ip_address, user_agent, created_at
```
