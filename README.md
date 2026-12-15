Through out the assignment we will go over pages,if we need them, features, and test that are in the project.

Login and Signup: I wasn't sure if we needed to make a sign up and login screen but just in case, this will make it easier to record users and scores in the Santa.php. Inspired by what we did in Project 2, I put the login and signup on a Christmas list with santa. Update: Since we are using SQL, I had to transfer the text file into the database.

Bug: Feedback text is not displaying Properly

Fix: So appearently I just needed to remove "required from my inputs", once I tested it, the site still prevented users to proceed without logging/signing in properly. I guess "required" is no longer needed in this context. O.O

How this page works: for new players, click on the "Need an account? Sign up". Once you do click on the register button, this will send you back to the log in screen but will tell you that your account has been saved into the SQL and is ready to proceed into the puzzle game.


Santa Game: the html is contain in a way all the important parts of it are contain in the boarder, inside the boarder contain the game, game settings, dark mode, XP, average moves, tracker.  All you got yo do is press the suffle button, and fix the image, like a puzzle. when you do you win the game and your score gets recorded, depending on what you do you can also get achivements.


SQL functionality: Orginally we used text files to store data into the php like in Project 2, but over them, I had to learn that I need transfer them into the sql, so two of the php soul purpose is to transfer users.txt and scores.txt, and then updated login,signup, and santa accordingly. It also added new accounts into the data base and records your progress throught the game, like score, time, date of completing game, and much more.

Tables: There are few tables for this 3: Players, Game_setting, player_achievements, and, adaptive_difficulty.

Players saves the login information. as well as imports users.txt
Contains player_id, username, password_hash, xp, bonus_hints, puzzle_level

Game_history helps save your score into the database, and tracks how well you did. it also imports the scores.txt 
Contains game_id, player_id, round_id, puzzle_size, difficullty, moves, completed_at (this provide a record of the data you complete the game), completion_seconds(the time it takes to beat the game.), and hints_used

Adaptive_difficulty adapts what we had to test the adaptive difficulty before transitsing to SQL. Contains:  adaptive_id,  player_id, puzzle_size, and shuffle_count.

player achievement
Contains player_id, achieve_code, achieve_name, bonus_given ,and unlocked_at 

powershell instructions to SQL:

 Loging into Codd:
 ssh codd account
 mysql -u username - p
 password: your username
    
    IN SQL:
   SHOW DATABASE;
   USE username;
    
 Creating the databases player and game_history

-- Players table
CREATE TABLE players (
    player_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    xp INT NOT NULL DEFAULT 0
);

-- Game history table
CREATE TABLE game_history (
    game_id INT AUTO_INCREMENT PRIMARY KEY,
    player_id INT NOT NULL,
    round_id VARCHAR(32) NOT NULL UNIQUE,
    puzzle_size INT NOT NULL,
    difficulty VARCHAR(20) NOT NULL,
    moves INT NOT NULL,
    completion_seconds DECIMAL(10,2) NOT NULL,
    completed_at DATETIME NOT NULL,
    FOREIGN KEY (player_id) REFERENCES players(player_id)
);

-- Adaptive difficulty table
CREATE TABLE adaptive_difficulty (
    adaptive_id INT AUTO_INCREMENT PRIMARY KEY,
    player_id INT NOT NULL,
    puzzle_size INT NOT NULL,
    shuffle_count INT NOT NULL DEFAULT 0,
    UNIQUE KEY uniq_player_size (player_id, puzzle_size),
    FOREIGN KEY (player_id) REFERENCES players(player_id)
);

-- Player achievements table
CREATE TABLE player_achievements (
    achieve_id INT AUTO_INCREMENT PRIMARY KEY,
    player_id INT NOT NULL,
    achieve_code VARCHAR(30) NOT NULL,
    achieve_name VARCHAR(60) NOT NULL,
    bonus_given INT NOT NULL DEFAULT 0,
    unlocked_at DATETIME NOT NULL,
    UNIQUE KEY uniq_player_achieve (player_id, achieve_code),
    FOREIGN KEY (player_id) REFERENCES players(player_id)
);

Video TimeStamps

Terrel's Questions timestamp: Q8 and Q9 answer starts at 00:01:59 - 00:05:07
Q4 and the rest of the questions till the end of the video: STarts 00:38:50

Toul Question Timestamps:

Q1: 00:12:28
Q2: 00:15:05
Q3: 00:20:40
Q5: 00:25:30
Q6: 00:27:38
Q10: 00:30:10
D3: 00:34:50
D5: 00:36:45