# ZENTRIX Community

Официальный сайт и веб-кабинет экосистемы ZENTRIX для управления сообществами VK и Telegram.

## Технологии
- PHP 8.0+
- MariaDB 10.6 / MySQL 8 через PDO
- PHPMailer 7.5.0 для SMTP
- Адаптивный HTML/CSS

## Возможности
- Главная страница, регистрация, вход и личный кабинет
- Подтверждение email с одноразовой ссылкой (24 часа)
- Повторная отправка подтверждения
- Восстановление пароля (одноразовая ссылка, 1 час)
- Административная панель: роли и блокировка пользователей
- Журнал событий, CSRF, password_hash, rate limiting

## BindHost: конфигурация
Задать переменные окружения PHP (не коммитить секреты):
- `ZENTRIX_DB_HOST`, `ZENTRIX_DB_NAME`, `ZENTRIX_DB_USER`, `ZENTRIX_DB_PASS`
- `ZENTRIX_APP_KEY` — случайный секрет не менее 32 байт
- `ZENTRIX_BASE_URL` — полный HTTPS URL сайта
- `ZENTRIX_SMTP_HOST`, `ZENTRIX_SMTP_PORT` (обычно 587 или 465)
- `ZENTRIX_SMTP_USER`, `ZENTRIX_SMTP_PASS`
- `ZENTRIX_SMTP_SECURE` — tls или ssl
- `ZENTRIX_MAIL_FROM`, `ZENTRIX_MAIL_FROM_NAME`

После установки файлов выполнить `composer install --no-dev --optimize-autoloader`.
Проверить расширения PHP: pdo_mysql, mbstring, openssl.

Для новой базы импортировать `database/schema.sql).
Для существующей базы сначала сделать резервную копию, затем один раз выполнить `database/migrations/20261224_email_auth.sql`, после чего импортировать недостающие объекты схемы при необходимости. Старые аккаунты останутся неподтверждёнными; пользователь сможет запросить письмо повторно.

До включения Git Deploy закрыть доступ веб-сервера к служебным файлам и каталогам репозитория.

## Первичный администратор
После регистрации и подтверждения email назначить роль через доверенную SQL-консоль:
`UPDATE users SET role = 'admin' WHERE email = 'ВАШ_EMAIL';`

## Проверки
GitHub Actions выполняет PHP lint и интеграционные тесты MariaDB 10.6. Тестовая конфигурация не использует production credentials.
