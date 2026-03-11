<?php
require_once 'config/database.php';
require_once 'config/auth.php';
// Redirect if not logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $type = sanitize($_POST['type'] ?? '');
    $category = sanitize($_POST['category'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $location = sanitize($_POST['location'] ?? '');
    $date = sanitize($_POST['date'] ?? '');

    // Validation
    if (empty($name) || empty($type) || empty($category) || empty($location) || empty($date)) {
        $error = 'يرجى ملء جميع الحقول المطلوبة';
    } else {
        // Handle image upload
        $image = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $file_type = $_FILES['image']['type'];

            if (in_array($file_type, $allowed_types)) {
                $upload_dir = 'uploads/';
                
                // Create uploads directory if not exists
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                $file_name = time() . '_' . basename($_FILES['image']['name']);
                $target_file = $upload_dir . $file_name;

                if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                    $image = $file_name;
                } else {
                    $error = 'فشل رفع الصورة';
                }
            } else {
                $error = 'نوع الملف غير مسموح به';
            }
        }

        if (empty($error)) {
            $user_id = getCurrentUserId();

            // Insert item
            $sql = "INSERT INTO items (user_id, name, type, category, description, location, date, image) 
                    VALUES ('$user_id', '$name', '$type', '$category', '$description', '$location', '$date', '$image')";

            if (mysqli_query($conn, $sql)) {
                $item_id = mysqli_insert_id($conn);
                $success = 'تم إضافة الإعلان بنجاح!';

                // Auto-match: Find similar items
                $similar_sql = "SELECT * FROM items 
                                WHERE id != '$item_id' 
                                AND type != '$type' 
                                AND category = '$category' 
                                AND status = 'active'
                                ORDER BY created_at DESC 
                                LIMIT 5";
                $similar_result = mysqli_query($conn, $similar_sql);

                if (mysqli_num_rows($similar_result) > 0) {
                    // Create notification for similar items found
                    while ($similar = mysqli_fetch_assoc($similar_result)) {
                        $notif_sql = "INSERT INTO notifications (user_id, type, title, message, link) 
                                      VALUES ('$user_id', 'match', 'ممكن تطابق', 
                                      'وجدنا إعلان مشابه لإعلانك: " . htmlspecialchars($similar['name']) . "', 
                                      'item_details.php?id=" . $similar['id'] . "')";
                        mysqli_query($conn, $notif_sql);
                    }
                }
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
    <title>إضافة إعلان - Lost & Found</title>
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
                <a href="dashboard.php">لوحة التحكم</a>
                <a href="add_item.php" class="active">إضافة إعلان</a>
                <a href="logout.php" class="btn-logout">تسجيل الخروج</a>
            </nav>
        </div>
    </header>

    <!-- Add Item Section -->
    <section class="add-item-section">
        <div class="container">
            <div class="section-header">
                <h1><i class="fas fa-plus-circle"></i> إضافة إعلان جديد</h1>
                <p>أضف معلومات عن الشيء الضائع أو الذي وجدته</p>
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
                    <a href="item_details.php?id=<?php echo $item_id; ?>">عرض الإعلان</a>
                </div>
            <?php endif; ?>

            <form action="add_item.php" method="POST" class="add-item-form" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">
                            <i class="fas fa-tag"></i> اسم الشيء *
                        </label>
                        <input type="text" id="name" name="name" placeholder="مثال: آيفون 13 برو" required>
                    </div>

                    <div class="form-group">
                        <label for="type">
                            <i class="fas fa-question-circle"></i> النوع *
                        </label>
                        <select id="type" name="type" required>
                            <option value="">اختر النوع</option>
                            <option value="lost">ضائع</option>
                            <option value="found">تم العثور عليه</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="category">
                            <i class="fas fa-folder"></i> الفئة *
                        </label>
                        <select id="category" name="category" required>
                            <option value="">اختر الفئة</option>
                            <option value="phone">هاتف</option>
                            <option value="money">مال</option>
                            <option value="keys">مفاتيح</option>
                            <option value="bag">حقيبة</option>
                            <option value="documents">وثائق</option>
                            <option value="other">أخرى</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="date">
                            <i class="fas fa-calendar"></i> التاريخ *
                        </label>
                        <input type="date" id="date" name="date" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="location">
                        <i class="fas fa-map-marker-alt"></i> المكان *
                    </label>
                    <input type="text" id="location" name="location" placeholder="أدخل المكان الذي فقدت فيه الشيء أو وجدته" required>
                </div>

                <div class="form-group">
                    <label for="description">
                        <i class="fas fa-align-left"></i> الوصف
                    </label>
                    <textarea id="description" name="description" rows="5" placeholder="أضف وصفاً تفصيلياً للشيء (لون، marca، أي تفاصيل أخرى)"></textarea>
                </div>

                <div class="form-group">
                    <label for="image">
                        <i class="fas fa-image"></i> صورة
                    </label>
                    <div class="file-upload">
                        <input type="file" id="image" name="image" accept="image/*">
                        <div class="file-upload-text">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <span>اختر صورة أو اسحبها هنا</span>
                        </div>
                    </div>
                    <small>الصيغ المسموحة: JPEG, PNG, GIF, WebP</small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-plus"></i> إضافة الإعلان
                    </button>
                    <a href="dashboard.php" class="btn-cancel">إلغاء</a>
                </div>
            </form>
        </div>
    </section>

    <script src="js/main.js"></script>
</body>
</html>
