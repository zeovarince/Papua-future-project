<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\GalleryPhoto;
use App\Services\ProgramImageService;
use Throwable;

final class GalleryController
{
    public function index(): Response
    {
        return View::render('admin/gallery/index', [
            'title' => 'Galeri Tentang Kami',
            'page' => 'gallery',
            'breadcrumb' => ['Admin', 'Konten', 'Galeri Tentang Kami'],
            'photos' => GalleryPhoto::adminList(),
            'errors' => Flash::get('errors', []),
        ], 'admin');
    }

    public function store(Request $request): Response
    {
        $captionValue = $request->post('caption', '');
        $caption = is_scalar($captionValue) ? trim((string) $captionValue) : '';
        $captionEnValue = $request->post('caption_en', '');
        $captionEn = is_scalar($captionEnValue) ? trim((string) $captionEnValue) : '';
        $sortValue = $request->post('sort_order', '');
        $sortOrder = filter_var($sortValue, FILTER_VALIDATE_INT);
        if ($sortOrder === false || $sortOrder < 1) {
            $sortOrder = count(GalleryPhoto::adminList()) + 1;
        }

        $file = $request->file('photo');
        if ($caption !== '' && mb_strlen($caption) > 160) {
            return $this->invalid('Caption maksimal 160 karakter.');
        }
        if ($captionEn !== '' && mb_strlen($captionEn) > 160) {
            return $this->invalid('Caption bahasa Inggris maksimal 160 karakter.');
        }
        if ($caption === '') {
            return $this->invalid('Caption foto wajib diisi.');
        }
        if ($file === null || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $this->invalid('Pilih satu foto untuk diunggah.');
        }

        $images = new ProgramImageService();
        $storedPath = null;

        try {
            $storedPath = $images->store($file, 1, 'about');
            if ($storedPath === null) {
                return $this->invalid('Pilih satu foto untuk diunggah.');
            }
            $optimizedDimensions = @getimagesize(PUBLIC_ROOT . '/uploads/' . $storedPath);
            $width = is_array($optimizedDimensions) ? (int) $optimizedDimensions[0] : 4;
            $height = is_array($optimizedDimensions) ? (int) $optimizedDimensions[1] : 3;
            GalleryPhoto::create($storedPath, $caption, $width, $height, (int) $sortOrder, $captionEn);
            Flash::set('success', 'Foto galeri berhasil ditambahkan.');
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                $images->delete($storedPath);
            }
            Flash::set('error', $exception->getMessage());
        }

        return Response::redirect('/admin/galeri');
    }

    public function update(Request $request, int $id): Response
    {
        $photo = GalleryPhoto::find($id);
        if ($photo === null) {
            Flash::set('error', 'Foto galeri tidak ditemukan.');
            return Response::redirect('/admin/galeri');
        }

        $captionValue = $request->post('caption', '');
        $caption = is_scalar($captionValue) ? trim((string) $captionValue) : '';
        $captionEnValue = $request->post('caption_en', '');
        $captionEn = is_scalar($captionEnValue) ? trim((string) $captionEnValue) : '';
        $sortOrder = filter_var($request->post('sort_order', 1), FILTER_VALIDATE_INT);
        if ($caption === '' || $sortOrder === false || $sortOrder < 1 || $sortOrder > 10000 || mb_strlen($caption) > 160) {
            Flash::set('error', 'Caption wajib diisi dan nomor urut harus valid.');
            return Response::redirect('/admin/galeri');
        }
        if (mb_strlen($captionEn) > 160) {
            Flash::set('error', 'Caption bahasa Inggris maksimal 160 karakter.');
            return Response::redirect('/admin/galeri');
        }

        GalleryPhoto::update($id, $caption, $sortOrder, $request->post('is_published') === '1', $captionEn);
        Flash::set('success', 'Caption dan pengaturan foto berhasil disimpan.');
        return Response::redirect('/admin/galeri');
    }

    public function destroy(Request $request, int $id): Response
    {
        $photo = GalleryPhoto::find($id);
        if ($photo !== null) {
            GalleryPhoto::delete($id);
            (new ProgramImageService())->delete((string) $photo['image_source']);
            Flash::set('success', 'Foto galeri berhasil dihapus.');
        }
        return Response::redirect('/admin/galeri');
    }

    private function invalid(string $message): Response
    {
        Flash::set('error', $message);
        return Response::redirect('/admin/galeri#tambah-foto');
    }
}
