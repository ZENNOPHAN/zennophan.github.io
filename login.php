<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config/database.php'; // cần có biến $pdo (PDO)

// Đã đăng nhập thì về trang chủ
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && $user['status'] === 'active' && password_verify($password, $user['password'])) {
        session_regenerate_id(true); // chống session fixation

        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['fullname'];
        $_SESSION['role']      = $user['role'] ?? 'customer';

        if ($_SESSION['role'] === 'admin') {
            header('Location: admin/index.php');
        } else {
            header('Location: index.php');
        }
        exit;
    }

    $error = 'Email hoặc mật khẩu không đúng, hoặc tài khoản đã bị khóa.';
}

include __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">
        <h2>Đăng nhập</h2>
        <p class="auth-subtitle">Chào mừng bạn quay lại!</p>

        <?php if ($error): ?>
            <div class="auth-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="auth-field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" autocomplete="email" required
                       placeholder="ban@example.com"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div class="auth-field">
                <label for="password">Mật khẩu</label>
                <input type="password" id="password" name="password" autocomplete="current-password" required
                       placeholder="Nhập mật khẩu">
            </div>

            <button type="submit" class="auth-button">Đăng nhập</button>
        </form>

        <p class="auth-footer">
            Chưa có tài khoản? <a href="register.php">Đăng ký</a>
        </p>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
