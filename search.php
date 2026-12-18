<?php
require 'config.php';
require_login();

$isAdmin = $_SESSION['role'] === 'admin';
$s = [];
foreach (['isbn', 'title', 'author', 'publisher', 'category'] as $k) $s[$k] = trim($_GET[$k] ?? '');

// Build the WHERE clause from the filled-in criteria (all optional, combined with AND)
$where = [];
$params = [];
if ($s['isbn'] !== '')      { $where[] = 'b.isbn = ?';         $params[] = $s['isbn']; }
if ($s['title'] !== '')     { $where[] = 'b.title LIKE ?';     $params[] = '%' . $s['title'] . '%'; }
if ($s['publisher'] !== '') { $where[] = 'p.name LIKE ?';      $params[] = '%' . $s['publisher'] . '%'; }
if ($s['category'] !== '')  { $where[] = 'b.category = ?';     $params[] = $s['category']; }
if ($s['author'] !== '') {
    $where[] = 'EXISTS (SELECT 1 FROM book_author x WHERE x.isbn = b.isbn AND x.author_name LIKE ?)';
    $params[] = '%' . $s['author'] . '%';
}

$sql = "SELECT b.*, p.name AS publisher_name,
               GROUP_CONCAT(a.author_name ORDER BY a.author_name SEPARATOR ', ') AS authors
        FROM book b
        JOIN publisher p ON p.publisher_id = b.publisher_id
        LEFT JOIN book_author a ON a.isbn = b.isbn"
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' GROUP BY b.isbn ORDER BY b.title';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

page_header('Search Books');
show_messages($_GET['error'] ?? '', $_GET['msg'] ?? '');
?>
<form method="get" class="search">
    <input name="isbn" placeholder="ISBN" value="<?= e($s['isbn']) ?>">
    <input name="title" placeholder="Title" value="<?= e($s['title']) ?>">
    <input name="author" placeholder="Author" value="<?= e($s['author']) ?>">
    <input name="publisher" placeholder="Publisher" value="<?= e($s['publisher']) ?>">
    <select name="category">
        <option value="">All categories</option>
        <?php foreach (CATEGORIES as $c): ?>
            <option <?= $s['category'] === $c ? 'selected' : '' ?>><?= $c ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Search</button>
    <a href="search.php">Clear</a>
</form>

<p class="muted"><?= count($books) ?> book(s) found.</p>
<table>
    <tr>
        <th>ISBN</th><th>Title</th><th>Author(s)</th><th>Publisher</th><th>Year</th>
        <th>Category</th><th>Price</th><th>Availability</th><th></th>
    </tr>
    <?php foreach ($books as $b): ?>
    <tr>
        <td><?= e($b['isbn']) ?></td>
        <td><?= e($b['title']) ?></td>
        <td><?= e($b['authors']) ?></td>
        <td><?= e($b['publisher_name']) ?></td>
        <td><?= e($b['pub_year']) ?></td>
        <td><?= e($b['category']) ?></td>
        <td><?= e($b['price']) ?></td>
        <td><?= $b['stock'] > 0 ? 'In stock (' . (int)$b['stock'] . ')' : 'Out of stock' ?>
            <?= $isAdmin ? '<br><span class="muted">threshold ' . (int)$b['threshold'] . '</span>' : '' ?></td>
        <td>
        <?php if ($isAdmin): ?>
            <a href="admin_book.php?isbn=<?= urlencode($b['isbn']) ?>">Edit</a>
        <?php elseif ($b['stock'] > 0): ?>
            <form method="post" action="cart.php" class="inline">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="isbn" value="<?= e($b['isbn']) ?>">
                <input type="number" name="quantity" value="1" min="1" max="<?= (int)$b['stock'] ?>" style="width:50px">
                <button type="submit">Add to cart</button>
            </form>
        <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<?php page_footer();
