<?php

namespace App\Core;

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Gửi email đơn hàng bằng PHPMailer (SMTP).
 *
 * - Cấu hình trong config/mail.php (+ config/mail.local.php cho mật khẩu).
 * - Chưa cấu hình SMTP: email được lưu thành file .html trong storage/mails/ để xem thử.
 */
class OrderMailer
{
    private static ?array $config = null;

    // ============================ GỬI EMAIL ============================

    public static function send(string $to, string $subject, string $html): bool
    {
        $to = trim($to);
        if ($to === '' || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        $config = self::config();
        $smtpReady = $config['username'] !== '' && $config['password'] !== '';

        if (!$smtpReady || !self::loadPhpMailer()) {
            // Chế độ xem thử: không gửi, chỉ lưu bản sao để mở bằng trình duyệt
            return self::saveCopy($to, $subject, $html, 'preview');
        }

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = (string)$config['host'];
            $mail->Port = (int)$config['port'];
            $mail->SMTPAuth = true;
            $mail->Username = (string)$config['username'];
            $mail->Password = (string)$config['password'];
            $mail->SMTPSecure = $config['encryption'] === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Timeout = (int)$config['timeout'];
            $mail->CharSet = PHPMailer::CHARSET_UTF8;

            $mail->setFrom((string)$config['from_email'], (string)$config['from_name']);
            $mail->addAddress($to);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = self::toPlainText($html);

            $mail->send();
            return true;
        } catch (MailException $exception) {
            error_log('OrderMailer: gửi email tới ' . $to . ' thất bại: ' . $mail->ErrorInfo);
            if ($config['save_copy']) {
                self::saveCopy($to, $subject, $html, 'failed');
            }
            return false;
        }
    }

    /**
     * Email HÓA ĐƠN đầy đủ gửi cho khách ngay sau khi đặt hàng
     */
    public static function sendInvoice(array $order): bool
    {
        $email = trim((string)($order['user_email'] ?? ''));
        $subject = 'Hóa đơn đơn hàng #' . ($order['order_code'] ?? '') . ' - Apple Meo Meo';

        return self::send($email, $subject, self::invoiceHtml(
            (string)($order['recipient_name'] ?? 'Khách hàng'),
            $order,
            'Cảm ơn bạn đã mua sắm tại Apple Meo Meo! Đơn hàng của bạn đã được ghi nhận và đang chờ xác nhận. Dưới đây là hóa đơn chi tiết.'
        ));
    }

    /**
     * Báo đơn hàng mới (kèm hóa đơn) cho toàn bộ quản trị viên
     */
    public static function sendInvoiceToAdmins(array $order): void
    {
        foreach (self::adminEmails() as $email) {
            self::send($email, 'Đơn hàng mới #' . ($order['order_code'] ?? ''), self::invoiceHtml(
                'Quản trị viên',
                $order,
                'Có đơn hàng mới vừa được khách hàng đặt. Vui lòng kiểm tra và xác nhận đơn.'
            ));
        }
    }

    public static function sendToUser(array $order, string $subject, string $message, ?string $reason = null): bool
    {
        $email = trim((string)($order['user_email'] ?? ''));

        return self::send($email, $subject, self::wrap(
            htmlspecialchars($order['recipient_name'] ?? 'Khách hàng', ENT_QUOTES, 'UTF-8'),
            $order,
            $message,
            self::reasonHtml($reason)
        ));
    }

    public static function sendToAdmins(array $order, string $subject, string $message, ?string $reason = null): void
    {
        foreach (self::adminEmails() as $email) {
            self::send($email, $subject, self::wrap('Quản trị viên', $order, $message, self::reasonHtml($reason)));
        }
    }

    // ============================ MẪU EMAIL ============================

    /**
     * Mẫu hóa đơn: thông tin người nhận, danh sách sản phẩm, tạm tính, giảm giá, phí ship, tổng tiền
     */
    public static function invoiceHtml(string $greetingName, array $order, string $intro): string
    {
        $e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
        $money = static fn($value): string => $e(format_price($value));

        $createdAt = !empty($order['created_at']) ? date('H:i d/m/Y', strtotime((string)$order['created_at'])) : date('H:i d/m/Y');
        $shippingFee = (float)($order['shipping_fee'] ?? 0);
        $discount = (float)($order['discount_amount'] ?? 0);

        $rows = '';
        $index = 1;
        foreach ($order['items'] ?? [] as $item) {
            $variant = array_filter([
                !empty($item['size']) ? 'Size ' . $item['size'] : '',
                $item['color'] ?? '',
            ]);
            $rows .= '<tr>'
                . '<td style="padding:10px 8px;border-bottom:1px solid #eee;color:#888;vertical-align:top">' . $index++ . '</td>'
                . '<td style="padding:10px 8px;border-bottom:1px solid #eee">'
                .   '<div style="font-weight:bold;color:#1e293b">' . $e($item['product_name'] ?? '') . '</div>'
                .   '<div style="font-size:12px;color:#64748b">' . $e(implode(' · ', $variant))
                .   (!empty($item['sku']) ? ' · SKU: ' . $e($item['sku']) : '') . '</div>'
                . '</td>'
                . '<td style="padding:10px 8px;border-bottom:1px solid #eee;text-align:center">' . (int)($item['quantity'] ?? 0) . '</td>'
                . '<td style="padding:10px 8px;border-bottom:1px solid #eee;text-align:right;white-space:nowrap">' . $money($item['unit_price'] ?? 0) . '</td>'
                . '<td style="padding:10px 8px;border-bottom:1px solid #eee;text-align:right;white-space:nowrap;font-weight:bold">' . $money($item['line_total'] ?? 0) . '</td>'
                . '</tr>';
        }

        $totalRow = static fn(string $label, string $value, string $style = ''): string =>
            '<tr><td style="padding:5px 8px;color:#64748b;' . $style . '">' . $label . '</td>'
            . '<td style="padding:5px 8px;text-align:right;white-space:nowrap;' . $style . '">' . $value . '</td></tr>';

        $totals = $totalRow('Tạm tính', $money($order['subtotal'] ?? 0));
        if ($discount > 0) {
            $voucher = !empty($order['voucher_code']) ? ' (' . $e($order['voucher_code']) . ')' : '';
            $totals .= $totalRow('Giảm giá' . $voucher, '- ' . $money($discount), 'color:#16a34a');
        }
        $totals .= $totalRow('Phí vận chuyển', $shippingFee > 0 ? $money($shippingFee) : 'Miễn phí');
        $totals .= $totalRow('TỔNG THANH TOÁN', $money($order['total_amount'] ?? 0), 'font-size:17px;font-weight:bold;color:#ff4757;border-top:2px solid #1e293b;padding-top:10px');

        $note = trim((string)($order['note'] ?? ''));
        $orderUrl = route_url('order-detail', ['id' => (int)($order['id'] ?? 0)]);

        return '<div style="background:#f1f5f9;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;color:#1e293b">'
            . '<div style="max-width:640px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0">'
            // Tiêu đề
            . '<div style="background:#1e293b;color:#fff;padding:20px 24px">'
            .   '<div style="font-size:20px;font-weight:bold">Apple Meo Meo Shoes Store</div>'
            .   '<div style="font-size:13px;color:#cbd5e1;margin-top:4px">HÓA ĐƠN BÁN HÀNG</div>'
            . '</div>'
            . '<div style="padding:24px">'
            .   '<p style="margin:0 0 6px">Xin chào <strong>' . $e($greetingName) . '</strong>,</p>'
            .   '<p style="margin:0 0 20px;color:#475569">' . $e($intro) . '</p>'
            // Thông tin đơn
            .   '<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;margin-bottom:20px">'
            .     '<tr>'
            .       '<td style="vertical-align:top;padding:12px;background:#f8fafc;border-radius:8px;width:50%">'
            .         '<div style="font-size:12px;color:#64748b;text-transform:uppercase;font-weight:bold;margin-bottom:6px">Đơn hàng</div>'
            .         '<div><strong style="color:#ff4757">#' . $e($order['order_code'] ?? '') . '</strong></div>'
            .         '<div style="color:#475569">Ngày đặt: ' . $e($createdAt) . '</div>'
            .         '<div style="color:#475569">Thanh toán: ' . $e(payment_method_label((string)($order['payment_method'] ?? ''))) . '</div>'
            .         '<div style="color:#475569">Trạng thái TT: ' . $e(payment_status_label($order['payment_status'] ?? null)) . '</div>'
            .       '</td>'
            .       '<td style="width:12px"></td>'
            .       '<td style="vertical-align:top;padding:12px;background:#f8fafc;border-radius:8px;width:50%">'
            .         '<div style="font-size:12px;color:#64748b;text-transform:uppercase;font-weight:bold;margin-bottom:6px">Giao đến</div>'
            .         '<div><strong>' . $e($order['recipient_name'] ?? '') . '</strong></div>'
            .         '<div style="color:#475569">' . $e($order['recipient_phone'] ?? '') . '</div>'
            .         '<div style="color:#475569">' . $e($order['shipping_address'] ?? '') . '</div>'
            .       '</td>'
            .     '</tr>'
            .   '</table>'
            // Danh sách sản phẩm
            .   '<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px">'
            .     '<thead><tr style="background:#f1f5f9;font-size:12px;color:#64748b;text-transform:uppercase">'
            .       '<th style="padding:8px;text-align:left">#</th>'
            .       '<th style="padding:8px;text-align:left">Sản phẩm</th>'
            .       '<th style="padding:8px;text-align:center">SL</th>'
            .       '<th style="padding:8px;text-align:right">Đơn giá</th>'
            .       '<th style="padding:8px;text-align:right">Thành tiền</th>'
            .     '</tr></thead>'
            .     '<tbody>' . $rows . '</tbody>'
            .   '</table>'
            // Tổng tiền
            .   '<table cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;margin:16px 0 0 auto;min-width:280px">'
            .     $totals
            .   '</table>'
            .   ($note !== '' ? '<p style="margin:20px 0 0;padding:12px;background:#fffbeb;border-radius:8px;font-size:13px"><strong>Ghi chú:</strong> ' . nl2br($e($note)) . '</p>' : '')
            .   '<div style="text-align:center;margin:28px 0 8px">'
            .     '<a href="' . $e($orderUrl) . '" style="display:inline-block;background:#ff4757;color:#fff;text-decoration:none;font-weight:bold;padding:12px 28px;border-radius:999px">Xem chi tiết đơn hàng</a>'
            .   '</div>'
            . '</div>'
            . '<div style="background:#f8fafc;padding:14px 24px;font-size:12px;color:#94a3b8;text-align:center">'
            .   'Email này được gửi tự động từ Apple Meo Meo Shoes Store. Vui lòng không trả lời email này.'
            . '</div>'
            . '</div></div>';
    }

    private static function wrap(string $name, array $order, string $message, string $extra): string
    {
        $code = htmlspecialchars((string)($order['order_code'] ?? ''), ENT_QUOTES, 'UTF-8');
        $status = htmlspecialchars(order_status_label((string)($order['order_status'] ?? 'pending')), ENT_QUOTES, 'UTF-8');

        return '<div style="font-family:Arial,sans-serif;color:#222">'
            . '<h2>Xin chào ' . $name . '</h2>'
            . '<p>' . $message . '</p>'
            . '<p><strong>Mã đơn hàng:</strong> ' . $code . '</p>'
            . '<p><strong>Trạng thái:</strong> ' . $status . '</p>'
            . $extra
            . '<hr><p><small>Apple Meo Meo Shoes Store</small></p>'
            . '</div>';
    }

    private static function reasonHtml(?string $reason): string
    {
        return $reason !== null && trim($reason) !== ''
            ? '<p><strong>Lý do:</strong> ' . nl2br(htmlspecialchars(trim($reason), ENT_QUOTES, 'UTF-8')) . '</p>'
            : '';
    }

    // ============================ TIỆN ÍCH ============================

    private static function config(): array
    {
        if (self::$config === null) {
            self::$config = require dirname(__DIR__, 2) . '/config/mail.php';
        }
        return self::$config;
    }

    private static function loadPhpMailer(): bool
    {
        if (class_exists(PHPMailer::class)) {
            return true;
        }
        $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
        if (is_file($autoload)) {
            require_once $autoload;
        }
        if (!class_exists(PHPMailer::class)) {
            error_log('OrderMailer: chưa cài PHPMailer, hãy chạy "composer install".');
            return false;
        }
        return true;
    }

    private static function adminEmails(): array
    {
        return Database::getConnection()->query(
            "SELECT DISTINCT u.email
             FROM users u
             JOIN user_roles ur ON ur.user_id = u.id
             JOIN roles r ON r.id = ur.role_id
             WHERE r.name IN ('Admin', 'Super Admin') AND u.status = 'active'"
        )->fetchAll(\PDO::FETCH_COLUMN);
    }

    /**
     * Lưu email thành file .html trong storage/mails/ (chế độ xem thử hoặc khi gửi lỗi)
     */
    private static function saveCopy(string $to, string $subject, string $html, string $reason): bool
    {
        $dir = dirname(__DIR__, 2) . '/storage/mails';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return false;
        }

        $slug = trim((string)preg_replace('/[^a-z0-9]+/i', '-', $to), '-');
        $file = sprintf('%s/%s-%s-%s.html', $dir, date('Ymd-His'), $slug, bin2hex(random_bytes(3)));
        $meta = sprintf(
            "<!--\nTo: %s\nSubject: %s\nMode: %s\nDate: %s\n-->\n",
            str_replace('--', '', $to),
            str_replace('--', '', $subject),
            $reason,
            date('Y-m-d H:i:s')
        );
        $page = '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><title>'
            . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . '</title></head><body style="margin:0">'
            . $html . '</body></html>';

        return @file_put_contents($file, $meta . $page) !== false;
    }

    private static function toPlainText(string $html): string
    {
        $text = preg_replace(['/<(br|\/p|\/tr|\/div|\/h\d)>/i', '/<\/t[dh]>/i'], ["\n", "\t"], $html);
        $text = html_entity_decode(strip_tags((string)$text), ENT_QUOTES, 'UTF-8');
        return trim((string)preg_replace("/\n{3,}/", "\n\n", (string)$text));
    }
}
