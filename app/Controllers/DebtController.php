<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Format;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AccountService;
use App\Services\DebtService;

final class DebtController
{
    public function __construct(
        private readonly DebtService $debtService,
        private readonly AccountService $accountService
    ) {
    }

    public function index(): void
    {
        $userId = Auth::requireAuth();
        $debts = $this->debtService->listWithPayments($userId);

        $totalPayableLeft = 0;
        $totalReceivableLeft = 0;
        foreach ($debts as $d) {
            $rem = max(0, (int) $d['principal_amount'] - (int) $d['paid_amount']);
            if ($d['type'] === 'payable') {
                $totalPayableLeft += $rem;
            } else {
                $totalReceivableLeft += $rem;
            }
        }

        View::render('debts/index', [
            'title' => 'Utang & Piutang',
            'activeNav' => 'planning',
            'debts' => $debts,
            'totalPayableLeft' => $totalPayableLeft,
            'totalReceivableLeft' => $totalReceivableLeft,
            'accounts' => $this->accountService->listForUser($userId, false),
        ]);
    }

    public function store(Request $request): void
    {
        $userId = Auth::requireAuth();
        Auth::verifyCsrfOrRedirect($request, '/debts');

        $res = $this->debtService->create($userId, $request->allPost());
        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Catatan utang/piutang berhasil ditambahkan.' : (string) $res['error']);
        Response::redirect('/debts');
    }

    public function pay(Request $request, array $params): void
    {
        $userId = Auth::requireAuth();
        Auth::verifyCsrfOrRedirect($request, '/debts');

        $amount = Format::parseRupiah((string) $request->input('amount', '')) ?? 0;
        $res = $this->debtService->recordPayment(
            $userId,
            (int) ($params['id'] ?? 0),
            (int) $request->input('account_id', 0),
            $amount,
            (string) $request->input('transaction_date', date('Y-m-d')),
            (string) $request->input('note', '')
        );

        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Pembayaran berhasil dicatat dan saldo rekening diperbarui.' : (string) $res['error']);
        Response::redirect('/debts');
    }

    public function cancelPayment(Request $request, array $params): void
    {
        $userId = Auth::requireAuth();
        Auth::verifyCsrfOrRedirect($request, '/debts');

        $res = $this->debtService->cancelPayment(
            $userId,
            (int) ($params['id'] ?? 0),
            (int) ($params['txId'] ?? 0)
        );

        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Cicilan dibatalkan dan saldo rekening dikembalikan.' : (string) $res['error']);
        Response::redirect('/debts');
    }

    public function delete(Request $request, array $params): void
    {
        $userId = Auth::requireAuth();
        Auth::verifyCsrfOrRedirect($request, '/debts');

        $res = $this->debtService->delete($userId, (int) ($params['id'] ?? 0));
        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Catatan utang/piutang berhasil dihapus.' : (string) $res['error']);
        Response::redirect('/debts');
    }
}
