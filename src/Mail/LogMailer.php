<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * Режим разработки: письма не уходят наружу, а дописываются в файл (по умолчанию storage/mail.log).
 * Удобно для MAMP/локального сервера, где нет настроенного SMTP: ссылку из письма можно открыть прямо из лога.
 */
final class LogMailer implements MailerInterface
{
    public function __construct(private readonly string $logPath)
    {
    }

    public function send(string $to, string $subject, string $body): bool
    {
        $dir = dirname($this->logPath);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return false;
        }

        $entry = sprintf(
            "==== %s ====\nTo: %s\nSubject: %s\n\n%s\n\n",
            date('Y-m-d H:i:s'),
            $to,
            $subject,
            $body
        );

        return @file_put_contents($this->logPath, $entry, FILE_APPEND | LOCK_EX) !== false;
    }
}
