<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Models\User;
use App\Models\UserAddress;

/**
 * Trang "Tài khoản của tôi": xem/sửa thông tin cá nhân và đổi mật khẩu
 */
class ProfileController extends BaseController
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    public function index(): void
    {
        $this->requireLogin();
        $userId = (int)auth()['id'];

        $this->view('profile', [
            'pageTitle' => 'Tài Khoản Của Tôi - Apple Meo Meo',
            'profile'   => $this->userModel->findById($userId),
            'summary'   => $this->userModel->getOrderSummary($userId),
            'addresses' => (new UserAddress())->getByUserId($userId),
        ]);
    }

    public function update(): void
    {
        $this->guardPost();
        $userId = (int)auth()['id'];

        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $nameLength = preg_match_all('/./us', $fullName);

        if ($nameLength === false || $nameLength < 2 || $nameLength > 100 || preg_match('/[\x00-\x1F\x7F]/', $fullName)) {
            $this->back('Họ và tên phải có từ 2 đến 100 ký tự hợp lệ!', 'danger');
        }

        if ($phone !== '') {
            $digits = preg_replace('/\D/', '', $phone);
            if (
                strlen($phone) > 20 ||
                preg_match('/\A\+?[0-9\s().-]+\z/', $phone) !== 1 ||
                strlen((string)$digits) < 8 ||
                strlen((string)$digits) > 15
            ) {
                $this->back('Số điện thoại không hợp lệ!', 'danger');
            }
        }

        $this->userModel->updateProfile($userId, $fullName, $phone);
        $_SESSION['user']['full_name'] = $fullName;

        $this->back('Đã cập nhật thông tin cá nhân!');
    }

    public function changePassword(): void
    {
        $this->guardPost();
        $userId = (int)auth()['id'];

        $current = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if ($current === '' || $new === '' || $confirm === '') {
            $this->back('Vui lòng nhập đầy đủ các ô mật khẩu!', 'danger', 'password');
        }

        if (!$this->userModel->verifyPassword($userId, $current)) {
            $this->back('Mật khẩu hiện tại không đúng!', 'danger', 'password');
        }

        $length = preg_match_all('/./us', $new);
        if ($length === false || $length < 8) {
            $this->back('Mật khẩu mới phải có ít nhất 8 ký tự!', 'danger', 'password');
        }

        if (strlen($new) > 72) {
            $this->back('Mật khẩu mới không được dài quá 72 byte!', 'danger', 'password');
        }

        if ($new !== $confirm) {
            $this->back('Mật khẩu xác nhận không khớp!', 'danger', 'password');
        }

        if ($new === $current) {
            $this->back('Mật khẩu mới phải khác mật khẩu hiện tại!', 'danger', 'password');
        }

        $this->userModel->updatePassword($userId, $new);
        session_regenerate_id(true);

        $this->back('Đổi mật khẩu thành công!', 'success', 'password');
    }

    private function guardPost(): void
    {
        $this->requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
            $this->back('Phiên làm việc đã hết hạn, vui lòng thử lại!', 'danger');
        }
    }

    private function back(string $message, string $type = 'success', string $tab = 'info'): void
    {
        set_flash($type === 'success' ? 'success' : 'error', $message, $type);
        $this->redirect(route_url('profile') . '#' . $tab);
    }
}
