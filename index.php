<?php

require __DIR__ . '/connect.php';

$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'm.course_name LIKE :search';
    $params['search'] = '%' . $search . '%';
}

if ($filter !== '') {
    $where[] = 'm.course_name = :filter';
    $params['filter'] = $filter;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql = ' FROM Course m';

$count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRecords / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT m.course_id, m.course_name, m.description, m.image, m.image_alt, m.learning_url'
    . $fromSql . $whereSql
    . ' ORDER BY m.course_id DESC LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

$filterStmt = $pdo->query('SELECT DISTINCT course_name FROM Course ORDER BY course_name ASC');
$filterOptions = $filterStmt->fetchAll(PDO::FETCH_COLUMN);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudyHub Learning Platform</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!-- Header -->
    <header>
        <h1>Paathsala</h1>
        <p>Student Learning Resource Platform</p>

        <!-- Navigation -->
        <nav>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="#resources">Resources</a></li>
                <li><a href="add.php">Add Course</a></li>
                <li><a href="#materials">Study Materials</a></li>
                <li><a href="#video">Video</a></li>
                <li><a href="#audio">Audio</a></li>
                <li><a href="#about">About</a></li>
            </ul>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <h2>Welcome to StudyHub</h2>

        <p>
            Learn new skills, explore educational resources,
            and improve your knowledge every day.
        </p>

        <img
            src="https://images.unsplash.com/photo-1497633762265-9d179a990aa6"
            alt="Books and educational study materials">
    </section>

    <!-- Main Layout -->
    <div class="container">

        <main>

            <!-- Learning Resources -->
            <section id="resources">
                <h2>Learning Resources</h2>

                <form class="search-form" method="get" action="index.php">
                    <input
                        type="search"
                        name="q"
                        placeholder="Search courses..."
                        value="<?= htmlspecialchars($search) ?>">

                    <select name="filter" aria-label="Filter by course name">
                        <option value="">All Courses</option>
                        <?php foreach ($filterOptions as $option): ?>
                            <option
                                value="<?= htmlspecialchars($option) ?>"
                                <?= $filter === $option ? 'selected' : '' ?>>
                                <?= htmlspecialchars($option) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit">Search</button>
                    <a class="btn-secondary" href="index.php">Reset</a>
                </form>

                <section class="resource-grid">

                    <?php if (!$rows): ?>
                        <p class="empty-state">No records found.</p>
                    <?php endif; ?>

                    <?php foreach ($rows as $row): ?>
                        <article class="card">
                            <?php if (!empty($row['image'])): ?>
                                <?php
                                    $imgSrc = preg_match('#^https?://#i', $row['image'])
                                        ? $row['image']
                                        : 'uploads/' . rawurlencode($row['image']);
                                ?>
                                <img
                                    src="<?= htmlspecialchars($imgSrc) ?>"
                                    alt="<?= htmlspecialchars($row['image_alt'] ?? '') ?>">
                            <?php endif; ?>

                            <h3><?= htmlspecialchars($row['course_name']) ?></h3>

                            <p><?= htmlspecialchars($row['description'] ?? '') ?></p>

                            <?php if (!empty($row['learning_url']) && preg_match('#^https?://#i', $row['learning_url'])): ?>
                                <a class="card-learn-link" href="<?= htmlspecialchars($row['learning_url']) ?>">
                                    Learn More
                                </a>
                            <?php endif; ?>

                            <div class="card-actions">
                                <a href="edit.php?id=<?= (int) $row['course_id'] ?>">Edit</a>
                                <a class="btn-danger" href="delete.php?id=<?= (int) $row['course_id'] ?>">Delete</a>
                            </div>
                        </article>
                    <?php endforeach; ?>

                </section>

                <div class="pagination" aria-label="Pagination">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php
                            $linkParams = ['page' => $i];
                            if ($search !== '') {
                                $linkParams['q'] = $search;
                            }
                            if ($filter !== '') {
                                $linkParams['filter'] = $filter;
                            }
                            $url = 'index.php?' . http_build_query($linkParams);
                            $activeClass = $i === $page ? ' class="active" aria-current="page"' : '';
                            echo '<a href="' . htmlspecialchars($url) . '"' . $activeClass . '>' . $i . '</a> ';
                        ?>
                    <?php endfor; ?>
                </div>
            </section>

            <!-- Study Materials -->
            <section id="materials">
                <h2>Study Materials</h2>

                <article class="card">
                    <h3>HTML Notes</h3>

                    <p>
                        HTML is used to create the structure
                        of webpages.
                    </p>

                    <ul>
                        <li>HTML Introduction</li>
                        <li>HTML Elements</li>
                        <li>HTML Forms</li>
                        <li>HTML Tables</li>
                    </ul>

                    <a href="https://www.w3schools.com/html/">
                        Read HTML Notes
                    </a>
                </article>
            </section>

            <!-- Figure and Figcaption -->
            <section>
                <h2>Study Inspiration</h2>

                <figure>
                    <img
                        src="https://images.unsplash.com/photo-1434030216411-0b793f4b4173"
                        alt="Student studying and writing notes">

                    <figcaption>
                        Regular study and practice help students
                        achieve their academic goals.
                    </figcaption>
                </figure>
            </section>

            <!-- Video -->
            <section id="video">
                <h2>Educational Video</h2>

                <article class="card">
                    <h3>Learn HTML – Full Tutorial for Beginners</h3>

                    <iframe
                        width="100%"
                        height="315"
                        src="https://www.youtube.com/embed/kUMe1FH4CHE"
                        title="Learn HTML – Full Tutorial for Beginners"
                        frameborder="0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen>
                    </iframe>

                    <p>
                        A complete beginner course on HTML5 by freeCodeCamp.
                        Watch it to learn how webpages are structured.
                    </p>
                </article>
            </section>

            <!-- Audio -->
            <section id="audio">
                <h2>Audio Learning</h2>

                <article class="card">
                    <h3>HTML Basics – Audio Lesson</h3>

                    <audio controls>
                        <source
                            src="audio/html-lesson%20(1).mp3"
                            type="audio/mpeg">

                        Your browser does not support audio.
                    </audio>

                    <p>
                        Listen to a quick 30-second revision of HTML basics. This audio
                        goes with the video above, so you can review the lesson
                        while you study or travel.
                    </p>
                </article>
            </section>

        </main>

        <!-- Sidebar -->
        <aside>
            <h2>Study Tips</h2>

            <ul>
                <li>Make a daily timetable.</li>
                <li>Study regularly.</li>
                <li>Take short breaks.</li>
                <li>Practice your lessons.</li>
                <li>Revise your notes.</li>
            </ul>

            <hr>

            <h2>Announcements</h2>

            <p>
                New study materials are available.
                Keep learning and stay motivated!
            </p>

            <h2>Useful Website</h2>

            <p>
                <a href="https://www.khanacademy.org/">
                    Khan Academy
                </a>
            </p>
        </aside>

    </div>

    <!-- Footer -->
    <footer id="about">
        <h2>About StudyHub</h2>

        <p>
            StudyHub provides students with educational
            resources and useful study materials.
        </p>

        <p>&copy; 2026 StudyHub | Student Learning Platform</p>
    </footer>

</body>
</html>
