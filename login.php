<?php
require __DIR__ . '/session_config.php';
require __DIR__ . '/connect.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
	$stmt->execute([trim($_POST['username'] ?? '')]);
	$user = $stmt->fetch();

	if ($user && password_verify($_POST['password'] ?? '', $user['password'])) {
		session_regenerate_id(true);
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $user['username'];

        header('Location: index.php');
        exit;
	}
	$error = 'Incorrect username or password.';
}

?>


<!doctype html>
<html>
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Login - Student Learning Resource Platform</title>
    <link rel="stylesheet" href="style.css" />
  </head>
  <body>
    <header>
      <h1>Study Hub</h1>
      <nav>
        <a href="index.php">Courses</a>
        <a href="register.php">Register</a>
      </nav>
    </header>

    <main>
      <h2>Login</h2>
      <?php if ($error): ?>
        <p><?= htmlspecialchars($error) ?></p>
      <?php endif; ?>
      <form method="post">
        <input type="text" name="username" placeholder="Username">
        <input type="password" name="password" placeholder="Password">
        <button type="submit">Login</button>
      </form>
    </main>

    <footer>
      <p>&copy; 2026 Learning Student Platform</p>
    </footer>
  </body>
</html>