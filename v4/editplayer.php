<?php

require_once 'db_config.php';

$player = null;
$error = '';

$playerId = $_GET['id'] ?? '';

if (empty($playerId)) {
    header('Location: index.php');
    exit();
}

$player = getPlayerById($playerId);

if (!$player) {
    header('Location: index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $playerName = trim($_POST['playerName'] ?? '');
    $playerGender = $_POST['playerGender'] ?? '';
    $playerDUPR = $_POST['playerDUPR'] ?? '';

    if (!empty($playerName) && !empty($playerGender) && !empty($playerDUPR)) {
        if (updatePlayer($playerId, $playerName, $playerGender, $playerDUPR)) {
            header('Location: index.php');
            exit();
        } else {
            $error = "Failed to update player. Please try again.";
        }
    } else {
        $error = "Please fill in all fields.";
    }
}

$duprOptions = ['2.0','2.5','3.0','3.5','4.0','4.5','5.0','5.5','6.0'];
$duprLabels  = ['Beginner','Beginner','Intermediate','Intermediate','Advanced','Advanced','Pro','Pro','Pro'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Player - GAMEHOUSE</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header>
        <span class="site-name">GAMEHOUSE</span>
        <div class="header-buttons">
            <a href="index.php" class="btn-add-player">← Back to Dashboard</a>
        </div>
    </header>

    <div class="form-container">
        <h1 class="form-title">Edit Player</h1>
        
        <?php if (!empty($error)): ?>
            <div style="background:#1e1e1e;border:1px solid #ef4444;color:#f87171;padding:12px;border-radius:8px;margin-bottom:20px;font-size:13px;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="editplayer.php?id=<?php echo urlencode($playerId); ?>">
            <div class="form-group">
                <label for="playerName" class="form-label">Player Name</label>
                <input type="text" id="playerName" name="playerName" class="form-input"
                    placeholder="Enter player name"
                    value="<?php echo htmlspecialchars($player['name']); ?>"
                    required>
            </div>

            <div class="form-group">
                <label for="playerGender" class="form-label">Gender</label>
                <select id="playerGender" name="playerGender" class="form-select" required>
                    <option value="">-- Select Gender --</option>
                    <option value="Male" <?php echo $player['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                    <option value="Female" <?php echo $player['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                </select>
            </div>

            <div class="form-group">
                <label for="playerDUPR" class="form-label">DUPR Rating</label>
                <select id="playerDUPR" name="playerDUPR" class="form-select" required>
                    <option value="">-- Select DUPR Rating --</option>
                    <?php foreach ($duprOptions as $i => $val): ?>
                    <option value="<?php echo $val; ?>" <?php echo $player['dupr'] == $val ? 'selected' : ''; ?>>
                        <?php echo $val; ?> — <?php echo $duprLabels[$i]; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="form-button">Update Player</button>
        </form>
    </div>

</body>
</html>
