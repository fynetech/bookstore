<?php
require 'config.php';
require_customer();

$stmt = $pdo->prepare('SELECT o.order_id, o.order_date, o.total_price, i.isbn, b.title, i.quantity, i.unit_price
                       FROM sales_order o
                       JOIN sales_order_item i ON i.order_id = o.order_id
                       JOIN book b ON b.isbn = i.isbn
                       WHERE o.user_id = ?
                       ORDER BY o.order_date DESC, o.order_id DESC, b.title');
$stmt->execute([$_SESSION['user_id']]);

// Group the rows by order
$orders = [];
foreach ($stmt as $r) {
    $orders[$r['order_id']]['date']  = $r['order_date'];
    $orders[$r['order_id']]['total'] = $r['total_price'];
    $orders[$r['order_id']]['items'][] = $r;
}

page_header('My Past Orders');
show_messages('', isset($_GET['done']) ? 'Purchase completed. Order #' . (int)$_GET['done'] . ' was placed.' : '');
if (!$orders) echo '<p>You have no orders yet.</p>';

foreach ($orders as $id => $o): ?>
    <h2>Order #<?= $id ?> &mdash; <?= e($o['date']) ?></h2>
    <table>
        <tr><th>ISBN</th><th>Title</th><th>Quantity</th><th>Unit price</th><th>Subtotal</th></tr>
        <?php foreach ($o['items'] as $i): ?>
        <tr>
            <td><?= e($i['isbn']) ?></td>
            <td><?= e($i['title']) ?></td>
            <td><?= (int)$i['quantity'] ?></td>
            <td><?= e($i['unit_price']) ?></td>
            <td><?= number_format($i['quantity'] * $i['unit_price'], 2) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr><th colspan="4">Order total</th><th><?= e($o['total']) ?></th></tr>
    </table>
<?php endforeach;
page_footer();
