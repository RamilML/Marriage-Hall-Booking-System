<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Translator;
use App\Core\View;

/**
 * Страница «Команда проекта»: кто за какой модуль отвечает.
 * Тексты модулей лежат в lang/*.php (ключи team.*), здесь — имена и число пунктов у каждого.
 */
final class TeamController
{
    private const MEMBERS = [
        ['name' => 'Алтынай Женишбекова', 'icon' => 'search', 'tasks' => 5],
        ['name' => 'Айназик Токтобекова', 'icon' => 'calendar', 'tasks' => 5],
        ['name' => 'Таңсуу Сатиева', 'icon' => 'building', 'tasks' => 5],
        ['name' => 'Рамиль Хисматулин', 'icon' => 'user', 'tasks' => 6],
    ];

    public function __construct(
        private readonly View $view,
        private readonly Translator $translator,
    ) {
    }

    public function index(Request $request): Response
    {
        $members = [];
        foreach (self::MEMBERS as $i => $member) {
            $num = $i + 1;
            $members[] = [
                'num' => $num,
                'name' => $member['name'],
                'icon' => $member['icon'],
                'module' => $this->translator->t("team.m{$num}_title"),
                'tasks' => array_map(
                    fn(int $n): string => $this->translator->t("team.m{$num}_{$n}"),
                    range(1, $member['tasks'])
                ),
            ];
        }

        return Response::html($this->view->render('team', [
            'pageTitle' => $this->translator->t('team.title') . ' — ' . $this->translator->t('brand.name'),
            'members' => $members,
        ]));
    }
}
