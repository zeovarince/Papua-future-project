<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class LanguageController
{
    public function update(Request $request): Response
    {
        $languageValue = $request->post('language', 'id');
        $language = is_scalar($languageValue) ? (string) $languageValue : 'id';
        Session::put('language', $language === 'en' ? 'en' : 'id');

        $returnToValue = $request->post('return_to', '/');
        $returnTo = is_scalar($returnToValue) ? (string) $returnToValue : '/';
        if ($returnTo === '' || $returnTo[0] !== '/' || str_starts_with($returnTo, '//') || preg_match('/[\r\n\\\\]/', $returnTo) === 1) {
            $returnTo = '/';
        }

        return Response::redirect($returnTo);
    }
}
