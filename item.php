<?php
session_start();
$_SESSION['token'] ??= bin2hex(random_bytes(32));
require 'php/db.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $db->prepare('SELECT * FROM items WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
if (!$item) {
    http_response_code(404);
    exit('Item not found.');
}

$userId = $_SESSION['user_id'] ?? null;
$canClaim = $userId && $userId != $item['user_id'] && $item['status'] === 'open';
$message = isset($_GET['sent']) ? 'Your message was sent.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canClaim) {
    $text = trim($_POST['message'] ?? '');
    $check = $db->prepare('SELECT id FROM claims WHERE item_id = ? AND user_id = ?');
    $check->bind_param('ii', $id, $userId);
    $check->execute();

    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
        $message = 'Your form expired. Please try again.';
    } elseif ($text === '' || strlen($text) > 1000) {
        $message = 'Enter a message (up to 1000 characters).';
    } elseif ($check->get_result()->fetch_assoc()) {
        $message = 'You have already sent a message about this item.';
    } else {
        $stmt = $db->prepare('INSERT INTO claims (item_id, user_id, message) VALUES (?, ?, ?)');
        $stmt->bind_param('iis', $id, $userId, $text);
        $stmt->execute();
        header("Location: item.php?id=$id&sent=1");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Item details</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header>
    <h1>Item details</h1>
    <nav><a href="index.php">Home</a></nav>
  </header>
  <main>
    <p role="alert"><?= htmlspecialchars($message) ?></p>
    <article class="card">
      <?php if ($item['photo']): ?>
        <img src="uploads/<?= htmlspecialchars($item['photo']) ?>" alt="Photo of the item">
      <?php endif; ?>
      <h2><?= htmlspecialchars($item['title']) ?></h2>
      <p><strong><?= ucfirst($item['type']) ?></strong> · <?= htmlspecialchars($item['category']) ?></p>
      <p><?= htmlspecialchars($item['location']) ?>, <?= htmlspecialchars($item['event_date']) ?></p>
      <p><?= nl2br(htmlspecialchars($item['description'])) ?></p>
    </article>

    <?php if ($canClaim): ?>
      <form method="post" class="stack">
        <input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
        <label for="message">Message to the person who posted this</label>
        <textarea id="message" name="message" rows="4" maxlength="1000" required></textarea>
        <p>If your claim is accepted, the poster will see your email.</p>
        <button type="submit">Send</button>
      </form>
    <?php elseif (!$userId): ?>
      <p><a href="login.php">Log in</a> to send a message.</p>
    <?php endif; ?>
  </main>
</body>
</html>