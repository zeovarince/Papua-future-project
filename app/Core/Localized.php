<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Applies admin-managed English fields over Indonesian base fields for public
 * views. Rows keep their original (raw) values in cache; empty English values
 * fall back to the Indonesian text so the existing dictionary translation keeps
 * working for legacy content.
 */
final class Localized
{
    public static function apply(?array $row, array $fields, ?string $locale = null): ?array
    {
        if ($row === null) {
            return null;
        }

        $locale ??= Language::current();
        if ($locale !== 'en') {
            return $row;
        }

        foreach ($fields as $field) {
            $englishKey = $field . '_en';
            if (!array_key_exists($englishKey, $row)) {
                continue;
            }
            $english = $row[$englishKey];
            if (is_scalar($english) && trim((string) $english) !== '') {
                $row[$field] = $english;
            }
        }

        return $row;
    }

    public static function rows(array $rows, array $fields, ?string $locale = null): array
    {
        if ($rows === []) {
            return $rows;
        }

        $locale ??= Language::current();
        if ($locale !== 'en') {
            return $rows;
        }

        foreach ($rows as $index => $row) {
            if (is_array($row)) {
                $rows[$index] = self::apply($row, $fields, $locale);
            }
        }

        return $rows;
    }
}
