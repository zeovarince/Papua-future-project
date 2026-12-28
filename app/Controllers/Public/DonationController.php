<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\Language;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Donation;
use App\Services\MidtransSnapClient;
use App\Services\RateLimiter;
use Throwable;

final class DonationController
{
    private const MINIMUM_AMOUNT = 10000;
    private const MAXIMUM_AMOUNT = 100000000;

    public function index(): Response
    {
        return View::render('public/donation/index', [
            'title' => 'Donasi — Papua Future Project',
            'page' => 'donation',
            'stylesheet' => 'css/pages/donation.css',
            'script' => 'js/pages/donation.js',
            'gatewayConfigured' => MidtransSnapClient::isConfigured(),
        ]);
    }

    public function finish(Request $request): Response
    {
        $orderId = $request->query('order_id', '');
        $donation = is_string($orderId) && preg_match('/^PFP-DON-\d{8}-[A-F0-9]{20}$/', $orderId) === 1
            ? Donation::findForFinishPage($orderId)
            : null;

        return View::render('public/donation/finish', [
            'title' => 'Status Donasi — Papua Future Project',
            'page' => 'donation-finish',
            'stylesheet' => 'css/pages/donation.css',
            'donation' => $donation,
        ]);
    }

    public function checkout(Request $request): Response
    {
        try {
            $limiter = new RateLimiter();
            $ipIdentifier = RateLimiter::identifier('donation-checkout:ip|' . $request->ipAddress());
            if ($limiter->isLimited('donation_checkout_ip', $ipIdentifier, 10, 3600)) {
                return $this->json(['error' => 'Terlalu banyak permintaan donasi. Silakan coba lagi nanti.'], 429);
            }
            $limiter->hit('donation_checkout_ip', $ipIdentifier);
        } catch (Throwable $exception) {
            Logger::error($exception);
            return $this->json(['error' => 'Halaman pembayaran belum dapat dibuka. Silakan coba lagi nanti.'], 503);
        }

        if (!MidtransSnapClient::isConfigured()) {
            return $this->json(['error' => 'Pembayaran online belum diaktifkan. Silakan hubungi tim PFP.'], 503);
        }

        $amount = $this->parseAmount($request->post('amount'));
        if ($amount === null || $amount < self::MINIMUM_AMOUNT || $amount > self::MAXIMUM_AMOUNT) {
            return $this->json(['error' => 'Pilih nominal donasi antara Rp10.000 dan Rp100.000.000.'], 422);
        }

        $donorName = $this->cleanText($request->post('name'), 100);
        $email = $this->cleanEmail($request->post('email'));
        if ($email === false) {
            return $this->json(['error' => 'Format email belum benar.'], 422);
        }

        try {
            $orderId = 'PFP-DON-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(10)));
            Donation::create($orderId, $amount);
            $finishUrl = $this->absoluteUrl('/donasi/selesai?order_id=' . rawurlencode($orderId), $request);
            if ($finishUrl === null) {
                Donation::markCheckoutFailed($orderId);
                return $this->json(['error' => 'Alamat website belum disiapkan untuk menerima pembayaran. Silakan hubungi tim PFP.'], 503);
            }

            $payload = [
                'transaction_details' => [
                    'order_id' => $orderId,
                    'gross_amount' => $amount,
                ],
                'item_details' => [[
                    'id' => 'pfp-donation',
                    'price' => $amount,
                    'quantity' => 1,
                    'name' => 'Donasi Papua Future Project',
                ]],
                'callbacks' => ['finish' => $finishUrl],
            ];
            $customerDetails = [];
            if ($donorName !== '') {
                $customerDetails['first_name'] = $donorName;
            }
            if (is_string($email) && $email !== '') {
                $customerDetails['email'] = $email;
            }
            if ($customerDetails !== []) {
                $payload['customer_details'] = $customerDetails;
            }

            $checkout = MidtransSnapClient::createTransaction($payload);
            return $this->json(['redirect_url' => $checkout['redirect_url']]);
        } catch (Throwable $exception) {
            Logger::error($exception);
            if (isset($orderId) && is_string($orderId)) {
                try {
                    Donation::markCheckoutFailed($orderId);
                } catch (Throwable $ignored) {
                    // Keep the payment error response generic and avoid logging donor input.
                }
            }
            return $this->json(['error' => 'Halaman pembayaran belum dapat dibuka. Silakan coba lagi nanti.'], 502);
        }
    }

    public function notification(Request $request): Response
    {
        if (!MidtransSnapClient::isConfigured()) {
            return $this->json(['error' => 'Notification verification is not configured.'], 503);
        }

        $body = file_get_contents('php://input');
        if (!is_string($body) || $body === '' || strlen($body) > 32768) {
            return $this->json(['error' => 'Invalid notification body.'], 400);
        }
        $notification = json_decode($body, true);
        if (!is_array($notification)) {
            return $this->json(['error' => 'Invalid notification body.'], 400);
        }

        $orderId = $notification['order_id'] ?? null;
        $statusCode = $notification['status_code'] ?? null;
        $grossAmount = $notification['gross_amount'] ?? null;
        $signature = $notification['signature_key'] ?? null;
        if (!is_string($orderId) || !is_string($statusCode) || !is_string($grossAmount) || !is_string($signature)) {
            return $this->json(['error' => 'Invalid notification fields.'], 400);
        }

        $signatureKey = trim((string) getenv('MIDTRANS_SIGNATURE_KEY'));
        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $signatureKey);
        if (!hash_equals($expectedSignature, strtolower($signature))) {
            return $this->json(['error' => 'Invalid notification signature.'], 401);
        }
        if (isset($notification['currency']) && $notification['currency'] !== 'IDR') {
            return $this->json(['error' => 'Unsupported notification currency.'], 400);
        }

        try {
            $donation = Donation::findByOrderId($orderId);
            if ($donation === null) {
                return $this->json(['received' => true]);
            }
            if (!$this->amountMatches((int) $donation['amount'], $grossAmount)) {
                return $this->json(['error' => 'Notification amount mismatch.'], 400);
            }

            $status = $this->mapPaymentStatus($notification);
            if ($status !== null) {
                Donation::applyNotification(
                    $orderId,
                    $status,
                    $this->nullableText($notification['payment_type'] ?? null, 40),
                    $this->nullableText($notification['transaction_id'] ?? null, 100)
                );
            }
            return $this->json(['received' => true]);
        } catch (Throwable $exception) {
            Logger::error($exception);
            return $this->json(['error' => 'Notification could not be processed.'], 500);
        }
    }

    private function parseAmount(mixed $value): ?int
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }
        $value = (string) $value;
        if (preg_match('/^\d{1,9}$/', $value) !== 1) {
            return null;
        }
        return (int) $value;
    }

    private function cleanText(mixed $value, int $maxLength): string
    {
        if (!is_string($value)) {
            return '';
        }
        $value = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $value) ?? '');
        return mb_substr($value, 0, $maxLength);
    }

    private function cleanEmail(mixed $value): string|false
    {
        $email = $this->cleanText($value, 254);
        if ($email === '') {
            return '';
        }
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : false;
    }

    private function absoluteUrl(string $path, Request $request): ?string
    {
        $configured = trim((string) (getenv('APP_URL') ?: ''));
        $parts = parse_url($configured);
        if (is_array($parts) && in_array(strtolower((string) ($parts['scheme'] ?? '')), ['https', 'http'], true)
            && !empty($parts['host']) && !isset($parts['user']) && !isset($parts['pass'])) {
            if (getenv('APP_ENV') === 'production' && strtolower((string) $parts['scheme']) !== 'https') {
                return null;
            }
            $base = rtrim($configured, '/');
            if (getenv('APP_ENV') !== 'production') {
                $base .= app_base_path();
            }
            return $base . '/' . ltrim($path, '/');
        }

        if (getenv('APP_ENV') === 'production') {
            return null;
        }
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if (preg_match('/^[a-zA-Z0-9.-]+(?::\d{1,5})?$/', $host) !== 1) {
            return null;
        }
        $scheme = $request->isSecure() ? 'https' : 'http';
        return $scheme . '://' . $host . app_base_path() . '/' . ltrim($path, '/');
    }

    private function amountMatches(int $amount, string $grossAmount): bool
    {
        return preg_match('/^\d+\.\d{2}$/', $grossAmount) === 1
            && hash_equals(number_format($amount, 2, '.', ''), $grossAmount);
    }

    private function mapPaymentStatus(array $notification): ?string
    {
        $transactionStatus = (string) ($notification['transaction_status'] ?? '');
        return match ($transactionStatus) {
            'settlement' => 'paid',
            'capture' => ($notification['fraud_status'] ?? '') === 'accept' ? 'paid' : 'pending',
            'pending' => 'pending',
            'deny', 'cancel', 'expire' => 'failed',
            'refund', 'partial_refund' => 'refunded',
            default => null,
        };
    }

    private function nullableText(mixed $value, int $maxLength): ?string
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }
        return mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $value) ?? ''), 0, $maxLength);
    }

    private function json(array $payload, int $status = 200): Response
    {
        if (Language::current() === 'en' && isset($payload['error']) && is_string($payload['error'])) {
            $payload['error'] = [
                'Pembayaran online belum diaktifkan. Silakan hubungi tim PFP.' => 'Online payments are not active yet. Please contact the PFP team.',
                'Pilih nominal donasi antara Rp10.000 dan Rp100.000.000.' => 'Choose an amount between IDR 10,000 and IDR 100,000,000.',
                'Format email belum benar.' => 'Please check the email address format.',
                'Alamat website belum disiapkan untuk menerima pembayaran. Silakan hubungi tim PFP.' => 'The website is not yet configured to accept payments. Please contact the PFP team.',
                'Halaman pembayaran belum dapat dibuka. Silakan coba lagi nanti.' => 'The payment page could not be opened. Please try again later.',
                'Terlalu banyak permintaan donasi. Silakan coba lagi nanti.' => 'Too many donation requests. Please try again later.',
            ][$payload['error']] ?? $payload['error'];
        }
        return new Response(
            json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            $status,
            ['Content-Type' => 'application/json; charset=UTF-8', 'Cache-Control' => 'no-store']
        );
    }
}
