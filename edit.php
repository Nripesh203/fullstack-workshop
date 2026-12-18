<?php
require __DIR__ . '/auth_check.php'; 
require __DIR__ . '/connect.php';


$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
	header('Location: index.php');
	exit;
}

$levels = $pdo->query('SELECT levelId, levelName FROM courseLevels')->fetchAll();
$stmt = $pdo->prepare('SELECT * FROM courses WHERE courseId = :id');
$stmt->execute(['id' => $id]);
$course = $stmt->fetch();

if (!$course) {
	exit('Record not found.');
}

$title = $course['title'];
$levelId = $course['levelId'];
$weeks = $course['weeks'];
$description = $course['description'] ?? '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$title = trim($_POST['title'] ?? '');
	$levelId = filter_var($_POST['levelId'] ?? '', FILTER_VALIDATE_INT);
	$weeks = filter_var($_POST['weeks'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
	$description = trim($_POST['description'] ?? '');

	if ($title === '' || mb_strlen($title) > 150) {
		$errors[] = 'Title is required';
	}

	if ($levelId === false) {
		$errors[] = 'Invalid level';
	}

	if ($weeks === false) {
		$errors[] = 'Weeks must be a positive whole number';
	}

	$maxSize = 2 * 1024 * 1024;
	$allowed = [
		'image/jpeg' => 'jpg',
		'image/png' => 'png',
		'image/webp' => 'webp',
	];
	$imageFile = null;
	$imagePath = null;
	$mime = null;
	$file = $_FILES['file'] ?? null;

	if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
		if ($file['error'] !== UPLOAD_ERR_OK) {
			$errors[] = 'The upload failed. Please try again.';
		} elseif ($file['size'] > $maxSize) {
			$errors[] = 'File is too large, Please upload within 2MB.';
		} else {
			$finfo = new finfo(FILEINFO_MIME_TYPE);
			$mime = $finfo->file($file['tmp_name']);

			if (!isset($allowed[$mime])) {
				$errors[] = 'Only JPG, PNG or WEBP images are allowed.';
				$mime = null;
			}
		}
	}

	if (!$errors && $mime !== null) {
		$imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
		$imagePath = __DIR__ . '/uploads/' . $imageFile;

		if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
			$errors[] = 'The image could not be saved.';
			$imageFile = null;
			$imagePath = null;
		}
	}

	if (!$errors) {
		try {
			$newDbImagePath = $imageFile !== null ? 'uploads/' . $imageFile : $course['imagePath'];

			$stmt = $pdo->prepare(
				'UPDATE courses
				 SET levelId = :levelId, title = :title,
				     description = :description, weeks = :weeks, imagePath = :imagePath
				 WHERE courseId = :id'
			);

			$stmt->execute([
				'levelId' => $levelId,
				'title' => $title,
				'description' => $description !== '' ? $description : null,
				'weeks' => $weeks,
				'imagePath' => $newDbImagePath,
				'id' => $id,
			]);

			if ($imageFile !== null && !empty($course['imagePath']) && str_starts_with($course['imagePath'], 'uploads/')) {
				$oldPath = __DIR__ . '/uploads/' . basename($course['imagePath']);
				if (is_file($oldPath)) {
					unlink($oldPath);
				}
			}

			header('Location: index.php');
			exit;
		} catch (PDOException $error) {
			if ($imagePath !== null && is_file($imagePath)) {
				unlink($imagePath);
			}
			error_log($error->getMessage());
			$errors[] = 'The record could not be saved, please try again.';
		}
	}
}
?>

<!DOCTYPE html>
<html lang="en">
<body>
    <h1>Edit Course</h1>
    <?php foreach ($errors as $error): ?>
        <p><?= htmlspecialchars($error) ?></p>
    <?php endforeach; ?>

    <form method="post" enctype="multipart/form-data">
        <input type="text" name="title" value="<?= htmlspecialchars($title) ?>">
        <select name="levelId">
            <?php foreach ($levels as $lvl): ?>
                <option value="<?= (int) $lvl['levelId'] ?>" <?= (int) $levelId === (int) $lvl['levelId'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($lvl['levelName']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="number" name="weeks" value="<?= htmlspecialchars((string) $weeks) ?>">
        <textarea name="description"><?= htmlspecialchars($description) ?></textarea>

        <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
        <input type="file" id="file" name="file" accept="image/jpeg,image/png,image/webp">

        <button type="submit">Save changes</button>
    </form>
</body>
</html>