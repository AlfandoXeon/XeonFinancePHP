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

final class AccountController
{
    public function __construct(private readonly AccountService $accountService)
    {
    }

    public function index(): void
    {
        $userId = Auth::requireAuth();
        $all = $this->accountService->listForUser($userId, true);
        $active = array_values(array_filter($all, static fn (array $a): bool => (int) $a['is_archived'] === 0));
        $archived = array_values(array_filter($all, static fn (array $a): bool => (int) $a['is_archived'] === 1));
        $totalActive = array_sum(array_map(static fn (array $a): int => (int) $a['current_balance'], $active));

        View::render('accounts/index', [
            'title' => 'Rekening & Dompet',
            'activeNav' => 'accounts',
            'activeAccounts' => $active,
            'archivedAccounts' => $archived,
            'totalActive' => $totalActive,
            'types' => AccountService::TYPES,
        ]);
    }

    public function create(): void
    {
        Auth::requireAuth();
        View::render('accounts/form', [
            'title' => 'Tambah Rekening',
            'activeNav' => 'accounts',
            'account' => null,
            'types' => AccountService::TYPES,
            'accents' => AccountService::ACCENTS,
            'old' => Session::consumeOld(),
        ]);
    }

    public function store(Request $request): void
    {
        $userId = Auth::requireAuth();
        Auth::verifyCsrfOrRedirect($request, '/accounts');

        $post = $request->allPost();
        $res = $this->accountService->create($userId, $post);
        if (!$res['ok']) {
            Session::setOld($post);
            Session::flash('error', (string) $res['error']);
            Response::redirect('/accounts/create');
        }

        Session::flash('success', 'Rekening "' . $res['account']['name'] . '" berhasil ditambahkan.');
        Response::redirect('/accounts');
    }

    public function edit(Request $request, array $params): void
    {
        $userId = Auth::requireAuth();
        $account = $this->accountService->findForUser($userId, (int) ($params['id'] ?? 0));
        if ($account === null) {
            Session::flash('error', 'Rekening tidak ditemukan.');
            Response::redirect('/accounts');
        }

        View::render('accounts/form', [
            'title' => 'Ubah Rekening',
            'activeNav' => 'accounts',
            'account' => $account,
            'types' => AccountService::TYPES,
            'accents' => AccountService::ACCENTS,
            'old' => Session::consumeOld(),
        ]);
    }

    public function update(Request $request, array $params): void
    {
        $userId = Auth::requireAuth();
        $id = (int) ($params['id'] ?? 0);
        Auth::verifyCsrfOrRedirect($request, '/accounts');

        $res = $this->accountService->update($userId, $id, $request->allPost());
        if (!$res['ok']) {
            Session::flash('error', (string) $res['error']);
            Response::redirect('/accounts/' . $id . '/edit');
        }

        Session::flash('success', 'Data rekening berhasil diperbarui.');
        Response::redirect('/accounts');
    }

    public function adjust(Request $request, array $params): void
    {
        $userId = Auth::requireAuth();
        $id = (int) ($params['id'] ?? 0);
        Auth::verifyCsrfOrRedirect($request, '/accounts');

        $targetBalance = Format::parseRupiah((string) $request->input('target_balance', ''));
        if ($targetBalance === null) {
            Session::flash('error', 'Nominal saldo baru tidak valid.');
            Response::redirect('/accounts');
        }

        $res = $this->accountService->adjustBalance($userId, $id, $targetBalance, (string) $request->input('note', ''));
        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Saldo rekening berhasil disesuaikan.' : (string) $res['error']);
        Response::redirect('/accounts');
    }

    public function archive(Request $request, array $params): void
    {
        $userId = Auth::requireAuth();
        Auth::verifyCsrfOrRedirect($request, '/accounts');

        $res = $this->accountService->archive($userId, (int) ($params['id'] ?? 0));
        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Rekening berhasil diarsipkan.' : (string) $res['error']);
        Response::redirect('/accounts');
    }

    public function restore(Request $request, array $params): void
    {
        $userId = Auth::requireAuth();
        Auth::verifyCsrfOrRedirect($request, '/accounts');

        $res = $this->accountService->restore($userId, (int) ($params['id'] ?? 0));
        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Rekening berhasil diaktifkan kembali.' : (string) $res['error']);
        Response::redirect('/accounts');
    }
}
