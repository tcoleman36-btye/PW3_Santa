var grid_num = 4;
var moves_num = 0;

function moveCard(board_array, card) {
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

window.onload = function() {
    var shuffle_btn = document.getElementById("shuffle_btn");

    shuffle_btn.onclick = function() {
        grid_num = Number(document.getElementById("puzzle_size").value);
        var diff = document.getElementById("difficulty").value;
        var num_cards = grid_num * grid_num;
        var board = document.getElementById("game");
        moves_num = 0;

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

        document.getElementById("timer").innerHTML = "00:00";
        document.getElementById("Moves_counter").innerHTML = "0";
        document.getElementById("hint_counter").innerHTML = "3";

        var board_array = [];
        for (var i = 1; i < num_cards; i++) {
            board_array.push(i);
        }
        board_array.push(0);

        ShuffleCards(board_array, shuffle_amount);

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
                var did_move = moveCard(board_array, this);
                if (did_move == true) {
                    moves_num = moves_num + 1;
                    document.getElementById("Moves_counter").innerHTML = moves_num;
                }
            };

            board.appendChild(card);
        }
    };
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