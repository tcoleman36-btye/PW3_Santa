var grid_num = 4;
var moves_num = 0;
var hints_left = 3;
var sec_count = 0;
var clock_id = null;
var game_won = false;
var active_board = [];
var saved_box_html = "";
var dark_on = false;
var music_on = false;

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

function restoreMainBox() {
    var main_box = document.querySelector(".content-box");
    if (main_box && saved_box_html != "") {
        main_box.innerHTML = saved_box_html;
        wireControls();
        setupBottomButtons();
        var theme_button = document.getElementById("theme_btn");
        if (theme_button) {
            theme_button.innerHTML = dark_on ? "Light Mode" : "Dark Mode";
        }
        var music_button = document.getElementById("music_btn");
        if (music_button) {
            music_button.innerHTML = music_on ? "Stop Music" : "Play Music";
        }
        active_board = makeFreshBoard();
        drawBoard(active_board);
        showGameInfo("Click Shuffle to mix the board and start.");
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
    var used_hints = 3 - hints_left;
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
        "<div class='win_section'>" +
            "<h3>Progress</h3>" +
            "<p>Completed Runs: --</p>" +
            "<p>Average Moves: --</p>" +
            "<p>Average Solve Time: --</p>" +
            "<p>XP Earned: --</p>" +
        "</div>";

    var board_part =
        "<div class='win_section'>" +
            "<h3>Leaderboard</h3>" +
            "<p>1. Name: -- | Moves: -- | Time: --</p>" +
            "<p>2. Name: -- | Moves: -- | Time: --</p>" +
            "<p>3. Name: -- | Moves: -- | Time: --</p>" +
        "</div>";

    var back_btn_part =
        "<div class='game_buttons'>" +
            "<button type='button' id='play_again_btn'>Play Again</button>" +
        "</div>";

    main_box.innerHTML = "<div class='win_panel'><h2>You Won!</h2>" + stats_part + progress_part + board_part + back_btn_part + "</div>";

    var again_btn = document.getElementById("play_again_btn");
    if (again_btn) {
        again_btn.onclick = function() {
            moves_num = 0;
            hints_left = 3;
            sec_count = 0;
            game_won = false;
            restoreMainBox();
            document.getElementById("timer").innerHTML = "00:00";
            document.getElementById("Moves_counter").innerHTML = "0";
            document.getElementById("hint_counter").innerHTML = "0";
        };
    }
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

    if (game_won == false) {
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

function showHint(board_array) {
    if (game_won == true) {
        showGameInfo("Game already won! Click Shuffle to play again.");
        return;
    }

    if (hints_left <= 0) {
        showGameInfo("No hints left!");
        return;
    }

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
        return;
    }

    var picked_spot = good_spots[0];
    var all_cards = document.getElementById("game").children;
    var hint_card = all_cards[picked_spot];

    var old_class = hint_card.className;
    hint_card.className = old_class + " hint_tile";

    hints_left = hints_left - 1;
    document.getElementById("hint_counter").innerHTML = hints_left;
    showGameInfo("Hint: Try moving tile " + board_array[picked_spot] + ".");

    setTimeout(function() {
        hint_card.className = hint_card.className.replace(" hint_tile", "");
    }, 1500);
}

function moveCard(board_array, card) {
    if (game_won == true) {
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

    board_array[empty_pos] = clicked_num;
    board_array[card_pos] = 0;

    var all_cards = document.getElementById("game").children;
    all_cards[empty_pos].className = "tile";
    all_cards[empty_pos].innerHTML = clicked_num;

    all_cards[card_pos].className = "tile empty";
    all_cards[card_pos].innerHTML = "";

    return true;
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
        } else {
            card.className = "tile";
            card.innerHTML = board_array[i];
        }

        card.onclick = function() {
            if (game_won == true) {
                return;
            }

            var did_move = moveCard(board_array, this);
            if (did_move == true) {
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
                    game_won = true;
                    stopClock();
                    showWinScreen();
                }
            }
        };

        board.appendChild(card);
    }

    showOpenMoves(board_array);
}

function makeFreshBoard() {
    var size_box = document.getElementById("puzzle_size");
    if (size_box) {
        grid_num = Number(size_box.value);
    }
    var num_cards = grid_num * grid_num;
    var fresh_array = [];

    for (var i = 1; i < num_cards; i++) {
        fresh_array.push(i);
    }
    fresh_array.push(0);
    return fresh_array;
}

function toggleDarkTheme() {
    var theme_button = document.getElementById("theme_btn");
    var page_body = document.body;

    if (dark_on == false) {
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
        page_body.className = page_body.className.replace(" dark_theme", "").replace("dark_theme", "");
        if (theme_button) {
            theme_button.innerHTML = "Dark Mode";
        }
    }
}

function toggleMusicState() {
    var music_button = document.getElementById("music_btn");

    if (music_on == false) {
        music_on = true;
        if (music_button) {
            music_button.innerHTML = "Stop Music";
        }
    } else {
        music_on = false;
        if (music_button) {
            music_button.innerHTML = "Play Music";
        }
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
}

function wireControls() {
    var shuffle_btn = document.getElementById("shuffle_btn");
    var size_select = document.getElementById("puzzle_size");

    if (size_select) {
        size_select.onchange = function() {
            stopClock();
            sec_count = 0;
            moves_num = 0;
            game_won = false;
            document.getElementById("timer").innerHTML = "00:00";
            document.getElementById("Moves_counter").innerHTML = "0";
            active_board = makeFreshBoard();
            drawBoard(active_board);
            showGameInfo("Size changed to " + grid_num + "x" + grid_num + ". Click Shuffle to play.");
        };
    }

    if (shuffle_btn) {
        shuffle_btn.onclick = function() {
            var diff = document.getElementById("difficulty").value;
            moves_num = 0;
            hints_left = 3;
            game_won = false;

            var shuffle_amount = 40;
            if (diff == "easy") {
                shuffle_amount = 10;
            } else if (diff == "medium") {
                shuffle_amount = 40;
            } else if (diff == "hard") {
                shuffle_amount = 100;
            } else if (diff == "adaptive") {
                shuffle_amount = 40;
            }

            document.getElementById("Moves_counter").innerHTML = "0";
            document.getElementById("hint_counter").innerHTML = hints_left;
            showGameInfo("Board shuffled! Make a move.");

            active_board = makeFreshBoard();
            ShuffleCards(active_board, shuffle_amount);
            drawBoard(active_board);
            startClock();
        };
    }

    var hint_btn = document.getElementById("hint_btn");
    if (hint_btn) {
        hint_btn.onclick = function() {
            showHint(active_board);
        };
    }
}

window.onload = function() {
    var main_box = document.querySelector(".content-box");
    if (main_box) {
        saved_box_html = main_box.innerHTML;
    }

    wireControls();
    setupBottomButtons();
    active_board = makeFreshBoard();
    drawBoard(active_board);
    showGameInfo("Click Shuffle to mix the board and start.");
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