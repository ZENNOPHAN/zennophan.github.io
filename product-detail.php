<?php

require_once 'config/database.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$product = false;
if ($id && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Không có sản phẩm: báo lỗi 404 rồi dừng
if (!$product) {
    http_response_code(404);
    require_once 'includes/header.php';
?>
    <section class="product-not-found">
        <h2>Không tìm thấy sản phẩm</h2>
        <p>Sản phẩm bạn đang tìm kiếm không tồn tại.</p>
        <a href="index.php" class="btn-primary-shop">Quay lại trang chủ</a>
    </section>
<?php
    require_once 'includes/footer.php';
    exit;
}

$stock = (int)($product['stock'] ?? 0);
$productCode = 'SP' . str_pad($product['id'], 4, '0', STR_PAD_LEFT);

require_once 'includes/header.php';
?>

<div class="products-page">
    <div class="products-breadcrumb">
        <!-- <a href="index.php">Trang chủ</a>
        <span>/</span>
        <a href="index.php#products">Sản phẩm</a>
        <span>/</span> -->
        <strong style="padding-left: 20px;">
            <?php echo htmlspecialchars($product['name']); ?>
        </strong>
    </div>
</div> 

<section class="product-detail-box">

    <div class="product-gallery">
        <div class="product-image-box">
            <?php if (!empty($product['image'])): ?>
                <img src="assets/images/products/<?php echo htmlspecialchars($product['image']); ?>"
                     alt="<?php echo htmlspecialchars($product['name']); ?>">
            <?php else: ?>
                <div class="no-product-image">Chưa có ảnh sản phẩm</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="product-info-detail">

        <div class="product-code">
            Mã sản phẩm
            <strong><?php echo $productCode; ?></strong>
        </div>

        <h1 class="product-title">
            <?php echo htmlspecialchars($product['name']); ?>
        </h1>

        <div class="product-stock-row">
            <?php if ($stock > 0): ?>
                <span class="stock-badge available">Còn hàng</span>
                <span class="stock-text">
                    Còn <strong><?php echo $stock; ?></strong> sản phẩm
                </span>
            <?php else: ?>
                <span class="stock-badge available">Hết hàng</span>
            <?php endif; ?>
        </div>

        <div class="product-price-detail">
            <?php echo number_format($product['price'], 0, ',', '.'); ?>
            <span>đ</span>
        </div>

        <div class="product-line"></div>

        <div class="product-short-description">
            <?php if (!empty($product['description'])): ?>
                <?php echo nl2br(htmlspecialchars($product['description'])); ?>
            <?php else: ?>
                Sản phẩm chưa có mô tả.
            <?php endif; ?>
        </div>

        <!-- KHU VỰC MUA HÀNG -->
        <?php if ($stock > 0): ?>

            <form method="post" action="cart.php" class="product-buy-area">
                <input type="hidden" name="id" value="<?php echo (int)$product['id']; ?>">

                <div class="quantity-wrapper">
                    <label for="quantity">Số lượng</label>
                    <div class="quantity-box">
                        <button type="button" id="btn-minus">-</button>
                        <input
                            type="number"
                            id="quantity"
                            name="quantity"
                            value="1"
                            min="1"
                            max="<?php echo $stock; ?>"
                        >
                        <button type="button" id="btn-plus">+</button>
                    </div>
                </div>

                <button type="submit" name="add" class="add-to-cart-btn">
                    Thêm vào giỏ hàng
                </button>
            </form>

        <?php else: ?>

            <button type="button" class="out-of-stock-btn" disabled>
                Sản phẩm hiện đang hết hàng
            </button>

        <?php endif; ?>

        <!-- BENEFITS -->
        <div class="product-services">

            <div class="service-item">
                <div class="service-icon">01</div>
                <div>
                    <strong>Sản phẩm chính hãng</strong>
                    <span>Cam kết chất lượng sản phẩm</span>
                </div>
            </div>

            <div class="service-item">
                <div class="service-icon">02</div>
                <div>
                    <strong>Đổi trả dễ dàng</strong>
                    <span>Hỗ trợ đổi trả sản phẩm</span>
                </div>
            </div>

            <div class="service-item">
                <div class="service-icon">03</div>
                <div>
                    <strong>Giao hàng toàn quốc</strong>
                    <span>Đóng gói cẩn thận, giao hàng nhanh</span>
                </div>
            </div>

        </div>

    </div>
</section>

<section class="product-description-section">
    <div class="product-section-titel">
        <span></span>
        <h2>Thông tin sản phẩm</h2>
    </div>
    <div class="product-description-content">
        <?php if (!empty($product['description'])): ?>
            <?php echo nl2br(htmlspecialchars($product['description'])); ?>
        <?php else: ?>
            <p>Sản phẩm hiện chưa có thông tin mô tả.</p>
        <?php endif; ?>
    </div>
</section>

<script>
    const quantityInput = document.getElementById('quantity');
    const minusButton = document.getElementById('btn-minus');
    const plusButton = document.getElementById('btn-plus');

    if (quantityInput && minusButton && plusButton) {
        const maxStock = <?php echo $stock; ?>;

        minusButton.addEventListener('click', function () {
            let value = parseInt(quantityInput.value) || 1;
            if (value > 1) {
                quantityInput.value = value - 1;
            }
        });

        plusButton.addEventListener('click', function () {
            let value = parseInt(quantityInput.value) || 1;
            if (value < maxStock) {
                quantityInput.value = value + 1;
            }
        });

        quantityInput.addEventListener('change', function () {
            let value = parseInt(quantityInput.value) || 1;
            if (value < 1) {
                value = 1;
            }
            if (value > maxStock) {
                value = maxStock;
            }
            quantityInput.value = value;
        });
    }
</script>

<?php require_once 'includes/footer.php'; ?>
