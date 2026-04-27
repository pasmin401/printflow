<?php
require_once 'includes/auth.php';
requireLogin();
require_once 'includes/nav.php';

$db = getDB();
$user = getCurrentUser();

// Stats
$totalOrders = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$todayOrders = $db->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()")->fetchColumn();
$pending     = $db->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
$inProgress  = $db->query("SELECT COUNT(*) FROM orders WHERE status IN ('plating','printing','finishing','packing')")->fetchColumn();
$completedMonth = $db->query("SELECT COUNT(*) FROM orders WHERE status='completed' AND MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())")->fetchColumn();

$completedRevenue = $db->query("SELECT COALESCE(SUM(total_price),0) FROM orders WHERE status='completed'")->fetchColumn();
$pendingRevenue   = $db->query("SELECT COALESCE(SUM(total_price),0) FROM orders WHERE status != 'completed' AND status != 'cancelled'")->fetchColumn();

// Pipeline
$statuses = ['pending','plating','printing','finishing','packing','completed'];
$pipeline = [];
foreach ($statuses as $st) {
    $stmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE status=?");
    $stmt->execute([$st]);
    $pipeline[$st] = $stmt->fetchColumn();
}

// Recent orders
$recentOrders = $db->query("SELECT o.*, c.name AS customer_name FROM orders o JOIN customers c ON o.customer_id=c.id ORDER BY o.id DESC LIMIT 8")->fetchAll();

// Activity
$activity = $db->query("SELECT * FROM order_activity ORDER BY id DESC LIMIT 10")->fetchAll();

$greeting = (int)date('H') < 12 ? 'Good morning' : ((int)date('H') < 17 ? 'Good afternoon' : 'Good evening');
$wave     = (int)date('H') < 12 ? '☀️' : ((int)date('H') < 17 ? '👋' : '🌙');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — CSM Printing</title>
<link rel="stylesheet" href="assets/css/app.css">
<style>
@media print {
    /* Hide non-essential elements */
    nav, .search-box, .btn, button, #searchResults { display: none !important; }

    /* Reset layout for print */
    body { background: #fff !important; color: #000 !important; font-size: 11pt; }
    .page-content { padding: 0 !important; margin: 0 !important; max-width: 100% !important; }

    /* Stats grid - 4 across */
    .stats-grid { display: grid !important; grid-template-columns: repeat(4,1fr) !important; gap: 8px !important; }
    .stat-card { border: 1px solid #ddd !important; background: #fff !important; box-shadow: none !important; break-inside: avoid; }
    .stat-card-value { color: #000 !important; }

    /* Revenue */
    .revenue-grid { display: grid !important; grid-template-columns: repeat(2,1fr) !important; gap: 8px !important; }
    .revenue-card { border: 1px solid #ddd !important; background: #fff !important; box-shadow: none !important; break-inside: avoid; }

    /* Pipeline */
    .pipeline-card { border: 1px solid #ddd !important; background: #fff !important; box-shadow: none !important; break-inside: avoid; }
    .pipeline-steps { flex-wrap: wrap !important; }

    /* Bottom grid side by side */
    .bottom-grid { display: grid !important; grid-template-columns: 1fr 1fr !important; gap: 12px !important; }
    .panel { border: 1px solid #ddd !important; box-shadow: none !important; break-inside: avoid; }
    .order-row, .activity-item { border-bottom: 1px solid #eee !important; }

    /* Links readable in print */
    a { color: #000 !important; text-decoration: none !important; }
    .status-badge { border: 1px solid #999 !important; background: #eee !important; color: #000 !important; }

    /* Print header with date */
    .page-header::after {
        content: "Printed: " attr(data-print-date);
        display: block;
        font-size: 9pt;
        color: #666;
        margin-top: 4px;
    }
}
</style>
</head>
<body>
<?php renderNav('dashboard'); ?>

<div class="page-content">
    <!-- Header -->
    <div class="page-header">
        <div class="page-header-title">
            <h1 id="greetingText"><?= $greeting ?>, <?= e($user['name']) ?> <?= $wave ?></h1>
            <p>Here's what's happening with your orders today</p>
        </div>
        <div style="display:flex;gap:8px;align-items:center;">
            <div id="liveClock" style="text-align:right;line-height:1.2;">
                <div id="clockTime" style="font-size:22px;font-weight:700;color:var(--text);letter-spacing:1px;"></div>
                <div id="clockDate" style="font-size:12px;color:var(--text-muted);"></div>
            </div>
            <button onclick="window.print()" class="btn btn-secondary" style="display:flex;align-items:center;gap:6px;" title="Print Dashboard">
                🖨️ Print
            </button>
            <a href="orders.php?action=new" class="btn btn-primary">
                ➕ New Order
            </a>
        </div>
    </div>

    <!-- Search -->
    <div class="search-box">
        <div class="search-input-wrap">
            <span>🔍</span>
            <input type="text" class="search-input" id="globalSearch"
                placeholder="Quick search: order number, customer name, or email..."
                autocomplete="off">
        </div>
        <p class="search-tip">Tip: Type at least 2 characters to search</p>
        <div id="searchResults" style="margin-top:8px;"></div>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card blue">
            <div>
                <div class="stat-card-label">Total Orders</div>
                <div class="stat-card-value"><?= $totalOrders ?></div>
                <?php if ($todayOrders > 0): ?>
                <div class="stat-card-sub">+<?= $todayOrders ?> today</div>
                <?php endif; ?>
            </div>
            <div class="stat-card-icon">📋</div>
        </div>
        <div class="stat-card orange">
            <div>
                <div class="stat-card-label">Pending</div>
                <div class="stat-card-value"><?= $pending ?></div>
                <div class="stat-card-sub">Awaiting start</div>
            </div>
            <div class="stat-card-icon">⏳</div>
        </div>
        <div class="stat-card purple">
            <div>
                <div class="stat-card-label">In Progress</div>
                <div class="stat-card-value"><?= $inProgress ?></div>
                <div class="stat-card-sub">Being processed</div>
            </div>
            <div class="stat-card-icon">⚙️</div>
        </div>
        <div class="stat-card green">
            <div>
                <div class="stat-card-label">Completed</div>
                <div class="stat-card-value"><?= $completedMonth ?></div>
                <div class="stat-card-sub">This month</div>
            </div>
            <div class="stat-card-icon">✅</div>
        </div>
    </div>

    <!-- Revenue -->
    <div class="revenue-grid">
        <div class="revenue-card">
            <div class="revenue-icon green-bg">💰</div>
            <div>
                <div class="revenue-label">Completed Revenue</div>
                <div class="revenue-value">IDR <?= number_format($completedRevenue, 0, ',', '.') ?></div>
            </div>
        </div>
        <div class="revenue-card">
            <div class="revenue-icon purple-bg">📈</div>
            <div>
                <div class="revenue-label">Pending Revenue</div>
                <div class="revenue-value">IDR <?= number_format($pendingRevenue, 0, ',', '.') ?></div>
            </div>
        </div>
    </div>

    <!-- Pipeline -->
    <div class="pipeline-card">
        <h2>🔀 Workflow Pipeline</h2>
        <div class="pipeline-steps">
            <?php
            $steps = [
                ['pending',   'Pending',   'step-orange'],
                ['plating',   'Plating',   'step-purple'],
                ['printing',  'Printing',  'step-blue'],
                ['finishing', 'Finishing', 'step-cyan'],
                ['packing',   'Packing',   'step-teal'],
                ['completed', 'Completed', 'step-green'],
            ];
            foreach ($steps as $i => [$key, $label, $cls]):
            ?>
            <?php if ($i > 0): ?><div class="pipeline-arrow">→</div><?php endif; ?>
            <a href="orders.php?status=<?= $key ?>" class="pipeline-step <?= $cls ?>" style="text-decoration:none;cursor:pointer;transition:transform .15s,box-shadow .15s;" onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 6px 18px rgba(0,0,0,0.15)'" onmouseout="this.style.transform='';this.style.boxShadow=''">
                <?= $pipeline[$key] ?>
                <div class="pipeline-step-label"><?= $label ?></div>
            </a>
            <?php endforeach; ?>
        </div>
        <p style="text-align:center;font-size:12px;color:var(--text-muted);margin-top:10px;">💡 Click any stage to view its orders</p>
    </div>

    <!-- Bottom Grid -->
    <div class="bottom-grid">
        <!-- Recent Orders -->
        <div class="panel">
            <div class="panel-header">
                <h2>📦 Recent Orders</h2>
                <a href="orders.php" class="panel-view-all">View All →</a>
            </div>
            <?php if (empty($recentOrders)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📭</div>
                <p>No orders yet</p>
            </div>
            <?php else: ?>
            <?php foreach ($recentOrders as $o): ?>
            <a href="orders.php?view=<?= $o['id'] ?>" class="order-row" style="display:flex;align-items:center;justify-content:space-between;">
                <div class="order-row-left">
                    <div class="order-icon <?= $o['status'] ?>">
                        <?php
                        $iconMap = ['completed'=>'✅','pending'=>'⏳','printing'=>'🖨️','plating'=>'🔷','finishing'=>'✨','packing'=>'📦'];
                        echo isset($iconMap[$o['status']]) ? $iconMap[$o['status']] : '📋';
                    ?>
                    </div>
                    <div>
                        <div class="order-number"><?= e($o['order_number']) ?></div>
                        <div class="order-customer"><?= e($o['customer_name']) ?></div>
                    </div>
                </div>
                <div style="text-align:right;">
                    <span class="status-badge badge-<?= $o['status'] ?>"><?= statusLabel($o['status']) ?></span>
                    <div class="order-date"><?= date('M j', strtotime($o['created_at'])) ?></div>
                </div>
            </a>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Activity -->
        <div class="panel">
            <div class="panel-header">
                <h2>⚡ Recent Activity</h2>
            </div>
            <?php if (empty($activity)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📭</div>
                <p>No activity yet</p>
            </div>
            <?php else: ?>
            <?php foreach ($activity as $act): ?>
            <div class="activity-item">
                <div class="activity-dot" style="background:<?= statusColor($act['status']) ?>20;color:<?= statusColor($act['status']) ?>">
                    <?php
                        $iconMap2 = ['completed'=>'✅','pending'=>'⏳','printing'=>'🖨️','plating'=>'🔷','finishing'=>'✨','packing'=>'📦'];
                        echo isset($iconMap2[$act['status']]) ? $iconMap2[$act['status']] : '📋';
                    ?>
                </div>
                <div>
                    <div>
                        <a href="orders.php?view=<?= $act['order_id'] ?>" class="activity-order"><?= e($act['order_number']) ?></a>
                        <span class="activity-status"> → <?= statusLabel($act['status']) ?></span>
                    </div>
                    <div class="activity-time">
                        <?= $act['note'] ?: date('M j g:i A', strtotime($act['created_at'])) ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
const userName = <?= json_encode(e($user['name'])) ?>;

function getGreeting(h) {
    if (h < 12) return ['Good morning', '☀️'];
    if (h < 17) return ['Good afternoon', '👋'];
    return ['Good evening', '🌙'];
}

function updateClock() {
    const now = new Date();
    const h = now.getHours();

    // Update clock display
    document.getElementById('clockTime').textContent = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    document.getElementById('clockDate').textContent = now.toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });

    // Sync greeting with current hour
    const [greet, wave] = getGreeting(h);
    document.getElementById('greetingText').textContent = greet + ', ' + userName + ' ' + wave;

    // Stamp print date
    document.querySelector('.page-header').setAttribute('data-print-date', now.toLocaleString());
}
updateClock();
setInterval(updateClock, 1000);

let debounce;
document.getElementById('globalSearch').addEventListener('input', function() {
    clearTimeout(debounce);
    const q = this.value.trim();
    if (q.length < 2) { document.getElementById('searchResults').innerHTML=''; return; }
    debounce = setTimeout(async () => {
        const res = await fetch('api/search.php?q=' + encodeURIComponent(q));
        const data = await res.json();
        const el = document.getElementById('searchResults');
        if (!data.length) { el.innerHTML='<p style="color:var(--text-muted);font-size:13px;">No results found.</p>'; return; }
        el.innerHTML = data.map(r => `
            <a href="orders.php?view=${r.id}" style="display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:8px;margin-bottom:4px;background:var(--bg);transition:.15s" onmouseover="this.style.background='#ede9fe'" onmouseout="this.style.background='var(--bg)'">
                <span style="font-weight:700;color:var(--primary)">${r.order_number}</span>
                <span style="color:var(--text-muted)">${r.customer_name}</span>
                <span class="status-badge badge-${r.status}" style="margin-left:auto">${r.status}</span>
            </a>
        `).join('');
    }, 300);
});
</script>
</body>
</html>
