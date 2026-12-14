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

    public function showForgot(Request $request): Response
    {
        return Response::html($this->view->render('auth/forgot', [
            'pageTitle' => $this->translator->t('forgot.title') . ' — ' . $this->translator->t('brand.name'),
        ]));
    }

    public function forgot(Request $request): Response
    {
        $post = $request->allPost();
        $result = $this->authService->requestPasswordReset((string) ($post['email'] ?? ''), $request->ip());

        if (!$result['ok']) {
            $this->flash->setErrors($result['errors'] ?? []);
            $this->flash->setOld($post);
            $this->flash->error($result['message']);
            return Response::redirect($this->url('/auth/forgot.php'));
        }

        $this->flash->info($result['message']);
        return Response::redirect($this->url('/auth/login.php'));
    }

    public function showReset(Request $request): Response
    {
        $token = (string) $request->query('token', '');
        if ($this->authService->findUserByResetToken($token) === null) {
            $this->flash->error($this->translator->t('reset.invalid'));
            return Response::redirect($this->url('/auth/forgot.php'));
        }

        return Response::html($this->view->render('auth/reset', [
            'pageTitle' => $this->translator->t('reset.title') . ' — ' . $this->translator->t('brand.name'),
            'token' => $token,
        ]));
    }

    public function reset(Request $request): Response
    {
        $post = $request->allPost();
        $token = (string) ($post['token'] ?? '');

        $result = $this->authService->resetPassword(
            $token,
            (string) ($post['password'] ?? ''),
            (string) ($post['password_confirmation'] ?? '')
        );

        if (!$result['ok']) {
            if (!isset($result['errors'])) {
                // Ссылка недействительна — показать форму запроса новой
                $this->flash->error($result['message']);
                return Response::redirect($this->url('/auth/forgot.php'));
            }
            $this->flash->setErrors($result['errors']);
            $this->flash->error($result['message']);
            return Response::redirect($this->url('/auth/reset.php?token=' . rawurlencode($token)));
        }

        $this->flash->success($result['message']);
        return Response::redirect($this->url('/auth/login.php'));
    }

    public function verify(Request $request): Response
    {
        $result = $this->authService->verifyEmail((string) $request->query('token', ''));
        $result['ok'] ? $this->flash->success($result['message']) : $this->flash->error($result['message']);

        $target = $this->authService->currentUser() !== null ? '/client/profile.php' : '/auth/login.php';
        return Response::redirect($this->url($target));
    }

    public function resendVerification(Request $request): Response
    {
        $user = $this->authService->currentUser();
        $result = $this->authService->resendVerification((int) ($user['id'] ?? 0), $request->ip());
        $result['ok'] ? $this->flash->success($result['message']) : $this->flash->error($result['message']);

        $back = Sanitizer::safeRedirect((string) $request->post('redirect', '/client/profile.php'), '/client/profile.php');
        return Response::redirect($this->url($back));
    }

    private function url(string $path): string
    {
        return rtrim($this->baseUrl, '/') . '/' . ltrim($path, '/');
    }
}
