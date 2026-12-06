# Интеграция модулей ТойЗал (команда из 4 участников)

## 1. Общая база данных MySQL (`marriage_hall`)

Вся команда работает с одной общей базой данных `marriage_hall` и едиными именами полей: `venue_id`, `user_id`, `booking_id`, `created_at`, `updated_at`.

### Распределение 12 таблиц
- **Наша часть (4 таблицы — создаются миграциями `database/migrations/mysql_schema.sql` / `sqlite_schema.sql`)**:
  - `users` — клиенты, владельцы и администраторы
  - `reviews` — отзывы и рейтинги (`user_id`, `venue_id`, `booking_id`)
  - `notifications` — уведомления о статусе бронирования и модерации
  - `admin_logs` — аудит-лог действий администраторов
- **Таблицы других участников команды (подключаются в режиме `INTEGRATION_MODE=database`)**:
  - `venues` (`name_ru`, `name_kg`, `description_ru`, `description_kg`, `city`, `district`, `address`, `capacity_min`, `capacity_max`, `price_per_person`, `status`)
  - `venue_photos`, `venue_categories`, `venue_owners` (`venue_id`, `user_id`)
  - `bookings`, `venue_availability`, `payments`, `favorites`

После объединения всех таблиц в общей MySQL БД можно применить внешние ключи из `database/migrations/mysql_integration_fks.sql`.

## 2. Переключение со Stub на общую БД (`INTEGRATION_MODE=database`)

1. В `.env` укажите параметры вашей общей MySQL БД (для MAMP на Mac порт `8889`, пользователь `root`, пароль `root`):
   ```dotenv
   DB_DRIVER=mysql
   DB_HOST=127.0.0.1
   DB_PORT=8889
   DB_NAME=marriage_hall
   DB_USER=root
   DB_PASS=root
   INTEGRATION_MODE=database
   ```
2. При необходимости скорректируйте маппинг столбцов в `config/integration.php` (`tables.venues`, `tables.bookings`).
3. `Application` автоматически переключится с `StubVenueGateway` / `StubBookingGateway` на `PdoVenueGateway` / `PdoBookingGateway`.

## 3. Двуязычная система (RU / KG)

- Переводы интерфейса лежат в `lang/ru.php` и `lang/kg.php` с одинаковыми ключами.
- Переключатель **RU | KG** находится в правом верхнем углу `includes/header.php` (`?lang=ru` / `?lang=kg`, сохраняется в сессии и cookie).
- Хелперы из `includes/language.php`:
  - `t('key', ['param' => 'value'])` — перевод строки интерфейса.
  - `localized($venueRow, 'name')` — выбор `name_ru` или `name_kg` из записи БД.

## 4. Использование `includes/header.php`, `includes/footer.php` и `ModuleBridge`

Любая страница команды (`client/venues.php`, `booking/calendar.php`, `owner/dashboard.php`) может подключить:
```php
require_once __DIR__ . '/../includes/bootstrap.php';
$bridge = $app->bridge();
```
Методы `$bridge` (`App\Integration\ModuleBridge`):
- `currentUser(): ?array`
- `isAuthenticated(): bool`
- `hasRole(string $role): bool`
- `onBookingStatusChanged(int $userId, int $bookingId, string $oldStatus, string $newStatus, string $venueName, ?string $reason = null): int`
- `getVenueRating(int $venueId): array`
- `getRatingsForVenues(array $venueIds): array`

## 5. AJAX / Fetch эндпоинты

- `GET|POST /api/notifications.php` — список и управление уведомлениями (`action=mark_read|mark_all_read|delete`).
- `POST /api/bookings.php` — отмена бронирования (`action=cancel`, `booking_id`, `reason`).
- `GET /api/reviews.php?venue_id=1` — сводный рейтинг площадки.

Для всех `POST`-запросов (включая `fetch`) обязателен CSRF-токен (`_csrf` или заголовок `X-CSRF-Token` из `<meta name="csrf-token">`).
