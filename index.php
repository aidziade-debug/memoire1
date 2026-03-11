<?php
require_once 'config/database.php';
require_once 'config/auth.php';
// Get latest lost items
$lost_items_sql = "SELECT * FROM items WHERE type = 'lost' AND status = 'active' ORDER BY created_at DESC LIMIT 6";
$lost_items_result = mysqli_query($conn,$lost_items_sql);
$lost_items = mysqli_fetch_all($lost_items_result, MYSQLI_ASSOC);

// Get latest found items
$found_items_sql = "SELECT * FROM items WHERE type = 'found' AND status = 'active' ORDER BY created_at DESC LIMIT 6";
$found_items_result = mysqli_query($conn,$found_items_sql);
$found_items = mysqli_fetch_all($found_items_result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>منصةlost & Found </title>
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
                <a href="index.php" class="active">الرئيسية</a>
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
            <div class="mobile-menu">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1>منصةLost & Found</h1>
            <p>ساعد في إعادة الأشياء المفقودة إلى أصحابها. شارك معلومات عن الأشياء التي وجدتها أو ابحث عن أشيائك المفقودة.</p>
            <div class="hero-buttons">
                <a href="items.php?type=lost" class="btn btn-lost">أشياء ضائعة</a>
                <a href="items.php?type=found" class="btn btn-found">أشياء تم العثور عليها</a>
            </div>
        </div>
    </section>

    <!-- Search Section -->
    <section class="search-section">
        <div class="container">
            <form action="items.php" method="GET" class="search-form">
                <input type="text" name="search" placeholder="ابحث عن شيء محدد...">
                <select name="category">
                    <option value="">كل الفئات</option>
                    <option value="phone">هاتف</option>
                    <option value="money">مال</option>
                    <option value="keys">مفاتيح</option>
                    <option value="bag">حقيبة</option>
                    <option value="documents">وثائق</option>
                    <option value="other">أخرى</option>
                </select>
                <select name="type">
                    <option value="">كل الأنواع</option>
                    <option value="lost">ضائع</option>
                    <option value="found">تم العثور عليه</option>
                </select>
                <button type="submit" class="btn-search">
                    <i class="fas fa-search"></i> بحث
                </button>
            </form>
        </div>
    </section>

    <!-- Latest Lost Items -->
    <section class="items-section">
        <div class="container">
            <div class="section-header">
                <h2><i class="fas fa-times-circle"></i> آخر الأشياء الضائعة</h2>
                <a href="items.php?type=lost" class="view-all">عرض الكل <i class="fas fa-arrow-left"></i></a>
            </div>
            <div class="items-grid">
                <?php if (empty($lost_items)): ?>
                    <p class="no-items">لا توجد أشياء ضائعة حالياً</p>
                <?php else: ?>
                    <?php foreach ($lost_items as $item): ?>
                        <div class="item-card">
                            <div class="item-image">
                                <?php if ($item['image']): ?>
                                    <img src="uploads/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                <?php else: ?>
                                    <img src="images/no-image.png" alt="No Image">
                                <?php endif; ?>
                                <span class="badge badge-lost">ضائع</span>
                            </div>
                            <div class="item-info">
                                <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                                <p class="item-location"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($item['location']); ?></p>
                                <p class="item-date"><i class="fas fa-calendar"></i> <?php echo date('Y/m/d', strtotime($item['date'])); ?></p>
                                <a href="item_details.php?id=<?php echo $item['id']; ?>" class="btn-details">عرض التفاصيل</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Latest Found Items -->
    <section class="items-section bg-light">
        <div class="container">
            <div class="section-header">
                <h2><i class="fas fa-check-circle"></i> آخر الأشياء التي تم العثور عليها</h2>
                <a href="items.php?type=found" class="view-all">عرض الكل <i class="fas fa-arrow-left"></i></a>
            </div>
            <div class="items-grid">
                <?php if (empty($found_items)): ?>
                    <p class="no-items">لا توجد أشياء تم العثور عليها حالياً</p>
                <?php else: ?>
                    <?php foreach ($found_items as $item): ?>
                        <div class="item-card">
                            <div class="item-image">
                                <?php if ($item['image']): ?>
                                    <img src="uploads/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                <?php else: ?>
                                    <img src="images/no-image.png" alt="No Image">
                                <?php endif; ?>
                                <span class="badge badge-found">تم العثور عليه</span>
                            </div>
                            <div class="item-info">
                                <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                                <p class="item-location"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($item['location']); ?></p>
                                <p class="item-date"><i class="fas fa-calendar"></i> <?php echo date('Y/m/d', strtotime($item['date'])); ?></p>
                                <a href="item_details.php?id=<?php echo $item['id']; ?>" class="btn-details">عرض التفاصيل</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section">
        <div class="container">
            <h2 class="section-title">مميزات المنصة</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <i class="fas fa-search"></i>
                    <h3>بحث ذكي</h3>
                    <p>ابحث عن الأشياء المفقودة بسهولة مع فلاتر متعددة</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-image"></i>
                    <h3>رفع صور</h3>
                    <p>ارفع صور للأشياء لتسهيل التعرف عليها</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-comments"></i>
                    <h3>دردشة</h3>
                    <p>تواصل مع الآخرين عبر نظام الدردشة</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-shield-alt"></i>
                    <h3>تحقق آمن</h3>
                    <p>نظام أسئلة للتحقق من ملكية الأشياء</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-bell"></i>
                    <h3>إشعارات</h3>
                    <p>احصل على إشعارات عند وصول رسائل جديدة</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-handshake"></i>
                    <h3>تواصل سريع</h3>
                    <p>تواصل مباشر مع أصحاب الأشياء أو الباحثين</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>منصة Lost & Found</h3>
                    <p>ساعد في إعادة الأشياء المفقودة إلى أصحابها</p>
                </div>
                <div class="footer-section">
                    <h4>روابط سريعة</h4>
                    <ul>
                        <li><a href="index.php">الرئيسية</a></li>
                        <li><a href="items.php">الإعلانات</a></li>
                        <li><a href="register.php">إنشاء حساب</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>تواصل معنا</h4>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>جميع الحقوق محفوظة &copy; 2026</p>
            </div>
        </div>
    </footer>

    <script src="js/main.js"></script>
</body>
</html>
