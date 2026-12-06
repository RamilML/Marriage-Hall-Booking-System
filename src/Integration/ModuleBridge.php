<?php

declare(strict_types=1);

namespace App\Integration;

use App\Core\Translator;
use App\Services\AuthService;
use App\Services\NotificationService;
use App\Services\ReviewService;

/**
 * Public facade for teammate modules (`venues`, `venue_owners`, `bookings`, `payments`, etc.).
 */
final class ModuleBridge
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly NotificationService $notificationService,
        private readonly ReviewService $reviewService,
        private readonly Translator $translator,
    ) {
    }

    public function currentUser(): ?array
    {
        return $this->authService->currentUser();
    }

    public function isAuthenticated(): bool
    {
        return $this->authService->currentUser() !== null;
    }

    public function hasRole(string $role): bool
    {
        $user = $this->authService->currentUser();
        return $user !== null && ($user['role'] ?? '') === $role;
    }

    public function translator(): Translator
    {
        return $this->translator;
    }

    public function onBookingStatusChanged(
        int $userId,
        int $bookingId,
        string $oldStatus,
        string $newStatus,
        string $venueName,
        ?string $reason = null
    ): int {
        return $this->notificationService->notifyBookingStatusChanged(
            $userId,
            $bookingId,
            $oldStatus,
            $newStatus,
            $venueName,
            $reason
        );
    }

    /**
     * @return array{average: float, count: int, distribution: array<int, int>}
     */
    public function getVenueRating(int $venueId): array
    {
        return $this->reviewService->getVenueRatingSummary($venueId);
    }

    /**
     * @param array<int, int> $venueIds
     * @return array<int, array{average: float, count: int}>
     */
    public function getRatingsForVenues(array $venueIds): array
    {
        return $this->reviewService->getRatingsForVenues($venueIds);
    }
}
