<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\VenueGatewayInterface;
use App\Core\Exceptions\NotFoundException;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\Translator;
use App\Core\View;
use App\Repositories\ReviewRepository;
use App\Security\Sanitizer;
use App\Services\AuthService;
use App\Services\ReviewService;

final class ReviewController
{
    public function __construct(
        private readonly View $view,
        private readonly Flash $flash,
        private readonly AuthService $authService,
        private readonly ReviewService $reviewService,
        private readonly ReviewRepository $reviewRepo,
        private readonly VenueGatewayInterface $venues,
        private readonly Translator $translator,
        private readonly string $baseUrl = '',
    ) {
    }

    public function index(Request $request): Response
    {
        $venueId = (int) $request->query('venue_id', 0);
        if ($venueId > 0) {
            return $this->byVenue($venueId);
        }

        $allVenues = $this->venues->findAll('approved');
        $venueMap = [];
        $ids = [];
        foreach ($allVenues as $v) {
            $id = (int) $v['id'];
            $venueMap[$id] = $v;
            $ids[] = $id;
        }

        $ratings = $this->reviewService->getRatingsForVenues($ids);
        $reviewsList = $this->reviewRepo->findAllFiltered(null, 'published', null, 1, 50);

        return Response::html($this->view->render('reviews/index', [
            'pageTitle' => $this->translator->t('reviews.title') . ' — ' . $this->translator->t('brand.name'),
            'venues' => $allVenues,
            'venueMap' => $venueMap,
            'ratings' => $ratings,
            'reviews' => $reviewsList['items'],
        ]));
    }

    public function handlePost(Request $request): Response
    {
        $action = (string) $request->post('action', 'create');
        if ($action === 'update') {
            return $this->update($request);
        }
        if ($action === 'delete') {
            return $this->delete($request);
        }
        return $this->store($request);
    }

    private function byVenue(int $venueId): Response
    {
        $venue = $this->venues->findById($venueId);
        if ($venue === null) {
            throw new NotFoundException('Ресторан не найден.');
        }

        $user = $this->authService->currentUser();
        $summary = $this->reviewService->getVenueRatingSummary($venueId);
        $reviewsList = $this->reviewRepo->findByVenue($venueId, true);
        $eligibleBookings = $user !== null
            ? $this->reviewService->getEligibleBookingsForVenue((int) $user['id'], $venueId)
            : [];

        return Response::html($this->view->render('reviews/venue', [
            'pageTitle' => $this->translator->localized($venue, 'name') . ' — ' . $this->translator->t('nav.reviews'),
            'venue' => $venue,
            'summary' => $summary,
            'reviews' => $reviewsList,
            'eligibleBookings' => $eligibleBookings,
            'user' => $user,
        ]));
    }

    private function store(Request $request): Response
    {
        $user = $this->authService->currentUser();
        $post = $request->allPost();
        $redirect = Sanitizer::safeRedirect((string) ($post['redirect_to'] ?? '/client/reviews.php'), '/client/reviews.php');

        $result = $this->reviewService->createReview((int) $user['id'], $post, $request->ip());

        if (!$result['ok']) {
            $this->flash->setErrors($result['errors'] ?? []);
            $this->flash->setOld($post);
            $this->flash->error($result['message'] ?? 'Не удалось опубликовать отзыв.');
            return Response::redirect($this->url($redirect));
        }

        $this->flash->success($this->translator->t('reviews.created_msg'));
        $venueId = (int) ($result['review']['venue_id'] ?? 0);
        if ($venueId > 0) {
            return Response::redirect($this->url('/client/reviews.php?venue_id=' . $venueId));
        }

        return Response::redirect($this->url($redirect));
    }

    private function update(Request $request): Response
    {
        $user = $this->authService->currentUser();
        $post = $request->allPost();
        $reviewId = (int) ($post['review_id'] ?? 0);
        $redirect = Sanitizer::safeRedirect((string) ($post['redirect_to'] ?? '/client/reviews.php'), '/client/reviews.php');

        $result = $this->reviewService->updateOwnReview($reviewId, (int) $user['id'], $post);
        if (!$result['ok']) {
            $this->flash->setErrors($result['errors'] ?? []);
            $this->flash->error($result['message'] ?? 'Не удалось обновить отзыв.');
        } else {
            $this->flash->success($this->translator->t('reviews.updated_msg'));
        }

        return Response::redirect($this->url($redirect));
    }

    private function delete(Request $request): Response
    {
        $user = $this->authService->currentUser();
        $reviewId = (int) $request->post('review_id', 0);
        $redirect = Sanitizer::safeRedirect((string) $request->post('redirect_to', '/client/reviews.php'), '/client/reviews.php');

        $this->reviewService->deleteOwnReview($reviewId, (int) $user['id']);
        $this->flash->info($this->translator->t('reviews.deleted_msg'));
        return Response::redirect($this->url($redirect));
    }

    private function url(string $path): string
    {
        return rtrim($this->baseUrl, '/') . '/' . ltrim($path, '/');
    }
}
