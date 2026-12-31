<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
date_default_timezone_set('Africa/Accra');
$_SESSION['token'] ??= bin2hex(random_bytes(32));
$categories = ['Phone', 'ID card', 'Bag', 'Keys', 'Book', 'Other'];
$message = isset($_GET['saved']) ? 'Item reported.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? '';
    $title = trim($_POST['title'] ?? '');
    $category = $_POST['category'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $date = $_POST['event_date'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $file = $_FILES['photo'] ?? null;
    $hasPhoto = $file && $file['error'] !== UPLOAD_ERR_NO_FILE;
    $photo = null;
    $d = DateTime::createFromFormat('Y-m-d', $date);
    $message = '';

    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
        $message = 'Your form expired. Please try again.';
    } elseif (!in_array($type, ['lost', 'found'], true) || !in_array($category, $categories, true)) {
        $message = 'Choose a type and category.';
    } elseif ($title === '' || strlen($title) > 100 || $location === '' || strlen($location) > 100) {
        $message = 'Enter a title and location (up to 100 characters).';
    } elseif (!$d || $d->format('Y-m-d') !== $date || $date > date('Y-m-d')) {
        $message = 'Enter a valid date that is not in the future.';
    } elseif ($description === '' || strlen($description) > 2000) {
        $message = 'Enter a description (up to 2000 characters).';
    } elseif ($hasPhoto) {
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) {
            $message = 'The photo must be 2 MB or smaller.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            if (!isset($types[$mime])) {
                $message = 'Only JPG and PNG photos are allowed.';
            } else {
                $photo = bin2hex(random_bytes(16)) . '.' . $types[$mime];
                if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/uploads/' . $photo)) {
                    $message = 'The photo could not be saved.';
                }
            }
        }
    }

    if ($message === '') {
        require 'php/db.php';
        $stmt = $db->prepare('INSERT INTO items
            (user_id, type, title, category, location, event_date, description, photo)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('isssssss', $_SESSION['user_id'], $type, $title,
            $category, $location, $date, $description, $photo);
        $stmt->execute();
        header('Location: report.php?saved=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Report an item</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header>
    <h1>Report an item</h1>
    <nav><a href="index.php">Home</a></nav>
  </header>
  <main>
    <p role="alert"><?= htmlspecialchars($message) ?></p>
    <form method="post" enctype="multipart/form-data" class="stack">
      <input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
      <label for="type">Type</label>
      <select id="type" name="type">
        <option value="lost">Lost</option>
        <option value="found">Found</option>
      </select>
      <label for="title">Title</label>
      <input type="text" id="title" name="title" maxlength="100" required>
      <label for="category">Category</label>
      <select id="category" name="category">
        <?php foreach ($categories as $c): ?>
          <option><?= $c ?></option>
        <?php endforeach; ?>
      </select>
      <label for="location">Location</label>
      <input type="text" id="location" name="location" maxlength="100" required>
      <label for="event_date">Date lost or found</label>
      <input type="date" id="event_date" name="event_date" max="<?= date('Y-m-d') ?>" required>
      <label for="description">Description</label>
      <textarea id="description" name="description" rows="4" maxlength="2000" required></textarea>
      <label for="photo">Photo (optional, JPG or PNG, max 2 MB)</label>
      <input type="file" id="photo" name="photo" accept="image/jpeg,image/png">
      <button type="submit">Submit</button>
    </form>
  </main>
</body>
</html>