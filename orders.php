<?php
require_once 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Phải đăng nhập mới xem được đơn hàng
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

$statusLabels = [
    'pending'   => 'Chờ xử lý',
    'shipping'  => 'Đang giao',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy',
];
$statusColors = [
    'pending'   => 'background:#fef3c7; color:#92400e;',
    'shipping'  => 'background:#dbeafe; color:#1e40af;',
    'completed' => 'background:#dcfce7; color:#166534;',
    'cancelled' => 'background:#fee2e2; color:#991b1b;',
];

// Chỉ lấy đơn hàng của chính người đăng nhập
$stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
$stmt->execute([$userId]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy sản phẩm của tất cả đơn bằng một câu truy vấn rồi gom theo đơn
$itemsByOrder = [];
if (!empty($orders)) {
    $ids = array_column($orders, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id IN ($placeholders)");
    $stmt->execute($ids);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
        $itemsByOrder[$item['order_id']][] = $item;
    }
}

require_once 'includes/header.php';
?>
    <main>
        <section class="product">
            <h2>Đơn hàng của tôi</h2>

            <?php if (!empty($orders)): ?>

                <div style="max-width:800px; margin:20px auto;">
                    <?php foreach ($orders as $o): ?>
                        <?php $st = $o['status']; ?>
                        <div style="border:1px solid #e5e7eb; border-radius:10px; padding:16px; margin-bottom:20px;">

                            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                                <div>
                                    <strong>#DH<?php echo str_pad($o['id'], 4, '0', STR_PAD_LEFT); ?></strong>
                                    <br>
                                    <small>
                                        Đặt lúc <?php echo date('d/m/Y H:i', strtotime($o['created_at'])); ?>
                                    </small>
                                </div>
                                <span style="padding:4px 12px; border-radius:12px; font-size:0.9em;
                                             <?php echo $statusColors[$st] ?? ''; ?>">
                                    <?php echo htmlspecialchars($statusLabels[$st] ?? $st); ?>
                                </span>
                            </div>

                            <table style="width:100%; border-collapse:collapse; margin-top:12px;">
                                <?php foreach ($itemsByOrder[$o['id']] ?? [] as $item): ?>
                                    <tr style="border-top:1px solid #f0f0f0;">
                                        <td style="padding:8px;">
                                            <?php echo htmlspecialchars($item['product_name']); ?>
                                            × <?php echo (int)$item['quantity']; ?>
                                        </td>
                                        <td style="padding:8px; text-align:right;">
                                            <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?>đ
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr style="border-top:2px solid #ddd;">
                                    <td style="padding:8px;"><strong>Tổng cộng</strong></td>
                                    <td style="padding:8px; text-align:right;">
                                        <strong><?php echo number_format($o['total'], 0, ',', '.'); ?>đ</strong>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin-top:10px; font-size:0.9em; color:#555;">
                                Giao đến: <?php echo htmlspecialchars($o['receiver_name']); ?>,
                                <?php echo htmlspecialchars($o['phone']); ?>,
                                <?php echo htmlspecialchars($o['address']); ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                </div>

            <?php else: ?>

                <p style="text-align:center; margin:40px 0;">
                    Bạn chưa có đơn hàng nào.
                </p>
                <p style="text-align:center;">
                    <a href="index.php#products" class="btn">Mua sắm ngay</a>
                </p>

            <?php endif; ?>
        </section>
    </main>
<?php require_once 'includes/footer.php'; ?>
