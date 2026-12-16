<?php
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

	if (!$errors) {
		$stmt = $pdo->prepare(
			'INSERT INTO courses (levelId, title, description, weeks, imagePath, imgAlt, actionLink, actionText)
			 VALUES (:levelId, :title, :description, :weeks, :imagePath, :imgAlt, :actionLink, :actionText)'
		);

		$stmt->execute([
			'levelId' => $levelId,
			'title' => $title,
			'description' => $description !== '' ? $description : null,
			'weeks' => $weeks,
			'imagePath' => 'assets/QA.png',
			'imgAlt' => $title . ' course image',
			'actionLink' => 'index.php',
			'actionText' => 'Read Guides'

		]);

		header('Location: index.php');
		exit;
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

	<form method="post">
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

		<button type="submit">Add</button>
	</form>
</body>
</html>