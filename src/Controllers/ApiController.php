<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Translator;
use App\Services\AuthService;
use App\Services\BookingCancellationService;
use App\Services\NotificationService;
use App\Services\ReviewService;

final class ApiController
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly NotificationService $notifications,
        private readonly BookingCancellationService $cancellationService,
        private readonly ReviewService $reviewService,
        private readonly Translator $translator,
    ) {
    }

    public function notifications(Request $request): Response
    {
        $user = $this->authService->currentUser();
        $userId = (int) $user['id'];

        if ($request->isPost()) {
            $action = (string) $request->post('action', '');
            $id = (int) $request->post('id', 0);

            if ($action === 'mark_read' && $id > 0) {
                $this->notifications->markRead($id, $userId);
                return Response::json([
                    'ok' => true,
                    'unread_count' => $this->notifications->countUnread($userId),
                    'message' => $this->translator->t('notif.marked_read'),
                ]);
            }

            if ($action === 'mark_all_read') {
                $this->notifications->markAllRead($userId);
                return Response::json([
                    'ok' => true,
                    'unread_count' => 0,
                    'message' => $this->translator->t('notif.marked_all'),
                ]);
            }

            if ($action === 'delete' && $id > 0) {
                $this->notifications->delete($id, $userId);
                return Response::json([
                    'ok' => true,
                    'unread_count' => $this->notifications->countUnread($userId),
                    'message' => $this->translator->t('notif.deleted'),
                ]);
            }

            return Response::json(['ok' => false, 'error' => 'Unsupported notification action.'], 400);
        }

        $unreadOnly = $request->query('filter') === 'unread';
        return Response::json([
            'ok' => true,
            'unread_count' => $this->notifications->countUnread($userId),
            'items' => $this->notifications->getUserNotifications($userId, $unreadOnly),
        ]);
    }

    public function bookings(Request $request): Response
    {
        $user = $this->authService->currentUser();
        $userId = (int) $user['id'];

        $action = (string) $request->post('action', '');
        if ($action !== 'cancel') {
            return Response::json(['ok' => false, 'error' => 'Unsupported booking action.'], 400);
        }

        $bookingId = (int) $request->post('booking_id', 0);
        $reason = (string) $request->post('reason', '');

        $result = $this->cancellationService->cancelBooking($bookingId, $userId, $reason, $request->ip());
        if (!$result['ok']) {
            return Response::json([
                'ok' => false,
                'error' => $result['message'] ?? 'Не удалось отменить бронирование.',
                'errors' => $result['errors'] ?? [],
            ], 422);
        }

        return Response::json([
            'ok' => true,
            'booking' => $result['booking'] ?? null,
            'message' => $this->translator->t('bookings.cancel_success', ['id' => $bookingId]),
        ]);
    }

    public function reviews(Request $request): Response
    {
        $venueId = (int) $request->query('venue_id', 0);
        if ($venueId <= 0) {
            return Response::json(['ok' => false, 'error' => 'Parameter venue_id is required.'], 400);
        }

        return Response::json([
            'ok' => true,
            'venue_id' => $venueId,
            'summary' => $this->reviewService->getVenueRatingSummary($venueId),
        ]);
    }
}
