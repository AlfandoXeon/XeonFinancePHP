<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AccountService;
use App\Services\CategoryService;
use App\Services\TransactionService;

final class TransactionController
{
    public function __construct(
        private readonly TransactionService $transactionService,
        private readonly AccountService $accountService,
        private readonly CategoryService $categoryService
    ) {
    }

    public function index(Request $request): void
    {
        $userId = Auth::requireAuth();
        $filters = [
            'type' => (string) $request->query('type', ''),
            'account_id' => (string) $request->query('account_id', ''),
            'category_id' => (string) $request->query('category_id', ''),
            'date_from' => (string) $request->query('date_from', ''),
            'date_to' => (string) $request->query('date_to', ''),
            'q' => trim((string) $request->query('q', '')),
        ];
        $page = max(1, (int) $request->query('page', 1));
        $result = $this->transactionService->listFiltered($userId, $filters, $page, 20);
        $hasActiveFilter = array_filter($filters, static fn (string $v): bool => $v !== '') !== [];

        View::render('transactions/index', [
            'title' => 'Riwayat Transaksi',
            'activeNav' => 'transactions',
            'result' => $result,
            'filters' => $filters,
            'hasActiveFilter' => $hasActiveFilter,
            'accounts' => $this->accountService->listForUser($userId, true),
            'categories' => $this->categoryService->listByUser($userId),
        ]);
    }

    public function create(Request $request): void
    {
        $userId = Auth::requireAuth();
        $defaultType = (string) $request->query('type', 'expense');
        if (!in_array($defaultType, ['income', 'expense', 'transfer'], true)) {
            $defaultType = 'expense';
        }

        View::render('transactions/form', [
            'title' => 'Catat Transaksi',
            'activeNav' => 'transactions',
            'tx' => null,
            'defaultType' => $defaultType,
            'accounts' => $this->accountService->listForUser($userId, false),
            'categories' => $this->categoryService->listByUser($userId),
            'old' => Session::consumeOld(),
        ]);
    }

    public function store(Request $request): void
    {
        $userId = Auth::requireAuth();
        Auth::verifyCsrfOrRedirect($request, '/transactions');

        $post = $request->allPost();
        $res = $this->transactionService->create($userId, $post);
        if (!$res['ok']) {
            Session::setOld($post);
            Session::flash('error', (string) $res['error']);
            Response::redirect('/transactions/create?type=' . urlencode((string) ($post['type'] ?? 'expense')));
        }

        Session::flash('success', 'Transaksi berhasil dicatat dan saldo rekening telah diperbarui.');
        Response::redirect('/transactions');
    }

    public function edit(Request $request, array $params): void
    {
        $userId = Auth::requireAuth();
        $tx = $this->transactionService->findForUser($userId, (int) ($params['id'] ?? 0));
        if ($tx === null || $tx['reference_type'] !== 'manual' || $tx['type'] === 'adjustment') {
            Session::flash('error', 'Transaksi tidak ditemukan atau tidak dapat diubah langsung.');
            Response::redirect('/transactions');
        }

        View::render('transactions/form', [
            'title' => 'Ubah Transaksi',
            'activeNav' => 'transactions',
            'tx' => $tx,
            'defaultType' => (string) $tx['type'],
            'accounts' => $this->accountService->listForUser($userId, false),
            'categories' => $this->categoryService->listByUser($userId),
            'old' => Session::consumeOld(),
        ]);
    }

    public function update(Request $request, array $params): void
    {
        $userId = Auth::requireAuth();
        $id = (int) ($params['id'] ?? 0);
        Auth::verifyCsrfOrRedirect($request, '/transactions');

        $res = $this->transactionService->update($userId, $id, $request->allPost());
        if (!$res['ok']) {
            Session::flash('error', (string) $res['error']);
            Response::redirect('/transactions/' . $id . '/edit');
        }

        Session::flash('success', 'Transaksi berhasil diperbarui dan saldo rekening telah disesuaikan.');
        Response::redirect('/transactions');
    }

    public function delete(Request $request, array $params): void
    {
        $userId = Auth::requireAuth();
        Auth::verifyCsrfOrRedirect($request, '/transactions');

        $res = $this->transactionService->delete($userId, (int) ($params['id'] ?? 0));
        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Transaksi berhasil dihapus dan saldo dikembalikan.' : (string) $res['error']);
        Response::redirect('/transactions');
    }
}
