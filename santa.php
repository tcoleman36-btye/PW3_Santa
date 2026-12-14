<?php
session_start();

require_once __DIR__ . '/db.php';

if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

if (!isset($_SESSION['authorized']) || $_SESSION['authorized'] !== true || !isset($_SESSION['player_id'])) {
    header("Location: login.php");
    exit();
}

//Looks
$playerID = (int)$_SESSION['player_id'];
require_once __DIR__ . '/db.php';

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

$pref_night_now = (string)($_SESSION['pref_night_dark'] ?? 'auto');
if (!in_array($pref_night_now, ['auto', 'manual'], true)) {
    $pref_night_now = 'auto';
}

$size_order_list = [2, 3, 4, 6, 8, 10];

$chapter_story_map = [
    2 => [
        'chap_num' => 1,
        'title'    => 'Chapter 1',
        'story'    => 'Oh, no! The toy making machines stopped working right before christmas!'
    ],
    3 => [
        'chap_num' => 2,
        'title'    => 'Chapter 2',
        'story'    => 'The head elf gets his wrench and tries fixing the gears.'
    ],
    4 => [
        'chap_num' => 3,
        'title'    => 'Chapter 3',
        'story'    => 'Santa nervously checks his clock as it gets closer and closer to midnight.'
    ],
    6 => [
        'chap_num' => 4,
        'title'    => 'Chapter 4',
        'story'    => 'After one final twist, the head elf finally fixes the machine!'
    ],
    8 => [
        'chap_num' => 5,
        'title'    => 'Chapter 5',
        'story'    => 'All of the conveyor belts start brimming back to life!'
    ],
    10 => [
        'chap_num' => 6,
        'title'    => 'Chapter 6',
        'story'    => 'The elves cheered as Santa lifts is sleigh into the sky!'
    ]
];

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

function get_next_unlock_size($cur_sz) {
    global $size_order_list;
    $pos = array_search((int)$cur_sz, $size_order_list, true);
    if ($pos === false || $pos >= count($size_order_list) - 1) {
        return null;
    }
    return $size_order_list[$pos + 1];
}

function get_player_puzzle_level($db_link, $pid_val) {
    $lvl_out = 2;
    if ($pid_val <= 0) {
        return $lvl_out;
    }
    $p_stmt = $db_link->prepare("SELECT puzzle_level FROM players WHERE player_id = ?");
    if ($p_stmt) {
        $p_stmt->bind_param("i", $pid_val);
        $p_stmt->execute();
        $p_stmt->bind_result($db_lvl);
        if ($p_stmt->fetch()) {
            $lvl_out = clean_size_for_adapt($db_lvl);
        }
        $p_stmt->close();
    }
    return $lvl_out;
}

function advance_player_puzzle_level($db_link, $pid_val, $played_sz) {
    $cur_lvl = get_player_puzzle_level($db_link, $pid_val);
    $next_sz = get_next_unlock_size($played_sz);
    $did_step_up = false;
    $new_lvl = $cur_lvl;

    if ($pid_val > 0 && (int)$played_sz === $cur_lvl && $next_sz !== null) {
        $upd_lvl = $db_link->prepare("UPDATE players SET puzzle_level = ? WHERE player_id = ?");
        if ($upd_lvl) {
            $upd_lvl->bind_param("ii", $next_sz, $pid_val);
            $upd_lvl->execute();
            if ($upd_lvl->affected_rows >= 0) {
                $new_lvl = $next_sz;
                $did_step_up = true;
            }
            $upd_lvl->close();
        }
    }

    return [
        'advanced'     => $did_step_up,
        'puzzle_level' => $new_lvl
    ];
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

function save_adapt_file_box($data_arr) {
    $adapt_file_path = __DIR__ . '/adaptive-difficulty';
    if (!is_array($data_arr)) {
        return false;
    }
    $encoded = json_encode($data_arr, JSON_PRETTY_PRINT);
    if ($encoded === false) {
        return false;
    }
    $wrote = @file_put_contents($adapt_file_path, $encoded, LOCK_EX);
    return $wrote !== false;
}

function get_user_adapt_levels($player_name) {
    global $adapt_range_box;
    $safe_name = clean_user_key_name($player_name);
    $all_data = load_adapt_file_box();
    $one_user = ($safe_name !== '' && isset($all_data[$safe_name]) && is_array($all_data[$safe_name]))
        ? $all_data[$safe_name]
        : [];

    $out_map = [];
    foreach ([2, 3, 4, 6, 8, 10] as $sz_item) {
        $def_min = $adapt_range_box[$sz_item]['min'];
        $raw_cur = $one_user[(string)$sz_item] ?? $def_min;
        $out_map[$sz_item] = clamp_adapt_count($sz_item, $raw_cur);
    }
    return $out_map;
}

function make_adapt_line_str($adapt_list) {
    $parts_out = [];
    foreach ([2, 3, 4, 6, 8, 10] as $g_sz) {
        $mix_val = (int)($adapt_list[$g_sz] ?? 0);
        $parts_out[] = $g_sz . "x" . $g_sz . ": " . $mix_val . " shuffles";
    }
    return implode(" | ", $parts_out);
}

function bump_user_adapt_win($player_name, $sz_in) {
    global $adapt_range_box;
    $safe_name = clean_user_key_name($player_name);
    $clean_sz = clean_size_for_adapt($sz_in);
    $max_v = $adapt_range_box[$clean_sz]['max'];

    $user_map = get_user_adapt_levels($safe_name);
    $cur_v = $user_map[$clean_sz];
    $next_v = $cur_v + 4;
    if ($next_v > $max_v) {
        $next_v = $max_v;
    }
    $user_map[$clean_sz] = $next_v;

    if ($safe_name !== '') {
        $all_data = load_adapt_file_box();
        $all_data[$safe_name] = $user_map;
        save_adapt_file_box($all_data);
    }

    return $user_map;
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

    foreach ($earned_codes as $one_code) {
        if (!isset($elf_achieve_list[$one_code])) {
            continue;
        }
        $info_box = $elf_achieve_list[$one_code];
        $a_name = $info_box['name'];
        $b_amt = (int)$info_box['bonus'];
        $now_stamp = date('Y-m-d H:i:s');

        $ins_a = $db_link->prepare("INSERT IGNORE INTO player_achievements (player_id, achieve_code, achieve_name, bonus_given, unlocked_at) VALUES (?, ?, ?, ?, ?)");
        if ($ins_a) {
            $ins_a->bind_param("issis", $pid_val, $one_code, $a_name, $b_amt, $now_stamp);
            $ins_a->execute();
            $added_rows = $ins_a->affected_rows;
            $ins_a->close();

            if ($added_rows > 0) {
                $add_h = $db_link->prepare("UPDATE players SET bonus_hints = bonus_hints + ? WHERE player_id = ?");
                if ($add_h) {
                    $add_h->bind_param("ii", $b_amt, $pid_val);
                    $add_h->execute();
                    $add_h->close();
                }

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
    }

    return $newly_won;
}

function getStuffForUser($who_playing) {
    $path_to_scores = __DIR__ . '/scores.txt';
    $wins_count = 0;
    $sum_of_moves = 0;
    $sum_of_secs = 0;
    $total_xp_pts = 0;
    $top_list = [];

    if (file_exists($path_to_scores)) {
        $all_file_lines = file($path_to_scores, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($all_file_lines as $one_txt_line) {
            $parsed_entry = json_decode($one_txt_line, true);
            if (is_array($parsed_entry)) {
                if (($parsed_entry['username'] ?? '') === $who_playing) {
                    $top_list[] = $parsed_entry;
                    $wins_count = $wins_count + 1;
                    $sum_of_moves = $sum_of_moves + (int)($parsed_entry['moves'] ?? 0);
                    $sum_of_secs = $sum_of_secs + (float)($parsed_entry['completion_seconds'] ?? 0);
                    $grid_pts = (int)($parsed_entry['puzzle_size'] ?? 4);
                    $total_xp_pts = $total_xp_pts + 50 + ($grid_pts * 10);
                }
            }
        }
    }

    usort($top_list, function($first_item, $second_item) {
        $m1 = (int)($first_item['moves'] ?? 999999);
        $m2 = (int)($second_item['moves'] ?? 999999);
        if ($m1 == $m2) {
            $s1 = (float)($first_item['completion_seconds'] ?? 999999);
            $s2 = (float)($second_item['completion_seconds'] ?? 999999);
            if ($s1 == $s2) return 0;
            return ($s1 < $s2) ? -1 : 1;
        }
        return ($m1 < $m2) ? -1 : 1;
    });

    $avg_m = 0;
    $avg_t = 0;
    if ($wins_count > 0) {
        $avg_m = round($sum_of_moves / $wins_count, 1);
        $avg_t = round($sum_of_secs / $wins_count, 2);
    }

    return [
        'completed_runs' => $wins_count,
        'avg_moves' => $avg_m,
        'avg_time' => $avg_t,
        'xp' => $total_xp_pts,
        'leaderboard' => array_slice($top_list, 0, 3)
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset ($_POST['action'])) {
    
    header('Content-Type: application/json');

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

    if ($_POST['action'] === 'start_round') {
        
        $puzzleSize = filter_input(INPUT_POST, 'puzzle_size', FILTER_VALIDATE_INT);
        $difficulty = $_POST['difficulty'] ?? '';
        $cur_unlocked_sz = get_player_puzzle_level($conn, $player_id);

        if (!in_array($puzzleSize, [2, 3, 4, 6, 8, 10], true) || !in_array($difficulty, ['easy', 'medium', 'hard', 'adaptive'], true)) {
            
           echo json_encode([
            'success' => false,
            'message' => 'Invaild puzzle settings.'
           ]);
           $conn->close();
           exit();
        }

        $p_pos = array_search((int)$puzzleSize, $size_order_list, true);
        $u_pos = array_search((int)$cur_unlocked_sz, $size_order_list, true);
        if ($p_pos === false || $u_pos === false || $p_pos > $u_pos) {
            echo json_encode([
                'success' => false,
                'message' => 'Finish earlier chapters to unlock ' . $puzzleSize . 'x' . $puzzleSize . '.'
            ]);
            $conn->close();
            exit();
        }

        $_SESSION['round_id'] = bin2hex(random_bytes(16));
        $_SESSION['round_start'] = microtime(true);
        $_SESSION['round_active'] = true;
        $_SESSION['round_puzzle_size'] = $puzzleSize;
        $_SESSION['round_difficulty'] = $difficulty;

        $fresh_pack = getStuffForUser($username);
        $adapt_now = get_user_adapt_levels($username);
        $b_now = get_player_bonus_hints($conn, $player_id);
        $a_now = get_unlocked_achieves($conn, $player_id);

        echo json_encode([
            'success' => true,
            'message' => 'GAME START',
            'stats' => $fresh_pack,
            'leaderboard' => $fresh_pack['leaderboard'],
            'adaptive_shuffles' => $adapt_now,
            'bonus_hints' => $b_now,
            'achievements' => $a_now,
            'puzzle_level' => $cur_unlocked_sz
        ]);

        $conn->close();
        exit();
    }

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

        $hints_used_in = filter_input(INPUT_POST, 'hints_used', FILTER_VALIDATE_INT);
        if ($hints_used_in === false || $hints_used_in === null || $hints_used_in < 0) {
            $hints_used_in = 0;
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

        $score = [
            'username' => $username,
            'round_id' => $_SESSION['round_id'],
            'completion_seconds' => $elapsedSeconds,
            'moves' => $moves,
            'puzzle_size' => $round_sz,
            'difficulty' => $round_diff,
            'hints_used' => (int)$hints_used_in,
            'completed_at' => date('Y-m-d H:i:s')
        ];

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
            $conn->close();
            exit();
        }

        $_SESSION['round_active'] = false;

        $adapt_after = get_user_adapt_levels($username);
        if ($round_diff === 'adaptive') {
            $adapt_after = bump_user_adapt_win($username, $round_sz);
        }

        $step_res = advance_player_puzzle_level($conn, $player_id, $round_sz);
        $did_advance = $step_res['advanced'];
        $lvl_after = $step_res['puzzle_level'];

        $next_chap_box = null;
        if ($did_advance && isset($chapter_story_map[$lvl_after])) {
            $next_chap_box = $chapter_story_map[$lvl_after];
            $next_chap_box['next_size'] = $lvl_after;
        }

        $new_achieves = check_and_give_achieves($conn, $player_id, $elapsedSeconds, (int)$hints_used_in, $round_sz);
        $b_after = get_player_bonus_hints($conn, $player_id);
        $a_after = get_unlocked_achieves($conn, $player_id);
        $after_pack = getStuffForUser($username);

        echo json_encode([
            'success' => true,
            'message' => 'Score has been Saved!',
            'completion_seconds' => $elapsedSeconds,
            'moves' => $moves,
            'stats' => $after_pack,
            'leaderboard' => $after_pack['leaderboard'],
            'adaptive_shuffles' => $adapt_after,
            'bonus_hints' => $b_after,
            'achievements' => $a_after,
            'new_achievements' => $new_achieves,
            'puzzle_level' => $lvl_after,
            'advanced_level' => $did_advance,
            'next_chapter' => $next_chap_box
        ]);
        $conn->close();
        exit();
    }

    if ($_POST['action'] === 'get_stats') {
        $stat_pack = getStuffForUser($username);
        echo json_encode([
            'success' => true,
            'stats' => $stat_pack,
            'leaderboard' => $stat_pack['leaderboard'],
            'adaptive_shuffles' => get_user_adapt_levels($username),
            'bonus_hints' => get_player_bonus_hints($conn, $player_id),
            'achievements' => get_unlocked_achieves($conn, $player_id),
            'puzzle_level' => get_player_puzzle_level($conn, $player_id)
        ]);
        $conn->close();
        exit();
    }

    echo json_encode([
        'success' => false,
        'message' => 'Unfamilier action D:'
    ]);
    $conn->close();
    exit();
}

$init_stuff = getStuffForUser($username);
$init_adapt_map = get_user_adapt_levels($username);
$init_adapt_text = make_adapt_line_str($init_adapt_map);
$init_bonus_hints = get_player_bonus_hints($conn, $player_id);
$init_achieves = get_unlocked_achieves($conn, $player_id);
$init_puzzle_lvl = get_player_puzzle_level($conn, $player_id);
$init_lvl_pos = array_search((int)$init_puzzle_lvl, $size_order_list, true);
if ($init_lvl_pos === false) {
    $init_lvl_pos = 0;
}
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
                                <?php foreach ($size_order_list as $opt_idx => $sz_opt): ?>
                                    <option value="<?php echo $sz_opt; ?>" <?php echo $opt_idx === $init_lvl_pos ? 'selected' : ''; ?> <?php echo $opt_idx > $init_lvl_pos ? 'disabled' : ''; ?>><?php echo $sz_opt . "x" . $sz_opt; ?></option>
                                <?php endforeach; ?>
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
                                <?php
                                    $one_sz = (int)($spot_item['puzzle_size'] ?? 4);
                                    $one_diff = (string)($spot_item['difficulty'] ?? 'medium');
                                    $one_hints = (int)($spot_item['hints_used'] ?? 0);
                                ?>
                                <p><?php echo ($idx_num + 1); ?>. <?php echo htmlspecialchars((string)($spot_item['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> | Moves: <?php echo (int)($spot_item['moves'] ?? 0); ?> | Time: <?php echo htmlspecialchars((string)($spot_item['completion_seconds'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>s | Diff: <?php echo htmlspecialchars($one_diff, ENT_QUOTES, 'UTF-8'); ?> | Size: <?php echo$one_sz . "x" . $one_sz; ?> | Hints Used: <?php echo$one_hints; ?></p>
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
                        <p>No achievements unlocked yet.</p>
                    <?php else: ?>
                        <?php foreach ($init_achieves as$one_ach): ?>
                            <div class="elf_achieve_item">
                                <img class="elf_achieve_pic" src="<?php echo htmlspecialchars((string)($one_ach['img'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars((string)($one_ach['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                <div>
                                    <div><b><?php echo htmlspecialchars((string)($one_ach['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></b></div>
                                    <div><?php echo htmlspecialchars((string)($one_ach['desc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
                                    <div>Bonus Hints: +<?php echo (int)($one_ach['bonus_given'] ?? 0); ?></div>
                                </div>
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