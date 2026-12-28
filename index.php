<?php

// Start session and connect to database
require_once __DIR__ . '/session_config.php';
require_once __DIR__ . '/connect.php';

// Check login status
$isLoggedIn = isset($_SESSION['user_id']);

$username = $_SESSION['username'] ?? '';

// Announcements
$announcements = [
    [
        'title' => 'Workshop Submission Deadline',
        'content' => 'Submit your Student Learning Resource Platform before the final evaluation date.'
    ],
    [
        'title' => 'New Learning Materials Added',
        'content' => 'Additional HTML and CSS tutorials have been uploaded to assist students.'
    ]
];

// Search
$search = trim($_GET['q'] ?? '');

// Pagination
$page = max(1, (int) ($_GET['page'] ?? 1));

$perPage = 10;

// Search conditions
$where = [];
$params = [];

if ($search !== '') {

    $where[] = '
        (c.CourseName LIKE :searchName
        OR c.CourseDescription LIKE :searchDescription)
    ';

    $params['searchName'] = '%' . $search . '%';

    $params['searchDescription'] = '%' . $search . '%';
}

// Build WHERE condition
$whereSql = $where
    ? ' WHERE ' . implode(' AND ', $where)
    : '';

// Correct database table name
$fromSql = ' FROM Course c';

// Count total courses
$count = $pdo->prepare(
    'SELECT COUNT(*)' . $fromSql . $whereSql
);

$count->execute($params);

$totalRecords = (int) $count->fetchColumn();

// Calculate pagination
$totalPages = max(
    1,
    (int) ceil($totalRecords / $perPage)
);

$page = min($page, $totalPages);

$offset = ($page - 1) * $perPage;

// Fetch courses from database
$sql = '
    SELECT
        c.CourseID,
        c.CourseName,
        c.CourseDescription
'
    . $fromSql
    . $whereSql
    . '
    ORDER BY c.CourseID DESC
    LIMIT :limit OFFSET :offset
';

$stmt = $pdo->prepare($sql);

// Bind search parameters
foreach ($params as $key => $value) {

    $stmt->bindValue(
        ':' . $key,
        $value,
        PDO::PARAM_STR
    );
}

// Bind pagination parameters
$stmt->bindValue(
    ':limit',
    $perPage,
    PDO::PARAM_INT
);

$stmt->bindValue(
    ':offset',
    $offset,
    PDO::PARAM_INT
);

// Execute query
$stmt->execute();

// Fetch all courses
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>KnowledgeBridge Learning Hub</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

<!-- HEADER -->

<header>

    <div class="logo">

        <h1>KnowledgeBridge Learning Hub</h1>

        <p>Learn Anywhere, Anytime</p>

    </div>

</header>


<!-- NAVIGATION -->

<nav>

    <ul class="nav-links">

        <li><a href="#courses">Courses</a></li>

        <li><a href="#resources">Resources</a></li>

        <li><a href="#multimedia">Multimedia</a></li>

        <li><a href="#announcements">Announcements</a></li>

        <li><a href="#contact">Contact</a></li>

        <?php if ($isLoggedIn): ?>

            <li>
                <a href="add.php">Add Course</a>
            </li>

            <li>
                <a href="logout.php">Logout</a>
            </li>

        <?php else: ?>

            <li>
                <a href="login.php">Login</a>
            </li>

            <li>
                <a href="register.php">Register</a>
            </li>

        <?php endif; ?>

    </ul>

</nav>


<!-- WELCOME MESSAGE -->

<?php if ($isLoggedIn): ?>

    <section>

        <h2>
            Welcome,
            <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>
        </h2>

        <p>You are successfully logged in.</p>

    </section>

<?php endif; ?>


<div class="container">

<main>


<!-- FEATURED COURSES -->

<section id="courses">

    <h2>Featured Courses</h2>

    <?php if ($isLoggedIn): ?>

        <p>
            <a href="add.php">Add New Course</a>
        </p>

    <?php endif; ?>


    <!-- SEARCH FORM -->

    <form method="GET" action="index.php">

        <input
            type="text"
            name="q"
            placeholder="Search courses..."
            value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
        >

        <button type="submit">
            Search
        </button>

        <a href="index.php">
            Clear
        </a>

    </form>


    <!-- COURSE CARDS -->

    <div class="course-cards">

        <?php if (empty($courses)): ?>

            <p>No courses found.</p>

        <?php else: ?>

            <?php foreach ($courses as $course): ?>

                <article class="card">

                    <h3>
                        <?= htmlspecialchars(
                            $course['CourseName'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </h3>

                    <p>
                        <?= htmlspecialchars(
                            $course['CourseDescription'] ?? '',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>

                    <?php if ($isLoggedIn): ?>

                        <a href="edit.php?id=<?= (int) $course['CourseID'] ?>">
                            Edit
                        </a>

                        <form
                            action="delete.php"
                            method="POST"
                            onsubmit="return confirm('Are you sure you want to delete this course?');"
                        >

                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int) $course['CourseID'] ?>"
                            >

                            <button type="submit">
                                Delete
                            </button>

                        </form>

                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>


    <!-- PAGINATION -->

    <div class="pagination">

        <?php if ($totalPages > 1): ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                <a href="?<?= htmlspecialchars(
                    http_build_query([
                        'q' => $search,
                        'page' => $i
                    ]),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>">

                    <?= $i ?>

                </a>

            <?php endfor; ?>

        <?php endif; ?>

    </div>

</section>


<!-- LEARNING RESOURCES -->

<section id="resources">

    <h2>Learning Resources</h2>

    <div class="resource-grid">

        <article class="resource">

            <h3>E-Books</h3>

            <ul>
                <li>HTML & CSS Guide</li>
                <li>Programming Principles</li>
                <li>Database Fundamentals</li>
            </ul>

        </article>


        <article class="resource">

            <h3>Study Materials</h3>

            <ul>
                <li>Lecture Slides</li>
                <li>Practice Exercises</li>
                <li>Revision Notes</li>
            </ul>

        </article>


        <article class="resource">

            <h3>Useful Links</h3>

            <ul>

                <li>
                    <a href="https://www.w3schools.com"
                       target="_blank"
                       rel="noopener noreferrer">
                        W3Schools
                    </a>
                </li>

                <li>
                    <a href="https://developer.mozilla.org"
                       target="_blank"
                       rel="noopener noreferrer">
                        MDN Web Docs
                    </a>
                </li>

                <li>
                    <a href="https://www.freecodecamp.org"
                       target="_blank"
                       rel="noopener noreferrer">
                        freeCodeCamp
                    </a>
                </li>

            </ul>

        </article>

    </div>

</section>


<!-- STUDENT SUCCESS -->

<section>

    <h2>Student Success</h2>

    <figure>

        <img
            src="https://picsum.photos/800/400?4"
            alt="Students studying together using digital resources"
        >

        <figcaption>

            Students collaborating and learning using
            online educational resources.

        </figcaption>

    </figure>

</section>


<!-- MULTIMEDIA -->

<section id="multimedia">

    <h2>Multimedia Learning Center</h2>

    <h3>Educational Video</h3>

    <video controls width="100%">

        <source
            src="sample-video.mp4"
            type="video/mp4"
        >

        Your browser does not support the video element.

    </video>

    <br><br>

    <h3>Learning Podcast</h3>

    <audio controls>

        <source
            src="sample-audio.mp3"
            type="audio/mpeg"
        >

        Your browser does not support the audio element.

    </audio>

</section>


<!-- ANNOUNCEMENTS -->

<section id="announcements">

    <h2>Latest Announcements</h2>

    <?php foreach ($announcements as $announcement): ?>

        <article>

            <h3>
                <?= htmlspecialchars(
                    $announcement['title'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </h3>

            <p>
                <?= htmlspecialchars(
                    $announcement['content'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </p>

        </article>

    <?php endforeach; ?>

</section>

</main>


<!-- SIDEBAR -->

<aside>

    <h2>Quick Access</h2>

    <ul>

        <li><a href="#">Student Portal</a></li>

        <li><a href="#">Online Library</a></li>

        <li><a href="#">Past Papers</a></li>

        <li><a href="#">Help Center</a></li>

    </ul>


    <h2>Study Tips</h2>

    <ol>

        <li>Create a weekly study schedule.</li>

        <li>Practice coding regularly.</li>

        <li>Take short breaks while studying.</li>

        <li>Revise notes before exams.</li>

    </ol>

</aside>

</div>


<!-- FOOTER -->

<footer id="contact">

    <p>
        &copy; 2026 KnowledgeBridge Learning Hub
    </p>

    <p>
        Email: workwith@knowledgebridge.com
    </p>

</footer>

</body>
</html>