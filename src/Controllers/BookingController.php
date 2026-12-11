<?php

declare(strict_types=1);

namespace App\Controllers;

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
}