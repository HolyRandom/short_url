# Деплой в продакшн (VPS)

Инструкция по развёртыванию сократителя ссылок на VPS с автоматическим HTTPS.
Стек состоит из трёх контейнеров - приложение (PHP 8.4 + Apache), MySQL и
**Caddy** (TLS + reverse proxy). Наружу открыт только Caddy.

## Требования

- VPS с **Docker** и **Docker Compose**.
- **Доменное имя** с DNS-записью `A` (и, при желании, `AAAA`), указывающей на
  публичный IP сервера.
- Открытые входящие порты **80** и **443** в фаерволе (их использует
  Let's Encrypt). Порт базы данных наружу не открывается.

## 1. Получить код

```bash
git clone <your-repo-url> url_shorter && cd url_shorter
```

## 2. Создать production env-файл

```bash
cp .env.production.example .env.production
```

Сгенерировать стабильный ключ приложения (PHP не нужен):

```bash
echo "base64:$(openssl rand -base64 32)"
```

Отредактировать `.env.production` и задать как минимум:

| Переменная | Значение |
|------------|----------|
| `APP_KEY` | значение `base64:...`, сгенерированное выше |
| `APP_URL` | `https://your-domain.com` |
| `APP_DOMAIN` | `your-domain.com` (Caddy получит сертификат для него) |
| `DB_PASSWORD` | длинный случайный пароль |
| `DB_ROOT_PASSWORD` | другой длинный случайный пароль |

> `.env.production` исключён из git **и** из образа Docker - он читается только
> во время выполнения. Никогда не коммитьте его.

## 3. Запуск

```bash
docker compose --env-file .env.production -f docker-compose.prod.yml up -d --build
```

При первом старте контейнер приложения ждёт MySQL, применяет миграции
(**демо-данные в продакшене не создаются**), собирает кеши конфигурации,
роутов, вьюх и событий и запускает Apache. Caddy автоматически выпускает
TLS-сертификат.

Открыть **https://your-domain.com** и зарегистрировать первый аккаунт на
`/dashboard/register`.

## Управление

```bash
# Логи
docker compose --env-file .env.production -f docker-compose.prod.yml logs -f app

# Shell / artisan
docker compose --env-file .env.production -f docker-compose.prod.yml exec -u www-data app php artisan about

# Обновление до новой версии
git pull
docker compose --env-file .env.production -f docker-compose.prod.yml up -d --build

# Остановка
docker compose --env-file .env.production -f docker-compose.prod.yml down

# Бэкап базы данных
docker compose --env-file .env.production -f docker-compose.prod.yml exec mysql \
  sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" url_shorter' > backup.sql
```

## Что защищено

- **Нет секретов в образе и git** - `.env.production` исключён из контекстов
  сборки git и Docker; конфигурация подставляется только во время выполнения.
- **`APP_DEBUG=false`, `APP_ENV=production`** - без стектрейсов; `expose_php` off.
- **Стабильный `APP_KEY`** - обязателен при старте (без него контейнер не
  поднимется), чтобы сессии и шифрование переживали передеплой.
- **База данных не открыта наружу** - доступна только во внутренней сети Docker
  с сильными паролями, заданными оператором.
- **TLS везде** - Caddy auto-HTTPS + HSTS; приложение форсирует `https://`,
  ставит `Secure` и шифрованные cookie сессии, доверяет только прокси из
  приватных диапазонов (IP клиента нельзя подделать через `X-Forwarded-For`).
- **Заголовки безопасности** - HSTS, `X-Content-Type-Options`, `X-Frame-Options`,
  `Referrer-Policy`; баннер сервера убран.
- **Ограничение злоупотреблений** - throttle по IP на публичном редиректе и
  лимит на создание ссылок для пользователя (настраивается через
  `SHORTENER_REDIRECT_RATE_LIMIT` / `SHORTENER_CREATE_RATE_LIMIT`).
- **Лёгкий runtime** - многоступенчатая сборка; в итоговом образе нет Composer,
  git и dev-зависимостей; opcache настроен под продакшн.

## Дальнейшие шаги (по желанию)

- **Подтверждение email** для новых аккаунтов (настроить реальный транспорт
  `MAIL_*` в `.env.production` и требовать верификацию перед созданием ссылок).
- Поставить перед сервисом Cloudflare (или другой WAF/CDN) для защиты от DDoS.
- Отправлять логи во внешний агрегатор (приложение пишет в stderr -> `docker logs`).
