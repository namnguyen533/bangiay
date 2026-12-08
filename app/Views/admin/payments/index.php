<?php
$statuses = [
    '' => 'Tất cả',
    'pending' => 'Chờ thanh toán',
    'paid' => 'Thành công',
    'failed' => 'Thất bại',
    'expired' => 'Hết hạn',
    'refunded' => 'Hoàn tiền',
];
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Quản lý thanh toán QR</h4>
            <p class="text-secondary small mb-0">Theo dõi giao dịch và xác nhận thủ công khi chưa tích hợp webhook.</p>
        </div>
    </div>

    <div class="bg-white p-3 rounded-4 border shadow-sm mb-3">
        <form method="GET" action="<?= route_url('admin-payments') ?>" class="d-flex gap-2">
            <input type="hidden" name="act" value="admin-payments">
            <select name="status" class="form-select" style="max-width: 220px;" onchange="this.form.submit()">
                <?php foreach ($statuses as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $currentStatus === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <div class="bg-white rounded-4 border shadow-sm overflow-hidden">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th>Số tiền</th>
                        <th>Phương thức</th>
                        <th>Mã giao dịch</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($payments)): ?>
                        <tr><td colspan="7" class="text-center text-secondary py-5">Chưa có giao dịch thanh toán.</td></tr>
                    <?php else: ?>
                        <?php foreach ($payments as $payment): ?>
                            <?php
                            $badge = match ($payment['status']) {
                                'paid' => 'bg-success',
                                'pending' => 'bg-warning text-dark',
                                'expired' => 'bg-secondary',
                                'failed' => 'bg-danger',
                                'refunded' => 'bg-info text-dark',
                                default => 'bg-secondary',
                            };
                            ?>
                            <tr>
                                <td>
                                    <a class="fw-bold text-danger text-decoration-none" href="<?= route_url('admin-order-detail', ['id' => $payment['order_id']]) ?>">
                                        <?= htmlspecialchars($payment['order_code']) ?>
                                    </a>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars($payment['recipient_name']) ?></div>
                                    <div class="small text-secondary"><?= htmlspecialchars($payment['recipient_phone']) ?></div>
                                </td>
                                <td class="fw-bold"><?= format_price($payment['amount']) ?></td>
                                <td><?= htmlspecialchars(strtoupper($payment['method'])) ?></td>
                                <td><code><?= htmlspecialchars($payment['transaction_id'] ?: '-') ?></code></td>
                                <td><span class="badge <?= $badge ?>"><?= htmlspecialchars($payment['status']) ?></span></td>
                                <td class="text-end">
                                    <?php if ($payment['status'] === 'pending'): ?>
                                        <form action="<?= route_url('admin-payment-confirm') ?>" method="POST" class="d-flex justify-content-end gap-2">
                                            <input type="hidden" name="order_id" value="<?= (int)$payment['order_id'] ?>">
                                            <input type="hidden" name="amount" value="<?= htmlspecialchars((string)$payment['amount']) ?>">
                                            <input type="text" name="transaction_id" class="form-control form-control-sm" maxlength="191" placeholder="Mã giao dịch" required>
                                            <button class="btn btn-sm btn-success rounded-pill text-nowrap" onclick="return confirm('Xác nhận giao dịch đã nhận đủ tiền?');">
                                                Xác nhận
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-secondary small"><?= !empty($payment['paid_at']) ? date('d/m/Y H:i', strtotime($payment['paid_at'])) : '-' ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
