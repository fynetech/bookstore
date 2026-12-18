<?php
require 'config.php';

$error = '';
$f = ['username' => '', 'first_name' => '', 'last_name' => '', 'email' => '', 'phone' => '', 'address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $v) $f[$k] = trim($_POST[$k] ?? '');
    $password = $_POST['password'] ?? '';

    if (in_array('', $f, true) || $password === '') {
        $error = 'All fields are required.';
    } elseif (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid e-mail address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, first_name, last_name, email, phone, address, role)
                                   VALUES (?, ?, ?, ?, ?, ?, ?, \'customer\')');
            $stmt->execute([$f['username'], password_hash($password, PASSWORD_DEFAULT), $f['first_name'],
                            $f['last_name'], $f['email'], $f['phone'], $f['address']]);
            header('Location: login.php?registered=1');
            exit;
        } catch (PDOException $ex) {
            $error = $ex->getCode() == 23000 ? 'Username or e-mail is already registered.' : db_error($ex);
        }
    }
}

page_header('Customer Registration');
show_messages($error);
?>
<form method="post" class="box">
    <label>Username</label>      <input name="username" value="<?= e($f['username']) ?>" required>
    <label>Password</label>      <input type="password" name="password" required>
    <label>First name</label>    <input name="first_name" value="<?= e($f['first_name']) ?>" required>
    <label>Last name</label>     <input name="last_name" value="<?= e($f['last_name']) ?>" required>
    <label>E-mail</label>        <input type="email" name="email" value="<?= e($f['email']) ?>" required>
    <label>Phone</label>         <input name="phone" value="<?= e($f['phone']) ?>" required>
    <label>Shipping address</label> <input name="address" value="<?= e($f['address']) ?>" required>
    <br><button type="submit">Register</button>
</form>
<?php page_footer();
