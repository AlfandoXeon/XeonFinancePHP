<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Validator;
use App\Repositories\CategoryRepository;

final class CategoryService
{
    private const DEFAULT_INCOME = [
        'Gaji',
        'Bonus',
        'Usaha & Freelance',
        'Investasi',
        'Lainnya',
    ];

    private const DEFAULT_EXPENSE = [
        'Makanan & Minuman',
        'Belanja Harian',
        'Transportasi',
        'Tagihan & Utilitas',
        'Kesehatan',
        'Hiburan',
        'Pendidikan',
        'Tabungan',
        'Cicilan & Utang',
        'Lainnya',
    ];

    public function __construct(private readonly CategoryRepository $categories)
    {
    }

    public function seedDefaults(int $userId): void
    {
        foreach (self::DEFAULT_INCOME as $name) {
            $this->categories->create($userId, $name, 'income', true);
        }
        foreach (self::DEFAULT_EXPENSE as $name) {
            $this->categories->create($userId, $name, 'expense', true);
        }
    }

    /** @return list<array> */
    public function listByUser(int $userId, ?string $type = null): array
    {
        return $this->categories->listByUser($userId, $type);
    }

    public function findByNameAndType(int $userId, string $name, string $type): ?array
    {
        return $this->categories->findByNameAndType($userId, $name, $type);
    }

    public function create(int $userId, string $name, string $type): array
    {
        $cleanName = Validator::cleanString($name, 60);
        if ($cleanName === '') {
            return ['ok' => false, 'error' => 'Nama kategori wajib diisi.'];
        }
        if (!in_array($type, ['income', 'expense'], true)) {
            return ['ok' => false, 'error' => 'Jenis kategori tidak valid.'];
        }
        if ($this->categories->findByNameAndType($userId, $cleanName, $type) !== null) {
            return ['ok' => false, 'error' => 'Kategori dengan nama dan jenis tersebut sudah ada.'];
        }

        $id = $this->categories->create($userId, $cleanName, $type, false);
        return ['ok' => true, 'category' => $this->categories->findByIdForUser($id, $userId)];
    }

    public function delete(int $userId, int $categoryId): array
    {
        $cat = $this->categories->findByIdForUser($categoryId, $userId);
        if ($cat === null) {
            return ['ok' => false, 'error' => 'Kategori tidak ditemukan.'];
        }
        if ((int) $cat['is_default'] === 1) {
            return ['ok' => false, 'error' => 'Kategori bawaan sistem tidak dapat dihapus.'];
        }
        $deleted = $this->categories->deleteForUser($categoryId, $userId);
        return $deleted
            ? ['ok' => true]
            : ['ok' => false, 'error' => 'Gagal menghapus kategori.'];
    }
}
