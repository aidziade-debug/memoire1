<?php
require_once 'config/database.php';
require_once 'config/auth.php';
// Redirect if not logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = getCurrentUserId();
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'items';

// Handle claim approval/rejection
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $claim_id = (int)$_POST['claim_id'];
    $action = $_POST['action'];

    if ($action == 'approve') {
        mysqli_query($conn, "UPDATE claims SET status = 'approved' WHERE id = $claim_id");
        
        // Get claim details to notify claimant
        $claim_sql = "SELECT c.*, i.name as item_name FROM claims c JOIN items i ON c.item_id = i.id WHERE c.id = $claim_id";
        $claim_result = mysqli_query($conn, $claim_sql);
        if ($claim_row = mysqli_fetch_assoc($claim_result)) {
            $notif_sql = "INSERT INTO notifications (user_id, type, title, message, link) 
                          VALUES ({$claim_row['claimant_id']}, 'claim_approved', 'تم قبول طلبك', 
                          'تم قبول طلبك للإعلان: " . htmlspecialchars($claim_row['item_name']) . "', 
                          'item_details.php?id=" . $claim_row['item_id'] . "')";
            mysqli_query($conn, $notif_sql);
        }
    } elseif ($action == 'reject') {
        mysqli_query($conn, "UPDATE claims SET status = 'rejected' WHERE id = $claim_id");
    }

    redirect('dashboard.php?tab=claims');
}

// Get user's items
$items_sql = "SELECT * FROM items WHERE user_id = $user_id ORDER BY created_at DESC";
$items_result = mysqli_query($conn, $items_sql);
$items = mysqli_fetch_all($items_result, MYSQLI_ASSOC);

// Get claims received
$claims_sql = "SELECT c.*, i.name as item_name, i.id as item_id, u.name as claimant_name, u.id as claimant_id
               FROM claims c 
               JOIN items i ON c.item_id = i.id 
               JOIN users u ON c.claimant_id = u.id 
               WHERE i.user_id = $user_id 
               ORDER BY c.created_at DESC";
$claims_result = mysqli_query($conn, $claims_sql);
$claims = mysqli_fetch_all($claims_result, MYSQLI_ASSOC);

// Get messages
$messages_sql = "SELECT m.*, u.name as sender_name, u.id as sender_id
                 FROM messages m 
                 JOIN users u ON m.sender_id = u.id 
                 WHERE m.receiver_id = $user_id 
                 ORDER BY m.created_at DESC 
                 LIMIT 20";
$messages_result = mysqli_query($conn, $messages_sql);
$messages = mysqli_fetch_all($messages_result, MYSQLI_ASSOC);

// Get unread notifications count
$notif_count_sql = "SELECT COUNT(*) as count FROM notifications WHERE user_id = $user_id AND is_read = FALSE";
$notif_count_result = mysqli_query($conn, $notif_count_sql);
$notif_count = mysqli_fetch_assoc($notif_count_result)['count'];

// Mark notifications as read
if ($notif_count > 0) {
    mysqli_query($conn, "UPDATE notifications SET is_read = TRUE WHERE user_id = $user_id");
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - Lost & Found</title>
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
                <a href="dashboard.php" class="active">لوحة التحكم</a>
                <a href="add_item.php">إضافة إعلان</a>
                <a href="logout.php" class="btn-logout">تسجيل الخروج</a>
            </nav>
        </div>
    </header>

    <!-- Dashboard Section -->
    <section class="dashboard-section">
        <div class="container">
            <!-- User Info -->
            <div class="dashboard-header">
                <div class="user-info">
                    <div class="user-avatar-large">
                        <i class="fas fa-user"></i>
                    </div>
                    <div>
                        <h1>مرحباً، <?php echo htmlspecialchars($_SESSION['user_name']); ?></h1>
                        <p><?php echo htmlspecialchars($_SESSION['user_email']); ?></p>
                    </div>
                </div>
                <a href="add_item.php" class="btn-add-new">
                    <i class="fas fa-plus"></i> إضافة إعلان جديد
                </a>
            </div>

            <!-- Tabs -->
            <div class="dashboard-tabs">
                <a href="?tab=items" class="<?php echo $active_tab == 'items' ? 'active' : ''; ?>">
                    <i class="fas fa-box"></i> إعلاناتي
                    <span class="count"><?php echo count($items); ?></span>
                </a>
                <a href="?tab=claims" class="<?php echo $active_tab == 'claims' ? 'active' : ''; ?>">
                    <i class="fas fa-file-alt"></i> الطلبات
                    <span class="count"><?php echo count($claims); ?></span>
                </a>
                <a href="?tab=messages" class="<?php echo $active_tab == 'messages' ? 'active' : ''; ?>">
                    <i class="fas fa-envelope"></i> الرسائل
                    <?php if (count($messages) > 0): ?>
                        <span class="count"><?php echo count($messages); ?></span>
                    <?php endif; ?>
                </a>
            </div>

            <!-- Tab Content -->
            <div class="dashboard-content">
                <!-- Items Tab -->
                <?php if ($active_tab == 'items'): ?>
                    <div class="tab-content active">
                        <h2><i class="fas fa-box"></i> إعلاناتي</h2>
                        
                        <?php if (empty($items)): ?>
                            <div class="empty-state">
                                <i class="fas fa-inbox"></i>
                                <h3>لا توجد إعلانات</h3>
                                <p>أضف إعلانك الأول للبدء</p>
                                <a href="add_item.php" class="btn-primary">إضافة إعلان</a>
                            </div>
                        <?php else: ?>
                            <div class="items-table">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>الصورة</th>
                                            <th>الاسم</th>
                                            <th>النوع</th>
                                            <th>الحالة</th>
                                            <th>التاريخ</th>
                                            <th>إجراءات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($items as $item): ?>
                                            <tr>
                                                <td>
                                                    <?php if ($item['image']): ?>
                                                        <img src="uploads/<?php echo htmlspecialchars($item['image']); ?>" alt="" class="item-thumb">
                                                    <?php else: ?>
                                                        <img src="images/no-image.png" alt="" class="item-thumb">
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                                <td>
                                                    <span class="badge <?php echo $item['type'] == 'lost' ? 'badge-lost' : 'badge-found'; ?>">
                                                        <?php echo $item['type'] == 'lost' ? 'ضائع' : 'تم العثور عليه'; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="status status-<?php echo $item['status']; ?>">
                                                        <?php
                                                        $statuses = [
                                                            'active' => 'نشط',
                                                            'claimed' => 'تم التسليم',
                                                            'archived' => 'مؤرشف'
                                                        ];
                                                        echo $statuses[$item['status']] ?? $item['status'];
                                                        ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('Y/m/d', strtotime($item['created_at'])); ?></td>
                                                <td>
                                                    <div class="action-buttons">
                                                        <a href="item_details.php?id=<?php echo $item['id']; ?>" class="btn-view">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <a href="edit_item.php?id=<?php echo $item['id']; ?>" class="btn-edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="delete_item.php?id=<?php echo $item['id']; ?>" class="btn-delete" onclick="return confirm('هل أنت متأكد؟')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Claims Tab -->
                <?php if ($active_tab == 'claims'): ?>
                    <div class="tab-content active">
                        <h2><i class="fas fa-file-alt"></i> الطلبات الواردة</h2>
                        
                        <?php if (empty($claims)): ?>
                            <div class="empty-state">
                                <i class="fas fa-inbox"></i>
                                <h3>لا توجد طلبات</h3>
                                <p>لم يتقدم أحد بطلب للإعلانات الخاصة بك</p>
                            </div>
                        <?php else: ?>
                            <div class="claims-list">
                                <?php foreach ($claims as $claim): ?>
                                    <div class="claim-card">
                                        <div class="claim-header">
                                            <div class="claim-user">
                                                <i class="fas fa-user"></i>
                                                <span><?php echo htmlspecialchars($claim['claimant_name']); ?></span>
                                            </div>
                                            <span class="claim-status <?php echo $claim['status']; ?>">
                                                <?php
                                                $claim_statuses = [
                                                    'pending' => 'قيد الانتظار',
                                                    'approved' => 'مقبول',
                                                    'rejected' => 'مرفوض'
                                                ];
                                                echo $claim_statuses[$claim['status']] ?? $claim['status'];
                                                ?>
                                            </span>
                                        </div>
                                        <div class="claim-item">
                                            <strong>للإعلان:</strong> 
                                            <a href="item_details.php?id=<?php echo $claim['item_id']; ?>">
                                                <?php echo htmlspecialchars($claim['item_name']); ?>
                                            </a>
                                        </div>
                                        <div class="claim-answers">
                                            <strong>الإجابات:</strong>
                                            <?php
                                            $answers = json_decode($claim['answers'], true);
                                            if ($answers):
                                                foreach ($answers as $question => $answer):
                                            ?>
                                                <div class="answer-item">
                                                    <span class="question"><?php echo htmlspecialchars($question); ?>:</span>
                                                    <span class="answer"><?php echo htmlspecialchars($answer); ?></span>
                                                </div>
                                            <?php 
                                                endforeach;
                                            endif;
                                            ?>
                                        </div>
                                        <?php if ($claim['status'] == 'pending'): ?>
                                            <div class="claim-actions">
                                                <form method="POST" style="display:inline;">
                                                    <input type="hidden" name="claim_id" value="<?php echo $claim['id']; ?>">
                                                    <input type="hidden" name="action" value="approve">
                                                    <button type="submit" class="btn-approve">
                                                        <i class="fas fa-check"></i> قبول
                                                    </button>
                                                </form>
                                                <form method="POST" style="display:inline;">
                                                    <input type="hidden" name="claim_id" value="<?php echo $claim['id']; ?>">
                                                    <input type="hidden" name="action" value="reject">
                                                    <button type="submit" class="btn-reject">
                                                        <i class="fas fa-times"></i> رفض
                                                    </button>
                                                </form>
                                                <a href="chat.php?user_id=<?php echo $claim['claimant_id']; ?>&item_id=<?php echo $claim['item_id']; ?>" class="btn-chat">
                                                    <i class="fas fa-comments"></i> محادثة
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Messages Tab -->
                <?php if ($active_tab == 'messages'): ?>
                    <div class="tab-content active">
                        <h2><i class="fas fa-envelope"></i> الرسائل</h2>
                        
                        <?php if (empty($messages)): ?>
                            <div class="empty-state">
                                <i class="fas fa-inbox"></i>
                                <h3>لا توجد رسائل</h3>
                                <p>لم تتلقى أي رسائل بعد</p>
                            </div>
                        <?php else: ?>
                            <div class="messages-list">
                                <?php foreach ($messages as $msg): ?>
                                    <div class="message-item <?php echo $msg['is_read'] ? '' : 'unread'; ?>">
                                        <div class="message-sender">
                                            <i class="fas fa-user"></i>
                                            <strong><?php echo htmlspecialchars($msg['sender_name']); ?></strong>
                                        </div>
                                        <p class="message-preview"><?php echo htmlspecialchars($msg['message']); ?></p>
                                        <div class="message-footer">
                                            <span class="message-date"><?php echo date('Y/m/d H:i', strtotime($msg['created_at'])); ?></span>
                                            <a href="chat.php?user_id=<?php echo $msg['sender_id']; ?><?php echo $msg['item_id'] ? '&item_id=' . $msg['item_id'] : ''; ?>" class="btn-reply">
                                                <i class="fas fa-reply"></i> رد
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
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
