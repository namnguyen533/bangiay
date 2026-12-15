<?php

namespace App\Controllers\Admin;

use App\Core\BaseController;
use App\Models\Voucher;

class VoucherController extends BaseController
{
    private Voucher $voucherModel;

    public function __construct()
    {
        // Mọi chức năng voucher (xem, tạo, sửa, xóa) đều chỉ dành cho quản trị viên
        $this->requireAdmin();
        $this->voucherModel = new Voucher();
    }

    public function index(): void
    {
        $vouchers = $this->voucherModel->getAll();

        $this->adminView('vouchers/index', [
            'pageTitle' => 'Quản Lý Mã Giảm Giá (Voucher)',
            'vouchers'  => $vouchers,
        ]);
    }

    public function create(): void
    {
        $this->adminView('vouchers/create', [
            'pageTitle' => 'Thêm Mã Giảm Giá Mới',
        ]);
    }

    public function store(): void
    {
        $this->requirePostWithToken(route_url('admin-voucher-create'));
        $data = $this->validatedInput(route_url('admin-voucher-create'));

        // Kiểm tra trùng mã
        if ($this->voucherModel->findByCode($data['code'])) {
            set_flash('error', "Mã voucher '{$data['code']}' đã tồn tại!", 'danger');
            $this->redirect(route_url('admin-voucher-create'));
        }

        $this->voucherModel->createVoucher($data + ['used_count' => 0]);

        set_flash('success', "Đã tạo mã giảm giá {$data['code']} thành công!", 'success');
        $this->redirect(route_url('admin-vouchers'));
    }

    public function edit(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $voucher = $this->voucherModel->findById($id);

        if (!$voucher) {
            set_flash('error', 'Không tìm thấy voucher!', 'danger');
            $this->redirect(route_url('admin-vouchers'));
        }

        $this->adminView('vouchers/edit', [
            'pageTitle' => 'Chỉnh Sửa Mã ' . $voucher['code'],
            'voucher'   => $voucher,
        ]);
    }

    public function update(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        $backUrl = $id > 0 ? route_url('admin-voucher-edit', ['id' => $id]) : route_url('admin-vouchers');

        $this->requirePostWithToken($backUrl);
        if ($id <= 0 || !$this->voucherModel->findById($id)) {
            set_flash('error', 'Không tìm thấy voucher!', 'danger');
            $this->redirect(route_url('admin-vouchers'));
        }

        $data = $this->validatedInput($backUrl);

        $existing = $this->voucherModel->findByCode($data['code']);
        if ($existing && (int)$existing['id'] !== $id) {
            set_flash('error', "Mã voucher '{$data['code']}' đã trùng với voucher khác!", 'danger');
            $this->redirect($backUrl);
        }

        $this->voucherModel->updateVoucher($id, $data);

        set_flash('success', 'Đã cập nhật mã giảm giá thành công!', 'success');
        $this->redirect(route_url('admin-vouchers'));
    }

    public function delete(): void
    {
        // Chỉ xóa qua form POST có token, không xóa bằng đường link GET (chống CSRF)
        $this->requirePostWithToken(route_url('admin-vouchers'));

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->voucherModel->deleteVoucher($id);
            set_flash('success', 'Đã xóa mã giảm giá!', 'info');
        }
        $this->redirect(route_url('admin-vouchers'));
    }

    private function requirePostWithToken(string $backUrl): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
            set_flash('error', 'Phiên làm việc đã hết hạn hoặc yêu cầu không hợp lệ, vui lòng thử lại!', 'danger');
            $this->redirect($backUrl);
        }
    }

    /**
     * Đọc và kiểm tra dữ liệu form voucher. Dữ liệu sai sẽ báo lỗi và quay lại form.
     */
    private function validatedInput(string $backUrl): array
    {
        $fail = function (string $message) use ($backUrl): void {
            set_flash('error', $message, 'danger');
            $this->redirect($backUrl);
        };

        $code = strtoupper(trim((string)($_POST['code'] ?? '')));
        $description = trim((string)($_POST['description'] ?? ''));
        $discountType = (string)($_POST['discount_type'] ?? '');
        $discountValue = (float)($_POST['discount_value'] ?? 0);
        $minOrderValue = (float)($_POST['min_order_value'] ?? 0);
        $maxDiscount = ($_POST['max_discount'] ?? '') !== '' ? (float)$_POST['max_discount'] : null;
        $usageLimit = ($_POST['usage_limit'] ?? '') !== '' ? (int)$_POST['usage_limit'] : null;
        $status = (string)($_POST['status'] ?? 'active');

        if (!preg_match('/\A[A-Z0-9_-]{3,50}\z/', $code)) {
            $fail('Mã voucher phải dài 3–50 ký tự, chỉ gồm chữ không dấu, số, "-" hoặc "_"!');
        }
        if (mb_strlen($description) > 255) {
            $fail('Mô tả tối đa 255 ký tự!');
        }
        if (!in_array($discountType, ['percent', 'fixed'], true)) {
            $fail('Loại giảm giá không hợp lệ!');
        }
        if ($discountValue <= 0) {
            $fail('Giá trị giảm phải lớn hơn 0!');
        }
        if ($discountType === 'percent' && $discountValue > 100) {
            $fail('Giảm theo phần trăm không được vượt quá 100%!');
        }
        if ($minOrderValue < 0 || ($maxDiscount !== null && $maxDiscount <= 0)) {
            $fail('Giá trị đơn tối thiểu và mức giảm tối đa không được âm!');
        }
        if ($usageLimit !== null && $usageLimit < 1) {
            $fail('Giới hạn lượt dùng phải từ 1 trở lên (để trống nếu không giới hạn)!');
        }
        if (!in_array($status, ['active', 'inactive'], true)) {
            $fail('Trạng thái không hợp lệ!');
        }

        $startsAt = $this->parseDate($_POST['starts_at'] ?? '');
        $endsAt = $this->parseDate($_POST['ends_at'] ?? '');
        if ($startsAt === false || $endsAt === false) {
            $fail('Ngày bắt đầu/kết thúc không hợp lệ!');
        }
        if ($startsAt && $endsAt && $endsAt <= $startsAt) {
            $fail('Ngày kết thúc phải sau ngày bắt đầu!');
        }

        return [
            'code'            => $code,
            'description'     => $description,
            'discount_type'   => $discountType,
            'discount_value'  => $discountValue,
            'min_order_value' => $minOrderValue,
            'max_discount'    => $maxDiscount,
            'usage_limit'     => $usageLimit,
            'starts_at'       => $startsAt,
            'ends_at'         => $endsAt,
            'status'          => $status,
        ];
    }

    /**
     * @return string|null|false  Chuỗi 'Y-m-d H:i:s', null nếu để trống, false nếu sai định dạng
     */
    private function parseDate(mixed $value): string|null|false
    {
        $value = trim((string)$value);
        if ($value === '') {
            return null;
        }
        foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'] as $format) {
            $date = \DateTime::createFromFormat('!' . $format, $value);
            if ($date && $date->format($format) === $value) {
                return $date->format('Y-m-d H:i:s');
            }
        }
        return false;
    }
}
