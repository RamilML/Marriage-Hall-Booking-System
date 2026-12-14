<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * Боевой режим: отправка через встроенную функцию PHP mail() (sendmail / SMTP, настроенный в php.ini).
 */
final class NativeMailer implements MailerInterface
{
    public function __construct(
        private readonly string $fromAddress,
        private readonly string $fromName,
    ) {
    }

    public function send(string $to, string $subject, string $body): bool
    {
        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        $fromName = '=?UTF-8?B?' . base64_encode(self::stripNewlines($this->fromName)) . '?=';
        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            'From: ' . $fromName . ' <' . self::stripNewlines($this->fromAddress) . '>',
        ];
        $encodedSubject = '=?UTF-8?B?' . base64_encode(self::stripNewlines($subject)) . '?=';

        return @mail($to, $encodedSubject, $body, implode("\r\n", $headers));
    }

    private static function stripNewlines(string $value): string
    {
        // Защита от внедрения заголовков (header injection)
        return str_replace(["\r", "\n"], '', $value);
    }
}
