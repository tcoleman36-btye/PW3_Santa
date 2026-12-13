<?php
session_start();
$feedback = "";
require_once __DIR__ .'/db.php';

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

        //HashPassword
        $hashedPass = password_hash($inputPass, PASSWORD_DEFAULT);

        //making a new account into the SQL
        $sql = "INSERT INTO players (username, password_hash)
                VALUES (?, ?)";
        
        try {
            $stmt = $conn->prepare($sql);

            if (!$stmt) {
                $feedback = "SQL prep has Failed";
                break;
            }

            $stmt->bind_param("ss", $inputUser, $hashedPass);

            if ($stmt->execute()) {
                $stmt->close();
                $_SESSION['signup_success'] ="Account has been made, pls log in to enjoy the holidays";
                header("Location: login.php");
                exit();
            }

            $stmt->close();

        } catch (mysqli_sql_exception $e) {

            if ($e->getCode() === 1062) {
                $feedback = "Username is already taken.";
            } else {
                $feedback = "Unable to create the account. Check folder permissions and try again.";
            }

            break;
        } 

    } while(false);
}

$conn->close();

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