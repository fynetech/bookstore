<?php
require 'config.php';
require_admin();

// a) Total sales in a time period
$start = $_GET['start'] ?? date('Y-m-01', strtotime('-1 month'));
$end   = $_GET['end']   ?? date('Y-m-d');
$stmt = $pdo->prepare('SELECT COALESCE(SUM(i.quantity), 0) AS books_sold,
                              COALESCE(SUM(i.quantity * i.unit_price), 0) AS total_price,
                              COUNT(DISTINCT o.order_id) AS num_orders
                       FROM sales_order o JOIN sales_order_item i ON i.order_id = o.order_id
                       WHERE DATE(o.order_date) BETWEEN ? AND ?');
$stmt->execute([$start, $end]);
$sales = $stmt->fetch();

// b) Top 5 customers in the last 3 months
$topCustomers = $pdo->query('SELECT u.username, u.first_name, u.last_name, u.email,
                                    COUNT(o.order_id) AS num_orders, SUM(o.total_price) AS total_spent
                             FROM sales_order o JOIN users u ON u.user_id = o.user_id
                             WHERE o.order_date >= NOW() - INTERVAL 3 MONTH
                             GROUP BY u.user_id
                             ORDER BY total_spent DESC
                             LIMIT 5')->fetchAll();

// c) Top 3 selling books in a category
$category = in_array($_GET['category'] ?? '', CATEGORIES, true) ? $_GET['category'] : 'Science';
$stmt = $pdo->prepare('SELECT b.isbn, b.title, SUM(i.quantity) AS copies_sold
                       FROM sales_order_item i JOIN book b ON b.isbn = i.isbn
                       WHERE b.category = ?
                       GROUP BY b.isbn
                       ORDER BY copies_sold DESC
                       LIMIT 3');
$stmt->execute([$category]);
$topBooks = $stmt->fetchAll();

// d) Number of times a specific book was ordered from its publisher
$books = $pdo->query('SELECT isbn, title FROM book ORDER BY title')->fetchAll();
$orderIsbn = $_GET['order_isbn'] ?? $books[0]['isbn'];
$stmt = $pdo->prepare('SELECT b.title, COUNT(o.order_id) AS times_ordered, COALESCE(SUM(o.quantity), 0) AS total_qty
                       FROM book b LEFT JOIN publisher_order o ON o.isbn = b.isbn
                       WHERE b.isbn = ? GROUP BY b.isbn');
$stmt->execute([$orderIsbn]);
$bookOrders = $stmt->fetch();

// e) Pending publisher orders
$pending = $pdo->query("SELECT o.order_id, o.isbn, b.title, o.quantity, o.order_date
                        FROM publisher_order o JOIN book b ON b.isbn = o.isbn
                        WHERE o.status = 'Pending' ORDER BY o.order_date")->fetchAll();

page_header('System Reports');
?>
<h2>a) Total sales in a time period</h2>
<form method="get" class="search">
    From <input type="date" name="start" value="<?= e($start) ?>">
    To <input type="date" name="end" value="<?= e($end) ?>">
    <button type="submit">Show</button>
</form>
<table>
    <tr><th>Orders</th><th>Total books sold</th><th>Total price</th></tr>
    <tr><td><?= $sales['num_orders'] ?></td><td><?= $sales['books_sold'] ?></td><td><?= number_format($sales['total_price'], 2) ?></td></tr>
</table>

<h2>b) Top 5 customers (last 3 months)</h2>
<table>
    <tr><th>#</th><th>Username</th><th>Name</th><th>E-mail</th><th>Orders</th><th>Total purchase amount</th></tr>
    <?php foreach ($topCustomers as $n => $c): ?>
    <tr><td><?= $n + 1 ?></td><td><?= e($c['username']) ?></td><td><?= e($c['first_name'] . ' ' . $c['last_name']) ?></td>
        <td><?= e($c['email']) ?></td><td><?= $c['num_orders'] ?></td><td><?= number_format($c['total_spent'], 2) ?></td></tr>
    <?php endforeach; ?>
</table>

<h2>c) Top 3 selling books in a category</h2>
<form method="get" class="search">
    <select name="category">
        <?php foreach (CATEGORIES as $c): ?>
            <option <?= $c === $category ? 'selected' : '' ?>><?= $c ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Show</button>
</form>
<table>
    <tr><th>#</th><th>ISBN</th><th>Title</th><th>Copies sold</th></tr>
    <?php foreach ($topBooks as $n => $b): ?>
    <tr><td><?= $n + 1 ?></td><td><?= e($b['isbn']) ?></td><td><?= e($b['title']) ?></td><td><?= $b['copies_sold'] ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$topBooks): ?><tr><td colspan="4">No sales in this category.</td></tr><?php endif; ?>
</table>

<h2>d) Number of times a book was ordered from its publisher</h2>
<form method="get" class="search">
    <select name="order_isbn">
        <?php foreach ($books as $b): ?>
            <option value="<?= e($b['isbn']) ?>" <?= $b['isbn'] === $orderIsbn ? 'selected' : '' ?>><?= e($b['title']) ?> (<?= e($b['isbn']) ?>)</option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Show</button>
</form>
<?php if ($bookOrders): ?>
<table>
    <tr><th>Book</th><th>Times ordered</th><th>Total quantity ordered</th></tr>
    <tr><td><?= e($bookOrders['title']) ?></td><td><?= $bookOrders['times_ordered'] ?></td><td><?= $bookOrders['total_qty'] ?></td></tr>
</table>
<?php endif; ?>

<h2>e) Pending (unconfirmed) publisher orders</h2>
<table>
    <tr><th>Order ID</th><th>ISBN</th><th>Title</th><th>Quantity</th><th>Order date</th></tr>
    <?php foreach ($pending as $o): ?>
    <tr><td><?= $o['order_id'] ?></td><td><?= e($o['isbn']) ?></td><td><?= e($o['title']) ?></td>
        <td><?= $o['quantity'] ?></td><td><?= e($o['order_date']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$pending): ?><tr><td colspan="5">No pending orders.</td></tr><?php endif; ?>
</table>
<?php page_footer();
