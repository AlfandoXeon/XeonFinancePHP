<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AuthService;
use App\Services\CategoryService;

final class ProfileController
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly CategoryService $categoryService
    ) {
    }

    public function index(): void
    {
        $userId = Auth::requireAuth();
        View::render('profile/index', [
            'title' => 'Profil & Kategori',
            'activeNav' => 'profile',
            'incomeCategories' => $this->categoryService->listByUser($userId, 'income'),
            'expenseCategories' => $this->categoryService->listByUser($userId, 'expense'),
        ]);
    }

    public function updateProfile(Request $request): void
    {
        $userId = Auth::requireAuth();
        Auth::verifyCsrfOrRedirect($request, '/profile');

        $res = $this->authService->updateProfile(
            $userId,
            (string) $request->input('name', ''),
            (string) $request->input('email', '')
        );

        if (!$res['ok']) {
            Session::flash('error', (string) $res['error']);
            Response::redirect('/profile');
        }

        Auth::updateSessionUser((string) $res['user']['name'], (string) $res['user']['email']);
        Session::flash('success', 'Informasi profil berhasil diperbarui.');
        Response::redirect('/profile');
    }

    public function updatePassword(Request $request): void
    {
        $userId = Auth::requireAuth();
        Auth::verifyCsrfOrRedirect($request, '/profile');

        $res = $this->authService->changePassword(
            $userId,
            (string) $request->input('current_password', ''),
            (string) $request->input('new_password', ''),
            (string) $request->input('new_password_confirm', '')
        );

        if (!$res['ok']) {
            Session::flash('error', (string) $res['error']);
            Response::redirect('/profile');
        }

        Session::regenerate();
        Session::flash('success', 'Kata sandi berhasil diubah.');
        Response::redirect('/profile');
    }
}
