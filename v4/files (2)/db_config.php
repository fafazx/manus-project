<?php

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'pickleball_db');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8");

function sanitize($input) {
    global $conn;
    return $conn->real_escape_string(trim($input));
}

function getWaitingPlayers() {
    global $conn;
    $query = "SELECT * FROM players WHERE status = 'Waiting' ORDER BY created_at DESC";
    $result = $conn->query($query);
    
    $players = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $players[] = $row;
        }
    }
    return $players;
}

function getAllPlayers() {
    global $conn;
    $query = "SELECT * FROM players ORDER BY created_at DESC";
    $result = $conn->query($query);
    
    $players = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $players[] = $row;
        }
    }
    return $players;
}

function getPlayerById($playerId) {
    global $conn;
    $playerId = sanitize($playerId);
    $query = "SELECT * FROM players WHERE player_id = '$playerId'";
    $result = $conn->query($query);
    
    if ($result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return null;
}

function addPlayer($playerName, $gender, $dupr) {
    global $conn;
    
    $playerName = sanitize($playerName);
    $gender = sanitize($gender);
    $dupr = floatval($dupr);
    $playerId = 'player_' . uniqid();
    
    $query = "INSERT INTO players (player_id, name, gender, dupr, status) 
              VALUES ('$playerId', '$playerName', '$gender', $dupr, 'Waiting')";
    
    if ($conn->query($query) === TRUE) {
        return true;
    } else {
        return false;
    }
}

function updatePlayer($playerId, $playerName, $gender, $dupr) {
    global $conn;
    
    $playerId = sanitize($playerId);
    $playerName = sanitize($playerName);
    $gender = sanitize($gender);
    $dupr = floatval($dupr);
    
    $query = "UPDATE players SET name = '$playerName', gender = '$gender', dupr = $dupr 
              WHERE player_id = '$playerId'";
    
    if ($conn->query($query) === TRUE) {
        return true;
    } else {
        return false;
    }
}

function deletePlayer($playerId) {
    global $conn;
    
    try {
        $playerId = sanitize($playerId);
      
        $playerQuery = "SELECT id FROM players WHERE player_id = '$playerId'";
        $result = $conn->query($playerQuery);
        
        if (!$result || $result->num_rows === 0) {
            return false;
        }
        
        $player = $result->fetch_assoc();
        $playerId_db = intval($player['id']);
     
        $conn->query("SET FOREIGN_KEY_CHECKS=0");
        
        $deleteCourtQuery = "DELETE FROM courts WHERE 
                            team1_player1_id = $playerId_db OR 
                            team1_player2_id = $playerId_db OR 
                            team2_player1_id = $playerId_db OR 
                            team2_player2_id = $playerId_db";
        
        $conn->query($deleteCourtQuery);

        $deletePlayerQuery = "DELETE FROM players WHERE player_id = '$playerId'";
        $deleteResult = $conn->query($deletePlayerQuery);
        
        $conn->query("SET FOREIGN_KEY_CHECKS=1");
        
        if ($deleteResult === TRUE) {
            return true;
        } else {
            return false;
        }
        
    } catch (Exception $e) {
        $conn->query("SET FOREIGN_KEY_CHECKS=1");
        return false;
    }
}

function updatePlayerStatus($playerId, $status, $courtId = null, $teamNumber = null) {
    global $conn;
    
    $playerId = sanitize($playerId);
    $status = sanitize($status);
    $courtId = $courtId ? sanitize($courtId) : null;
    $teamNumber = $teamNumber ? intval($teamNumber) : null;
    $inCourt = ($status === 'Playing') ? 1 : 0;
    
    if ($courtId && $teamNumber) {
        $query = "UPDATE players SET status = '$status', in_court = $inCourt, court_id = '$courtId', team_number = $teamNumber 
                  WHERE player_id = '$playerId'";
    } else {
        $query = "UPDATE players SET status = '$status', in_court = 0, court_id = NULL, team_number = NULL 
                  WHERE player_id = '$playerId'";
    }
    
    if ($conn->query($query) === TRUE) {
        return true;
    } else {
        return false;
    }
}

function getActiveCourts() {
    global $conn;
    $query = "SELECT * FROM courts WHERE status = 'Active' ORDER BY created_at DESC";
    $result = $conn->query($query);
    
    $courts = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $courts[] = $row;
        }
    }
    return $courts;
}

function createCourt($courtId, $team1Player1, $team1Player2, $team2Player1, $team2Player2) {
    global $conn;
    
    $courtId = sanitize($courtId);
    $team1Player1 = intval($team1Player1);
    $team1Player2 = intval($team1Player2);
    $team2Player1 = intval($team2Player1);
    $team2Player2 = intval($team2Player2);
    
    $query = "INSERT INTO courts (court_id, team1_player1_id, team1_player2_id, team2_player1_id, team2_player2_id, status) 
              VALUES ('$courtId', $team1Player1, $team1Player2, $team2Player1, $team2Player2, 'Active')";
    
    if ($conn->query($query) === TRUE) {
        return true;
    } else {
        return false;
    }
}

function finishCourt($courtId) {
    global $conn;
    $courtId = sanitize($courtId);
    
    $query = "SELECT * FROM courts WHERE court_id = '$courtId'";
    $result = $conn->query($query);
    
    if ($result->num_rows > 0) {
        $court = $result->fetch_assoc();
   
        $playerIds = [$court['team1_player1_id'], $court['team1_player2_id'], $court['team2_player1_id'], $court['team2_player2_id']];
        
        foreach ($playerIds as $playerId) {
            if ($playerId) {
                $updateQuery = "UPDATE players SET status = 'Waiting', in_court = 0, court_id = NULL, team_number = NULL 
                               WHERE id = $playerId";
                $conn->query($updateQuery);
            }
        }

        $finishQuery = "UPDATE courts SET status = 'Finished', finished_at = NOW() WHERE court_id = '$courtId'";
        
        if ($conn->query($finishQuery) === TRUE) {
            return true;
        }
    }
    
    return false;
}

function getCourtWithPlayers($courtId) {
    global $conn;
    $courtId = sanitize($courtId);
    
    $query = "SELECT 
                c.court_id,
                c.id,
                p1.player_id as team1_player1_id, p1.name as team1_player1_name, p1.dupr as team1_player1_dupr,
                p2.player_id as team1_player2_id, p2.name as team1_player2_name, p2.dupr as team1_player2_dupr,
                p3.player_id as team2_player1_id, p3.name as team2_player1_name, p3.dupr as team2_player1_dupr,
                p4.player_id as team2_player2_id, p4.name as team2_player2_name, p4.dupr as team2_player2_dupr
              FROM courts c
              LEFT JOIN players p1 ON c.team1_player1_id = p1.id
              LEFT JOIN players p2 ON c.team1_player2_id = p2.id
              LEFT JOIN players p3 ON c.team2_player1_id = p3.id
              LEFT JOIN players p4 ON c.team2_player2_id = p4.id
              WHERE c.court_id = '$courtId'";
    
    $result = $conn->query($query);
    
    if ($result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return null;
}

?>