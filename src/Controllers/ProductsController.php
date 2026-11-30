<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\{Products, Purchases};
use App\Domain\ProductValidator;
use App\Http\{HttpException, Request, Response, Route};
use App\View;

final class ProductsController
{
    public function __construct(
        private Products $products,
        private Purchases $purchases,
        private ProductValidator $validator,
        private View $view,
    ) {
    }

    #[Route('/')]
    #[Route('/products')]
    #[Route('/admin/products', 'GET', 'Admin')]
    #[Route('/api/v1/products')]
    public function index(Request $request): Response
    {
        $sort = $request->queryText('sort', 'name');
        $direction = $request->queryText('direction', 'asc');
        $search = mb_substr(trim($request->queryText('q')), 0, 100);
        $result = $this->products->paginate(
            max(1, (int) $request->queryText('page', '1')),
            max(1, min(48, (int) $request->queryText('per_page', '6'))),
            $sort,
            $direction,
            $search,
        );
        if ($request->isApi()) {
            return Response::json([
                'data' => $result['items'],
                'meta' => array_diff_key($result, ['items' => true]),
            ]);
        }

        return $this->view->render(
            str_starts_with($request->path, '/admin') ? 'admin/index' : 'products/index',
            [
                'title' => 'The drinks cabinet',
                'result' => $result,
                'request' => $request,
                'sort' => $sort,
                'direction' => $direction,
                'search' => $search,
            ],
        );
    }

    #[Route('/products/{id}')]
    #[Route('/products/{id}/{slug}')]
    #[Route('/api/v1/products/{id}')]
    public function show(Request $request, int $id): Response
    {
        $product = $this->find($id);

        return $request->isApi()
            ? Response::json(['data' => $product])
            : new Response('', 301, ['Location' => '/products/' . $product['slug']]);
    }

    #[Route('/products/{slug}')]
    public function showBySlug(Request $request, string $slug): Response
    {
        $product = $this->findBySlug($slug);
        if ($request->wantsJson()) {
            return Response::json(['data' => $product]);
        }

        return $this->view->render('products/show', [
            'title' => $product['name'],
            'product' => $product,
            'errors' => [],
            'request' => $request,
            'requestKey' => bin2hex(random_bytes(16)),
            'quantity' => 1,
        ]);
    }

    #[Route('/admin/products/create', 'GET', 'Admin')]
    public function create(Request $request): Response
    {
        return $this->form([], [], false);
    }

    #[Route('/admin/products', 'POST', 'Admin')]
    #[Route('/api/v1/products', 'POST', 'Admin')]
    public function store(Request $request): Response
    {
        [$errors, $data] = $this->validator->validate($request->body);
        if ($errors) {
            if ($request->isApi()) {
                throw new HttpException(422, 'Please correct the product fields.', $errors);
            }

            return $this->form($request->body, $errors, false, 422);
        }
        $id = $this->products->create($data);
        if ($request->isApi()) {
            return Response::json(['data' => $this->products->find($id)], 201);
        }
        $_SESSION['flash'] = 'Product added to the cabinet.';

        return Response::redirect('/admin/products');
    }

    #[Route('/admin/products/{id}/edit', 'GET', 'Admin')]
    public function edit(Request $request, int $id): Response
    {
        return $this->form($this->find($id), [], true);
    }

    #[Route('/admin/products/{id}/update', 'POST', 'Admin')]
    #[Route('/api/v1/products/{id}', 'PATCH', 'Admin')]
    #[Route('/api/v1/products/{id}', 'PUT', 'Admin')]
    public function update(Request $request, int $id): Response
    {
        $existing = $this->find($id);
        $input =
            $request->method === 'PATCH'
                ? array_replace($existing, $request->body)
                : $request->body;
        [$errors, $data] = $this->validator->validate($input);
        if ($errors) {
            if ($request->isApi()) {
                throw new HttpException(422, 'Please correct the product fields.', $errors);
            }

            return $this->form(array_replace($input, ['id' => $id]), $errors, true, 422);
        }
        if (!$this->products->update($id, $data)) {
            throw new HttpException(404, 'This product is no longer available.');
        }
        if ($request->isApi()) {
            return Response::json(['data' => $this->products->find($id)]);
        }
        $_SESSION['flash'] = 'Product details updated.';

        return Response::redirect('/admin/products');
    }

    #[Route('/admin/products/{id}/delete', 'GET', 'Admin')]
    public function confirmDelete(Request $request, int $id): Response
    {
        return $this->view->render('admin/delete', [
            'title' => 'Remove product',
            'product' => $this->find($id),
        ]);
    }

    #[Route('/admin/products/{id}/delete', 'POST', 'Admin')]
    #[Route('/api/v1/products/{id}', 'DELETE', 'Admin')]
    public function destroy(Request $request, int $id): Response
    {
        if (!$this->products->delete($id)) {
            throw new HttpException(404, 'This product is no longer available.');
        }
        if ($request->isApi()) {
            return new Response('', 204);
        }
        $_SESSION['flash'] = 'Product removed. Past receipts are preserved.';

        return Response::redirect('/admin/products');
    }

    #[Route('/products/{slug}/purchase', 'GET', 'User')]
    public function purchaseForm(Request $request, string $slug): Response
    {
        return $this->showBySlug($request, $slug);
    }

    #[Route('/products/{slug}/purchase', 'POST', 'User')]
    public function purchaseBySlug(Request $request, string $slug): Response
    {
        $product = $this->findBySlug($slug);

        return $this->purchase($request, (int) $product['id']);
    }

    #[Route('/api/v1/products/{id}/purchase', 'POST', 'User')]
    public function purchase(Request $request, int $id): Response
    {
        $userId = $request->userId();
        $key = $request->isApi()
            ? $request->headers['idempotency-key'] ?? ''
            : $request->text('request_key');
        try {
            $transaction = $this->purchases->purchase(
                $userId,
                $id,
                $request->body['quantity'] ?? null,
                $key,
            );
        } catch (HttpException $e) {
            if ($request->wantsJson() || $e->status === 404) {
                throw $e;
            }

            return $this->view->render(
                'products/show',
                [
                    'title' => 'Review your purchase',
                    'product' => $this->find($id),
                    'errors' => ['quantity' => $e->getMessage()],
                    'request' => $request,
                    'requestKey' => preg_match('/^[A-Za-z0-9_-]{16,64}$/D', $key)
                        ? $key
                        : bin2hex(random_bytes(16)),
                    'quantity' => $request->text('quantity', '1'),
                ],
                $e->status,
            );
        }
        if ($request->wantsJson()) {
            return Response::json(['data' => \App\Domain\ReceiptId::publicRecord($transaction)], $transaction['replayed'] ? 200 : 201);
        }

        return Response::redirect('/receipts/' . $transaction['public_id']);
    }

    private function find(int $id): array
    {
        return $this->products->find($id) ??
            throw new HttpException(404, 'This product is no longer available.');
    }
    private function findBySlug(string $slug): array
    {
        return $this->products->findBySlug($slug) ??
            throw new HttpException(404, 'This product is no longer available.');
    }
    private function form(array $product, array $errors, bool $editing, int $status = 200): Response
    {
        // Scalar values only, so malformed arrays cannot be echoed into inputs.
        $product = array_map(fn ($value) => is_scalar($value) ? $value : '', $product);

        return $this->view->render(
            'admin/form',
            [
                'title' => $editing ? 'Edit product' : 'Add a drink',
                'product' => $product,
                'errors' => $errors,
                'editing' => $editing,
            ],
            $status,
        );
    }
}
