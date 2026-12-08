<?php

namespace App\Models;

use App\Core\BaseModel;
use Exception;

class Payment extends BaseModel
{
    public function createPending(int $orderId, float $amount, string $method, string $qrContent, ?int $expiryMinutes = 30): array
    {
        $existing = $this->getByOrderId($orderId);
        if ($existing) {
            if ($existing['status'] === 'pending') {
                return $existing;
            }
            return $existing;
        }

        $expiryMinutes = max(1, $expiryMinutes ?? 30);
        $id = $this->insert('payments', [
            'order_id' => $orderId,
            'provider' => 'vietqr',
            'method' => $method,
            'amount' => $amount,
            'status' => 'pending',
            'qr_content' => $qrContent,
            'expires_at' => date('Y-m-d H:i:s', time() + ($expiryMinutes * 60)),
        ]);

        return $this->getById($id) ?? [];
    }

    public function getById(int $id): ?array
    {
        return $this->fetch('SELECT * FROM payments WHERE id = :id', ['id' => $id]);
    }

    public function getByOrderId(int $orderId): ?array
    {
        return $this->fetch(
            'SELECT p.*, o.order_code, o.total_amount, o.payment_status, o.payment_method
             FROM payments p
             JOIN orders o ON o.id = p.order_id
             WHERE p.order_id = :order_id
             LIMIT 1',
            ['order_id' => $orderId]
        );
    }

    public function getAllForAdmin(?string $status = null): array
    {
        $where = '';
        $params = [];
        if ($status && in_array($status, ['pending', 'paid', 'failed', 'expired', 'refunded'], true)) {
            $where = 'WHERE p.status = :status';
            $params['status'] = $status;
        }

        return $this->fetchAll(
            "SELECT p.*, o.order_code, o.recipient_name, o.recipient_phone, o.total_amount AS order_amount
             FROM payments p
             JOIN orders o ON o.id = p.order_id
             {$where}
             ORDER BY p.id DESC",
            $params
        );
    }

    public function findPendingOrderByCode(string $orderCode): ?array
    {
        return $this->fetch(
            "SELECT o.*, p.id AS payment_id, p.status AS payment_record_status, p.transaction_id
             FROM orders o
             JOIN payments p ON p.order_id = o.id
             WHERE o.order_code = :order_code
               AND p.status = 'pending'
               AND o.payment_status = 'pending'
             LIMIT 1",
            ['order_code' => $orderCode]
        );
    }

    public function confirmPaid(int $orderId, float $amount, ?string $transactionId, string $provider, array $rawPayload = [], string $source = 'webhook'): array
    {
        $this->beginTransaction();
        try {
            $payment = $this->fetch(
                'SELECT * FROM payments WHERE order_id = :order_id FOR UPDATE',
                ['order_id' => $orderId]
            );
            $order = $this->fetch(
                'SELECT * FROM orders WHERE id = :order_id FOR UPDATE',
                ['order_id' => $orderId]
            );
            if (!$payment || !$order) {
                throw new Exception('Không tìm thấy đơn hàng thanh toán.');
            }
            if ((float)$payment['amount'] != round($amount, 2)) {
                throw new Exception('Số tiền thanh toán không khớp với đơn hàng.');
            }
            if ((float)$order['total_amount'] != round($amount, 2)) {
                throw new Exception('Số tiền giao dịch không khớp với tổng đơn hàng.');
            }

            if ($payment['status'] === 'paid' || $order['payment_status'] === 'paid') {
                $this->commit();
                return ['success' => true, 'already_paid' => true, 'message' => 'Giao dịch đã được xác nhận trước đó.'];
            }

            if ($transactionId) {
                $duplicate = $this->fetch(
                    'SELECT id FROM payments WHERE transaction_id = :transaction_id AND order_id <> :order_id LIMIT 1',
                    ['transaction_id' => $transactionId, 'order_id' => $orderId]
                );
                if ($duplicate) {
                    throw new Exception('Mã giao dịch đã được sử dụng cho đơn hàng khác.');
                }
            }

            $this->update(
                'payments',
                [
                    'provider' => $provider,
                    'transaction_id' => $transactionId,
                    'status' => 'paid',
                    'raw_payload' => $rawPayload ? json_encode($rawPayload, JSON_UNESCAPED_UNICODE) : null,
                    'failure_reason' => null,
                    'paid_at' => date('Y-m-d H:i:s'),
                ],
                'id = :id',
                ['id' => (int)$payment['id']]
            );
            $this->update(
                'orders',
                ['payment_status' => 'paid'],
                'id = :id',
                ['id' => $orderId]
            );

            $this->commit();
            return ['success' => true, 'already_paid' => false, 'message' => 'Thanh toán đã được xác nhận thành công.'];
        } catch (Exception $e) {
            if ($this->inTransaction()) {
                $this->rollBack();
            }
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function markFailed(int $orderId, string $reason): bool
    {
        $payment = $this->getByOrderId($orderId);
        if (!$payment) {
            return false;
        }
        $this->update(
            'payments',
            ['status' => 'failed', 'failure_reason' => substr($reason, 0, 255)],
            'order_id = :order_id',
            ['order_id' => $orderId]
        );
        return $this->update(
            'orders',
            ['payment_status' => 'failed'],
            'id = :id',
            ['id' => $orderId]
        );
    }

    public function expirePending(): int
    {
        $payments = $this->fetchAll(
            "SELECT p.order_id
             FROM payments p
             JOIN orders o ON o.id = p.order_id
             WHERE p.status = 'pending'
               AND p.expires_at IS NOT NULL
               AND p.expires_at <= NOW()",
            []
        );
        foreach ($payments as $payment) {
            $orderId = (int)$payment['order_id'];
            $this->update('payments', ['status' => 'expired'], 'order_id = :order_id', ['order_id' => $orderId]);
            $this->update('orders', ['payment_status' => 'expired'], 'id = :id', ['id' => $orderId]);
        }
        return count($payments);
    }
}
