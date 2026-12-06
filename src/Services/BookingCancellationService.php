<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\BookingGatewayInterface;
use App\Contracts\VenueGatewayInterface;
use App\Core\Exceptions\ForbiddenException;
use App\Core\Exceptions\NotFoundException;
use App\Core\Translator;
use App\Security\RateLimiter;
use App\Security\Sanitizer;
use App\Security\Validator;
use DateTimeImmutable;

final class BookingCancellationService
{
    private const CANCELLABLE_STATUSES = ['pending', 'confirmed'];

    public function __construct(
        private readonly BookingGatewayInterface $bookings,
        private readonly VenueGatewayInterface $venues,
        private readonly NotificationService $notifications,
        private readonly RateLimiter $rateLimiter,
        private readonly int $minHoursBeforeEvent = 72,
        private readonly ?Translator $translator = null,
    ) {
    }

    /**
     * @return array{allowed: bool, reason: string, hours_remaining: float, deadline: string}
     */
    public function evaluatePolicy(array $booking, int $userId, ?DateTimeImmutable $now = null): array
    {
        $now ??= new DateTimeImmutable('now');

        if ((int) ($booking['user_id'] ?? 0) !== $userId) {
            return [
                'allowed' => false,
                'reason' => $this->tr('cancel_policy.not_owner', 'Вы можете управлять только собственными бронированиями.'),
                'hours_remaining' => 0.0,
                'deadline' => '',
            ];
        }

        $status = (string) ($booking['status'] ?? '');
        if (!in_array($status, self::CANCELLABLE_STATUSES, true)) {
            $msg = match ($status) {
                'cancelled' => $this->tr('cancel_policy.already_cancelled', 'Эта заявка уже отменена.'),
                'completed' => $this->tr('cancel_policy.completed', 'Завершённое мероприятие нельзя отменить.'),
                'rejected' => $this->tr('cancel_policy.rejected', 'Отклонённая заявка не подлежит отмене.'),
                default => $this->tr('cancel_policy.invalid_status', 'Текущий статус заявки не допускает отмену.'),
            };

            return [
                'allowed' => false,
                'reason' => $msg,
                'hours_remaining' => 0.0,
                'deadline' => '',
            ];
        }

        try {
            $eventDate = new DateTimeImmutable((string) ($booking['event_date'] ?? 'now'));
        } catch (\Throwable) {
            return [
                'allowed' => false,
                'reason' => $this->tr('cancel_policy.invalid_date', 'Некорректная дата мероприятия в заявке.'),
                'hours_remaining' => 0.0,
                'deadline' => '',
            ];
        }

        $secondsRemaining = $eventDate->getTimestamp() - $now->getTimestamp();
        $hoursRemaining = round($secondsRemaining / 3600, 1);
        $deadline = $eventDate->modify('-' . $this->minHoursBeforeEvent . ' hours')->format('d.m.Y H:i');

        if ($secondsRemaining < $this->minHoursBeforeEvent * 3600) {
            $days = intdiv($this->minHoursBeforeEvent, 24);
            return [
                'allowed' => false,
                'reason' => $this->tr(
                    'cancel_policy.too_late',
                    "Отмена возможна не позднее чем за {$this->minHoursBeforeEvent} ч. ({$days} дн.) до мероприятия. Крайний срок истёк ({$deadline}).",
                    ['hours' => $this->minHoursBeforeEvent, 'days' => $days, 'deadline' => $deadline]
                ),
                'hours_remaining' => $hoursRemaining,
                'deadline' => $deadline,
            ];
        }

        return [
            'allowed' => true,
            'reason' => $this->tr('cancel_policy.allowed_until', "Бесплатная отмена доступна до {$deadline}.", ['deadline' => $deadline]),
            'hours_remaining' => $hoursRemaining,
            'deadline' => $deadline,
        ];
    }

    /**
     * @return array{ok: bool, errors?: array<string, string>, message?: string, booking?: array<string, mixed>}
     */
    public function cancelBooking(
        int $bookingId,
        int $userId,
        string $reason,
        string $ip,
        ?DateTimeImmutable $now = null
    ): array {
        $now ??= new DateTimeImmutable('now');

        $booking = $this->bookings->findById($bookingId);
        if ($booking === null) {
            throw new NotFoundException('Бронирование не найдено.');
        }

        if ((int) ($booking['user_id'] ?? 0) !== $userId) {
            throw new ForbiddenException('У вас нет прав на отмену этого бронирования.');
        }

        $rateKey = 'cancel:' . $userId . ':' . $ip;
        if ($this->rateLimiter->tooManyAttempts($rateKey, 10, 600)) {
            return [
                'ok' => false,
                'errors' => ['reason' => 'Слишком много запросов на отмену. Попробуйте чуть позже.'],
                'message' => 'Слишком много запросов на отмену.',
            ];
        }

        $policy = $this->evaluatePolicy($booking, $userId, $now);
        if (!$policy['allowed']) {
            return [
                'ok' => false,
                'errors' => ['reason' => $policy['reason']],
                'message' => $policy['reason'],
            ];
        }

        $cleanReason = Sanitizer::cleanMultiline($reason);
        $validator = new Validator($this->translator);
        if (!$validator->validate(['reason' => $cleanReason], [
            'reason' => ['required', 'min:5', 'max:500'],
        ], ['reason' => $this->tr('bookings.cancel_reason_label', 'Причина отмены')])) {
            return [
                'ok' => false,
                'errors' => $validator->errors(),
                'message' => $validator->firstError() ?? 'Укажите причину отмены.',
            ];
        }

        $this->rateLimiter->hit($rateKey, 600);

        $cancelledAt = $now->format('Y-m-d H:i:s');
        $ok = $this->bookings->cancel($bookingId, $cleanReason, $cancelledAt);
        if (!$ok) {
            return [
                'ok' => false,
                'message' => 'Не удалось обновить статус бронирования.',
            ];
        }

        $venue = $this->venues->findById((int) ($booking['venue_id'] ?? 0));
        $ownerId = $venue !== null ? (int) ($venue['owner_id'] ?? 0) : null;

        $this->notifications->notifyBookingCancelled($userId, $ownerId, $booking, $cleanReason);

        return [
            'ok' => true,
            'booking' => $this->bookings->findById($bookingId) ?? $booking,
        ];
    }

    public function minHoursBeforeEvent(): int
    {
        return $this->minHoursBeforeEvent;
    }

    /**
     * @param array<string, string|int|float> $params
     */
    private function tr(string $key, string $fallback, array $params = []): string
    {
        return $this->translator !== null ? $this->translator->t($key, $params) : $fallback;
    }
}
