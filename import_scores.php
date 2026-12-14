<?php
require_once __DIR__ . '/db.php';

$scoreFile = __DIR__ . '/scores.txt';

if (!file_exists($scoreFile)) {
    die("scores.txt was not found :(");
}

$lines = file(
    $scoreFile,
    FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES
);

if ($lines === false) {
    die("Unable to read scores.txt. :(");
}

$imported = 0;
$duplicates = 0;
$invalid = 0;

//Finds the player's Database ID.
$userSQL = "SELECT player_id FROM players WHERE username = ?";
$userStmt = $conn->prepare($userSQL);

//Inserts the full game
$scoreSQL = "INSERT INTO game_history
     (player_id, round_id, puzzle_size, difficulty,
       moves, completion_seconds, completed_at)
     VALUES (?, ?, ?, ?, ?, ?, ?)";

$scoreStmt = $conn->prepare($scoreSQL);

if (!$userStmt || !$scoreStmt) {
    die("SQL prep has failed :(");
}

foreach ($lines as $line) {
    
    //coverts text into the php array
    $record = json_decode($line, true);

    if (!is_array($record)) {
        $invalid++;
        continue;
    }

    //Gathing the textfile's score information
    $username = $record['username'] ?? '';
    $roundID = $record['round_id'] ?? '';
    $puzzleSize = $record['puzzle_size'] ?? null;
    $difficulty = $record['difficulty'] ?? '';
    $moves = $record['moves'] ?? null;
    $seconds = $record['completion_seconds'] ?? null;
    $completedAT = $record['completed_at'] ?? '';

    //Validate the records.
    if (
        !is_string($username) || trim($username) === '' ||
        !is_string($roundID) || trim($roundID) === '' ||
        strlen($roundID) > 32 ||
        !in_array($difficulty, ['easy', 'medium', 'hard', 'adaptive'], true) ||
        !in_array($puzzleSize, [2, 3, 4, 6, 8, 10], true) ||
        !is_numeric($moves) || $moves < 0 ||
        !is_numeric($seconds) || $seconds < 0 ||
        !is_string($completedAT) 
    ) {
        $invalid++;
        continue;
    }

    //Date and time you beat the game.
    $date = DateTime::createFromFormat(
        'Y-m-d H:i:s',
        $completedAT
    );

    if (
        !$date ||
        $date->format('Y-m-d H:i:s') !== $completedAT
    ) {
        $invalid++;
        continue;
    }

    //Find the Player's ID
    $userStmt->bind_param("s", $username);

    if (!$userStmt->execute()) {
        $invalid++;
        continue;
    }

    $userStmt->bind_result($playerID);

    if (!$userStmt->fetch()) {
        $userStmt->free_result();
        $invalid++;
        continue;
    }

    $userStmt->free_result();

    //Convert values to there correct data types
    $puzzleSize = (int)$puzzleSize;
    $moves = (int)$moves;
    $seconds = (float)$seconds;

    //save the game :D
    $scoreStmt->bind_param(
        "isisids",
        $playerID,
        $roundID,
        $puzzleSize,
        $difficulty,
        $moves,
        $seconds,
        $completedAT
    );

    try {
        if ($scoreStmt->execute()) {
            $imported++;
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {
            //in case Round ID already exist
            $duplicates++;
        } else {
            $invalid++;
        }
    }
}

$userStmt->close();
$scoreStmt->close();
$conn->close();

echo "Score transfer was completed!<br>";
echo "Imported: $imported<br>";
echo "Duplicates skipped: $duplicates<br>";
echo "Invalid records: $invalid<br>";
?>