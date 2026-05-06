<?php
include 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$curr_val = get_setting($conn, 'currency');
$lang_val = get_setting($conn, 'language');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Neters Banking</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.js"></script>
</head>
<body>
    <aside class="sidebar">
        <div class="brand">
            <ion-icon name="wallet-outline"></ion-icon> neters
        </div>
        <ul class="nav-links">
            <li><a href="index.php"><ion-icon name="grid-outline"></ion-icon> Dashboard</a></li>
            <li><a href="settings.php" class="active"><ion-icon name="settings-outline"></ion-icon> Settings</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="header">
            <h1>Settings</h1>
        </header>

        <div class="card" style="max-width: 600px;">
            <form action="api.php" method="POST">
                <input type="hidden" name="action" value="update_settings">
                
                <div class="form-group">
                    <label>Currency / Valută</label>
                    <select name="currency">
                        <option value="USD" <?php if($curr_val == 'USD') echo 'selected'; ?>>USD ($)</option>
                        <option value="EUR" <?php if($curr_val == 'EUR') echo 'selected'; ?>>EUR (€)</option>
                        <option value="RON" <?php if($curr_val == 'RON') echo 'selected'; ?>>RON (lei)</option>
                        <option value="GBP" <?php if($curr_val == 'GBP') echo 'selected'; ?>>GBP (£)</option>
                        <option value="CHF" <?php if($curr_val == 'CHF') echo 'selected'; ?>>CHF (CHF)</option>
                        <option value="JPY" <?php if($curr_val == 'JPY') echo 'selected'; ?>>JPY (¥)</option>
                        <option value="CAD" <?php if($curr_val == 'CAD') echo 'selected'; ?>>CAD (C$)</option>
                    </select>
                </div>


                <div class="form-group">
                    <label>Language / Limbă</label>
                    <select name="language">
                        <option value="en" <?php if($lang_val == 'en') echo 'selected'; ?>>English</option>
                        <option value="ro" <?php if($lang_val == 'ro') echo 'selected'; ?>>Română</option>
                    </select>
                </div>

                <button type="submit" class="btn-submit">Save Settings / Salvează</button>
            </form>
        </div>

        <!-- Account Management Zone -->
        <div class="card" style="max-width: 600px; margin-top: 2rem; border: 1px solid rgba(255, 77, 77, 0.3);">
            <div class="card-header">
                <h3 class="card-title" style="color: var(--accent-red);">Account Zone</h3>
            </div>
            <p style="color: var(--text-secondary); margin-bottom: 1.5rem; font-size: 0.9rem;">
                Manage your session and account data here.
            </p>
            
            <form action="api.php" method="POST" style="margin-bottom: 1rem;">
                <input type="hidden" name="action" value="logout">
                <button type="submit" class="btn-pro" style="background: #333; width: 100%; padding: 1rem; font-size: 1rem;">
                    <ion-icon name="log-out-outline"></ion-icon> Logout
                </button>
            </form>
            
            <form action="api.php" method="POST" onsubmit="return confirm('Are you sure? This will delete your account and ALL transactions permanently. This cannot be undone.');">
                <input type="hidden" name="action" value="delete_account">
                <button type="submit" class="btn-pro" style="background: rgba(255, 77, 77, 0.1); color: var(--accent-red); width: 100%; padding: 1rem; font-size: 1rem; border: 1px solid rgba(255, 77, 77, 0.3);">
                    <ion-icon name="trash-outline"></ion-icon> Delete Account
                </button>
            </form>
        </div>
    </main>
</body>
</html>
