Through out the assignment we will go over pages,if we need them, features, and test that are in the project.

Login and Signup: I wasn't sure if we needed to make a sign up and login screen but just in case, this will make it easier to record users and scores in the Santa.php. Inspired by what we did in Project 2, I put the login and signup on a Christmas list with santa. Update: Since we are using SQL, I had to transfer the text file into the database

Bug: Feedback text is not displaying Properly

Fix: So appearently I just needed to remove "required from my inputs", once I tested it, the site still prevented users to proceed without logging/signing in properly. I guess "required" is no longer needed in this context. O.O


Santa Game: the html is contain in a way all the important parts of it are contain in the boarder, inside the boarder contain the game, game settings, dark mode, XP, average moves, tracker. 


SQL functionality: Orginally we used text files to store data into the php like in Project 2, but over them, I had to learn that I need transfer them into the sql, so two of the php soul purpose is to transfer users.txt and scores.txt, and then updated login,signup, and santa accordingly.

Tables: There are few tables for this 3: Players, Game_setting, player_achievements, and, adaptive_difficulty.

Players saves the login information. as well as imports users.txt
Contains player_id, username, password_hash, xp, bonus_hints, puzzle_level

Game_history helps save your score into the database, and tracks how well you did. it also imports the scores.txt 
Contains game_id, player_id, round_id, puzzle_size, difficullty, moves, completed_at (this provide a record of the data you complete the game), completion_seconds(the time it takes to beat the game.), and hints_used

Adaptive_difficulty adapts what we had to test the adaptive difficulty before transitsing to SQL. Contains:  adaptive_id,  player_id, puzzle_size, and shuffle_count.

player achievement
Contains player_id, achieve_code, achieve_name, bonus_given ,and unlocked_at 

