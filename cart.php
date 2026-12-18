<?php
require 'config.php';
require_customer();

$uid = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isbn = $_POST['isbn'] ?? '';

    if (($_POST['action'] ?? '') === 'add') {
        $qty = (int)($_POST['quantity'] ?? 0);
        $stmt = $pdo->prepare('SELECT b.stock, COALESCE(c.quantity, 0) AS in_cart
                               FROM book b LEFT JOIN cart_item c ON c.isbn = b.isbn AND c.user_id = ?
                               WHERE b.isbn = ?');
        $stmt->execute([$uid, $isbn]);
        $row = $stmt->fetch();

        if (!$row || $qty < 1) {
            $err = 'Invalid book or quantity.';
        } elseif ($row['in_cart'] + $qty > $row['stock']) {
            $err = 'Only ' . $row['stock'] . ' copies are in stock.';
        } else {
            $pdo->prepare('INSERT INTO cart_item (user_id, isbn, quantity) VALUES (?, ?, ?)
                           ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)')
                ->execute([$uid, $isbn, $qty]);
            header('Location: search.php?msg=' . urlencode('Book added to cart.'));
            exit;
        }
        header('Location: search.php?error=' . urlencode($err));
        exit;
    }

    if (($_POST['action'] ?? '') === 'remove') {
        $pdo->prepare('DELETE FROM cart_item WHERE user_id = ? AND isbn = ?')->execute([$uid, $isbn]);
        header('Location: cart.php');
        exit;
    }
}

$stmt = $pdo->prepare('SELECT c.isbn, c.quantity, b.title, b.price, c.quantity * b.price AS subtotal
                       FROM cart_item c JOIN book b ON b.isbn = c.isbn
                       WHERE c.user_id = ? ORDER BY b.title');
$stmt->execute([$uid]);
$items = $stmt->fetchAll();
$total = array_sum(array_column($items, 'subtotal'));

page_header('Shopping Cart');
if (!$items): ?>
    <p>Your cart is empty. <a href="search.php">Search for books</a>.</p>
<?php else: ?>
<table>
    <tr><th>ISBN</th><th>Title</th><th>Unit price</th><th>Quantity</th><th>Subtotal</th><th></th></tr>
    <?php foreach ($items as $i): ?>
    <tr>
        <td><?= e($i['isbn']) ?></td>
        <td><?= e($i['title']) ?></td>
        <td><?= e($i['price']) ?></td>
        <td><?= (int)$i['quantity'] ?></td>
        <td><?= number_format($i['subtotal'], 2) ?></td>
        <td>
            <form method="post" class="inline">
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="isbn" value="<?= e($i['isbn']) ?>">
                <button type="submit">Remove</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    <tr><th colspan="4">Total</th><th colspan="2"><?= number_format($total, 2) ?></th></tr>
</table>
<p><a href="checkout.php"><button type="button">Proceed to checkout</button></a></p>
<?php endif;
page_footer();
