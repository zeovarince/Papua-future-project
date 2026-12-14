<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Cache;
use App\Core\Database;
use PDO;

final class Partner
{
    public static function publicList(): array
    {
        return Cache::remember('partners:public', 60, static function (): array {
            return Database::connection()->query(
                'SELECT id, name, logo_path, sort_order FROM partners '
                . 'WHERE is_active = 1 AND logo_path IS NOT NULL '
                . 'ORDER BY sort_order, id'
            )->fetchAll(PDO::FETCH_ASSOC);
        });
    }

    public static function adminList(): array
    {
        return Database::connection()->query(
            'SELECT id, name, logo_path, sort_order, is_active, created_at '
            . 'FROM partners ORDER BY sort_order, id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare('SELECT * FROM partners WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $partner = $statement->fetch(PDO::FETCH_ASSOC);
        return is_array($partner) ? $partner : null;
    }

    public static function create(string $name, ?string $logoPath, int $sortOrder, bool $active): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO partners (name, logo_path, sort_order, is_active) '
            . 'VALUES (:name, :logo_path, :sort_order, :is_active)'
        );
        $statement->execute([
            'name' => trim($name),
            'logo_path' => $logoPath,
            'sort_order' => max(1, min(10000, $sortOrder)),
            'is_active' => $active ? 1 : 0,
        ]);
        Cache::clearPublic();
        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, string $name, ?string $logoPath, int $sortOrder, bool $active): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE partners SET name = :name, logo_path = :logo_path, sort_order = :sort_order, is_active = :is_active '
            . 'WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'name' => trim($name),
            'logo_path' => $logoPath,
            'sort_order' => max(1, min(10000, $sortOrder)),
            'is_active' => $active && $logoPath !== null && $logoPath !== '' ? 1 : 0,
        ]);
        Cache::clearPublic();
    }

    public static function delete(int $id): void
    {
        $statement = Database::connection()->prepare('DELETE FROM partners WHERE id = :id');
        $statement->execute(['id' => $id]);
        Cache::clearPublic();
    }
}
