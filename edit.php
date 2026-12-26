<?php

require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT course_id, course_name, description, image, image_alt, learning_url
     FROM Course
     WHERE course_id = :id'
);
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();

if (!$record) {
    exit('Record not found.');
}

$courseName = $record['course_name'];
$description = $record['description'] ?? '';
$currentImage = $record['image'] ?? '';
$imageUrl = preg_match('#^https?://#i', $currentImage) ? $currentImage : '';
$imageAlt = $record['image_alt'] ?? '';
$learningUrl = $record['learning_url'] ?? '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $courseName = trim($_POST['course_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $imageUrl = trim($_POST['image'] ?? '');
    $imageAlt = trim($_POST['image_alt'] ?? '');
    $learningUrl = trim($_POST['learning_url'] ?? '');

    if ($courseName === '' || mb_strlen($courseName) > 150) {
        $errors[] = 'Course name is required and must be 150 characters or fewer.';
    }

    if (mb_strlen($description) > 1000) {
        $errors[] = 'Description must be 1000 characters or fewer.';
    }

    if ($imageUrl !== '') {
        if (mb_strlen($imageUrl) > 255) {
            $errors[] = 'Image URL must be 255 characters or fewer.';
        } elseif (!filter_var($imageUrl, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $imageUrl)) {
            $errors[] = 'Image URL must be a valid http or https link.';
        }
    }

    if (mb_strlen($imageAlt) > 255) {
        $errors[] = 'Image alt text must be 255 characters or fewer.';
    }

    if ($learningUrl !== '') {
        if (mb_strlen($learningUrl) > 255) {
            $errors[] = 'Learning URL must be 255 characters or fewer.';
        } elseif (!filter_var($learningUrl, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $learningUrl)) {
            $errors[] = 'Learning URL must be a valid http or https link.';
        }
    }

    $maxSize = 2 * 1024 * 1024; // 2 MB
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
            $errors[] = 'File is too large (maximum 2 MB).';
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
        $newImage = $imageFile !== null
            ? $imageFile
            : ($imageUrl !== '' ? $imageUrl : null);

        try {
            $stmt = $pdo->prepare(
                'UPDATE Course
                 SET course_name = :course_name,
                     description = :description,
                     image = COALESCE(:image, image),
                     image_alt = :image_alt,
                     learning_url = :learning_url
                 WHERE course_id = :id'
            );
            $stmt->execute([
                'course_name' => $courseName,
                'description' => $description,
                'image' => $newImage,
                'image_alt' => $imageAlt,
                'learning_url' => $learningUrl,
                'id' => $id,
            ]);

            if (
                $newImage !== null
                && !empty($record['image'])
                && $newImage !== $record['image']
                && !preg_match('#^https?://#i', $record['image'])
            ) {
                $oldPath = __DIR__ . '/uploads/' . basename($record['image']);
                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }

            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }
            error_log($e->getMessage());
            $errors[] = 'The record could not be saved. Please try again.';
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Course | StudyHub</title>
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
                <h2>Edit Course</h2>

                <article class="card">
                    <?php if ($errors): ?>
                        <ul class="errors">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <form class="crud-form" method="post" enctype="multipart/form-data">
                        <label for="course_name">Course Name</label>
                        <input
                            type="text"
                            id="course_name"
                            name="course_name"
                            maxlength="150"
                            value="<?= htmlspecialchars($courseName) ?>">

                        <label for="description">Description</label>
                        <textarea
                            id="description"
                            name="description"
                            rows="4"
                            maxlength="1000"><?= htmlspecialchars($description) ?></textarea>

                        <?php if ($currentImage !== ''): ?>
                            <?php
                                $previewSrc = preg_match('#^https?://#i', $currentImage)
                                    ? $currentImage
                                    : 'uploads/' . rawurlencode($currentImage);
                            ?>
                            <div class="current-image-preview">
                                <span class="field-hint">Current image (leave file empty to keep):</span>
                                <img src="<?= htmlspecialchars($previewSrc) ?>" alt="<?= htmlspecialchars($imageAlt) ?>">
                            </div>
                        <?php endif; ?>

                        <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
                        <input
                            type="file"
                            id="file"
                            name="file"
                            accept="image/jpeg,image/png,image/webp">

                        <label for="image">Or Image URL (optional)</label>
                        <input
                            type="url"
                            id="image"
                            name="image"
                            maxlength="255"
                            placeholder="https://example.com/image.jpg"
                            value="<?= htmlspecialchars($imageUrl) ?>">

                        <label for="image_alt">Image Alt Text</label>
                        <input
                            type="text"
                            id="image_alt"
                            name="image_alt"
                            maxlength="255"
                            value="<?= htmlspecialchars($imageAlt) ?>">

                        <label for="learning_url">Learning URL</label>
                        <input
                            type="url"
                            id="learning_url"
                            name="learning_url"
                            maxlength="255"
                            placeholder="https://www.example.com/"
                            value="<?= htmlspecialchars($learningUrl) ?>">

                        <div class="form-actions">
                            <button type="submit">Save changes</button>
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
