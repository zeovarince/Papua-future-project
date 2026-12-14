<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\SecurityLogger;
use App\Core\View;
use App\Models\Partner;
use App\Services\ProgramImageService;
use Throwable;

final class PartnerController
{
    public function index(): Response
    {
        return View::render('admin/partners/index', [
            'title' => 'Logo Mitra',
            'page' => 'partners',
            'breadcrumb' => ['Admin', 'Konten', 'Logo Mitra'],
            'partners' => Partner::adminList(),
            'success' => Flash::get('success'),
            'error' => Flash::get('error'),
        ], 'admin');
    }

    public function store(Request $request): Response
    {
        $name = $this->name($request->post('name', ''));
        if ($name === null) {
            Flash::set('error', 'Nama mitra wajib diisi, maksimal 160 karakter.');
            return Response::redirect('/admin/mitra#tambah-mitra');
        }

        $sortOrder = $this->sortOrder($request->post('sort_order', count(Partner::adminList()) + 1));
        $id = Partner::create($name, null, $sortOrder, false);
        $storedPath = null;

        try {
            $storedPath = (new ProgramImageService())->store($request->file('logo'), $id, 'partners');
            $active = $request->post('is_active') === '1' && $storedPath !== null;
            Partner::update($id, $name, $storedPath, $sortOrder, $active);
            Flash::set('success', $storedPath === null
                ? 'Mitra disimpan sebagai draf. Unggah logo sebelum menampilkannya di website.'
                : 'Logo mitra berhasil ditambahkan.');
        } catch (Throwable $exception) {
            (new ProgramImageService())->delete($storedPath);
            Partner::delete($id);
            Flash::set('error', $exception->getMessage());
        }

        return Response::redirect('/admin/mitra#daftar-mitra');
    }

    public function update(Request $request, int $id): Response
    {
        $partner = Partner::find($id);
        if ($partner === null) {
            Flash::set('error', 'Mitra tidak ditemukan.');
            return Response::redirect('/admin/mitra');
        }

        $name = $this->name($request->post('name', ''));
        if ($name === null) {
            Flash::set('error', 'Nama mitra wajib diisi, maksimal 160 karakter.');
            return Response::redirect('/admin/mitra#daftar-mitra');
        }

        $sortOrder = $this->sortOrder($request->post('sort_order', $partner['sort_order']));
        $oldPath = $partner['logo_path'] !== null ? (string) $partner['logo_path'] : null;
        $logoPath = $oldPath;
        $storedPath = null;
        $images = new ProgramImageService();

        try {
            $upload = $request->file('logo');
            if ($upload !== null && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $storedPath = $images->store($upload, $id, 'partners');
                $logoPath = $storedPath;
            }

            $active = $request->post('is_active') === '1' && $logoPath !== null;
            Partner::update($id, $name, $logoPath, $sortOrder, $active);
            if ($oldPath !== null && $oldPath !== $logoPath) {
                $images->delete($oldPath);
            }

            Flash::set('success', $logoPath === null
                ? 'Data mitra disimpan sebagai draf karena logonya belum tersedia.'
                : 'Data mitra berhasil diperbarui.');
        } catch (Throwable $exception) {
            $images->delete($storedPath);
            Flash::set('error', $exception->getMessage());
        }

        return Response::redirect('/admin/mitra#daftar-mitra');
    }

    public function destroy(Request $request, int $id): Response
    {
        $partner = Partner::find($id);
        if ($partner !== null) {
            Partner::delete($id);
            (new ProgramImageService())->delete($partner['logo_path'] !== null ? (string) $partner['logo_path'] : null);
            SecurityLogger::record('partner_deleted', $request, $id);
            Flash::set('success', 'Mitra berhasil dihapus.');
        }

        return Response::redirect('/admin/mitra#daftar-mitra');
    }

    private function name(mixed $value): ?string
    {
        if (!is_scalar($value)) {
            return null;
        }
        $name = trim((string) $value);
        return $name !== '' && mb_strlen($name) <= 160 ? $name : null;
    }

    private function sortOrder(mixed $value): int
    {
        $sortOrder = filter_var($value, FILTER_VALIDATE_INT);
        return $sortOrder === false ? 1 : max(1, min(10000, $sortOrder));
    }
}
