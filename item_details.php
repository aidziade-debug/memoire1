<?php
require_once 'config/database.php';
require_once 'config/auth.php';
// Get item id
$item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get item details
$sql = "SELECT i.*, u.name as owner_name, u.email as owner_email 
        FROM items i 
        JOIN users u ON i.user_id = u.id 
        WHERE i.id = $item_id";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) == 0) {
    redirect('items.php');
}

$item = mysqli_fetch_assoc($result);

// Check if current user is the owner
$is_owner = isLoggedIn() && getCurrentUserId() == $item['user_id'];

// Get similar items
$similar_sql = "SELECT * FROM items 
                WHERE id != $item_id 
                AND category = '{$item['category']}' 
                AND type != '{$item['type']}' 
                AND status = 'active' 
                ORDER BY created_at DESC 
                LIMIT 4";
$similar_result = mysqli_query($conn, $similar_sql);
$similar_items = mysqli_fetch_all($similar_result, MYSQLI_ASSOC);

// Check if user already claimed this item
$already_claimed = false;
if (isLoggedIn()) {
    $user_id = getCurrentUserId();
    $claim_check = "SELECT * FROM claims WHERE item_id = $item_id AND claimant_id = $user_id";
    $claim_result = mysqli_query($conn, $claim_check);
    $already_claimed = mysqli_num_rows($claim_result) > 0;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($item['name']); ?> - Lost & Found</title>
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

    <!-- Item Details Section -->
    <section class="item-details-section">
        <div class="container">
            <div class="breadcrumb">
                <a href="index.php">الرئيسية</a>
                <i class="fas fa-angle-left"></i>
                <a href="items.php">الإعلانات</a>
                <i class="fas fa-angle-left"></i>
                <span><?php echo htmlspecialchars($item['name']); ?></span>
            </div>

            <div class="item-details-container">
                <!-- Item Image -->
                <div class="item-image-container">
                    <?php if ($item['image']): ?>
                        <img src="uploads/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="item-main-image">
                    <?php else: ?>
                        <img src="images/no-image.png" alt="No Image" class="item-main-image">
                    <?php endif; ?>
                    
                    <span class="badge-large <?php echo $item['type'] == 'lost' ? 'badge-lost' : 'badge-found'; ?>">
                        <?php echo $item['type'] == 'lost' ? 'ضائع' : 'تم العثور عليه'; ?>
                    </span>
                </div>

                <!-- Item Info -->
                <div class="item-info-container">
                    <div class="item-header">
                        <h1><?php echo htmlspecialchars($item['name']); ?></h1>
                        <div class="item-meta">
                            <span class="category">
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
                            </span>
                            <span class="date">
                                <i class="fas fa-calendar"></i>
                                <?php echo date('Y/m/d', strtotime($item['date'])); ?>
                            </span>
                        </div>
                    </div>

                    <div class="item-details">
                        <div class="detail-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <div>
                                <label>المكان</label>
                                <p><?php echo htmlspecialchars($item['location']); ?></p>
                            </div>
                        </div>

                        <div class="detail-item">
                            <i class="fas fa-user"></i>
                            <div>
                                <label>صاحب الإعلان</label>
                                <p><?php echo htmlspecialchars($item['owner_name']); ?></p>
                            </div>
                        </div>

                        <?php if ($item['description']): ?>
                            <div class="detail-item">
                                <i class="fas fa-align-left"></i>
                                <div>
                                    <label>الوصف</label>
                                    <p><?php echo nl2br(htmlspecialchars($item['description'])); ?></p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Action Buttons -->
                    <div class="item-actions">
                        <?php if ($is_owner): ?>
                            <div class="owner-actions">
                                <p class="info-message">هذا إعلانك</p>
                                <?php if ($item['status'] == 'active'): ?>
                                    <a href="edit_item.php?id=<?php echo $item['id']; ?>" class="btn-edit">
                                        <i class="fas fa-edit"></i> تعديل
                                    </a>
                                    <a href="delete_item.php?id=<?php echo $item['id']; ?>" class="btn-delete" onclick="return confirm('هل أنت متأكد من حذف هذا الإعلان؟')">
                                        <i class="fas fa-trash"></i> حذف
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php elseif (isLoggedIn() && $item['type'] == 'found' && !$already_claimed): ?>
                            <a href="claim.php?item_id=<?php echo $item['id']; ?>" class="btn-claim">
                                <i class="fas fa-hand-pointer"></i> هذا الشيء لي
                            </a>
                            <a href="chat.php?user_id=<?php echo $item['user_id']; ?>&item_id=<?php echo $item['id']; ?>" class="btn-chat">
                                <i class="fas fa-comments"></i> مراسلة صاحب الإعلان
                            </a>
                        <?php elseif (isLoggedIn() && $item['type'] == 'lost' && !$already_claimed): ?>
                            <a href="chat.php?user_id=<?php echo $item['user_id']; ?>&item_id=<?php echo $item['id']; ?>" class="btn-chat">
                                <i class="fas fa-comments"></i> استفسر عن الشيء
                            </a>
                        <?php elseif ($already_claimed): ?>
                            <p class="info-message">لقد تقدمت بطلب لهذا الشيء</p>
                        <?php elseif (!isLoggedIn()): ?>
                            <a href="login.php" class="btn-login">
                                <i class="fas fa-sign-in-alt"></i> سجل للمطالبة بالشيء
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Similar Items -->
            <?php if (!empty($similar_items)): ?>
                <div class="similar-items">
                    <h2><i class="fas fa-random"></i> أشياء مشابهة</h2>
                    <div class="items-grid">
                        <?php foreach ($similar_items as $similar): ?>
                            <div class="item-card">
                                <div class="item-image">
                                    <?php if ($similar['image']): ?>
                                        <img src="uploads/<?php echo htmlspecialchars($similar['image']); ?>" alt="<?php echo htmlspecialchars($similar['name']); ?>">
                                    <?php else: ?>
                                        <img src="images/no-image.png" alt="No Image">
                                    <?php endif; ?>
                                    <span class="badge <?php echo $similar['type'] == 'lost' ? 'badge-lost' : 'badge-found'; ?>">
                                        <?php echo $similar['type'] == 'lost' ? 'ضائع' : 'تم العثور عليه'; ?>
                                    </span>
                                </div>
                                <div class="item-info">
                                    <h3><?php echo htmlspecialchars($similar['name']); ?></h3>
                                    <p class="item-location"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($similar['location']); ?></p>
                                    <a href="item_details.php?id=<?php echo $similar['id']; ?>" class="btn-details">عرض التفاصيل</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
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
