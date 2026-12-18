<?php
require 'config.php';
require_admin();

$error = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Confirming an order fires a trigger that adds the ordered quantity to the book's stock
    try {
        $stmt = $pdo->prepare("UPDATE publisher_order SET status = 'Confirmed' WHERE order_id = ? AND status = 'Pending'");
        $stmt->execute([(int)$_POST['order_id']]);
        $success = $stmt->rowCount() ? 'Order confirmed and stock updated.' : 'Order was already confirmed.';
    } catch (PDOException $ex) {
        $error = db_error($ex);
    }
}

$orders = $pdo->query('SELECT o.*, b.title, b.stock, p.name AS publisher_name
                       FROM publisher_order o
                       JOIN book b ON b.isbn = o.isbn
                       JOIN publisher p ON p.publisher_id = b.publisher_id
                       ORDER BY o.status = \'Confirmed\', o.order_date DESC')->fetchAll();

page_header('Publisher Orders');
show_messages($error, $success);
?>
<p class="muted">Orders are placed automatically (20 copies) when a book's stock drops below its threshold.</p>
<table>
    <tr><th>Order ID</th><th>ISBN</th><th>Title</th><th>Publisher</th><th>Quantity</th>
        <th>Order date</th><th>Current stock</th><th>Status</th><th></th></tr>
    <?php foreach ($orders as $o): ?>
    <tr>
        <td><?= $o['order_id'] ?></td>
        <td><?= e($o['isbn']) ?></td>
        <td><?= e($o['title']) ?></td>
        <td><?= e($o['publisher_name']) ?></td>
        <td><?= $o['quantity'] ?></td>
        <td><?= e($o['order_date']) ?></td>
        <td><?= $o['stock'] ?></td>
        <td><?= $o['status'] ?></td>
        <td>
            <?php if ($o['status'] === 'Pending'): ?>
            <form method="post" class="inline">
                <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                <button type="submit">Confirm</button>
            </form>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<?php page_footer();
