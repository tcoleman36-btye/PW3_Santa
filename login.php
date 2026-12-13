<?php
session_start();
$feedback = "";
$success = $_SESSION['signup_success'] ?? '';
unset($_SESSION['signup_success']);

function loadUserDatabase() {
    $usersFile = __DIR__ . '/users.txt';

    if (!file_exists($usersFile)) return [];

    $records = [];
    $lines = file($usersFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        [$u, $h] = explode('|', $line . '|');
        if (!empty($u) && !empty($h)) {
            $records[$u] = $h;
        }
    }
    
    return $records;
}

$inputUser = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputUser = trim($_POST['username'] ?? '');
    $inputPass = $_POST['password'] ?? '';

    if (empty($inputUser) || empty($inputPass)) {
        $feedback = "Please fill out all fields.";
    } else {
        $users = loadUserDatabase();

        if (isset($users[$inputUser]) && password_verify($inputPass, $users[$inputUser])) {
            session_regenerate_id(true);
            $_SESSION['authorized'] = true;
            $_SESSION['username'] = $inputUser;
            header("Location: santa.php");
            exit();
        } else {
            $feedback = "Invalid username or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
     <meta charset="UTF-8">
     <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <meta name="description" content="Log in screen for gameshow">
     <title>Santa Puzzle game - login</title>
     <link rel="stylesheet" href="log.css">
</head>
<body class="login">
    <div class="login-container">
        <h2>Christmas Login</h2>

        <?php if ($success): ?>
            <p role="status" style="color: #228B22;"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <?php if ($feedback): ?>
            <p role="alert" style="color: #DC143C;"><?php echo htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <form method="POST" class="log-box">
            <label for="username">Username</label><br>
            <input type="text" id="username" name="username" autocomplete="username" required value="<?php echo htmlspecialchars($inputUser ?? '', ENT_QUOTES, 'UTF-8'); ?>"><br><br>

            <label for="password">Password</label><br>
            <input type="password" id="password" name="password" autocomplete="current-password" required><br><br>

            <button type="submit" class="red-button">Log In</button>
        </form>

        <p class="auth-link"><a href="signup.php">Need an account? Sign up</a></p>
    </div>
</body>
</html>