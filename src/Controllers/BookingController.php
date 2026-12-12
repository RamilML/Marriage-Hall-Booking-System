<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Exceptions\NotFoundException;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\Translator;
use App\Core\View;
use App\Repositories\BookingRepository;
use App\Services\AuthService;
use App\Services\BookingService;

final class BookingController
{
    public function __construct(
        private readonly View $view,
        private readonly Flash $flash,
        private readonly AuthService $authService,
        private readonly BookingService $service,
        private readonly BookingRepository $repository,
        private readonly Translator $translator,
        private readonly string $baseUrl = '',
    ) {
    }

    public function availability(Request $request): Response
    {
        $venueId = (int) $request->query('venue_id', 0);
        $year = (int) $request->query('year', (int) date('Y'));
        $month = (int) $request->query('month', (int) date('n'));

        if ($venueId <= 0) {
            return Response::json(['ok' => false, 'error' => 'Parameter venue_id is required.'], 400);
        }

        $venue = $this->repository->findVenue($venueId);
        if ($venue === null || ($venue['status'] ?? '') !== 'approved') {
            return Response::json(['ok' => false, 'error' => $this->translator->t('booking.err_venue')], 404);
        }

        $this->service->expireStale();

        $days = $this->service->monthAvailability($venueId, $year, $month);
        if ($days === []) {
            return Response::json(['ok' => false, 'error' => 'Invalid year or month.'], 400);
        }

        return Response::json([
            'ok' => true,
            'venue_id' => $venueId,
            'year' => $year,
            'month' => $month,
            'days' => $days,
        ]);
    }

    public function calendar(Request $request): Response
    {
        $venueId = (int) $request->query('venue_id', 0);
        $user = $this->authService->currentUser();

        if ($venueId <= 0) {
            return Response::html($this->view->render('booking/venues', [
                'pageTitle' => $this->translator->t('booking.pick_title') . ' — ' . $this->translator->t('brand.name'),
                'venues' => $this->repository->approvedVenues(),
            ]));
        }

        $venue = $this->repository->findVenue($venueId);
        if ($venue === null || ($venue['status'] ?? '') !== 'approved') {
            throw new NotFoundException($this->translator->t('booking.err_venue'));
        }

        return Response::html($this->view->render('booking/calendar', [
            'pageTitle' => $this->translator->t('booking.page_title') . ' — ' . $this->translator->localized($venue, 'name'),
            'venue' => $venue,
            'canBook' => $user !== null && ($user['role'] ?? '') === 'client',
            'isGuest' => $user === null,
        ]));
    }

    public function create(Request $request): Response
    {
        $user = $this->authService->currentUser();
        $post = $request->allPost();
        $venueId = (int) ($post['venue_id'] ?? 0);
        $this->service->expireStale();
        
        $result = $this->service->createBooking($user ?? [], $venueId, $post, $request->ip());

        if (!$result['ok']) {
            $this->flash->setErrors($result['errors'] ?? []);
            $this->flash->setOld($post);
            $this->flash->error($result['message'] ?? '');
            return Response::redirect($this->url('/booking/calendar.php?venue_id=' . $venueId));
        }

        $this->flash->success((string) $result['message']);
        return Response::redirect($this->url('/booking/my_bookings.php?id=' . (int) $result['booking_id']));
    }

    private function url(string $path): string
    {
        return rtrim($this->baseUrl, '/') . '/' . ltrim($path, '/');
    }
}