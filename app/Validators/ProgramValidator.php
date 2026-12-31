<?php

declare(strict_types=1);

namespace App\Validators;

final class ProgramValidator
{
    public static function validate(array $input, ?int $id = null): array
    {
        $fields = ['slug','category_label','title','summary','tagline','body','activities','partners','stat1_value','stat1_label','stat2_value','stat2_label'];
        $englishFields = ['category_label_en','title_en','summary_en','tagline_en','body_en','activities_en'];
        $data = [];
        foreach ($fields as $field) {
            $data[$field] = isset($input[$field]) && is_scalar($input[$field]) ? trim((string) $input[$field]) : '';
        }
        foreach ($englishFields as $field) {
            $value = isset($input[$field]) && is_scalar($input[$field]) ? trim((string) $input[$field]) : '';
            $data[$field] = $value === '' ? null : $value;
        }
        $slug = strtolower($data['slug']);
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $slug), '-');
        $data['slug'] = $slug;
        $sort = filter_var($input['sort_order'] ?? 0, FILTER_VALIDATE_INT);
        $data['sort_order'] = $sort === false ? 0 : max(-10000, min(10000, $sort));
        $data['is_featured'] = !empty($input['is_featured']) ? 1 : 0;
        $data['is_published'] = !empty($input['is_published']) ? 1 : 0;
        $data['info_rows'] = self::encodeInfoRows($input['info_rows'] ?? '');
        $errors = [];
        foreach (['category_label'=>40,'title'=>160,'summary'=>400,'tagline'=>220] as $field => $max) {
            if ($data[$field] === '' || mb_strlen($data[$field]) > $max) $errors[$field] = "Wajib diisi, maksimal {$max} karakter.";
        }
        if ($data['body'] === '') $errors['body'] = 'Isi deskripsi program.';
        if ($slug === '' || strlen($slug) > 160) $errors['slug'] = 'Slug wajib diisi dan maksimal 160 karakter.';
        foreach (['category_label_en'=>40,'title_en'=>160,'summary_en'=>400,'tagline_en'=>220] as $field => $max) {
            if ($data[$field] !== null && mb_strlen($data[$field]) > $max) {
                $errors[$field] = "Versi Inggris maksimal {$max} karakter.";
            }
        }
        return [$data, $errors];
    }

    private static function encodeInfoRows(mixed $input): ?string
    {
        $rowsText = is_scalar($input) ? trim((string) $input) : '';
        $rows = [];
        foreach (preg_split('/\R/', $rowsText) ?: [] as $line) {
            if (trim($line) === '') continue;
            [$label, $value] = array_pad(explode('|', $line, 2), 2, '');
            if (trim($label) !== '' && trim($value) !== '') $rows[] = ['label' => trim($label), 'value' => trim($value)];
        }
        return $rows === [] ? null : json_encode(array_slice($rows, 0, 8), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
