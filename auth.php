<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// دالة التحقق من تسجيل الدخول
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// دالة تنظيف البيانات (مهم جداً: نحينا $conn من الأقواس)
function sanitize($data) {
    global $conn;
    $data = trim($data);
    
    $data = htmlspecialchars($data);
    if (isset($conn) && $conn) {
        return mysqli_real_escape_string($conn, $data);
    }
    return $data;
}

// جلب معرف المستخدم الحالي
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// إعادة التوجيه
function redirect($url) {
    header("Location: $url");
    exit();
}
?>