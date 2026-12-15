var grid_num = 2;
var moves_num = 0;
var hints_left = 3;
var start_hints_num = 3;
var bonus_hints_left = 0;
var my_achieve_list = [];
var unlocked_board_sz = 2;
var free_chapter_mode = false;
var last_win_advanced = false;
var last_next_chap = null;
var sec_count = 0;
var clock_id = null;
var game_won = false;
var active_board = [];
var size_pic_map = {
    2: "Images/Presents.png",
    3: "Images/outside.jpg",
    4: "Images/sleigh.png",
    6: "Images/santa_and_elves.png",
    8: "Images/mr_and_miss_claus.jpg",
    10: "Images/master.jpg"
};
var active_tile_pic = "Images/Presents.png";
var saved_box_html = "";
var dark_on = false;
var music_on = false;
var game_playing_now = false;
var bg_music_audio = null;
var win_effect_audio = null;
var my_saved_stats = { completed_runs: 0, avg_moves: 0, avg_time: 0, xp: 0 };
var my_own_top_runs = [];
var my_mode_board_rows = [];
var tile_sliding = false;
var win_anim_timer = null;
var temp_visit_runs = [];
var temp_visit_xp = 0;
var temp_visit_moves_sum = 0;
var temp_visit_time_sum = 0;
var temp_visit_cnt = 0;
var off_srv_notice_txt = "Unable to connect to server. Changes are not saved.";
var bad_move_txt = "Invalid Move";

var my_mix_nums = {
    2: [10, 20, 30],
    3: [20, 30, 40],
    4: [30, 40, 50],
    6: [40, 50, 60],
    8: [45, 55, 65],
    10: [55, 65, 75]
};

var user_adapt_map = {
    2: 10,
    3: 20,
    4: 30,
    6: 40,
    8: 45,
    10: 55
};

function say_status_msg(txt_out) {
    showGameInfo(txt_out);
}

function show_no_srv_alert() {
    say_status_msg(off_srv_notice_txt);
}

function tell_bad_move_now() {
    say_status_msg(bad_move_txt);
}

function is_size_open_to_play(sz_check) {
    if (free_chapter_mode == true) {
        return true;
    }
    var step_list = [2, 3, 4, 6, 8, 10];
    var pick_pos = step_list.indexOf(clean_board_sz(sz_check));
    var max_pos = step_list.indexOf(clean_board_sz(unlocked_board_sz));
    if (pick_pos < 0 || max_pos < 0) {
        return false;
    }
    return pick_pos <= max_pos;
}

function begin_board_round(picked_sz, chosen_diff) {
    grid_num = clean_board_sz(picked_sz);
    moves_num = 0;
    start_hints_num = pickHintsByDiff(chosen_diff);
    hints_left = start_hints_num;
    fix_hint_btn_label();
    game_won = false;
    game_playing_now = true;
    tile_sliding = false;

    var shuffle_amount = get_how_many_mixes(grid_num, chosen_diff);

    document.getElementById("Moves_counter").innerHTML = "0";
    document.getElementById("hint_counter").innerHTML = hints_left;
    say_status_msg("Board shuffled! Use arrow keys or click a highlighted tile.");

    active_board = makeFreshBoard();
    ShuffleCards(active_board, shuffle_amount);
    drawBoard(active_board);
    startClock();
    start_bg_music();
    show_or_hide_music_btn();
}

function record_local_only_win(m_cnt, s_cnt, sz_now, diff_now, h_used_now) {
    var clean_m = Number(m_cnt) || 0;
    var clean_s = Number(s_cnt) || 0.01;
    var clean_sz = clean_board_sz(sz_now);
    var xp_add = 50 + (clean_sz * 10);

    temp_visit_cnt = temp_visit_cnt + 1;
    temp_visit_moves_sum = temp_visit_moves_sum + clean_m;
    temp_visit_time_sum = temp_visit_time_sum + clean_s;
    temp_visit_xp = temp_visit_xp + xp_add;

    var one_row = {
        username: "Current Session",
        moves: clean_m,
        completion_seconds: clean_s,
        difficulty: diff_now ? diff_now : "medium",
        puzzle_size: clean_sz,
        hints_used: Number(h_used_now) || 0
    };

    temp_visit_runs.push(one_row);
    temp_visit_runs.sort(function(a, b) {
        if (a.moves !== b.moves) {
            return a.moves - b.moves;
        }
        return a.completion_seconds - b.completion_seconds;
    });

    my_saved_stats.completed_runs = temp_visit_cnt;
    my_saved_stats.avg_moves = Math.round((temp_visit_moves_sum / temp_visit_cnt) * 10) / 10;
    my_saved_stats.avg_time = Math.round((temp_visit_time_sum / temp_visit_cnt) * 100) / 100;
    my_saved_stats.xp = temp_visit_xp;
    my_own_top_runs = temp_visit_runs.slice(0, 3);
    my_mode_board_rows = temp_visit_runs.filter(function(item) {
        return Number(item.puzzle_size) === clean_sz;
    }).slice(0, 5);

    updateStatsBoxesOnPage();
    fillWinSectionsNow();
    show_no_srv_alert();
}

function pick_pic_for_size(sz_val) {
    var clean_s = clean_board_sz(sz_val);
    if (size_pic_map[clean_s]) {
        active_tile_pic = size_pic_map[clean_s];
    } else {
        active_tile_pic = "Images/Presents.png";
    }
    return active_tile_pic;
}

function put_pic_slice_on_tile(tile_el, card_num, grid_sz) {
    if (!tile_el) {
        return;
    }
    if (!card_num || card_num <= 0) {
        tile_el.style.backgroundImage = "none";
        tile_el.style.backgroundSize = "";
        tile_el.style.backgroundPosition = "";
        return;
    }

    var zero_based = card_num - 1;
    var home_row = Math.floor(zero_based / grid_sz);
    var home_col = zero_based % grid_sz;

    var pos_x = "0%";
    var pos_y = "0%";
    if (grid_sz > 1) {
        pos_x = ((home_col / (grid_sz - 1)) * 100) + "%";
        pos_y = ((home_row / (grid_sz - 1)) * 100) + "%";
    }

    tile_el.style.backgroundImage = "url('" + active_tile_pic + "')";
    tile_el.style.backgroundSize = (grid_sz * 100) + "% " + (grid_sz * 100) + "%";
    tile_el.style.backgroundPosition = pos_x + " " + pos_y;
}

function apply_size_locks_ui() {
    var sz_sel = document.getElementById("puzzle_size");
    if (!sz_sel) {
        return;
    }
    if (free_chapter_mode == true) {
        for (var k = 0; k < sz_sel.options.length; k++) {
            sz_sel.options[k].disabled = false;
        }
        return;
    }
    var unlocked_idx = [2, 3, 4, 6, 8, 10].indexOf(clean_board_sz(unlocked_board_sz));
    if (unlocked_idx < 0) {
        unlocked_idx = 0;
    }
    for (var i = 0; i < sz_sel.options.length; i++) {
        sz_sel.options[i].disabled = (i > unlocked_idx);
    }
    var cur_idx = [2, 3, 4, 6, 8, 10].indexOf(clean_board_sz(sz_sel.value));
    if (cur_idx > unlocked_idx) {
        sz_sel.value = String(unlocked_board_sz);
        grid_num = clean_board_sz(unlocked_board_sz);
    }
}

function fix_hint_btn_label() {
    var h_btn = document.getElementById("hint_btn");
    if (!h_btn) {
        return;
    }
    if (hints_left <= 0) {
        h_btn.innerHTML = "Bonus Hints";
    } else {
        h_btn.innerHTML = "Hint";
    }
}

function draw_achieve_box() {
    var b_p = document.getElementById("bonus_hints_p");
    if (b_p) {
        b_p.innerHTML = "Bonus Hints: " + bonus_hints_left;
    }

    var list_div = document.getElementById("achieve_list_div");
    if (!list_div) {
        return;
    }

    if (!my_achieve_list || my_achieve_list.length == 0) {
        list_div.innerHTML = "<p>No achievements unlocked yet.</p>";
        return;
    }

    var out_str = "";
    for (var i = 0; i < my_achieve_list.length; i++) {
        var one_a = my_achieve_list[i];
        var pic_src = one_a.img ? one_a.img : "./Images/fast_elf.png";
        var desc_str = one_a.desc ? one_a.desc : "";
        out_str = out_str +
            "<div class='elf_achieve_item'>" +
                "<img class='elf_achieve_pic' src='" + pic_src + "' alt='" + one_a.name + "'>" +
                "<div>" +
                    "<div><b>" + one_a.name + "</b></div>" +
                    "<div>" + desc_str + "</div>" +
                    "<div>Bonus Hints: +" + one_a.bonus_given + "</div>" +
                "</div>" +
            "</div>";
    }
    list_div.innerHTML = out_str;
}

function is_night_time_now() {
    var now_d = new Date();
    var hr_now = now_d.getHours();
    if (hr_now >= 18 || hr_now < 6) {
        return true;
    }
    return false;
}

function get_night_pref_choice() {
    var night_sel = document.getElementById("pref_night_sel");
    if (!night_sel) {
        return "auto";
    }
    if (night_sel.value == "manual") {
        return "manual";
    }
    return "auto";
}

function apply_night_dark_pref() {
    if (get_night_pref_choice() == "auto" && is_night_time_now()) {
        set_dark_mode_state(true);
    }
}

function set_dark_mode_state(want_dark) {
    var theme_button = document.getElementById("theme_btn");
    var page_body = document.body;
    if (!page_body) {
        return;
    }

    if (want_dark == true) {
        dark_on = true;
        if (page_body.className.indexOf("dark_theme") == -1) {
            if (page_body.className == "") {
                page_body.className = "dark_theme";
            } else {
                page_body.className = page_body.className + " dark_theme";
            }
        }
        if (theme_button) {
            theme_button.innerHTML = "Light Mode";
        }
    } else {
        dark_on = false;
        var split_cls = page_body.className.split(" ");
        var fixed_cls = [];
        for (var i = 0; i < split_cls.length; i++) {
            if (split_cls[i] != "dark_theme" && split_cls[i] != "") {
                fixed_cls.push(split_cls[i]);
            }
        }
        page_body.className = fixed_cls.join(" ");
        if (theme_button) {
            theme_button.innerHTML = "Dark Mode";
        }
    }
}

function wire_pref_box() {
    var save_btn = document.getElementById("save_pref_btn");
    var night_sel = document.getElementById("pref_night_sel");
    var p_msg = document.getElementById("pref_status_msg");

    if (save_btn && night_sel) {
        save_btn.onclick = function() {
            var chosen_night = night_sel.value == "manual" ? "manual" : "auto";
            if (chosen_night == "auto" && is_night_time_now()) {
                set_dark_mode_state(true);
            }
            if (p_msg) {
                p_msg.innerHTML = chosen_night == "auto" ? "Saved: Auto at Night" : "Saved: Manual Only";
            }
            say_status_msg(chosen_night == "auto" ? "Night dark mode set to Auto at Night." : "Night dark mode set to Manual Only.");
            talkToPhpServer(
                "action=save_prefs&pref_night_dark=" + encodeURIComponent(chosen_night),
                null,
                function() {
                    show_no_srv_alert();
                }
            );
        };
    }
}

function get_used_hints_now() {
    var used_h = start_hints_num - hints_left;
    if (used_h < 0) {
        return 0;
    }
    return used_h;
}

function make_one_score_line(rank_num, row_d) {
    var sz_val = Number(row_d.puzzle_size);
    if (!sz_val) {
        sz_val = 2;
    }
    var diff_val = row_d.difficulty ? row_d.difficulty : "medium";
    var hints_val = (row_d.hints_used !== undefined && row_d.hints_used !== null) ? Number(row_d.hints_used) : 0;
    return "<p>" + rank_num + ". " + row_d.username + " | Moves: " + row_d.moves + " | Time: " + row_d.completion_seconds + "s | Diff: " + diff_val + " | Size: " + sz_val + "x" + sz_val + " | Hints Used: " + hints_val + "</p>";
}

function make_adapt_txt() {
    var sz_arr = [2, 3, 4, 6, 8, 10];
    var pieces = [];
    for (var idx = 0; idx < sz_arr.length; idx++) {
        var one_sz = sz_arr[idx];
        var mix_cnt = clamp_adapt_val(one_sz, user_adapt_map[one_sz]);
        pieces.push(one_sz + "x" + one_sz + ": " + mix_cnt + " shuffles");
    }
    return pieces.join(" | ");
}

function setup_sound_files() {
    if (!bg_music_audio) {
        bg_music_audio = new Audio("audio/Christmas_music.mp3");
        bg_music_audio.loop = true;
    }
    if (!win_effect_audio) {
        win_effect_audio = new Audio("audio/win_sound_effect.mp3");
    }
}

function start_bg_music() {
    setup_sound_files();
    music_on = true;
    var music_button = document.getElementById("music_btn");
    if (music_button) {
        music_button.innerHTML = "Stop Music";
    }
    if (bg_music_audio) {
        bg_music_audio.currentTime = 0;
        var play_try = bg_music_audio.play();
        if (play_try && play_try.catch) {
            play_try.catch(function() {});
        }
    }
}

function stop_bg_music() {
    music_on = false;
    var music_button = document.getElementById("music_btn");
    if (music_button) {
        music_button.innerHTML = "Play Music";
    }
    if (bg_music_audio) {
        bg_music_audio.pause();
        bg_music_audio.currentTime = 0;
    }
}

function play_win_sound() {
    setup_sound_files();
    if (win_effect_audio) {
        win_effect_audio.currentTime = 0;
        var win_try = win_effect_audio.play();
        if (win_try && win_try.catch) {
            win_try.catch(function() {});
        }
    }
}

function show_or_hide_music_btn() {
    var music_button = document.getElementById("music_btn");
    if (!music_button) {
        return;
    }
    if (game_playing_now == true && game_won == false) {
        music_button.style.display = "inline-block";
    } else {
        music_button.style.display = "none";
    }
}

function less_motion_on() {
    if (window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
        return true;
    }
    return false;
}

function stop_win_anim_stuff() {
    if (win_anim_timer !== null) {
        clearTimeout(win_anim_timer);
        win_anim_timer = null;
    }
    var flash_el = document.getElementById("win_green_flash_box");
    if (flash_el && flash_el.parentNode) {
        flash_el.parentNode.removeChild(flash_el);
    }
    var word_el = document.getElementById("win_up_down_word");
    if (word_el && word_el.parentNode) {
        word_el.parentNode.removeChild(word_el);
    }
}

function run_victory_anim_now() {
    stop_win_anim_stuff();
    if (less_motion_on()) {
        return;
    }
    var main_box = document.querySelector(".content-box");
    if (!main_box) {
        return;
    }

    var flash_div = document.createElement("div");
    flash_div.id = "win_green_flash_box";
    flash_div.className = "win_green_flash_box";
    main_box.appendChild(flash_div);

    var word_div = document.createElement("div");
    word_div.id = "win_up_down_word";
    word_div.className = "win_up_down_word";
    word_div.innerHTML = "Victory!";
    main_box.appendChild(word_div);

    win_anim_timer = setTimeout(function() {
        stop_win_anim_stuff();
    }, 3000);
}

function clean_board_sz(sz_val) {
    var num_sz = Number(sz_val);
    if (my_mix_nums[num_sz]) {
        return num_sz;
    }
    return 2;
}

function clamp_adapt_val(sz_val, raw_num) {
    var clean_sz = clean_board_sz(sz_val);
    var min_mix = my_mix_nums[clean_sz][0];
    var max_mix = my_mix_nums[clean_sz][2];
    var parsed = parseInt(raw_num, 10);
    if (isNaN(parsed)) {
        return min_mix;
    }
    if (parsed < min_mix) {
        return min_mix;
    }
    if (parsed > max_mix) {
        return max_mix;
    }
    return parsed;
}

function save_adapt_from_server(map_from_php) {
    if (!map_from_php || typeof map_from_php !== "object") {
        return;
    }
    var sizes_list = [2, 3, 4, 6, 8, 10];
    for (var k = 0; k < sizes_list.length; k++) {
        var s_key = sizes_list[k];
        if (Object.prototype.hasOwnProperty.call(map_from_php, s_key) || Object.prototype.hasOwnProperty.call(map_from_php, String(s_key))) {
            var val_in = Object.prototype.hasOwnProperty.call(map_from_php, s_key) ? map_from_php[s_key] : map_from_php[String(s_key)];
            user_adapt_map[s_key] = clamp_adapt_val(s_key, val_in);
        }
    }
}

function get_how_many_mixes(sz_val, diff_choice) {
    var clean_sz = clean_board_sz(sz_val);
    var row_counts = my_mix_nums[clean_sz];
    if (diff_choice == "easy") {
        return row_counts[0];
    }
    if (diff_choice == "medium") {
        return row_counts[1];
    }
    if (diff_choice == "hard") {
        return row_counts[2];
    }
    if (diff_choice == "adaptive") {
        return clamp_adapt_val(clean_sz, user_adapt_map[clean_sz]);
    }
    return row_counts[1];
}

function get_slide_gap_px(from_idx, to_idx) {
    var game_box = document.getElementById("game");
    if (!game_box || !game_box.children[from_idx] || !game_box.children[to_idx]) {
        return { dx: 0, dy: 0 };
    }
    var r1 = game_box.children[from_idx].getBoundingClientRect();
    var r2 = game_box.children[to_idx].getBoundingClientRect();
    return {
        dx: r2.left - r1.left,
        dy: r2.top - r1.top
    };
}

function run_tile_slide(from_idx, to_idx, after_slide_fn) {
    if (less_motion_on()) {
        after_slide_fn();
        return;
    }
    var game_box = document.getElementById("game");
    if (!game_box || !game_box.children[from_idx]) {
        after_slide_fn();
        return;
    }
    var moving_tile = game_box.children[from_idx];
    var shift_xy = get_slide_gap_px(from_idx, to_idx);
    tile_sliding = true;
    moving_tile.className = moving_tile.className + " tile_sliding_now";
    moving_tile.style.transform = "translate(" + shift_xy.dx + "px, " + shift_xy.dy + "px)";

    setTimeout(function() {
        tile_sliding = false;
        after_slide_fn();
    }, 140);
}

function showGameInfo(msg_text) {
    var info_box = document.getElementById("game-info");
    if (info_box) {
        info_box.innerHTML = msg_text;
    }
}

function formatClock(total_sec) {
    var mins = Math.floor(total_sec / 60);
    var secs = total_sec % 60;
    var min_text = mins < 10 ? "0" + mins : "" + mins;
    var sec_text = secs < 10 ? "0" + secs : "" + secs;
    return min_text + ":" + sec_text;
}

function startClock() {
    clearInterval(clock_id);
    sec_count = 0;
    document.getElementById("timer").innerHTML = formatClock(sec_count);
    clock_id = setInterval(function() {
        sec_count = sec_count + 1;
        document.getElementById("timer").innerHTML = formatClock(sec_count);
    }, 1000);
}

function stopClock() {
    clearInterval(clock_id);
    clock_id = null;
}

function updateStatsBoxesOnPage() {
    var xp_p = document.getElementById("xp_box_p");
    if (xp_p) {
        xp_p.innerHTML = "XP: " + my_saved_stats.xp + " | Runs: " + my_saved_stats.completed_runs;
    }
    var avg_p = document.getElementById("avg_box_p");
    if (avg_p) {
        avg_p.innerHTML = "Avg Moves: " + my_saved_stats.avg_moves + " | Avg Time: " + my_saved_stats.avg_time + "s";
    }
    var board_div = document.getElementById("board_box_div");
    if (board_div) {
        if (my_own_top_runs.length == 0) {
            board_div.innerHTML = "<p>No runs saved yet.</p>";
        } else {
            var temp_txt = "";
            for (var x = 0; x < my_own_top_runs.length; x++) {
                temp_txt = temp_txt + make_one_score_line(x + 1, my_own_top_runs[x]);
            }
            board_div.innerHTML = temp_txt;
        }
    }
    var adapt_p = document.getElementById("adapt_shuffles_p");
    if (adapt_p) {
        adapt_p.innerHTML = make_adapt_txt();
    }
    draw_achieve_box();
}

function talkToPhpServer(post_body_str, after_done_fn, on_fail_fn) {
    var xhr = new XMLHttpRequest();
    xhr.open("POST", "santa.php", true);
    xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    xhr.onerror = function() {
        if (on_fail_fn) {
            on_fail_fn();
        }
    };
    xhr.onreadystatechange = function() {
        if (xhr.readyState == 4) {
            if (xhr.status < 200 || xhr.status >= 300) {
                if (on_fail_fn) {
                    on_fail_fn();
                }
                return;
            }
            var resp_obj = null;
            try {
                resp_obj = JSON.parse(xhr.responseText);
            } catch (e) {
                resp_obj = null;
            }
            if (!resp_obj) {
                if (on_fail_fn) {
                    on_fail_fn();
                }
                return;
            }
            if (resp_obj && resp_obj.stats) {
                my_saved_stats = resp_obj.stats;
                if (resp_obj.stats.user_top_runs) {
                    my_own_top_runs = resp_obj.stats.user_top_runs;
                }
            }
            if (resp_obj && resp_obj.user_top_runs) {
                my_own_top_runs = resp_obj.user_top_runs;
            }
            if (resp_obj && resp_obj.leaderboard) {
                my_mode_board_rows = resp_obj.leaderboard;
            }
            if (resp_obj && resp_obj.adaptive_shuffles) {
                save_adapt_from_server(resp_obj.adaptive_shuffles);
            }
            if (resp_obj && resp_obj.bonus_hints !== undefined) {
                bonus_hints_left = Number(resp_obj.bonus_hints);
            }
            if (resp_obj && resp_obj.achievements) {
                my_achieve_list = resp_obj.achievements;
            }
            if (resp_obj && resp_obj.can_bypass_chapters !== undefined) {
                free_chapter_mode = Boolean(resp_obj.can_bypass_chapters);
                apply_size_locks_ui();
            }
            if (resp_obj && resp_obj.puzzle_level !== undefined) {
                unlocked_board_sz = clean_board_sz(resp_obj.puzzle_level);
                apply_size_locks_ui();
            }
            if (resp_obj && resp_obj.advanced_level !== undefined) {
                last_win_advanced = Boolean(resp_obj.advanced_level);
            }
            if (resp_obj && resp_obj.next_chapter !== undefined) {
                last_next_chap = resp_obj.next_chapter;
            }
            updateStatsBoxesOnPage();
            if (after_done_fn) {
                after_done_fn(resp_obj);
            }
        }
    };
    xhr.send(post_body_str);
}

function buildWinBoardHtml() {
    if (my_mode_board_rows.length == 0) {
        return "<p>No " + grid_num + "x" + grid_num + " runs saved yet.</p>";
    }
    var out_html = "";
    for (var r = 0; r < my_mode_board_rows.length; r++) {
        out_html = out_html + make_one_score_line(r + 1, my_mode_board_rows[r]);
    }
    return out_html;
}

function showChapterStoryBox(chap_info) {
    stop_win_anim_stuff();
    var main_box = document.querySelector(".content-box");
    if (!main_box) {
        return;
    }
    var c_num = (chap_info && chap_info.chap_num) ? chap_info.chap_num : 2;
    var c_title = (chap_info && chap_info.title) ? chap_info.title : ("Chapter " + c_num);
    var c_story = (chap_info && chap_info.story) ? chap_info.story : "A new puzzle chapter is ready for you.";
    var target_sz = (chap_info && chap_info.next_size) ? clean_board_sz(chap_info.next_size) : unlocked_board_sz;

    main_box.innerHTML =
        "<div class='chap_story_box'>" +
            "<h2>Chapter " + c_num + "</h2>" +
            "<h3>" + c_title + "</h3>" +
            "<p>" + c_story + "</p>" +
            "<div class='game_buttons'>" +
                "<button type='button' id='start_chap_btn'>Start " + target_sz + "x" + target_sz + " Board</button>" +
            "</div>" +
        "</div>";

    say_status_msg("Chapter " + c_num + " unlocked.");

    var go_btn = document.getElementById("start_chap_btn");
    if (go_btn) {
        go_btn.onclick = function() {
            moves_num = 0;
            hints_left = start_hints_num;
            sec_count = 0;
            game_won = false;
            game_playing_now = false;
            tile_sliding = false;
            last_win_advanced = false;
            restoreMainBox();
            var sz_sel = document.getElementById("puzzle_size");
            if (sz_sel) {
                sz_sel.value = String(target_sz);
            }
            grid_num = target_sz;
            active_board = makeFreshBoard();
            drawBoard(active_board);
            document.getElementById("timer").innerHTML = "00:00";
            document.getElementById("Moves_counter").innerHTML = "0";
            document.getElementById("hint_counter").innerHTML = hints_left;
            say_status_msg("Chapter " + c_num + " unlocked! Click Shuffle to play " + grid_num + "x" + grid_num + ".");
            updateStatsBoxesOnPage();
        };
    }
}

function attachWinActionButtons() {
    var btn_holder = document.getElementById("win_action_btns");
    if (!btn_holder) {
        return;
    }

    var btns_html = "<button type='button' id='play_again_btn'>Play Again</button>";
    if (last_win_advanced == true) {
        btns_html = "<button type='button' id='continue_chap_btn'>Continue</button>" + btns_html;
    }
    btn_holder.innerHTML = btns_html;

    var again_btn = document.getElementById("play_again_btn");
    if (again_btn) {
        again_btn.onclick = function() {
            stop_win_anim_stuff();
            moves_num = 0;
            hints_left = start_hints_num;
            sec_count = 0;
            game_won = false;
            game_playing_now = false;
            tile_sliding = false;
            last_win_advanced = false;
            restoreMainBox();
            document.getElementById("timer").innerHTML = "00:00";
            document.getElementById("Moves_counter").innerHTML = "0";
            document.getElementById("hint_counter").innerHTML = hints_left;
            updateStatsBoxesOnPage();
        };
    }

    var cont_btn = document.getElementById("continue_chap_btn");
    if (cont_btn) {
        cont_btn.onclick = function() {
            showChapterStoryBox(last_next_chap);
        };
    }
}

function fillWinSectionsNow() {
    var p_box = document.getElementById("win_prog_section");
    if (p_box) {
        p_box.innerHTML =
            "<h3>Progress</h3>" +
            "<p>Completed Runs: " + my_saved_stats.completed_runs + "</p>" +
            "<p>Average Moves: " + my_saved_stats.avg_moves + "</p>" +
            "<p>Average Solve Time: " + my_saved_stats.avg_time + "s</p>" +
            "<p>XP Earned: " + my_saved_stats.xp + "</p>";
    }
    var l_box = document.getElementById("win_lb_section");
    if (l_box) {
        l_box.innerHTML = "<h3>" + grid_num + "x" + grid_num + " Leaderboard</h3>" + buildWinBoardHtml();
    }
    attachWinActionButtons();
}

function restoreMainBox() {
    stop_win_anim_stuff();
    var main_box = document.querySelector(".content-box");
    if (main_box && saved_box_html != "") {
        main_box.innerHTML = saved_box_html;
        wireControls();
        setupBottomButtons();
        apply_size_locks_ui();
        fix_hint_btn_label();
        set_dark_mode_state(dark_on);
        var music_button = document.getElementById("music_btn");
        if (music_button) {
            music_button.innerHTML = music_on ? "Stop Music" : "Play Music";
        }
        show_or_hide_music_btn();
        active_board = makeFreshBoard();
        drawBoard(active_board);
        say_status_msg("Click Shuffle to mix the board and start.");
    }
}

function showWinScreen() {
    var main_box = document.querySelector(".content-box");
    if (!main_box) {
        return;
    }

    if (saved_box_html == "") {
        saved_box_html = main_box.innerHTML;
    }

    var diff_val = document.getElementById("difficulty").value;
    var used_hints = get_used_hints_now();
    var total_slots = grid_num * grid_num;

    var stats_part =
        "<div class='win_section'>" +
            "<h3>Run Stats</h3>" +
            "<p>Total Moves: " + moves_num + "</p>" +
            "<p>Time: " + formatClock(sec_count) + "</p>" +
            "<p>Hints used: " + used_hints + "</p>" +
            "<p>Grid: " + grid_num + "x" + grid_num + "</p>" +
            "<p>Board Size: " + total_slots + "</p>" +
            "<p>Difficulty: " + diff_val + "</p>" +
        "</div>";

    var progress_part =
        "<div class='win_section' id='win_prog_section'>" +
            "<h3>Progress</h3>" +
            "<p>Completed Runs: " + my_saved_stats.completed_runs + "</p>" +
            "<p>Average Moves: " + my_saved_stats.avg_moves + "</p>" +
            "<p>Average Solve Time: " + my_saved_stats.avg_time + "s</p>" +
            "<p>XP Earned: " + my_saved_stats.xp + "</p>" +
        "</div>";

    var board_part =
        "<div class='win_section' id='win_lb_section'>" +
            "<h3>" + grid_num + "x" + grid_num + " Leaderboard</h3>" +
            buildWinBoardHtml() +
        "</div>";

    var back_btn_part =
        "<div class='game_buttons' id='win_action_btns'>" +
            "<button type='button' id='play_again_btn'>Play Again</button>" +
        "</div>";

    main_box.innerHTML = "<div class='win_panel' id='win_panel_wrap'><h2>You Won!</h2>" + stats_part + progress_part + board_part + back_btn_part + "</div>";

    say_status_msg("You won in " + moves_num + " moves and " + formatClock(sec_count) + ".");
    run_victory_anim_now();
    attachWinActionButtons();
}

function showOpenMoves(board_array) {
    var game_box = document.getElementById("game");
    if (!game_box) {
        return;
    }

    var tile_divs = game_box.children;
    var open_spot = board_array.indexOf(0);

    for (var idx = 0; idx < tile_divs.length; idx++) {
        if (board_array[idx] == 0) {
            tile_divs[idx].className = "tile empty";
        } else {
            tile_divs[idx].className = "tile";
        }
    }

    if (game_playing_now == true && game_won == false) {
        var check_up = open_spot - grid_num;
        if (check_up >= 0) {
            tile_divs[check_up].className = "tile yellow_border";
        }

        var check_right = open_spot + 1;
        if (check_right < board_array.length && check_right % grid_num != 0) {
            tile_divs[check_right].className = "tile yellow_border";
        }

        var check_down = open_spot + grid_num;
        if (check_down < board_array.length) {
            tile_divs[check_down].className = "tile yellow_border";
        }

        var check_left = open_spot - 1;
        if (check_left >= 0 && open_spot % grid_num != 0) {
            tile_divs[check_left].className = "tile yellow_border";
        }
    }
}

function pick_first_hint_spot(board_array) {
    var empty_pos = board_array.indexOf(0);
    var good_spots = [];

    var left_spot = empty_pos - 1;
    if (left_spot >= 0 && empty_pos % grid_num != 0) {
        good_spots.push(left_spot);
    }

    var right_spot = empty_pos + 1;
    if (right_spot < board_array.length && right_spot % grid_num != 0) {
        good_spots.push(right_spot);
    }

    var up_spot = empty_pos - grid_num;
    if (up_spot >= 0) {
        good_spots.push(up_spot);
    }

    var down_spot = empty_pos + grid_num;
    if (down_spot < board_array.length) {
        good_spots.push(down_spot);
    }

    if (good_spots.length == 0) {
        return -1;
    }
    return good_spots[0];
}

function showHint(board_array) {
    if (game_won == true) {
        say_status_msg("Game already won! Click Shuffle to play again.");
        return;
    }
    if (game_playing_now == false) {
        say_status_msg("Press Shuffle before using a hint.");
        return;
    }

    var picked_spot = pick_first_hint_spot(board_array);
    if (picked_spot < 0) {
        return;
    }

    if (hints_left > 0) {
        hints_left = hints_left - 1;
        document.getElementById("hint_counter").innerHTML = hints_left;
        fix_hint_btn_label();
        say_status_msg("Hint: Try moving tile " + board_array[picked_spot] + ".");
        return;
    }

    if (bonus_hints_left <= 0) {
        fix_hint_btn_label();
        say_status_msg("No hints or bonus hints left!");
        return;
    }

    bonus_hints_left = bonus_hints_left - 1;
    draw_achieve_box();
    fix_hint_btn_label();
    say_status_msg("Bonus Hint: Try moving tile " + board_array[picked_spot] + ".");

    talkToPhpServer("action=use_bonus_hint", function(resp_d) {
        if (resp_d && resp_d.bonus_hints !== undefined) {
            bonus_hints_left = Number(resp_d.bonus_hints);
            draw_achieve_box();
        }
    }, function() {
        show_no_srv_alert();
    });
}

function after_tile_moved_check(board_array, num_cards) {
    moves_num = moves_num + 1;
    document.getElementById("Moves_counter").innerHTML = moves_num;
    showOpenMoves(board_array);

    var current_order = "";
    for (var idx = 0; idx < board_array.length; idx++) {
        if (board_array[idx] != 0) {
            current_order = current_order + board_array[idx];
        }
    }

    var goal_order = "";
    for (var n = 1; n < num_cards; n++) {
        goal_order = goal_order + n;
    }

    if (current_order == goal_order) {
        var win_moves_snap = moves_num;
        var win_secs_snap = sec_count > 0 ? sec_count : 0.01;
        var win_sz_snap = grid_num;
        var win_diff_snap = document.getElementById("difficulty") ? document.getElementById("difficulty").value : "medium";
        var used_h_now = get_used_hints_now();

        game_won = true;
        game_playing_now = false;
        last_win_advanced = false;
        last_next_chap = null;
        my_mode_board_rows = [];
        stopClock();
        stop_bg_music();
        play_win_sound();
        show_or_hide_music_btn();
        showWinScreen();
        talkToPhpServer(
            "action=finish_round&moves=" + encodeURIComponent(moves_num) + "&hints_used=" + encodeURIComponent(used_h_now),
            function(resp_d) {
                if (resp_d && resp_d.success === false) {
                    record_local_only_win(win_moves_snap, win_secs_snap, win_sz_snap, win_diff_snap, used_h_now);
                    return;
                }
                fillWinSectionsNow();
            },
            function() {
                record_local_only_win(win_moves_snap, win_secs_snap, win_sz_snap, win_diff_snap, used_h_now);
            }
        );
    } else {
        say_status_msg("Move " + moves_num + " completed.");
    }
}

function moveCard(board_array, card, finish_fn) {
    if (game_playing_now == false || game_won == true || tile_sliding == true) {
        return false;
    }

    var clicked_num = Number(card.innerHTML);
    if (clicked_num == 0) {
        return false;
    }

    var card_pos = board_array.indexOf(clicked_num);
    var empty_pos = board_array.indexOf(0);
    var can_move = false;

    if (card_pos == empty_pos - 1 && empty_pos % grid_num != 0) {
        can_move = true;
    } else if (card_pos == empty_pos + 1 && card_pos % grid_num != 0) {
        can_move = true;
    } else if (card_pos == empty_pos - grid_num) {
        can_move = true;
    } else if (card_pos == empty_pos + grid_num) {
        can_move = true;
    }

    if (can_move == false) {
        return false;
    }

    run_tile_slide(card_pos, empty_pos, function() {
        board_array[empty_pos] = clicked_num;
        board_array[card_pos] = 0;

        var all_cards = document.getElementById("game").children;
        all_cards[empty_pos].style.transform = "";
        all_cards[card_pos].style.transform = "";
        all_cards[empty_pos].className = "tile";
        all_cards[empty_pos].innerHTML = clicked_num;
        all_cards[empty_pos].setAttribute("aria-label", "Tile " + clicked_num);
        put_pic_slice_on_tile(all_cards[empty_pos], clicked_num, grid_num);

        all_cards[card_pos].className = "tile empty";
        all_cards[card_pos].innerHTML = "";
        all_cards[card_pos].setAttribute("aria-label", "Empty space");
        put_pic_slice_on_tile(all_cards[card_pos], 0, grid_num);

        if (finish_fn) {
            finish_fn();
        }
    });

    return true;
}

function try_arrow_key_move(arrow_name) {
    if (game_playing_now == false || game_won == true || tile_sliding == true || !active_board || active_board.length == 0) {
        return false;
    }
    var game_box = document.getElementById("game");
    if (!game_box) {
        return false;
    }
    var open_spot = active_board.indexOf(0);
    var pick_idx = -1;

    if (arrow_name == "ArrowUp") {
        pick_idx = open_spot + grid_num;
        if (pick_idx >= active_board.length) pick_idx = -1;
    } else if (arrow_name == "ArrowDown") {
        pick_idx = open_spot - grid_num;
        if (pick_idx < 0) pick_idx = -1;
    } else if (arrow_name == "ArrowLeft") {
        if ((open_spot + 1) % grid_num != 0 && open_spot + 1 < active_board.length) {
            pick_idx = open_spot + 1;
        }
    } else if (arrow_name == "ArrowRight") {
        if (open_spot % grid_num != 0 && open_spot - 1 >= 0) {
            pick_idx = open_spot - 1;
        }
    }

    if (pick_idx < 0 || !game_box.children[pick_idx]) {
        tell_bad_move_now();
        return false;
    }

    var target_card = game_box.children[pick_idx];
    var num_cards = grid_num * grid_num;
    return moveCard(active_board, target_card, function() {
        after_tile_moved_check(active_board, num_cards);
    });
}

function drawBoard(board_array) {
    var num_cards = grid_num * grid_num;
    var board = document.getElementById("game");

    board.innerHTML = "";
    board.style.gridTemplateColumns = "repeat(" + grid_num + ", 1fr)";

    for (var i = 0; i < num_cards; i++) {
        var card = document.createElement("div");

        if (board_array[i] == 0) {
            card.className = "tile empty";
            card.innerHTML = "";
            card.setAttribute("aria-label", "Empty space");
            put_pic_slice_on_tile(card, 0, grid_num);
        } else {
            card.className = "tile";
            card.innerHTML = board_array[i];
            card.setAttribute("aria-label", "Tile " + board_array[i]);
            put_pic_slice_on_tile(card, board_array[i], grid_num);
        }

        card.onclick = function() {
            if (game_playing_now == false) {
                say_status_msg("Press Shuffle before clicking tiles on the board.");
                return;
            }
            if (game_won == true || tile_sliding == true) {
                return;
            }

            var did_step_card = moveCard(board_array, this, function() {
                after_tile_moved_check(board_array, num_cards);
            });
            if (did_step_card == false) {
                tell_bad_move_now();
            }
        };

        board.appendChild(card);
    }

    showOpenMoves(board_array);
}

function makeFreshBoard() {
    var size_box = document.getElementById("puzzle_size");
    if (size_box) {
        grid_num = clean_board_sz(size_box.value);
    }
    pick_pic_for_size(grid_num);
    var num_cards = grid_num * grid_num;
    var fresh_array = [];

    for (var i = 1; i < num_cards; i++) {
        fresh_array.push(i);
    }
    fresh_array.push(0);
    return fresh_array;
}

function toggleDarkTheme() {
    if (dark_on == false) {
        set_dark_mode_state(true);
        say_status_msg("Dark theme enabled.");
    } else {
        set_dark_mode_state(false);
        say_status_msg("Day theme enabled.");
    }
}

function toggleMusicState() {
    setup_sound_files();
    if (music_on == false) {
        start_bg_music();
        say_status_msg("Background music playing.");
    } else {
        stop_bg_music();
        say_status_msg("Background music stopped.");
    }
}

function setupBottomButtons() {
    var theme_button = document.getElementById("theme_btn");
    var music_button = document.getElementById("music_btn");

    if (theme_button) {
        theme_button.onclick = toggleDarkTheme;
    }

    if (music_button) {
        music_button.onclick = toggleMusicState;
    }

    show_or_hide_music_btn();
}

function pickHintsByDiff(chosen_d) {
    if (chosen_d == "easy") {
        return 5;
    }
    if (chosen_d == "hard") {
        return 1;
    }
    return 3;
}

function wireControls() {
    var shuffle_btn = document.getElementById("shuffle_btn");
    var size_select = document.getElementById("puzzle_size");

    if (size_select) {
        size_select.onchange = function() {
            if (!is_size_open_to_play(size_select.value)) {
                say_status_msg("Finish earlier chapters to unlock " + size_select.value + "x" + size_select.value + ".");
                apply_size_locks_ui();
                return;
            }
            stop_win_anim_stuff();
            stopClock();
            stop_bg_music();
            sec_count = 0;
            moves_num = 0;
            start_hints_num = 3;
            hints_left = start_hints_num;
            fix_hint_btn_label();
            game_won = false;
            game_playing_now = false;
            tile_sliding = false;
            show_or_hide_music_btn();
            document.getElementById("timer").innerHTML = "00:00";
            document.getElementById("Moves_counter").innerHTML = "0";
            document.getElementById("hint_counter").innerHTML = hints_left;
            active_board = makeFreshBoard();
            drawBoard(active_board);
            say_status_msg("Size changed to " + grid_num + "x" + grid_num + ". Click Shuffle to play.");
        };
    }

    if (shuffle_btn) {
        shuffle_btn.onclick = function() {
            stop_win_anim_stuff();
            var sz_sel_now = document.getElementById("puzzle_size");
            var want_sz = sz_sel_now ? sz_sel_now.value : grid_num;
            var diff = document.getElementById("difficulty").value;

            if (!is_size_open_to_play(want_sz)) {
                say_status_msg("Finish earlier chapters to unlock " + want_sz + "x" + want_sz + ".");
                apply_size_locks_ui();
                return;
            }

            talkToPhpServer(
                "action=start_round&puzzle_size=" + encodeURIComponent(want_sz) + "&difficulty=" + encodeURIComponent(diff),
                function(resp_d) {
                    if (!resp_d || resp_d.success !== true) {
                        say_status_msg((resp_d && resp_d.message) ? resp_d.message : "Could not start round.");
                        apply_size_locks_ui();
                        return;
                    }
                    begin_board_round(want_sz, diff);
                },
                function() {
                    begin_board_round(want_sz, diff);
                    show_no_srv_alert();
                }
            );
        };
    }

    var hint_btn = document.getElementById("hint_btn");
    if (hint_btn) {
        hint_btn.onclick = function() {
            showHint(active_board);
        };
    }
}

document.addEventListener("keydown", function(ev) {
    var tag_now = ev.target && ev.target.tagName ? ev.target.tagName.toLowerCase() : "";
    if (tag_now == "select" || tag_now == "input" || tag_now == "textarea") {
        return;
    }
    if (ev.key == "ArrowUp" || ev.key == "ArrowDown" || ev.key == "ArrowLeft" || ev.key == "ArrowRight") {
        if (try_arrow_key_move(ev.key)) {
            ev.preventDefault();
        }
    }
});

window.onload = function() {
    var main_box = document.querySelector(".content-box");
    if (main_box) {
        saved_box_html = main_box.innerHTML;
    }

    wireControls();
    setupBottomButtons();
    wire_pref_box();
    apply_night_dark_pref();
    fix_hint_btn_label();
    draw_achieve_box();
    active_board = makeFreshBoard();
    drawBoard(active_board);
    say_status_msg("Click Shuffle to mix the board and start.");
    talkToPhpServer("action=get_stats", function(resp_d) {
        if (resp_d && resp_d.can_bypass_chapters !== undefined) {
            free_chapter_mode = Boolean(resp_d.can_bypass_chapters);
        }
        if (resp_d && resp_d.puzzle_level !== undefined) {
            unlocked_board_sz = clean_board_sz(resp_d.puzzle_level);
            var sz_sel = document.getElementById("puzzle_size");
            if (sz_sel) {
                sz_sel.value = String(unlocked_board_sz);
            }
            grid_num = unlocked_board_sz;
            apply_size_locks_ui();
            active_board = makeFreshBoard();
            drawBoard(active_board);
        }
    }, function() {
        show_no_srv_alert();
    });
};

function ShuffleCards(board_array, shuffle_amount) {
    for (var i = 0; i < shuffle_amount; i++) {
        var zero_pos = board_array.indexOf(0);
        var rand_spot = Math.floor(Math.random() * board_array.length);

        var zero_row = Math.floor(zero_pos / grid_num);
        var zero_col = zero_pos % grid_num;
        var rand_row = Math.floor(rand_spot / grid_num);
        var rand_col = rand_spot % grid_num;

        if (zero_row == rand_row || zero_col == rand_col) {
            board_array[zero_pos] = board_array[rand_spot];
            board_array[rand_spot] = 0;
        }
    }
}