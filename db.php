<?php
//change user,pass, and db for testing
$host = "127.0.0.1"; //For the codd server put localhost
$user = "tadeniji1"; //use panther username
$pass = "tadeniji1";//use panther username
$db   = "tadeniji1";//use panther username


$conn = new mysqli($host, $user, $pass, $db, 3307); // Remove the 3307 if on codd server
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// also go to SQL in powershell and create a table for the following:

    //Loging into Codd:
    //ssh codd account
    // mysql -u username - p
    // password: your username
    
    //IN SQL:
    //SHOW DATABASE;
    //USE username;
    
    //Creating the databases player and game_history

    // Players:
    // CREATE TABLE players (
   // -> player_id INT AUTO_INCREMENT PRIMARY KEY,
    //-> username VARCHAR(50) NOT NULL UNIQUE,
    //-> password_hash VARCHAR(255) NOT NULL,
    //-> xp INT NOT NULL DEFAULT 0
    //-> );

    //game_history:
  //  CREATE TABLE game_history(
  //  -> game_id INT AUTO_INCREMENT PRIMARY KEY,
  //  -> player_id INT NOT NULL,
  //  -> round_id VARCHAR(32) NOT NULL UNIQUE,
  //  -> puzzle_size INT NOT NULL,
  //  -> difficulty VARCHAR(20) NOT NULL,
  //  -> moves INT NOT NULL,
  //  -> completion_seconds DECIMAL(10,2) NOT NULL,
  //  -> completed_at DATETIME NOT NULL,
  //  -> FOREIGN KEY (player_id) REFERENCES players(player_id)
  //  -> );

  //adaptibe difficulty
  //CREATE TABLE adaptive_difficulty (
   // -> adaptive_id INT AUTO_INCREMENT PRIMARY KEY,
   // -> player_id INT NOT NULL,
   // -> puzzle_size INT NOT NULL,
   // -> shuffle_count INT NOT NULL DEFAULT 0,
   // -> UNIQUE KEY uniq_player_size (player_id, puzzle_size),
   // -> FOREIGN KEY (player_id) REFERENCES players(player_id)
   // -> );

//player_achivement
//CREATE TABLE player_achievements (
//    achieve_id INT AUTO_INCREMENT PRIMARY KEY,
//    player_id INT NOT NULL,
//    achieve_code VARCHAR(30) NOT NULL,
//    achieve_name VARCHAR(60) NOT NULL,
//    bonus_given INT NOT NULL DEFAULT 0,
//    unlocked_at DATETIME NOT NULL,
//    UNIQUE KEY uniq_player_achieve (player_id, achieve_code),
//    FOREIGN KEY (player_id) REFERENCES players(player_id)
//    );