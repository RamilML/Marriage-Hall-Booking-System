<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\BookingGatewayInterface;
use App\Contracts\VenueGatewayInterface;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\Translator;
use App\Core\View;
use App\Repositories\AdminLogRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\UserRepository;
use App\Services\AdminService;
use App\Services\AuthService;

final class AdminController
{
    public function __construct(
        private readonly View $view,
        private readonly Flash $flash,
        private readonly AuthService $authService,
        private readonly AdminService $adminService,
        private readonly UserRepository $users,
        private readonly ReviewRepository $reviews,
        private readonly AdminLogRepository $logs,
        private readonly VenueGatewayInterface $venues,
        private readonly BookingGatewayInterface $bookings,
        private readonly string $integrationMode,
        private readonly Translator $translator,
        private readonly string $baseUrl = '',
    ) {
    }

    public function dashboard(Request $request): Response
    {
        $stats = $this->adminService->getDashboardStats();

        return Response::html($this->view->render('admin/dashboard', [
            'pageTitle' => $this->translator->t('admin.title') . ' — ' . $this->translator->t('brand.name'),
            'stats' => $stats,
        ]));
    }

    public function venues(Request $request): Response
    {
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $items = $this->venues->findAll($status !== '' ? $status : null, $search !== '' ? $search : null);
        $counts = $this->venues->countByStatus();

        $owners = [];
        foreach ($items as $item) {
            $oid = (int) ($item['owner_id'] ?? 0);
            if ($oid > 0 && !isset($owners[$oid])) {
                $owners[$oid] = $this->users->findById($oid);
            }
        }

        return Response::html($this->view->render('admin/venues', [
            'pageTitle' => $this->translator->t('admin.venues_title') . ' — ' . $this->translator->t('admin.title'),
            'venues' => $items,
            'counts' => $counts,
            'owners' => $owners,
            'statusFilter' => $status,
            'search' => $search,
        ]));
    }

    public function moderateVenue(Request $request): Response
    {
        $admin = $this->authService->currentUser();
        $venueId = (int) $request->post('venue_id', 0);
        $decision = (string) $request->post('decision', '');
        $reason = (string) $request->post('reason', '');

        $result = $this->adminService->moderateVenue(
            (int) $admin['id'],
            $venueId,
            $decision,
            $reason,
            $request->ip(),
            $request->userAgent()
        );

        if (!$result['ok']) {
            $this->flash->error($result['message'] ?? 'Не удалось выполнить модерацию.');
        } else {
            $this->flash->success($this->translator->t('admin.venues_moderated'));
        }

        return Response::redirect($this->url('/admin/venues.php'));
    }

    public function users(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $role = trim((string) $request->query('role', ''));
        $status = trim((string) $request->query('status', ''));
        $page = max(1, (int) $request->query('page', 1));

        $result = $this->users->searchPaginated(
            $q !== '' ? $q : null,
            $role !== '' ? $role : null,
            $status !== '' ? $status : null,
            $page,
            20
        );

        return Response::html($this->view->render('admin/users', [
            'pageTitle' => $this->translator->t('admin.users_title') . ' — ' . $this->translator->t('admin.title'),
            'users' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'perPage' => $result['per_page'],
            'q' => $q,
            'roleFilter' => $role,
            'statusFilter' => $status,
            'counts' => $this->users->countByStatusAndRole(),
        ]));
    }

    public function handleUserPost(Request $request): Response
    {
        $action = (string) $request->post('action', '');
        if ($action === 'create') {
            return $this->createUser($request);
        }
        if ($action === 'role') {
            return $this->changeUserRole($request);
        }
        if ($action === 'status') {
            return $this->changeUserStatus($request);
        }

        return Response::redirect($this->url('/admin/users.php'));
    }

    private function createUser(Request $request): Response
    {
        $admin = $this->authService->currentUser();
        $post = $request->allPost();

        $result = $this->adminService->createUser(
            (int) $admin['id'],
            $post,
            $request->ip(),
            $request->userAgent()
        );

        if (!$result['ok']) {
            $this->flash->setErrors($result['errors'] ?? []);
            $this->flash->setOld($post);
            $this->flash->error($result['message'] ?? 'Не удалось создать пользователя.');
        } else {
            $this->flash->success('Пользователь успешно создан.');
        }

        return Response::redirect($this->url('/admin/users.php'));
    }

    private function changeUserRole(Request $request): Response
    {
        $admin = $this->authService->currentUser();
        $targetId = (int) $request->post('user_id', 0);
        $newRole = (string) $request->post('role', '');

        $result = $this->adminService->changeUserRole(
            (int) $admin['id'],
            $targetId,
            $newRole,
            $request->ip(),
            $request->userAgent()
        );

        if (!$result['ok']) {
            $this->flash->error($result['message'] ?? 'Не удалось изменить роль.');
        } else {
            $this->flash->success('Роль пользователя обновлена.');
        }

        return Response::redirect($this->url('/admin/users.php'));
    }

    private function changeUserStatus(Request $request): Response
    {
        $admin = $this->authService->currentUser();
        $targetId = (int) $request->post('user_id', 0);
        $newStatus = (string) $request->post('status', '');
        $reason = (string) $request->post('reason', '');

        $result = $this->adminService->changeUserStatus(
            (int) $admin['id'],
            $targetId,
            $newStatus,
            $reason,
            $request->ip(),
            $request->userAgent()
        );

        if (!$result['ok']) {
            $this->flash->error($result['message'] ?? 'Не удалось изменить статус пользователя.');
        } else {
            $this->flash->success('Статус пользователя обновлён.');
        }

        return Response::redirect($this->url('/admin/users.php'));
    }

    public function reviews(Request $request): Response
    {
        $status = trim((string) $request->query('status', ''));
        $venueId = (int) $request->query('venue_id', 0);
        $page = max(1, (int) $request->query('page', 1));

        $result = $this->reviews->findAllFiltered(
            $venueId > 0 ? $venueId : null,
            $status !== '' ? $status : null,
            null,
            $page,
            25
        );

        $allVenues = $this->venues->findAll();
        $venueMap = [];
        foreach ($allVenues as $v) {
            $venueMap[(int) $v['id']] = $v;
        }

        return Response::html($this->view->render('admin/reviews', [
            'pageTitle' => $this->translator->t('admin.reviews_title') . ' — ' . $this->translator->t('admin.title'),
            'reviews' => $result['items'],
            'total' => $result['total'],
            'venues' => $allVenues,
            'venueMap' => $venueMap,
            'statusFilter' => $status,
            'venueFilter' => $venueId,
        ]));
    }

    public function moderateReview(Request $request): Response
    {
        $admin = $this->authService->currentUser();
        $reviewId = (int) $request->post('review_id', 0);
        $action = (string) $request->post('action', '');
        $note = (string) $request->post('note', '');

        $result = $this->adminService->moderateReview(
            (int) $admin['id'],
            $reviewId,
            $action,
            $note,
            $request->ip(),
            $request->userAgent()
        );

        if (!$result['ok']) {
            $this->flash->error($result['message'] ?? 'Не удалось выполнить модерацию отзыва.');
        } else {
            $this->flash->success('Отзыв обработан.');
        }

        return Response::redirect($this->url('/admin/reviews.php'));
    }

    public function logs(Request $request): Response
    {
        $action = trim((string) $request->query('action', ''));
        $targetType = trim((string) $request->query('target_type', ''));
        $page = max(1, (int) $request->query('page', 1));

        $result = $this->logs->findFiltered(
            $action !== '' ? $action : null,
            $targetType !== '' ? $targetType : null,
            null,
            $page,
            30
        );

        return Response::html($this->view->render('admin/logs', [
            'pageTitle' => $this->translator->t('admin.logs_title') . ' — ' . $this->translator->t('admin.title'),
            'logs' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'perPage' => $result['per_page'],
            'actions' => $this->logs->getDistinctActions(),
            'actionFilter' => $action,
            'targetTypeFilter' => $targetType,
        ]));
    }

    public function integration(Request $request): Response
    {
        $allBookings = $this->bookings->findAll();

        return Response::html($this->view->render('admin/integration', [
            'pageTitle' => $this->translator->t('admin.integration_title') . ' — ' . $this->translator->t('admin.title'),
            'mode' => $this->integrationMode,
            'bookings' => $allBookings,
        ]));
    }

    public function simulateBookingStatus(Request $request): Response
    {
        $admin = $this->authService->currentUser();
        $bookingId = (int) $request->post('booking_id', 0);
        $newStatus = (string) $request->post('status', '');
        $reason = (string) $request->post('reason', '');

        $result = $this->adminService->simulateBookingStatusChange(
            (int) $admin['id'],
            $bookingId,
            $newStatus,
            $reason,
            $request->ip(),
            $request->userAgent()
        );

        if (!$result['ok']) {
            $this->flash->error($result['message'] ?? 'Не удалось изменить статус бронирования.');
        } else {
            $this->flash->success("Статус бронирования #{$bookingId} изменён, клиенту отправлено уведомление.");
        }

        return Response::redirect($this->url('/admin/integration.php'));
    }

    private function url(string $path): string
    {
        return rtrim($this->baseUrl, '/') . '/' . ltrim($path, '/');
    }
}
