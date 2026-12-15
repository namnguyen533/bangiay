<?php

namespace App\Core;

use RuntimeException;

/**
 * Tải lên mô hình 3D sản phẩm (định dạng glTF nhị phân .glb) để khách xem xoay 360°
 */
class ProductModelUploader
{
    private const MAX_MODEL_SIZE = 31457280; // 30 MB
    private const DIRECTORY = 'uploads/products/models/';

    public static function store(array $file): ?string
    {
        $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Không tải được mô hình 3D. File .glb không được vượt quá 30 MB.');
        }

        $temporaryPath = $file['tmp_name'] ?? '';
        $size = (int)($file['size'] ?? 0);
        if ($size <= 20 || $size > self::MAX_MODEL_SIZE || !is_uploaded_file($temporaryPath)) {
            throw new RuntimeException('Mô hình 3D không hợp lệ hoặc vượt quá 30 MB.');
        }

        $extension = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        if ($extension !== 'glb' || !self::isGlb($temporaryPath, $size)) {
            throw new RuntimeException('Chỉ chấp nhận mô hình 3D định dạng .glb (glTF 2.0) hợp lệ.');
        }

        $directory = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, rtrim(self::DIRECTORY, '/'));
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Không thể tạo thư mục lưu mô hình 3D.');
        }

        $filename = bin2hex(random_bytes(16)) . '.glb';
        if (!move_uploaded_file($temporaryPath, $directory . DIRECTORY_SEPARATOR . $filename)) {
            throw new RuntimeException('Không thể lưu mô hình 3D.');
        }

        return self::DIRECTORY . $filename;
    }

    public static function delete(?string $relativePath): void
    {
        if ($relativePath === null || strpos($relativePath, self::DIRECTORY) !== 0
            || basename($relativePath) !== substr($relativePath, strlen(self::DIRECTORY))) {
            return;
        }

        $file = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        if (is_file($file)) {
            unlink($file);
        }
    }

    /**
     * Kiểm tra phần đầu file theo chuẩn GLB: 4 byte "glTF", phiên bản 2, độ dài khớp kích thước file
     */
    private static function isGlb(string $path, int $size): bool
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return false;
        }
        $header = fread($handle, 12);
        fclose($handle);

        if ($header === false || strlen($header) !== 12) {
            return false;
        }

        $data = unpack('a4magic/Vversion/Vlength', $header);
        return $data['magic'] === 'glTF' && (int)$data['version'] === 2 && (int)$data['length'] === $size;
    }
}
