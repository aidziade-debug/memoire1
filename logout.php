<?php
require_once 'config/database.php';
require_once 'config/auth.php';
// Destroy session
session_destroy();

// Redirect to home page
redirect('index.php');
?>
