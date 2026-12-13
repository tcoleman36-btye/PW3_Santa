<?php
require_once __DIR__. '/db.php';

$userFile = __DIR__ . '/users.txt';

if (!file_exists($userFile)) {
    die("users.txt was not found.");
}

$lines = file($userFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
if ($lines === false) {
    die("Can not read user.txt.");
}

$imported = 0;
$duplicates = 0;
$invalid = 0;

$sql = "INSERT INTO players(username, password_hash)
           VALUES (?, ?)
           On DUPLICATE KEY UPDATE username = username";


$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("SQL Failed Preparations. :(");
}

foreach ($lines as $line) {
    $parts = explode('|', $line, 2);

    if (count($parts) !==2) {
        $invalid++;
        continue;
    }
    
    $username = trim($parts[0]);
    $passwordHash = trim($parts[1]);

    if ($username === '' || $passwordHash === '' || strlen($username) > 50) {
        $invalid++;
        continue;
    }

    //This will insert the accounts into the SQL
    $stmt->bind_param("ss", $username, $passwordHash);
    
    if (!$stmt->execute()) {
        $invalid++;
        continue;
    }

    if ($stmt->affected_rows === 1) {
        $imported++;
    }
    else {
        $duplicates++;
    }
}

$stmt->close();
$conn->close();

echo "User Migration was completed! ^^ <br>";
echo "Accounts have been imported: $imported<br>";
echo "Duplicates skipped: $duplicates<br>";
echo "Invalid records: $invalid<br>";
?>