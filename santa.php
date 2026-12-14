<?php
session_start();

require_once __DIR__ . '/db.php';

if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

if (!isset($_SESSION['authorized']) || $_SESSION['authorized'] !== true) {
    header("Location: login.php");
    exit();
}

// Gets logged-in player info
$username = $_SESSION['username'] ?? '';
$player_id = (int)($_SESSION['player_id'] ?? 0);

if ($player_id <= 0 && $username !== '') {
    $look_stmt = $conn->prepare("SELECT player_id FROM players WHERE username = ?");
    if ($look_stmt) {
        $look_stmt->bind_param("s", $username);
        $look_stmt->execute();
        $look_stmt->bind_result($found_pid);
        if ($look_stmt->fetch()) {
            $player_id = (int)$found_pid;
            $_SESSION['player_id'] = $player_id;
        }
        $look_stmt->close();
    }
}

if ($player_id <= 0) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

$pref_night_now = (string)($_SESSION['pref_night_dark'] ?? 'auto');
if (!in_array($pref_night_now, ['auto', 'manual'], true)) {
    $pref_night_now = 'auto';
}

$adapt_range_box = [
    2  => ['min' => 10, 'max' => 30],
    3  => ['min' => 20, 'max' => 40],
    4  => ['min' => 30, 'max' => 50],
    6  => ['min' => 40, 'max' => 60],
    8  => ['min' => 45, 'max' => 65],
    10 => ['min' => 55, 'max' => 75],
];

$elf_achieve_list = [
    'fast_elf' => [
        'code'  => 'fast_elf',
        'name'  => 'Fast Elf',
        'desc'  => 'Win a game in under a minute',
        'bonus' => 3,
        'img'   => './Images/fast_elf.png'
    ],
    'smart_elf' => [
        'code'  => 'smart_elf',
        'name'  => 'Smart Elf',
        'desc'  => 'Win a game without using a hint',
        'bonus' => 1,
        'img'   => './Images/smart_elf.png'
    ],
    'master_elf' => [
        'code'  => 'master_elf',
        'name'  => 'Master Elf',
        'desc'  => 'Complete a 10x10 game board',
        'bonus' => 5,
        'img'   => './Images/master_elf.png'
    ]
];


function clean_size_for_adapt($sz_in) {
    $num = filter_var($sz_in, FILTER_VALIDATE_INT);
    if ($num !== false && in_array($num, [2, 3, 4, 6, 8, 10], true)) {
        return $num;
    }
    return 4;
}

function clamp_adapt_count($sz_in, $val_in) {
    global $adapt_range_box;
    $clean_sz = clean_size_for_adapt($sz_in);
    $min_v = $adapt_range_box[$clean_sz]['min'];
    $max_v = $adapt_range_box[$clean_sz]['max'];
    $num = filter_var($val_in, FILTER_VALIDATE_INT);
    if ($num === false) {
        return $min_v;
    }
    if ($num < $min_v) {
        return $min_v;
    }
    if ($num > $max_v) {
        return $max_v;
    }
    return $num;
}

//gets player's adaptive shuffle count (SQL)
function get_user_adapt_levels($db_link, $pid_val) {
    global $adapt_range_box;

    $out_map = [];

    //starts with default minimum for every puzzle size
    foreach ([2, 3, 4, 6, 8, 10] as $sz_item) {
        $out_map[$sz_item] = $adapt_range_box[$sz_item]['min'];
    }

    $stmt = $db_link->prepare(
        "SELECT puzzle_size, shuffle_count
         FROM adaptive_difficulty
         WHERE player_id = ?"
    );

    if ($stmt) {
        $stmt->bind_param("i", $pid_val);
        $stmt->execute();
        $stmt->bind_result($db_size, $db_count);
        
        while ($stmt->fetch()) {
            $out_map[(int)$db_size] = clamp_adapt_count($db_size, $db_count);
        }

        $stmt->close();
    }

    return $out_map;
}

// Increases adaptive shuffle count once you win
function bump_user_adapt_win($db_link, $pid_val, $sz_in) {
    global $adapt_range_box;

    $clean_sz = clean_size_for_adapt($sz_in);
    $max_v = $adapt_range_box[$clean_sz]['max'];

    $user_map = get_user_adapt_levels($db_link, $pid_val);
    $next_v = $user_map[$clean_sz] + 4;

    // Keep the shuffle count within the maximum.
    if ($next_v > $max_v) {
        $next_v = $max_v;
    }

    $stmt = $db_link->prepare(
        "INSERT INTO adaptive_difficulty
            (player_id, puzzle_size, shuffle_count)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE shuffle_count = VALUES(shuffle_count)"
    );

    if (!$stmt) {
        return $user_map;
    }

    $stmt->bind_param("iii", $pid_val, $clean_sz, $next_v);

    if (!$stmt->execute()) {
        $stmt->close();
        return $user_map;
    }

    $stmt->close();

    $user_map[$clean_sz] = $next_v;

    return $user_map;
}



function make_adapt_line_str($adapt_list) {
    $parts_out = [];
    foreach ([2, 3, 4, 6, 8, 10] as $g_sz) {
        $mix_val = (int)($adapt_list[$g_sz] ?? 0);
        $parts_out[] = $g_sz . "x" . $g_sz . ": " . $mix_val . " shuffles";
    }
    return implode(" | ", $parts_out);
}



function get_player_bonus_hints($db_link, $pid_val) {
    $got_hints = 0;
    if ($pid_val <= 0) {
        return 0;
    }
    $h_stmt = $db_link->prepare("SELECT bonus_hints FROM players WHERE player_id = ?");
    if ($h_stmt) {
        $h_stmt->bind_param("i", $pid_val);
        $h_stmt->execute();
        $h_stmt->bind_result($db_bonus);
        if ($h_stmt->fetch()) {
            $got_hints = (int)$db_bonus;
        }
        $h_stmt->close();
    }
    if ($got_hints < 0) {
        $got_hints = 0;
    }
    return $got_hints;
}

function get_unlocked_achieves($db_link, $pid_val) {
    global $elf_achieve_list;
    $rows_out = [];
    if ($pid_val <= 0) {
        return $rows_out;
    }
    $a_stmt = $db_link->prepare("SELECT achieve_code, achieve_name, bonus_given, unlocked_at FROM player_achievements WHERE player_id = ? ORDER BY achieve_id ASC");
    if ($a_stmt) {
        $a_stmt->bind_param("i", $pid_val);
        $a_stmt->execute();
        $a_stmt->bind_result($a_code, $a_name, $a_bonus, $a_time);
        while ($a_stmt->fetch()) {
            $img_path = $elf_achieve_list[$a_code]['img'] ?? './Images/fast_elf.png';
            $desc_txt = $elf_achieve_list[$a_code]['desc'] ?? '';
            $rows_out[] = [
                'code'        => $a_code,
                'name'        => $a_name,
                'desc'        => $desc_txt,
                'bonus_given' => (int)$a_bonus,
                'unlocked_at' => $a_time,
                'img'         => $img_path
            ];
        }
        $a_stmt->close();
    }
    return $rows_out;
}


function check_and_give_achieves($db_link, $pid_val, $secs_val, $hints_used_val, $sz_val) {
    global $elf_achieve_list;

    $newly_won = [];

    if ($pid_val <= 0) {
        return $newly_won;
    }

    $earned_codes = [];

    if ((float)$secs_val < 60.0) {
        $earned_codes[] = 'fast_elf';
    }

    if ((int)$hints_used_val === 0) {
        $earned_codes[] = 'smart_elf';
    }

    if ((int)$sz_val === 10) {
        $earned_codes[] = 'master_elf';
    }

    // begins the transaction.
    if (!$db_link->begin_transaction()) {
        return $newly_won;
    }

    try {
        foreach ($earned_codes as $one_code) {
            if (!isset($elf_achieve_list[$one_code])) {
                continue;
            }

            $info_box = $elf_achieve_list[$one_code];
            $a_name = $info_box['name'];
            $b_amt = (int)$info_box['bonus'];
            $now_stamp = date('Y-m-d H:i:s');

            // Insert the achievement if the player hasn't earned it.
            $ins_a = $db_link->prepare(
                "INSERT IGNORE INTO player_achievements
                    (player_id, achieve_code, achieve_name, bonus_given, unlocked_at)
                 VALUES (?, ?, ?, ?, ?)"
            );

            // this treats a preparation/execution failure as a transaction failure.
            if (!$ins_a) {
                throw new Exception("Could not prepare achievement insert.");
            }

            $ins_a->bind_param(
                "issis",
                $pid_val,
                $one_code,
                $a_name,
                $b_amt,
                $now_stamp
            );

            if (!$ins_a->execute()) {
                $ins_a->close();
                throw new Exception("Could not insert achievement.");
            }

            $added_rows = $ins_a->affected_rows;
            $ins_a->close();

            // Only award hints if a new achievement was inserted.
            if ($added_rows > 0) {

                // bonus hints.
                $add_h = $db_link->prepare(
                    "UPDATE players
                     SET bonus_hints = bonus_hints + ?
                     WHERE player_id = ?"
                );

                if (!$add_h) {
                    throw new Exception("Could not prepare bonus hint update.");
                }

                $add_h->bind_param("ii", $b_amt, $pid_val);

                if (!$add_h->execute()) {
                    $add_h->close();
                    throw new Exception("Could not update bonus hints.");
                }

                //Makes sure the player record was actually updated.
                if ($add_h->affected_rows !== 1) {
                    $add_h->close();
                    throw new Exception("Player record was not updated.");
                }

                $add_h->close();

                $newly_won[] = [
                    'code'        => $one_code,
                    'name'        => $a_name,
                    'desc'        => $info_box['desc'],
                    'bonus_given' => $b_amt,
                    'unlocked_at' => $now_stamp,
                    'img'         => $info_box['img']
                ];
            }
        }

        // Commit both achievement records and hint rewards.
        if (!$db_link->commit()) {
            throw new Exception("Could not commit achievement transaction.");
        }

    } catch (Throwable $e) {

        //Undos all changes if anything fails.
        $db_link->rollback();

        return [];
    }

    return $newly_won;
}


//player statistics and top three scores 
function getStuffForUser($db_link, $pid_val) {
    
    $wins_count = 0;
    $sum_of_moves = 0;
    $sum_of_secs = 0;
    $total_xp_pts = 0;
    $top_list = [];

    //player current experience points
    $xp_stmt = $db_link->prepare(
        "SELECT xp FROM players WHERE player_id = ?"
    );

    if ($xp_stmt) {
        $xp_stmt->bind_param("i", $pid_val);
        $xp_stmt->execute();
        $xp_stmt->bind_result($db_xp);

        if ($xp_stmt->fetch()) {
            $total_xp_pts = (int)$db_xp;
        }

        $xp_stmt->close();
    }

    //Gets the Player averages and completed games
    $start_stmt = $db_link->prepare(
        "SELECT COUNT(*), COALESCE(SUM(moves), 0),
                COALESCE(SUM(completion_seconds), 0)
            FROM game_history
            WHERE player_id = ?"
    );

    if ($start_stmt) {
        $start_stmt->bind_param("i", $pid_val);
        $start_stmt->execute();
        $start_stmt->bind_result($wins_count, $sum_of_moves, $sum_of_secs);
        $start_stmt->fetch();
        $start_stmt->close();
    }

    $wins_count = (int)$wins_count;
    $sum_of_moves = (int)$sum_of_moves;
    $sum_of_secs = (float)$sum_of_secs;

    $avg_m = 0;
    $avg_t = 0;

    if ($wins_count > 0) {
        $avg_m = round($sum_of_moves / $wins_count, 1);
        $avg_t =round($sum_of_secs / $wins_count, 2);
    }

    //Player's best games
    $top_stmt = $db_link->prepare(
        "SELECT p.username, g.moves, g.completion_seconds,
                g.puzzle_size, g.difficulty, g.hints_used
        FROM game_history g
        INNER JOIN players p ON g.player_id = p.player_id
        WHERE g.player_id = ?
        ORDER BY g.moves ASC, g.completion_seconds ASC
        LIMIT 3"
    );

    if ($top_stmt) {
        $top_stmt->bind_param("i", $pid_val);
        $top_stmt->execute();

        $top_stmt->bind_result(
            $db_username,
            $db_moves,
            $db_seconds,
            $db_size,
            $db_difficulty,
            $db_hints
        );

        while ($top_stmt->fetch()) {
            $top_list[] = [
                'username' => $db_username,
                'moves' => (int)$db_moves,
                'completion_seconds' => (float)$db_seconds,
                'puzzle_size' => (int)$db_size,
                'difficulty' => $db_difficulty,
                'hints_used' => (int)$db_hints
            ];


        }

        $top_stmt->close();

    }

    return [
        'completed_runs' => $wins_count,
        'avg_moves' => $avg_m,
        'avg_time' => $avg_t,
        'xp' => $total_xp_pts,
        'leaderboard' => $top_list
    ];
      
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset ($_POST['action'])) {
    
    header('Content-Type: application/json');

    //Using a Bonus Hint
    if ($_POST['action'] === 'use_bonus_hint') {
        $cur_b = get_player_bonus_hints($conn, $player_id);
        if ($cur_b <= 0) {
            echo json_encode([
                'success' => false,
                'message' => 'No bonus hints left!',
                'bonus_hints' => 0
            ]);
            $conn->close();
            exit();
        }

        $sub_stmt = $conn->prepare("UPDATE players SET bonus_hints = bonus_hints - 1 WHERE player_id = ? AND bonus_hints > 0");
        $did_sub = false;
        if ($sub_stmt) {
            $sub_stmt->bind_param("i", $player_id);
            $sub_stmt->execute();
            $did_sub = ($sub_stmt->affected_rows > 0);
            $sub_stmt->close();
        }

        $after_b = get_player_bonus_hints($conn, $player_id);
        echo json_encode([
            'success' => $did_sub,
            'message' => $did_sub ? 'Used 1 bonus hint!' : 'No bonus hints left!',
            'bonus_hints' => $after_b
        ]);
        $conn->close();
        exit();
    }

    // Saves Preferred settings
    if ($_POST['action'] === 'save_prefs') {
        $picked_night = $_POST['pref_night_dark'] ?? 'auto';
        if (!in_array($picked_night, ['auto', 'manual'], true)) {
            echo json_encode([
                'success' => false,
                'message' => 'Bad night preference.'
            ]);
            $conn->close();
            exit();
        }

        $_SESSION['pref_night_dark'] = $picked_night;

        echo json_encode([
            'success' => true,
            'message' => 'Saved night preference!',
            'pref_night_dark' => $picked_night
        ]);
        $conn->close();
        exit();
    }

    // Starts a Round
    if ($_POST['action'] === 'start_round') {
        
        $puzzleSize = filter_input(INPUT_POST, 'puzzle_size', FILTER_VALIDATE_INT);
        $difficulty = $_POST['difficulty'] ?? '';

        if (!in_array($puzzleSize, [2, 3, 4, 6, 8, 10], true) || !in_array($difficulty, ['easy', 'medium', 'hard', 'adaptive'], true)) {
            
           echo json_encode([
            'success' => false,
            'message' => 'Invaild puzzle settings.'
           ]);
           $conn->close();
           exit();
        }

        //makes a new round
        $_SESSION['round_id'] = bin2hex(random_bytes(16));
        $_SESSION['round_start'] = microtime(true);
        $_SESSION['round_active'] = true;
        $_SESSION['round_puzzle_size'] = $puzzleSize;
        $_SESSION['round_difficulty'] = $difficulty;

        $fresh_pack = getStuffForUser($conn, $player_id);
        $adapt_now = get_user_adapt_levels($conn, $player_id);
        $b_now = get_player_bonus_hints($conn, $player_id);
        $a_now = get_unlocked_achieves($conn, $player_id);

        echo json_encode([
            'success' => true,
            'message' => 'GAME START',
            'stats' => $fresh_pack,
            'leaderboard' => $fresh_pack['leaderboard'],
            'adaptive_shuffles' => $adapt_now,
            'bonus_hints' => $b_now,
            'achievements' => $a_now
        ]);

        $conn->close();
        exit();
    }
    
    //Finish Round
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
            $conn->close();
            exit();
        }

        $moves = filter_input(INPUT_POST, 'moves', FILTER_VALIDATE_INT);

        if ($moves === false || $moves === null || $moves < 0) {
            echo json_encode([
                'success' => false,
                'message' => 'Invaild Move Counts'
            ]);
            $conn->close();
            exit();
        }

        //validates that a hint was used
        $hints_used_in = filter_input(INPUT_POST, 'hints_used', FILTER_VALIDATE_INT);
        
        if ($hints_used_in === false || $hints_used_in === null || $hints_used_in < 0) {
            echo json_encode([
                'success' => false,
                'message' => 'Invalid hint count.'
            ]);

            $conn->close();
            exit();
        }
        

        $finishTime = microtime(true);
        $elapsedSeconds = round(
            $finishTime - $_SESSION['round_start'],
            2
        );

        if ($elapsedSeconds < 0) {
            echo json_encode([
                'success' => false,
                'message' => 'Invaild Completion time.'
            ]);

            $conn->close();
            exit();
        }

        if ($elapsedSeconds <= 0) {
            $elapsedSeconds = 0.01;
        }

        $round_sz = clean_size_for_adapt($_SESSION['round_puzzle_size'] ?? 4);
        $round_diff = (string)($_SESSION['round_difficulty'] ?? 'medium');

        if (!in_array($round_diff, ['easy', 'medium', 'hard', 'adaptive'], true)) {
            echo json_encode([
                'success' => false,
                'message' => 'Invalid round dfficulty.'
            ]);

            $conn->close();
            exit();
        }

        //save score 
        $round_id = $_SESSION['round_id'] ?? '';

        if (!preg_match('/^[a-f0-9]{32}$/', $round_id)) {
            echo json_encode([
                'success' => false,
                'message' => 'Missing round ID.'
            ]);

            $conn->close();
            exit();
        }

        $completed_at = date('Y-m-d H:i:s');

        //xp formula
        $earned_xp = 50 + ($round_sz * 10);

        //start sql transation
        $conn->begin_transaction();

        try {
            //save finished game
            $score_stmt = $conn->prepare(
                "INSERT INTO game_history 
                    (player_id, round_id, puzzle_size, difficulty, moves, completion_seconds, hints_used, completed_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );

            if (!$score_stmt) {
                throw new Exception("could not prepare score statement");
            }

            $score_stmt->bind_param(
                'isisidis',
                $player_id,
                $round_id,
                $round_sz,
                $round_diff,
                $moves,
                $elapsedSeconds,
                $hints_used_in,
                $completed_at
            );

            if (!$score_stmt->execute()) {
                throw new Exception("Could not save game score.");
            }

            $score_stmt->close();

            //add xp to player account

            $xp_stmt = $conn->prepare(
                "UPDATE players
                SET xp = xp + ?
                WHERE player_id = ?"
            );

            if (!$xp_stmt) {
                throw new Exception("Could not prepare XP statement.");
            }

            $xp_stmt->bind_param(
                "ii",
                $earned_xp,
                $player_id
            );

            if (!$xp_stmt->execute()) {
                 throw new Exception("Could not update player XP.");
            }

            $xp_stmt->close();

            $conn->commit();

        } catch (Throwable $e) {
   
             //undo operations if something goes wrong
            $conn->rollback();

            echo json_encode([
                'success' => false,
                'message' => 'Failed to save score or the XP'
            ]);

            $conn->close();
            exit();
        }
        //mark the round is finished
        $_SESSION['round_active'] = false;

        //updates adaptive difficulty
        $adapt_after = get_user_adapt_levels($conn, $player_id);

        if ($round_diff === 'adaptive') {
            $adapt_after = bump_user_adapt_win(
                $conn,
                $player_id,
                $round_sz
            );
        }

       //check achivements
       $new_achieves = check_and_give_achieves(
          $conn,
          $player_id,
          $elapsedSeconds,
          (int)$hints_used_in,
          $round_sz
        );

        $b_after = get_player_bonus_hints($conn, $player_id);
        $a_after = get_unlocked_achieves($conn, $player_id);
        $after_pack = getStuffForUser($conn, $player_id);

        echo json_encode([
            'success' => true,
            'message' => 'Score has been saved!',
            'completion_seconds' => $elapsedSeconds,
            'moves' => $moves,
            'stats' => $after_pack,
            'leaderboard' => $after_pack['leaderboard'],
            'adaptive_shuffles' => $adapt_after,
            'bonus_hints' => $b_after,
            'achievements' => $a_after,
            'new_achievements' => $new_achieves
        ]);
        
        $conn->close();
        exit();
    }

    if ($_POST['action'] === 'get_stats') {
        $stat_pack = getStuffForUser($conn, $player_id);
        
        echo json_encode([
            'success' => true,
            'stats' => $stat_pack,
            'leaderboard' => $stat_pack['leaderboard'],
            'adaptive_shuffles' => get_user_adapt_levels($conn, $player_id),
            'bonus_hints' => get_player_bonus_hints($conn, $player_id),
            'achievements' => get_unlocked_achieves($conn, $player_id)
        ]);
        $conn->close();
        exit();
    }

    //incase a unknown action appears in the website.
    echo json_encode([
        'success' => false,
        'message' => 'Unfamilier action D:'
    ]);
    $conn->close();
    exit();
}

//intial page load
$init_stuff = getStuffForUser($conn, $player_id);
$init_adapt_map = get_user_adapt_levels($conn, $player_id);
$init_adapt_text = make_adapt_line_str($init_adapt_map);
$init_bonus_hints = get_player_bonus_hints($conn, $player_id);
$init_achieves = get_unlocked_achieves($conn, $player_id);
$conn->close();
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
                    <p id="xp_box_p">XP: <?php echo (int)$init_stuff['xp']; ?> | Runs: <?php echo (int)$init_stuff['completed_runs']; ?></p>
                </div>
                
                <div class="average">
                    <p><b>Average Moves & time</b></p>
                    <p id="avg_box_p">Avg Moves: <?php echo htmlspecialchars((string)$init_stuff['avg_moves'], ENT_QUOTES, 'UTF-8'); ?> | Avg Time: <?php echo htmlspecialchars((string)$init_stuff['avg_time'], ENT_QUOTES, 'UTF-8'); ?>s</p>
                </div>

                <div class="progress">
                    <p><b>Progress</b></p>
                    <div id="board_box_div">
                        <?php if (count($init_stuff['leaderboard']) == 0): ?>
                            <p>No runs saved yet.</p>
                        <?php else: ?>
                            <?php foreach ($init_stuff['leaderboard'] as $idx_num => $spot_item): ?>
                                <?php
                                    $one_sz = (int)($spot_item['puzzle_size'] ?? 4);
                                    $one_diff = (string)($spot_item['difficulty'] ?? 'medium');
                                    $one_hints = (int)($spot_item['hints_used'] ?? 0);
                                ?>
                                <p><?php echo ($idx_num + 1); ?>. <?php echo htmlspecialchars((string)($spot_item['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> | Moves: <?php echo (int)($spot_item['moves'] ?? 0); ?> | Time: <?php echo htmlspecialchars((string)($spot_item['completion_seconds'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>s | Diff: <?php echo htmlspecialchars($one_diff, ENT_QUOTES, 'UTF-8'); ?> | Size: <?php echo $one_sz . "x" . $one_sz; ?> | Hints Used: <?php echo $one_hints; ?></p>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="adapt_box">
                    <p><b>Adaptive Difficulty</b></p>
                    <p id="adapt_shuffles_p"><?php echo htmlspecialchars($init_adapt_text, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>

            </div>

            <div class="elf_achieve_box" id="elf_achieve_box">
                <p><b>Achievements</b></p>
                <p id="bonus_hints_p">Bonus Hints: <?php echo (int)$init_bonus_hints; ?></p>
                <div id="achieve_list_div">
                    <?php if (count($init_achieves) == 0): ?>
                        <p>No achievements.</p>
                    <?php else: ?>
                        <?php foreach ($init_achieves as $one_ach): ?>
                            <div class="elf_achieve_item">
                                <img class="elf_achieve_pic" src="<?php echo htmlspecialchars((string)($one_ach['img'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars((string)($one_ach['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                <span><?php echo htmlspecialchars((string)($one_ach['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> (+<?php echo (int)($one_ach['bonus_given'] ?? 0); ?> bonus hints)</span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="log-out">
                <a href="santa.php?logout=1">Log Out</a>
            </div>
        
        </main>

        <div class="my_pref_box" id="my_pref_box">
            <p class="my_pref_title"><b>Preferred Settings</b></p>
            <div class="my_pref_row">
                <label for="pref_night_sel">Night Dark Mode:</label>
                <select id="pref_night_sel">
                    <option value="auto" <?php echo $pref_night_now === 'auto' ? 'selected' : ''; ?>>Auto at Night</option>
                    <option value="manual" <?php echo $pref_night_now === 'manual' ? 'selected' : ''; ?>>Manual Only</option>
                </select>
            </div>
            <button type="button" id="save_pref_btn">Save Pref</button>
            <p id="pref_status_msg"></p>
        </div>
    </body>
</html>