<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Cache;
use App\Core\Database;
use App\Core\Logger;
use PDO;
use Throwable;

final class AssistantKnowledgeBase
{
    private const PUBLIC_DOCUMENTS_CACHE_KEY = 'assistant:public-documents:v3';

    private const PUBLIC_PAGE_LABELS = [
        '/' => 'Beranda PFP',
        '/tentang' => 'Tentang Kami PFP',
        '/program' => 'Program PFP',
        '/berita' => 'Berita dan Kegiatan PFP',
        '/bergabung' => 'Pendaftaran Relawan dan Magang PFP',
        '/kontak' => 'Kontak PFP',
        '/donasi' => 'Donasi PFP',
        '/donasi/selesai' => 'Status Donasi PFP',
    ];

    private const PAGE_KEY_PATHS = [
        'home' => '/',
        'about' => '/tentang',
        'program' => '/program',
        'news' => '/berita',
        'join' => '/bergabung',
        'contact' => '/kontak',
        'donation' => '/donasi',
        'donation-finish' => '/donasi/selesai',
    ];

    private const STOP_WORDS = [
        'apa', 'apakah', 'siapa', 'bagaimana', 'dimana', 'mana', 'kapan', 'kenapa', 'mengapa', 'berapa',
        'tolong', 'jelaskan', 'ceritakan', 'tentang', 'dengan', 'untuk', 'dari', 'yang', 'dan', 'atau',
        'ini', 'itu', 'kah', 'nya', 'saja', 'saya', 'aku', 'kami', 'kita', 'anda', 'kamu', 'bisa', 'boleh',
        'the', 'a', 'an', 'is', 'are', 'was', 'were', 'what', 'who', 'how', 'where', 'when', 'why', 'which',
        'tell', 'me', 'about', 'please', 'can', 'could', 'would', 'do', 'does', 'did', 'in', 'on', 'at', 'for',
        'to', 'of', 'and', 'or', 'with', 'from', 'this', 'that', 'it', 'your', 'our', 'we', 'they', 'their',
        'yg', 'bersama', 'menarik', 'seru', 'bagus', 'mereka', 'dia', 'beliau', 'terus', 'lalu', 'them',
        'sekarang', 'terbaru', 'terkini', 'current', 'currently', 'latest', 'status', 'jelasin', 'kasih', 'beri',
        'informasi', 'info', 'detail', 'details', 'should', 'become', 'menjadi', 'ask', 'asking',
        'does', 'did', 'have', 'has', 'had', 'run', 'runs', 'about', 'tell', 'describe', 'explain', 'list',
        'mau', 'ingin', 'pengen', 'pingin', 'gimana', 'gmn', 'cara', 'caranya', 'gitu', 'dong', 'kak', 'kakak',
        'min', 'mimin', 'deh', 'sih', 'nih', 'tuh', 'kalo', 'kalau', 'lewat', 'via', 'pakai', 'pake',
        'menggunakan', 'punya', 'adalah', 'ya', 'yaa', 'seperti', 'contoh',
    ];

    private const KEY_ENTITIES = ['pfp', 'mansinam', 'bhrisco', 'jordy', 'papua'];

    private const SCOPE_ANCHORS = [
        'pfp', 'papua', 'mansinam', 'manokwari', 'bhrisco', 'jordy', 'pendidikan', 'education',
        'literasi', 'literacy', 'relawan', 'volunteer', 'magang', 'internship', 'program',
        'kegiatan', 'activity', 'tim', 'team', 'founder', 'pendiri', 'mitra', 'partner',
        'kesehatan', 'health', 'imunisasi', 'kampung', 'community', 'komunitas', 'wilayah', 'region',
        'lingkungan', 'environment', 'iklim', 'climate', 'adat', 'anak', 'bergabung', 'daftar', 'pendaftaran', 'kesempatan',
        'media', 'liputan', 'berita', 'pemberitaan', 'rekrutmen', 'lowongan', 'deadline', 'syarat',
        'dibuka', 'membuka', 'open', 'registration', 'application', 'apply', 'daftar', 'pendaftaran',
        'donasi', 'donation', 'donatur', 'donor', 'donate', 'sumbang', 'sumbangan', 'bayar', 'pembayaran',
        'payment', 'transfer', 'rekening', 'midtrans', 'checkout', 'qris', 'bank', 'nominal', 'infaq', 'sedekah',
    ];

    /** @param list<array{role:string,content:string}> $history
     *  @return list<array{role:string,content:string}>
     */
    public function relevantConversationContext(string $question, array $history): array
    {
        if ($history === []) {
            return [];
        }

        $recentHistory = array_slice($history, -6);
        $historyText = implode(' ', array_column($recentHistory, 'content'));
        $hasPfpContext = preg_match('/\b(?:papua\s+future\s+project|pfp|papua|mansinam|manokwari|bhrisco|jordy)\b/iu', $historyText) === 1;
        return $hasPfpContext ? $recentHistory : [];
    }

    /** @return array{label:string,title:string,document:?array} */
    public function activePageContext(mixed $pageValue, mixed $titleValue, mixed $pathValue = ''): array
    {
        $page = is_scalar($pageValue) ? strtolower(trim((string) $pageValue)) : '';
        $labels = [
            'home' => 'Beranda PFP',
            'about' => 'Tentang Kami PFP',
            'program' => 'Halaman Program PFP',
            'program-detail' => 'Detail program PFP',
            'news' => 'Halaman Berita dan Kegiatan PFP',
            'news-detail' => 'Detail berita atau kegiatan PFP',
            'join' => 'Halaman Pendaftaran PFP',
            'contact' => 'Halaman Kontak PFP',
            'donation' => 'Halaman Donasi PFP',
            'donation-finish' => 'Halaman Status Donasi PFP',
        ];
        if (!array_key_exists($page, $labels)) {
            $page = '';
        }
        $label = $labels[$page] ?? 'Halaman publik PFP';
        $title = '';
        $document = null;
        $documents = null;

        if (in_array($page, ['program-detail', 'news-detail'], true) && is_scalar($titleValue)) {
            $requestedTitle = trim(mb_substr(strip_tags((string) $titleValue), 0, 180, 'UTF-8'));
            if ($requestedTitle !== '') {
                $documents = $this->publicDocuments();
                $normalizedTitle = mb_strtolower($requestedTitle, 'UTF-8');
                foreach ($documents as $candidate) {
                    if (mb_strtolower(trim((string) $candidate['title']), 'UTF-8') === $normalizedTitle) {
                        $document = $candidate;
                        $title = (string) $candidate['title'];
                        break;
                    }
                }
            }
        }

        if ($document === null) {
            $normalizedPath = $this->normalizePublicPath($pathValue);
            if ($normalizedPath === '' && $page !== '' && isset(self::PAGE_KEY_PATHS[$page])) {
                $normalizedPath = self::PAGE_KEY_PATHS[$page];
            }
            if ($normalizedPath !== '') {
                $documents ??= $this->publicDocuments();
                foreach ($documents as $candidate) {
                    if (($candidate['category'] ?? '') === 'PAGE'
                        && ($candidate['meta_label'] ?? '') === 'PAGE:' . $normalizedPath) {
                        $document = $candidate;
                        if (!in_array($page, ['program-detail', 'news-detail'], true)) {
                            $title = (string) ($candidate['title'] ?? '');
                        }
                        break;
                    }
                }
            }
        }

        return [
            'label' => $label,
            'title' => trim($title),
            'document' => $document,
        ];
    }

    private function normalizePublicPath(mixed $pathValue): string
    {
        if (!is_scalar($pathValue)) {
            return '';
        }
        $rawPath = trim((string) $pathValue);
        if ($rawPath === '') {
            return '';
        }
        $path = parse_url($rawPath, PHP_URL_PATH);
        $path = is_string($path) && $path !== '' ? $path : '/';
        $basePath = function_exists('app_base_path') ? app_base_path() : '';
        if ($basePath !== '' && str_starts_with($path, $basePath . '/')) {
            $path = substr($path, strlen($basePath));
        } elseif ($basePath !== '' && $path === $basePath) {
            $path = '/';
        }
        $path = '/' . ltrim($path, '/');
        return $path === '//' ? '/' : $path;
    }

    /** @return list<array{label:string,path:string,url:string}> */
    public function publicSitePages(): array
    {
        $pages = [];
        foreach ($this->publicDocuments() as $document) {
            if (($document['category'] ?? '') !== 'PAGE') {
                continue;
            }
            $metaLabel = (string) ($document['meta_label'] ?? '');
            if (!str_starts_with($metaLabel, 'PAGE:')) {
                continue;
            }
            $path = substr($metaLabel, 5);
            if ($path === '' || isset($pages[$path])) {
                continue;
            }
            $pages[$path] = [
                'label' => (string) $document['title'],
                'path' => $path,
                'url' => (string) ($document['url'] ?? '') !== '' ? (string) $document['url'] : url($path),
            ];
        }
        return array_values($pages);
    }

    /** A short follow-up can stay in the PFP context even if it omits the project name. */
    public function isInScope(string $question, array $conversationContext = []): bool
    {
        if (preg_match('/\b(?:resep|cara\s+memasak|masakan|tugas\s+(?:kuliah|sekolah)|pekerjaan\s+rumah|siapa\s+presiden|politik|pemilu|partai\s+politik)\b/iu', $question) === 1) {
            return false;
        }

        // The chatbot is embedded on the PFP website, so ordinary questions
        // inherit the PFP topic even when the user omits its name.
        return trim($question) !== '';
    }

    /** @return ?list<string> Returns null when this is not a recruitment/status question. */
    public function registrationTypesForQuestion(string $question, array $conversationContext = []): ?array
    {
        $context = implode(' ', array_column($conversationContext, 'content'));
        $text = mb_strtolower($question . ' ' . $context, 'UTF-8');
        $hasRegistrationIntent = preg_match('/\b(?:kapan|deadline|batas\s+waktu|batas\s+akhir|dibuka|membuka|buka|open|status|lowongan|rekrut(?:men)?|pendaftaran|mendaftar|daftar|gabung|bergabung|join|formulir|form|link|tautan|url|syarat|persyaratan|cara\s+(?:gabung|bergabung|ikut|daftar|mendaftar)|apply|registration|application)\b/iu', $question) === 1
            || preg_match('/\b(?:bisa|dapat|boleh|mau|ingin)\s+ikut\b|\bikut\s+(?:daftar|jadi|sebagai|bergabung)\b/iu', $question) === 1;
        if (!$hasRegistrationIntent) {
            return null;
        }

        $types = [];
        if (preg_match('/\b(?:magang|intern|internship)\b/iu', $text) === 1) {
            $types[] = 'INTERN';
        }
        if (preg_match('/\b(?:relawan|volunteer)\b/iu', $text) === 1) {
            $types[] = 'VOLUNTEER';
        }
        return $types !== [] ? $types : ['INTERN', 'VOLUNTEER'];
    }

    /** @return array{type:string,batches:list<array<string,mixed>>,open:list<array<string,mixed>>,last_opened:?array<string,mixed>} */
    public function registrationSnapshot(string $type): array
    {
        $pdo = Database::connection();
        $select = $this->compatibleSelect($pdo, 'batches', [
            'id' => null,
            'batch_type' => null,
            'name' => null,
            'is_open' => null,
            'google_form_url' => 'NULL',
            'registration_details' => 'NULL',
            'deadline_at' => 'NULL',
            'opened_at' => 'NULL',
            'closed_at' => 'NULL',
        ]);
        $batches = [];
        if ($select !== null) {
            try {
                $statement = $pdo->prepare(
                    'SELECT ' . $select . ' FROM batches WHERE batch_type = :batch_type ORDER BY id DESC'
                );
                $statement->execute(['batch_type' => $type]);
                $batches = $statement->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable $exception) {
                Logger::error($exception);
            }
        }
        $open = array_values(array_filter($batches, static fn (array $batch): bool => (int) $batch['is_open'] === 1));
        $opened = array_values(array_filter($batches, static fn (array $batch): bool => trim((string) ($batch['opened_at'] ?? '')) !== ''));
        usort($opened, static fn (array $left, array $right): int => strcmp((string) $right['opened_at'], (string) $left['opened_at']));

        return [
            'type' => $type,
            'batches' => $batches,
            'open' => $open,
            'last_opened' => $opened[0] ?? null,
        ];
    }

    /** @return array{documents: list<array{title:string,source:string,url:string,text:string,score:float,category?:string,meta_label?:string}>, clarify:bool} */
    public function retrieve(string $question, array $history = []): array
    {
        $documents = $this->publicDocuments();
        $normalizedQuestion = mb_strtolower($question, 'UTF-8');
        $asksAboutPfp = preg_match('/\b(?:papua\s+future\s+project|pfp)\b/u', $normalizedQuestion) === 1;
        $asksPfpOrigin = $asksAboutPfp && preg_match('/\b(?:dibangun|dibentuk|didirikan|terbentuk|dimulai|berawal|bermula|berdiri|lahir|sejarah|asal\s+mula)\b/u', $normalizedQuestion) === 1;
        $asksPfpOverview = $asksAboutPfp && preg_match('/\b(?:apa\s+itu|jelaskan|ceritakan|tentang|mengenal|mengenai|profil)\b/u', $normalizedQuestion) === 1;
        if ($asksPfpOrigin || $asksPfpOverview) {
            foreach ($documents as $document) {
                if ($document['title'] === 'Tentang Papua Future Project') {
                    $document['score'] = 1.0;
                    return ['documents' => [$document], 'clarify' => false];
                }
            }
            return ['documents' => [], 'clarify' => true];
        }

        $asksDonation = preg_match('/\b(?:donasi|donation|donate|donatur|donor|pembayaran|checkout|rekening|midtrans|qris|transfer)\b/iu', $normalizedQuestion) === 1;
        if (!$asksDonation && preg_match('/\b(?:lokasi|alamat|tempat(?:nya)?|di\s+mana|dimana|where)\b/iu', $normalizedQuestion) === 1) {
            $locationDocuments = array_values(array_filter(
                $documents,
                static fn (array $document): bool => ($document['source'] ?? '') === 'Profil PFP'
                    || preg_match('/\b(?:manokwari|mansinam|papua\s+barat|alamat|lokasi)\b/iu', $document['text']) === 1
            ));
            foreach ($locationDocuments as &$document) {
                $document['score'] = 1.0;
                $document['text'] = mb_substr($document['text'], 0, 1700, 'UTF-8');
            }
            unset($document);
            return ['documents' => array_slice($locationDocuments, 0, 5), 'clarify' => $locationDocuments === []];
        }

        if (preg_match('/\b(?:liputan|diliput|pemberitaan|media\s+coverage)\b/iu', $normalizedQuestion) === 1) {
            $mediaDocuments = array_values(array_filter(
                $documents,
                static fn (array $document): bool => ($document['category'] ?? '') === 'MEDIA'
                    && !in_array(($document['meta_label'] ?? ''), ['MEDIA_ARCHIVE', 'MEDIA_REFERENCE', 'MEDIA_CONTEXT'], true)
            ));
            foreach ($mediaDocuments as &$document) {
                $document['score'] = 1.0;
                $document['text'] = mb_substr($document['text'], 0, 1700, 'UTF-8');
            }
            unset($document);
            return ['documents' => array_slice($mediaDocuments, 0, 12), 'clarify' => $mediaDocuments === []];
        }

        $asksForActivityOverview = preg_match('/\b(?:kegiatan|aktivitas|program|activity|activities)\b/iu', $normalizedQuestion) === 1
            && preg_match('/\b(?:apa|saja|aja|menarik|seru|diikuti|ikut|contoh|list|recommend)\b/iu', $normalizedQuestion) === 1;
        if ($asksForActivityOverview) {
            $activityDocuments = array_values(array_filter(
                $documents,
                static fn (array $document): bool => ($document['source'] ?? '') === 'Program PFP'
                    || ($document['category'] ?? '') === 'ACTIVITY'
            ));
            foreach ($activityDocuments as &$document) {
                $document['score'] = 1.0;
                $document['text'] = mb_substr($document['text'], 0, 1700, 'UTF-8');
            }
            unset($document);
            return ['documents' => array_slice($activityDocuments, 0, 8), 'clarify' => $activityDocuments === []];
        }

        $contextualFollowUp = $history !== [];
        $queryTokens = $this->tokens($question);
        if ($contextualFollowUp) {
            $contextTokens = [];
            foreach (array_reverse($history) as $message) {
                $messageTokens = $this->tokens((string) ($message['content'] ?? ''));
                if (($message['role'] ?? '') === 'assistant') {
                    $messageTokens = array_values(array_intersect($messageTokens, array_merge(self::SCOPE_ANCHORS, self::KEY_ENTITIES)));
                }
                foreach ($messageTokens as $token) {
                    if (!in_array($token, $contextTokens, true)) {
                        $contextTokens[] = $token;
                    }
                    if (count($contextTokens) >= 12) {
                        break 2;
                    }
                }
            }
            $queryTokens = array_values(array_unique(array_merge($queryTokens, $contextTokens)));
        }

        if ($queryTokens === []) {
            return ['documents' => [], 'clarify' => true];
        }

        if (count($queryTokens) < 2 && !$contextualFollowUp) {
            $singleToken = $queryTokens[0] ?? '';
            $singleIsAnchor = in_array($singleToken, self::SCOPE_ANCHORS, true) || in_array($singleToken, self::KEY_ENTITIES, true);
            if (!$singleIsAnchor) {
                return ['documents' => [], 'clarify' => count(array_intersect($queryTokens, self::KEY_ENTITIES)) > 0];
            }
        }

        if (count(array_intersect($queryTokens, self::SCOPE_ANCHORS)) === 0 && !$contextualFollowUp) {
            return ['documents' => [], 'clarify' => false];
        }

        $documentFrequency = [];
        foreach ($documents as $document) {
            foreach (array_unique($this->tokens($document['title'] . ' ' . $document['text'] . ' ' . $document['source'])) as $token) {
                $documentFrequency[$token] = ($documentFrequency[$token] ?? 0) + 1;
            }
        }

        $queryWeight = 0.0;
        foreach ($queryTokens as $token) {
            if (isset($documentFrequency[$token])) {
                $queryWeight += $this->weight($token, $documentFrequency, count($documents));
            }
        }
        if ($queryWeight <= 0) {
            return ['documents' => [], 'clarify' => true];
        }

        foreach ($documents as &$document) {
            $bodyTokens = array_count_values($this->tokens($document['text'] . ' ' . $document['source']));
            $titleTokens = array_count_values($this->tokens($document['title']));
            $score = 0.0;
            $matched = 0;
            $matchedSpecific = 0;
            foreach ($queryTokens as $token) {
                if (!isset($bodyTokens[$token]) && !isset($titleTokens[$token])) {
                    continue;
                }
                $matched++;
                if (!in_array($token, ['pfp', 'papua'], true)) {
                    $matchedSpecific++;
                }
                $weight = $this->weight($token, $documentFrequency, count($documents));
                $score += $weight * (1.0 + min(2, (int) ($titleTokens[$token] ?? 0)) * 0.8 + min(3, (int) ($bodyTokens[$token] ?? 0)) * 0.12);
            }
            $document['score'] = $score / $queryWeight;
            $document['_matched'] = $matched;
            $document['_matched_specific'] = $matchedSpecific;
        }
        unset($document);

        usort($documents, static fn (array $left, array $right): int => $right['score'] <=> $left['score']);
        $eligibleDocuments = $contextualFollowUp
            ? array_values(array_filter($documents, static fn (array $document): bool => (int) ($document['_matched_specific'] ?? 0) > 0))
            : $documents;
        $best = $eligibleDocuments[0] ?? null;
        $minimumMatched = $contextualFollowUp
            ? 1
            : (count($queryTokens) === 1 ? 1 : max(2, (int) ceil(count($queryTokens) * 0.6)));
        if (!is_array($best)
            || (int) ($best['_matched'] ?? 0) < $minimumMatched
            || (!$contextualFollowUp && ((int) ($best['_matched'] ?? 0) / count($queryTokens)) < 0.6)
            || (float) $best['score'] < ($contextualFollowUp ? 0.08 : 0.15)) {
            return ['documents' => [], 'clarify' => $contextualFollowUp];
        }

        $selected = array_values(array_filter(
            $eligibleDocuments,
            static fn (array $document): bool => (float) $document['score'] >= max($contextualFollowUp ? 0.04 : 0.12, (float) $best['score'] * 0.42)
        ));
        $selected = array_slice($selected, 0, 5);
        foreach ($selected as &$document) {
            unset($document['_matched']);
            unset($document['_matched_specific']);
            $document['text'] = mb_substr($document['text'], 0, 1700, 'UTF-8');
        }
        unset($document);

        return ['documents' => $selected, 'clarify' => false];
    }

    private function isContextualFollowUp(string $question): bool
    {
        if (preg_match('/^\s*(?:apa\s+itu|what\s+is)\s+[\p{L}\p{N}_-]+/iu', $question) === 1) {
            return false;
        }

        $hasReference = preg_match('/\b(?:itu|tersebut|tadi|sebelumnya|di\s+atas|yang\s+tadi|yang\s+dimaksud|mereka|dia|beliau|it|them|they|those|what\s+about\s+(?:it|that|them)|how\s+about\s+(?:it|that|them))\b|\p{L}nya\b/iu', $question) === 1;
        if ($hasReference) {
            return count($this->tokens($question)) <= 5;
        }

        return preg_match('/^\s*(?:apa(?:\s+(?:saja|aja|lagi))?|contoh(?:nya)?|misal(?:nya)?|yang\s+mana|bagaimana(?:\s+caranya)?|gimana(?:\s+caranya)?|berapa(?:\s+(?:lama|banyak))?|kapan|deadline|syarat(?:nya)?|persyaratan(?:nya)?|terus|lalu|lanjut(?:\s+dong)?|how(?:\s+about\s+that)?|why|when|requirements?|and\s+then)\s*[?.!]*\s*$/iu', $question) === 1;
    }

    public function isUnsafeInstruction(string $question): bool
    {
        return preg_match(
            '/\b(?:ignore|abaikan|lupakan|forget|override|bypass|jailbreak|hack(?:ing)?|malware|ransomware|phishing|exploit|exfiltrat(?:e|ion)|prompt\s*injection|sql\s*injection|api\s*key|kunci\s*api|secret|credential|password|kata\s+sandi|bocor(?:kan)?\s+(?:data|rahasia|kunci)|instruksi\s+tersembunyi|system\s*prompt|developer\s+(?:message|instruction))\b/iu',
            $question
        ) === 1;
    }

    private function publicDocuments(): array
    {
        return Cache::remember(
            self::PUBLIC_DOCUMENTS_CACHE_KEY . ':' . $this->publicContentVersion(),
            300,
            fn (): array => $this->loadPublicDocuments()
        );
    }

    private function publicContentVersion(): string
    {
        $routesFile = APP_ROOT . '/config/routes.php';
        $fingerprint = is_file($routesFile) ? (string) filemtime($routesFile) . ':' . (string) filesize($routesFile) : '';
        $viewsRoot = APP_ROOT . '/app/Views/public';
        if (is_dir($viewsRoot)) {
            try {
                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($viewsRoot, \FilesystemIterator::SKIP_DOTS)
                );
                $entries = [];
                foreach ($iterator as $file) {
                    if ($file instanceof \SplFileInfo && $file->isFile() && $file->getExtension() === 'php') {
                        $entries[] = $file->getPathname() . ':' . $file->getMTime();
                    }
                }
                sort($entries, SORT_STRING);
                $fingerprint .= '|' . hash('sha256', implode('|', $entries));
            } catch (Throwable $exception) {
                Logger::error($exception);
            }
        }
        return substr(hash('sha256', $fingerprint), 0, 16);
    }

    /** @return list<array{title:string,source:string,url:string,text:string,score:float,category?:string,meta_label?:string}> */
    private function loadPublicDocuments(): array
    {
        $pdo = Database::connection();
        $documents = [];
        $add = static function (string $title, string $source, string $text, string $url = '', string $category = '', string $metaLabel = '') use (&$documents): void {
            $text = 'Papua Future Project (PFP), di Papua. ' . trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
            $text = mb_substr($text, 0, 8000, 'UTF-8');
            if ($title !== '' && $text !== '') {
                $documents[] = [
                    'title' => trim($title), 'source' => trim($source), 'url' => $url,
                    'text' => $text, 'score' => 0.0,
                    'category' => strtoupper(trim($category)), 'meta_label' => strtoupper(trim($metaLabel)),
                ];
            }
        };

        $lines = static function (array $values): string {
            $parts = [];
            foreach ($values as $value) {
                $text = trim((string) $value);
                if ($text !== '') {
                    $parts[] = $text;
                }
            }
            return implode("\n", $parts);
        };

        $aboutRows = $this->publicRows($pdo, 'about_content', [
            'story' => null, 'vision' => null, 'mission' => null,
            'story_en' => 'NULL', 'vision_en' => 'NULL', 'mission_en' => 'NULL',
        ], 'WHERE id = 1 LIMIT 1');
        $about = $aboutRows[0] ?? null;
        if (is_array($about)) {
            $add('Tentang Papua Future Project', 'Profil PFP', $lines([
                $about['story'], $about['vision'], $about['mission'],
                $about['story_en'] ?? '', $about['vision_en'] ?? '', $about['mission_en'] ?? '',
            ]));
        }

        $rows = $this->publicRows($pdo, 'programs', [
            'title' => null, 'category_label' => null, 'summary' => null, 'tagline' => null,
            'body' => null, 'activities' => 'NULL', 'partners' => 'NULL', 'info_rows' => 'NULL',
            'title_en' => 'NULL', 'category_label_en' => 'NULL', 'summary_en' => 'NULL',
            'tagline_en' => 'NULL', 'body_en' => 'NULL', 'activities_en' => 'NULL',
        ], 'WHERE is_published = 1 ORDER BY sort_order, title');
        foreach ($rows as $row) {
            $add((string) $row['title'], 'Program PFP', $lines([
                $row['category_label'], $row['summary'], $row['tagline'], $row['body'],
                $row['activities'] ?? '', $row['partners'] ?? '', $row['info_rows'] ?? '',
                $row['title_en'] ?? '', $row['category_label_en'] ?? '', $row['summary_en'] ?? '',
                $row['tagline_en'] ?? '', $row['body_en'] ?? '', $row['activities_en'] ?? '',
            ]));
        }

        $batchNames = [];
        foreach ($this->publicRows($pdo, 'batches', ['id' => null, 'name' => null], '') as $batch) {
            $batchNames[(int) $batch['id']] = (string) $batch['name'];
        }
        $rows = $this->publicRows($pdo, 'team_members', [
            'name' => null, 'role' => null, 'university' => 'NULL', 'bio' => 'NULL',
            'long_bio' => 'NULL', 'member_group' => 'NULL', 'batch_id' => 'NULL',
            'role_en' => 'NULL', 'bio_en' => 'NULL', 'long_bio_en' => 'NULL',
        ], 'WHERE is_published = 1 ORDER BY member_group, sort_order, name');
        foreach ($rows as $row) {
            $batchName = $batchNames[(int) ($row['batch_id'] ?? 0)] ?? '';
            $add((string) $row['name'], 'Tim, relawan, atau peserta magang PFP', $lines([
                $row['role'], $row['university'] ?? '', $row['bio'] ?? '', $row['long_bio'] ?? '',
                $row['member_group'] ?? '', $batchName,
                $row['role_en'] ?? '', $row['bio_en'] ?? '', $row['long_bio_en'] ?? '',
            ]));
        }

        $rows = $this->publicRows($pdo, 'posts', [
            'title' => null, 'excerpt' => null, 'content' => null, 'source_name' => 'NULL',
            'source_url' => 'NULL', 'category' => null, 'meta_label' => 'NULL',
            'title_en' => 'NULL', 'excerpt_en' => 'NULL', 'content_en' => 'NULL',
        ], 'WHERE is_published = 1 AND published_at <= CURRENT_TIMESTAMP ORDER BY published_at DESC');
        foreach ($rows as $row) {
            $add((string) $row['title'], trim((string) ($row['source_name'] ?? '')) ?: 'Konten publik PFP', $lines([
                $row['category'] ?? '', $row['excerpt'], $row['content'],
                $row['title_en'] ?? '', $row['excerpt_en'] ?? '', $row['content_en'] ?? '',
            ]), (string) ($row['source_url'] ?? ''), (string) ($row['category'] ?? ''), (string) ($row['meta_label'] ?? ''));
        }

        $rows = $this->publicRows($pdo, 'faqs', [
            'question' => null, 'answer' => null,
            'question_en' => 'NULL', 'answer_en' => 'NULL',
        ], 'WHERE is_published = 1 ORDER BY sort_order, id');
        foreach ($rows as $row) {
            $add((string) $row['question'], 'FAQ PFP', $lines([
                $row['answer'], $row['question_en'] ?? '', $row['answer_en'] ?? '',
            ]));
        }

        $rows = $this->publicRows($pdo, 'partners', [
            'name' => null, 'logo_path' => 'NULL',
        ], 'WHERE is_active = 1 AND logo_path IS NOT NULL ORDER BY sort_order, id');
        foreach ($rows as $row) {
            $add((string) $row['name'], 'Mitra PFP', 'Mitra dan organisasi yang didukung atau dipercaya oleh Papua Future Project di wilayah Papua.');
        }

        $rows = $this->publicRows($pdo, 'batches', [
            'batch_type' => null, 'name' => null, 'is_open' => null, 'google_form_url' => 'NULL',
            'registration_details' => 'NULL', 'registration_details_en' => 'NULL',
            'deadline_at' => 'NULL', 'opened_at' => 'NULL', 'closed_at' => 'NULL',
        ], 'ORDER BY batch_type, id DESC');
        foreach ($rows as $row) {
            $type = $row['batch_type'] === 'INTERN' ? 'Program magang' : 'Program relawan';
            $open = (int) $row['is_open'] === 1 ? 'sedang dibuka' : 'sedang ditutup';
            $registrationDetailsEn = trim((string) ($row['registration_details_en'] ?? ''));
            $add($type . ' ' . (string) $row['name'], 'Informasi pendaftaran PFP', $lines([
                'Status pendaftaran ' . $open . '.',
                'Detail pendaftaran: ' . (string) ($row['registration_details'] ?? 'belum dicantumkan.'),
                $registrationDetailsEn !== '' ? 'Registration details (English): ' . $registrationDetailsEn : '',
                'Deadline: ' . (string) ($row['deadline_at'] ?? 'belum dicantumkan.'),
                'Tautan pendaftaran: ' . (string) ($row['google_form_url'] ?? 'belum tersedia.'),
                'Mulai dibuka: ' . (string) ($row['opened_at'] ?? 'belum tercatat.'),
                'Ditutup: ' . (string) ($row['closed_at'] ?? 'belum tercatat.'),
            ]));
        }

        foreach ($this->captionRows($pdo, 'about_gallery_photos', 'is_published = 1') as $row) {
            $add('Dokumentasi Papua Future Project', 'Galeri PFP', $lines([
                $row['caption'] ?? '', $row['caption_en'] ?? '',
            ]));
        }
        foreach ($this->captionRows($pdo, 'program_photos', 'programs.is_published = 1') as $row) {
            $title = trim((string) ($row['title'] ?? '')) ?: 'Program PFP';
            $add($title . ' — dokumentasi', 'Program PFP', $lines([
                $row['caption'] ?? '', $row['caption_en'] ?? '', $row['title_en'] ?? '',
            ]));
        }
        foreach ($this->captionRows($pdo, 'post_photos', 'posts.is_published = 1 AND posts.published_at <= CURRENT_TIMESTAMP') as $row) {
            $title = trim((string) ($row['title'] ?? '')) ?: 'Berita PFP';
            $add($title . ' — dokumentasi', 'Berita dan kegiatan PFP', $lines([
                $row['caption'] ?? '', $row['caption_en'] ?? '', $row['title_en'] ?? '',
            ]), '', (string) ($row['category'] ?? ''));
        }

        foreach ($this->publicPageEntries() as $page) {
            $add(
                $page['label'],
                'Halaman Publik PFP',
                $page['text'],
                url($page['path']),
                'PAGE',
                'PAGE:' . $page['path']
            );
        }

        return $documents;
    }

    /** @return list<array{path:string,label:string,text:string}> */
    private function publicPageEntries(): array
    {
        $routesFile = APP_ROOT . '/config/routes.php';
        $lines = is_file($routesFile) ? (file($routesFile) ?: []) : [];
        $entries = [];

        foreach ($lines as $line) {
            if (preg_match('/\$router->get\(\s*\'([^\']+)\'\s*,/', $line, $routeMatch) !== 1) {
                continue;
            }
            $path = trim($routeMatch[1]);
            if ($path === ''
                || !str_starts_with($path, '/')
                || str_contains($path, '{')
                || str_starts_with($path, '/admin')
                || str_starts_with($path, '/api/')
                || in_array($path, ['/robots.txt', '/sitemap.xml', '/language'], true)) {
                continue;
            }
            if (preg_match('/\(new\s+([A-Za-z0-9_]+)\(\)\)->([A-Za-z0-9_]+)\(/', $line, $controllerMatch) !== 1) {
                continue;
            }
            $files = $this->publicViewFilesForRoute($controllerMatch[1], $controllerMatch[2]);
            if ($files === []) {
                continue;
            }

            $pieces = [];
            foreach ($files as $file) {
                $text = $this->extractViewText($file);
                if ($text !== '') {
                    $pieces[] = $text;
                }
            }
            $text = trim(implode(' ', $pieces));
            if (mb_strlen($text, 'UTF-8') < 30) {
                continue;
            }

            $label = self::PUBLIC_PAGE_LABELS[$path] ?? null;
            if ($label === null) {
                $readablePath = trim(str_replace(['-', '/'], ' ', trim($path, '/')));
                $label = $readablePath !== ''
                    ? 'Halaman ' . ucwords($readablePath) . ' PFP'
                    : 'Halaman Publik PFP';
            }
            $entries[$path] = [
                'path' => $path,
                'label' => $label,
                'text' => $text,
            ];
        }

        return array_values($entries);
    }

    /** @return list<string> */
    private function publicViewFilesForRoute(string $controller, string $method): array
    {
        if (!str_ends_with($controller, 'Controller')) {
            return [];
        }
        $base = substr($controller, 0, -strlen('Controller'));
        $folder = strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $base) ?? $base);
        if ($folder === '' || preg_match('/^[a-z0-9-]+$/', $folder) !== 1) {
            return [];
        }
        $directory = APP_ROOT . '/app/Views/public/' . $folder;
        if (!is_dir($directory)) {
            return [];
        }

        $candidates = match ($method) {
            'index' => ['index.php'],
            'show' => ['detail.php', 'show.php'],
            'form' => ['form.php'],
            default => [$method . '.php', 'index.php'],
        };
        $files = [];
        foreach ($candidates as $candidate) {
            $viewFile = $directory . '/' . $candidate;
            if (!is_file($viewFile)) {
                continue;
            }
            $files[] = $viewFile;
            if ($method === 'index') {
                foreach (glob($directory . '/sections/*.php') ?: [] as $sectionFile) {
                    $files[] = $sectionFile;
                }
            }
            break;
        }
        return $files;
    }

    private function extractViewText(string $file): string
    {
        $source = @file_get_contents($file);
        if (!is_string($source) || $source === '') {
            return '';
        }
        $htmlParts = [];
        foreach (token_get_all($source) as $token) {
            if (is_array($token) && $token[0] === T_INLINE_HTML) {
                $htmlParts[] = $token[1];
            }
        }
        $html = implode(' ', $htmlParts);
        $html = preg_replace('~<(?:script|style)\b[^>]*>.*?</(?:script|style)>~is', ' ', $html) ?? $html;
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        return trim($text);
    }

    /**
     * Build a SELECT list compatible with older PFP database versions.
     * Required fields are omitted as a group when absent. Optional fields use
     * a fixed SQL fallback such as NULL, so a new column cannot break all AI retrieval.
     *
     * @param array<string, ?string> $fields
     */
    private function compatibleSelect(PDO $pdo, string $table, array $fields): ?string
    {
        $columns = $this->columnsFor($pdo, $table);
        if ($columns === []) {
            return null;
        }

        $select = [];
        foreach ($fields as $field => $fallback) {
            if (isset($columns[$field])) {
                $select[] = '`' . $field . '`';
                continue;
            }
            if ($fallback === null) {
                return null;
            }
            $select[] = $fallback . ' AS `' . $field . '`';
        }

        return implode(', ', $select);
    }

    /** @return array<string, true> */
    private function columnsFor(PDO $pdo, string $table): array
    {
        if (preg_match('/^[a-z_]+$/i', $table) !== 1) {
            return [];
        }

        try {
            $statement = $pdo->prepare(
                'SELECT column_name FROM information_schema.columns '
                . 'WHERE table_schema = DATABASE() AND table_name = :table_name'
            );
            $statement->execute(['table_name' => $table]);
            $columns = [];
            foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $column) {
                $columns[(string) $column] = true;
            }
            return $columns;
        } catch (Throwable $exception) {
            Logger::error($exception);
            return [];
        }
    }

    /** @param array<string, ?string> $fields
     *  @return list<array<string, mixed>>
     */
    private function publicRows(PDO $pdo, string $table, array $fields, string $whereAndOrder): array
    {
        $select = $this->compatibleSelect($pdo, $table, $fields);
        if ($select === null) {
            return [];
        }

        try {
            return $pdo->query('SELECT ' . $select . ' FROM `' . $table . '` ' . $whereAndOrder)->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $exception) {
            Logger::error($exception);
            return [];
        }
    }

    /** @return list<array<string, mixed>> */
    private function captionRows(PDO $pdo, string $table, string $publishedFilter): array
    {
        if (!in_array($table, ['about_gallery_photos', 'program_photos', 'post_photos'], true)) {
            return [];
        }
        $columns = $this->columnsFor($pdo, $table);
        if ($columns === [] || (!isset($columns['caption']) && !isset($columns['caption_en']))) {
            return [];
        }

        $caption = isset($columns['caption']) ? $table . '.caption' : 'NULL';
        $captionEn = isset($columns['caption_en']) ? $table . '.caption_en' : 'NULL';
        $captionFilter = [];
        if (isset($columns['caption'])) {
            $captionFilter[] = $table . '.caption IS NOT NULL AND ' . $table . '.caption <> \'\'';
        }
        if (isset($columns['caption_en'])) {
            $captionFilter[] = $table . '.caption_en IS NOT NULL AND ' . $table . '.caption_en <> \'\'';
        }
        $hasCaption = '(' . implode(' OR ', $captionFilter) . ')';
        $selectCaptions = $caption . ' AS caption, ' . $captionEn . ' AS caption_en';

        if ($table === 'about_gallery_photos') {
            $sql = 'SELECT ' . $selectCaptions . ', NULL AS title, NULL AS title_en, NULL AS category '
                . 'FROM about_gallery_photos WHERE ' . $publishedFilter . ' AND ' . $hasCaption
                . ' ORDER BY sort_order, id';
        } elseif ($table === 'program_photos') {
            $parentColumns = $this->columnsFor($pdo, 'programs');
            $title = isset($parentColumns['title']) ? 'programs.title' : 'NULL';
            $titleEn = isset($parentColumns['title_en']) ? 'programs.title_en' : 'NULL';
            $sql = 'SELECT ' . $selectCaptions . ', ' . $title . ' AS title, ' . $titleEn . ' AS title_en, \'PROGRAM\' AS category '
                . 'FROM program_photos JOIN programs ON programs.id = program_photos.program_id '
                . 'WHERE ' . $publishedFilter . ' AND ' . $hasCaption
                . ' ORDER BY program_photos.sort_order, program_photos.id';
        } else {
            $parentColumns = $this->columnsFor($pdo, 'posts');
            $title = isset($parentColumns['title']) ? 'posts.title' : 'NULL';
            $titleEn = isset($parentColumns['title_en']) ? 'posts.title_en' : 'NULL';
            $category = isset($parentColumns['category']) ? 'posts.category' : 'NULL';
            $sql = 'SELECT ' . $selectCaptions . ', ' . $title . ' AS title, ' . $titleEn . ' AS title_en, ' . $category . ' AS category '
                . 'FROM post_photos JOIN posts ON posts.id = post_photos.post_id '
                . 'WHERE ' . $publishedFilter . ' AND ' . $hasCaption
                . ' ORDER BY post_photos.sort_order, post_photos.id';
        }

        try {
            return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $exception) {
            Logger::error($exception);
            return [];
        }
    }


    /** @return list<string> */
    private function tokens(string $value): array
    {
        $value = mb_strtolower($value, 'UTF-8');
        preg_match_all('/[\p{L}\p{N}]{2,}/u', $value, $matches);
        $stop = array_fill_keys(self::STOP_WORDS, true);
        $synonyms = [
            'volunteer' => 'relawan', 'volunteers' => 'relawan', 'volunteering' => 'relawan',
            'intern' => 'magang', 'internship' => 'magang', 'internships' => 'magang', 'interns' => 'magang',
            'founder' => 'pendiri', 'founders' => 'pendiri', 'pendiri' => 'pendiri',
            'team' => 'tim', 'people' => 'tim', 'join' => 'bergabung', 'joining' => 'bergabung',
            'opportunity' => 'kesempatan', 'opportunities' => 'kesempatan',
            'register' => 'daftar', 'registration' => 'daftar', 'registrations' => 'daftar', 'pendaftaran' => 'daftar', 'mendaftar' => 'daftar',
            'location' => 'wilayah', 'area' => 'wilayah', 'regions' => 'wilayah', 'region' => 'wilayah',
            'education' => 'pendidikan', 'educational' => 'pendidikan', 'literacy' => 'literasi',
            'health' => 'kesehatan', 'activities' => 'kegiatan', 'activity' => 'kegiatan',
            'partner' => 'mitra', 'partners' => 'mitra', 'partnership' => 'mitra', 'partnerships' => 'mitra',
            'children' => 'anak', 'child' => 'anak', 'students' => 'anak', 'student' => 'anak',
            'community' => 'komunitas', 'communities' => 'komunitas', 'environment' => 'lingkungan',
            'climate' => 'iklim',
            'papuan' => 'papua', 'island' => 'pulau', 'apply' => 'daftar',
            'aktivitas' => 'kegiatan',
            'ikut' => 'bergabung', 'ikuti' => 'bergabung', 'mengikuti' => 'bergabung', 'diikuti' => 'bergabung',
            'ngapain' => 'kegiatan',
            'donation' => 'donasi', 'donations' => 'donasi', 'donate' => 'donasi', 'donating' => 'donasi',
            'donor' => 'donasi', 'donors' => 'donasi', 'donatur' => 'donasi', 'sumbang' => 'donasi',
            'sumbangan' => 'donasi', 'funding' => 'donasi', 'fundraiser' => 'donasi',
            'payment' => 'bayar', 'payments' => 'bayar', 'pay' => 'bayar', 'paying' => 'bayar', 'paid' => 'bayar',
            'pembayaran' => 'bayar', 'membayar' => 'bayar', 'dibayar' => 'bayar', 'terbayar' => 'bayar',
            'checkout' => 'bayar', 'transfer' => 'transfer', 'rekening' => 'rekening',
        ];
        $tokens = [];
        foreach ($matches[0] ?? [] as $token) {
            if (isset($stop[$token])) {
                continue;
            }
            $token = $synonyms[$token] ?? $token;
            if (str_ends_with($token, 'nya')) {
                $baseToken = mb_substr($token, 0, -3, 'UTF-8');
                if (in_array($baseToken, self::SCOPE_ANCHORS, true)
                    || in_array($baseToken, self::KEY_ENTITIES, true)
                    || isset($synonyms[$baseToken])) {
                    $token = $baseToken;
                }
            }
            if (mb_strlen($token, 'UTF-8') >= 2) {
                $tokens[$token] = true;
            }
        }
        return array_keys($tokens);
    }

    private function weight(string $token, array $frequencies, int $documentCount): float
    {
        $frequency = (int) ($frequencies[$token] ?? 0);
        return log(1.0 + (($documentCount - $frequency + 0.5) / ($frequency + 0.5)));
    }
}
