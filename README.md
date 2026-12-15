# ТойЗал — Система бронирования банкетных залов

Модуль регистрации и входа клиентов, личного кабинета, просмотра и отмены бронирований, админ-панели, отзывов и рейтингов, уведомлений, безопасности форм и общей интеграции на PHP 8 + MySQL/SQLite.

## Команда проекта

| № | Разработчик | Модуль | За что отвечает |
|---|---|---|---|
| 1 | Алтынай Женишбекова | **Каталог ресторанов** | Главная страница; каталог заведений; поиск и фильтры; подробные страницы ресторанов; фотографии и контактная информация |
| 2 | Айназик Токтобекова | **Система бронирования** | Календарь доступности; форма бронирования; проверка свободных дат; статусы заявок; управление депозитами |
| 3 | Таңсуу Сатиева | **Кабинет владельца** | Регистрация владельцев; добавление ресторанов; редактирование информации; управление фотографиями; подтверждение и отклонение заявок |
| 4 | Рамиль Хисматулин | **Пользователи и администрирование** | Регистрация клиентов; авторизация; личный кабинет клиента; административная панель; отзывы и уведомления; интеграция и тестирование |

На сайте этот список открывается по ссылке «Разработчики» в подвале (`/team.php`).

## Структура проекта (совместима с MAMP)

```text
marriage-hall/
├── config/          # Конфигурация приложения, БД и маппинга интеграции
├── assets/          # CSS, JS (AJAX/Fetch) и изображения
├── includes/        # bootstrap.php, header.php, footer.php, language.php
├── lang/            # Словари ru.php и kg.php (RU / KG)
├── auth/            # login.php, register.php, logout.php
├── client/          # profile.php, notifications.php, reviews.php
├── booking/         # my_bookings.php
├── admin/           # dashboard.php, venues.php, users.php, reviews.php, logs.php, integration.php
├── api/             # AJAX JSON endpoints (notifications.php, bookings.php, reviews.php)
├── src/             # Ядро, безопасность, репозитории, сервисы, шлюзы
├── database/        # Миграции MySQL/SQLite (все 12 таблиц) и фикстуры
└── tests/           # Unit, Security, Translator и End-to-End тесты
```

## Быстрый старт (локально через PHP / SQLite)

```bash
cp .env.example .env
php bin/migrate.php
php bin/seed.php --fresh
php -S 127.0.0.1:8000
```

Откройте `http://127.0.0.1:8000/auth/login.php` или `http://127.0.0.1:8000/client/reviews.php` (в MAMP: `http://localhost:8888/Marriage-Hall-Booking-System/auth/login.php`).

## Демо-аккаунты (после `php bin/seed.php`)

| Роль | Email | Пароль |
|---|---|---|
| Администратор | `admin@toizal.kg` | `Admin1234!` |
| Клиент 1 | `client1@toizal.kg` | `Client1234!` |
| Клиент 2 | `client2@toizal.kg` | `Client1234!` |
| Владелец зала | `owner1@toizal.kg` | `Owner1234!` |
| Заблокированный клиент | `blocked@toizal.kg` | `Blocked1234!` |

## Настройка общей MySQL БД (MAMP на Mac)

1. Создайте базу данных `marriage_hall` (`utf8mb4_unicode_ci`).
2. Обновите `.env`:
   ```dotenv
   DB_DRIVER=mysql
   DB_HOST=127.0.0.1
   DB_PORT=8889
   DB_NAME=marriage_hall
   DB_USER=root
   DB_PASS=root
   INTEGRATION_MODE=database
   ```
3. Выполните `php bin/migrate.php` и `php bin/seed.php`.

## Почта: восстановление пароля, подтверждение email, уведомления

- **«Забыли пароль?»** — `/auth/forgot.php` → письмо со ссылкой `/auth/reset.php?token=…` (действует 60 минут, одноразовая).
- **Подтверждение email** — после регистрации или смены email приходит ссылка `/auth/verify.php?token=…` (48 часов). Пока адрес не подтверждён, в кабинете показывается баннер с кнопкой повторной отправки.
- **Уведомления на почту** — каждое уведомление в кабинете дублируется письмом, если email подтверждён (`MAIL_NOTIFICATIONS=true`).
- **Блокировка** — заблокированный пользователь получает уведомление и письмо с причиной.

Настройки в `.env`:

```dotenv
APP_URL=http://localhost:8888/Marriage-Hall-Booking-System   # адрес сайта для ссылок в письмах
APP_KEY=                       # секрет подписи ссылок; пусто → создаётся storage/app.key
MAIL_DRIVER=log                # log — письма пишутся в storage/mail.log; mail — PHP mail(); null — выключено
```

Локально (MAMP без SMTP) удобно оставить `MAIL_DRIVER=log` и открывать ссылки прямо из `storage/mail.log`.

## Запуск тестов

```bash
php tests/run.php
```

Подробнее об объединении с модулями команды — в [docs/INTEGRATION.md](docs/INTEGRATION.md).
