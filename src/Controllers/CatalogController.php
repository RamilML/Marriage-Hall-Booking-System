<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Exceptions\NotFoundException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Translator;
use App\Core\View;
use App\Repositories\VenueCatalogRepository;
use DateTimeImmutable;

final class CatalogController
{
    public function __construct(
        private readonly View $view,
        private readonly VenueCatalogRepository $catalogRepo,
        private readonly Translator $translator,
        private readonly string $baseUrl,
    ) {
    }

    public function home(Request $request): Response
    {
        $featuredVenues = $this->catalogRepo->search(['verified' => 1], 6);
        if ($featuredVenues === []) {
            $featuredVenues = $this->catalogRepo->search([], 6);
        }

        $categories = $this->catalogRepo->getCategories();
        $geography = $this->catalogRepo->getGeographyHierarchy();
        $regions = $this->catalogRepo->getRegions();
        $cities = $this->catalogRepo->getCities();
        $districts = $this->catalogRepo->getDistricts();

        $html = $this->view->render('home', [
            'pageTitle' => $this->translator->t('brand.name') . ' — ' . $this->translator->t('brand.tagline'),
            'venues' => $featuredVenues,
            'categories' => $categories,
            'geography' => $geography,
            'regions' => $regions,
            'locations' => $cities,
            'cities' => $cities,
            'districts' => $districts,
        ]);

        return Response::html($html);
    }

    public function index(Request $request): Response
    {
        $filters = $this->extractFilters($request);
        $venues = $this->catalogRepo->search($filters, 100);
        $categories = $this->catalogRepo->getCategories();
        $geography = $this->catalogRepo->getGeographyHierarchy();
        $regions = $this->catalogRepo->getRegions();
        $cities = $this->catalogRepo->getCities();
        $districts = $this->catalogRepo->getDistricts();

        $html = $this->view->render('venues/index', [
            'pageTitle' => $this->translator->t('catalog.title') . ' — ' . $this->translator->t('brand.name'),
            'venues' => $venues,
            'filters' => $filters,
            'categories' => $categories,
            'geography' => $geography,
            'regions' => $regions,
            'locations' => $cities,
            'cities' => $cities,
            'districts' => $districts,
        ]);

        return Response::html($html);
    }

    public function show(Request $request): Response
    {
        $id = (int) ($request->query('id') ?? 0);
        if ($id <= 0) {
            throw new NotFoundException($this->translator->t('venue.not_found'));
        }

        $venue = $this->catalogRepo->findById($id);
        if ($venue === null) {
            throw new NotFoundException($this->translator->t('venue.not_found'));
        }

        $lang = $this->translator->locale();
        $venueName = $lang === 'kg' && !empty($venue['name_kg']) ? $venue['name_kg'] : $venue['name_ru'];

        $html = $this->view->render('venues/detail', [
            'pageTitle' => $venueName . ' — ' . $this->translator->t('brand.name'),
            'venue' => $venue,
        ]);

        return Response::html($html);
    }

    public function apiSearch(Request $request): Response
    {
        $filters = $this->extractFilters($request);
        $venues = $this->catalogRepo->search($filters, 100);
        $lang = $this->translator->locale();

        $items = [];
        foreach ($venues as $v) {
            $items[] = [
                'id' => (int) $v['id'],
                'name' => $lang === 'kg' && !empty($v['name_kg']) ? $v['name_kg'] : $v['name_ru'],
                'category' => $lang === 'kg' && !empty($v['category_name_kg']) ? $v['category_name_kg'] : ($v['category_name_ru'] ?? ''),
                'region' => (string) ($v['region'] ?? ''),
                'city' => (string) ($v['city'] ?? ''),
                'district' => (string) ($v['district'] ?? ''),
                'address' => (string) ($v['address'] ?? ''),
                'capacity_min' => (int) ($v['capacity_min'] ?? 0),
                'capacity_max' => (int) ($v['capacity_max'] ?? 0),
                'price_per_person' => (float) ($v['price_per_person'] ?? 0),
                'deposit_amount' => (float) ($v['deposit_amount'] ?? 0),
                'is_verified' => ($v['status'] ?? '') === 'approved',
                'avg_rating' => $v['avg_rating'] !== null ? (float) $v['avg_rating'] : null,
                'reviews_count' => (int) ($v['reviews_count'] ?? 0),
                'main_photo' => $v['main_photo'] ?? null,
                'detail_url' => rtrim($this->baseUrl, '/') . '/client/venue_detail.php?id=' . (int) $v['id'],
                'book_url' => rtrim($this->baseUrl, '/') . '/booking/calendar.php?venue_id=' . (int) $v['id'],
            ];
        }

        return Response::json([
            'ok' => true,
            'count' => count($items),
            'venues' => $items,
        ]);
    }

    private function extractFilters(Request $request): array
    {
        return [
            'q' => trim((string) ($request->query('q') ?? '')),
            'region' => trim((string) ($request->query('region') ?? '')),
            'city' => trim((string) ($request->query('city') ?? '')),
            'district' => trim((string) ($request->query('district') ?? '')),
            'capacity' => (int) ($request->query('capacity') ?? 0),
            'price_min' => (float) ($request->query('price_min') ?? 0),
            'price_max' => (float) ($request->query('price_max') ?? 0),
            'category_id' => (int) ($request->query('category_id') ?? 0),
            'deposit' => trim((string) ($request->query('deposit') ?? '')),
            'verified' => !empty($request->query('verified')) ? 1 : 0,
            'date' => $this->validEventDate((string) ($request->query('date') ?? '')),
        ];
    }

    /** Дата мероприятия из фильтра: только ГГГГ-ММ-ДД, реальная и не в прошлом, иначе пусто. */
    private function validEventDate(string $value): string
    {
        $value = trim($value);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            return '';
        }
        return $date < new DateTimeImmutable('today') ? '' : $value;
    }
}
