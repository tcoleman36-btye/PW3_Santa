<?php
session_start();
$feedback = "";
$success = $_SESSION['signup_success'] ?? '';
unset($_SESSION['signup_success']);

$inputUser = '';

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputUser = trim($_POST['username'] ?? '');
    $inputPass = $_POST['password'] ?? '';

    if (empty($inputUser) || empty($inputPass)) {
        $feedback = "Please fill out all fields.";
    } else {
        $sql = "SELECT player_id, username, password_hash
                FROM players
                WHERE username = ?";
        
        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            $feedback ="Database Error.";
        } else {
            $stmt->bind_param("s", $inputUser);
            $stmt->execute();
            $stmt->bind_result($playerID, $dbUsername, $passwordHash);

            if ($stmt->fetch() && password_verify($inputPass, $passwordHash)) {
                session_regenerate_id(true);

                $_SESSION['authorized'] = true;
                $_SESSION['username'] = $dbUsername;
                $_SESSION['player_id'] = (int)$playerID;

                $stmt->close();
                $conn->close();

                header("Location: santa.php");
                exit();
            } else {
                $feedback = "Invalid username or password.";
            }

            $stmt->close();
        }
    }
}

$conn->close();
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