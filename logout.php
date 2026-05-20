<?php
require_once 'includes/config.php';
if (isLoggedIn()) {
    logActivity('logout', 'Logout: ' . ($_SESSION['user_nama'] ?? ''));
}
session_destroy();
header('Location: index.php');
exit;
