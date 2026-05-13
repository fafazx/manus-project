<?php

require_once 'db_config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $playerName = trim($_POST['playerName'] ?? '');
    $playerGender = $_POST['playerGender'] ?? '';
    $playerDUPR = $_POST['playerDUPR'] ?? '';

    if (!empty($playerName) && !empty($playerGender) && !empty($playerDUPR)) {
        if (addPlayer($playerName, $playerGender, $playerDUPR)) {
            header('Location: index.php');
            exit();
        } else {
            $error = "Failed to add player. Please try again.";
        }
    } else {
        $error = "Please fill in all fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Player - GAMEHOUSE</title>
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
        <h1 class="form-title">Add New Player</h1>
        
        <?php if (isset($error)): ?>
            <div style="background:#1e1e1e;border:1px solid #ef4444;color:#f87171;padding:12px;border-radius:8px;margin-bottom:20px;font-size:13px;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="addplayer.php">
            <div class="form-group">
                <label for="playerName" class="form-label">Player Name</label>
                <input type="text" id="playerName" name="playerName" class="form-input" placeholder="Enter player name" required>
            </div>

            <div class="form-group">
                <label for="playerGender" class="form-label">Gender</label>
                <select id="playerGender" name="playerGender" class="form-select" required>
                    <option value="">Select Gender</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                </select>
            </div>

            <div class="form-group">
                <label for="playerDUPR" class="form-label">DUPR Rating</label>
                <select id="playerDUPR" name="playerDUPR" class="form-select" required>
                    <option value="">Select DUPR Rating</option>
                    <option value="2.0">2.0 — Beginner</option>
                    <option value="2.5">2.5 — Beginner</option>
                    <option value="3.0">3.0 — Intermediate</option>
                    <option value="3.5">3.5 — Intermediate</option>
                    <option value="4.0">4.0 — Advanced</option>
                    <option value="4.5">4.5 — Advanced</option>
                    <option value="5.0">5.0 — Pro</option>
                    <option value="5.5">5.5 — Pro</option>
                    <option value="6.0">6.0 — Pro</option>
                </select>
            </div>

            <button type="submit" class="form-button">Add Player</button>
        </form>
    </div>

</body>
</html>
