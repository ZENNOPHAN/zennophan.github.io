<?php
require_once 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = []; // dạng [id_sản_phẩm => số_lượng]
}

// Hàm lấy tồn kho của một sản phẩm (trả về null nếu không tồn tại)
function getStock(PDO $pdo, int $id)
{
    $stmt = $pdo->prepare('SELECT stock FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $stock = $stmt->fetchColumn();
    return $stock === false ? null : (int)$stock;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Thêm vào giỏ (từ trang chi tiết sản phẩm)
    if (isset($_POST['add'])) {
        $id  = (int)($_POST['id'] ?? 0);
        $qty = max(1, (int)($_POST['quantity'] ?? 1));
        $stock = getStock($pdo, $id);

        if ($stock !== null && $stock > 0) {
            $current = $_SESSION['cart'][$id] ?? 0;
            // Không cho vượt quá tồn kho
            $_SESSION['cart'][$id] = min($current + $qty, $stock);
        }
    }

    // 2. Cập nhật số lượng
    if (isset($_POST['update'])) {
        foreach (($_POST['qty'] ?? []) as $id => $qty) {
            $id  = (int)$id;
            $qty = (int)$qty;
            $stock = getStock($pdo, $id);

            if ($stock === null || $qty <= 0) {
                unset($_SESSION['cart'][$id]);
            } else {
                $_SESSION['cart'][$id] = min($qty, $stock);
            }
        }
    }

    // 3. Xóa một sản phẩm khỏi giỏ
    if (isset($_POST['remove_id'])) {
        unset($_SESSION['cart'][(int)$_POST['remove_id']]);
    }

    // Chuyển hướng để tránh gửi lại form khi tải lại trang
    header('Location: cart.php');
    exit;
}

// Lấy thông tin sản phẩm trong giỏ từ database (giá luôn lấy từ DB, không tin session)
$items = [];
$total = 0;

if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
        $qty = $_SESSION['cart'][$p['id']];
        $p['qty'] = $qty;
        $p['subtotal'] = $p['price'] * $qty;
        $total += $p['subtotal'];
        $items[] = $p;
    }
}

require_once 'includes/header.php';
?>
    <main>
        <section class="product">
            <h2>Giỏ hàng của bạn</h2>

            <?php if (!empty($items)): ?>

                <form method="post">
                    <table style="width:100%; border-collapse:collapse; margin:20px 0;">
                        <thead>
                            <tr style="text-align:left; border-bottom:2px solid #ddd;">
                                <th style="padding:10px;">Sản phẩm</th>
                                <th style="padding:10px;">Đơn giá</th>
                                <th style="padding:10px;">Số lượng</th>
                                <th style="padding:10px;">Thành tiền</th>
                                <th style="padding:10px;"></th>
                            </tr>
                        </thead>
                        <tbody >
                            <?php foreach ($items as $item): ?>
                                <tr style="border-bottom:1px solid #eee;">
                                    <td style="padding:20px;">
                                        <div style="display:flex; align-items:center; gap:12px;">
                                            <?php if (!empty($item['image'])): ?>
                                                <img src="assets/images/products/<?php echo htmlspecialchars($item['image']); ?>"
                                                     alt="<?php echo htmlspecialchars($item['name']); ?>"
                                                     style="width:70px; height:70px; object-fit:cover; border-radius:8px;">
                                            <?php endif; ?>
                                            <a style="text-decoration: none; color: inherit; href="product-detail.php?id=<?php echo (int)$item['id']; ?>"  >
                                                <?php echo htmlspecialchars($item['name']); ?>
                                            </a>
                                        </div>
                                    </td>
                                    <td style="padding:10px;">
                                        <!-- Đơn giá -->
                                        <?php echo number_format($item['price'], 0, ',', '.'); ?>đ
                                    </td>
                                    <td style="padding:10px;">
                                        <input type="number"
                                               name="qty[<?php echo (int)$item['id']; ?>]"
                                               value="<?php echo (int)$item['qty']; ?>"
                                               min="0"
                                               max="<?php echo (int)$item['stock']; ?>"
                                               style="width:70px; padding:6px;">
                                    </td>
                                    <td style="padding:10px;">
                                        <!-- Thành tiền -->
                                        <?php echo number_format($item['subtotal'], 0, ',', '.'); ?>đ
                                    </td>
                                    <td style="padding:10px;">
                                        <button type="submit" name="remove_id"
                                                value="<?php echo (int)$item['id']; ?>"
                                                onclick="return confirm('Xóa sản phẩm này khỏi giỏ hàng?');">
                                            Xóa
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                        <button type="submit" name="update" class="btn btn-secondary">
                            Cập nhật giỏ hàng
                        </button>

                        <div style="text-align:right;">
                            <p style="font-size:1.2em; margin:0 0 10px;">
                                Tổng cộng:
                                <strong><?php echo number_format($total, 0, ',', '.'); ?>đ</strong>
                            </p>
                            <a href="checkout.php" class="btn">Thanh toán</a>
                        </div>
                    </div>
                </form>

            <?php else: ?>

                <p style="text-align:center; margin:40px 0;">
                    Giỏ hàng đang trống.
                </p>
                <p style="text-align:center;">
                    <a href="index.php#products" class="btn">Tiếp tục mua sắm</a>
                </p>

            <?php endif; ?>
        </section>
    </main>
<?php require_once 'includes/footer.php'; ?>
