<?php
require_once 'config/database.php';
require_once 'config/auth.php';
// Redirect if not logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = getCurrentUserId();
$receiver_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$item_id = isset($_GET['item_id']) ? (int)$_GET['item_id'] : 0;

$error = '';

// Get receiver info
$receiver_sql = "SELECT id, name FROM users WHERE id = $receiver_id";
$receiver_result = mysqli_query($conn, $receiver_sql);

if (mysqli_num_rows($receiver_result) == 0) {
    redirect('dashboard.php');
}

$receiver = mysqli_fetch_assoc($receiver_result);

// Handle sending message
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['message'])) {
    $message = sanitize($conn, $_POST['message'] ?? '');

    if (!empty($message)) {
        $insert_sql = "INSERT INTO messages (sender_id, receiver_id, item_id, message) VALUES ($user_id, $receiver_id, " . ($item_id > 0 ? $item_id : "NULL") . ", '$message')";

        if (mysqli_query($conn, $insert_sql)) {
            // Create notification
            $notif_sql = "INSERT INTO notifications (user_id, type, title, message, link) 
                          VALUES ($receiver_id, 'new_message', 'رسالة جديدة', 
                          '" . htmlspecialchars($_SESSION['user_name']) . " أرسل لك رسالة', 
                          'chat.php?user_id=$user_id')";
            mysqli_query($conn, $notif_sql);
        }
    }
}

// Mark messages as read
$update_read = "UPDATE messages SET is_read = TRUE WHERE sender_id = $receiver_id AND receiver_id = $user_id";
mysqli_query($conn, $update_read);

// Get messages
$messages_sql = "SELECT m.*, u.name as sender_name 
                 FROM messages m 
                 JOIN users u ON m.sender_id = u.id 
                 WHERE (m.sender_id = $user_id AND m.receiver_id = $receiver_id) 
                 OR (m.sender_id = $receiver_id AND m.receiver_id = $user_id)
                 ORDER BY m.created_at ASC";
$messages_result = mysqli_query($conn, $messages_sql);
$messages = mysqli_fetch_all($messages_result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الدردشة - Lost & Found</title>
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

    <!-- Chat Section -->
    <section class="chat-section">
        <div class="container">
            <div class="chat-container">
                <div class="chat-header">
                    <a href="dashboard.php" class="back-link">
                        <i class="fas fa-arrow-right"></i> العودة
                    </a>
                    <div class="chat-user-info">
                        <div class="user-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <div>
                            <h3><?php echo htmlspecialchars($receiver['name']); ?></h3>
                            <span class="status online">متصل</span>
                        </div>
                    </div>
                    <?php if ($item_id > 0): ?>
                        <?php
                        $item_sql = "SELECT * FROM items WHERE id = $item_id";
                        $item_result = mysqli_query($conn, $item_sql);
                        if (mysqli_num_rows($item_result) > 0):
                            $chat_item = mysqli_fetch_assoc($item_result);
                        ?>
                            <a href="item_details.php?id=<?php echo $item_id; ?>" class="chat-item-link">
                                <i class="fas fa-link"></i> <?php echo htmlspecialchars($chat_item['name']); ?>
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <div class="chat-messages" id="chatMessages">
                    <?php if (empty($messages)): ?>
                        <div class="no-messages">
                            <i class="fas fa-comments"></i>
                            <p>لا توجد رسائل بعد</p>
                            <p>ابدأ المحادثة الآن</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($messages as $msg): ?>
                            <div class="message <?php echo $msg['sender_id'] == $user_id ? 'sent' : 'received'; ?>">
                                <div class="message-content">
                                    <p><?php echo nl2br(htmlspecialchars($msg['message'])); ?></p>
                                    <span class="message-time">
                                        <?php echo date('H:i', strtotime($msg['created_at'])); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <form action="chat.php?user_id=<?php echo $receiver_id; ?>&item_id=<?php echo $item_id; ?>" method="POST" class="chat-form">
                    <input type="text" name="message" placeholder="اكتب رسالتك..." class="message-input" required>
                    <button type="submit" class="send-button">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </form>
            </div>
        </div>
    </section>

    <script>
        // Auto scroll to bottom
        const chatMessages = document.getElementById('chatMessages');
        chatMessages.scrollTop = chatMessages.scrollHeight;

        // Auto refresh every 5 seconds
        setInterval(() => {
            location.reload();
        }, 5000);
    </script>
</body>
</html>
