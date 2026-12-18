<?php
    require_once __DIR__ . '/session_config.php';
    require_once __DIR__ . '/connect.php';
    require_once __DIR__ . '/functions.php';

    $levels = $pdo->query('SELECT levelId, levelName FROM courseLevels ORDER BY levelId ASC')->fetchAll();
    $search = trim($_GET['q'] ?? '');
    $filter = trim($_GET['filter'] ?? '');
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = 10;

    $where = [];
    $params = [];

    if ($search !== '') {
        $where[] = 'c.title LIKE :search';
        $params['search'] = '%' . $search . '%';
    }

    if ($filter !== '') {
        $where[] = 'c.levelId = :filter';
        $params['filter'] = $filter;
    }

    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $fromSql = ' FROM courses c INNER JOIN courseLevels cl ON c.levelId = cl.levelId';

    $count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
    $count->execute($params);
    $totalPages = max(1, (int) ceil((int) $count->fetchColumn() / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $stmt = $pdo->prepare(
        'SELECT c.courseId, c.levelId, c.title, c.description, c.weeks,
                c.imagePath, c.imgAlt, c.actionLink, c.actionText, c.isFeatured,
                cl.levelName'
        . $fromSql . $whereSql .
        ' ORDER BY c.courseId DESC LIMIT :limit OFFSET :offset'
    );

    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $courses = $stmt->fetchAll();

    $topicsStmt = $pdo->query('SELECT courseId, topicTitle FROM courseTopics ORDER BY topicId ASC');
    $topicsByCourse = [];
    foreach ($topicsStmt->fetchAll() as $t) {
        $topicsByCourse[(int) $t['courseId']][] = $t['topicTitle'];
    }

    $shapedCourses = array_map(function ($row) use ($topicsByCourse) {
        $cid = (int) $row['courseId'];
        return [
            'courseId'    => $cid,
            'title'       => $row['title'],
            'description' => $row['description'] ?? '',
            'image'       => $row['imagePath'] ?? 'assets/study.jpeg',
            'alt'         => $row['imgAlt'] ?? '',
            'category'    => ['Level' => $row['levelName'], 'weeks' => (int) $row['weeks']],
            'topics'      => $topicsByCourse[$cid] ?? [],
            'link'        => $row['actionLink'] ?? '#guides',
            'linkText'    => $row['actionText'] ?? 'Read Guides',
            'featured'    => !empty($row['isFeatured']),
        ];
    }, $courses);

    $beginnerCourses = getCoursesByLevel($shapedCourses, 'Beginner');
    $coursesSummaries = getCourseSummaries($shapedCourses);
    $totalWeeks = getTotalWeeks($shapedCourses);
    ?>


<!doctype html>
<html>
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Student Learning Resource Platform</title>
    <link rel="stylesheet" href="style.css" />
  </head>
  <body>
    

    <header>
      <h1>Study Hub</h1>
      <nav>
        <a href="#courses">Courses</a>
        <a href="add.php">Add Course</a>
        <a href="#guides">Guides</a>
        <a href="#media">Media</a>
        <a href="#notices">Notices</a>
        <?php if (!empty($_SESSION['user_id'])): ?>
          <a href="logout.php">Logout</a>
        <?php else: ?>
          <a href="login.php">Login</a>
          <a href="register.php">Register</a>
        <?php endif; ?>
      </nav>
    </header>

    <main>
      <section id="courses">
        <h2>Learning Modules</h2>
        <p>Learning materials for students - <b> Total study time: <?= htmlspecialchars(formatDuration($totalWeeks)) ?> </b></p>

        <form method="get" action="index.php">
          <input type="search" name="q" placeholder="Search" value="<?= htmlspecialchars($search) ?>" />
          <select name="filter">
            <option value="">All</option>
            <?php foreach ($levels as $lvl): ?>
              <option value="<?= (int) $lvl['levelId'] ?>" <?= ($filter === (string) $lvl['levelId']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($lvl['levelName']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <button type="submit">Search</button>
          <a href="index.php">Reset</a>
        </form>

        <?php if (!$shapedCourses): ?>
          <p>No records found.</p>
        <?php endif; ?>

        <?php foreach ($shapedCourses as $course): ?>
          <article class="<?= $course['featured'] ? 'card-featured' : 'card' ?>">
            <?php if (!empty($course['image'])): ?>
              <img src="<?= htmlspecialchars($course['image']) ?>" alt="<?= htmlspecialchars($course['alt']) ?>" />
            <?php endif; ?>
            <h3><?= htmlspecialchars($course['title']) ?></h3>
            <p><?= htmlspecialchars($course['description']) ?></p>
            <p><?= htmlspecialchars($course['category']['Level']) ?> <?= htmlspecialchars(formatDuration($course['category']['weeks'])) ?></p>

            <?php if (!empty($course['topics'])): ?>
              <ul>
                <?php foreach ($course['topics'] as $topic): ?>
                  <li><?= htmlspecialchars($topic) ?></li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>

            <?php if (!empty($course['link']) && !empty($course['linkText'])): ?>
              <a href="<?= htmlspecialchars($course['link']) ?>"><?= htmlspecialchars($course['linkText']) ?></a>
            <?php endif; ?>

            <p>
              <a href="edit.php?id=<?= (int) $course['courseId'] ?>">Edit</a> |
              <a href="delete.php?id=<?= (int) $course['courseId'] ?>">Delete</a>
            </p>
          </article>
        <?php endforeach; ?>

        <nav aria-label="Pagination">
          <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="index.php?page=<?= $i ?>&q=<?= urlencode($search) ?>&filter=<?= urlencode($filter) ?>"><?= $i ?></a>
          <?php endfor; ?>
        </nav>
      </section>

      <section id="guides">
        <h2>Study Resources</h2>
        <article class="box">
          <h3>Documentation</h3>
          <p>Official web docs</p>
          <a
            href="https://developer.mozilla.org/"
            target="_blank"
            rel="noopener noreferrer"
          >
            Open MDN</a>
        </article>

        <article class="box">
          <h3>CSS layout properties</h3>
          <p>Visual Examples for flexbox and grid properties</p>

          <a
            href="https://css-tricks.com/"
            target="_blank"
            rel="noopener noreferrer"
          >
            Open Css-Tricks</a
          >
        </article>
      </section>

      <section id="media" class="media">
        <h2>Multimedia</h2>

        <figure>
          <img
            src="assets/study.jpeg"
            alt="Student studying web development on a laptop"
          />
          <figcaption>Figure 1: Self paced lab practice sessions</figcaption>
        </figure>

        <article class="box">
          <h3>Tutorial Video</h3>
          <video controls>
            <source src="assets/intro.mp4" type="video/mp4" />
            Your browser does not support HTML5 video
          </video>
        </article>

        <article class="box">
          <h3>Revision Audio</h3>
          <audio controls>
            <source src="assets/audio.mp3" type="audio/mpeg" />
            Your browser does not support HTML5 audio
          </audio>
        </article>
      </section>
    </main>

    <aside id="notices">
      <section class="box">
        <h2>Announcements</h2>
        <ul>
          <li>New courses available</li>
        </ul>
      </section>

      <section class="box">
        <h2>Beginner Courses</h2>
        <ul>
          <?php foreach ($beginnerCourses as $beginner): ?>
            <li><?= htmlspecialchars($beginner['title']) ?></li>
          <?php endforeach; ?>
        </ul>
      </section>

      <section class="box">
        <h2>Course at a glance</h2>
        <ul>
          <?php foreach ($coursesSummaries as $summary): ?>
            <li><?= htmlspecialchars($summary) ?></li>
          <?php endforeach; ?>
        </ul>
      </section>
    </aside>

    <footer>
      <p>&copy; 2026 Learning Student Platform</p>
    </footer>
  </body>
</html>