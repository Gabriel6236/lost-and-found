<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$_SESSION['token'] ??= bin2hex(random_bytes(32));
require 'php/db.php';

$id = (int) ($_GET['id'] ?? 0);
$me = $_SESSION['user_id'];
$item = $db->execute_query('SELECT * FROM items WHERE id = ? AND user_id = ?',
    [$id, $me])->fetch_assoc();
if (!$item) {
    http_response_code(404);
    exit('Item not found.');
}
$categories = ['Phone', 'ID card', 'Bag', 'Keys', 'Book', 'Other'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['title', 'category', 'location', 'description'] as $field) {
        $item[$field] = trim($_POST[$field] ?? '');
    }
    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
        $message = 'Your form expired. Please try again.';
    } elseif ($item['title'] === '' || strlen($item['title']) > 100
        || $item['location'] === '' || strlen($item['location']) > 100
        || $item['description'] === '' || strlen($item['description']) > 2000
        || !in_array($item['category'], $categories, true)) {
        $message = 'Please fill in every field correctly.';
    } else {
        $db->execute_query('UPDATE items SET title = ?, category = ?, location = ?,
            description = ? WHERE id = ? AND user_id = ?',
            [$item['title'], $item['category'], $item['location'],
             $item['description'], $id, $me]);
        header('Location: my-posts.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit post</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header>
    <h1>Edit post</h1>
    <nav><a href="my-posts.php">Back</a></nav>
  </header>
  <main>
    <p role="alert"><?= htmlspecialchars($message) ?></p>
    <form method="post" class="stack">
      <input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
      <label for="title">Title</label>
      <input id="title" name="title" maxlength="100" required
             value="<?= htmlspecialchars($item['title']) ?>">
      <label for="category">Category</label>
      <select id="category" name="category">
        <?php foreach ($categories as $c): ?>
          <option <?= $c === $item['category'] ? 'selected' : '' ?>><?= $c ?></option>
        <?php endforeach; ?>
      </select>
      <label for="location">Location</label>
      <input id="location" name="location" maxlength="100" required
             value="<?= htmlspecialchars($item['location']) ?>">
      <label for="description">Description</label>
      <textarea id="description" name="description" rows="4" maxlength="2000"
        required><?= htmlspecialchars($item['description']) ?></textarea>
      <button type="submit">Save changes</button>
    </form>
  </main>
</body>
</html>