<?php

require __DIR__ . '/connect.php';
$id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);

if ($id <= 0) {
    exit('Invalid course ID.');
}
try {

    // Get course details
    $stmt = $pdo->prepare(
        'SELECT * FROM Courses WHERE CourseID = :id'
    );
    $stmt->execute([
        'id' => $id
    ]);

    $course = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$course) {
        exit('Course not found.');
    }
    $stmt = $pdo->prepare(
        'DELETE FROM Courses WHERE CourseID = :id'
    );

    $stmt->execute([
        'id' => $id
    ]);

    if (!empty($course['ImagePath'])) {

        $path = __DIR__ . '/'
            . ltrim($course['ImagePath'], '/\\');

        if (is_file($path)) {
            unlink($path);
        }
    }
    header('Location: index.php');
    exit;

} catch (PDOException $e) {

    error_log($e->getMessage());

    exit('The course could not be deleted. Please try again.');

}

?>
