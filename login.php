<?php
require 'config.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare('SELECT user_id, username, password_hash, role FROM users WHERE username = ?');
    $stmt->execute([trim($_POST['username'] ?? '')]);
    $user = $stmt->fetch();

    if ($user && password_verify($_POST['password'] ?? '', $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']  = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role']     = $user['role'];
        header('Location: search.php');
        exit;
    }
    $error = 'Invalid username or password.';
}

page_header('Login');
show_messages($error, isset($_GET['registered']) ? 'Account created. Please log in.' : '');
?>
<form method="post" class="box">
    <label>Username</label>
    <input name="username" required>
    <label>Password</label>
    <input type="password" name="password" required>
    <br><button type="submit">Login</button>
</form>
<p class="muted">New customer? <a href="register.php">Create an account</a>.</p>
<?php page_footer();
