<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\BookingGatewayInterface;
use App\Contracts\VenueGatewayInterface;
use App\Core\Exceptions\NotFoundException;
use App\Core\Translator;
use App\Integration\ModuleBridge;
use App\Repositories\AdminLogRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\UserRepository;
use App\Security\Sanitizer;
use App\Security\Validator;

final class AdminService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly ReviewRepository $reviews,
        private readonly NotificationRepository $notificationRepo,
        private readonly AdminLogRepository $logs,
        private readonly VenueGatewayInterface $venues,
        private readonly BookingGatewayInterface $bookings,
        private readonly NotificationService $notifications,
        private readonly ModuleBridge $bridge,
        private readonly string $integrationMode,
        private readonly ?Translator $translator = null,
    ) {
    }

    public function getDashboardStats(): array
    {
        return [
            'users' => $this->users->countByStatusAndRole(),
            'venues' => $this->venues->countByStatus(),
            'reviews' => $this->reviews->getOverallStats(),
            'notifications_total' => $this->notificationRepo->countAll(),
            'recent_logs' => $this->logs->findRecent(8),
            'pending_venues' => $this->venues->findAll('pending'),
        ];
    }

    /**
     * @return array{ok: bool, message?: string, errors?: array<string, string>}
     */
    public function moderateVenue(
        int $adminId,
        int $venueId,
        string $decision,
        ?string $reason,
        ?string $ip,
        ?string $ua
    ): array {
        $venue = $this->venues->findById($venueId);
        if ($venue === null) {
            throw new NotFoundException('Ресторан не найден.');
        }

        $statusMap = [
            'approve' => 'approved',
            'reject' => 'rejected',
            'pending' => 'pending',
        ];
        if (!isset($statusMap[$decision])) {
            return ['ok' => false, 'message' => 'Недопустимое действие модерации.'];
        }

        $newStatus = $statusMap[$decision];
        $cleanReason = Sanitizer::cleanMultiline($reason ?? '');

        if ($newStatus === 'rejected') {
            $validator = new Validator($this->translator);
            if (!$validator->validate(['reason' => $cleanReason], [
                'reason' => ['required', 'min:5', 'max:500'],
            ], ['reason' => 'Причина отклонения'])) {
                return [
                    'ok' => false,
                    'errors' => $validator->errors(),
                    'message' => $validator->firstError() ?? 'Укажите причину отклонения ресторана.',
                ];
            }
        }

        $oldStatus = (string) ($venue['status'] ?? 'pending');
        $this->venues->updateModerationStatus(
            $venueId,
            $newStatus,
            $newStatus === 'rejected' ? $cleanReason : null,
            $adminId
        );

        $action = match ($newStatus) {
            'approved' => 'venue_approved',
            'rejected' => 'venue_rejected',
            default => 'venue_reset_pending',
        };

        $this->logs->create([
            'admin_id' => $adminId,
            'action' => $action,
            'target_type' => 'venue',
            'target_id' => $venueId,
            'details' => [
                'venue_name' => $venue['name_ru'] ?? $venue['name'] ?? '',
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'reason' => $newStatus === 'rejected' ? $cleanReason : null,
            ],
            'ip_address' => $ip,
            'user_agent' => $ua,
        ]);

        $ownerId = (int) ($venue['owner_id'] ?? 0);
        if ($ownerId > 0) {
            $this->notifications->notifyVenueModeration($ownerId, $venue, $newStatus, $cleanReason);
        }

        return ['ok' => true];
    }

    /**
     * @return array{ok: bool, user?: array<string, mixed>, errors?: array<string, string>, message?: string}
     */
    public function createUser(int $adminId, array $input, ?string $ip, ?string $ua): array
    {
        $clean = [
            'full_name' => Sanitizer::cleanString($input['full_name'] ?? ''),
            'email' => mb_strtolower(Sanitizer::cleanString($input['email'] ?? ''), 'UTF-8'),
            'phone' => Sanitizer::normalizePhone($input['phone'] ?? ''),
            'role' => Sanitizer::cleanString($input['role'] ?? 'client'),
            'password' => (string) ($input['password'] ?? ''),
        ];

        $validator = new Validator($this->translator);
        if (!$validator->validate($clean, [
            'full_name' => ['required', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'phone'],
            'role' => ['required', 'in:client,restaurant_owner,admin'],
            'password' => ['required', 'strong_password', 'max:128'],
        ], [
            'full_name' => 'ФИО',
            'email' => 'Email',
            'phone' => 'Телефон',
            'role' => 'Роль',
            'password' => 'Пароль',
        ])) {
            return [
                'ok' => false,
                'errors' => $validator->errors(),
                'message' => $validator->firstError() ?? 'Проверьте данные нового пользователя.',
            ];
        }

        if ($this->users->findByEmail($clean['email']) !== null) {
            return [
                'ok' => false,
                'errors' => ['email' => 'Пользователь с таким email уже существует.'],
                'message' => 'Пользователь с таким email уже существует.',
            ];
        }

        $newUserId = $this->users->create([
            'full_name' => $clean['full_name'],
            'email' => $clean['email'],
            'phone' => $clean['phone'] !== '' ? $clean['phone'] : null,
            'password_hash' => password_hash($clean['password'], PASSWORD_DEFAULT),
            'role' => $clean['role'],
            'status' => 'active',
        ]);

        $this->logs->create([
            'admin_id' => $adminId,
            'action' => 'user_created',
            'target_type' => 'user',
            'target_id' => $newUserId,
            'details' => [
                'email' => $clean['email'],
                'role' => $clean['role'],
            ],
            'ip_address' => $ip,
            'user_agent' => $ua,
        ]);

        return [
            'ok' => true,
            'user' => $this->users->findById($newUserId) ?? [],
        ];
    }

    /**
     * @return array{ok: bool, message?: string}
     */
    public function changeUserRole(int $adminId, int $targetUserId, string $newRole, ?string $ip, ?string $ua): array
    {
        $target = $this->users->findById($targetUserId);
        if ($target === null) {
            throw new NotFoundException('Пользователь не найден.');
        }

        if (!in_array($newRole, ['client', 'restaurant_owner', 'admin'], true)) {
            return ['ok' => false, 'message' => 'Некорректная роль пользователя.'];
        }

        $oldRole = (string) $target['role'];
        if ($oldRole === $newRole) {
            return ['ok' => true];
        }

        if ($targetUserId === $adminId && $newRole !== 'admin') {
            return ['ok' => false, 'message' => 'Нельзя снять роль администратора с самого себя.'];
        }

        if ($oldRole === 'admin' && $newRole !== 'admin' && ($target['status'] ?? '') === 'active') {
            if ($this->users->countActiveAdmins() <= 1) {
                return ['ok' => false, 'message' => 'В системе должен оставаться хотя бы один активный администратор.'];
            }
        }

        $this->users->updateRole($targetUserId, $newRole);

        $this->logs->create([
            'admin_id' => $adminId,
            'action' => 'user_role_changed',
            'target_type' => 'user',
            'target_id' => $targetUserId,
            'details' => [
                'email' => $target['email'],
                'old_role' => $oldRole,
                'new_role' => $newRole,
            ],
            'ip_address' => $ip,
            'user_agent' => $ua,
        ]);

        $this->notifications->notifyAccountChange(
            $targetUserId,
            'Изменение роли в системе',
            "Администратор изменил вашу роль с «{$oldRole}» на «{$newRole}»."
        );

        return ['ok' => true];
    }

    /**
     * @return array{ok: bool, message?: string}
     */
    public function changeUserStatus(
        int $adminId,
        int $targetUserId,
        string $newStatus,
        ?string $reason,
        ?string $ip,
        ?string $ua
    ): array {
        $target = $this->users->findById($targetUserId);
        if ($target === null) {
            throw new NotFoundException('Пользователь не найден.');
        }

        if (!in_array($newStatus, ['active', 'blocked'], true)) {
            return ['ok' => false, 'message' => 'Некорректный статус пользователя.'];
        }

        if ($targetUserId === $adminId && $newStatus === 'blocked') {
            return ['ok' => false, 'message' => 'Нельзя заблокировать собственную учётную запись.'];
        }

        if (($target['role'] ?? '') === 'admin' && $newStatus === 'blocked' && ($target['status'] ?? '') === 'active') {
            if ($this->users->countActiveAdmins() <= 1) {
                return ['ok' => false, 'message' => 'Нельзя заблокировать последнего активного администратора.'];
            }
        }

        $cleanReason = Sanitizer::cleanString($reason ?? '');
        if ($newStatus === 'blocked' && mb_strlen($cleanReason, 'UTF-8') < 3) {
            return ['ok' => false, 'message' => 'Укажите причину блокировки (минимум 3 символа).'];
        }

        $this->users->updateStatus(
            $targetUserId,
            $newStatus,
            $newStatus === 'blocked' ? $cleanReason : null
        );

        $this->logs->create([
            'admin_id' => $adminId,
            'action' => $newStatus === 'blocked' ? 'user_blocked' : 'user_unblocked',
            'target_type' => 'user',
            'target_id' => $targetUserId,
            'details' => [
                'email' => $target['email'],
                'new_status' => $newStatus,
                'reason' => $newStatus === 'blocked' ? $cleanReason : null,
            ],
            'ip_address' => $ip,
            'user_agent' => $ua,
        ]);

        if ($newStatus === 'blocked') {
            // Войти пользователь уже не сможет, поэтому важна копия на почту (если email подтверждён)
            $this->notifications->notifyAccountBlocked($targetUserId, $cleanReason);
        } else {
            $this->notifications->notifyAccountChange(
                $targetUserId,
                'Аккаунт разблокирован',
                'Администратор восстановил доступ к вашей учётной записи.'
            );
        }

        return ['ok' => true];
    }

    /**
     * @return array{ok: bool, message?: string}
     */
    public function moderateReview(
        int $adminId,
        int $reviewId,
        string $action,
        ?string $note,
        ?string $ip,
        ?string $ua
    ): array {
        $review = $this->reviews->findById($reviewId);
        if ($review === null) {
            throw new NotFoundException('Отзыв не найден.');
        }

        $cleanNote = Sanitizer::cleanString($note ?? '');

        if ($action === 'delete') {
            $this->reviews->delete($reviewId);
            $this->logs->create([
                'admin_id' => $adminId,
                'action' => 'review_deleted',
                'target_type' => 'review',
                'target_id' => $reviewId,
                'details' => [
                    'venue_id' => $review['venue_id'],
                    'author_id' => $review['user_id'],
                    'note' => $cleanNote !== '' ? $cleanNote : null,
                ],
                'ip_address' => $ip,
                'user_agent' => $ua,
            ]);
            return ['ok' => true];
        }

        $statusMap = [
            'publish' => 'published',
            'hide' => 'hidden',
        ];
        if (!isset($statusMap[$action])) {
            return ['ok' => false, 'message' => 'Некорректное действие над отзывом.'];
        }

        $newStatus = $statusMap[$action];
        $this->reviews->moderate($reviewId, $newStatus, $cleanNote !== '' ? $cleanNote : null);

        $this->logs->create([
            'admin_id' => $adminId,
            'action' => $newStatus === 'hidden' ? 'review_hidden' : 'review_published',
            'target_type' => 'review',
            'target_id' => $reviewId,
            'details' => [
                'venue_id' => $review['venue_id'],
                'new_status' => $newStatus,
                'note' => $cleanNote !== '' ? $cleanNote : null,
            ],
            'ip_address' => $ip,
            'user_agent' => $ua,
        ]);

        if ($newStatus === 'hidden') {
            $this->notifications->notify(
                (int) $review['user_id'],
                'review_moderated',
                'Ваш отзыв скрыт модератором',
                'Ваш отзыв #' . $reviewId . ' был скрыт администратором.' . ($cleanNote !== '' ? "\nПричина: {$cleanNote}" : ''),
                'review',
                $reviewId,
                '/client/reviews.php'
            );
        }

        return ['ok' => true];
    }

    /**
     * @return array{ok: bool, message?: string}
     */
    public function simulateBookingStatusChange(
        int $adminId,
        int $bookingId,
        string $newStatus,
        ?string $reason,
        ?string $ip,
        ?string $ua
    ): array {
        $booking = $this->bookings->findById($bookingId);
        if ($booking === null) {
            throw new NotFoundException('Бронирование не найдено.');
        }

        if (!in_array($newStatus, ['pending', 'confirmed', 'completed', 'cancelled', 'rejected'], true)) {
            return ['ok' => false, 'message' => 'Недопустимый статус бронирования.'];
        }

        $oldStatus = (string) ($booking['status'] ?? '');
        $cleanReason = Sanitizer::cleanMultiline($reason ?? '');

        $this->bookings->updateStatus($bookingId, $newStatus, $cleanReason !== '' ? $cleanReason : null);

        $venueName = $this->translator !== null
            ? $this->translator->localized($booking, 'venue_name', 'Ресторан')
            : (string) ($booking['venue_name_ru'] ?? 'Ресторан');

        $this->bridge->onBookingStatusChanged(
            (int) $booking['user_id'],
            $bookingId,
            $oldStatus,
            $newStatus,
            $venueName,
            $cleanReason !== '' ? $cleanReason : null
        );

        $this->logs->create([
            'admin_id' => $adminId,
            'action' => 'integration_booking_status_simulated',
            'target_type' => 'booking',
            'target_id' => $bookingId,
            'details' => [
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'reason' => $cleanReason !== '' ? $cleanReason : null,
            ],
            'ip_address' => $ip,
            'user_agent' => $ua,
        ]);

        return ['ok' => true];
    }
}
