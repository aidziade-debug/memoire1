<?php
require_once 'config/database.php';
require_once 'config/auth.php';
// Get filter parameters
$search = sanitize($_GET['search'] ?? '');
$type = sanitize($_GET['type'] ?? '');
$category = sanitize($_GET['category'] ?? '');
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$items_per_page = 12;

// Build query
$sql = "SELECT * FROM items WHERE status = 'active'";
$count_sql = "SELECT COUNT(*) as total FROM items WHERE status = 'active'";

if (!empty($search)) {
    $sql .= " AND (name LIKE '%$search%' OR description LIKE '%$search%' OR location LIKE '%$search%')";
    $count_sql .= " AND (name LIKE '%$search%' OR description LIKE '%$search%' OR location LIKE '%$search%')";
}

if (!empty($type)) {
    $sql .= " AND type = '$type'";
    $count_sql .= " AND type = '$type'";
}

if (!empty($category)) {
    $sql .= " AND category = '$category'";
    $count_sql .= " AND category = '$category'";
}

// Get total count
$count_result = mysqli_query($conn, $count_sql);
$count_row = mysqli_fetch_assoc($count_result);
$total_items = $count_row['total'];
$total_pages = ceil($total_items / $items_per_page);

// Add pagination
$offset = ($page - 1) * $items_per_page;
$sql .= " ORDER BY created_at DESC LIMIT $items_per_page OFFSET $offset";

// Get items
$result = mysqli_query($conn, $sql);
$items = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الإعلانات - Lost & Found</title>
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
                <a href="items.php" class="active">الإعلانات</a>
                <?php if (isLoggedIn()): ?>
                    <a href="dashboard.php">لوحة التحكم</a>
                    <a href="add_item.php">إضافة إعلان</a>
                    <a href="logout.php" class="btn-logout">تسجيل الخروج</a>
                <?php else: ?>
                    <a href="login.php">تسجيل الدخول</a>
                    <a href="register.php" class="btn-primary">إنشاء حساب</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <!-- Search & Filter Section -->
    <section class="search-filter-section">
        <div class="container">
            <form action="items.php" method="GET" class="search-filter-form">
                <div class="search-box">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="ابحث عن شيء...">
                    <button type="submit"><i class="fas fa-search"></i></button>
                </div>
                <div class="filter-group">
                    <select name="type">
                        <option value="">كل الأنواع</option>
                        <option value="lost" <?php echo $type == 'lost' ? 'selected' : ''; ?>>ضائع</option>
                        <option value="found" <?php echo $type == 'found' ? 'selected' : ''; ?>>تم العثور عليه</option>
                    </select>
                    <select name="category">
                        <option value="">كل الفئات</option>
                        <option value="phone" <?php echo $category == 'phone' ? 'selected' : ''; ?>>هاتف</option>
                        <option value="money" <?php echo $category == 'money' ? 'selected' : ''; ?>>مال</option>
                        <option value="keys" <?php echo $category == 'keys' ? 'selected' : ''; ?>>مفاتيح</option>
                        <option value="bag" <?php echo $category == 'bag' ? 'selected' : ''; ?>>حقيبة</option>
                        <option value="documents" <?php echo $category == 'documents' ? 'selected' : ''; ?>>وثائق</option>
                        <option value="other" <?php echo $category == 'other' ? 'selected' : ''; ?>>أخرى</option>
                    </select>
                    <button type="submit" class="btn-filter">
                        <i class="fas fa-filter"></i> تصفية
                    </button>
                </div>
            </form>
        </div>
    </section>

    <!-- Items Section -->
    <section class="items-listing-section">
        <div class="container">
            <div class="section-header">
                <h2>
                    <?php
                    if ($type == 'lost') echo '<i class="fas fa-times-circle"></i> الأشياء الضائعة';
                    elseif ($type == 'found') echo '<i class="fas fa-check-circle"></i> الأشياء التي تم العثور عليها ';
                    else echo '<i class="fas fa-list"></i> جميع الإعلانات';
                    ?>
                </h2>
                <p><?php echo $total_items; ?> نتيجة</p>
            </div>

            <?php if (empty($items)): ?>
                <div class="no-items">
                    <i class="fas fa-inbox"></i>
                    <h3>لا توجد إعلانات</h3>
                    <p>لم يتم العثور على إعلانات تطابق بحثك</p>
                    <?php if (isLoggedIn()): ?>
                        <a href="add_item.php" class="btn-primary">أضف إعلان جديد</a>
                    <?php else: ?>
                        <a href="register.php" class="btn-primary">سجل وأضف إعلان</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="items-grid">
                    <?php foreach ($items as $item): ?>
                        <div class="item-card">
                            <div class="item-image">
                                <?php if ($item['image']): ?>
                                    <img src="uploads/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                <?php else: ?>
                                    <img src="images/no-image.png" alt="No Image">
                                <?php endif; ?>
                                <span class="badge <?php echo $item['type'] == 'lost' ? 'badge-lost' : 'badge-found'; ?>">
                                    <?php echo $item['type'] == 'lost' ? 'ضائع' : 'تم العثور عليه'; ?>
                                </span>
                            </div>
                            <div class="item-info">
                                <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                                <p class="item-category">
                                    <i class="fas fa-folder"></i>
                                    <?php
                                    $categories = [
                                        'phone' => 'هاتف',
                                        'money' => 'مال',
                                        'keys' => 'مفاتيح',
                                        'bag' => 'حقيبة',
                                        'documents' => 'وثائق',
                                        'other' => 'أخرى'
                                    ];
                                    echo $categories[$item['category']] ?? $item['category'];
                                    ?>
                                </p>
                                <p class="item-location"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($item['location']); ?></p>
                                <p class="item-date"><i class="fas fa-calendar"></i> <?php echo date('Y/m/d', strtotime($item['date'])); ?></p>
                                <a href="item_details.php?id=<?php echo $item['id']; ?>" class="btn-details">عرض التفاصيل</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo $search; ?>&type=<?php echo $type; ?>&category=<?php echo $category; ?>" class="prev">
                                <i class="fas fa-arrow-right"></i> السابق
                            </a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == $page): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>&search=<?php echo $search; ?>&type=<?php echo $type; ?>&category=<?php echo $category; ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo $search; ?>&type=<?php echo $type; ?>&category=<?php echo $category; ?>" class="next">
                                التالي <i class="fas fa-arrow-left"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>جميع الحقوق محفوظة &copy; 2026</p>
        </div>
    </footer>

    <script src="js/main.js"></script>
</body>
</html>
