<?php
require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
} 

$stmt = $pdo->prepare('SELECT courseId, title FROM courses WHERE courseId = :id');
$stmt->execute(['id' => $id]);
$course = $stmt->fetch();

if (!$course) {
    exit('Record not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $del = $pdo->prepare('DELETE FROM courses WHERE courseId = :id');
    $del->execute(['id' => $id]);
    header('Location: index.php');
    exit;
}



?>


<!DOCTYPE html>
<html lang="en">
<body>
    <p>Delete <strong><?= htmlspecialchars($course['title']) ?></strong>?</p>
    <form method="post">
        <button type="submit">Yes, delete</button>
        <a href="index.php">Cancel</a>
    </form>
</body>
</html>




