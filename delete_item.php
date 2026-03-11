<?php
require_once 'config/database.php';
require_once 'config/auth.php';
// Redirect if not logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

$item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = getCurrentUserId();

if ($item_id > 0) {
    // Get item to delete its image
    $sql = "SELECT image FROM items WHERE id = $item_id AND user_id = $user_id";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) > 0) {
        $item = mysqli_fetch_assoc($result);
        
        // Delete image file
        if ($item['image'] && file_exists('uploads/' . $item['image'])) {
            unlink('uploads/' . $item['image']);
        }

        // Delete item (will cascade to related tables)
        $delete_sql = "DELETE FROM items WHERE id = $item_id AND user_id = $user_id";
        mysqli_query($conn, $delete_sql);
    }
}

redirect('dashboard.php');
?>
