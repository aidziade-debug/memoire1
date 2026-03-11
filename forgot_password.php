<?php
require_once 'config/database.php';
require_once 'config/auth.php';
$error = '';
$success = '';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitize($conn, $_POST['email'] ?? '');

    if (empty($email)) {
        $error = 'يرجى إدخال البريد الإلكتروني';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'البريد الإلكتروني غير صالح';
    } else {
        // Check if email exists
        $check_email = "SELECT id FROM users WHERE email = '$email'";
        $result = mysqli_query($conn, $check_email);

        if (mysqli_num_rows($result) == 0) {
            $error = 'البريد الإلكتروني غير مسجل';
        } else {
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Delete any existing tokens for this email
            mysqli_query($conn, "DELETE FROM password_resets WHERE email = '$email'");

            // Insert new token
            $insert_token = "INSERT INTO password_resets (email, token, expires_at) VALUES ('$email', '$token', '$expires_at')";

            if (mysqli_query($conn, $insert_token)) {
                // In production, send email with reset link
                // For demo, show the link
                $reset_link = "reset_password.php?token=$token&email=$email";
                
                $success = 'تم إرسال رابط استعادة كلمة المرور إلى بريدك الإلكتروني';
                $success .= "<br><a href='$reset_link' style='color: #007bff;'>رابط الاستعادة (للاختبار): $reset_link</a>";
            } else {
                $error = 'حدث خطأ يرجى المحاولة مرة أخرى';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نسيت كلمة المرور - Lost & Found</title>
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

    <!-- Forgot Password Section -->
    <section class="auth-section">
        <div class="auth-container">
            <div class="auth-card">
                <div class="auth-header">
                    <h1><i class="fas fa-key"></i> نسيت كلمة المرور</h1>
                    <p>أدخل بريدك الإلكتروني لإرسال رابط استعادة كلمة المرور</p>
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
                <?php endif; ?>

                <form action="forgot_password.php" method="POST" class="auth-form">
                    <div class="form-group">
                        <label for="email">
                            <i class="fas fa-envelope"></i> البريد الإلكتروني
                        </label>
                        <input type="email" id="email" name="email" placeholder="أدخل بريدك الإلكتروني" required>
                    </div>

                    <button type="submit" class="btn-submit">
                        <i class="fas fa-paper-plane"></i> إرسال رابط الاستعادة
                    </button>
                </form>

                <div class="auth-footer">
                    <p>تذكرت كلمة المرور؟ <a href="login.php">تسجيل الدخول</a></p>
                </div>
            </div>
        </div>
    </section>

    <script src="js/main.js"></script>
</body>
</html>
