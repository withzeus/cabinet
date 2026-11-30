<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\{HttpException, Request, Response, Route};
use App\Services\AuthService;
use App\View;

final class AuthController
{
    public function __construct(private AuthService $auth, private View $view)
    {
    }
    #[Route('/cabinet/session')]
    public function session(Request $request): Response
    {
        return Response::json(['user' => $request->user, 'csrf' => $_SESSION['csrf']]);
    }
    #[Route('/login')]
    public function form(Request $request): Response
    {
        return $request->user
            ? Response::redirect($request->user['role'] === 'Admin' ? '/admin/products' : '/products')
            : $this->view->render('login', ['title' => 'Sign in', 'errors' => [], 'email' => '']);
    }
    #[Route('/login', 'POST')]
    public function login(Request $request): Response
    {
        try {
            $user = $this->auth->authenticate(
                $request->text('email'),
                $request->text('password'),
                $request->ip,
            );
        } catch (HttpException $e) {
            if ($request->wantsJson()) {
                throw $e;
            }

            return $this->view->render(
                'login',
                [
                    'title' => 'Sign in',
                    'errors' => ['email' => $e->getMessage()],
                    'email' => $request->text('email'),
                ],
                $e->status,
            );
        }
        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));

        if ($request->wantsJson()) {
            return Response::json(['user' => $user, 'csrf' => $_SESSION['csrf']]);
        }

        return Response::redirect($user['role'] === 'Admin' ? '/admin/products' : '/products');
    }
    #[Route('/logout', 'POST', 'User')]
    public function logout(Request $request): Response
    {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));

        if ($request->wantsJson()) {
            return Response::json(['user' => null, 'csrf' => $_SESSION['csrf']]);
        }

        return Response::redirect('/products');
    }
    #[Route('/api/v1/auth/token', 'POST')]
    public function token(Request $request): Response
    {
        $user = $this->auth->authenticate(
            $request->text('email'),
            $request->text('password'),
            $request->ip,
        );

        return Response::json($this->auth->issueToken((int) $user['id']) + ['user' => $user]);
    }
    #[Route('/api/v1/auth/token', 'DELETE', 'User')]
    public function revoke(Request $request): Response
    {
        $this->auth->revokeToken($request->headers['authorization'] ?? '');

        return new Response('', 204);
    }
}
