# Fleet Manager — прод (fleet.arguss.lv)

## Сервер

| Параметр | Значение |
|----------|----------|
| SSH | `ssh arguss.lv` (см. локальный `~/.ssh/config`) |
| Каталог | `/home2/argussl/fleet.arguss.lv` |
| URL | https://fleet.arguss.lv |
| PHP | CLI на хостинге (8.4+ для `php artisan migrate`) |

## Git

На сервере настроен `origin`: `git@github.com:Espinado/fleet.git`. Обновление кода:

```bash
cd /home2/argussl/fleet.arguss.lv
git fetch origin
git pull origin master   # без локальных правок на проде; при конфликтах — stash/reset по политике команды
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
```

**Секреты в git не коммитить** — только `.env` на сервере.

## MySQL (cPanel)

На shared-хостинге Arguss:

| Переменная | Типичное значение |
|------------|-------------------|
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | `localhost` |
| `DB_DATABASE` | `argussl_fleet` |
| `DB_USERNAME` | `argussl_fleet` (пользователь cPanel с доступом только к этой БД) |
| `DB_PASSWORD` | пароль MySQL-пользователя (хранить только в `.env` на сервере) |

Пользователь MySQL должен быть **привязан** к базе `argussl_fleet` с правами **ALL PRIVILEGES**.

### Проверка после смены пароля в cPanel

```bash
cd /home2/argussl/fleet.arguss.lv
php scripts/prod-db-ping.php .
php artisan db:show
php artisan optimize:clear
```

Если `prod-db-ping.php` не показывает `OK` — пароль или привязка user↔DB в cPanel неверны.

### Ошибка 1045 Access denied

На аккаунте cPanel MySQL-пользователь **обязан** иметь префикс `argussl_`. Логин SSH `argussl` в MySQL не подходит.

Восстановление по SSH (без панели):

```bash
uapi Mysql create_user name=argussl_fleet password='ВАШ_ПАРОЛЬ'
uapi Mysql set_privileges_on_database user=argussl_fleet database=argussl_fleet privileges='ALL PRIVILEGES'
# в .env: DB_USERNAME=argussl_fleet, DB_PASSWORD=тот же пароль
php artisan optimize:clear
```

Проверка: `php scripts/prod-db-ping.php .`

Другие сайты на том же аккаунте могут использовать общего пользователя `argussl_main` (создать через `uapi Mysql create_user`, выдать права на нужные БД — см. `scripts/prod-grant-mysql.sh`).

`SESSION_DRIVER=database` и `CACHE_STORE=database` требуют рабочего MySQL с первого запроса.

## Локальная разработка

См. `.env.example` — локально по умолчанию `sqlite`; прод использует `mysql` как выше.