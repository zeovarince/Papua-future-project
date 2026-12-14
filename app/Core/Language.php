<?php

declare(strict_types=1);

namespace App\Core;

final class Language
{
    private static ?array $englishDictionary = null;

    public static function current(): string
    {
        return Session::get('language', 'id') === 'en' ? 'en' : 'id';
    }

    public static function translateHtml(string $html): string
    {
        if (self::current() !== 'en') {
            return $html;
        }

        $dictionary = self::dictionary();
        $protected = [];
        $html = preg_replace_callback(
            '~<(script|style)\b[^>]*>.*?</\1\s*>~is',
            static function (array $match) use (&$protected): string {
                $key = "\x1A" . count($protected) . "\x1A";
                $protected[$key] = $match[0];
                return $key;
            },
            $html
        ) ?? $html;

        $translate = static function (string $value) use ($dictionary): string {
            $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $leading = '';
            $trailing = '';
            if (preg_match('/^\s+/u', $decoded, $match) === 1) {
                $leading = $match[0];
            }
            if (preg_match('/\s+$/u', $decoded, $match) === 1) {
                $trailing = $match[0];
            }
            $phrase = preg_replace('/\s+/u', ' ', trim($decoded)) ?? trim($decoded);
            if ($phrase === '') {
                return $value;
            }

            $translated = $dictionary[$phrase] ?? null;
            if ($translated === null && preg_match('/^(\d+) program yang lahir dari kebutuhan nyata anak-anak dan komunitas di Papua Barat\.$/iu', $phrase, $match) === 1) {
                $translated = $match[1] . ' programs shaped by the real needs of children and communities in West Papua.';
            }
            if ($translated === null && preg_match('/^Tampilkan gambar (\d+) dari (\d+)$/u', $phrase, $match) === 1) {
                $translated = 'Show image ' . $match[1] . ' of ' . $match[2];
            }
            if ($translated === null && preg_match('/^Banner program (.+)$/u', $phrase, $match) === 1) {
                $translated = 'Program banner: ' . ($dictionary[$match[1]] ?? $match[1]);
            }
            if ($translated === null && preg_match('/^Banner berita (.+)$/u', $phrase, $match) === 1) {
                $translated = 'News banner: ' . ($dictionary[$match[1]] ?? $match[1]);
            }
            if ($translated === null && preg_match('/^Lihat detail (.+)$/u', $phrase, $match) === 1) {
                $translated = 'View details of ' . ($dictionary[$match[1]] ?? $match[1]);
            }
            if ($translated === null && preg_match('/^Lihat program (.+)$/u', $phrase, $match) === 1) {
                $translated = 'View program ' . ($dictionary[$match[1]] ?? $match[1]);
            }
            if ($translated === null && preg_match('/^Dokumentasi (.+)$/u', $phrase, $match) === 1) {
                $translated = 'Documentation: ' . ($dictionary[$match[1]] ?? $match[1]);
            }
            if ($translated === null && preg_match('/^(.+) — Program Papua Future Project$/u', $phrase, $match) === 1) {
                $translated = ($dictionary[$match[1]] ?? $match[1]) . ' — Papua Future Project Program';
            }
            if ($translated === null && preg_match('/^(.+) — Berita Papua Future Project$/u', $phrase, $match) === 1) {
                $translated = ($dictionary[$match[1]] ?? $match[1]) . ' — Papua Future Project News';
            }
            if ($translated === null) {
                return $value;
            }

            return htmlspecialchars($leading . $translated . $trailing, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };

        $html = preg_replace_callback(
            '/>([^<>]+)</u',
            static fn (array $match): string => '>' . $translate($match[1]) . '<',
            $html
        ) ?? $html;

        $html = preg_replace_callback(
            '/\b(aria-label|aria-description|alt|title|placeholder|content|data-caption|data-home-story-text|data-home-story-highlight|data-region-intro-label)="([^"]*)"/u',
            static fn (array $match): string => $match[1] . '="' . $translate($match[2]) . '"',
            $html
        ) ?? $html;

        return strtr($html, $protected);
    }

    private static function dictionary(): array
    {
        if (self::$englishDictionary === null) {
            self::$englishDictionary = require APP_ROOT . '/app/Lang/en.php';
        }

        return self::$englishDictionary;
    }
}
