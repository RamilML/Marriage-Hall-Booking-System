<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\Translator;
use App\Core\View;
use App\Services\AuthService;
use App\Services\NotificationService;

final class NotificationController
{
    public function __construct(
        private readonly View $view,
        private readonly Flash $flash,
        private readonly AuthService $authService,
        private readonly NotificationService $notifications,
        private readonly Translator $translator,
        private readonly string $baseUrl = '',
    ) {
    }

    public function index(Request $request): Response
    {
        $user = $this->authService->currentUser();
        $userId = (int) $user['id'];
        $onlyUnread = $request->query('filter') === 'unread';

        $items = $this->notifications->getUserNotifications($userId, $onlyUnread);

        return Response::html($this->view->render('cabinet/notifications', [
            'pageTitle' => $this->translator->t('notif.title') . ' — ' . $this->translator->t('brand.name'),
            'notifications' => $items,
            'onlyUnread' => $onlyUnread,
        ]));
    }

    public function handlePost(Request $request): Response
    {
        $user = $this->authService->currentUser();
        $userId = (int) $user['id'];
        $action = (string) $request->post('action', '');
        $id = (int) $request->post('id', 0);

        if ($action === 'mark_read' && $id > 0) {
            $this->notifications->markRead($id, $userId);
            $this->flash->success($this->translator->t('notif.marked_read'));
        } elseif ($action === 'mark_all_read') {
            $this->notifications->markAllRead($userId);
            $this->flash->success($this->translator->t('notif.marked_all'));
        } elseif ($action === 'delete' && $id > 0) {
            $this->notifications->delete($id, $userId);
            $this->flash->info($this->translator->t('notif.deleted'));
        }

        return Response::redirect($this->url('/client/notifications.php'));
    }

    private function url(string $path): string
    {
        return rtrim($this->baseUrl, '/') . '/' . ltrim($path, '/');
    }
}
