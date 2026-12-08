<?php

namespace App\Controllers\Admin;

use App\Core\BaseController;
use App\Models\Payment;

class PaymentController extends BaseController
{
    private Payment $paymentModel;

    public function __construct()
    {
        $this->paymentModel = new Payment();
    }

    public function index(): void
    {
        $this->requireAdmin();
        $status = trim((string)($_GET['status'] ?? ''));
        $this->adminView('payments/index', [
            'pageTitle' => 'Quản lý thanh toán',
            'payments' => $this->paymentModel->getAllForAdmin($status),
            'currentStatus' => $status,
        ]);
    }

    public function confirm(): void
    {
        $this->requireAdmin();
        $orderId = (int)($_POST['order_id'] ?? 0);
        $transactionId = trim((string)($_POST['transaction_id'] ?? ''));
        $amount = filter_var($_POST['amount'] ?? null, FILTER_VALIDATE_FLOAT);

        if ($orderId <= 0 || $amount === false || $amount <= 0) {
            set_flash('error', 'Thông tin xác nhận thanh toán không hợp lệ.', 'danger');
            $this->redirect(route_url('admin-payments'));
        }

        $payment = $this->paymentModel->getByOrderId($orderId);
        if (!$payment) {
            set_flash('error', 'Không tìm thấy bản ghi thanh toán.', 'danger');
            $this->redirect(route_url('admin-payments'));
        }

        $result = $this->paymentModel->confirmPaid(
            $orderId,
            (float)$amount,
            $transactionId !== '' ? substr($transactionId, 0, 191) : null,
            'manual',
            ['source' => 'admin', 'admin_user_id' => (int)(auth()['id'] ?? 0)],
            'manual'
        );

        set_flash(
            $result['success'] ? 'success' : 'error',
            $result['message'],
            $result['success'] ? 'success' : 'danger'
        );
        $this->redirect(route_url('admin-payments'));
    }
}
