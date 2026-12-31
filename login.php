<?php
session_start();
$_SESSION['token'] ??= bin2hex(random_bytes(32));
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
        $message = 'Your form expired. Please try again.';
    } else {
        require 'php/db.php';
        $email = trim($_POST['email'] ?? '');
        $stmt = $db->prepare('SELECT id, name, password_hash, role FROM users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($_POST['password'] ?? '', $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            header('Location: index.php');
            exit;
        }
        $message = 'Wrong email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Log in</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header>
    <h1>Log in</h1>
    <nav><a href="index.php">Home</a></nav>
  </header>
  <main>
    <p role="alert"><?= htmlspecialchars($message) ?></p>
    <form method="post" class="stack">
      <input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" required>
      <label for="password">Password</label>
      <input type="password" id="password" name="password" required>
      <button type="submit">Log in</button>
    </form>
  </main>
</body>
</html>