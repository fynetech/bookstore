<?php
require 'config.php';
require_customer();

$uid = $_SESSION['user_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Demonstration-only card validation. Card details are NEVER stored.
    $card   = preg_replace('/\s+/', '', $_POST['card_number'] ?? '');
    $expiry = $_POST['expiry'] ?? '';   // format YYYY-MM

    if (!preg_match('/^\d{16}$/', $card)) {
        $error = 'Credit card number must be 16 digits.';
    } elseif (!preg_match('/^(\d{4})-(\d{2})$/', $expiry, $m) || $m[2] < 1 || $m[2] > 12) {
        $error = 'Invalid expiry date.';
    } elseif (sprintf('%04d-%02d', $m[1], $m[2]) < date('Y-m')) {
        $error = 'The credit card has expired.';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT c.isbn, c.quantity, b.price
                                   FROM cart_item c JOIN book b ON b.isbn = c.isbn
                                   WHERE c.user_id = ? FOR UPDATE');
            $stmt->execute([$uid]);
            $items = $stmt->fetchAll();
            if (!$items) throw new Exception('Your cart is empty.');

            $pdo->prepare('INSERT INTO sales_order (user_id, order_date) VALUES (?, NOW())')->execute([$uid]);
            $orderId = $pdo->lastInsertId();

            $addItem   = $pdo->prepare('INSERT INTO sales_order_item (order_id, isbn, quantity, unit_price) VALUES (?, ?, ?, ?)');
            $takeStock = $pdo->prepare('UPDATE book SET stock = stock - ? WHERE isbn = ?');
            $total = 0;
            foreach ($items as $i) {
                $addItem->execute([$orderId, $i['isbn'], $i['quantity'], $i['price']]);
                // The BEFORE UPDATE trigger rejects the sale if stock would become negative;
                // the AFTER UPDATE trigger places a publisher order if stock falls below threshold.
                $takeStock->execute([$i['quantity'], $i['isbn']]);
                $total += $i['quantity'] * $i['price'];
            }

            $pdo->prepare('UPDATE sales_order SET total_price = ? WHERE order_id = ?')->execute([$total, $orderId]);
            $pdo->prepare('DELETE FROM cart_item WHERE user_id = ?')->execute([$uid]);

            $pdo->commit();
            header('Location: orders.php?done=' . $orderId);
            exit;
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $error = 'Checkout failed: ' . db_error($ex);
        } catch (Exception $ex) {
            $pdo->rollBack();
            $error = $ex->getMessage();
        }
    }
}

$stmt = $pdo->prepare('SELECT SUM(c.quantity * b.price) FROM cart_item c JOIN book b ON b.isbn = c.isbn WHERE c.user_id = ?');
$stmt->execute([$uid]);
$total = $stmt->fetchColumn();

page_header('Checkout');
show_messages($error);
if (!$total): ?>
    <p>Your cart is empty. <a href="search.php">Search for books</a>.</p>
<?php else: ?>
<p>Order total: <strong><?= number_format($total, 2) ?></strong></p>
<form method="post" class="box">
    <label>Credit card number</label>
    <input name="card_number" placeholder="16 digits" maxlength="19" required>
    <label>Expiry date</label>
    <input type="month" name="expiry" required>
    <br><button type="submit">Confirm purchase</button>
</form>
<p class="muted">Demo only: any 16-digit number with a future expiry date is accepted. Card details are not stored.</p>
<?php endif;
page_footer();
