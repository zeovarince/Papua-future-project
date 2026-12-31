<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Cache;
use PDO;

final class AboutContent
{
    public static function current(): ?array
    {
        return Cache::remember('about:current', 60, static function (): ?array {
            $statement = Database::connection()->query('SELECT id, story, story_en, vision, vision_en, mission, mission_en, updated_at FROM about_content WHERE id = 1 LIMIT 1');
            $row = $statement->fetch(PDO::FETCH_ASSOC);
            return is_array($row) ? $row : null;
        });
    }

    public static function save(array $values): void
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO about_content (id, story, story_en, vision, vision_en, mission, mission_en) '
            . 'VALUES (1, :story, :story_en, :vision, :vision_en, :mission, :mission_en) '
            . 'ON DUPLICATE KEY UPDATE story = VALUES(story), story_en = VALUES(story_en), '
            . 'vision = VALUES(vision), vision_en = VALUES(vision_en), '
            . 'mission = VALUES(mission), mission_en = VALUES(mission_en)'
        );
        $statement->execute([
            'story' => $values['story'],
            'story_en' => $values['story_en'] ?? null,
            'vision' => $values['vision'],
            'vision_en' => $values['vision_en'] ?? null,
            'mission' => $values['mission'],
            'mission_en' => $values['mission_en'] ?? null,
        ]);
        Cache::clearPublic();
    }
}
