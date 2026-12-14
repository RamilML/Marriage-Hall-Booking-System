<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Exceptions\NotFoundException;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\Translator;
use App\Core\View;
use App\Repositories\OwnerRepository;
use App\Services\AuthService;
use App\Services\OwnerBookingService;
use App\Services\OwnerVenueService;
use App\Services\VenuePhotoService;
use DateTimeImmutable;

/**
 * Кабинет владельца заведения (участник № 3).
 * Все маршруты /owner/* защищены guard-ом 'owner' (роль restaurant_owner).
 */
final class OwnerController
{
    private const BOOKING_STATUSES = ['pending', 'confirmed', 'completed', 'cancelled', 'rejected'];

    public function __construct(
        private readonly View $view,
        private readonly Flash $flash,
        private readonly AuthService $authService,
        private readonly OwnerVenueService $venues,
        private readonly VenuePhotoService $photos,
        private readonly OwnerBookingService $bookings,
        private readonly OwnerRepository $repository,
        private readonly Translator $translator,
        private readonly string $baseUrl = '',
    ) {
    }

    // ------------------------------------------------------------------
    // Регистрация владельца
    // ------------------------------------------------------------------

    public function showRegister(Request $request): Response
    {
        return Response::html($this->view->render('owner/register', [
            'pageTitle' => $this->t('owner.register_title') . ' — ' . $this->t('brand.name'),
        ]));
    }

    public function register(Request $request): Response
    {
        $post = $request->allPost();
        $result = $this->authService->registerClient($post, $request->ip(), 'restaurant_owner');

        if (!$result['ok']) {
            $this->flash->setErrors($result['errors'] ?? []);
            $this->flash->setOld($post);
            $this->flash->error($result['message'] ?? $this->t('owner.register_failed'));
            return Response::redirect($this->url('/owner/register.php'));
        }

        $this->flash->success($this->t('owner.registered_msg'));
        return Response::redirect($this->url('/owner/dashboard.php'));
    }

    // ------------------------------------------------------------------
    // Дашборд
    // ------------------------------------------------------------------

    public function dashboard(Request $request): Response
    {
        $owner = $this->owner();
        $ownerId = (int) $owner['id'];

        $venues = $this->repository->venuesByOwner($ownerId);
        $venueCounts = ['total' => count($venues), 'pending' => 0, 'approved' => 0, 'rejected' => 0];
        foreach ($venues as $v) {
            $st = (string) ($v['status'] ?? 'pending');
            if (isset($venueCounts[$st])) {
                $venueCounts[$st]++;
            }
        }

        $now = date('Y-m-d H:i:s');
        $upcoming = array_values(array_filter(
            $this->repository->bookingsForOwner($ownerId, 'confirmed', null, 200),
            static fn(array $b): bool => (string) $b['event_date'] >= $now
        ));
        usort($upcoming, static fn(array $a, array $b): int => strcmp((string) $a['event_date'], (string) $b['event_date']));

        return Response::html($this->view->render('owner/dashboard', [
            'pageTitle' => $this->t('owner.dash_title') . ' — ' . $this->t('brand.name'),
            'venues' => $venues,
            'venueCounts' => $venueCounts,
            'bookingCounts' => $this->repository->countBookingsByStatus($ownerId),
            'pendingBookings' => $this->repository->bookingsForOwner($ownerId, 'pending', null, 5),
            'upcomingBookings' => array_slice($upcoming, 0, 5),
        ]));
    }

    // ------------------------------------------------------------------
    // Залы
    // ------------------------------------------------------------------

    public function venues(Request $request): Response
    {
        $owner = $this->owner();

        return Response::html($this->view->render('owner/venues', [
            'pageTitle' => $this->t('owner.venues_title') . ' — ' . $this->t('brand.name'),
            'venues' => $this->repository->venuesByOwner((int) $owner['id']),
        ]));
    }

    public function venueForm(Request $request): Response
    {
        $owner = $this->owner();
        $id = (int) $request->query('id', 0);
        $venue = $id > 0 ? $this->venues->requireOwnedVenue($owner, $id) : null;

        return Response::html($this->view->render('owner/venue_form', [
            'pageTitle' => $this->t($venue === null ? 'owner.form_new_title' : 'owner.form_edit_title') . ' — ' . $this->t('brand.name'),
            'venue' => $venue,
            'categories' => $this->repository->categories(),
        ]));
    }

    public function saveVenue(Request $request): Response
    {
        $owner = $this->owner();
        $post = $request->allPost();
        $id = (int) ($post['id'] ?? 0);

        $result = $id > 0
            ? $this->venues->update($owner, $id, $post)
            : $this->venues->create($owner, $post, $request->ip());

        if (!$result['ok']) {
            $this->flash->setErrors($result['errors'] ?? []);
            $this->flash->setOld($post);
            $this->flash->error((string) ($result['message'] ?? ''));
            return Response::redirect($this->url('/owner/venue_edit.php' . ($id > 0 ? '?id=' . $id : '')));
        }

        $this->flash->success((string) $result['message']);

        // Новый зал: сразу ведём на загрузку фотографий.
        if ($id === 0) {
            return Response::redirect($this->url('/owner/photos.php?venue_id=' . (int) $result['venue_id']));
        }
        return Response::redirect($this->url('/owner/venues.php'));
    }

    // ------------------------------------------------------------------
    // Фотографии
    // ------------------------------------------------------------------

    public function photos(Request $request): Response
    {
        $owner = $this->owner();
        $venueId = (int) $request->query('venue_id', 0);
        $venue = $this->venues->requireOwnedVenue($owner, $venueId);

        return Response::html($this->view->render('owner/photos', [
            'pageTitle' => $this->t('owner.photos_title') . ' — ' . $this->t('brand.name'),
            'venue' => $venue,
            'photos' => $this->repository->photos($venueId),
            'maxPhotos' => VenuePhotoService::MAX_PER_VENUE,
            'maxMb' => VenuePhotoService::effectiveMaxMb(),
        ]));
    }

    public function handlePhotoPost(Request $request): Response
    {
        $owner = $this->owner();
        $venueId = (int) $request->post('venue_id', 0);
        $action = (string) $request->post('action', '');
        $back = Response::redirect($this->url('/owner/photos.php?venue_id=' . $venueId));

        switch ($action) {
            case 'upload':
                $result = $this->photos->addPhotos(
                    $owner,
                    $venueId,
                    $request->files('photos'),
                    (string) $request->post('caption_ru', ''),
                    (string) $request->post('caption_kg', '')
                );
                if ($result['added'] > 0) {
                    $this->flash->success($result['message']);
                }
                foreach ($result['errors'] as $error) {
                    $this->flash->error($error);
                }
                break;

            case 'main':
                $this->photos->setMain($owner, $venueId, (int) $request->post('photo_id', 0));
                $this->flash->success($this->t('owner.photo_main_ok'));
                break;

            case 'delete':
                $this->photos->delete($owner, $venueId, (int) $request->post('photo_id', 0));
                $this->flash->success($this->t('owner.photo_deleted'));
                break;

            default:
                $this->venues->requireOwnedVenue($owner, $venueId);
                $this->flash->error($this->t('owner.err_action'));
        }

        return $back;
    }

    // ------------------------------------------------------------------
    // Заявки
    // ------------------------------------------------------------------

    public function bookings(Request $request): Response
    {
        $owner = $this->owner();
        $ownerId = (int) $owner['id'];

        $status = (string) $request->query('status', '');
        if (!in_array($status, self::BOOKING_STATUSES, true)) {
            $status = '';
        }

        $venueId = (int) $request->query('venue_id', 0);
        if ($venueId > 0) {
            $this->venues->requireOwnedVenue($owner, $venueId);
        }

        return Response::html($this->view->render('owner/bookings', [
            'pageTitle' => $this->t('owner.bookings_title') . ' — ' . $this->t('brand.name'),
            'bookings' => $this->repository->bookingsForOwner($ownerId, $status, $venueId > 0 ? $venueId : null),
            'counts' => $this->repository->countBookingsByStatus($ownerId),
            'statusFilter' => $status,
            'venueFilter' => $venueId,
            'ownerVenues' => $this->repository->venuesByOwner($ownerId),
            'nowStamp' => date('Y-m-d H:i:s'),
        ]));
    }

    public function handleBookingPost(Request $request): Response
    {
        $owner = $this->owner();
        $bookingId = (int) $request->post('booking_id', 0);
        $action = (string) $request->post('action', '');

        $result = match ($action) {
            'confirm' => $this->bookings->confirm($owner, $bookingId),
            'reject' => $this->bookings->reject($owner, $bookingId, (string) $request->post('reason', '')),
            'complete' => $this->bookings->complete($owner, $bookingId),
            default => ['ok' => false, 'message' => $this->t('owner.err_action')],
        };

        if ($result['ok']) {
            $this->flash->success($result['message']);
        } else {
            $this->flash->error($result['message']);
        }

        $status = (string) $request->post('return_status', '');
        $query = in_array($status, self::BOOKING_STATUSES, true) ? '?status=' . $status : '';
        return Response::redirect($this->url('/owner/bookings.php' . $query));
    }

    // ------------------------------------------------------------------
    // Календарь доступности
    // ------------------------------------------------------------------

    public function calendar(Request $request): Response
    {
        $owner = $this->owner();
        $venues = $this->repository->venuesByOwner((int) $owner['id']);

        if ($venues === []) {
            $this->flash->warning($this->t('owner.cal_need_venue'));
            return Response::redirect($this->url('/owner/venue_edit.php'));
        }

        $venueId = (int) $request->query('venue_id', 0);
        if ($venueId <= 0) {
            $venueId = (int) $venues[0]['id'];
        }

        $month = $request->query('month');
        $view = $this->venues->monthView($owner, $venueId, is_string($month) ? $month : null);

        return Response::html($this->view->render('owner/calendar', [
            'pageTitle' => $this->t('owner.cal_title') . ' — ' . $this->t('brand.name'),
            'ownerVenues' => $venues,
            'cal' => $view,
            'today' => (new DateTimeImmutable('today'))->format('Y-m-d'),
        ]));
    }

    public function handleCalendarPost(Request $request): Response
    {
        $owner = $this->owner();
        $venueId = (int) $request->post('venue_id', 0);
        $month = (string) $request->post('month', '');
        $days = $request->post('days', []);
        $block = (string) $request->post('action', '') === 'block';

        $result = $this->venues->setBlocked(
            $owner,
            $venueId,
            is_array($days) ? array_values($days) : [],
            $block,
            (string) $request->post('note', '')
        );

        if ($result['ok']) {
            $this->flash->success($result['message']);
        } else {
            $this->flash->error($result['message']);
        }

        $query = '?venue_id=' . $venueId . (preg_match('/^\d{4}-\d{2}$/', $month) === 1 ? '&month=' . $month : '');
        return Response::redirect($this->url('/owner/calendar.php' . $query));
    }

    // ------------------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    private function owner(): array
    {
        $user = $this->authService->currentUser();
        if ($user === null || ($user['role'] ?? '') !== 'restaurant_owner') {
            throw new NotFoundException($this->t('error.not_found'));
        }
        return $user;
    }

    private function t(string $key, array $params = []): string
    {
        return $this->translator->t($key, $params);
    }

    private function url(string $path): string
    {
        return rtrim($this->baseUrl, '/') . '/' . ltrim($path, '/');
    }
}