<?php

namespace App\Models;

use App\Core\BaseModel;

class User extends BaseModel
{
    public function findByEmail(string $email): ?array
    {
        $sql = "SELECT u.*, r.name AS role_name
                FROM users u
                LEFT JOIN user_roles ur ON u.id = ur.user_id
                LEFT JOIN roles r ON ur.role_id = r.id
                WHERE u.email = :email";
        return $this->fetch($sql, ['email' => $email]);
    }

    public function findById(int $id): ?array
    {
        $sql = "SELECT u.*, r.name AS role_name
                FROM users u
                LEFT JOIN user_roles ur ON u.id = ur.user_id
                LEFT JOIN roles r ON ur.role_id = r.id
                WHERE u.id = :id";
        return $this->fetch($sql, ['id' => $id]);
    }

    public function register(string $fullName, string $email, string $phone, string $password): int
    {
        $hash = password_hash($password, PASSWORD_BCRYPT);

        $this->db->beginTransaction();
        try {
            $userId = $this->insert('users', [
                'full_name'     => $fullName,
                'email'         => $email,
                'phone'         => $phone,
                'password_hash' => $hash,
                'status'        => 'active'
            ]);

            if ($userId <= 0) {
                throw new \RuntimeException('Failed to create user record.');
            }

            $this->insert('user_roles', [
                'user_id' => $userId,
                'role_id' => 4
            ]);

            $this->db->commit();
            return $userId;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function checkLogin(string $email, string $password): ?array
    {
        $user = $this->findByEmail($email);
        if (!$user) {
            return null;
        }

        if ($user['status'] !== 'active') {
            return null;
        }

        if (password_verify($password, $user['password_hash'])) {
            return array_merge($user, self::sessionPayload($user));
        }

        return null;
    }

    public function countUsers(): int
    {
        return (int)$this->fetchColumn("SELECT COUNT(*) FROM users");
    }

    /**
     * Các vai trò được coi là quản trị viên (vào được trang Admin)
     */
    public static function isAdminRole(?string $roleName): bool
    {
        return in_array(strtolower((string)$roleName), ['admin', 'super admin'], true);
    }

    /**
     * Dữ liệu tài khoản lưu trong session sau khi đăng nhập
     */
    public static function sessionPayload(array $user): array
    {
        $isAdmin = self::isAdminRole($user['role_name'] ?? null);

        return [
            'id'        => (int)$user['id'],
            'full_name' => $user['full_name'],
            'email'     => $user['email'],
            'role'      => $isAdmin ? 'admin' : 'customer',
            'role_name' => $user['role_name'] ?? 'Customer',
            'is_admin'  => $isAdmin,
        ];
    }

    // ====================== QUẢN LÝ TÀI KHOẢN (ADMIN) ======================

    public function getRoles(): array
    {
        return $this->fetchAll("SELECT id, name, description FROM roles ORDER BY id");
    }

    public function findRole(int $roleId): ?array
    {
        return $this->fetch("SELECT id, name FROM roles WHERE id = :id", ['id' => $roleId]);
    }

    /**
     * Danh sách tài khoản kèm vai trò, số đơn hàng và tổng chi tiêu
     */
    public function getAllForAdmin(string $keyword = '', ?int $roleId = null, string $status = ''): array
    {
        $where = [];
        $params = [];

        if ($keyword !== '') {
            $where[] = "(u.full_name LIKE :kw1 OR u.email LIKE :kw2 OR u.phone LIKE :kw3)";
            $params['kw1'] = $params['kw2'] = $params['kw3'] = '%' . $keyword . '%';
        }
        if ($roleId) {
            $where[] = "ur.role_id = :role_id";
            $params['role_id'] = $roleId;
        }
        if (in_array($status, ['active', 'blocked'], true)) {
            $where[] = "u.status = :status";
            $params['status'] = $status;
        }

        $sql = "SELECT u.id, u.full_name, u.email, u.phone, u.status, u.created_at,
                       r.id AS role_id, r.name AS role_name,
                       COALESCE(o.order_count, 0) AS order_count,
                       COALESCE(o.total_spent, 0) AS total_spent
                FROM users u
                LEFT JOIN user_roles ur ON ur.user_id = u.id
                LEFT JOIN roles r ON r.id = ur.role_id
                LEFT JOIN (
                    SELECT user_id,
                           COUNT(*) AS order_count,
                           SUM(CASE WHEN order_status NOT IN ('cancelled', 'returned') THEN total_amount ELSE 0 END) AS total_spent
                    FROM orders
                    WHERE user_id IS NOT NULL
                    GROUP BY user_id
                ) o ON o.user_id = u.id"
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . " ORDER BY u.created_at DESC, u.id DESC";

        return $this->fetchAll($sql, $params);
    }

    public function getAccountStats(): array
    {
        $row = $this->fetch(
            "SELECT COUNT(*) AS total,
                    SUM(u.status = 'blocked') AS blocked,
                    SUM(LOWER(r.name) IN ('admin', 'super admin')) AS admins,
                    SUM(r.name IS NULL OR LOWER(r.name) = 'customer') AS customers
             FROM users u
             LEFT JOIN user_roles ur ON ur.user_id = u.id
             LEFT JOIN roles r ON r.id = ur.role_id"
        ) ?? [];

        return [
            'total'     => (int)($row['total'] ?? 0),
            'blocked'   => (int)($row['blocked'] ?? 0),
            'admins'    => (int)($row['admins'] ?? 0),
            'customers' => (int)($row['customers'] ?? 0),
        ];
    }

    public function setStatus(int $userId, string $status): bool
    {
        if (!in_array($status, ['active', 'blocked'], true)) {
            return false;
        }
        return $this->update('users', ['status' => $status], 'id = :id', ['id' => $userId]);
    }

    /**
     * Mỗi tài khoản giữ đúng một vai trò
     */
    public function setRole(int $userId, int $roleId): void
    {
        $this->db->beginTransaction();
        try {
            $this->query("DELETE FROM user_roles WHERE user_id = :user_id", ['user_id' => $userId]);
            $this->insert('user_roles', ['user_id' => $userId, 'role_id' => $roleId]);
            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    // ====================== TÀI KHOẢN CỦA TÔI (KHÁCH HÀNG) ======================

    public function updateProfile(int $userId, string $fullName, string $phone): bool
    {
        return $this->update('users', [
            'full_name' => $fullName,
            'phone'     => $phone !== '' ? $phone : null,
        ], 'id = :id', ['id' => $userId]);
    }

    public function verifyPassword(int $userId, string $password): bool
    {
        $hash = $this->fetchColumn("SELECT password_hash FROM users WHERE id = :id", ['id' => $userId]);
        return is_string($hash) && password_verify($password, $hash);
    }

    public function updatePassword(int $userId, string $newPassword): bool
    {
        return $this->update('users', [
            'password_hash' => password_hash($newPassword, PASSWORD_BCRYPT),
        ], 'id = :id', ['id' => $userId]);
    }

    public function getOrderSummary(int $userId): array
    {
        $row = $this->fetch(
            "SELECT COUNT(*) AS order_count,
                    SUM(order_status IN ('pending', 'confirmed', 'processing', 'shipping')) AS active_orders,
                    COALESCE(SUM(CASE WHEN order_status NOT IN ('cancelled', 'returned') THEN total_amount ELSE 0 END), 0) AS total_spent
             FROM orders WHERE user_id = :id",
            ['id' => $userId]
        ) ?? [];

        return [
            'order_count'   => (int)($row['order_count'] ?? 0),
            'active_orders' => (int)($row['active_orders'] ?? 0),
            'total_spent'   => (float)($row['total_spent'] ?? 0),
        ];
    }
}
