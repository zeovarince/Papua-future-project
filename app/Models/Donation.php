<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Donation
{
    public static function create(string $orderId, int $amount): void
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO donations (order_id, amount, status) VALUES (:order_id, :amount, \'pending\')'
        );
        $statement->execute(['order_id' => $orderId, 'amount' => $amount]);
    }

    public static function markCheckoutFailed(string $orderId): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE donations SET status = \'failed\' WHERE order_id = :order_id AND status = \'pending\''
        );
        $statement->execute(['order_id' => $orderId]);
    }

    public static function findByOrderId(string $orderId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, order_id, amount, status, payment_type, provider_transaction_id, paid_at, created_at '
            . 'FROM donations WHERE order_id = :order_id LIMIT 1'
        );
        $statement->execute(['order_id' => $orderId]);
        $donation = $statement->fetch();
        return is_array($donation) ? $donation : null;
    }

    public static function findForFinishPage(string $orderId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT order_id, amount, status, paid_at FROM donations WHERE order_id = :order_id LIMIT 1'
        );
        $statement->execute(['order_id' => $orderId]);
        $donation = $statement->fetch();
        return is_array($donation) ? $donation : null;
    }

    public static function applyNotification(
        string $orderId,
        string $status,
        ?string $paymentType,
        ?string $transactionId
    ): void {
        $statement = Database::connection()->prepare(
            'UPDATE donations SET '
            . 'status = CASE '
            . 'WHEN status = \'refunded\' AND :new_status_for_refund <> \'refunded\' THEN status '
            . 'WHEN status = \'paid\' AND :new_status_for_paid IN (\'pending\', \'failed\') THEN status '
            . 'ELSE :new_status END, '
            . 'payment_type = COALESCE(:payment_type, payment_type), '
            . 'provider_transaction_id = COALESCE(:transaction_id, provider_transaction_id), '
            . 'paid_at = CASE WHEN :paid_status = \'paid\' THEN COALESCE(paid_at, CURRENT_TIMESTAMP) ELSE paid_at END '
            . 'WHERE order_id = :order_id'
        );
        $statement->execute([
            'new_status_for_refund' => $status,
            'new_status_for_paid' => $status,
            'new_status' => $status,
            'payment_type' => $paymentType,
            'transaction_id' => $transactionId,
            'paid_status' => $status,
            'order_id' => $orderId,
        ]);
    }
}
