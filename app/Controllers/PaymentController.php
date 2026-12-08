<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Models\Order;
use App\Models\Payment;

class PaymentController extends BaseController
{
    private Payment $paymentModel;
    private Order $orderModel;

    public function __construct()
    {
        $this->paymentModel = new Payment();
        $this->orderModel = new Order();
    }

    public function status(): void
    {
        $this->requireLogin();
        $orderId = (int)($_GET['id'] ?? 0);
        $order = $this->orderModel->getOrderDetailForUser($orderId, (int)auth()['id']);
        if (!$order) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy đơn hàng.', 'status' => 'failed']);
        }

        $this->paymentModel->expirePending();
        $payment = $this->paymentModel->getByOrderId($orderId);
        $this->json([
            'success' => true,
            'status' => $payment['status'] ?? ($order['payment_status'] === 'paid' ? 'paid' : 'pending'),
            'order_status' => $order['order_status'],
        ]);
    }

    public function webhook(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $raw = file_get_contents('php://input');
        $payload = json_decode($raw ?: '[]', true);
        if (!is_array($payload)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Payload JSON không hợp lệ.']);
            return;
        }

        $config = require dirname(__DIR__, 2) . '/config/payment.php';
        $secret = trim((string)($config['webhook']['secret'] ?? ''));
        if ($secret === '') {
            http_response_code(503);
            echo json_encode(['success' => false, 'message' => 'Webhook thanh toán chưa được cấu hình.']);
            return;
        }

        $signatureHeader = (string)($config['webhook']['signature_header'] ?? 'X-Signature');
        $receivedSignature = $this->getHeader($signatureHeader);
        $expectedSignature = hash_hmac('sha256', $raw ?: '', $secret);
        $receivedSignature = strtolower(trim($receivedSignature));
        if (str_starts_with($receivedSignature, 'sha256=')) {
            $receivedSignature = substr($receivedSignature, 7);
        }
        if (!$receivedSignature || !hash_equals($expectedSignature, $receivedSignature)) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Chữ ký webhook không hợp lệ.']);
            return;
        }

        $records = $this->extractTransferRecords($payload);
        if (!$records) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Không có dữ liệu giao dịch hợp lệ.']);
            return;
        }

        $confirmed = 0;
        $ignored = 0;
        foreach ($records as $record) {
            $orderCode = $this->extractOrderCode($record);
            $amount = $this->extractAmount($record);
            $transactionId = $this->extractTransactionId($record);
            if (!$orderCode || $amount <= 0) {
                $ignored++;
                continue;
            }

            $order = $this->paymentModel->findPendingOrderByCode($orderCode);
            if (!$order) {
                $ignored++;
                continue;
            }

            $provider = strtolower((string)($record['provider'] ?? $record['gateway'] ?? 'vietqr'));
            $result = $this->paymentModel->confirmPaid(
                (int)$order['id'],
                $amount,
                $transactionId,
                $provider ?: 'vietqr',
                $record,
                'webhook'
            );
            if ($result['success']) {
                $confirmed++;
            } else {
                $ignored++;
            }
        }

        echo json_encode([
            'success' => $confirmed > 0,
            'confirmed' => $confirmed,
            'ignored' => $ignored,
        ], JSON_UNESCAPED_UNICODE);
    }

    private function getHeader(string $name): string
    {
        $serverName = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return trim((string)($_SERVER[$serverName] ?? ''));
    }

    private function extractTransferRecords(array $payload): array
    {
        foreach (['data', 'records', 'transactions'] as $key) {
            if (isset($payload[$key]) && is_array($payload[$key])) {
                $records = $payload[$key];
                $first = reset($records);
                if (is_array($first) || count($records) === 0) {
                    return array_values(array_filter($records, 'is_array'));
                }
            }
        }
        return [$payload];
    }

    private function extractOrderCode(array $record): ?string
    {
        $text = '';
        foreach (['description', 'content', 'addInfo', 'transfer_content', 'message', 'reference'] as $key) {
            if (!empty($record[$key])) {
                $text .= ' ' . (string)$record[$key];
            }
        }
        if (preg_match('/ORD-\d{8}-[A-Z0-9]{4,10}/i', strtoupper($text), $match)) {
            return strtoupper($match[0]);
        }
        return null;
    }

    private function extractAmount(array $record): float
    {
        foreach (['amount', 'transferAmount', 'value', 'total'] as $key) {
            if (isset($record[$key]) && is_numeric($record[$key])) {
                return (float)$record[$key];
            }
        }
        return 0.0;
    }

    private function extractTransactionId(array $record): ?string
    {
        foreach (['transaction_id', 'transactionId', 'id', 'referenceCode', 'reference', 'code'] as $key) {
            if (!empty($record[$key])) {
                return substr((string)$record[$key], 0, 191);
            }
        }
        return null;
    }
}
