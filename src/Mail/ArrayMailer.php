<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * Хранит письма в памяти. Используется в тестах и при MAIL_DRIVER=null.
 */
final class ArrayMailer implements MailerInterface
{
    /** @var array<int, array{to: string, subject: string, body: string}> */
    private array $sent = [];

    public function send(string $to, string $subject, string $body): bool
    {
        $this->sent[] = ['to' => $to, 'subject' => $subject, 'body' => $body];
        return true;
    }

    /**
     * @return array<int, array{to: string, subject: string, body: string}>
     */
    public function sent(): array
    {
        return $this->sent;
    }

    /**
     * @return array{to: string, subject: string, body: string}|null
     */
    public function last(): ?array
    {
        return $this->sent === [] ? null : $this->sent[array_key_last($this->sent)];
    }

    public function clear(): void
    {
        $this->sent = [];
    }
}
