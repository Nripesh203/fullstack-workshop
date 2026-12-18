<?php
require __DIR__ . '/auth_check.php'; 
require __DIR__ . '/connect.php';


$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
} 

$stmt = $pdo->prepare('SELECT courseId, title, imagePath FROM courses WHERE courseId = :id');
$stmt->execute(['id' => $id]);
$course = $stmt->fetch();

if (!$course) {
    exit('Record not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try{
        $del = $pdo->prepare('DELETE FROM courses WHERE courseId = :id');
        $del->execute(['id' => $id]);

        if (!empty($course['imagePath']) && str_starts_with($course['imagePath'], 'uploads/')) {
            $path = __DIR__ . '/uploads/' . basename($course['imagePath']);
            if (is_file($path)) {
                unlink($path);
            }
        }

        header('Location: index.php');
        exit;

    } catch (PDOException $error) {
        error_log($error->getMessage());
        $errors[] = 'The record could not be deleted.';
    }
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




