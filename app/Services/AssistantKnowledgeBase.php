<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

final class AssistantKnowledgeBase
{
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
    ];

    private const KEY_ENTITIES = ['pfp', 'mansinam', 'bhrisco', 'jordy', 'papua'];

    private const SCOPE_ANCHORS = [
        'pfp', 'papua', 'mansinam', 'manokwari', 'bhrisco', 'jordy', 'pendidikan', 'education',
        'literasi', 'literacy', 'relawan', 'volunteer', 'magang', 'internship', 'program',
        'kegiatan', 'activity', 'tim', 'team', 'founder', 'pendiri', 'mitra', 'partner',
        'kesehatan', 'health', 'imunisasi', 'kampung', 'community', 'komunitas', 'wilayah', 'region',
        'lingkungan', 'environment', 'iklim', 'climate', 'adat', 'anak', 'bergabung', 'daftar', 'pendaftaran', 'kesempatan',
        'media', 'liputan', 'berita', 'pemberitaan',
    ];

    /** @param list<array{role:string,content:string}> $history
     *  @return list<array{role:string,content:string}>
     */
    public function relevantConversationContext(string $question, array $history): array
    {
        if ($history === []) {
            return [];
        }

        $questionTokens = $this->tokens($question);
        $hasShortScopeTopic = count($questionTokens) <= 2
            && count(array_intersect($questionTokens, self::SCOPE_ANCHORS)) > 0;
        if (!$this->isContextualFollowUp($question) && !$hasShortScopeTopic) {
            return [];
        }

        $recentHistory = array_slice($history, -6);
        $historyText = implode(' ', array_column($recentHistory, 'content'));
        $hasPfpContext = preg_match('/\b(?:papua\s+future\s+project|pfp|papua|mansinam|manokwari|bhrisco|jordy)\b/iu', $historyText) === 1;

        return $hasPfpContext ? $recentHistory : [];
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
            return ['documents' => [], 'clarify' => count(array_intersect($queryTokens, self::KEY_ENTITIES)) > 0];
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
        $minimumMatched = $contextualFollowUp ? 1 : max(2, (int) ceil(count($queryTokens) * 0.6));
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
            return count($this->tokens($question)) <= 2;
        }

        return preg_match('/^\s*(?:berapa(?:\s+(?:lama|banyak))?|bagaimana|gimana|terus|lalu|lanjut(?:\s+dong)?|apa\s+lagi|how|why|and\s+then)\s*[?.!]*\s*$/iu', $question) === 1;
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
        $pdo = Database::connection();
        $documents = [];
        $add = static function (string $title, string $source, string $text, string $url = '', string $category = '', string $metaLabel = '') use (&$documents): void {
            $text = 'Papua Future Project (PFP), di Papua. ' . trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
            if ($title !== '' && $text !== '') {
                $documents[] = [
                    'title' => trim($title), 'source' => trim($source), 'url' => $url,
                    'text' => $text, 'score' => 0.0,
                    'category' => strtoupper(trim($category)), 'meta_label' => strtoupper(trim($metaLabel)),
                ];
            }
        };

        $about = $pdo->query('SELECT story, vision, mission FROM about_content WHERE id = 1 LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        if (is_array($about)) {
            $add('Tentang Papua Future Project', 'Profil PFP', implode("\n", [$about['story'], $about['vision'], $about['mission']]));
        }

        $rows = $pdo->query(
            'SELECT title, category_label, summary, tagline, body, activities, partners, info_rows '
            . 'FROM programs WHERE is_published = 1 ORDER BY sort_order, title LIMIT 40'
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $add((string) $row['title'], 'Program PFP', implode("\n", [
                (string) $row['category_label'], (string) $row['summary'], (string) $row['tagline'],
                (string) $row['body'], (string) ($row['activities'] ?? ''), (string) ($row['partners'] ?? ''),
                (string) ($row['info_rows'] ?? ''),
            ]));
        }

        $rows = $pdo->query(
            'SELECT tm.name, tm.role, tm.university, tm.bio, tm.long_bio, tm.member_group, b.name AS batch_name '
            . 'FROM team_members tm LEFT JOIN batches b ON b.id = tm.batch_id '
            . 'WHERE tm.is_published = 1 ORDER BY tm.member_group, tm.sort_order, tm.name LIMIT 160'
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $add((string) $row['name'], 'Tim, relawan, atau peserta magang PFP', implode("\n", [
                (string) $row['role'], (string) ($row['university'] ?? ''), (string) ($row['bio'] ?? ''),
                (string) ($row['long_bio'] ?? ''), (string) ($row['member_group'] ?? ''), (string) ($row['batch_name'] ?? ''),
            ]));
        }

        $rows = $pdo->query(
            'SELECT title, excerpt, content, source_name, source_url, category, meta_label FROM posts '
            . 'WHERE is_published = 1 AND published_at <= CURRENT_TIMESTAMP ORDER BY published_at DESC LIMIT 160'
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $add((string) $row['title'], trim((string) ($row['source_name'] ?? '')) ?: 'Konten publik PFP', implode("\n", [
                (string) ($row['category'] ?? ''), (string) $row['excerpt'], (string) $row['content'],
            ]), (string) ($row['source_url'] ?? ''), (string) ($row['category'] ?? ''), (string) ($row['meta_label'] ?? ''));
        }

        $rows = $pdo->query('SELECT question, answer FROM faqs WHERE is_published = 1 ORDER BY sort_order, id LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $add((string) $row['question'], 'FAQ PFP', (string) $row['answer']);
        }

        $rows = $pdo->query('SELECT name FROM partners WHERE is_active = 1 AND logo_path IS NOT NULL ORDER BY sort_order, id LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $add((string) $row['name'], 'Mitra PFP', 'Mitra dan organisasi yang didukung atau dipercaya oleh Papua Future Project di wilayah Papua.');
        }

        $rows = $pdo->query(
            'SELECT b.batch_type, b.name, b.is_open FROM batches b '
            . 'INNER JOIN (SELECT batch_type, MAX(id) AS latest_id FROM batches GROUP BY batch_type) latest '
            . 'ON latest.latest_id = b.id ORDER BY b.batch_type'
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $type = $row['batch_type'] === 'INTERN' ? 'Program magang' : 'Program relawan';
            $open = (int) $row['is_open'] === 1 ? 'sedang dibuka' : 'sedang ditutup';
            $add($type . ' ' . (string) $row['name'], 'Informasi pendaftaran PFP', 'Status pendaftaran ' . $open . '.');
        }

        return $documents;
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
