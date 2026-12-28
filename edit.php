<?php

require __DIR__ . '/connect.php';

$errors = [];

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

if ($id <= 0) {
    exit('Invalid course ID.');
}

// Get existing course
$stmt = $pdo->prepare(
    'SELECT * FROM Courses WHERE CourseID = :id'
);

$stmt->execute(['id' => $id]);

$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    exit('Course not found.');
}

// Existing values
$title = $course['CourseName'];
$description = $course['Description'];
$level = $course['Level'];
$duration = $course['DurationWeeks'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $level = $_POST['level'] ?? '';
    $duration = trim($_POST['duration'] ?? '');

    // Validate details
    if ($title === '') {
        $errors[] = 'Please enter a course name.';
    }

    if (!in_array($level, ['Level 4', 'Level 5'], true)) {
        $errors[] = 'Please select a valid level.';
    }

    if ($duration === '' || !ctype_digit($duration) || (int)$duration < 1) {
        $errors[] = 'Please enter a valid course duration.';
    }

    // Image validation
    $maxSize = 2 * 1024 * 1024;

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    $imagePath = null;
    $savedPath = null;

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

            } else {

                $imageFile = bin2hex(random_bytes(16))
                    . '.' . $allowed[$mime];

                $uploadDir = __DIR__ . '/uploads/';

                if (!is_dir($uploadDir) &&
                    !mkdir($uploadDir, 0755, true)) {

                    $errors[] = 'Upload folder could not be created.';

                } else {

                    $savedPath = $uploadDir . $imageFile;

                    if (move_uploaded_file($file['tmp_name'], $savedPath)) {
                        $imagePath = 'uploads/' . $imageFile;
                    } else {
                        $errors[] = 'The image could not be saved.';
                        $savedPath = null;
                    }
                }
            }
        }
    }

    // Update course
    if (!$errors) {

        try {

            $stmt = $pdo->prepare(
                'UPDATE Courses
                 SET CourseName = :name,
                     Description = :description,
                     Level = :level,
                     DurationWeeks = :duration,
                     ImagePath = COALESCE(:image, ImagePath)
                 WHERE CourseID = :id'
            );

            $stmt->execute([
                'name' => $title,
                'description' => $description,
                'level' => $level,
                'duration' => (int)$duration,
                'image' => $imagePath,
                'id' => $id
            ]);

            // Delete old image after successful update
            if ($imagePath !== null && !empty($course['ImagePath'])) {

                $oldPath = __DIR__ . '/'
                    . ltrim($course['ImagePath'], '/\\');

                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }

            header('Location: index.php');
            exit;

        } catch (PDOException $e) {

            if ($savedPath !== null && is_file($savedPath)) {
                unlink($savedPath);
            }

            error_log($e->getMessage());

            $errors[] = 'The course could not be updated.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Course</title>
</head>

<body>

<h1>Edit Course</h1>

<?php foreach ($errors as $error): ?>

    <p style="color:red;">
        <?= htmlspecialchars($error) ?>
    </p>

<?php endforeach; ?>

<form method="post" enctype="multipart/form-data">

    <input type="hidden" name="id" value="<?= $id ?>">

    <label for="title">Course Name:</label>

    <input
        type="text"
        id="title"
        name="title"
        value="<?= htmlspecialchars($title) ?>"
        required
    >

    <br><br>

    <label for="description">Description:</label>

    <textarea
        id="description"
        name="description"
    ><?= htmlspecialchars($description) ?></textarea>

    <br><br>

    <label for="level">Course Level:</label>

    <select id="level" name="level" required>

        <option value="Level 4"
            <?= $level === 'Level 4' ? 'selected' : '' ?>>
            Level 4
        </option>

        <option value="Level 5"
            <?= $level === 'Level 5' ? 'selected' : '' ?>>
            Level 5
        </option>

    </select>

    <br><br>

    <label for="duration">Duration (Weeks):</label>

    <input
        type="number"
        id="duration"
        name="duration"
        min="1"
        value="<?= htmlspecialchars((string)$duration) ?>"
        required
    >

    <br><br>

    <p>Current Image:</p>

    <?php if (!empty($course['ImagePath'])): ?>

        <img
            src="<?= htmlspecialchars($course['ImagePath']) ?>"
            width="150"
            alt="Current course image"
        >

    <?php else: ?>

        <p>No image uploaded.</p>

    <?php endif; ?>

    <br><br>

    <label for="file">
        New Image (JPG, PNG or WEBP, maximum 2 MB):
    </label>

    <input
        type="file"
        id="file"
        name="file"
        accept="image/jpeg,image/png,image/webp"
    >

    <br><br>

    <button type="submit">Update Course</button>

    <a href="index.php">Cancel</a>

</form>

</body>
</html>
