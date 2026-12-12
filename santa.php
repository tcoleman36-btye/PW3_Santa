<?php
session_start();

if (!isset($_SESSION['authorized']) || $_SESSION['authorized'] !== true) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'] ?? '';

//making it so request will be handled in JavaScript.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset ($_POST['action'])) {
    
    header('Content-Type: application/json');

    //starting the new round
    if ($_POST['action'] === 'start_round') {
        
        $puzzleSize = filter_input(INPUT_POST, 'puzzle_size', FILTER_VALIDATE_INT);
        $difficulty = $_POST['difficulty'] ?? '';

        // only allows the puzzle size and difficulties in the game.
        if (!in_array($puzzleSize, [2, 3, 4, 6, 8, 10], true) || !in_array($difficulty, ['easy', 'medium', 'hard', 'adaptive'], true)) {
            
           echo json_encode([
            'success' => false,
            'message' => 'Invaild puzzle settings.'
           ]);
           exit();
        }

        // the new round
        $_SESSION['round_id'] = bin2hex(random_bytes(16));
        $_SESSION['round_start'] = microtime(true);
        $_SESSION['round_active'] = true;
        $_SESSION['round_puzzle_size'] = $puzzleSize;
        $_SESSION['round_difficulty'] = $difficulty;

        echo json_encode([
            'success' => true,
            'message' => 'GAME START'
        ]);

        exit();
    }

    // Finishing Round
    if ($_POST['action'] === 'finish_round') {

        if (
            !isset($_SESSION['round_active']) ||
            $_SESSION['round_active'] !== true ||
            !isset($_SESSION['round_start'])
        ) {
            echo json_encode([
                'success' => false,
                'message' => 'No Active Christmas Game at Bay.'
            ]);
            exit();
        }

        // Get and Validate the number of moves.
        $moves = filter_input(INPUT_POST, 'moves', FILTER_VALIDATE_INT);

        if ($moves === false || $moves === null || $moves < 0) {
            echo json_encode([
                'success' => false,
                'message' => 'Invaild Move Counts'
            ]);
            exit();
        }

        $finishTime = microtime(true);
        $elapsedSeconds = round(
            $finishTime - $_SESSION['round_start'],
            2
        );

        if ($elapsedSeconds <= 0) {
            echo json_encode([
                'success' => false,
                'message' => 'Invaild Completion time.'
            ]);

            exit();
        }

        $score = [
            'username' => $username,
            'round_id' => $_SESSION['round_id']
            'completion_seconds' => $elapsedSeconds,
            'moves' => $moves,
            'puzzle_size' => $_SESSION['round_puzzle_size'],
            'difficulty' => $_SESSION['round_difficulty'],
            'completed_at' => date('Y-m-d H:i:s')
        ];

        //saves the score, and will likely be used for the SQL
        $scorefiles = __DIR__ . '/scores.txt';

        $saved = file_put_contents(
            $scorefiles,
            json_encode($score) . PHP_EOL, 
            FILE_APPEND | LOCK_EX
        );

        if ($saved === false) {
            echo json_encode([
                'success' => false,
                'message' => 'Failed to save score.'
            ]);
            exit();
        }

        // End the round so that there won't be any diplicates
        $_SESSION['round_active'] = false;

        echo json_encode([
            'success' => true,
            'message' => 'Score has been Saved!',
            'completion_seconds' => $elapsedSeconds,
            'moves' => $moves
        ]);
        exit();
    }

    //Invalid Action
    echo json_encode([
        'success' => false,
        'message' => 'Unfamilier action D:'
    ]);
}
?>


<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="CW JavaScript form">
        <title>Santa game</title>
        <link rel="stylesheet" href="santa.css">
        <script src="Game.js" defer></script>
    </head>
    <body>
        <header class="title">
            <h1>Santa Game</h1>
        </header>
        
        <main class="content-container">
            <div class="content-box">
                <div class="hud_row">
                    <div class="clock" id="clock">
                        <p><b>Timer:</b></p>
                        <p id="timer">00:00</p>
                    </div>

                    <div id="Tracking" class="tracking">
                        <p><b>Moves:</b></p>
                        <p id="Moves_counter">0</p>
                        <p>|</p>
                        <p><b>Hints:</b></p>
                        <p id="hint_counter">0</p>
                    </div>
                </div>

                <div class="game" id="game"></div>

                <div class="game_buttons" id="game_buttons">
                    <button type="button" id="shuffle_btn">Shuffle</button>
                </div>

                <aside>
                    <div id="settings" class="settings">
                        <div id="grid_settings">
                            <label for="puzzle_size">Puzzle Size:</label>
                            <select name="puzzle_size" id="puzzle_size">
                                <option value="2">2x2</option>
                                <option value="3">3x3</option>
                                <option value="4" selected>4x4</option>
                                <option value="6">6x6</option>
                                <option value="8">8x8</option>
                                <option value="10">10x10</option>
                            </select>
                        </div>

                        <div id="difficulty_settings">
                            <label for="difficulty">Difficulty:</label>
                            <select name="difficulty" id="difficulty">
                                <option value="easy">Easy</option>
                                <option value="medium" selected>Medium</option>
                                <option value="hard">Hard</option>
                                <option value="adaptive">Adaptive</option>
                            </select>
                        </div>
                    </div>
                </aside>

                <div id="game-info"></div>
                <button id="hint_btn" type="button">Hint</button>

                <div class="bottom_btns" id="bottom_btns">
                    <button type="button" id="theme_btn">Dark Mode</button>
                    <button type="button" id="music_btn">Play Music</button>
                </div>
            </div>

            <div class="progress-content">
                <div class="xp">
                    <p><b>XP & Completion</b></p>

                </div>
                
                <div class="average">
                    <p><b>Average Moves & time</b></p>

                </div>

                <div class="progress">
                    <p><b>Progress</b></p>

                </div>

            </div>

            <div class="log-out">
                <a href="login.php">Log Out</a>
            </div>
        
        </main>
    </body>
</html>