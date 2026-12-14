<?php

declare(strict_types=1);

namespace App\Mail;

interface MailerInterface
{
    /**
     * Отправляет простое текстовое письмо. Возвращает false, если отправить не удалось.
     */
    public function send(string $to, string $subject, string $body): bool;
}
