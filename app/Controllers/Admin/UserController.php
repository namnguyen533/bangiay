<?php

namespace App\Controllers\Admin;

use App\Core\BaseController;
use App\Models\User;

/**
 * Quản lý tài khoản & phân quyền (Admin)
 *
 * Quy tắc phân quyền:
 * - Không ai tự khóa hoặc tự đổi quyền của chính mình.
 * - Chỉ "Super Admin" mới được cấp/thu hồi quyền quản trị (Admin, Super Admin)
 *   và mới được khóa tài khoản quản trị khác.
 * - "Admin" quản lý được tài khoản Khách hàng và Nhân viên.
 */
class UserController extends BaseController
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    public function index(): void
    {
        $keyword = trim((string)($_GET['keyword'] ?? ''));
        $roleId = (int)($_GET['role_id'] ?? 0);
        $status = (string)($_GET['status'] ?? '');

        $this->adminView('users/index', [
            'pageTitle'    => 'Quản Lý Tài Khoản',
            'users'        => $this->userModel->getAllForAdmin($keyword, $roleId ?: null, $status),
            'roles'        => $this->userModel->getRoles(),
            'stats'        => $this->userModel->getAccountStats(),
            'keyword'      => $keyword,
            'roleId'       => $roleId,
            'status'       => $status,
            'currentId'    => (int)(auth()['id'] ?? 0),
            'isSuperAdmin' => is_super_admin(),
        ]);
    }

    public function updateRole(): void
    {
        $target = $this->guardTarget();
        $role = $this->userModel->findRole((int)($_POST['role_id'] ?? 0));

        if (!$role) {
            $this->back('Vai trò không hợp lệ!', 'danger');
        }

        if (User::isAdminRole($role['name']) && !is_super_admin()) {
            $this->back('Chỉ Super Admin mới được cấp quyền quản trị!', 'danger');
        }

        if ((int)($target['role_id'] ?? 0) === (int)$role['id']) {
            $this->back('Tài khoản đã có vai trò này.', 'info');
        }

        $this->userModel->setRole((int)$target['id'], (int)$role['id']);
        $this->back(sprintf('Đã đổi vai trò của %s thành "%s".', $target['full_name'], role_label($role['name'])));
    }

    public function updateStatus(): void
    {
        $target = $this->guardTarget();
        $status = (string)($_POST['status'] ?? '');

        if (!in_array($status, ['active', 'blocked'], true)) {
            $this->back('Trạng thái không hợp lệ!', 'danger');
        }

        $this->userModel->setStatus((int)$target['id'], $status);
        $this->back($status === 'blocked'
            ? sprintf('Đã khóa tài khoản %s. Người này sẽ bị đăng xuất ngay.', $target['full_name'])
            : sprintf('Đã mở khóa tài khoản %s.', $target['full_name']));
    }

    /**
     * Kiểm tra chung cho mọi thao tác thay đổi tài khoản:
     * phải là admin, đúng CSRF token, không tự sửa mình, Admin thường không đụng tới tài khoản quản trị.
     */
    private function guardTarget(): array
    {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
            $this->back('Phiên làm việc đã hết hạn, vui lòng thử lại!', 'danger');
        }

        $targetId = (int)($_POST['id'] ?? 0);
        $target = $this->userModel->findById($targetId);
        if (!$target) {
            $this->back('Không tìm thấy tài khoản!', 'danger');
        }

        if ($targetId === (int)(auth()['id'] ?? 0)) {
            $this->back('Bạn không thể tự thay đổi quyền hoặc khóa tài khoản của chính mình!', 'warning');
        }

        if (User::isAdminRole($target['role_name'] ?? null) && !is_super_admin()) {
            $this->back('Chỉ Super Admin mới được thay đổi tài khoản quản trị!', 'danger');
        }

        $target['role_id'] = $this->roleIdOf($targetId);
        return $target;
    }

    private function roleIdOf(int $userId): int
    {
        return (int)$this->userModel->fetchColumn(
            "SELECT role_id FROM user_roles WHERE user_id = :id LIMIT 1",
            ['id' => $userId]
        );
    }

    private function back(string $message, string $type = 'success'): void
    {
        $key = $type === 'success' ? 'success' : ($type === 'info' ? 'info' : 'error');
        set_flash($key, $message, $type);

        $query = array_filter([
            'keyword' => trim((string)($_POST['keyword'] ?? '')),
            'role_id' => (int)($_POST['filter_role_id'] ?? 0) ?: null,
            'status'  => (string)($_POST['filter_status'] ?? ''),
        ], static fn($value) => $value !== null && $value !== '');

        $this->redirect(route_url('admin-users', $query));
    }
}
