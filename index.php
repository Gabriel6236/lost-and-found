<?php
session_start();
$_SESSION['token'] ??= bin2hex(random_bytes(32));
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
      <p>No items yet.</p>
    </section>
  </main>

  <footer>
    <p>CIIS 371 Capstone Project</p>
  </footer>

  <script src="js/script.js"></script>
</body>
</html>