<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\ContactMessage;
use App\Models\Post;
use PDO;

final class DashboardController
{
    public function index(Request $request): Response
    {
        $admin = Session::get('admin', []);
        $adminName = (string) ($admin['name'] ?? 'Admin');
        $db = Database::connection();
        $totalMessagesCount = (int) $db->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn();
        $draftPostsCount = (int) $db->query(
            'SELECT COUNT(*) FROM posts WHERE is_published = 0 OR published_at > CURRENT_TIMESTAMP'
        )->fetchColumn();
        $latestMessages = $db->query(
            'SELECT id, full_name, email, message, is_read, created_at '
            . 'FROM contact_messages ORDER BY created_at DESC, id DESC LIMIT 5'
        )->fetchAll(PDO::FETCH_ASSOC);
        $latestPosts = $db->query(
            'SELECT id, title, category, is_published, published_at '
            . 'FROM posts ORDER BY published_at DESC, id DESC LIMIT 5'
        )->fetchAll(PDO::FETCH_ASSOC);
        $programsTotal = (int) $db->query('SELECT COUNT(*) FROM programs')->fetchColumn();
        $programsPublished = (int) $db->query('SELECT COUNT(*) FROM programs WHERE is_published = 1')->fetchColumn();
        $teamTotal = (int) $db->query('SELECT COUNT(*) FROM team_members')->fetchColumn();
        $teamGroups = $db->query('SELECT member_group, COUNT(*) AS total FROM team_members GROUP BY member_group')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
        $teamNoteParts = [];
        foreach (['CORE' => 'inti', 'INTERN' => 'magang', 'VOLUNTEER' => 'relawan'] as $group => $label) {
            $groupTotal = (int) ($teamGroups[$group] ?? 0);
            if ($groupTotal > 0) {
                $teamNoteParts[] = "{$groupTotal} {$label}";
            }
        }
        $contentSummary = [
            [
                'label' => 'Galeri Tentang Kami',
                'value' => (int) $db->query('SELECT COUNT(*) FROM about_gallery_photos')->fetchColumn(),
                'note' => 'foto dokumentasi',
                'url' => url('/admin/galeri'),
                'icon' => 'camera',
            ],
            [
                'label' => 'Logo Mitra',
                'value' => (int) $db->query('SELECT COUNT(*) FROM partners')->fetchColumn(),
                'note' => 'mitra terdaftar',
                'url' => url('/admin/mitra'),
                'icon' => 'hand-heart',
            ],
            [
                'label' => 'FAQ',
                'value' => (int) $db->query('SELECT COUNT(*) FROM faqs')->fetchColumn(),
                'note' => 'pertanyaan umum',
                'url' => url('/admin/faq'),
                'icon' => 'help-circle',
            ],
            [
                'label' => 'Batch',
                'value' => (int) $db->query('SELECT COUNT(*) FROM batches')->fetchColumn(),
                'note' => 'periode intern & relawan',
                'url' => url('/admin/batch'),
                'icon' => 'layers',
            ],
        ];

        return View::render('admin/dashboard/index', [
            'title' => "Selamat datang kembali, {$adminName}",
            'subtitle' => 'Berikut ringkasan aktivitas dan konten terbaru Papua Future Project.',
            'page' => 'dashboard',
            'admin' => $admin,
            'breadcrumb' => ['Admin', 'Ringkasan'],
            'metrics' => [
                'unread_messages' => [
                    'label' => 'Pesan belum dibaca',
                    'value' => ContactMessage::unreadCount(),
                    'note' => "dari {$totalMessagesCount} pesan",
                    'url' => url('/admin/pesan'),
                    'icon' => 'mail',
                    'tone' => 'blue',
                ],
                'published_posts' => [
                    'label' => 'Berita terbit',
                    'value' => Post::countPublished(),
                    'note' => "{$draftPostsCount} draf",
                    'url' => url('/admin/berita'),
                    'icon' => 'newspaper',
                    'tone' => 'sky',
                ],
                'programs' => [
                    'label' => 'Program',
                    'value' => $programsTotal,
                    'note' => "{$programsPublished} terbit",
                    'url' => url('/admin/program'),
                    'icon' => 'book-open',
                    'tone' => 'green',
                ],
                'team' => [
                    'label' => 'Anggota tim',
                    'value' => $teamTotal,
                    'note' => $teamNoteParts === [] ? 'belum ada data' : implode(', ', $teamNoteParts),
                    'url' => url('/admin/tim/penggerak'),
                    'icon' => 'users',
                    'tone' => 'amber',
                ],
            ],
            'latestMessages' => $latestMessages,
            'latestPosts' => $latestPosts,
            'contentSummary' => $contentSummary,
        ], 'admin');
    }
}
