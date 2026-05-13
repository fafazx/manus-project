<?php

require_once 'db_config.php';

$isApiRequest = isset($_GET['api']) && !empty($_GET['api']);

if ($isApiRequest) {
    header('Content-Type: application/json');
    $action = $_GET['api'];
    $response = ['success' => false, 'message' => 'Invalid action'];

    switch ($action) {
        
        case 'createCourt':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                
                $team1PlayerIds = $data['team1'] ?? [];
                $team2PlayerIds = $data['team2'] ?? [];
                $courtId = 'court_' . uniqid();
                
                if (count($team1PlayerIds) === 2 && count($team2PlayerIds) === 2) {
                    $team1Player1 = null;
                    $team1Player2 = null;
                    $team2Player1 = null;
                    $team2Player2 = null;
                    
                    $allPlayers = getAllPlayers();
                    $playerMap = [];
                    foreach ($allPlayers as $player) {
                        $playerMap[$player['player_id']] = $player['id'];
                    }
                    
                    if (isset($playerMap[$team1PlayerIds[0]])) $team1Player1 = $playerMap[$team1PlayerIds[0]];
                    if (isset($playerMap[$team1PlayerIds[1]])) $team1Player2 = $playerMap[$team1PlayerIds[1]];
                    if (isset($playerMap[$team2PlayerIds[0]])) $team2Player1 = $playerMap[$team2PlayerIds[0]];
                    if (isset($playerMap[$team2PlayerIds[1]])) $team2Player2 = $playerMap[$team2PlayerIds[1]];
                    
                    if (createCourt($courtId, $team1Player1, $team1Player2, $team2Player1, $team2Player2)) {
                        foreach ($team1PlayerIds as $playerId) {
                            updatePlayerStatus($playerId, 'Playing', $courtId, 1);
                        }
                        foreach ($team2PlayerIds as $playerId) {
                            updatePlayerStatus($playerId, 'Playing', $courtId, 2);
                        }
                        $response = [
                            'success'     => true,
                            'message'     => 'Court created successfully',
                            'courtId'     => $courtId,
                            'courtNumber' => $data['courtNumber'] ?? null
                        ];
                    } else {
                        $response = ['success' => false, 'message' => 'Failed to create court'];
                    }
                } else {
                    $response = ['success' => false, 'message' => 'Invalid number of players'];
                }
            }
            break;
        
        case 'finishCourt':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $courtId = $data['courtId'] ?? '';
                if (!empty($courtId)) {
                    if (finishCourt($courtId)) {
                        $response = ['success' => true, 'message' => 'Court finished successfully'];
                    } else {
                        $response = ['success' => false, 'message' => 'Failed to finish court'];
                    }
                } else {
                    $response = ['success' => false, 'message' => 'Court ID is required'];
                }
            }
            break;
        
        case 'getWaitingPlayers':
            $waitingPlayers = getWaitingPlayers();
            $playersForJS = [];
            foreach ($waitingPlayers as $player) {
                $playersForJS[] = [
                    'id' => $player['player_id'],
                    'dbId' => $player['id'],
                    'name' => $player['name'],
                    'gender' => $player['gender'],
                    'dupr' => floatval($player['dupr']),
                    'status' => $player['status'],
                    'inCourt' => (bool)$player['in_court'],
                    'courtId' => $player['court_id'],
                    'teamNumber' => $player['team_number']
                ];
            }
            $response = ['success' => true, 'players' => $playersForJS];
            break;

        case 'getActiveCourts':
            $activeCourts = getActiveCourts();
            $courtsForJS = [];
            $courtIndex = 0;
            foreach ($activeCourts as $court) {
                $courtDetails = getCourtWithPlayers($court['court_id']);
                $team1 = [];
                $team2 = [];
                if ($courtDetails['team1_player1_id']) $team1[] = $courtDetails['team1_player1_id'];
                if ($courtDetails['team1_player2_id']) $team1[] = $courtDetails['team1_player2_id'];
                if ($courtDetails['team2_player1_id']) $team2[] = $courtDetails['team2_player1_id'];
                if ($courtDetails['team2_player2_id']) $team2[] = $courtDetails['team2_player2_id'];
                $courtsForJS[] = [
                    'id'          => $court['court_id'],
                    'courtNumber' => $courtIndex + 1,
                    'team1'       => $team1,
                    'team2'       => $team2,
                    'createdAt'   => $court['created_at']
                ];
                $courtIndex++;
            }
            $response = ['success' => true, 'courts' => $courtsForJS];
            break;
        
        default:
            $response = ['success' => false, 'message' => 'Unknown action'];
            break;
    }

    echo json_encode($response);
    exit();
}

if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $playerId = $_GET['id'];
    deletePlayer($playerId);
    usleep(500000);
    header('Location: index.php');
    exit();
}

if (isset($_GET['action']) && $_GET['action'] === 'finishgame' && isset($_GET['courtid'])) {
    finishCourt($_GET['courtid']);
    header('Location: index.php');
    exit();
}

$allPlayers = getAllPlayers();
$activeCourts = getActiveCourts();

$waitingPlayers = array_filter($allPlayers, fn($p) => $p['status'] === 'Waiting');
$playingPlayers = array_filter($allPlayers, fn($p) => $p['status'] === 'Playing');
$waitingCount = count($waitingPlayers);
$playingCount = count($playingPlayers);
$activeCourtsCount = count($activeCourts);

$playersForJS = [];
foreach ($allPlayers as $player) {
    $playersForJS[] = [
        'id' => $player['player_id'],
        'dbId' => $player['id'],
        'name' => $player['name'],
        'gender' => $player['gender'],
        'dupr' => floatval($player['dupr']),
        'status' => $player['status'],
        'inCourt' => (bool)$player['in_court'],
        'courtId' => $player['court_id'],
        'teamNumber' => $player['team_number']
    ];
}

$courtsForJS = [];
$courtIndex = 0;
foreach ($activeCourts as $court) {
    $courtDetails = getCourtWithPlayers($court['court_id']);
    $team1 = [];
    $team2 = [];
    if ($courtDetails['team1_player1_id']) $team1[] = $courtDetails['team1_player1_id'];
    if ($courtDetails['team1_player2_id']) $team1[] = $courtDetails['team1_player2_id'];
    if ($courtDetails['team2_player1_id']) $team2[] = $courtDetails['team2_player1_id'];
    if ($courtDetails['team2_player2_id']) $team2[] = $courtDetails['team2_player2_id'];
    $courtsForJS[] = [
        'id'          => $court['court_id'],
        'courtNumber' => $courtIndex + 1,
        'team1'       => $team1,
        'team2'       => $team2,
        'createdAt'   => $court['created_at']
    ];
    $courtIndex++;
}

$playersJson = json_encode($playersForJS);
$courtsJson = json_encode($courtsForJS);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - GAMEHOUSE Pickleball</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header>
        <span class="site-name">GAMEHOUSE</span>
        <div class="header-buttons">
            <a href="addplayer.php" class="btn-add-player">+ Add Player</a>
        </div>
    </header>

    <div class="main-container">

        <!-- PLAYER RACK -->
        <div class="section">
            <div class="section-header">
                <div class="section-title">Player Rack</div>
                <div class="section-subtitle" id="rackSubtitle"><?php echo $waitingCount; ?> waiting &bull; <?php echo $playingCount; ?> playing</div>
            </div>
            <div class="section-body">
                <div class="player-rack" id="playerRack"></div>
            </div>
        </div>

        <!-- ACTIVE COURTS -->
        <div class="section">
            <div class="section-header">
                <div class="section-title">Active Courts</div>
                <div class="section-subtitle" id="courtsSubtitle"><?php echo $activeCourtsCount; ?> courts in play</div>
            </div>
            <div class="section-body">
                <div class="courts-container" id="courtsContainer"></div>
            </div>
        </div>

        <!-- MANUAL ASSIGNMENT -->
        <div class="section">
            <div class="section-header">
                <div class="section-title">Manual Assignment</div>
                <div class="section-subtitle">Assign selected players to courts</div>
            </div>
            <div class="section-body">
                <div class="manual-container" id="manualContainer"></div>
            </div>
        </div>

        <!-- BOTTOM CONTROLS -->
        <div class="bottom-controls">
            <button class="btn-auto-assign" id="startQueueBtn">
                ⚡ Auto-Assign Teams
            </button>
            <button class="btn-clear-all" id="clearAllBtn">
                ↺ Clear All Courts
            </button>
        </div>

    </div>

    <div class="modal-overlay" id="courtModal" style="display:none">
        <div class="modal-box">
            <div class="modal-title">Select Court Number</div>
            <div class="modal-subtitle">Choose an available court</div>
            <div class="modal-court-picker" id="courtPicker"></div>
            <div class="manual-actions" style="margin-top:20px">
                <button class="btn-assign" id="modalAssignBtn" onclick="confirmCourtAssign()" disabled>Assign</button>
                <button class="btn-clear-manual" onclick="closeCourtModal()">Cancel</button>
            </div>
        </div>
    </div>

    <script>
        const playersData = <?php echo $playersJson; ?>;
        const courtsData = <?php echo $courtsJson; ?>;
    </script>
    <script src="script.js"></script>
</body>
</html>
