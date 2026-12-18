<?php
require 'config.php';
require_admin();

// Edit mode when ?isbn= is given (book chosen from the search page), otherwise add mode
$editIsbn = $_GET['isbn'] ?? '';
$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'sell') {
    // Admin records copies sold: stock is reduced; the trigger blocks negative stock
    try {
        $pdo->prepare('UPDATE book SET stock = stock - ? WHERE isbn = ?')
            ->execute([max(0, (int)$_POST['sold']), $editIsbn]);
        $success = 'Stock updated.';
    } catch (PDOException $ex) {
        $error = db_error($ex);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $b = [];
    foreach (['isbn', 'title', 'authors', 'publisher_id', 'pub_year', 'price', 'category', 'stock', 'threshold'] as $k) {
        $b[$k] = trim($_POST[$k] ?? '');
    }
    if ($editIsbn !== '') $b['isbn'] = $editIsbn;
    $authors = array_unique(array_filter(array_map('trim', explode(',', $b['authors']))));

    if (!preg_match('/^\d{10}(\d{3})?$/', $b['isbn'])) {
        $error = 'ISBN must be 10 or 13 digits.';
    } elseif ($b['title'] === '' || !$authors) {
        $error = 'Title and at least one author are required.';
    } elseif (!in_array($b['category'], CATEGORIES, true)) {
        $error = 'Invalid category.';
    } elseif (!ctype_digit($b['pub_year']) || $b['pub_year'] < 1000 || $b['pub_year'] > date('Y')) {
        $error = 'Invalid publication year.';
    } elseif (!is_numeric($b['price']) || $b['price'] <= 0) {
        $error = 'Price must be a positive number.';
    } elseif (!preg_match('/^-?\d+$/', $b['stock']) || !ctype_digit($b['threshold'])) {
        $error = 'Stock and threshold must be whole numbers.';
    } elseif ($editIsbn === '' && $b['stock'] < 0) {
        $error = 'Initial stock cannot be negative.';
    } else {
        try {
            $pdo->beginTransaction();
            if ($editIsbn === '') {
                $pdo->prepare('INSERT INTO book (isbn, title, publisher_id, pub_year, price, category, stock, threshold)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$b['isbn'], $b['title'], $b['publisher_id'], $b['pub_year'], $b['price'],
                               $b['category'], $b['stock'], $b['threshold']]);
            } else {
                $pdo->prepare('UPDATE book SET title = ?, publisher_id = ?, pub_year = ?, price = ?, category = ?,
                                               stock = ?, threshold = ? WHERE isbn = ?')
                    ->execute([$b['title'], $b['publisher_id'], $b['pub_year'], $b['price'], $b['category'],
                               $b['stock'], $b['threshold'], $b['isbn']]);
                $pdo->prepare('DELETE FROM book_author WHERE isbn = ?')->execute([$b['isbn']]);
            }
            $addAuthor = $pdo->prepare('INSERT INTO book_author (isbn, author_name) VALUES (?, ?)');
            foreach ($authors as $a) $addAuthor->execute([$b['isbn'], $a]);
            $pdo->commit();

            if ($editIsbn === '') {
                header('Location: admin_book.php?isbn=' . urlencode($b['isbn']) . '&added=1');
                exit;
            }
            $success = 'Book updated.';
        } catch (PDOException $ex) {
            $pdo->rollBack();
            if ($ex->getCode() == 23000 && $editIsbn === '') $error = 'A book with this ISBN already exists, or the publisher is invalid.';
            else $error = db_error($ex);
        }
    }
}

// Load the book being edited (fresh from the database) unless a failed add should keep the form values
if ($editIsbn !== '') {
    $stmt = $pdo->prepare('SELECT b.*, (SELECT GROUP_CONCAT(author_name SEPARATOR \', \') FROM book_author WHERE isbn = b.isbn) AS authors
                           FROM book b WHERE b.isbn = ?');
    $stmt->execute([$editIsbn]);
    $book = $stmt->fetch();
    if (!$book) { header('Location: search.php'); exit; }
} else {
    $book = $b ?? ['isbn' => '', 'title' => '', 'authors' => '', 'publisher_id' => '', 'pub_year' => '',
                   'price' => '', 'category' => '', 'stock' => '0', 'threshold' => '5'];
}
$publishers = $pdo->query('SELECT publisher_id, name FROM publisher ORDER BY name')->fetchAll();

page_header($editIsbn === '' ? 'Add New Book' : 'Modify Book');
show_messages($error, $success ?: (isset($_GET['added']) ? 'Book added.' : ''));
?>
<form method="post" class="box">
    <label>ISBN</label>
    <input name="isbn" value="<?= e($book['isbn']) ?>" <?= $editIsbn !== '' ? 'disabled' : 'required' ?>>
    <label>Title</label>
    <input name="title" value="<?= e($book['title']) ?>" required>
    <label>Author(s) <span class="muted">(comma separated)</span></label>
    <input name="authors" value="<?= e($book['authors']) ?>" required>
    <label>Publisher</label>
    <select name="publisher_id" required>
        <?php foreach ($publishers as $p): ?>
            <option value="<?= $p['publisher_id'] ?>" <?= $p['publisher_id'] == $book['publisher_id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <label>Publication year</label>
    <input type="number" name="pub_year" value="<?= e($book['pub_year']) ?>" required>
    <label>Selling price</label>
    <input type="number" step="0.01" name="price" value="<?= e($book['price']) ?>" required>
    <label>Category</label>
    <select name="category" required>
        <?php foreach (CATEGORIES as $c): ?>
            <option <?= $c === $book['category'] ? 'selected' : '' ?>><?= $c ?></option>
        <?php endforeach; ?>
    </select>
    <label>Quantity in stock</label>
    <input type="number" name="stock" value="<?= e($book['stock']) ?>" required>
    <label>Threshold (minimum quantity to keep in stock)</label>
    <input type="number" name="threshold" min="0" value="<?= e($book['threshold']) ?>" required>
    <br><button type="submit"><?= $editIsbn === '' ? 'Add book' : 'Save changes' ?></button>
</form>

<?php if ($editIsbn !== ''): ?>
<h2>Record sold copies</h2>
<form method="post" class="search">
    <input type="hidden" name="action" value="sell">
    Copies sold: <input type="number" name="sold" value="1" min="1" style="width:70px">
    <button type="submit">Deduct from stock</button>
</form>
<p class="muted">Stock can never become negative (enforced by a trigger). When stock drops below the threshold,
    a publisher order of 20 copies is placed automatically.</p>
<?php endif;
page_footer();
