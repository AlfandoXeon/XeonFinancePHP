<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\CategoryService;

final class CategoryController
{
    public function __construct(private readonly CategoryService $categoryService)
    {
    }

    public function store(Request $request): void
    {
        $userId = Auth::requireAuth();
        Auth::verifyCsrfOrRedirect($request, '/profile');

        $res = $this->categoryService->create(
            $userId,
            (string) $request->input('name', ''),
            (string) $request->input('type', '')
        );

        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Kategori baru berhasil ditambahkan.' : (string) $res['error']);
        Response::redirect('/profile');
    }

    public function delete(Request $request, array $params): void
    {
        $userId = Auth::requireAuth();
        Auth::verifyCsrfOrRedirect($request, '/profile');

        $res = $this->categoryService->delete($userId, (int) ($params['id'] ?? 0));
        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Kategori berhasil dihapus.' : (string) $res['error']);
        Response::redirect('/profile');
    }
}
