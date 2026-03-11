<?php
require_once 'config/database.php';
require_once 'config/auth.php';
// Redirect if not logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$item_id = isset($_GET['item_id']) ? (int)$_GET['item_id'] : 0;

// Get item details
$sql = "SELECT * FROM items WHERE id = $item_id";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) == 0) {
    redirect('items.php');
}

$item = mysqli_fetch_assoc($result);

// Check if user already claimed
$user_id = getCurrentUserId();
$claim_check = "SELECT * FROM claims WHERE item_id = $item_id AND claimant_id = $user_id";
$claim_result = mysqli_query($conn, $claim_check);

if (mysqli_num_rows($claim_result) > 0) {
    redirect('item_details.php?id=' . $item_id);
}

$error = '';
$success = '';

// Get questions based on category
$questions = [];

switch ($item['category']) {
    case 'phone':
        $questions = [
            ['id' => 'color', 'label' => 'ما لون الهاتف؟', 'type' => 'text'],
            ['id' => 'brand', 'label' => 'ما نوع الهاتف (ماركة وموديل)؟', 'type' => 'text'],
            ['id' => 'location', 'label' => 'أين فقدت الهاتف؟', 'type' => 'text'],
            ['id' => 'imei', 'label' => 'هل لديك رقم IMEI؟', 'type' => 'text'],
            ['id' => 'carrier', 'label' => 'ما شركة الاتصالات؟', 'type' => 'text'],
            ['id' => 'case_type', 'label' => 'هل كان هناك كفر أو إكسسوارات؟', 'type' => 'text']
        ];
        break;
    case 'money':
        $questions = [
            ['id' => 'amount', 'label' => 'كم كان المبلغ؟', 'type' => 'text'],
            ['id' => 'currency', 'label' => 'ما نوع العملة؟', 'type' => 'text'],
            ['id' => 'location', 'label' => 'أين فقدت المال؟', 'type' => 'text'],
            ['id' => '包装', 'label' => 'في ماذا كان المال (محفظة، ظرف، كيس)؟', 'type' => 'text'],
            ['id' => 'details', 'label' => 'هل هناك أي تفاصيل إضافية؟', 'type' => 'text']
        ];
        break;
    case 'keys':
        $questions = [
            ['id' => 'key_type', 'label' => 'ما نوع المفاتيح؟', 'type' => 'text'],
            ['id' => 'key_count', 'label' => 'كم مفتاح؟', 'type' => 'number'],
            ['id' => 'key_ring', 'label' => 'ما شكل سلسلة المفاتيح؟', 'type' => 'text'],
            ['id' => 'location', 'label' => 'أين فقدت المفاتيح؟', 'type' => 'text'],
            ['id' => 'car_brand', 'label' => 'هل تتضمن مفاتيح سيارة؟ ما الماركة؟', 'type' => 'text']
        ];
        break;
    case 'bag':
        $questions = [
            ['id' => 'bag_type', 'label' => 'ما نوع الحقيبة؟', 'type' => 'text'],
            ['id' => 'bag_color', 'label' => 'ما لون الحقيبة؟', 'type' => 'text'],
            ['id' => 'brand', 'label' => 'ما الماركة؟', 'type' => 'text'],
            ['id' => 'location', 'label' => 'أين فقدت الحقيبة؟', 'type' => 'text'],
            ['id' => 'contents', 'label' => 'ما محتويات الحقيبة؟', 'type' => 'textarea']
        ];
        break;
    case 'documents':
        $questions = [
            ['id' => 'doc_type', 'label' => 'ما نوع الوثيقة؟', 'type' => 'text'],
            ['id' => 'name', 'label' => 'ما الاسم في الوثيقة؟', 'type' => 'text'],
            ['id' => 'number', 'label' => 'ما رقم الوثيقة؟', 'type' => 'text'],
            ['id' => 'location', 'label' => 'أين فقدت الوثيقة؟', 'type' => 'text']
        ];
        break;
    default:
        $questions = [
            ['id' => 'description', 'label' => 'صف الشيء بالتفصيل', 'type' => 'textarea'],
            ['id' => 'location', 'label' => 'أين فقدت الشيء؟', 'type' => 'text'],
            ['id' => 'features', 'label' => 'هل هناك أي ميزات مميزة؟', 'type' => 'text'],
            ['id' => 'receipt', 'label' => 'هل لديك إيصال أو إثبات؟', 'type' => 'text']
        ];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $answers = [];
    foreach ($questions as $q) {
        $answer = sanitize($conn, $_POST[$q['id']] ?? '');
        if (empty($answer)) {
            $error = 'يرجى الإجابة على جميع الأسئلة';
            break;
        }
        $answers[$q['id']] = $answer;
    }

    if (empty($error)) {
        $answers_json = json_encode($answers, JSON_UNESCAPED_UNICODE);

        // Insert claim
        $insert_sql = "INSERT INTO claims (item_id, claimant_id, answers) VALUES ($item_id, $user_id, '$answers_json')";

        if (mysqli_query($conn, $insert_sql)) {
            // Create notification for item owner
            $notif_sql = "INSERT INTO notifications (user_id, type, title, message, link) 
                          VALUES ({$item['user_id']}, 'new_claim', 'طلب جديد', 
                          'لديك طلب جديد للإعلان: " . htmlspecialchars($item['name']) . "', 
                          'dashboard.php?tab=claims')";
            mysqli_query($conn, $notif_sql);

            $success = 'تم تقديم طلبك بنجاح! سيتم إخطارك عند مراجعة طلبك';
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
    <title>المطالبة بالشيء - Lost & Found</title>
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

    <!-- Claim Section -->
    <section class="claim-section">
        <div class="container">
            <div class="breadcrumb">
                <a href="index.php">الرئيسية</a>
                <i class="fas fa-angle-left"></i>
                <a href="items.php">الإعلانات</a>
                <i class="fas fa-angle-left"></i>
                <a href="item_details.php?id=<?php echo $item_id; ?>">تفاصيل الإعلان</a>
                <i class="fas fa-angle-left"></i>
                <span>المطالبة بالشيء</span>
            </div>

            <div class="claim-container">
                <div class="claim-header">
                    <h1><i class="fas fa-hand-pointer"></i> التحقق من الملكية</h1>
                    <p>للتحقق من أن هذا الشيء لك، يرجى الإجابة على الأسئلة التالية</p>
                </div>

                <!-- Item Info -->
                <div class="claim-item-info">
                    <?php if ($item['image']): ?>
                        <img src="uploads/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                    <?php else: ?>
                        <img src="images/no-image.png" alt="No Image">
                    <?php endif; ?>
                    <div>
                        <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                        <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($item['location']); ?></p>
                        <p><i class="fas fa-calendar"></i> <?php echo date('Y/m/d', strtotime($item['date'])); ?></p>
                    </div>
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
                        <a href="item_details.php?id=<?php echo $item_id; ?>">العودة للإعلان</a>
                    </div>
                <?php else: ?>
                    <form action="claim.php?item_id=<?php echo $item_id; ?>" method="POST" class="claim-form">
                        <div class="questions-container">
                            <?php foreach ($questions as $q): ?>
                                <div class="form-group">
                                    <label for="<?php echo $q['id']; ?>">
                                        <i class="fas fa-question-circle"></i> <?php echo $q['label']; ?>
                                    </label>
                                    <?php if ($q['type'] == 'textarea'): ?>
                                        <textarea id="<?php echo $q['id']; ?>" name="<?php echo $q['id']; ?>" rows="3" required></textarea>
                                    <?php else: ?>
                                        <input type="<?php echo $q['type']; ?>" id="<?php echo $q['id']; ?>" name="<?php echo $q['id']; ?>" required>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn-submit">
                                <i class="fas fa-paper-plane"></i> تقديم الطلب
                            </button>
                            <a href="item_details.php?id=<?php echo $item_id; ?>" class="btn-cancel">إلغاء</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <script src="js/main.js"></script>
</body>
</html>
