<?php
session_start();
require 'php/db.php';
$user = $db->execute_query('SELECT role FROM users WHERE id = ?',
    [$_SESSION['user_id'] ?? 0])->fetch_assoc();
if (($user['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Admins only.');
}
$_SESSION['token'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
    $id = (int) ($_POST['id'] ?? 0);
    $old = $db->execute_query('SELECT photo FROM items WHERE id = ?', [$id])->fetch_assoc();
    $db->execute_query('DELETE FROM items WHERE id = ?', [$id]);
    if (!empty($old['photo'])) {
        unlink(__DIR__ . '/uploads/' . $old['photo']);
    }
    header('Location: admin.php');
    exit;
}
$items = $db->query('SELECT id, title FROM items ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header>
    <h1>Admin</h1>
    <nav><a href="index.php">Home</a></nav>
  </header>
  <main>
    <?php foreach ($items as $item): ?>
      <article class="card">
        <h2><a href="item.php?id=<?= $item['id'] ?>"><?= htmlspecialchars($item['title']) ?></a></h2>
        <form method="post" data-confirm="Delete this post?">
          <input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
          <input type="hidden" name="id" value="<?= $item['id'] ?>">
          <button type="submit">Delete</button>
        </form>
      </article>
    <?php endforeach; ?>
  </main>
  <script src="js/script.js"></script>
</body>
</html>