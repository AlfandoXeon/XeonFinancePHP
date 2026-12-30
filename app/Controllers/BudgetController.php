<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Format;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Services\BudgetService;
use App\Services\CategoryService;

final class BudgetController
{
    public function __construct(
        private readonly BudgetService $budgetService,
        private readonly CategoryService $categoryService
    ) {
    }

    public function index(Request $request): void
    {
        $userId = Auth::requireAuth();
        $month = (string) $request->query('month', date('Y-m'));
        if (!Validator::isValidMonth($month)) {
            $month = date('Y-m');
        }

        $budgets = $this->budgetService->listForMonth($userId, $month);
        $totalLimit = array_sum(array_column($budgets, 'limit_amount'));
        $totalSpent = array_sum(array_column($budgets, 'spent_amount'));

        View::render('budgets/index', [
            'title' => 'Anggaran Bulanan',
            'activeNav' => 'budgets',
            'month' => $month,
            'budgets' => $budgets,
            'totalLimit' => $totalLimit,
            'totalSpent' => $totalSpent,
            'expenseCategories' => $this->categoryService->listByUser($userId, 'expense'),
        ]);
    }

    public function store(Request $request): void
    {
        $userId = Auth::requireAuth();
        $month = (string) $request->input('month', date('Y-m'));
        Auth::verifyCsrfOrRedirect($request, '/budgets?month=' . urlencode($month));

        $limit = Format::parseRupiah((string) $request->input('limit_amount', ''));
        $res = $this->budgetService->upsert(
            $userId,
            (int) $request->input('category_id', 0),
            $month,
            $limit ?? 0
        );

        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Anggaran bulan ini berhasil disimpan.' : (string) $res['error']);
        Response::redirect('/budgets?month=' . urlencode($month));
    }

    public function delete(Request $request, array $params): void
    {
        $userId = Auth::requireAuth();
        $month = (string) $request->input('month', date('Y-m'));
        Auth::verifyCsrfOrRedirect($request, '/budgets?month=' . urlencode($month));

        $res = $this->budgetService->delete($userId, (int) ($params['id'] ?? 0));
        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Anggaran berhasil dihapus.' : (string) $res['error']);
        Response::redirect('/budgets?month=' . urlencode($month));
    }
}
