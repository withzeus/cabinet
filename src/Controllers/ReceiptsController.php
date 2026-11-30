<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\{HttpException, Request, Response, Route};
use App\Repositories\TransactionRepository;
use App\View;

final class ReceiptsController
{
    public function __construct(private TransactionRepository $transactions, private View $view)
    {
    }
    #[Route('/receipts', 'GET', 'User')]
    #[Route('/api/v1/purchases', 'GET', 'User')]
    public function index(Request $request): Response
    {
        $page = min(1000000, max(1, (int) $request->queryText('page', '1')));
        $records = $this->transactions->forUser($request->userId(), $page);

        return $request->wantsJson()
            ? Response::json(['data' => array_map(\App\Domain\ReceiptId::publicRecord(...), $records), 'meta' => ['page' => $page, 'per_page' => 20]])
            : $this->view->render('receipts/index', [
                'title' => 'Your receipts',
                'records' => $records,
                'page' => $page,
            ]);
    }
    #[Route('/receipts/{uuid}', 'GET', 'User')]
    #[Route('/api/v1/purchases/{uuid}', 'GET', 'User')]
    public function show(Request $request, string $uuid): Response
    {
        $record = $this->transactions->findForUser($uuid, $request->userId());
        if (!$record) {
            throw new HttpException(404, 'We could not find that receipt.');
        }

        return $request->wantsJson()
            ? Response::json(['data' => \App\Domain\ReceiptId::publicRecord($record)])
            : $this->view->render('receipts/show', [
                'title' => 'Purchase complete',
                'record' => $record,
            ]);
    }
}
