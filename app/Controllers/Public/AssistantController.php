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
        $message = trim((string) $request->post('message', ''));
        $honeypot = trim((string) $request->post('website', ''));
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

            if (preg_match('/\b(?:siapa\s+kamu|kamu\s+siapa|who\s+are\s+you|what\s+are\s+you)\b/iu', $message) === 1) {
                return $this->json(['answer' => $language === 'en'
                    ? 'I am the Papua Future Project information assistant. I help answer questions using public information about PFP and its work related to Papua on this website.'
                    : 'Aku asisten informasi Papua Future Project. Aku membantu menjawab pertanyaan berdasarkan informasi publik tentang PFP dan kegiatannya yang berkaitan dengan Papua di situs ini.', 'sources' => []]);
            }

            $retrieval = $knowledge->retrieve($message, $conversationContext);
            if ($retrieval['documents'] === []) {
                return $this->json([
                    'answer' => $retrieval['clarify']
                        ? ($language === 'en'
                            ? 'Could you make your question more specific about Papua Future Project or a Papua-related topic covered by PFP?'
                            : 'Boleh perjelas pertanyaannya tentang Papua Future Project atau topik Papua yang berkaitan langsung dengan PFP?')
                        : $this->refusal($language),
                    'sources' => [],
                ]);
            }

            $answer = (new AssistantProvider())->answer($message, $retrieval['documents'], $conversationContext);
            if ($answer === null) {
                return $this->json(['error' => $language === 'en' ? 'The assistant is temporarily unavailable. Please try again later.' : 'Asisten sementara tidak tersedia. Silakan coba lagi nanti.'], 503);
            }

            $sources = [];
            foreach (array_slice($retrieval['documents'], 0, 3) as $document) {
                $sources[] = [
                    'title' => trim($document['source'] . ': ' . $document['title']),
                    'url' => $this->safeSourceUrl((string) ($document['url'] ?? '')),
                ];
            }
            return $this->json(['answer' => $answer, 'sources' => $sources]);
        } catch (Throwable $exception) {
            Logger::error($exception);
            return $this->json(['error' => $language === 'en' ? 'The assistant is temporarily unavailable. Please try again later.' : 'Asisten sementara tidak tersedia. Silakan coba lagi nanti.'], 503);
        }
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
