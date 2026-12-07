<?php
require_once 'config/database.php';

$error = '';

if (isset($_POST['register'])) {
    $fullname = trim($_POST['fullname'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';
    $phone    = trim($_POST['phone'] ?? '');

    if ($fullname === '' || $email === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ họ tên, email và mật khẩu.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email không hợp lệ.';
    } elseif (strlen($password) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
    } elseif ($password !== $confirm) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $error = 'Email này đã được đăng ký.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            $sql = "INSERT INTO users (fullname, email, password, phone, role, status)
                    VALUES (?, ?, ?, ?, 'customer', 'active')";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$fullname, $email, $hashed, $phone]);

            header('Location: login.php');
            exit;
        }
    }
}

require_once 'includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">
        <h2>Đăng ký</h2>
        <p class="auth-subtitle">Tạo tài khoản để mua sắm dễ dàng hơn.</p>

        <?php if ($error): ?>
            <div class="auth-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form action="" method="post">
            <div class="auth-field">
                <label for="fullname">Họ tên</label>
                <input type="text" id="fullname" name="fullname" autocomplete="name" required
                       placeholder="Nguyễn Văn A"
                       value="<?= htmlspecialchars($_POST['fullname'] ?? '') ?>">
            </div>

            <div class="auth-field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" autocomplete="email" required
                       placeholder="ban@example.com"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div class="auth-field">
                <label for="phone">Số điện thoại</label>
                <input type="tel" id="phone" name="phone" autocomplete="tel" 
                       placeholder="0901234567"
                       value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
            </div>

            <div class="auth-field">
                <label for="password">Mật khẩu</label>
                <input type="password" id="password" name="password" autocomplete="new-password" required
                       placeholder="Ít nhất 6 ký tự">
            </div>

            <div class="auth-field">
                <label for="confirm">Xác nhận mật khẩu</label>
                <input type="password" id="confirm" name="confirm" autocomplete="new-password" required
                       placeholder="Nhập lại mật khẩu">
            </div>

            <button type="submit" name="register" class="auth-button">Đăng ký</button>
        </form>

        <p class="auth-footer">
            Đã có tài khoản? <a href="login.php">Đăng nhập</a>
        </p>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
