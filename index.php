<?php
session_start();
$_SESSION['token'] ??= bin2hex(random_bytes(32));
$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$type = $_GET['type'] ?? '';
if (!in_array($type, ['lost', 'found'], true)) {
    $type = '';
}

require 'php/db.php';
$like = '%' . addcslashes($q, '%_\\') . '%';
$stmt = $db->prepare("SELECT id, type, title, category, location, event_date, photo
    FROM items
    WHERE status = 'open'
      AND (title LIKE ? OR description LIKE ? OR location LIKE ?)
      AND (? = '' OR type = ?)
    ORDER BY id DESC LIMIT 30");
$stmt->bind_param('sssss', $like, $like, $like, $type, $type);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Campus Lost and Found</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header>
    <h1>Campus Lost and Found</h1>
    <nav>
  <a href="report.php">Report an item</a>
  <?php if (isset($_SESSION['user_id'])): ?>

    <span style="color:white">Hi, <?= htmlspecialchars($_SESSION['name']) ?></span>
    <a href="my-posts.php">My posts</a>
    <form method="post" action="logout.php">
      <input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
      <button type="submit">Log out</button>
    </form>
  <?php else: ?>
    <a href="register.php">Register</a>
    <a href="login.php">Log in</a>
  <?php endif; ?>
</nav>
  </header>

  <main>
    <form id="search-form" action="index.php" method="get">
      <label for="search">Search items</label>
      <input type="search" id="search" name="q">
      <button type="submit">Search</button>
    </form>

   <section>
  <h2>Recent items</h2>
  <p>
    <a href="index.php">All</a> |
    <a href="index.php?type=lost">Lost</a> |
    <a href="index.php?type=found">Found</a>
  </p>
  <?php if (!$items): ?>
    <p>No items found.</p>
  <?php endif; ?>
  <div class="cards">
    <?php foreach ($items as $item): ?>
      <article class="card">
        <?php if ($item['photo']): ?>
          <img src="uploads/<?= htmlspecialchars($item['photo']) ?>"
               alt="Photo of <?= htmlspecialchars($item['title']) ?>">
        <?php endif; ?>
        <h3><a href="item.php?id=<?= $item['id'] ?>"><?= htmlspecialchars($item['title']) ?></a></h3>
        <p><strong><?= ucfirst($item['type']) ?></strong> · <?= htmlspecialchars($item['category']) ?></p>
        <p><?= htmlspecialchars($item['location']) ?>, <?= htmlspecialchars($item['event_date']) ?></p>
      </article>
    <?php endforeach; ?>
  </div>
</section>
  </main>

  <footer>
    <p>CIIS 371 Capstone Project</p>
  </footer>

  <script src="js/script.js"></script>
</body>
</html>