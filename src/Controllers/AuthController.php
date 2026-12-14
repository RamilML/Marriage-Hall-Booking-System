<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\Translator;
use App\Core\View;
use App\Security\Sanitizer;
use App\Services\AuthService;

final class AuthController
{
    public function __construct(
        private readonly View $view,
        private readonly Flash $flash,
        private readonly AuthService $authService,
        private readonly Translator $translator,
        private readonly string $baseUrl = '',
    ) {
    }

    public function showLogin(Request $request): Response
    {
        $redirect = Sanitizer::safeRedirect((string) $request->query('redirect', '/client/profile.php'), '/client/profile.php');

        return Response::html($this->view->render('auth/login', [
            'pageTitle' => $this->translator->t('auth.login_title') . ' — ' . $this->translator->t('brand.name'),
            'redirect' => $redirect,
        ]));
    }

    public function login(Request $request): Response
    {
        $post = $request->allPost();
        $redirect = Sanitizer::safeRedirect((string) ($post['redirect'] ?? '/client/profile.php'), '/client/profile.php');

        $result = $this->authService->login(
            (string) ($post['email'] ?? ''),
            (string) ($post['password'] ?? ''),
            $request->ip()
        );

        if (!$result['ok']) {
            $this->flash->setErrors($result['errors'] ?? []);
            $this->flash->setOld($post);
            $this->flash->error($result['message'] ?? $this->translator->t('auth.invalid_credentials'));
            return Response::redirect($this->url('/auth/login.php?redirect=' . urlencode($redirect)));
        }

        $user = $result['user'] ?? [];
        $this->flash->success($this->translator->t('auth.welcome_msg', ['name' => (string) ($user['full_name'] ?? '')]));

        if (($user['role'] ?? '') === 'admin' && $redirect === '/client/profile.php') {
            return Response::redirect($this->url('/admin/dashboard.php'));
        }
        if (($user['role'] ?? '') === 'restaurant_owner' && $redirect === '/client/profile.php') {
            return Response::redirect($this->url('/owner/dashboard.php'));
        }
        return Response::redirect($this->url($redirect));
    }

    public function showRegister(Request $request): Response
    {
        return Response::html($this->view->render('auth/register', [
            'pageTitle' => $this->translator->t('auth.register_title') . ' — ' . $this->translator->t('brand.name'),
        ]));
    }

    public function register(Request $request): Response
    {
        $post = $request->allPost();
        $result = $this->authService->registerClient($post, $request->ip());

        if (!$result['ok']) {
            $this->flash->setErrors($result['errors'] ?? []);
            $this->flash->setOld($post);
            $this->flash->error($result['message'] ?? 'Ошибка регистрации.');
            return Response::redirect($this->url('/auth/register.php'));
        }

        $this->flash->success($this->translator->t('auth.registered_msg'));
        return Response::redirect($this->url('/client/profile.php'));
    }

    public function logout(Request $request): Response
    {
        $this->authService->logout();
        $this->flash->info($this->translator->t('auth.logout_msg'));
        return Response::redirect($this->url('/auth/login.php'));
    }

    private function url(string $path): string
    {
        return rtrim($this->baseUrl, '/') . '/' . ltrim($path, '/');
    }
}
