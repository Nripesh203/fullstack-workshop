<?php
require __DIR__ . '/auth_check.php'; 
require __DIR__ . '/connect.php';


$levels = $pdo->query('SELECT levelId, levelName FROM courseLevels')->fetchAll();

$errors = [];
$title = '';
$levelId = $levels[0]['levelId'] ?? 1;
$weeks = '';
$description = '';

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

		} else if ($file['size'] > $maxSize) {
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

		if(!move_uploaded_file($file['tmp_name'], $imagePath)) {
			$errors[] = 'The image could not be saved.';
			$imageFile = null;
			$imagePath = null;

		}
	}

	if (!$errors) {
		try {
			$dbImagePath = $imageFile !== null ? 'uploads/' . $imageFile : 'assets/QA.png';


			$stmt = $pdo->prepare(
				'INSERT INTO courses (levelId, title, description, weeks, imagePath, imgAlt, actionLink, actionText)
				 VALUES (:levelId, :title, :description, :weeks, :imagePath, :imgAlt, :actionLink, :actionText)'
			);

		$stmt->execute([
			'levelId' => $levelId,
			'title' => $title,
			'description' => $description !== '' ? $description : null,
			'weeks' => $weeks,
			'imagePath' => $dbImagePath,
			'imgAlt' => $title . ' course image',
			'actionLink' => 'index.php',
			'actionText' => 'Read Guides'

		]);

		header('Location: index.php');
		exit;
	

		} catch (PDOException $error) {
			if ($imagePath !== null && is_file($imagePath)) {
				unlink($imagePath);
			}
				error_log($error->getMessage());
				$errors[] = 'The record could not be saved. Please try again';
			}
		}	
}
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Add Course</title>
</head>
<body>
	<h1>Add Courses</h1>

	<?php foreach ($errors as $error): ?>
		<p><?= htmlspecialchars($error) ?></p>
	<?php endforeach; ?>

	<form method="post" enctype="multipart/form-data">
		<input type="text" name="title" placeholder="Title" value="<?= htmlspecialchars($title) ?>">

		<select name="levelId">
			<?php foreach ($levels as $lvl): ?>
				<option value="<?= (int) $lvl['levelId'] ?>" <?= ((int) $levelId === (int) $lvl['levelId']) ? 'selected' : '' ?>>
					<?= htmlspecialchars($lvl['levelName']) ?>
				</option>
			<?php endforeach; ?>
		</select>

		<input type="number" name="weeks" placeholder="Weeks" value="<?= htmlspecialchars((string) $weeks) ?>">
		<textarea name="description" placeholder="Description"><?= htmlspecialchars($description) ?></textarea>

		<label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
		<input type="file" id="file" name="file" accept="image/jpeg,image/png,image/webp">

		<button type="submit">Add</button>
	</form>
</body>
</html>