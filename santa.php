<?php
session_start();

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

$username = $_SESSION['username'] ?? '';

$adapt_range_box = [
    2  => ['min' => 10, 'max' => 30],
    3  => ['min' => 20, 'max' => 40],
    4  => ['min' => 30, 'max' => 50],
    6  => ['min' => 40, 'max' => 60],
    8  => ['min' => 45, 'max' => 65],
    10 => ['min' => 55, 'max' => 75],
];

function clean_user_key_name($raw_u) {
    $u_str = trim((string)$raw_u);
    if ($u_str === '' || strlen($u_str) > 50) {
        return '';
    }
    if (strpos($u_str, '|') !== false || strpos($u_str, "\n") !== false || strpos($u_str, "\r") !== false) {
        return '';
    }
    return $u_str;
}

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

function load_adapt_file_box() {
    $adapt_file_path = __DIR__ . '/adaptive-difficulty';
    if (!file_exists($adapt_file_path)) {
        return [];
    }
    $raw_txt = @file_get_contents($adapt_file_path);
    if ($raw_txt === false || trim($raw_txt) === '') {
        return [];
    }
    $parsed_arr = json_decode($raw_txt, true);
    if (!is_array($parsed_arr)) {
        return [];
    }
    return $parsed_arr;
}

function save_adapt_file_box($data_arr) {$adapt_file_path = __DIR__ . '/adaptive-difficulty';
    if (!is_array($data_arr)) {
        return false;
    }
    $encoded = json_encode($data_arr, JSON_PRETTY_PRINT);
    if ($encoded === false) {
        return false;
    }$wrote = @file_put_contents($adapt_file_path,$encoded, LOCK_EX);
    return $wrote !== false;
}

function get_user_adapt_levels($player_name) {
    global $adapt_range_box;
    $safe_name = clean_user_key_name($player_name);$all_data = load_adapt_file_box();
    $one_user = ($safe_name !== '' && isset($all_data[$safe_name]) && is_array($all_data[$safe_name]))
        ? $all_data[$safe_name]
        : [];

    $out_map = [];
    foreach ([2, 3, 4, 6, 8, 10] as $sz_item) {$def_min = $adapt_range_box[$sz_item]['min'];
        $raw_cur =$one_user[(string)$sz_item] ?? $def_min;
        $out_map[$sz_item] = clamp_adapt_count($sz_item,$raw_cur);
    }
    return $out_map;
}

function make_adapt_line_str($adapt_list) {$parts_out = [];
    foreach ([2, 3, 4, 6, 8, 10] as $g_sz) {$mix_val = (int)($adapt_list[$g_sz] ?? 0);
        $parts_out[] =$g_sz . "x" . $g_sz . ": " . $mix_val . " shuffles";
    }
    return implode(" | ", $parts_out);
}

function bump_user_adapt_win($player_name,$sz_in) {
    global $adapt_range_box;
    $safe_name = clean_user_key_name($player_name);$clean_sz = clean_size_for_adapt($sz_in);$max_v = $adapt_range_box[$clean_sz]['max'];

    $user_map = get_user_adapt_levels($safe_name);$cur_v = $user_map[$clean_sz];
    $next_v =$cur_v + 4;
    if ($next_v >$max_v) {
        $next_v =$max_v;
    }
    $user_map[$clean_sz] =$next_v;

    if ($safe_name !== '') {
        $all_data = load_adapt_file_box();$all_data[$safe_name] =$user_map;
        save_adapt_file_box($all_data);
    }

    return $user_map;
}

function getStuffForUser($who_playing) {
    $path_to_scores = __DIR__ . '/scores.txt';$wins_count = 0;
    $sum_of_moves = 0;
    $sum_of_secs = 0;
    $total_xp_pts = 0;
    $top_list = [];

    if (file_exists($path_to_scores)) {
        $all_file_lines = file($path_to_scores, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($all_file_lines as$one_txt_line) {
            $parsed_entry = json_decode($one_txt_line, true);
            if (is_array($parsed_entry)) {
                $top_list[] =$parsed_entry;
                if (($parsed_entry['username'] ?? '') ===$who_playing) {
                    $wins_count =$wins_count + 1;
                    $sum_of_moves = $sum_of_moves + (int)($parsed_entry['moves'] ?? 0);
                    $sum_of_secs =$sum_of_secs + (float)($parsed_entry['completion_seconds'] ?? 0);$grid_pts = (int)($parsed_entry['puzzle_size'] ?? 4);$total_xp_pts = $total_xp_pts + 50 + ($grid_pts * 10);
                }
            }
        }
    }

    usort($top_list, function($first_item,$second_item) {
        $m1 = (int)($first_item['moves'] ?? 999999);
        $m2 = (int)($second_item['moves'] ?? 999999);
        if ($m1 ==$m2) {
            $s1 = (float)($first_item['completion_seconds'] ?? 999999);
            $s2 = (float)($second_item['completion_seconds'] ?? 999999);
            if ($s1 ==$s2) return 0;
            return ($s1 <$s2) ? -1 : 1;
        }
        return ($m1 <$m2) ? -1 : 1;
    });

    $avg_m = 0;
    $avg_t = 0;
    if ($wins_count > 0) {
        $avg_m = round($sum_of_moves / $wins_count, 1);$avg_t = round($sum_of_secs / $wins_count, 2);
    }

    return [
        'completed_runs' => $wins_count,
        'avg_moves' => $avg_m,
        'avg_time' => $avg_t,
        'xp' => $total_xp_pts,
        'leaderboard' => array_slice($top_list, 0, 3)
    ];
}

//making it so request will be handled in JavaScript.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset ($_POST['action'])) {
    
    header('Content-Type: application/json');

    //starting the new round
    if ($_POST['action'] === 'start_round') {$puzzleSize = filter_input(INPUT_POST, 'puzzle_size', FILTER_VALIDATE_INT);
        $difficulty =$_POST['difficulty'] ?? '';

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
        $_SESSION['round_start'] = microtime(true);$_SESSION['round_active'] = true;
        $_SESSION['round_puzzle_size'] =$puzzleSize;
        $_SESSION['round_difficulty'] =$difficulty;

        $fresh_pack = getStuffForUser($username);
        $adapt_now = get_user_adapt_levels($username);

        echo json_encode([
            'success' => true,
            'message' => 'GAME START',
            'stats' => $fresh_pack,
            'leaderboard' => $fresh_pack['leaderboard'],
            'adaptive_shuffles' => $adapt_now
        ]);

        exit();
    }

    // Finishing Round
    if ($_POST['action'] === 'finish_round') {

        if (
            !isset($_SESSION['round_active']) ||$_SESSION['round_active'] !== true ||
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

        if ($moves === false || $moves === null ||$moves < 0) {
            echo json_encode([
                'success' => false,
                'message' => 'Invaild Move Counts'
            ]);
            exit();
        }

        $finishTime = microtime(true);$elapsedSeconds = round(
            $finishTime -$_SESSION['round_start'],
            2
        );

        if ($elapsedSeconds < 0) {
            echo json_encode([
                'success' => false,
                'message' => 'Invaild Completion time.'
            ]);

            exit();
        }

        if ($elapsedSeconds <= 0) {$elapsedSeconds = 0.01;
        }

        $round_sz = clean_size_for_adapt($_SESSION['round_puzzle_size'] ?? 4);
        $round_diff = (string)($_SESSION['round_difficulty'] ?? 'medium');

        $score = [
            'username' => $username,
            'round_id' => $_SESSION['round_id'],
            'completion_seconds' => $elapsedSeconds,
            'moves' => $moves,
            'puzzle_size' => $round_sz,
            'difficulty' => $round_diff,
            'completed_at' => date('Y-m-d H:i:s')
        ];

        //saves the score, and will likely be used for the SQL
        $scorefiles = __DIR__ . '/scores.txt';

        $saved = file_put_contents($scorefiles,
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

        $adapt_after = get_user_adapt_levels($username);
        if ($round_diff === 'adaptive') {$adapt_after = bump_user_adapt_win($username,$round_sz);
        }

        $after_pack = getStuffForUser($username);

        echo json_encode([
            'success' => true,
            'message' => 'Score has been Saved!',
            'completion_seconds' => $elapsedSeconds,
            'moves' => $moves,
            'stats' => $after_pack,
            'leaderboard' => $after_pack['leaderboard'],
            'adaptive_shuffles' => $adapt_after
        ]);
        exit();
    }

    if ($_POST['action'] === 'get_stats') {
        $stat_pack = getStuffForUser($username);
        echo json_encode([
            'success' => true,
            'stats' => $stat_pack,
            'leaderboard' => $stat_pack['leaderboard'],
            'adaptive_shuffles' => get_user_adapt_levels($username)
        ]);
        exit();
    }

    //Invalid Action
    echo json_encode([
        'success' => false,
        'message' => 'Unfamilier action D:'
    ]);
}

$init_stuff = getStuffForUser($username);
$init_adapt_map = get_user_adapt_levels($username);
$init_adapt_text = make_adapt_line_str($init_adapt_map);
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
                            <?php foreach ($init_stuff['leaderboard'] as $idx_num =>$spot_item): ?>
                                <p><?php echo ($idx_num + 1); ?>. <?php echo htmlspecialchars((string)($spot_item['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> | Moves: <?php echo (int)($spot_item['moves'] ?? 0); ?> | Time: <?php echo htmlspecialchars((string)($spot_item['completion_seconds'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>s</p>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="adapt_box">
                    <p><b>Adaptive Difficulty</b></p>
                    <p id="adapt_shuffles_p"><?php echo htmlspecialchars($init_adapt_text, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>

            </div>

            <div class="log-out">
                <a href="santa.php?logout=1">Log Out</a>
            </div>
        
        </main>
    </body>
</html>