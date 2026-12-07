<?php
require_once 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Phải đăng nhập mới được đặt hàng
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Giỏ hàng trống thì quay lại giỏ
$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    header('Location: cart.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$error  = '';

// Điền sẵn họ tên, số điện thoại từ tài khoản
$stmt = $pdo->prepare('SELECT fullname, phone FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

$receiver = $user['fullname'] ?? '';
$phone    = $user['phone'] ?? '';
$address  = '';
$note     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $receiver = trim($_POST['receiver_name'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $address  = trim($_POST['address'] ?? '');
    $note     = trim($_POST['note'] ?? '');

    if ($receiver === '' || $phone === '' || $address === '') {
        $error = 'Vui lòng nhập đầy đủ họ tên, số điện thoại và địa chỉ.';
    } elseif (!preg_match('/^[0-9+\s\-]{8,15}$/', $phone)) {
        $error = 'Số điện thoại không hợp lệ.';
    } else {
        try {
            $pdo->beginTransaction();

            $total = 0;
            $lines = [];

            // Khóa từng dòng sản phẩm để kiểm tra tồn kho cho chắc chắn
            foreach ($cart as $productId => $qty) {
                $stmt = $pdo->prepare(
                    'SELECT id, name, price, stock FROM products WHERE id = ? FOR UPDATE'
                );
                $stmt->execute([(int)$productId]);
                $p = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$p) {
                    throw new Exception('Có sản phẩm trong giỏ không còn tồn tại.');
                }
                if ((int)$p['stock'] < $qty) {
                    throw new Exception(
                        'Sản phẩm "' . $p['name'] . '" không đủ số lượng trong kho.'
                    );
                }

                $total  += $p['price'] * $qty;
                $lines[] = ['product' => $p, 'qty' => (int)$qty];
            }

            // Tạo đơn hàng
            $stmt = $pdo->prepare(
                "INSERT INTO orders (user_id, receiver_name, phone, address, note, total, payment_method, status)
                 VALUES (?, ?, ?, ?, ?, ?, 'COD', 'pending')"
            );
            $stmt->execute([$userId, $receiver, $phone, $address, $note, $total]);
            $orderId = (int)$pdo->lastInsertId();

            // Lưu chi tiết đơn và trừ tồn kho
            $insertItem = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, price, quantity)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $updateStock = $pdo->prepare(
                'UPDATE products SET stock = stock - ? WHERE id = ?'
            );

            foreach ($lines as $line) {
                $p = $line['product'];
                $insertItem->execute([
                    $orderId, $p['id'], $p['name'], $p['price'], $line['qty']
                ]);
                $updateStock->execute([$line['qty'], $p['id']]);
            }

            $pdo->commit();

            // Đặt hàng xong thì làm trống giỏ
            $_SESSION['cart'] = [];

            header('Location: order-success.php?id=' . $orderId);
            exit;

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Có lỗi hệ thống khi đặt hàng, vui lòng thử lại.';
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
        }
    }
}

// Lấy thông tin sản phẩm trong giỏ để hiển thị tóm tắt đơn
$items = [];
$total = 0;

$ids = array_keys($cart);
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
$stmt->execute($ids);

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
    $p['qty']      = $cart[$p['id']];
    $p['subtotal'] = $p['price'] * $p['qty'];
    $total        += $p['subtotal'];
    $items[]       = $p;
}

require_once 'includes/header.php';
?>
    <main>
        <section class="product">
            <h2>Đặt hàng</h2>

            <?php if ($error !== ''): ?>
                <p style="color:red; margin:15px 0;">
                    <?php echo htmlspecialchars($error); ?>
                </p>
            <?php endif; ?>

            <div style="display:flex; gap:30px; flex-wrap:wrap; margin:20px 0;">

                <!-- Thông tin giao hàng -->
                <form method="post" style="flex:1; min-width:300px;">
                    <h3>Thông tin giao hàng</h3>

                    <p>
                        <label>Họ tên người nhận</label><br>
                        <input type="text" name="receiver_name" required
                               value="<?php echo htmlspecialchars($receiver); ?>"
                               style="width:100%; padding:10px;">
                    </p>
                    <p>
                        <label>Số điện thoại</label><br>
                        <input type="tel" name="phone" required
                               value="<?php echo htmlspecialchars($phone); ?>"
                               style="width:100%; padding:10px;">
                    </p>
                    <p>
                        <label>Địa chỉ giao hàng</label><br>
                        <input type="text" name="address" required
                               value="<?php echo htmlspecialchars($address); ?>"
                               style="width:100%; padding:10px;">
                    </p>
                    <p>
                        <label>Ghi chú (không bắt buộc)</label><br>
                        <textarea name="note" rows="3"
                                  style="width:100%; padding:10px;"><?php echo htmlspecialchars($note); ?></textarea>
                    </p>
                    <p>
                        <strong>Phương thức thanh toán:</strong>
                        Thanh toán khi nhận hàng (COD)
                    </p>

                    <button type="submit" class="btn">Xác nhận đặt hàng</button>
                    <a href="cart.php" class="btn btn-secondary">Quay lại giỏ hàng</a>
                </form>

                <!-- Tóm tắt đơn hàng -->
                <div style="flex:1; min-width:300px;">
                    <h3>Đơn hàng của bạn</h3>

                    <table style="width:100%; border-collapse:collapse; margin-top:10px;">
                        <?php foreach ($items as $item): ?>
                            <tr style="border-bottom:1px solid #eee;">
                                <td style="padding:8px;">
                                    <?php echo htmlspecialchars($item['name']); ?>
                                    × <?php echo (int)$item['qty']; ?>
                                </td>
                                <td style="padding:8px; text-align:right;">
                                    <?php echo number_format($item['subtotal'], 0, ',', '.'); ?>đ
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr>
                            <td style="padding:8px;"><strong>Tổng cộng</strong></td>
                            <td style="padding:8px; text-align:right;">
                                <strong><?php echo number_format($total, 0, ',', '.'); ?>đ</strong>
                            </td>
                        </tr>
                    </table>
                </div>

            </div>
        </section>
    </main>
<?php require_once 'includes/footer.php'; ?>
