<?php

declare(strict_types=1);

use App\Config;
use App\Controllers\{AuthController, ProductsController, ReceiptsController};
use App\Database\Connection;
use App\Domain\ProductValidator;
use App\Http\{HttpException, Request, Response, Router};
use App\Repositories\{ProductRepository, TransactionRepository, UserRepository};
use App\Services\{AuthService, PurchaseService};
use App\View;

require dirname(__DIR__) . '/vendor/autoload.php';
Config::load(dirname(__DIR__) . '/.env');
date_default_timezone_set('UTC');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', dirname(__DIR__) . '/storage/php-error.log');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header(
    "Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; img-src 'self' data:; font-src 'self'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'",
);
header('Cache-Control: no-store');
$api = str_starts_with(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/api/');
$json = $api || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
$view = new View(dirname(__DIR__) . '/views');
try {
    $runtimeDirectory = dirname(__DIR__) . '/storage';
    if (!is_dir($runtimeDirectory) && !mkdir($runtimeDirectory, 0750, true) && !is_dir($runtimeDirectory)) {
        throw new RuntimeException('Cannot create the runtime directory.');
    }
    if ($api) {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        $allowedOrigins = array_filter(
            array_map('trim', explode(',', Config::get('API_ALLOWED_ORIGINS'))),
        );
        $allowedOrigins[] = rtrim(Config::get('APP_URL', 'http://127.0.0.1:8080'), '/');
        if ($origin !== '') {
            if (!in_array($origin, $allowedOrigins, true)) {
                throw new HttpException(403, 'This frontend origin is not allowed.');
            }
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
            header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization, Idempotency-Key');
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
            (new Response('', 204))->send();
            exit();
        }
    }
    if (!$api) {
        $sessionDirectory = $runtimeDirectory . '/sessions';
        if (!is_dir($sessionDirectory) && !mkdir($sessionDirectory, 0750, true) && !is_dir($sessionDirectory)) {
            throw new RuntimeException('Cannot create the session directory.');
        }
        session_name('cabinet_session');
        session_save_path($sessionDirectory);
        session_start([
            'use_strict_mode' => true,
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => Config::get('SESSION_SECURE') === 'true',
        ]);
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }
    $db = Connection::create();
    $users = new UserRepository($db);
    $products = new ProductRepository($db);
    $transactions = new TransactionRepository($db);
    $auth = new AuthService($db, $users);
    $request = Request::capture();
    $request->user = $api
        ? $auth->tokenUser($request->headers['authorization'] ?? '')
        : $auth->sessionUser();
    $router = new Router();
    $router->register(new AuthController($auth, $view));
    $router->register(
        new ProductsController(
            $products,
            new PurchaseService($db, $transactions),
            new ProductValidator(),
            $view,
        ),
    );
    $router->register(new ReceiptsController($transactions, $view));
    $response = $router->dispatch($request);
} catch (HttpException $e) {
    $response = $json
        ? Response::json(
            ['error' => ['message' => $e->getMessage(), 'fields' => $e->errors]],
            $e->status,
        )
        : $view->render(
            'error',
            [
                'title' => 'Something needs your attention',
                'status' => $e->status,
                'message' => $e->getMessage(),
            ],
            $e->status,
        );
} catch (Throwable $e) {
    error_log((string) $e);
    $message = 'We could not complete that request. Please try again shortly.';
    $response = $json
        ? Response::json(['error' => ['message' => $message, 'fields' => []]], 500)
        : $view->render(
            'error',
            ['title' => 'Temporarily unavailable', 'status' => 500, 'message' => $message],
            500,
        );
}
$response->send();
