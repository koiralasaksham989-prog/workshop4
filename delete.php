<?php

require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT course_id, course_name, image
     FROM Course
     WHERE course_id = :id'
);
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();

if (!$record) {
    exit('Record not found.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $del = $pdo->prepare('DELETE FROM Course WHERE course_id = :id');
        $del->execute(['id' => $id]);

        if (!empty($record['image']) && !preg_match('#^https?://#i', $record['image'])) {
            $path = __DIR__ . '/uploads/' . basename($record['image']);
            if (is_file($path)) {
                unlink($path);
            }
        }

        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'This record could not be deleted.';
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Course | StudyHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header>
        <h1>Paathsala</h1>
        <p>Student Learning Resource Platform</p>

        <nav>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="index.php#resources">Resources</a></li>
                <li><a href="add.php">Add Course</a></li>
            </ul>
        </nav>
    </header>

    <div class="crud-container">
        <main>
            <section>
                <h2>Delete Course</h2>

                <article class="card">
                    <?php if ($error): ?>
                        <p class="error"><?= htmlspecialchars($error) ?></p>
                    <?php endif; ?>

                    <p>
                        Are you sure you want to delete
                        <strong><?= htmlspecialchars($record['course_name']) ?></strong>?
                    </p>

                    <form class="crud-form" method="post">
                        <div class="form-actions">
                            <button type="submit" class="btn-danger">Yes, delete</button>
                            <a class="btn-secondary" href="index.php">Cancel</a>
                        </div>
                    </form>
                </article>
            </section>
        </main>
    </div>

    <footer>
        <h2>About StudyHub</h2>
        <p>
            StudyHub provides students with educational
            resources and useful study materials.
        </p>
        <p>&copy; 2026 StudyHub | Student Learning Platform</p>
    </footer>

</body>
</html>
