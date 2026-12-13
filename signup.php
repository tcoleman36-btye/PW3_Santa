<?php
session_start();
$feedback = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputUser = trim($_POST['username'] ?? '');
    $inputPass = $_POST['password'] ?? '';

    do {
        if (empty($inputUser) || empty($inputPass)) {
            $feedback = "Both fields are required.";
            break;
        }

        if (strpos($inputUser, '|') !== false) {
            $feedback = "Username can not have the | character";
            break;
        }

        $userFile = __DIR__ . '/users.txt';

        if (!file_exists($userFile)) {
            @file_put_contents($userFile, "");
        }

        if (file_exists($userFile)) {
            $lines = file($userFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                [$existingUser] = explode('|', $line);
                if ($existingUser === $inputUser) {
                    $feedback = "That username is already taken.";
                    break 2;
                }
            }
        }

        if (!file_exists($userFile)) {
            $feedback = "users.txt does not exist at: " . $userFile;
            break;
        }

        if (!is_writable($userFile)) {
            $feedback = "PHP has not given permission to write to users.txt.";
            break;
        }

        $hashedPass = password_hash($inputPass, PASSWORD_DEFAULT);
        $saved = file_put_contents($userFile, $inputUser . '|' . $hashedPass . PHP_EOL, FILE_APPEND | LOCK_EX);

        
        if ($saved === false) {
            $feedback = "Unable to create the account. Check folder permissions and try again.";
            break;
        }

        $_SESSION['signup_success'] = 'Account has been made, pls log in to enjoy the holidays';
        header("Location: login.php");
        exit();

    } while(false);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
     <meta charset="UTF-8">
     <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <title>Santa Puzzle game - signin</title>
     <link rel="stylesheet" href="log.css">
</head>
<body class="signin">
    <div class="login-container">
      <h2>Create An Account</h2>

        <?php if ($feedback): ?>
         <p role="alert" style="color: #DC143C;"><?php echo htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <form method="POST" class="log-box">
         <label for="new-username">Choose Username</label><br>
         <input type="text" id="new-username" name="username" autocomplete="username" required value="<?php echo htmlspecialchars($inputUser ?? '', ENT_QUOTES, 'UTF-8'); ?>"><br><br>

         <label for="new-password">Choose Password</label><br>
         <input type="password" id="new-password" name="password" autocomplete="new-password" required><br><br>

         <button type="submit" class="red-button">Register</button>
        </form>

        <p class="auth-link"><a href="login.php">Already have an account? Log in</a></p>
    </div>
</body>
</html>