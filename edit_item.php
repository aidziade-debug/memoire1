<?php
require_once 'config/database.php';
require_once 'config/auth.php';
// Redirect if not logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = getCurrentUserId();

// Get item
$sql = "SELECT * FROM items WHERE id = $item_id AND user_id = $user_id";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) == 0) {
    redirect('dashboard.php');
}

$item = mysqli_fetch_assoc($result);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($conn, $_POST['name'] ?? '');
    $type = sanitize($conn, $_POST['type'] ?? '');
    $category = sanitize($conn, $_POST['category'] ?? '');
    $description = sanitize($conn, $_POST['description'] ?? '');
    $location = sanitize($conn, $_POST['location'] ?? '');
    $date = sanitize($conn, $_POST['date'] ?? '');

    if (empty($name) || empty($type) || empty($category) || empty($location) || empty($date)) {
        $error = 'يرجى ملء جميع الحقول المطلوبة';
    } else {
        $image = $item['image'];
        
        // Handle new image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $file_type = $_FILES['image']['type'];

            if (in_array($file_type, $allowed_types)) {
                $upload_dir = 'uploads/';
                $file_name = time() . '_' . basename($_FILES['image']['name']);
                $target_file = $upload_dir . $file_name;

                if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                    // Delete old image
                    if ($item['image'] && file_exists($upload_dir . $item['image'])) {
                        unlink($upload_dir . $item['image']);
                    }
                    $image = $file_name;
                }
            }
        }

        $update_sql = "UPDATE items SET name = '$name', type = '$type', category = '$category', 
                       description = '$description', location = '$location', date = '$date', 
                       image = '$image' WHERE id = $item_id";

        if (mysqli_query($conn, $update_sql)) {
            $success = 'تم تحديث الإعلان بنجاح';
            // Refresh item data
            $result = mysqli_query($conn, "SELECT * FROM items WHERE id = $item_id");
            $item = mysqli_fetch_assoc($result);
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
    <title>تعديل الإعلان - Lost & Found</title>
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
                <a href="logout.php" class="btn-logout">تسجيل الخروج</a>
            </nav>
        </div>
    </header>

    <!-- Edit Item Section -->
    <section class="add-item-section">
        <div class="container">
            <div class="section-header">
                <h1><i class="fas fa-edit"></i> تعديل الإعلان</h1>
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

            <form action="edit_item.php?id=<?php echo $item_id; ?>" method="POST" class="add-item-form" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label for="name"><i class="fas fa-tag"></i> اسم الشيء *</label>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($item['name']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="type"><i class="fas fa-question-circle"></i> النوع *</label>
                        <select id="type" name="type" required>
                            <option value="lost" <?php echo $item['type'] == 'lost' ? 'selected' : ''; ?>>ضائع</option>
                            <option value="found" <?php echo $item['type'] == 'found' ? 'selected' : ''; ?>>تم العثور عليه</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="category"><i class="fas fa-folder"></i> الفئة *</label>
                        <select id="category" name="category" required>
                            <option value="phone" <?php echo $item['category'] == 'phone' ? 'selected' : ''; ?>>هاتف</option>
                            <option value="money" <?php echo $item['category'] == 'money' ? 'selected' : ''; ?>>مال</option>
                            <option value="keys" <?php echo $item['category'] == 'keys' ? 'selected' : ''; ?>>مفاتيح</option>
                            <option value="bag" <?php echo $item['category'] == 'bag' ? 'selected' : ''; ?>>حقيبة</option>
                            <option value="documents" <?php echo $item['category'] == 'documents' ? 'selected' : ''; ?>>وثائق</option>
                            <option value="other" <?php echo $item['category'] == 'other' ? 'selected' : ''; ?>>أخرى</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="date"><i class="fas fa-calendar"></i> التاريخ *</label>
                        <input type="date" id="date" name="date" value="<?php echo $item['date']; ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="location"><i class="fas fa-map-marker-alt"></i> المكان *</label>
                    <input type="text" id="location" name="location" value="<?php echo htmlspecialchars($item['location']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="description"><i class="fas fa-align-left"></i> الوصف</label>
                    <textarea id="description" name="description" rows="5"><?php echo htmlspecialchars($item['description']); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="image"><i class="fas fa-image"></i> صورة</label>
                    <?php if ($item['image']): ?>
                        <div class="current-image">
                            <img src="uploads/<?php echo htmlspecialchars($item['image']); ?>" alt="Current Image">
                            <p>الصورة الحالية</p>
                        </div>
                    <?php endif; ?>
                    <div class="file-upload">
                        <input type="file" id="image" name="image" accept="image/*">
                        <div class="file-upload-text">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <span>اختر صورة جديدة</span>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i> حفظ التغييرات
                    </button>
                    <a href="dashboard.php" class="btn-cancel">إلغاء</a>
                </div>
            </form>
        </div>
    </section>

    <script src="js/main.js"></script>
</body>
</html>
