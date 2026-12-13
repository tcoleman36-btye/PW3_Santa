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

if (!$userStmt || $scoreStmt) {
    die("SQL prep has failed :(");
}

foreach ($lines as $line) {
    
    //coverts text into the php array
    
    
}
?>