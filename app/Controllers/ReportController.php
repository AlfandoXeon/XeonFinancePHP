<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Services\ReportService;

final class ReportController
{
    public function __construct(private readonly ReportService $reports)
    {
    }

    public function index(Request $request): void
    {
        $userId = Auth::requireAuth();
        $month = (string) $request->query('month', date('Y-m'));
        if (!Validator::isValidMonth($month)) {
            $month = date('Y-m');
        }

        $summary = $this->reports->dashboardSummary($userId, $month);
        $sixMonth = $this->reports->sixMonthCashflow($userId, $month);
        $byCategory = $this->reports->expenseByCategory($userId, $month);

        View::render('reports/index', [
            'title' => 'Laporan Keuangan',
            'activeNav' => 'reports',
            'month' => $month,
            'summary' => $summary,
            'sixMonth' => $sixMonth,
            'byCategory' => $byCategory,
            'useCharts' => true,
            'extraScripts' => ['js/charts.js'],
        ]);
    }

    public function exportCsv(Request $request): void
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

        $month = (string) $request->query('month', '');
        if ($month !== '' && Validator::isValidMonth($month) && $filters['date_from'] === '' && $filters['date_to'] === '') {
            $filters['date_from'] = $month . '-01';
            $filters['date_to'] = date('Y-m-t', strtotime($filters['date_from']));
        }

        $csv = $this->reports->exportTransactionsCsv($userId, $filters);
        $filename = 'xeonfinance-transaksi-' . ($month !== '' ? $month : date('Y-m-d')) . '.csv';
        Response::csv($filename, $csv['headers'], $csv['rows']);
    }
}
