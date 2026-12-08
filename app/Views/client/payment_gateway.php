<?php
/**
 * @var array $order
 * @var array|null $payment
 * @var array $paymentConfig
 */
if (!function_exists('route_url')) {
    require_once dirname(__DIR__, 2) . '/Core/Helper.php';
}

if (empty($order)) {
    echo '<div class="container my-5 text-center"><div class="alert alert-warning">Không tìm thấy thông tin đơn hàng thanh toán.</div></div>';
    return;
}

$orderId = (int)($order['id'] ?? 0);
$orderCode = htmlspecialchars($order['order_code'] ?? '');
$totalAmount = (float)($order['total_amount'] ?? 0);
$paymentMethod = $order['payment_method'] ?? 'banking';
$recipientName = htmlspecialchars($order['recipient_name'] ?? '');
$recipientPhone = htmlspecialchars($order['recipient_phone'] ?? '');

$bankId = trim((string)($paymentConfig['bank']['bank_id'] ?? ''));
$accountNo = trim((string)($paymentConfig['bank']['account_no'] ?? ''));
$accountName = trim((string)($paymentConfig['bank']['account_name'] ?? ''));
$bankName = trim((string)($paymentConfig['bank']['name'] ?? 'Ngân hàng'));
$template = trim((string)($paymentConfig['qr_template'] ?? 'compact2'));
$vietQrUrl = '';
$configReady = $bankId !== '' && $accountNo !== '' && $accountName !== '';
if ($configReady) {
    $vietQrUrl = "https://img.vietqr.io/image/{$bankId}-{$accountNo}-{$template}.png"
        . '?amount=' . (int)$totalAmount
        . '&addInfo=' . rawurlencode($orderCode)
        . '&accountName=' . rawurlencode($accountName);
}
$paymentStatus = $payment['status'] ?? $order['payment_status'] ?? 'pending';
?>
<div class="container my-5" style="max-width: 680px;">
    <div class="bg-white p-4 p-md-5 rounded-4 border shadow-sm text-center" id="paymentPage" data-order-id="<?= $orderId ?>">
        <!-- Logo / Icon Cổng Thanh Toán -->
        <div class="mb-3">
            <?php if ($paymentMethod === 'momo'): ?>
                <span class="badge rounded-circle p-3 bg-danger-subtle text-danger fs-1" style="background-color: #ffeff5 !important; color: #a50064 !important;">
                    <i class="fa-solid fa-wallet"></i>
                </span>
                <h4 class="fw-bold mt-2">Cổng Thanh Toán Ví MoMo</h4>
            <?php elseif ($paymentMethod === 'vnpay'): ?>
                <span class="badge rounded-circle p-3 bg-primary-subtle text-primary fs-1">
                    <i class="fa-solid fa-credit-card"></i>
                </span>
                <h4 class="fw-bold mt-2">Cổng Thanh Toán VNPay Sandbox</h4>
            <?php else: ?>
                <span class="badge rounded-circle p-3 bg-success-subtle text-success fs-1">
                    <i class="fa-solid fa-qrcode"></i>
                </span>
                <h4 class="fw-bold mt-2">Cổng Thanh Toán VietQR Chuyển Khoản</h4>
            <?php endif; ?>
            <p class="text-secondary small">Vui lòng quét mã QR bên dưới để thanh toán đơn hàng của bạn</p>
        </div>

        <!-- Box Thông Tin Đơn Hàng -->
        <div class="bg-light p-3 rounded-3 mb-4 text-start small">
            <div class="row g-2">
                <div class="col-6"><strong>Mã đơn hàng:</strong> <span class="text-danger fw-bold"><?= $orderCode ?></span></div>
                <div class="col-6 text-end"><strong>Tổng thanh toán:</strong> <span class="text-danger fw-bold fs-6"><?= format_price($totalAmount) ?></span></div>
                <div class="col-6"><strong>Người nhận:</strong> <?= $recipientName ?></div>
                <div class="col-6 text-end"><strong>Số điện thoại:</strong> <?= $recipientPhone ?></div>
            </div>
        </div>

        <?php if (!$configReady): ?>
            <div class="alert alert-warning text-start">
                Hệ thống chưa cấu hình tài khoản ngân hàng nhận thanh toán. Vui lòng liên hệ quản trị viên.
            </div>
        <?php else: ?>
            <div class="p-3 border rounded-4 d-inline-block bg-white shadow-sm mb-3">
                <img src="<?= htmlspecialchars($vietQrUrl) ?>" alt="Mã QR Thanh Toán <?= $orderCode ?>" class="img-fluid" style="max-width: 280px; border-radius: 12px;">
            </div>

            <div class="bg-light border rounded-4 p-3 text-start mb-4">
                <div class="d-flex justify-content-between gap-3 mb-2">
                    <span class="text-secondary">Ngân hàng</span>
                    <strong><?= htmlspecialchars($bankName) ?> (<?= htmlspecialchars($bankId) ?>)</strong>
                </div>
                <div class="d-flex justify-content-between align-items-center gap-3 mb-2">
                    <span class="text-secondary">Số tài khoản</span>
                    <div class="d-flex align-items-center gap-2">
                        <strong id="accountNo"><?= htmlspecialchars($accountNo) ?></strong>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill copy-button" data-copy-target="accountNo">Sao chép</button>
                    </div>
                </div>
                <div class="d-flex justify-content-between gap-3 mb-2">
                    <span class="text-secondary">Chủ tài khoản</span>
                    <strong><?= htmlspecialchars($accountName) ?></strong>
                </div>
                <div class="d-flex justify-content-between align-items-center gap-3 mb-2">
                    <span class="text-secondary">Số tiền</span>
                    <strong class="text-danger fs-5"><?= format_price($totalAmount) ?></strong>
                </div>
                <div class="d-flex justify-content-between align-items-center gap-3">
                    <span class="text-secondary">Nội dung</span>
                    <div class="d-flex align-items-center gap-2">
                        <strong id="transferContent" class="text-danger"><?= $orderCode ?></strong>
                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill copy-button" data-copy-text="<?= $orderCode ?>">Sao chép</button>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="d-flex flex-column gap-2">
            <div id="paymentStatusBox" class="alert <?= $paymentStatus === 'paid' ? 'alert-success' : ($paymentStatus === 'failed' || $paymentStatus === 'expired' ? 'alert-danger' : 'alert-warning') ?> mb-2">
                <i class="fa-solid <?= $paymentStatus === 'paid' ? 'fa-circle-check' : 'fa-clock' ?> me-2"></i>
                <strong id="paymentStatusText">
                    <?= $paymentStatus === 'paid' ? 'Thanh toán thành công' : ($paymentStatus === 'expired' ? 'Phiên thanh toán đã hết hạn' : ($paymentStatus === 'failed' ? 'Thanh toán thất bại' : 'Đang chờ thanh toán')) ?>
                </strong>
            </div>
            <a href="<?= route_url('cart') ?>" class="btn btn-outline-secondary rounded-pill">
                Để Sau
            </a>
        </div>
    </div>
</div>
<script>
(() => {
    document.querySelectorAll('.copy-button').forEach(button => {
        button.addEventListener('click', async () => {
            const targetId = button.dataset.copyTarget;
            const text = targetId ? document.getElementById(targetId)?.textContent?.trim() : button.dataset.copyText;
            if (!text) return;
            await navigator.clipboard.writeText(text);
            const oldText = button.textContent;
            button.textContent = 'Đã chép';
            setTimeout(() => button.textContent = oldText, 1400);
        });
    });

    const orderId = document.getElementById('paymentPage').dataset.orderId;
    let statusTimer = setInterval(async () => {
        try {
            const response = await fetch('<?= route_url('payment-status', ['id' => $orderId]) ?>', { headers: { 'Accept': 'application/json' } });
            const data = await response.json();
            if (data.status === 'paid') {
                clearInterval(statusTimer);
                const box = document.getElementById('paymentStatusBox');
                box.className = 'alert alert-success mb-2';
                document.getElementById('paymentStatusText').textContent = 'Thanh toán thành công';
                setTimeout(() => window.location.href = '<?= route_url('order-success', ['id' => $orderId]) ?>', 1200);
            } else if (data.status === 'expired' || data.status === 'failed') {
                clearInterval(statusTimer);
                const box = document.getElementById('paymentStatusBox');
                box.className = 'alert alert-danger mb-2';
                document.getElementById('paymentStatusText').textContent = data.status === 'expired' ? 'Phiên thanh toán đã hết hạn' : 'Thanh toán thất bại';
            }
        } catch (_) {}
    }, 5000);
})();
</script>
