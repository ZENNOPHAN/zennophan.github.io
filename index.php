<?php
require_once 'config/database.php';
require_once 'includes/header.php';

$perPage = 8; // số sản phẩm mỗi trang

// Nhận dữ liệu tìm kiếm / lọc / trang từ URL
$q    = trim($_GET['q'] ?? '');
$cat  = (int)($_GET['category'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1));

// Ghép điều kiện lọc
$where  = [];
$params = [];

if ($q !== '') {
    $where[]     = 'name LIKE :q';
    $params['q'] = '%' . $q . '%';
}
if ($cat > 0) {
    $where[]       = 'category_id = :cat';
    $params['cat'] = $cat;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Đếm tổng số sản phẩm để tính số trang
$stmt = $pdo->prepare("SELECT COUNT(*) FROM products $whereSql");
$stmt->execute($params);
$total      = (int)$stmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

// Lấy sản phẩm của trang hiện tại
$stmt = $pdo->prepare(
    "SELECT * FROM products $whereSql ORDER BY id DESC LIMIT :limit OFFSET :offset"
);
foreach ($params as $key => $value) {
    $stmt->bindValue(
        ':' . $key,
        $value,
        is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
    );
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Danh sách danh mục cho ô lọc
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')
                  ->fetchAll(PDO::FETCH_ASSOC);

// Tạo link phân trang, giữ nguyên từ khóa và danh mục đang chọn
function pageUrl($p, $q, $cat)
{
    $params = ['page' => $p];
    if ($q !== '') {
        $params['q'] = $q;
    }
    if ($cat > 0) {
        $params['category'] = $cat;
    }
    return 'index.php?' . http_build_query($params) . '#products';
}
?>
    <main>
        <section class="hero">
            <h2>Chào mừng bạn đến với BookHUB</h2>
            <p>Bạn muốn sách gì chúng tôi sẽ tìm nó cho bạn!!</p>
        </section>

        <section class="product" id="products">
            <h2>Sản phẩm nổi bật</h2>

            <!-- Tìm kiếm + lọc -->
            <form method="get" action="index.php#products"
                  style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap; margin:20px 0;">
                <input type="text" name="q"
                       placeholder="Tìm theo tên sản phẩm..."
                       value="<?php echo htmlspecialchars($q); ?>"
                       style="padding:10px; min-width:240px;">

                <select name="category" style="padding:10px;">
                    <option value="0">Tất cả danh mục</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?php echo (int)$c['id']; ?>"
                            <?php echo ($cat === (int)$c['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="btn">Tìm kiếm</button>

                <?php if ($q !== '' || $cat > 0): ?>
                    <a href="index.php#products" class="btn btn-secondary">Xóa lọc</a>
                <?php endif; ?>
            </form>

            <?php if (!empty($products)): ?>

                <div class="product-list">
                    <?php foreach ($products as $product): ?>
                        <div class="product-card">
                            <img src="assets/images/products/<?php echo htmlspecialchars($product['image']); ?>"
                                 alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p><?php echo htmlspecialchars($product['description']); ?></p>
                            <p class="price">
                                <?php echo number_format($product['price'], 0, ',', '.'); ?>đ
                            </p>
                            <a href="product-detail.php?id=<?php echo (int)$product['id']; ?>"
                               class="btn">Xem chi tiết</a>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Phân trang -->
                <?php if ($totalPages > 1): ?>
                    <div style="display:flex; gap:6px; justify-content:center; flex-wrap:wrap; margin:30px 0;">

                        <?php if ($page > 1): ?>
                            <a href="<?php echo pageUrl($page - 1, $q, $cat); ?>"
                               style="padding:8px 12px; border:1px solid #ccc; border-radius:6px; text-decoration:none;">
                                ← Trước
                            </a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="<?php echo pageUrl($i, $q, $cat); ?>"
                               style="padding:8px 12px; border:1px solid #ccc; border-radius:6px; text-decoration:none;
                                      <?php echo $i === $page ? 'background:#2563eb; color:#fff; border-color:#2563eb;' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="<?php echo pageUrl($page + 1, $q, $cat); ?>"
                               style="padding:8px 12px; border:1px solid #ccc; border-radius:6px; text-decoration:none;">
                                Sau →
                            </a>
                        <?php endif; ?>

                    </div>
                <?php endif; ?>

            <?php else: ?>

                <p style="text-align:center; margin:40px 0;">
                    Không tìm thấy sản phẩm phù hợp.
                </p>

            <?php endif; ?>
        </section>
    </main>
<?php require_once 'includes/footer.php'; ?>
