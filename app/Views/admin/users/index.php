<?php
/**
 * @var array $users
 * @var array $roles
 * @var array $stats
 * @var string $keyword
 * @var int $roleId
 * @var string $status
 * @var int $currentId
 * @var bool $isSuperAdmin
 */
$hiddenFilters = '<input type="hidden" name="keyword" value="' . htmlspecialchars($keyword) . '">'
    . '<input type="hidden" name="filter_role_id" value="' . (int)$roleId . '">'
    . '<input type="hidden" name="filter_status" value="' . htmlspecialchars($status) . '">';

$roleBadge = static function (?string $roleName): string {
    return match (strtolower((string)$roleName)) {
        'super admin' => 'bg-danger text-white',
        'admin'       => 'bg-danger-subtle text-danger border border-danger-subtle',
        'staff'       => 'bg-info-subtle text-info-emphasis border border-info-subtle',
        default       => 'bg-light text-dark border',
    };
};
?>
<div class="container-fluid">
    <div class="admin-page-heading d-flex justify-content-between align-items-center">
        <div>
            <h1>Quản Lý Tài Khoản</h1>
            <p>Xem danh sách người dùng, phân quyền Admin/Khách hàng và khóa hoặc mở khóa tài khoản.</p>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <?php
        $cards = [
            ['Tổng tài khoản', $stats['total'], 'fa-users', 'bg-primary-subtle text-primary'],
            ['Khách hàng', $stats['customers'], 'fa-user', 'bg-success-subtle text-success'],
            ['Quản trị viên', $stats['admins'], 'fa-user-shield', 'bg-danger-subtle text-danger'],
            ['Đang bị khóa', $stats['blocked'], 'fa-user-lock', 'bg-secondary-subtle text-secondary'],
        ];
        foreach ($cards as [$label, $value, $icon, $color]): ?>
            <div class="col-6 col-xl-3">
                <div class="card-stat d-flex justify-content-between align-items-start">
                    <div>
                        <div class="admin-stat-label"><?= $label ?></div>
                        <div class="admin-stat-value"><?= number_format((int)$value) ?></div>
                    </div>
                    <span class="admin-stat-icon <?= $color ?>"><i class="fa-solid <?= $icon ?>"></i></span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="admin-panel">
        <form class="admin-panel-heading row g-2 align-items-end" method="get" action="<?= htmlspecialchars(base_url('index.php')) ?>">
            <input type="hidden" name="act" value="admin-users">
            <div class="col-md-5">
                <label class="form-label small fw-semibold text-secondary mb-1">Tìm kiếm</label>
                <input type="search" name="keyword" class="form-control" placeholder="Tên, email hoặc số điện thoại" value="<?= htmlspecialchars($keyword) ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold text-secondary mb-1">Vai trò</label>
                <select name="role_id" class="form-select">
                    <option value="">Tất cả vai trò</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= (int)$role['id'] ?>" <?= $roleId === (int)$role['id'] ? 'selected' : '' ?>><?= htmlspecialchars(role_label($role['name'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-secondary mb-1">Trạng thái</label>
                <select name="status" class="form-select">
                    <option value="">Tất cả</option>
                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Hoạt động</option>
                    <option value="blocked" <?= $status === 'blocked' ? 'selected' : '' ?>>Đã khóa</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-dark flex-grow-1"><i class="fa-solid fa-filter me-1"></i> Lọc</button>
                <a href="<?= route_url('admin-users') ?>" class="btn btn-outline-secondary" title="Xóa bộ lọc"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle table-hover admin-orders-table">
                <thead>
                    <tr>
                        <th>Tài khoản</th>
                        <th>Số điện thoại</th>
                        <th>Vai trò</th>
                        <th class="text-center">Đơn hàng</th>
                        <th class="text-end">Tổng chi tiêu</th>
                        <th>Ngày tạo</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr><td colspan="8" class="text-center py-5 text-secondary">Không có tài khoản nào phù hợp.</td></tr>
                    <?php endif; ?>

                    <?php foreach ($users as $u): ?>
                        <?php
                        $isSelf = (int)$u['id'] === $currentId;
                        $targetIsAdmin = \App\Models\User::isAdminRole($u['role_name'] ?? null);
                        $canManage = !$isSelf && (!$targetIsAdmin || $isSuperAdmin);
                        $isBlocked = $u['status'] === 'blocked';
                        ?>
                        <tr class="<?= $isBlocked ? 'table-light text-secondary' : '' ?>">
                            <td>
                                <div class="fw-bold text-dark">
                                    <?= htmlspecialchars($u['full_name']) ?>
                                    <?php if ($isSelf): ?><span class="badge bg-dark ms-1">Bạn</span><?php endif; ?>
                                </div>
                                <div class="small text-secondary"><?= htmlspecialchars($u['email']) ?></div>
                            </td>
                            <td><?= htmlspecialchars($u['phone'] ?: '—') ?></td>
                            <td>
                                <?php if ($canManage): ?>
                                    <form method="post" action="<?= route_url('admin-user-role') ?>" class="d-flex gap-1">
                                        <?= csrf_field() ?><?= $hiddenFilters ?>
                                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                        <select name="role_id" class="form-select form-select-sm" style="min-width: 150px" aria-label="Vai trò" onchange="if (confirm('Đổi vai trò của tài khoản này?')) { this.form.submit(); } else { this.value = this.dataset.current; }" data-current="<?= (int)$u['role_id'] ?>">
                                            <?php foreach ($roles as $role): ?>
                                                <?php if (\App\Models\User::isAdminRole($role['name']) && !$isSuperAdmin) continue; ?>
                                                <option value="<?= (int)$role['id'] ?>" <?= (int)$u['role_id'] === (int)$role['id'] ? 'selected' : '' ?>><?= htmlspecialchars(role_label($role['name'])) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <noscript><button class="btn btn-sm btn-dark">Lưu</button></noscript>
                                    </form>
                                <?php else: ?>
                                    <span class="admin-order-status <?= $roleBadge($u['role_name'] ?? null) ?>"><?= htmlspecialchars(role_label($u['role_name'] ?? null)) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center fw-semibold"><?= (int)$u['order_count'] ?></td>
                            <td class="text-end fw-semibold text-dark"><?= format_price($u['total_spent']) ?></td>
                            <td class="small"><?= !empty($u['created_at']) ? date('d/m/Y', strtotime($u['created_at'])) : '—' ?></td>
                            <td>
                                <?php if ($isBlocked): ?>
                                    <span class="admin-order-status bg-secondary text-white"><i class="fa-solid fa-lock me-1"></i> Đã khóa</span>
                                <?php else: ?>
                                    <span class="admin-order-status bg-success-subtle text-success">Hoạt động</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if ($canManage): ?>
                                    <form method="post" action="<?= route_url('admin-user-status') ?>" class="d-inline"
                                          onsubmit="return confirm('<?= $isBlocked ? 'Mở khóa tài khoản này?' : 'Khóa tài khoản này? Người dùng sẽ bị đăng xuất và không thể đăng nhập.' ?>');">
                                        <?= csrf_field() ?><?= $hiddenFilters ?>
                                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                        <input type="hidden" name="status" value="<?= $isBlocked ? 'active' : 'blocked' ?>">
                                        <?php if ($isBlocked): ?>
                                            <button type="submit" class="btn btn-sm btn-outline-success"><i class="fa-solid fa-lock-open me-1"></i> Mở khóa</button>
                                        <?php else: ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-lock me-1"></i> Khóa</button>
                                        <?php endif; ?>
                                    </form>
                                <?php else: ?>
                                    <span class="small text-secondary" title="<?= $isSelf ? 'Không thể tự thay đổi tài khoản của mình' : 'Chỉ Super Admin được thay đổi tài khoản quản trị' ?>">
                                        <i class="fa-solid fa-shield-halved"></i>
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
