<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Cache;
use App\Core\Database;
use App\Core\Localized;
use PDO;

final class GalleryPhoto
{
    public static function publicList(): array
    {
        $rows = Cache::remember('about:gallery', 60, static function (): array {
            return Database::connection()->query(
                'SELECT id, image_source, caption, caption_en, image_width, image_height, sort_order '
                . 'FROM about_gallery_photos WHERE is_published = 1 ORDER BY sort_order, id'
            )->fetchAll(PDO::FETCH_ASSOC);
        });
        return Localized::rows($rows, ['caption']);
    }

    public static function adminList(): array
    {
        return Database::connection()->query(
            'SELECT id, image_source, caption, caption_en, image_width, image_height, sort_order, is_published, created_at '
            . 'FROM about_gallery_photos ORDER BY sort_order, id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare('SELECT * FROM about_gallery_photos WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $photo = $statement->fetch(PDO::FETCH_ASSOC);
        return is_array($photo) ? $photo : null;
    }

    public static function create(string $source, string $caption, int $width, int $height, int $sortOrder, ?string $captionEn = null): int
    {
        $captionEn = $captionEn === null || trim($captionEn) === '' ? null : trim($captionEn);
        $statement = Database::connection()->prepare(
            'INSERT INTO about_gallery_photos (image_source, caption, caption_en, image_width, image_height, sort_order, is_published) '
            . 'VALUES (:source, :caption, :caption_en, :width, :height, :sort_order, 1)'
        );
        $statement->execute([
            'source' => $source,
            'caption' => $caption,
            'caption_en' => $captionEn,
            'width' => max(1, min(8000, $width)),
            'height' => max(1, min(8000, $height)),
            'sort_order' => max(1, min(10000, $sortOrder)),
        ]);
        Cache::clearPublic();
        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, string $caption, int $sortOrder, bool $published, ?string $captionEn = null): void
    {
        $captionEn = $captionEn === null || trim($captionEn) === '' ? null : trim($captionEn);
        $statement = Database::connection()->prepare(
            'UPDATE about_gallery_photos SET caption = :caption, caption_en = :caption_en, sort_order = :sort_order, is_published = :published WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'caption' => $caption,
            'caption_en' => $captionEn,
            'sort_order' => max(1, min(10000, $sortOrder)),
            'published' => $published ? 1 : 0,
        ]);
        Cache::clearPublic();
    }

    public static function delete(int $id): void
    {
        $statement = Database::connection()->prepare('DELETE FROM about_gallery_photos WHERE id = :id');
        $statement->execute(['id' => $id]);
        Cache::clearPublic();
    }
}
