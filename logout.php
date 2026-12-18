<?php
require 'config.php';

// Logging out removes all items in the current cart
if (!empty($_SESSION['user_id'])) {
    $pdo->prepare('DELETE FROM cart_item WHERE user_id = ?')->execute([$_SESSION['user_id']]);
}
$_SESSION = [];
session_destroy();
header('Location: login.php');
