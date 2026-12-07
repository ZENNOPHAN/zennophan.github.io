<?php
require_once 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Chỉ xem được đơn hàng của chính mình
$order = false;
if ($orderId) {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
    $stmt->execute([$orderId, (int)$_SESSION['user_id']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$order) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$stmt->execute([$orderId]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>
    <main>
        <section class="product">
            <div style="text-align:center; margin:30px 0;">
                <h2>Đặt hàng thành công!</h2>
                <p>
                    Cảm ơn bạn đã mua hàng. Mã đơn hàng của bạn là
                    <strong>#DH<?php echo str_pad($order['id'], 4, '0', STR_PAD_LEFT); ?></strong>.
                </p>
            </div>

            <div style="max-width:700px; margin:0 auto;">
                <h3>Thông tin giao hàng</h3>
                <p>Người nhận: <?php echo htmlspecialchars($order['receiver_name']); ?></p>
                <p>Số điện thoại: <?php echo htmlspecialchars($order['phone']); ?></p>
                <p>Địa chỉ: <?php echo htmlspecialchars($order['address']); ?></p>
                <?php if (!empty($order['note'])): ?>
                    <p>Ghi chú: <?php echo htmlspecialchars($order['note']); ?></p>
                <?php endif; ?>
                <p>Thanh toán: Thanh toán khi nhận hàng (COD)</p>

                <h3 style="margin-top:20px;">Sản phẩm đã đặt</h3>
                <table style="width:100%; border-collapse:collapse; margin-top:10px;">
                    <?php foreach ($items as $item): ?>
                        <tr style="border-bottom:1px solid #eee;">
                            <td style="padding:8px;">
                                <?php echo htmlspecialchars($item['product_name']); ?>
                                × <?php echo (int)$item['quantity']; ?>
                            </td>
                            <td style="padding:8px; text-align:right;">
                                <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?>đ
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td style="padding:8px;"><strong>Tổng cộng</strong></td>
                        <td style="padding:8px; text-align:right;">
                            <strong><?php echo number_format($order['total'], 0, ',', '.'); ?>đ</strong>
                        </td>
                    </tr>
                </table>

                <p style="text-align:center; margin:30px 0;">
                    <a href="index.php#products" class="btn">Tiếp tục mua sắm</a>
                </p>
            </div>
        </section>
    </main>
<?php require_once 'includes/footer.php'; ?>
