<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Language;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\SecurityLogger;
use App\Services\AssistantKnowledgeBase;
use App\Services\AssistantProvider;
use App\Services\RateLimiter;
use Throwable;

final class AssistantController
{
    public function reply(Request $request): Response
    {
        $language = Language::current();
        $messageValue = $request->post('message', '');
        $message = is_scalar($messageValue) ? trim((string) $messageValue) : '';
        $honeypotValue = $request->post('website', '');
        $honeypot = is_scalar($honeypotValue) ? trim((string) $honeypotValue) : '';
        if ($honeypot !== '') {
            return $this->json(['answer' => $this->refusal($language), 'sources' => []]);
        }

        if (!$this->sameOrigin()) {
            SecurityLogger::record('assistant_origin_rejected', $request);
            return $this->json(['error' => $language === 'en' ? 'Request rejected.' : 'Permintaan ditolak.'], 403);
        }
        if ($message === '' || mb_strlen($message, 'UTF-8') > 1000) {
            return $this->json(['error' => $language === 'en' ? 'Please enter a question of up to 1,000 characters.' : 'Tulis pertanyaan maksimal 1.000 karakter.'], 422);
        }
        if ($this->containsPersonalData($message)) {
            return $this->json(['answer' => $language === 'en'
                ? 'For privacy, please remove personal details such as phone numbers, email addresses, or identity numbers, then ask again.'
                : 'Demi privasi, hapus data pribadi seperti nomor telepon, alamat email, atau nomor identitas, lalu kirim ulang pertanyaannya.', 'sources' => []]);
        }

        try {
            $limiter = new RateLimiter();
            $ipId = RateLimiter::identifier('assistant:ip|' . $request->ipAddress());
            $globalId = RateLimiter::identifier('assistant:global');
            $globalDayId = RateLimiter::identifier('assistant:global-day');
            if ($limiter->isLimited('assistant_ip', $ipId, 10, 3600)
                || $limiter->isLimited('assistant_global', $globalId, 60, 3600)
                || $limiter->isLimited('assistant_global_day', $globalDayId, 300, 86400)) {
                return $this->json(['error' => $language === 'en' ? 'The daily assistant limit has been reached. Please try again later.' : 'Batas penggunaan asisten tercapai. Silakan coba lagi nanti.'], 429);
            }
            $limiter->hit('assistant_ip', $ipId);
            $limiter->hit('assistant_global', $globalId);
            $limiter->hit('assistant_global_day', $globalDayId);

            $knowledge = new AssistantKnowledgeBase();
            if ($knowledge->isUnsafeInstruction($message)) {
                SecurityLogger::record('assistant_scope_blocked', $request);
                return $this->json(['answer' => $this->refusal($language), 'sources' => []]);
            }

            $history = $this->conversationHistory($request->post('history', ''), $knowledge);
            $conversationContext = $knowledge->relevantConversationContext($message, $history);
            $activePage = $knowledge->activePageContext(
                $request->post('active_page', ''),
                $request->post('active_title', ''),
                $request->post('active_path', '')
            );
            $sitePages = $knowledge->publicSitePages();

            if (preg_match('/\b(?:siapa\s+kamu|kamu\s+siapa|who\s+are\s+you|what\s+are\s+you)\b/iu', $message) === 1) {
                return $this->json(['answer' => $language === 'en'
                    ? 'I am the Papua Future Project information assistant. I help answer questions using public information about PFP and its work related to Papua on this website.'
                    : 'Aku asisten informasi Papua Future Project. Aku membantu menjawab pertanyaan berdasarkan informasi publik tentang PFP dan kegiatannya yang berkaitan dengan Papua di situs ini.', 'sources' => []]);
            }

            $inScope = $knowledge->isInScope($message, $conversationContext);
            if (!$inScope) {
                return $this->json(['answer' => $this->refusal($language), 'sources' => []]);
            }

            $webSearchEnabled = getenv('AI_WEB_SEARCH_ENABLED') === '1' && $inScope;

            $pageContext = $activePage['label'];
            if ($activePage['title'] !== '') {
                $pageContext .= ': ' . $activePage['title'];
            }

            $registrationTypes = $knowledge->registrationTypesForQuestion($message, $conversationContext);
            if ($registrationTypes !== null) {
                $snapshots = array_map(static fn (string $type): array => $knowledge->registrationSnapshot($type), $registrationTypes);
                if (!$webSearchEnabled) {
                    return $this->registrationReply($snapshots, $language);
                }

                $registrationDocuments = $this->registrationDocuments($snapshots);
                $provider = new AssistantProvider();
                $answer = $provider->answer($message, $registrationDocuments, $conversationContext, true, $pageContext, $sitePages);
                if ($answer === null) {
                    return $this->registrationReply($snapshots, $language);
                }

                $sources = $provider->webSources();
                foreach ($registrationDocuments as $sourceIndex => $document) {
                    $sources[] = [
                        'title' => '[Dok-' . ($sourceIndex + 1) . '] ' . trim($document['source'] . ': ' . $document['title']),
                        'url' => $this->safeSourceUrl((string) ($document['url'] ?? '')),
                    ];
                }
                return $this->json(['answer' => $answer, 'sources' => array_slice($this->uniqueSources($sources), 0, 5)]);
            }

            $retrieval = $knowledge->retrieve($message, $conversationContext);
            if ($retrieval['documents'] === [] && is_array($activePage['document'])) {
                $pageDocument = $activePage['document'];
                $pageDocument['score'] = 1.0;
                $pageDocument['text'] = mb_substr((string) $pageDocument['text'], 0, 1700, 'UTF-8');
                $retrieval = ['documents' => [$pageDocument], 'clarify' => false];
            }
            if ($retrieval['documents'] === [] && !$webSearchEnabled) {
                if ($inScope) {
                    if ($retrieval['clarify']) {
                        return $this->json(['answer' => $language === 'en'
                            ? 'Do you mean upcoming PFP activities, or documentation of activities that have already taken place?'
                            : 'Maksudmu kegiatan PFP yang akan datang atau dokumentasi kegiatan yang sudah berlangsung?', 'sources' => []]);
                    }
                    return $this->contactFallback($language);
                }
                return $this->json([
                    'answer' => $retrieval['clarify']
                        ? ($language === 'en'
                            ? 'Could you make your question more specific about Papua Future Project or a Papua-related topic covered by PFP?'
                            : 'Boleh perjelas pertanyaannya tentang Papua Future Project atau topik Papua yang berkaitan langsung dengan PFP?')
                        : $this->refusal($language),
                    'sources' => [],
                ]);
            }

            $provider = new AssistantProvider();
            $answer = $provider->answer($message, $retrieval['documents'], $conversationContext, $webSearchEnabled, $pageContext, $sitePages);
            if ($answer === null) {
                return $this->json(['error' => $language === 'en' ? 'The assistant is temporarily unavailable. Please try again later.' : 'Asisten sementara tidak tersedia. Silakan coba lagi nanti.'], 503);
            }

            $sources = $provider->webSources();
            if ($retrieval['documents'] === [] && $sources === []) {
                return $this->contactFallback($language);
            }
            foreach (array_slice($retrieval['documents'], 0, 3) as $sourceIndex => $document) {
                $sources[] = [
                    'title' => '[Dok-' . ($sourceIndex + 1) . '] ' . trim($document['source'] . ': ' . $document['title']),
                    'url' => $this->safeSourceUrl((string) ($document['url'] ?? '')),
                ];
            }
            $sources = array_slice($this->uniqueSources($sources), 0, 3);
            return $this->json(['answer' => $answer, 'sources' => $sources]);
        } catch (Throwable $exception) {
            Logger::error($exception);
            return $this->json(['error' => $language === 'en' ? 'The assistant is temporarily unavailable. Please try again later.' : 'Asisten sementara tidak tersedia. Silakan coba lagi nanti.'], 503);
        }
    }

    /** @param list<array{type:string,batches:list<array<string,mixed>>,open:list<array<string,mixed>>,last_opened:?array<string,mixed>}> $snapshots
     *  @return list<array{title:string,source:string,url:string,text:string,score:float}>
     */
    private function registrationDocuments(array $snapshots): array
    {
        $documents = [];
        foreach ($snapshots as $snapshot) {
            $typeLabel = $snapshot['type'] === 'INTERN' ? 'Magang' : 'Relawan';
            if ($snapshot['batches'] === []) {
                $documents[] = [
                    'title' => 'Status pendaftaran ' . $typeLabel . ' PFP',
                    'source' => 'Database PFP',
                    'url' => url('/bergabung'),
                    'text' => 'Database PFP tidak mencatat batch pendaftaran ' . $typeLabel . ' maupun tanggal pembukaan sebelumnya.',
                    'score' => 1.0,
                ];
                continue;
            }

            foreach (array_slice($snapshot['batches'], 0, 12) as $batch) {
                $open = (int) ($batch['is_open'] ?? 0) === 1;
                $details = trim((string) ($batch['registration_details'] ?? ''));
                $deadline = trim((string) ($batch['deadline_at'] ?? ''));
                $openedAt = trim((string) ($batch['opened_at'] ?? ''));
                $closedAt = trim((string) ($batch['closed_at'] ?? ''));
                $formUrl = $this->safeSourceUrl((string) ($batch['google_form_url'] ?? ''));
                $documents[] = [
                    'title' => $typeLabel . ' PFP — ' . trim((string) $batch['name']),
                    'source' => 'Database PFP',
                    'url' => $formUrl !== '' ? $formUrl : url('/bergabung'),
                    'text' => implode("\n", [
                        'Jenis pendaftaran: ' . $typeLabel . '.',
                        'Status database saat ini: ' . ($open ? 'dibuka' : 'ditutup') . '.',
                        'Detail/persyaratan: ' . ($details !== '' ? $details : 'belum dicantumkan.'),
                        'Deadline: ' . ($deadline !== '' ? $deadline : 'belum dicantumkan.'),
                        'Mulai dibuka: ' . ($openedAt !== '' ? $openedAt : 'belum tercatat.'),
                        'Ditutup: ' . ($closedAt !== '' ? $closedAt : 'belum tercatat.'),
                        'Tautan pendaftaran: ' . ($formUrl !== '' ? $formUrl : 'belum tersedia.'),
                    ]),
                    'score' => 1.0,
                ];
            }
        }

        return $documents;
    }

    private function contactFallback(string $language): Response
    {
        return $this->json([
            'answer' => $language === 'en'
                ? 'I could not verify this from PFP’s public information. Please contact the team through the Contact page.'
                : 'Aku belum menemukan sumber publik PFP yang bisa memastikan jawaban ini. Silakan hubungi tim melalui halaman Kontak.',
            'sources' => [[
                'title' => $language === 'en' ? 'Contact Papua Future Project' : 'Halaman Kontak PFP',
                'url' => url('/kontak'),
            ]],
        ]);
    }

    /** @param list<array{type:string,batches:list<array<string,mixed>>,open:list<array<string,mixed>>,last_opened:?array<string,mixed>}> $snapshots */
    private function registrationReply(array $snapshots, string $language): Response
    {
        $lines = [];
        $sources = [];
        foreach ($snapshots as $snapshot) {
            $typeLabel = $snapshot['type'] === 'INTERN'
                ? ($language === 'en' ? 'Internship' : 'Magang')
                : ($language === 'en' ? 'Volunteer' : 'Relawan');
            $lines[] = '**' . $typeLabel . '**';

            if ($snapshot['open'] !== []) {
                foreach ($snapshot['open'] as $batch) {
                    $name = trim((string) $batch['name']);
                    $lines[] = $language === 'en'
                        ? '- Registration is open for ' . $name . '.'
                        : '- Pendaftaran sedang dibuka untuk ' . $name . '.';
                    $details = trim((string) ($batch['registration_details'] ?? ''));
                    $lines[] = ($language === 'en' ? '  Details: ' : '  Detail: ')
                        . ($details !== '' ? $details : ($language === 'en' ? 'not listed in the PFP database; check the form for requirements.' : 'belum dicantumkan di database PFP; periksa persyaratan pada formulir.'));
                    $deadline = trim((string) ($batch['deadline_at'] ?? ''));
                    $lines[] = ($language === 'en' ? '  Deadline: ' : '  Deadline: ')
                        . ($deadline !== '' ? $this->formatDate($deadline) : ($language === 'en' ? 'not listed in the PFP database.' : 'belum dicantumkan di database PFP.'));
                    $formUrl = $this->safeSourceUrl((string) ($batch['google_form_url'] ?? ''));
                    if ($formUrl !== '') {
                        $lines[] = ($language === 'en' ? '  Registration link: ' : '  Link pendaftaran: ')
                            . '[' . ($language === 'en' ? 'Open the form' : 'Buka formulir') . '](' . $formUrl . ')';
                        $sources[] = ['title' => 'Formulir pendaftaran ' . $name, 'url' => $formUrl];
                    } else {
                        $lines[] = $language === 'en'
                            ? '  The registration link is not listed in the PFP database.'
                            : '  Link pendaftaran belum tercantum di database PFP.';
                    }
                }
                continue;
            }

            $lines[] = $language === 'en'
                ? '- No registration batch is currently marked open in the PFP database.'
                : '- Saat ini tidak ada pendaftaran batch yang berstatus dibuka di database PFP.';
            $last = $snapshot['last_opened'];
            if (is_array($last)) {
                $openedDate = $this->formatDate((string) $last['opened_at']);
                $closedAt = trim((string) ($last['closed_at'] ?? ''));
                $lines[] = $language === 'en'
                    ? '- Most recently opened: ' . trim((string) $last['name']) . ' on ' . $openedDate . ($closedAt !== '' ? '; closed on ' . $this->formatDate($closedAt) : '; no closing date is recorded yet.')
                    : '- Terakhir tercatat dibuka: ' . trim((string) $last['name']) . ' pada ' . $openedDate . ($closedAt !== '' ? '; ditutup pada ' . $this->formatDate($closedAt) : '; tanggal penutupan belum tercatat.');
            } elseif ($snapshot['batches'] === []) {
                $lines[] = $language === 'en'
                    ? '- No batch or previous opening date is recorded in the PFP database.'
                    : '- Belum ada batch maupun tanggal pembukaan sebelumnya yang tercatat di database PFP.';
            } else {
                $lines[] = $language === 'en'
                    ? '- The PFP database does not record when the previous batch was last opened.'
                    : '- Database PFP belum mencatat kapan batch sebelumnya terakhir dibuka.';
            }
            $lines[] = $language === 'en'
                ? '- Follow PFP’s official social media for the next opening.'
                : '- Pantau media sosial resmi PFP untuk informasi pembukaan berikutnya.';
            $sources[] = ['title' => 'Instagram resmi Papua Future Project', 'url' => 'https://www.instagram.com/papuafutureproject/'];
        }

        return $this->json(['answer' => implode("\n", $lines), 'sources' => $this->uniqueSources($sources)]);
    }

    private function formatDate(string $value): string
    {
        try {
            return (new \DateTimeImmutable($value))->format('d-m-Y');
        } catch (Throwable) {
            return $value;
        }
    }

    /** @param list<array{title:string,url:string}> $sources
     *  @return list<array{title:string,url:string}>
     */
    private function uniqueSources(array $sources): array
    {
        $unique = [];
        foreach ($sources as $source) {
            $title = trim((string) ($source['title'] ?? ''));
            $url = $this->safeSourceUrl((string) ($source['url'] ?? ''));
            if ($title === '') {
                continue;
            }
            $key = $url !== '' ? strtolower($url) : strtolower($title);
            $unique[$key] = ['title' => $title, 'url' => $url];
        }
        return array_values($unique);
    }

    private function sameOrigin(): bool
    {
        $fetchSite = strtolower((string) ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''));
        if ($fetchSite === 'cross-site') {
            return false;
        }
        $origin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
        if ($origin === '') {
            return true;
        }
        $originHost = parse_url($origin, PHP_URL_HOST);
        $originPort = parse_url($origin, PHP_URL_PORT);
        $requestHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        if (!is_string($originHost) || $requestHost === '') {
            return false;
        }
        $normalizedOrigin = strtolower($originHost) . ($originPort !== null ? ':' . $originPort : '');
        return hash_equals($requestHost, $normalizedOrigin);
    }

    private function containsPersonalData(string $message): bool
    {
        return preg_match('/\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b/iu', $message) === 1
            || preg_match('/(?<!\d)(?:\+?62|0)[\s().-]*\d(?:[\s().-]*\d){7,13}(?!\d)/u', $message) === 1
            || preg_match('/(?<!\d)\d{16}(?!\d)/u', $message) === 1;
    }

    private function conversationHistory(mixed $rawHistory, AssistantKnowledgeBase $knowledge): array
    {
        if (!is_string($rawHistory) || strlen($rawHistory) > 18000) {
            return [];
        }

        $decoded = json_decode($rawHistory, true);
        if (!is_array($decoded)) {
            return [];
        }

        $history = [];
        foreach (array_slice($decoded, -6) as $message) {
            if (!is_array($message)
                || !in_array($message['role'] ?? null, ['user', 'assistant'], true)
                || !is_string($message['content'] ?? null)) {
                continue;
            }

            $content = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', trim($message['content'])) ?? '';
            $content = mb_substr($content, 0, 600, 'UTF-8');
            if ($content === '' || $this->containsPersonalData($content) || $knowledge->isUnsafeInstruction($content)) {
                continue;
            }

            $history[] = ['role' => $message['role'], 'content' => $content];
        }

        return $history;
    }

    private function safeSourceUrl(string $url): string
    {
        if ($url === url('/kontak')) {
            return $url;
        }
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return $url;
        }
        $parts = parse_url($url);
        return is_array($parts)
            && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && isset($parts['host'])
            ? $url
            : '';
    }

    private function refusal(string $language): string
    {
        return $language === 'en'
            ? 'I can only help with public information about Papua Future Project and Papua-related topics connected to its work.'
            : 'Aku hanya bisa membantu dengan informasi publik tentang Papua Future Project dan topik Papua yang berkaitan langsung dengan kegiatannya.';
    }

    private function json(array $payload, int $status = 200): Response
    {
        return new Response(
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            $status,
            [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Cache-Control' => 'no-store, private',
                'X-Content-Type-Options' => 'nosniff',
                'Referrer-Policy' => 'same-origin',
            ]
        );
    }
}
