<?php
include 'db.php';
session_start();

$is_logged_in = isset($_SESSION['user_id']);
$is_visitor = !$is_logged_in;

if ($is_logged_in) {
    $user_id = $_SESSION['user_id'];
    $curr_code = get_setting($conn, 'currency');
    $lang_code = get_setting($conn, 'language');
    $username = $_SESSION['username'] ?? 'User';
} else {
    $curr_code = 'USD';
    $lang_code = 'ro';
    $username = 'Oaspete';
}

$show_welcome = isset($_GET['welcome']) && $is_logged_in;
?>
<?php

// Currency map
$currencies = ['USD' => '$', 'EUR' => '€', 'RON' => 'lei ', 'GBP' => '£', 'CHF' => 'CHF ', 'JPY' => '¥', 'CAD' => 'C$'];
$symbol = $currencies[$curr_code] ?? '$';

/* Translations */
$trans = [
    'en' => [
        'dashboard' => 'Financial Dashboard',
        'settings' => 'System Settings',
        'net_worth' => 'Total Capital / Net Worth',
        'add' => 'Register Operation',
        'tips' => 'Financial Analysis',
        'tips_placeholder' => 'Inquire about your finances...',
        'news' => 'Market Insights / Rates',
        'transactions' => 'Ledger / Transactions',
        'view_all' => 'Expand View',
        'no_trans' => 'No operations recorded today.',
        'no_trans_past' => 'No historical operations found.',
        'add_trans' => 'New Transaction Entry',
        'desc' => 'Entry Description',
        'amt' => 'Value',
        'date' => 'Fiscal Date',
        'type' => 'Category',
        'save' => 'Commit Transaction',
        'day' => 'Daily',
        'week' => 'Weekly',
        'month' => 'Monthly',
        'ai_attach' => 'Attach',
        'ai_search' => 'Inquire',
        'ai_study' => 'Analyze',
        'ai_create' => 'Visualize',
        'ai_voice' => 'Dictate',
        'wishlist' => 'Savings Objectives',
        'wish_item' => 'Target Asset',
        'wish_price' => 'Target Value',
        'wish_remaining' => 'Deficit',
        'wish_add' => 'Define Objective',
        'wish_added' => 'Objective Set'
    ],
    'ro' => [
        'dashboard' => 'Panou Financiar',
        'settings' => 'Configurări Sistem',
        'net_worth' => 'Capital Total / Avere Netă',
        'add' => 'Înregistrare Operațiune',
        'tips' => 'Analiză Financiară',
        'tips_placeholder' => 'Întreabă despre finanțele tale...',
        'news' => 'Indicatori Piață / Curs',
        'transactions' => 'Registru / Tranzacții',
        'view_all' => 'Vezi Tot',
        'no_trans' => 'Nicio operațiune înregistrată astăzi.',
        'no_trans_past' => 'Nu au fost găsite operațiuni istorice.',
        'add_trans' => 'Intrare Tranzacție Nouă',
        'desc' => 'Descriere Operațiune',
        'amt' => 'Valoare',
        'date' => 'Data Fiscală',
        'type' => 'Categorie',
        'save' => 'Confirmă Tranzacția',
        'day' => 'Zilnic',
        'week' => 'Săpt',
        'month' => 'Lunar',
        'ai_attach' => 'Atașează',
        'ai_search' => 'Caută',
        'ai_study' => 'Analizează',
        'ai_create' => 'Vizualizează',
        'ai_voice' => 'Dictare',
        'wishlist' => 'Obiective de Economisire',
        'wish_item' => 'Activ Vizat',
        'wish_price' => 'Valoare Țintă',
        'wish_remaining' => 'Deficit',
        'wish_add' => 'Definește Obiectiv',
        'wish_added' => 'Obiectiv Setat'
    ]
];
$t = $trans[$lang_code];

if ($is_logged_in) {
    // Calculate Balance
    $balance_sql = "SELECT 
        SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as total_income,
        SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expense
        FROM transactions WHERE user_id = $user_id";
    $balance_result = $conn->query($balance_sql);
    $balance_row = $balance_result->fetch_assoc();
    $net_worth = $balance_row['total_income'] - $balance_row['total_expense'];
} else {
    $net_worth = 12450.75;
}

if ($is_logged_in) {
    // Prepare Chart Data & Transaction List
    $chart_sql = "SELECT id, title, transaction_date, created_at, amount, type FROM transactions WHERE user_id = $user_id ORDER BY transaction_date ASC, id ASC";
    $chart_result = $conn->query($chart_sql);
    $all_transactions = [];
    if ($chart_result->num_rows > 0) {
        while($row = $chart_result->fetch_assoc()) {
            $all_transactions[] = $row;
        }
    }

    // Fetch Wishlist Items
    $wishlist_sql = "SELECT * FROM wishlist WHERE user_id = $user_id ORDER BY created_at DESC";
    $wishlist_result = $conn->query($wishlist_sql);
    $wishlist_items = [];
    if ($wishlist_result && $wishlist_result->num_rows > 0) {
        while($row_w = $wishlist_result->fetch_assoc()) {
            $wishlist_items[] = $row_w;
        }
    }

    // Fetch Recurring Payments
    $recurring_sql = "SELECT * FROM recurring_payments WHERE user_id = $user_id AND status = 'active' ORDER BY due_date ASC";
    $recurring_result = $conn->query($recurring_sql);
    $recurring_payments = [];
    if ($recurring_result && $recurring_result->num_rows > 0) {
        while($row_r = $recurring_result->fetch_assoc()) {
            $recurring_payments[] = $row_r;
        }
    }
} else {
    // Mock Data for graphs and lists
    $all_transactions = [
        ['title' => 'Salariu', 'amount' => 5000, 'type' => 'income', 'transaction_date' => date('Y-m-d', strtotime('-5 days')), 'created_at' => date('Y-m-d H:i:s', strtotime('-5 days'))],
        ['title' => 'Chirie', 'amount' => 1200, 'type' => 'expense', 'transaction_date' => date('Y-m-d', strtotime('-3 days')), 'created_at' => date('Y-m-d H:i:s', strtotime('-3 days'))],
        ['title' => 'Cumpărături', 'amount' => 450, 'type' => 'expense', 'transaction_date' => date('Y-m-d'), 'created_at' => date('Y-m-d H:i:s')]
    ];
    $wishlist_items = [
        ['item_name' => 'MacBook Pro M3', 'price' => 2500, 'id' => 'mock1'],
        ['item_name' => 'Vacanță Maldive', 'price' => 5000, 'id' => 'mock2']
    ];
    $recurring_payments = [
        ['title' => 'Abonament Netflix', 'amount' => 15, 'due_date' => date('Y-m-d', strtotime('+5 days')), 'id' => 'mockr1', 'frequency' => 'monthly'],
        ['title' => 'Rată Mașină', 'amount' => 300, 'due_date' => date('Y-m-d', strtotime('+12 days')), 'id' => 'mockr2', 'frequency' => 'monthly']
    ];
}


$daily_closing = [];
$running_balance = 0;
foreach ($all_transactions as $tr) {
    $amt = (float)$tr['amount'];
    if ($tr['type'] == 'expense') {
        $running_balance -= $amt;
    } else {
        $running_balance += $amt;
    }
    $daily_closing[$tr['transaction_date']] = $running_balance;
}
if (empty($daily_closing)) {
    $daily_closing[date('Y-m-d')] = 0;
}

// Reconstruct continuous balance history
$continuous_balance = [];
$known_dates = array_keys($daily_closing);
sort($known_dates);

$full_history = [];
$start_date = $known_dates[0] ?? date('Y-m-d');
$end_date = date('Y-m-d');
$current_d = $start_date;
$temp_bal = 0;

while (strtotime($current_d) <= strtotime($end_date)) {
    if (isset($daily_closing[$current_d])) {
        $temp_bal = $daily_closing[$current_d]; 
    }
    $full_history[$current_d] = $temp_bal;
    $current_d = date('Y-m-d', strtotime($current_d . ' +1 day'));
}

// --- DATASET: MONTH (Last 30 Days) ---
$month_labels = [];
$month_data = [];
for ($i = 29; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $month_labels[] = date('d M', strtotime($d));
    $month_data[] = $full_history[$d] ?? 0;
}

// --- DATASET: WEEK (Last 7 Days) ---
$week_labels = [];
$week_data = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $week_labels[] = date('D', strtotime($d));
    $week_data[] = $full_history[$d] ?? 0;
}

// --- DATASET: DAY (Today's movements) ---
$today_str = date('Y-m-d');
$yesterday_str = date('Y-m-d', strtotime('-1 day'));
$start_balance = $full_history[$yesterday_str] ?? 0; // Balance at 00:00 today

$day_labels = ['00:00'];
$day_data = [$start_balance];

$day_labels[] = 'Now';

$today_transactions_chart = array_filter($all_transactions, function($t) use ($today_str) {
    return $t['transaction_date'] === $today_str;
});

$current_day_bal = $start_balance;
foreach ($today_transactions_chart as $tr) {
    $amt = (float)$tr['amount'];
    if ($tr['type'] == 'expense') {
        $current_day_bal -= $amt;
    } else {
        $current_day_bal += $amt;
    }
    $time_label = date('H:i', strtotime($tr['created_at']));
    $day_labels[] = $time_label;
    $day_data[] = $current_day_bal;
}
$day_data[] = $current_day_bal;

// Exchange Rates from real API
$eur_ron = get_exchange_rate($conn, 'EUR', 'RON');
$usd_ron = get_exchange_rate($conn, 'USD', 'RON');

// Simplified for the existing UI variable if needed, but we'll show both below
$exchange_rate = ($curr_code == 'RON') ? $eur_ron : (($curr_code == 'EUR') ? 1/$eur_ron : $usd_ron); 
$currency_pair = ($curr_code == 'RON') ? "EUR / RON" : (($curr_code == 'EUR') ? "RON / EUR" : "USD / RON");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Neters Banking</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .chart-controls {
            position: relative;
            z-index: 10;
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        .chart-btn {
            background: rgba(255, 255, 255, 0.1);
            border: none;
            color: var(--text-secondary);
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 0.8rem;
            cursor: pointer;
            transition: all 0.2s;
        }
        .chart-btn.active {
            background: var(--accent-green);
            color: #000;
            font-weight: 600;
        }
        .chart-btn:hover:not(.active) {
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
        }
    </style>
</head>
<body class="<?php echo $is_visitor ? 'visitor-mode' : ''; ?>">
    <!-- Authentication Overlay -->
    <div id="authOverlay" class="auth-overlay <?php echo isset($_GET['error']) ? 'active' : ''; ?>">
        <div class="auth-card">
            <button class="close-btn" onclick="toggleAuthModal()" aria-label="Close">
                <ion-icon name="close-outline"></ion-icon>
            </button>
            <div class="auth-header">
                <div class="brand" style="justify-content: center; margin-bottom: 1rem;">
                    <ion-icon name="wallet-outline"></ion-icon> neters
                </div>
                <?php if(isset($_GET['error'])): ?>
                    <div class="auth-error">
                        <?php 
                            if($_GET['error'] == 'exists') echo 'Email already exists / Emailul există deja';
                            if($_GET['error'] == 'invalid') echo 'Invalid credentials / Date incorecte';
                        ?>
                    </div>
                <?php endif; ?>
                <h2 id="authTitle">Login</h2>
                <p id="authSubtitle">Welcome back! Please login to continue.</p>
            </div>

            <!-- Login Form -->
            <form id="loginForm" action="api.php" method="POST">
                <input type="hidden" name="action" value="login">
                <div class="form-group">
                    <label for="loginEmail">Email</label>
                    <input type="email" id="loginEmail" name="email" required placeholder="name@example.com">
                </div>
                <div class="form-group">
                    <label for="loginPass">Password / Parola</label>
                    <input type="password" id="loginPass" name="password" required placeholder="••••••••">
                </div>
                <button type="submit" class="btn-submit">Login</button>
                <p style="text-align: center; margin-top: 1rem; font-size: 0.9rem; color: var(--text-secondary);">
                    New here? <button type="button" class="auth-toggle-btn" onclick="toggleAuthMode()">Create an account</button>
                </p>
            </form>

            <!-- Register Form (Hidden by default) -->
            <form id="registerForm" action="api.php" method="POST" style="display: none;">
                <input type="hidden" name="action" value="register">
                <div class="form-group">
                    <label for="regName">Name / Nume</label>
                    <input type="text" id="regName" name="username" required placeholder="Your Name">
                </div>
                <div class="form-group">
                    <label for="regEmail">Email</label>
                    <input type="email" id="regEmail" name="email" required placeholder="name@example.com">
                </div>
                <div class="form-group">
                    <label for="regPass">Password / Parola</label>
                    <input type="password" id="regPass" name="password" required placeholder="Create a strong password">
                </div>
                <button type="submit" class="btn-submit" style="background: white; color: black;">Sign Up</button>
                <p style="text-align: center; margin-top: 1rem; font-size: 0.9rem; color: var(--text-secondary);">
                    Already have an account? <button type="button" class="auth-toggle-btn" onclick="toggleAuthMode()">Login</button>
                </p>
            </form>
        </div>
    </div>

    <?php if($is_visitor): ?>
    <!-- Landing Page Section -->
    <div class="landing-page">
        <div class="landing-hero">
            <span class="hero-badge">Viitorul Finanțelor Tale</span>
            <h1>Gestionează-ți capitalul cu inteligență</h1>
            <p>Neters este ecosistemul financiar avansat care te ajută să monitorizezi fluxurile de numerar (venituri și cheltuieli) și să-ți atingi obiectivele de capitalizare prin strategii inteligente.</p>
            <div class="hero-ctas">
                <button class="btn-primary" onclick="toggleAuthModal('register')">Începe Acum</button>
                <button class="btn-secondary" onclick="document.getElementById('demo').scrollIntoView({behavior: 'smooth'})">Vezi Demo</button>
            </div>
        </div>

        <div id="demo" class="demo-section">
            <div class="demo-browser-mockup">
                <div class="demo-overlay">
                    <div class="visitor-action-hint">
                        <h3>Vrei să încerci funcționalitățile?</h3>
                        <p style="margin-bottom: 1.5rem; color: var(--text-secondary);">Creează un cont gratuit pentru a începe să-ți gestionezi propriile finanțe.</p>
                        <button class="btn-primary" onclick="toggleAuthModal('register')">Creează Cont Gratuit</button>
                    </div>
                </div>
                <div class="demo-content">
                    <!-- Dashboard Preview starts here -->
    <?php endif; ?>

    <!-- Welcome Screen -->
    <?php if($show_welcome): ?>
    <div class="welcome-screen" id="welcomeScreen" onclick="dismissWelcome()">
        <h1 class="welcome-text">Bun venit, <?php echo htmlspecialchars($username); ?></h1>
        <p class="welcome-subtext">Tap anywhere to continue</p>
    </div>
    <script>
        setTimeout(() => {
            dismissWelcome();
        }, 3000);

        function dismissWelcome() {
            const screen = document.getElementById('welcomeScreen');
            if(screen) {
                screen.style.opacity = '0';
                setTimeout(() => {
                    screen.remove();
                    // Remove param from URL
                    window.history.replaceState(null, null, window.location.pathname);
                }, 1000);
            }
        }
    </script>
    <?php endif; ?>
    
    <aside class="sidebar">
        <div class="brand">
            <ion-icon name="wallet-outline"></ion-icon> neters
        </div>
        <ul class="nav-links">
            <li><a href="index.php" class="active"><ion-icon name="grid-outline"></ion-icon> <?php echo $t['dashboard']; ?></a></li>
            <li><a href="settings.php"><ion-icon name="settings-outline"></ion-icon> <?php echo $t['settings']; ?></a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="header">
            <h1><?php echo $t['dashboard']; ?></h1>
            <button class="btn-add" onclick="<?php echo $is_visitor ? 'toggleAuthModal()' : 'openModal()'; ?>">
                <ion-icon name="add-outline"></ion-icon> <?php echo $t['add']; ?>
            </button>
        </header>

        <div class="dashboard-grid">
            <div class="card net-worth-card" style="position: relative; overflow: hidden;">
                <div style="position: relative; z-index: 2;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                        <div>
                            <h3><?php echo $t['net_worth']; ?></h3>
                            <h1 style="font-size: 2.5rem; margin-top: 0.5rem;"><?php echo $symbol . number_format($net_worth, 2); ?></h1>
                        </div>
                        <div class="chart-controls">
                            <button class="chart-btn" onclick="updateChart('day')"><?php echo $t['day']; ?></button>
                            <button class="chart-btn" onclick="updateChart('week')"><?php echo $t['week']; ?></button>
                            <button class="chart-btn active" onclick="updateChart('month')"><?php echo $t['month']; ?></button>
                        </div>
                    </div>
                </div>
                <!-- Chart Container -->
                <div style="position: relative; bottom: 0; left: 0; right: 0; height: 160px; width: 100%;">
                    <canvas id="netWorthChart"></canvas>
                </div>
            </div>

            <!-- Wishlist Card -->
            <div class="card wishlist-card" id="wishlistCard">
                <div class="card-header">
                     <h3 class="card-title"><?php echo $t['wishlist']; ?></h3>
                     <div style="display: flex; gap: 0.5rem; align-items: center;">
                         <button class="btn-manage" id="btnManageWishlist" onclick="toggleWishlistManage()" title="Manage Items" style="background: rgba(255, 255, 255, 0.05); color: #fff; border: none; padding: 6px; border-radius: 6px; cursor: pointer; display: flex; align-items: center;">
                             <ion-icon name="list-outline" id="manageIcon"></ion-icon>
                         </button>
                         <button class="btn-view-all" aria-label="Add Wishlist Item" style="border: none; background: rgba(255, 255, 255, 0.1); color: white;" onclick="<?php echo $is_visitor ? 'toggleAuthModal()' : 'openWishlistModal()'; ?>">
                            <ion-icon name="add"></ion-icon>
                         </button>
                     </div>
                </div>
                <form action="api.php" method="POST" id="batchDeleteForm">
                    <input type="hidden" name="action" value="batch_delete_wishlist">
                    <div class="wishlist-container">
                        <?php if(empty($wishlist_items)): ?>
                            <p style="color: var(--text-secondary); font-size: 0.9rem; text-align: center; margin-top: 2rem;">
                                No items yet / Niciun obiect
                            </p>
                        <?php else: ?>
                            <?php foreach($wishlist_items as $item): 
                                $price = (float)$item['price'];
                                $progress = 0;
                                if ($price > 0) {
                                    $progress = ($net_worth / $price) * 100;
                                }
                                if ($progress > 100) $progress = 100;
                                if ($progress < 0) $progress = 0; // if net worth is negative
                                
                                $remaining = $price - $net_worth;
                                if ($remaining < 0) $remaining = 0;
                            ?>
                            <div class="wishlist-item" id="wishItem-<?php echo $item['id']; ?>">
                                <div style="display: flex; align-items: flex-start; gap: 0.8rem;">
                                    <!-- Checkbox for batch delete -->
                                    <div class="wish-checkbox-wrapper" style="display: none; margin-top: 0.2rem;">
                                        <input type="checkbox" name="ids[]" value="<?php echo $item['id']; ?>" class="wish-cb" onchange="updateBatchBtn()">
                                    </div>
                                    
                                    <div style="flex: 1;">
                                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                            <span style="font-weight: 500; font-size: 0.95rem;"><?php echo htmlspecialchars($item['item_name']); ?></span>
                                            <div style="display: flex; align-items: center; gap: 0.5rem;" class="wish-item-actions">
                                                 <span style="font-weight: bold; font-size: 0.9rem; color: #a855f7;"><?php echo $symbol . number_format($price, 2); ?></span>
                                                 <button type="button" onclick='openWishlistModal("edit", <?php echo htmlspecialchars(json_encode($item), ENT_QUOTES, "UTF-8"); ?>)' style="background:none; border:none; color: #666; cursor: pointer;">
                                                     <ion-icon name="create-outline"></ion-icon>
                                                 </button>
                                                 <button type="button" onclick="confirmDelete(event, 'wishlist_item', <?php echo $item['id']; ?>)" style="background:none; border:none; color: #666; cursor: pointer;">
                                                    <ion-icon name="close-circle-outline"></ion-icon>
                                                 </button>
                                            </div>
                                        </div>
                                        <div class="progress-bar-container">
                                            <div class="progress-fill" style="width: <?php echo $progress; ?>%;"></div>
                                        </div>
                                        <div style="display: flex; justify-content: space-between; margin-top: 0.3rem;">
                                            <span style="font-size: 0.75rem; color: var(--text-secondary);"><?php echo number_format($progress, 1); ?>%</span>
                                            <span style="font-size: 0.75rem; color: var(--text-secondary);">
                                                <?php if($remaining > 0): ?>
                                                    -<?php echo $symbol . number_format($remaining, 2); ?> <?php echo $t['wish_remaining']; ?>
                                                <?php else: ?>
                                                    Done!
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Batch Delete Bar (Hidden by default) -->
                    <div id="batchDeleteBar" style="display: none; padding: 1rem; background: rgba(220, 38, 38, 0.1); border-top: 1px solid rgba(220, 38, 38, 0.2); border-radius: 0 0 20px 20px; text-align: center;">
                        <button type="button" class="btn-submit" id="btnBatchDelete" style="background: var(--accent-red); margin: 0; width: 100%;" disabled onclick="confirmBatchDelete()">
                            Delete Selected (0)
                        </button>
                    </div>
                </form>
            </div>

        </div>

        <!-- New Row: Recurring Payments & News -->
        <div class="dashboard-grid" style="margin-top: 1.5rem;">
            <!-- Recurring Payments Card -->
            <div class="card recurring-card">
                <div class="card-header">
                    <h3 class="card-title">Recurring Payments / Rate</h3>
                    <button class="btn-view-all" style="border: none; background: rgba(255, 255, 255, 0.1); color: white;" onclick="<?php echo $is_visitor ? 'toggleAuthModal()' : 'openRecurringModal()'; ?>">
                        <ion-icon name="add"></ion-icon>
                    </button>
                </div>
                <div class="recurring-list">
                    <?php if(empty($recurring_payments)): ?>
                        <p style="color: var(--text-secondary); font-size: 0.9rem; text-align: center; margin-top: 1rem;">No recurring payments / Nicio rată</p>
                    <?php else: ?>
                        <?php foreach($recurring_payments as $rp): ?>
                        <div class="recurring-item" style="display: flex; justify-content: space-between; align-items: center; padding: 0.8rem 0; border-bottom: 1px solid rgba(255,255,255,0.05);">
                            <div>
                                <p style="font-weight: 500; font-size: 0.95rem;"><?php echo htmlspecialchars($rp['title']); ?></p>
                                <p style="font-size: 0.75rem; color: var(--text-secondary);">Due: <?php echo date('d M', strtotime($rp['due_date'])); ?> (<?php echo $rp['frequency']; ?>)</p>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.8rem;">
                                <span style="font-weight: bold; color: var(--accent-red);"><?php echo $symbol . number_format($rp['amount'], 2); ?></span>
                                <form action="api.php" method="POST" style="display:inline;" onsubmit="return confirmDelete(event, 'recurring', <?php echo $rp['id']; ?>)">
                                    <input type="hidden" name="action" value="delete_recurring">
                                    <input type="hidden" name="id" value="<?php echo $rp['id']; ?>">
                                    <button type="submit" style="background:none; border:none; color: #666; cursor: pointer;">
                                        <ion-icon name="trash-outline"></ion-icon>
                                    </button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="bottom-grid">
            <!-- Redesigned News / Assets Card -->
            <div class="card assets-card">
                <div class="card-header">
                    <h3 class="card-title"><?php echo $t['news']; ?></h3>
                </div>
                <div style="flex: 1; display: flex; flex-direction: column; justify-content: center;">
                    <div style="margin-bottom: 2rem;">
                         <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 0.8rem;">Exchange Rates (Live)</p>
                         <div class="exchange-rate" style="margin-bottom: 1rem;">
                             <img src="https://flagcdn.com/w40/eu.png" style="border-radius: 4px; width: 24px;">
                             EUR / RON 
                             <span style="color: var(--accent-green);"><?php echo number_format($eur_ron, 4); ?></span>
                         </div>
                         <div class="exchange-rate">
                             <img src="https://flagcdn.com/w40/us.png" style="border-radius: 4px; width: 24px;">
                             USD / RON 
                             <span style="color: var(--accent-green);"><?php echo number_format($usd_ron, 4); ?></span>
                         </div>
                    </div>
                    <div>
                        <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 0.5rem;">Latest News</p>
                        <p style="font-size: 0.95rem; line-height: 1.4;">Global markets react to new inflation data. Tech stocks rally.</p>
                    </div>
                </div>
            </div>

            <!-- Redesigned Transactions Card with Futuristic Navigator -->
            <div class="card transactions-card">
                <div class="card-header">
                    <h3 class="card-title"><?php echo $t['transactions']; ?></h3>
                    
                    <div class="view-toggle">
                        <button class="view-btn active" id="listViewBtn" onclick="switchView('list')">
                            <ion-icon name="list-outline"></ion-icon> List
                        </button>
                        <button class="view-btn" id="calViewBtn" onclick="switchView('calendar')">
                            <ion-icon name="calendar-outline"></ion-icon> Cal
                        </button>
                    </div>

                    <!-- Futuristic Date Navigator -->
                    <div class="date-navigator" id="dateNavigator">
                        <button class="date-nav-btn" onclick="changeDate(-1)">
                            <ion-icon name="chevron-back-outline"></ion-icon>
                        </button>
                        <span id="dateDisplay" class="date-display">Today</span>
                        <button class="date-nav-btn" onclick="changeDate(1)">
                            <ion-icon name="chevron-forward-outline"></ion-icon>
                        </button>
                        <!-- Hidden input to store value for filtered logic -->
                        <input type="hidden" id="transactionDate" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>
                
                <div class="transactions-list" id="transactionList">
                    <!-- Javascript will populate this -->
                </div>

                <div class="calendar-view" id="calendarView">
                    <div class="calendar-month-nav" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; padding: 0 0.5rem;">
                         <button class="date-nav-btn" onclick="changeMonth(-1)"><ion-icon name="chevron-back-outline"></ion-icon></button>
                         <span id="calMonthDisplay" style="font-weight: 600; font-size: 0.95rem; color: #fff;"></span>
                         <button class="date-nav-btn" onclick="changeMonth(1)"><ion-icon name="chevron-forward-outline"></ion-icon></button>
                    </div>
                    <div class="calendar-header">
                        <span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span>
                    </div>
                    <div class="calendar-grid" id="calendarGrid">
                        <!-- JS populated -->
                    </div>
                </div>

            </div>
        </div>
    </main>

    <div id="addModal" class="modal">
        <div class="modal-content">
            <button class="close-btn" onclick="closeModal()" aria-label="Close">
                <ion-icon name="close-outline"></ion-icon>
            </button>
            <h2><?php echo $t['add_trans']; ?></h2>
            <form action="api.php" method="POST">
                <input type="hidden" name="action" value="add_transaction">
                
                <div class="form-group" style="margin-top: 1.5rem;">
                    <label for="transDesc"><?php echo $t['desc']; ?></label>
                    <input type="text" id="transDesc" name="title" required>
                </div>

                <div class="form-group">
                    <label for="transAmt"><?php echo $t['amt']; ?></label>
                    <input type="number" step="0.01" id="transAmt" name="amount" required placeholder="0.00">
                </div>

                <div class="form-group">
                    <label for="transDate"><?php echo $t['date']; ?></label>
                    <input type="date" id="transDate" name="date" required value="<?php echo date('Y-m-d'); ?>">
                </div>

                <div class="form-group">
                    <label for="transType"><?php echo $t['type']; ?></label>
                    <select id="transType" name="type">
                        <option value="expense">Expense / Cheltuială</option>
                        <option value="income">Income / Venit</option>
                    </select>
                </div>

                <button type="submit" class="btn-submit"><?php echo $t['save']; ?></button>
            </form>
        </div>
    </div>

    <!-- Wishlist Modal (Add/Edit) -->
    <div id="wishlistModal" class="modal">
        <div class="modal-content">
            <button class="close-btn" onclick="closeWishlistModal()" aria-label="Close">
                <ion-icon name="close-outline"></ion-icon>
            </button>
            <h2 id="wishlistModalTitle"><?php echo $t['wish_add']; ?></h2>
            <form action="api.php" method="POST" id="wishlistForm">
                <input type="hidden" name="action" id="wishAction" value="add_wishlist_item">
                <input type="hidden" name="id" id="wishId">
                
                <div class="form-group" style="margin-top: 1.5rem;">
                    <label for="wishItemName"><?php echo $t['wish_item']; ?></label>
                    <input type="text" id="wishItemName" name="item_name" required>
                </div>

                <div class="form-group">
                    <label for="wishPrice"><?php echo $t['wish_price']; ?></label>
                    <input type="number" step="0.01" id="wishPrice" name="price" required placeholder="0.00">
                </div>

                <button type="submit" class="btn-submit"><?php echo $t['save']; ?></button>
            </form>
        </div>
    </div>

    <!-- Recurring Payment Modal -->
    <div id="recurringModal" class="modal">
        <div class="modal-content">
            <button class="close-btn" onclick="closeRecurringModal()" aria-label="Close">
                <ion-icon name="close-outline"></ion-icon>
            </button>
            <h2>New Recurring Payment / Plată Recurentă</h2>
            <form action="api.php" method="POST">
                <input type="hidden" name="action" value="add_recurring">
                
                <div class="form-group" style="margin-top: 1.5rem;">
                    <label>Title / Titlu</label>
                    <input type="text" name="title" required>
                </div>

                <div class="form-group">
                    <label>Amount / Sumă</label>
                    <input type="number" step="0.01" name="amount" required placeholder="0.00">
                </div>

                <div class="form-group">
                    <label>Next Due Date / Data Scadenței</label>
                    <input type="date" name="due_date" required value="<?php echo date('Y-m-d'); ?>">
                </div>

                <div class="form-group">
                    <label>Frequency / Frecvență</label>
                    <select name="frequency">
                        <option value="monthly">Monthly / Lunar</option>
                        <option value="weekly">Weekly / Săptămânal</option>
                        <option value="yearly">Yearly / Anual</option>
                    </select>
                </div>

                <button type="submit" class="btn-submit">Save Recurring Payment</button>
            </form>
        </div>
    </div>


    <?php if($is_visitor): ?>
                </div> <!-- End .demo-content -->
            </div> <!-- End .demo-browser-mockup -->
        </div> <!-- End #demo -->
    </div> <!-- End .landing-page -->
    <?php endif; ?>

    <!-- Custom Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content" style="max-width: 400px; text-align: center;">
            <button class="close-btn" onclick="closeDeleteModal()" aria-label="Close">
                <ion-icon name="close-outline"></ion-icon>
            </button>
            <ion-icon name="alert-circle-outline" style="font-size: 3rem; color: var(--accent-red); margin-bottom: 1rem;"></ion-icon>
            <h2>Are you sure?</h2>
            <p style="color: var(--text-secondary); margin: 1rem 0 2rem;">This action cannot be undone and the data will be permanently removed.</p>
            <div style="display: flex; gap: 1rem;">
                <button class="btn-pro" style="flex: 1; background: #333;" onclick="closeDeleteModal()">Cancel</button>
                <button id="confirmDeleteBtn" class="btn-submit" style="flex: 1; margin-top: 0; background: var(--accent-red);">Delete</button>
            </div>
        </div>
    </div>

    <!-- Scripts and Global Functions -->
    <script>
        function toggleAuthModal(mode = 'login') {
            const overlay = document.getElementById('authOverlay');
            overlay.classList.toggle('active');
            if (mode === 'register') {
                document.getElementById('loginForm').style.display = 'none';
                document.getElementById('registerForm').style.display = 'block';
                document.getElementById('authTitle').textContent = 'Create Account';
                document.getElementById('authSubtitle').textContent = 'Join Neters to manage your finances.';
            } else {
                document.getElementById('loginForm').style.display = 'block';
                document.getElementById('registerForm').style.display = 'none';
                document.getElementById('authTitle').textContent = 'Login';
                document.getElementById('authSubtitle').textContent = 'Welcome back! Please login to continue.';
            }
        }

        function toggleAuthMode() {
            const loginForm = document.getElementById('loginForm');
            const registerForm = document.getElementById('registerForm');
            const title = document.getElementById('authTitle');
            const subtitle = document.getElementById('authSubtitle');

            if (loginForm.style.display === 'none') {
                loginForm.style.display = 'block';
                registerForm.style.display = 'none';
                title.textContent = 'Login';
                subtitle.textContent = 'Welcome back! Please login to continue.';
            } else {
                loginForm.style.display = 'none';
                registerForm.style.display = 'block';
                title.textContent = 'Create Account';
                subtitle.textContent = 'Join Neters to manage your finances.';
            }
        }
    </script>



    <!-- Chat Floating Button -->
    <button class="chat-fab" onclick="<?php echo $is_visitor ? 'toggleAuthModal()' : 'toggleChat()'; ?>">
        <ion-icon name="chatbubble-ellipses-outline"></ion-icon>
    </button>

    <!-- Chat Window -->
    <div class="chat-window" id="chatWindow">
        <div class="chat-header">
            <h3><ion-icon name="sparkles-outline"></ion-icon> Banking Assistant</h3>
            <button class="close-chat" onclick="toggleChat()"><ion-icon name="close-outline"></ion-icon></button>
        </div>
        <div class="chat-messages" id="chatMessages">
            <div class="message ai">
                <div class="msg-content">Hello! I am your personal banking assistant. How can I help you manage your finances today?</div>
            </div>
            <!-- Dynamic Messages -->
        </div>
        <div class="chat-input-area">
            <input type="text" id="userInput" placeholder="Ask about finances..." aria-label="Type your message" onkeypress="handleEnter(event)">
            <button onclick="sendMessage()" aria-label="Send Message"><ion-icon name="send"></ion-icon></button>
        </div>
    </div>

    <!-- Script for Chat -->
    <script>
        const chatWindow = document.getElementById('chatWindow');
        const msgsArea = document.getElementById('chatMessages');
        const userInput = document.getElementById('userInput');
        // Store conversation history
        let conversation = [];

        function toggleChat() {
            chatWindow.classList.toggle('active');
            if (chatWindow.classList.contains('active')) {
                userInput.focus();
            }
        }

        function handleEnter(e) {
            if (e.key === 'Enter') sendMessage();
        }

        async function sendMessage() {
            const text = userInput.value.trim();
            if (!text) return;

            // Add User Message UI
            addMessage('user', text);
            userInput.value = '';
            
            // Add to history
            conversation.push({role: 'user', content: text});

            // Show Loading
            const loadingId = addLoading();

            try {
                const response = await fetch('chat.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ messages: conversation })
                });
                
                const data = await response.json();
                
                // Remove Loading
                document.getElementById(loadingId).remove();

                if (data.error) {
                    addMessage('ai', 'Error: ' + (data.error.message || data.error));
                } else {
                    const aiText = data.choices[0].message.content;
                    addMessage('ai', aiText);
                    conversation.push({role: 'assistant', content: aiText});
                }

            } catch (err) {
                document.getElementById(loadingId).remove();
                addMessage('ai', 'Connection error. Please try again.');
                console.error(err);
            }
        }

        function addMessage(role, text) {
            const div = document.createElement('div');
            div.className = `message ${role}`;
            
            let formattedText = text;
            if (role === 'ai') {
                // Simple Markdown-like parsing
                // Bold
                formattedText = formattedText.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
                // Numbered lists
                formattedText = formattedText.replace(/^\d+\.\s+(.*)$/gm, '<li>$1</li>');
                formattedText = formattedText.replace(/(<li>.*<\/li>)/s, '<ol>$1</ol>');
                // Bullet points
                formattedText = formattedText.replace(/^[-*]\s+(.*)$/gm, '<li>$1</li>');
                // Wrap consecutive <li> into <ul> if not already in <ol>
                formattedText = formattedText.replace(/(?<!<ol>)\n(<li>.*<\/li>)/s, '<ul>$1</ul>');
                // Line breaks
                formattedText = formattedText.replace(/\n/g, '<br>');
            }

            div.innerHTML = `<div class="msg-content">${formattedText}</div>`;
            msgsArea.appendChild(div);
            msgsArea.scrollTop = msgsArea.scrollHeight;
        }


        function addLoading() {
            const id = 'loading-' + Date.now();
            const div = document.createElement('div');
            div.id = id;
            div.className = 'message ai';
            div.innerHTML = `<div class="msg-content"><ion-icon name="ellipsis-horizontal" class="loading-dots"></ion-icon></div>`;
            msgsArea.appendChild(div);
            msgsArea.scrollTop = msgsArea.scrollHeight;
            return id;
        }
    </script>

    <script>
        const wishKeyModal = document.getElementById('wishlistModal');
        const recurModal = document.getElementById('recurringModal');
        const delModal = document.getElementById('deleteModal');
        let deleteFormToSubmit = null;
        let isBatchDelete = false;

        function toggleWishlistManage() {
            const card = document.getElementById('wishlistCard');
            const checkboxes = document.querySelectorAll('.wish-checkbox-wrapper');
            const actions = document.querySelectorAll('.wish-item-actions');
            const bar = document.getElementById('batchDeleteBar');
            const icon = document.getElementById('manageIcon');
            const btn = document.getElementById('btnManageWishlist');

            const isManaging = card.classList.toggle('manage-mode');
            
            checkboxes.forEach(cb => cb.style.display = isManaging ? 'block' : 'none');
            actions.forEach(act => act.style.display = isManaging ? 'none' : 'flex');
            bar.style.display = isManaging ? 'block' : 'none';
            
            icon.name = isManaging ? 'close-outline' : 'list-outline';
            btn.style.background = isManaging ? 'var(--accent-red)' : 'rgba(255, 255, 255, 0.05)';
            
            if (!isManaging) {
                // Clear selections
                document.querySelectorAll('.wish-cb').forEach(cb => cb.checked = false);
                updateBatchBtn();
            }
        }

        function updateBatchBtn() {
            const checked = document.querySelectorAll('.wish-cb:checked');
            const btn = document.getElementById('btnBatchDelete');
            btn.disabled = checked.length === 0;
            btn.textContent = `Delete Selected (${checked.length})`;
        }

        function confirmBatchDelete() {
            const checked = document.querySelectorAll('.wish-cb:checked');
            if (checked.length === 0) return;
            
            isBatchDelete = true;
            deleteFormToSubmit = document.getElementById('batchDeleteForm');
            
            const modal = document.getElementById('deleteModal');
            modal.querySelector('h2').textContent = 'Confirm Batch Delete';
            modal.querySelector('p').textContent = `Are you sure you want to permanently remove ${checked.length} items from your savings objectives?`;
            modal.classList.add('active');
        }

        function openWishlistModal(mode = 'add', data = null) {
            const title = document.getElementById('wishlistModalTitle');
            const action = document.getElementById('wishAction');
            const idInput = document.getElementById('wishId');
            const nameInput = document.getElementById('wishItemName');
            const priceInput = document.getElementById('wishPrice');

            if (mode === 'edit' && data) {
                title.textContent = 'Edit Savings Objective';
                action.value = 'update_wishlist_item';
                idInput.value = data.id;
                nameInput.value = data.item_name;
                priceInput.value = data.price;
            } else {
                title.textContent = '<?php echo $t['wish_add']; ?>';
                action.value = 'add_wishlist_item';
                idInput.value = '';
                nameInput.value = '';
                priceInput.value = '';
            }
            wishKeyModal.classList.add('active');
        }
        function closeWishlistModal() {
            wishKeyModal.classList.remove('active');
        }

        function openRecurringModal() {
            recurModal.classList.add('active');
        }
        function closeRecurringModal() {
            recurModal.classList.remove('active');
        }

        function confirmDelete(event, type, id) {
            event.preventDefault();
            isBatchDelete = false;
            deleteFormToSubmit = event.target;
            
            const modal = document.getElementById('deleteModal');
            modal.querySelector('h2').textContent = 'Are you sure?';
            modal.querySelector('p').textContent = 'This action cannot be undone and the data will be permanently removed.';
            
            delModal.classList.add('active');
            return false;
        }
        function closeDeleteModal() {
            delModal.classList.remove('active');
            deleteFormToSubmit = null;
        }
        document.getElementById('confirmDeleteBtn').onclick = function() {
            if (deleteFormToSubmit) deleteFormToSubmit.submit();
        };

        const transModal = document.getElementById('addModal');
        function openModal() {
            transModal.classList.add('active');
        }
        function closeModal() {
            transModal.classList.remove('active');
        }

        // Combined window onclick to close all modals
        window.onclick = function(event) {
            if (event.target == transModal) closeModal();
            if (event.target == wishKeyModal) closeWishlistModal();
            if (event.target == recurModal) closeRecurringModal();
            if (event.target == delModal) closeDeleteModal();
            if (event.target == document.getElementById('authOverlay')) toggleAuthModal();
        }
    </script>
    <script>

        // --- Chart Logic ---
        const ctx = document.getElementById('netWorthChart').getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 160);
        gradient.addColorStop(0, 'rgba(255, 255, 255, 0.4)');
        gradient.addColorStop(1, 'rgba(255, 255, 255, 0)');

        // Data from PHP
        const dataDay = {
            labels: <?php echo json_encode($day_labels); ?>,
            data: <?php echo json_encode($day_data); ?>
        };
        const dataWeek = {
            labels: <?php echo json_encode($week_labels); ?>,
            data: <?php echo json_encode($week_data); ?>
        };
        const dataMonth = {
            labels: <?php echo json_encode($month_labels); ?>,
            data: <?php echo json_encode($month_data); ?>
        };

        // Initialize with MONTH view
        let currentLabels = dataMonth.labels;
        let currentData = dataMonth.data;

        const chart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: currentLabels,
                datasets: [{
                    data: currentData,
                    borderColor: '#e2e8f0', // lighter grey/white
                    borderWidth: 2,
                    backgroundColor: gradient,
                    fill: true,
                    tension: 0.1, 
                    pointRadius: 0,
                    pointHoverRadius: 4,
                    pointBackgroundColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        backgroundColor: 'rgba(30, 30, 31, 0.9)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: '#333',
                        borderWidth: 1,
                        padding: 10,
                        callbacks: {
                            label: function(context) {
                                return ' <?php echo trim($symbol); ?> ' + context.parsed.y.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        display: false,
                    },
                    y: {
                        display: false,
                    }
                },
                interaction: {
                    mode: 'nearest',
                    axis: 'x',
                    intersect: false
                }
            }
        });

        function updateChart(period) {
            document.querySelectorAll('.chart-btn').forEach(btn => btn.classList.remove('active'));
            const buttons = document.querySelectorAll('.chart-btn');
            if(period === 'day') buttons[0].classList.add('active');
            if(period === 'week') buttons[1].classList.add('active');
            if(period === 'month') buttons[2].classList.add('active');

            if (period === 'day') {
                chart.data.labels = dataDay.labels;
                chart.data.datasets[0].data = dataDay.data;
            } else if (period === 'week') {
                chart.data.labels = dataWeek.labels;
                chart.data.datasets[0].data = dataWeek.data;
            } else if (period === 'month') {
                chart.data.labels = dataMonth.labels;
                chart.data.datasets[0].data = dataMonth.data;
            }
            chart.update();
        }

        // --- Daily Transactions Logic ---
        const allTransactions = <?php echo json_encode($all_transactions); ?>;
        const listContainer = document.getElementById('transactionList');
        const symbol = '<?php echo trim($symbol); ?>';
        const noTransText = '<?php echo $t['no_trans']; ?>';
        const noTransPastText = '<?php echo $t['no_trans_past']; ?>';
        
        // Date Navigator Logic
        let selectedDate = new Date(); // Defaults to today
        let viewDate = new Date(); // Date used for THE CALENDAR MONTH VIEW

        function formatDateDisplay(dateObj) {
            const today = new Date();
            // Reset hours to compare dates pure
            const d1 = new Date(dateObj.getFullYear(), dateObj.getMonth(), dateObj.getDate());
            const d2 = new Date(today.getFullYear(), today.getMonth(), today.getDate());

            if (d1.getTime() === d2.getTime()) {
                return 'Today';
            }
            
            // Format: 24 Jan 2026? Or shorter YYYY-MM-DD?
            // Let's use d M YYYY (e.g. 24 Jan 2026)
            const options = { day: 'numeric', month: 'short', year: 'numeric' };
            return dateObj.toLocaleDateString('<?php echo $lang_code == 'ro' ? 'ro-RO' : 'en-US'; ?>', options);
        }

        function formatISODate(dateObj) {
            // Returns YYYY-MM-DD manually to avoid timezone shifts of toISOString
            const year = dateObj.getFullYear();
            const month = String(dateObj.getMonth() + 1).padStart(2, '0');
            const day = String(dateObj.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        }

        function updateDateUI() {
            document.getElementById('dateDisplay').textContent = formatDateDisplay(selectedDate);
            const isoDate = formatISODate(selectedDate);
            document.getElementById('transactionDate').value = isoDate;
            renderTransactions(isoDate);
        }

        function changeDate(offset) {
            selectedDate.setDate(selectedDate.getDate() + offset);
            updateDateUI();
        }

        function renderTransactions(dateStr) {
            listContainer.innerHTML = '';
            
            // Filter
            // Note: dateStr is YYYY-MM-DD
            const dailyTrans = allTransactions.filter(t => t.transaction_date === dateStr);
            // Sort by ID desc
            dailyTrans.sort((a, b) => b.id - a.id);

            if (dailyTrans.length === 0) {
                // Determine which message to show
                const today = new Date();
                const todayStr = formatISODate(today);
                
                const msg = (dateStr === todayStr) ? noTransText : noTransPastText;
                
                listContainer.innerHTML = `<div class="empty-day-state">${msg}</div>`;
                return;
            }

            dailyTrans.forEach(row => {
                const isIncome = row.type === 'income';
                const sign = isIncome ? '+' : '-';
                const iconName = isIncome ? 'arrow-up' : 'arrow-down';
                const iconClass = isIncome ? 't-icon-income' : 't-icon-expense';
                const amtClass = isIncome ? 'amount-income' : 'amount-expense';
                const formattedAmt = parseFloat(row.amount).toFixed(2);
                
                // Format time HH:mm
                const dateObj = new Date(row.created_at || row.transaction_date); 
                const hours = dateObj.getHours().toString().padStart(2, '0');
                const minutes = dateObj.getMinutes().toString().padStart(2, '0');
                const timeStr = `${hours}:${minutes}`;

                const html = `
                    <div class="transaction-item">
                        <div class="transaction-icon ${iconClass}">
                            <ion-icon name="${iconName}"></ion-icon>
                        </div>
                        <div class="transaction-info">
                            <p class="transaction-amount ${amtClass}">
                                ${sign}${symbol}${formattedAmt}
                            </p>
                            <p class="transaction-meta">${row.title}</p>
                        </div>
                        <div class="transaction-date">
                           ${timeStr}
                        </div>
                        <div style="margin-left: 1rem;">
                            <form action="api.php" method="POST" onsubmit="return confirmDelete(event, 'transaction', ${row.id})">
                                <input type="hidden" name="action" value="delete_transaction">
                                <input type="hidden" name="id" value="${row.id}">
                                <button type="submit" style="background: transparent; border: none; color: #666; cursor: pointer;">
                                    <ion-icon name="trash-outline"></ion-icon>
                                </button>
                            </form>
                        </div>
                    </div>
                `;
                listContainer.innerHTML += html;
            });
        }

        function switchView(view) {
            const list = document.getElementById('transactionList');
            const cal = document.getElementById('calendarView');
            const nav = document.getElementById('dateNavigator');
            const lBtn = document.getElementById('listViewBtn');
            const cBtn = document.getElementById('calViewBtn');
            const card = document.querySelector('.transactions-card');

            if (view === 'calendar') {
                list.style.display = 'none';
                cal.classList.add('active');
                nav.style.visibility = 'hidden';
                lBtn.classList.remove('active');
                cBtn.classList.add('active');
                card.classList.add('calendar-mode');
                renderCalendar();
            } else {
                list.style.display = 'block';
                cal.classList.remove('active');
                nav.style.visibility = 'visible';
                lBtn.classList.add('active');
                cBtn.classList.remove('active');
                card.classList.remove('calendar-mode');
            }
        }

        function renderCalendar() {
            const grid = document.getElementById('calendarGrid');
            const monthDisplay = document.getElementById('calMonthDisplay');
            grid.innerHTML = '';
            
            const now = new Date(viewDate);
            const year = now.getFullYear();
            const month = now.getMonth();
            
            // Update Header (e.g. "January 2026")
            const options = { month: 'long', year: 'numeric' };
            monthDisplay.textContent = now.toLocaleDateString('<?php echo $lang_code == 'ro' ? 'ro-RO' : 'en-US'; ?>', options);

            const firstDay = new Date(year, month, 1).getDay(); // 0(Sun)-6(Sat)
            const daysInMonth = new Date(year, month + 1, 0).getDate();
            
            // Adjust for Monday start (0=Mon, 6=Sun)
            let startOffset = firstDay === 0 ? 6 : firstDay - 1;
            
            for (let i = 0; i < startOffset; i++) {
                grid.innerHTML += '<div></div>';
            }
            
            for (let i = 1; i <= daysInMonth; i++) {
                const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(i).padStart(2, '0')}`;
                const hasTrans = allTransactions.some(t => t.transaction_date === dateStr);
                const isSelected = formatISODate(selectedDate) === dateStr;
                const isToday = formatISODate(new Date()) === dateStr;
                
                const dayDiv = document.createElement('div');
                dayDiv.className = `calendar-day ${hasTrans ? 'has-trans' : ''} ${isSelected ? 'selected' : ''} ${isToday ? 'today' : ''}`;
                dayDiv.textContent = i;
                dayDiv.onclick = () => {
                    selectedDate = new Date(year, month, i);
                    updateDateUI();
                    switchView('list');
                };
                
                grid.appendChild(dayDiv);
            }
        }

        function changeMonth(offset) {
            viewDate.setMonth(viewDate.getMonth() + offset);
            renderCalendar();
        }

        // Initial render
        updateDateUI(); // Renders today's transactions

    </script>
</body>
</html>
