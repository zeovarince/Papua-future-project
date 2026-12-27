<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class MidtransSnapClient
{
    public static function isConfigured(): bool
    {
        return trim((string) getenv('MIDTRANS_SERVER_KEY')) !== ''
            && trim((string) getenv('MIDTRANS_SIGNATURE_KEY')) !== '';
    }

    public static function isProduction(): bool
    {
        return in_array(strtolower(trim((string) (getenv('MIDTRANS_IS_PRODUCTION') ?: 'false'))), ['1', 'true', 'yes'], true);
    }

    public static function createTransaction(array $payload): array
    {
        $serverKey = trim((string) getenv('MIDTRANS_SERVER_KEY'));
        if ($serverKey === '') {
            throw new RuntimeException('Midtrans server key is not configured.');
        }

        $endpoint = self::isProduction()
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
        $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Authorization: Basic " . base64_encode($serverKey . ':') . "\r\n"
                    . "Accept: application/json\r\n"
                    . "Content-Type: application/json\r\n",
                'content' => $body,
                'timeout' => 20,
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $responseBody = @file_get_contents($endpoint, false, $context);
        $statusLine = $http_response_header[0] ?? '';
        if (!preg_match('/\s(\d{3})\s/', $statusLine, $match)) {
            throw new RuntimeException('Midtrans did not return an HTTP status.');
        }

        $statusCode = (int) $match[1];
        $response = is_string($responseBody) ? json_decode($responseBody, true) : null;
        if ($statusCode < 200 || $statusCode >= 300 || !is_array($response)) {
            throw new RuntimeException('Midtrans Snap transaction could not be created.');
        }

        $redirectUrl = $response['redirect_url'] ?? null;
        if (!is_string($redirectUrl) || !self::isAllowedRedirectUrl($redirectUrl)) {
            throw new RuntimeException('Midtrans returned an invalid checkout URL.');
        }

        return ['redirect_url' => $redirectUrl];
    }

    public static function isAllowedRedirectUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
            return false;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $allowedHost = self::isProduction() ? 'app.midtrans.com' : 'app.sandbox.midtrans.com';
        return $host === $allowedHost
            && !isset($parts['user'])
            && !isset($parts['pass']);
    }
}
