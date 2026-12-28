<?php

require __DIR__ . '/session_config.php';
require __DIR__ . '/connect.php';

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate input
    if ($username === '' || $password === '') {

        $error = 'Please fill in all fields.';

    } elseif (strlen($username) > 50) {

        $error = 'Username must be 50 characters or fewer.';

    } else {

        // Check whether username already exists
        $stmt = $pdo->prepare(
            'SELECT id FROM users WHERE username = ?'
        );

        $stmt->execute([$username]);

        if ($stmt->fetch()) {

            $error = 'That username is already taken.';

        } else {

            // Hash password
            $hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            try {

                // Insert new user into database
                $stmt = $pdo->prepare(
                    'INSERT INTO users (username, password)
                     VALUES (?, ?)'
                );

                $stmt->execute([$username, $hash]);

                // Redirect to login page
                header('Location: login.php');
                exit;

            } catch (PDOException $e) {

                error_log($e->getMessage());

                $error = 'Registration failed. Please try again.';
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>User Registration</title>
</head>

<body>

<h1>User Registration</h1>

<?php if ($error): ?>

    <p style="color:red;">
        <?= htmlspecialchars($error) ?>
    </p>

<?php endif; ?>

<form method="post">

    <label for="username">Username:</label>

    <input
        type="text"
        id="username"
        name="username"
        maxlength="50"
        value="<?= htmlspecialchars($username) ?>"
        required
    >

    <br><br>

    <label for="password">Password:</label>

    <input
        type="password"
        id="password"
        name="password"
        required
    >

    <br><br>

    <button type="submit">Register</button>

    <a href="login.php">Login</a>

</form>

</body>
</html>