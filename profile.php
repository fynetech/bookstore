<?php
require 'config.php';
require_login();

$error = $success = '';
$uid = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = [];
    foreach (['first_name', 'last_name', 'email', 'phone', 'address'] as $k) $f[$k] = trim($_POST[$k] ?? '');
    $password = $_POST['password'] ?? '';

    if (in_array('', $f, true)) {
        $error = 'All fields except the new password are required.';
    } elseif (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid e-mail address.';
    } elseif ($password !== '' && strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        try {
            $stmt = $pdo->prepare('UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, address = ? WHERE user_id = ?');
            $stmt->execute([$f['first_name'], $f['last_name'], $f['email'], $f['phone'], $f['address'], $uid]);
            if ($password !== '') {
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $uid]);
            }
            $success = 'Profile updated.';
        } catch (PDOException $ex) {
            $error = $ex->getCode() == 23000 ? 'That e-mail is already used by another account.' : db_error($ex);
        }
    }
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
$stmt->execute([$uid]);
$u = $stmt->fetch();

page_header('My Profile');
show_messages($error, $success);
?>
<form method="post" class="box">
    <label>Username</label>      <input value="<?= e($u['username']) ?>" disabled>
    <label>First name</label>    <input name="first_name" value="<?= e($u['first_name']) ?>" required>
    <label>Last name</label>     <input name="last_name" value="<?= e($u['last_name']) ?>" required>
    <label>E-mail</label>        <input type="email" name="email" value="<?= e($u['email']) ?>" required>
    <label>Phone</label>         <input name="phone" value="<?= e($u['phone']) ?>" required>
    <label>Shipping address</label> <input name="address" value="<?= e($u['address']) ?>" required>
    <label>New password <span class="muted">(leave empty to keep current)</span></label>
    <input type="password" name="password">
    <br><button type="submit">Save changes</button>
</form>
<?php page_footer();
