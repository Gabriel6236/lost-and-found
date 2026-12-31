<?php
session_start();
$_SESSION['token'] ??= bin2hex(random_bytes(32));
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
        $message = 'Your form expired. Please try again.';
    } elseif ($name === '' || strlen($name) > 100) {
        $message = 'Enter a name of up to 100 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $message = 'Use a password of at least 8 characters.';
    } else {
        require 'php/db.php';
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $db->prepare(
                'INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)'
            );
            $stmt->bind_param('sss', $name, $email, $hash);
            $stmt->execute();
            $message = 'Account created.';
        } catch (mysqli_sql_exception $e) {
            $message = $e->getCode() === 1062
                ? 'That email is already registered.'
                : 'Something went wrong. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Register</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header>
    <h1>Create an account</h1>
    <nav><a href="index.php">Home</a></nav>
  </header>
  <main>
    <p role="alert"><?= htmlspecialchars($message) ?></p>
    <form method="post" class="stack">
      <input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
      <label for="name">Name</label>
      <input type="text" id="name" name="name" maxlength="100" required>
      <label for="email">Email</label>
      <input type="email" id="email" name="email" maxlength="150" required>
      <label for="password">Password (8+ characters)</label>
      <input type="password" id="password" name="password" minlength="8" required>
      <button type="submit">Register</button>
    </form>
  </main>
</body>
</html>