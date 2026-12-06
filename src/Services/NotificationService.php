<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Exceptions\ForbiddenException;
use App\Core\Exceptions\NotFoundException;
use App\Core\Translator;
use App\Repositories\NotificationRepository;
use App\Repositories\UserRepository;
use App\Security\Sanitizer;

final class NotificationService
{
    public function __construct(
        private readonly NotificationRepository $notifications,
        private readonly UserRepository $users,
        private readonly ?Translator $translator = null,
    ) {
    }

    public function notify(
        int $userId,
        string $type,
        string $title,
        string $message,
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $actionUrl = null
    ): int {
        return $this->notifications->create([
            'user_id' => $userId,
            'type' => Sanitizer::cleanString($type),
            'title' => Sanitizer::cleanString($title),
            'message' => Sanitizer::cleanMultiline($message),
            'related_entity_type' => $entityType,
            'related_entity_id' => $entityId,
            'action_url' => Sanitizer::safeActionUrl($actionUrl),
            'is_read' => 0,
        ]);
    }

    public function notifyBookingStatusChanged(
        int $userId,
        int $bookingId,
        string $oldStatus,
        string $newStatus,
        string $venueName,
        ?string $reason = null
    ): int {
        $oldLabel = $this->statusLabel($oldStatus);
        $newLabel = $this->statusLabel($newStatus);

        $title = "Статус бронирования #{$bookingId} изменён: {$newLabel}";
        $message = "Заявка #{$bookingId} в зале «{$venueName}» переведена из статуса «{$oldLabel}» в статус «{$newLabel}».";
        if ($reason !== null && trim($reason) !== '') {
            $message .= "\nКомментарий: " . Sanitizer::cleanMultiline($reason);
        }

        return $this->notify(
            $userId,
            'booking_status',
            $title,
            $message,
            'booking',
            $bookingId,
            '/booking/my_bookings.php?id=' . $bookingId
        );
    }

    public function notifyBookingCancelled(int $clientId, ?int $ownerId, array $booking, string $reason): void
    {
        $bookingId = (int) ($booking['id'] ?? 0);
        $venueName = $this->venueTitle($booking);
        $eventDate = (string) ($booking['event_date'] ?? '');

        $this->notify(
            $clientId,
            'booking_cancelled',
            "Бронирование #{$bookingId} отменено",
            "Вы отменили бронирование #{$bookingId} в «{$venueName}» (дата: {$eventDate}).\nПричина: {$reason}",
            'booking',
            $bookingId,
            '/booking/my_bookings.php?id=' . $bookingId
        );

        if ($ownerId !== null && $ownerId > 0 && $ownerId !== $clientId && $this->users->findById($ownerId) !== null) {
            $this->notify(
                $ownerId,
                'booking_cancelled_owner',
                "Клиент отменил бронь #{$bookingId}",
                "Клиент отменил бронирование #{$bookingId} в вашем заведении «{$venueName}» (дата: {$eventDate}).\nПричина: {$reason}",
                'booking',
                $bookingId,
                '/client/notifications.php'
            );
        }
    }

    public function notifyVenueModeration(int $ownerId, array $venue, string $newStatus, ?string $reason = null): ?int
    {
        if ($ownerId <= 0 || $this->users->findById($ownerId) === null) {
            return null;
        }

        $name = $this->venueTitle($venue);
        $id = (int) ($venue['id'] ?? 0);

        if ($newStatus === 'approved') {
            $title = "Ресторан «{$name}» одобрен";
            $message = "Поздравляем! Ваша площадка «{$name}» прошла проверку администратора и теперь доступна клиентам для бронирования.";
        } elseif ($newStatus === 'rejected') {
            $title = "Ресторан «{$name}» отклонён";
            $message = "Заявка на публикацию ресторана «{$name}» отклонена администратором."
                . ($reason ? "\nПричина: {$reason}" : '');
        } else {
            $title = "Статус ресторана «{$name}» обновлён";
            $message = "Площадка «{$name}» возвращена на повторную проверку администратором.";
        }

        return $this->notify(
            $ownerId,
            'venue_moderation',
            $title,
            $message,
            'venue',
            $id,
            '/client/reviews.php?venue_id=' . $id
        );
    }

    public function notifyNewReview(int $ownerId, array $venue, int $rating, string $reviewerName): ?int
    {
        if ($ownerId <= 0 || $this->users->findById($ownerId) === null) {
            return null;
        }

        $venueId = (int) ($venue['id'] ?? 0);
        $name = $this->venueTitle($venue);

        return $this->notify(
            $ownerId,
            'new_review',
            "Новый отзыв о «{$name}» ({$rating}/5)",
            "Клиент {$reviewerName} оставил отзыв с оценкой {$rating} из 5 для вашего заведения «{$name}».",
            'venue',
            $venueId,
            '/client/reviews.php?venue_id=' . $venueId
        );
    }

    public function notifyAccountChange(int $userId, string $title, string $message): int
    {
        return $this->notify($userId, 'account_security', $title, $message, 'user', $userId, '/client/profile.php');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getUserNotifications(int $userId, bool $unreadOnly = false): array
    {
        return $this->notifications->findByUser($userId, $unreadOnly);
    }

    public function countUnread(int $userId): int
    {
        return $this->notifications->countUnread($userId);
    }

    public function markRead(int $notificationId, int $userId): void
    {
        $notification = $this->notifications->findById($notificationId);
        if ($notification === null) {
            throw new NotFoundException('Уведомление не найдено.');
        }

        if ((int) $notification['user_id'] !== $userId) {
            throw new ForbiddenException('Вы не можете изменять чужое уведомление.');
        }

        $this->notifications->markAsRead($notificationId, $userId, date('Y-m-d H:i:s'));
    }

    public function markAllRead(int $userId): void
    {
        $this->notifications->markAllAsRead($userId, date('Y-m-d H:i:s'));
    }

    public function delete(int $notificationId, int $userId): void
    {
        $notification = $this->notifications->findById($notificationId);
        if ($notification === null) {
            throw new NotFoundException('Уведомление не найдено.');
        }

        if ((int) $notification['user_id'] !== $userId) {
            throw new ForbiddenException('Вы не можете удалить чужое уведомление.');
        }

        $this->notifications->delete($notificationId, $userId);
    }

    private function statusLabel(string $status): string
    {
        if ($this->translator !== null) {
            return $this->translator->t('status.' . $status);
        }
        return match ($status) {
            'pending' => 'Ожидает подтверждения',
            'confirmed' => 'Подтверждено',
            'completed' => 'Завершено',
            'cancelled' => 'Отменено',
            'rejected' => 'Отклонено',
            default => $status,
        };
    }

    private function venueTitle(array $row): string
    {
        if ($this->translator !== null) {
            $name = $this->translator->localized($row, 'venue_name');
            if ($name !== '') {
                return $name;
            }
            $name = $this->translator->localized($row, 'name');
            if ($name !== '') {
                return $name;
            }
        }
        return (string) ($row['venue_name_ru'] ?? $row['name_ru'] ?? $row['name'] ?? 'Ресторан');
    }
}
