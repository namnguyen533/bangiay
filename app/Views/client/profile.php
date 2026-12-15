<?php
/**
 * @var array $profile
 * @var array $summary
 * @var array $addresses
 */
$profile = $profile ?? [];
$initial = mb_strtoupper(mb_substr(trim($profile['full_name'] ?? 'U'), 0, 1));
?>
<div class="container my-5">
    <div class="row g-4">
        <!-- Cột trái: thẻ tài khoản -->
        <div class="col-lg-4">
            <div class="bg-white p-4 rounded-4 border shadow-sm text-center">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle text-white fw-bold mb-3"
                     style="width: 84px; height: 84px; font-size: 2rem; background: var(--primary);">
                    <?= htmlspecialchars($initial) ?>
                </div>
                <h5 class="fw-bold mb-1"><?= htmlspecialchars($profile['full_name'] ?? '') ?></h5>
                <p class="text-secondary small mb-2"><?= htmlspecialchars($profile['email'] ?? '') ?></p>
                <span class="badge bg-light text-dark border"><?= htmlspecialchars(role_label($profile['role_name'] ?? null)) ?></span>
                <p class="text-secondary small mt-3 mb-0">
                    Thành viên từ <?= !empty($profile['created_at']) ? date('d/m/Y', strtotime($profile['created_at'])) : '—' ?>
                </p>

                <hr>

                <div class="row text-center g-2">
                    <div class="col-4">
                        <div class="fw-bold fs-5"><?= (int)$summary['order_count'] ?></div>
                        <div class="small text-secondary">Đơn hàng</div>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold fs-5"><?= (int)$summary['active_orders'] ?></div>
                        <div class="small text-secondary">Đang xử lý</div>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold fs-6 text-danger"><?= format_price($summary['total_spent']) ?></div>
                        <div class="small text-secondary">Đã chi tiêu</div>
                    </div>
                </div>

                <div class="d-grid gap-2 mt-4">
                    <a href="<?= route_url('my-orders') ?>" class="btn btn-outline-dark rounded-pill">
                        <i class="fa-solid fa-box-open me-1"></i> Đơn hàng của tôi
                    </a>
                    <a href="<?= route_url('wishlist') ?>" class="btn btn-outline-danger rounded-pill">
                        <i class="fa-solid fa-heart me-1"></i> Sản phẩm yêu thích
                    </a>
                </div>
            </div>
        </div>

        <!-- Cột phải: thông tin & mật khẩu -->
        <div class="col-lg-8">
            <div class="bg-white p-4 rounded-4 border shadow-sm mb-4" id="info">
                <h5 class="fw-bold mb-1"><i class="fa-solid fa-id-card me-2 text-danger"></i> Thông Tin Cá Nhân</h5>
                <p class="text-secondary small mb-4">Cập nhật họ tên và số điện thoại dùng khi đặt hàng.</p>

                <form method="post" action="<?= route_url('profile-update') ?>">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="full_name">Họ và tên</label>
                            <input type="text" class="form-control" id="full_name" name="full_name" required minlength="2" maxlength="100"
                                   value="<?= htmlspecialchars($profile['full_name'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="phone">Số điện thoại</label>
                            <input type="tel" class="form-control" id="phone" name="phone" maxlength="20"
                                   value="<?= htmlspecialchars($profile['phone'] ?? '') ?>" placeholder="VD: 0901234567">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small" for="email">Email</label>
                            <input type="email" class="form-control bg-light" id="email" value="<?= htmlspecialchars($profile['email'] ?? '') ?>" disabled>
                            <div class="form-text">Email dùng để đăng nhập và nhận hóa đơn, không thể thay đổi.</div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-dark rounded-pill px-4 mt-4">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Lưu thay đổi
                    </button>
                </form>
            </div>

            <div class="bg-white p-4 rounded-4 border shadow-sm mb-4" id="password">
                <h5 class="fw-bold mb-1"><i class="fa-solid fa-key me-2 text-danger"></i> Đổi Mật Khẩu</h5>
                <p class="text-secondary small mb-4">Mật khẩu mới cần ít nhất 8 ký tự.</p>

                <form method="post" action="<?= route_url('profile-password') ?>" autocomplete="off">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-semibold small" for="current_password">Mật khẩu hiện tại</label>
                            <input type="password" class="form-control" id="current_password" name="current_password" required autocomplete="current-password">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="new_password">Mật khẩu mới</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" required minlength="8" autocomplete="new-password">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="confirm_password">Nhập lại mật khẩu mới</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 mt-4">
                        <i class="fa-solid fa-lock me-1"></i> Đổi mật khẩu
                    </button>
                </form>
            </div>

            <div class="bg-white p-4 rounded-4 border shadow-sm">
                <h5 class="fw-bold mb-1"><i class="fa-solid fa-location-dot me-2 text-danger"></i> Địa Chỉ Đã Lưu</h5>
                <p class="text-secondary small mb-3">Địa chỉ được lưu lại khi bạn đặt hàng để lần sau điền nhanh hơn.</p>

                <?php if (empty($addresses)): ?>
                    <p class="text-secondary small mb-0">Bạn chưa có địa chỉ nào. Địa chỉ sẽ được lưu ở bước thanh toán.</p>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($addresses as $addr): ?>
                            <div class="col-md-6">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="fw-semibold">
                                        <?= htmlspecialchars($addr['recipient_name'] ?? '') ?>
                                        <?php if (!empty($addr['is_default'])): ?><span class="badge bg-danger ms-1">Mặc định</span><?php endif; ?>
                                    </div>
                                    <div class="small text-secondary"><?= htmlspecialchars($addr['phone'] ?? '') ?></div>
                                    <div class="small mt-1">
                                        <?= htmlspecialchars(implode(', ', array_filter([
                                            $addr['address_line'] ?? '', $addr['ward'] ?? '', $addr['district'] ?? '', $addr['province'] ?? '',
                                        ]))) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
