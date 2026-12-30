<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Repositories\AccountRepository;
use App\Repositories\GoalRepository;
use App\Repositories\TransactionRepository;
use App\Services\AccountService;
use App\Services\BudgetService;
use App\Services\ReportService;

final class DashboardController
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly AccountRepository $accounts,
        private readonly TransactionRepository $transactions,
        private readonly BudgetService $budgets,
        private readonly GoalRepository $goals
    ) {
    }

    public function index(): void
    {
        $userId = Auth::requireAuth();
        $month = date('Y-m');

        $summary = $this->reports->dashboardSummary($userId, $month);
        $activeAccounts = $this->accounts->listForUser($userId, false);
        $recentTx = $this->transactions->recentForUser($userId, 7);
        $budgets = $this->budgets->listForMonth($userId, $month);
        $goals = array_slice($this->goals->listForUser($userId), 0, 3);
        $byCategory = $this->reports->expenseByCategory($userId, $month);

        // Prioritize warning/exceeded budgets on dashboard
        usort($budgets, static fn (array $a, array $b): int => $b['percent'] <=> $a['percent']);
        $topBudgets = array_slice($budgets, 0, 4);

        View::render('dashboard/index', [
            'title' => 'Ringkasan',
            'activeNav' => 'dashboard',
            'summary' => $summary,
            'accounts' => $activeAccounts,
            'accountTypes' => AccountService::TYPES,
            'recentTx' => $recentTx,
            'topBudgets' => $topBudgets,
            'goals' => $goals,
            'byCategory' => $byCategory,
            'useCharts' => true,
            'useThree' => true,
            'extraScripts' => ['js/charts.js'],
        ]);
    }
}
