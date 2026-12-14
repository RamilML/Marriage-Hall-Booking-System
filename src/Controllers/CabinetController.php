<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\BookingGatewayInterface;
use App\Contracts\VenueGatewayInterface;
use App\Core\Exceptions\ForbiddenException;
use App\Core\Exceptions\NotFoundException;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\Translator;
use App\Core\View;
use App\Services\AuthService;
use App\Services\BookingCancellationService;
use App\Services\NotificationService;
use App\Services\ReviewService;

final class CabinetController
{
    public function __construct(
        private readonly View $view,
        private readonly Flash $flash,
        private readonly AuthService $authService,
        private readonly BookingGatewayInterface $bookings,
        private readonly VenueGatewayInterface $venues,
        private readonly BookingCancellationService $cancellationService,
        private readonly ReviewService $reviewService,
        private readonly NotificationService $notifications,
        private readonly Translator $translator,
        private readonly string $baseUrl = '',
    ) {
    }

    public function dashboard(Request $request): Response
    {
        $user = $this->authService->currentUser();
        if (($user['role'] ?? '') === 'admin') {
            return Response::redirect($this->url('/admin/dashboard.php'));
        }
        $userId = (int) $user['id'];

        $bookingCounts = $this->bookings->countByUserId($userId);
        $recentBookings = array_slice($this->bookings->findByUserId($userId), 0, 5);
        $recentNotifications = array_slice($this->notifications->getUserNotifications($userId), 0, 5);

        return Response::html($this->view->render('cabinet/dashboard', [
            'pageTitle' => $this->translator->t('cabinet.title') . ' — ' . $this->translator->t('brand.name'),
            'user' => $user,
            'bookingCounts' => $bookingCounts,
            'recentBookings' => $recentBookings,
            'recentNotifications' => $recentNotifications,
        ]));
    }

    public function settings(Request $request): Response
    {
        $user = $this->authService->currentUser();

        return Response::html($this->view->render('cabinet/settings', [
            'pageTitle' => $this->translator->t('cabinet.settings_title') . ' — ' . $this->translator->t('brand.name'),
            'user' => $user,
        ]));
    }

    public function handleProfilePost(Request $request): Response
    {
        $action = (string) $request->post('action', 'profile');
        if ($action === 'password') {
            return $this->updatePassword($request);
        }
        return $this->updateProfile($request);
    }

    public function updateProfile(Request $request): Response
    {
        $user = $this->authService->currentUser();
        $post = $request->allPost();
        $result = $this->authService->updateProfile((int) $user['id'], $post);

        if (!$result['ok']) {
            $this->flash->setErrors($result['errors'] ?? []);
            $this->flash->setOld($post);
            $this->flash->error($result['message'] ?? 'Не удалось обновить профиль.');
        } else {
            $this->flash->success($this->translator->t('cabinet.profile_updated'));
            if (!empty($result['email_changed'])) {
                $this->flash->info($this->translator->t('verify.email_changed'));
            }
        }

        return Response::redirect($this->url('/client/settings.php'));
    }

    public function updatePassword(Request $request): Response
    {
        $user = $this->authService->currentUser();
        $post = $request->allPost();

        $result = $this->authService->changePassword(
            (int) $user['id'],
            (string) ($post['current_password'] ?? ''),
            (string) ($post['new_password'] ?? ''),
            (string) ($post['new_password_confirmation'] ?? '')
        );

        if (!$result['ok']) {
            $this->flash->setErrors($result['errors'] ?? []);
            $this->flash->error($result['message'] ?? 'Не удалось изменить пароль.');
        } else {
            $this->flash->success($this->translator->t('cabinet.password_updated'));
        }

        return Response::redirect($this->url('/client/settings.php'));
    }

    public function bookings(Request $request): Response
    {
        $detailId = (int) $request->query('id', 0);
        if ($detailId > 0) {
            return $this->bookingDetail($detailId);
        }

        $user = $this->authService->currentUser();
        if (($user['role'] ?? '') === 'admin') {
            return Response::redirect($this->url('/admin/dashboard.php'));
        }
        $userId = (int) $user['id'];
        $statusFilter = trim((string) $request->query('status', ''));

        $bookingsList = $this->bookings->findByUserId($userId, $statusFilter !== '' ? $statusFilter : null);
        $counts = $this->bookings->countByUserId($userId);

        $policies = [];
        $reviewEligibility = [];
        foreach ($bookingsList as $booking) {
            $bid = (int) $booking['id'];
            $policies[$bid] = $this->cancellationService->evaluatePolicy($booking, $userId);
            $reviewEligibility[$bid] = $this->reviewService->canReviewBooking($userId, $booking);
        }

        return Response::html($this->view->render('cabinet/bookings', [
            'pageTitle' => $this->translator->t('bookings.title') . ' — ' . $this->translator->t('brand.name'),
            'bookings' => $bookingsList,
            'counts' => $counts,
            'statusFilter' => $statusFilter,
            'policies' => $policies,
            'reviewEligibility' => $reviewEligibility,
        ]));
    }

    public function handleBookingPost(Request $request): Response
    {
        $user = $this->authService->currentUser();
        $userId = (int) $user['id'];
        $post = $request->allPost();
        $bookingId = (int) ($post['booking_id'] ?? $request->query('id', 0));

        $result = $this->cancellationService->cancelBooking(
            $bookingId,
            $userId,
            (string) ($post['reason'] ?? ''),
            $request->ip()
        );

        if (!$result['ok']) {
            $this->flash->setErrors($result['errors'] ?? []);
            $this->flash->setOld($post);
            $this->flash->error($result['message'] ?? 'Не удалось отменить бронирование.');
            return Response::redirect($this->url('/booking/my_bookings.php?id=' . $bookingId));
        }

        $this->flash->success($this->translator->t('bookings.cancel_success', ['id' => $bookingId]));
        return Response::redirect($this->url('/booking/my_bookings.php?id=' . $bookingId));
    }

    private function bookingDetail(int $bookingId): Response
    {
        $user = $this->authService->currentUser();
        $userId = (int) $user['id'];

        $booking = $this->bookings->findById($bookingId);
        if ($booking === null) {
            throw new NotFoundException('Бронирование не найдено.');
        }

        if ((int) ($booking['user_id'] ?? 0) !== $userId && ($user['role'] ?? '') !== 'admin') {
            throw new ForbiddenException('Вы не можете просматривать чужое бронирование.');
        }

        $venue = $this->venues->findById((int) ($booking['venue_id'] ?? 0));
        $policy = $this->cancellationService->evaluatePolicy($booking, (int) $booking['user_id']);
        $reviewEligibility = $this->reviewService->canReviewBooking($userId, $booking);

        return Response::html($this->view->render('cabinet/booking_detail', [
            'pageTitle' => $this->translator->t('bookings.detail_title', ['id' => $bookingId]) . ' — ' . $this->translator->t('brand.name'),
            'booking' => $booking,
            'venue' => $venue,
            'policy' => $policy,
            'reviewEligibility' => $reviewEligibility,
            'isOwnerView' => (int) ($booking['user_id'] ?? 0) === $userId,
        ]));
    }

    private function url(string $path): string
    {
        return rtrim($this->baseUrl, '/') . '/' . ltrim($path, '/');
    }
}
