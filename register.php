<?php
require __DIR__ . '/session_config.php';
require  __DIR__ . '/connect.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
 
    if ($username === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } else {

        $stmt = $pdo->prepare(
            'SELECT id FROM users WHERE username = ?'
        );
        $stmt->execute([$username]);
 
        if ($stmt->fetch()) {
            $error = 'That username is already taken.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                'INSERT INTO users (username, password) VALUES (?, ?)'
            );
            $stmt->execute([$username, $hash]);
 
            header('Location: login.php');
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body>
    <header> 
        <h1> Study Hub</h1>
        <nav> 
            <a href="index.php">Courses</a>
            <a href="login.php">Login</a>
        </nav>
    </header>

    <main>
      <h2>Register</h2>
      <?php if ($error): ?>
        <p><?= htmlspecialchars($error) ?></p>
      <?php endif; ?>
      <form method="post">
        <input type="text" name="username" placeholder="Username">
        <input type="password" name="password" placeholder="Password">
        <button type="submit">Register</button>
      </form>
    </main>

    <footer>
      <p>&copy; 2026 Learning Student Platform</p>
    </footer>



</body>
</html>