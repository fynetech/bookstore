<?php
// Database connection settings (XAMPP defaults: user root, empty password)
$DB_HOST = 'localhost';
$DB_NAME = 'bookstore';
$DB_USER = 'root';
$DB_PASS = '';

session_start();

$pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

const CATEGORIES = ['Science', 'Art', 'Religion', 'History', 'Geography'];

// Escape output for HTML
function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// Message raised by a trigger (SIGNAL) or a constraint
function db_error(PDOException $ex) {
    return $ex->errorInfo[2] ?? $ex->getMessage();
}

function require_login() {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function require_admin() {
    require_login();
    if ($_SESSION['role'] !== 'admin') {
        header('Location: search.php');
        exit;
    }
}

function require_customer() {
    require_login();
    if ($_SESSION['role'] !== 'customer') {
        header('Location: search.php');
        exit;
    }
}

function page_header($title) {
    ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title><?= e($title) ?> - Bookstore</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav>
    <strong>Online Bookstore</strong>
    <?php if (!empty($_SESSION['user_id'])): ?>
        <a href="search.php">Search Books</a>
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="admin_book.php">Add Book</a>
            <a href="admin_orders.php">Publisher Orders</a>
            <a href="admin_reports.php">Reports</a>
        <?php else: ?>
            <a href="cart.php">Cart</a>
            <a href="orders.php">My Orders</a>
        <?php endif; ?>
        <a href="profile.php">Profile</a>
        <a href="logout.php">Logout (<?= e($_SESSION['username']) ?>)</a>
    <?php else: ?>
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
    <?php endif; ?>
</nav>
<main>
<h1><?= e($title) ?></h1>
    <?php
}

function page_footer() {
    echo "</main>\n</body>\n</html>\n";
}

function show_messages($error, $success = '') {
    if ($error)   echo '<p class="error">' . e($error) . '</p>';
    if ($success) echo '<p class="success">' . e($success) . '</p>';
}
