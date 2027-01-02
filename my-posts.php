<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$_SESSION['token'] ??= bin2hex(random_bytes(32));
require 'php/db.php';
$me = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'returned') {
        $db->execute_query("UPDATE items SET status = 'returned'
            WHERE id = ? AND user_id = ?", [$id, $me]);
    } elseif ($action === 'delete') {
        $old = $db->execute_query('SELECT photo FROM items
            WHERE id = ? AND user_id = ?', [$id, $me])->fetch_assoc();
        if ($old) {
            $db->execute_query('DELETE FROM items WHERE id = ? AND user_id = ?', [$id, $me]);
            if ($old['photo']) {
                unlink(__DIR__ . '/uploads/' . $old['photo']);
            }
        }
    } elseif ($action === 'accepted' || $action === 'rejected') {
        $db->execute_query('UPDATE claims c JOIN items i ON i.id = c.item_id
            SET c.status = ? WHERE c.id = ? AND i.user_id = ?', [$action, $id, $me]);
    }
    header('Location: my-posts.php');
    exit;
}

$items = $db->execute_query('SELECT id, title, status FROM items
    WHERE user_id = ? ORDER BY id DESC', [$me])->fetch_all(MYSQLI_ASSOC);
$claims = $db->execute_query('SELECT c.id, c.item_id, c.message, c.status, u.name, u.email
    FROM claims c JOIN items i ON i.id = c.item_id JOIN users u ON u.id = c.user_id
    WHERE i.user_id = ?', [$me])->fetch_all(MYSQLI_ASSOC);
$sent = $db->execute_query('SELECT i.title, c.status FROM claims c
    JOIN items i ON i.id = c.item_id WHERE c.user_id = ?', [$me])->fetch_all(MYSQLI_ASSOC);

function button($action, $id, $label) { ?>
    <form method="post" <?= $action === 'delete' ? 'data-confirm="Delete this post?"' : '' ?>>
      <input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
      <input type="hidden" name="action" value="<?= $action ?>">
      <input type="hidden" name="id" value="<?= $id ?>">
      <button type="submit"><?= $label ?></button>
    </form>
<?php }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>My posts</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header>
    <h1>My posts</h1>
    <nav><a href="index.php">Home</a></nav>
  </header>
  <main>
    <?php foreach ($items as $item): ?>
      <article class="card">
        <h2><?= htmlspecialchars($item['title']) ?> (<?= $item['status'] ?>)</h2>
        <?php foreach ($claims as $c): ?>
          <?php if ($c['item_id'] == $item['id']): ?>
            <p><strong><?= htmlspecialchars($c['name']) ?>:</strong>
              <?= htmlspecialchars($c['message']) ?> (<?= $c['status'] ?>)</p>
            <?php if ($c['status'] === 'pending'): ?>
              <?php button('accepted', $c['id'], 'Accept'); ?>
              <?php button('rejected', $c['id'], 'Reject'); ?>
            <?php elseif ($c['status'] === 'accepted'): ?>
              <p>Contact: <?= htmlspecialchars($c['email']) ?></p>
            <?php endif; ?>
          <?php endif; ?>
        <?php endforeach; ?>
        <p><a href="edit.php?id=<?= $item['id'] ?>">Edit</a></p>
        <?php if ($item['status'] === 'open') button('returned', $item['id'], 'Mark returned'); ?>
        <?php button('delete', $item['id'], 'Delete'); ?>
      </article>
    <?php endforeach; ?>

    <h2>Messages I sent</h2>
    <?php foreach ($sent as $s): ?>
      <p><?= htmlspecialchars($s['title']) ?>: <?= $s['status'] ?></p>
    <?php endforeach; ?>
  </main>
  <script src="js/script.js"></script>
</body>
</html>