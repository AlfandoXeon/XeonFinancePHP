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
use App\Services\GoalService;

final class GoalController
{
    public function __construct(
        private readonly GoalService $goalService,
        private readonly AccountService $accountService
    ) {
    }

    public function index(): void
    {
        $userId = Auth::requireAuth();
        $goals = $this->goalService->listForUser($userId);
        $totalSaved = array_sum(array_map(static fn (array $g): int => (int) $g['current_amount'], $goals));

        View::render('goals/index', [
            'title' => 'Target Tabungan',
            'activeNav' => 'planning',
            'goals' => $goals,
            'totalSaved' => $totalSaved,
            'accounts' => $this->accountService->listForUser($userId, false),
        ]);
    }

    public function store(Request $request): void
    {
        $userId = Auth::requireAuth();
        Auth::verifyCsrfOrRedirect($request, '/goals');

        $res = $this->goalService->create($userId, $request->allPost());
        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Target tabungan berhasil dibuat.' : (string) $res['error']);
        Response::redirect('/goals');
    }

    public function contribute(Request $request, array $params): void
    {
        $userId = Auth::requireAuth();
        Auth::verifyCsrfOrRedirect($request, '/goals');

        $amount = Format::parseRupiah((string) $request->input('amount', '')) ?? 0;
        $res = $this->goalService->contribute(
            $userId,
            (int) ($params['id'] ?? 0),
            (int) $request->input('account_id', 0),
            $amount,
            (string) $request->input('transaction_date', date('Y-m-d')),
            (string) $request->input('note', '')
        );

        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Dana berhasil disetorkan ke target tabungan.' : (string) $res['error']);
        Response::redirect('/goals');
    }

    public function withdraw(Request $request, array $params): void
    {
        $userId = Auth::requireAuth();
        Auth::verifyCsrfOrRedirect($request, '/goals');

        $amount = Format::parseRupiah((string) $request->input('amount', '')) ?? 0;
        $res = $this->goalService->withdraw(
            $userId,
            (int) ($params['id'] ?? 0),
            (int) $request->input('account_id', 0),
            $amount,
            (string) $request->input('transaction_date', date('Y-m-d')),
            (string) $request->input('note', '')
        );

        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Dana target berhasil dicairkan ke rekening.' : (string) $res['error']);
        Response::redirect('/goals');
    }

    public function delete(Request $request, array $params): void
    {
        $userId = Auth::requireAuth();
        Auth::verifyCsrfOrRedirect($request, '/goals');

        $res = $this->goalService->delete($userId, (int) ($params['id'] ?? 0));
        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Target tabungan berhasil dihapus.' : (string) $res['error']);
        Response::redirect('/goals');
    }
}
