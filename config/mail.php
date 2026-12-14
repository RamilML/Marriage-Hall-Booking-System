<?php

declare(strict_types=1);

return [
    // log  — письма пишутся в storage/mail.log (по умолчанию, для локальной разработки)
    // mail — реальная отправка через PHP mail()
    // null — письма никуда не отправляются
    'driver' => $_ENV['MAIL_DRIVER'] ?? 'log',
    'from_address' => $_ENV['MAIL_FROM_ADDRESS'] ?? 'no-reply@toizal.kg',
    'from_name' => $_ENV['MAIL_FROM_NAME'] ?? ($_ENV['APP_NAME'] ?? 'ТойЗал'),
    'log_path' => $_ENV['MAIL_LOG_PATH'] ?? 'storage/mail.log',
    // Дублировать внутренние уведомления на почту (только для подтверждённых email)
    'notifications' => filter_var($_ENV['MAIL_NOTIFICATIONS'] ?? true, FILTER_VALIDATE_BOOLEAN),
];
