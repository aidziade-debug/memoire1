<?php
require_once 'config/database.php';
require_once 'config/auth.php';
$error = '';
$success = '';
$token = $_GET['token'] ?? '';
$email = $_GET['email'] ?? '';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

// Validate token
if (empty($token) || empty($email)) {
    $error = 'رابط غير صالح';
} else {
    // Check if token is valid and not expired
    $check_token = "SELECT * FROM password_resets WHERE email = '$email' AND token = '$token' AND expires_at > NOW()";
    $result = mysqli_query($conn, $check_token);

    if (mysqli_num_rows($result) == 0) {
        $error = 'رابط الاستعادة غير صالح أو منتهي الصلاحية';
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && empty($error)) {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($password) || empty($confirm_password)) {
        $error = 'يرجى ملء جميع الحقول';
    } elseif (strlen($password) < 6) {
        $error = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
    } elseif ($password !== $confirm_password) {
        $error = 'كلمات المرور غير متطابقة';
    } else {
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Update password
        $update = "UPDATE users SET password = '$hashed_password' WHERE email = '$email'";

        if (mysqli_query($conn, $update)) {
            // Delete used token
            mysqli_query($conn, "DELETE FROM password_resets WHERE email = '$email'");
            
            $success = 'تم تغيير كلمة المرور بنجاح';
            $success .= '<br><a href="login.php">تسجيل الدخول الآن</a>';
        } else {
            $error = 'حدث خطأ يرجى المحاولة مرة أخرى';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعادة تعيين كلمة المرور - Lost & Found</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="logo">
                <i class="fas fa-search-location"></i>
                <span>Lost & Found</span>
            </div>
            <nav class="nav">
                <a href="index.php">الرئيسية</a>
                <a href="items.php">الإعلانات</a>
                <a href="login.php">تسجيل الدخول</a>
                <a href="register.php" class="btn-primary">إنشاء حساب</a>
            </nav>
        </div>
    </header>

    <!-- Reset Password Section -->
    <section class="auth-section">
        <div class="auth-container">
            <div class="auth-card">
                <div class="auth-header">
                    <h1><i class="fas fa-key"></i> إعادة تعيين كلمة المرور</h1>
                    <p>أدخل كلمة المرور الجديدة</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo $success; ?>
                    </div>
                <?php elseif (empty($error)): ?>
                    <form action="reset_password.php?token=<?php echo htmlspecialchars($token); ?>&email=<?php echo htmlspecialchars($email); ?>" method="POST" class="auth-form">
                        <div class="form-group">
                            <label for="password">
                                <i class="fas fa-lock"></i> كلمة المرور الجديدة
                            </label>
                            <input type="password" id="password" name="password" placeholder="أدخل كلمة المرور الجديدة" required>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">
                                <i class="fas fa-lock"></i> تأكيد كلمة المرور
                            </label>
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="أعد إدخال كلمة المرور" required>
                        </div>

                        <button type="submit" class="btn-submit">
                            <i class="fas fa-save"></i> حفظ كلمة المرور
                        </button>
                    </form>
                <?php endif; ?>

                <div class="auth-footer">
                    <p>تذكرت كلمة المرور؟ <a href="login.php">تسجيل الدخول</a></p>
                </div>
            </div>
        </div>
    </section>

    <script src="js/main.js"></script>
</body>
</html>
