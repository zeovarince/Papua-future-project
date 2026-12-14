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
        $language = (string) $request->post('language', 'id');
        Session::put('language', $language === 'en' ? 'en' : 'id');

        $returnTo = (string) $request->post('return_to', '/');
        if ($returnTo === '' || $returnTo[0] !== '/' || str_starts_with($returnTo, '//') || preg_match('/[\r\n\\\\]/', $returnTo) === 1) {
            $returnTo = '/';
        }

        return Response::redirect($returnTo);
    }
}
