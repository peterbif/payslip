<?php
// set_theme_cookie.php
if (isset($_GET['theme']) && in_array($_GET['theme'], ['light', 'dark'])) {
    setcookie('theme', $_GET['theme'], time() + (365 * 24 * 60 * 60), '/');
    $_SESSION['theme'] = $_GET['theme'];
}
header('Location: ' . $_SERVER['HTTP_REFERER'] ?? 'dashboard.php');
exit;