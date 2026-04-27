<?php
require_once 'includes/auth.php';
requireLogin();
require_once 'includes/nav.php';

$db     = getDB();
$q      = trim($_GET['q'] ?? '');
$order  = null;
$activity = [];

if ($q) {
    $stmt = $db->prepare("SELECT o.*, c.name AS customer_name, c.email AS customer_email FROM orders o JOIN customers c ON o.customer_id=c.id WHERE o.order_number=?");
    $stmt->execute([strtoupper($q)]);
    $order = $stmt->fetch();
    if ($order) {
        $sa = $db->prepare("SELECT * FROM order_activity WHERE order_id=? ORDER BY id ASC");
        $sa->execute([$order['id']]);
        $activity = $sa->fetchAll();
    }
}

$allStatuses = ['pending','plating','printing','finishing','packing','completed'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Track Order — PrintFlow</title>
<link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<?php renderNav('track'); ?>

<div class="page-content">
    <div class="page-header">
        <div class="page-header-title">
            <h1>🔍 Track Order</h1>
            <p>Enter an order number to see its current status</p>
        </div>
    </div>

    <div style="background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:24px;box-shadow:var(--shadow-sm)">
        <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
            <div style="flex:1;min-width:200px;">
                <label class="form-label">Order Number</label>
                <input type="text" name="q" class="form-control" placeholder="e.g. SPK0895"
                    value="<?= e($q) ?>" style="font-family:var(--mono);font-size:15px;letter-spacing:.04em" autofocus>
            </div>
            <button type="submit" class="btn btn-primary">Track →</button>
        </form>
    </div>

    <?php if ($q && !$order): ?>
    <div class="track-card" style="margin-top:20px;">
        <div style="padding:48px;text-align:center;color:var(--text-muted)">
            <div style="font-size:40px;margin-bottom:12px">🔎</div>
            <p>Order <strong><?= e($q) ?></strong> not found. Please check the order number.</p>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($order): ?>
    <div class="track-card">
        <div class="track-info">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:12px">
                <div>
                    <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--text-muted)">Order Number</div>
                    <div style="font-size:26px;font-weight:800;font-family:var(--mono);color:var(--primary)"><?= e($order['order_number']) ?></div>
                </div>
                <span class="status-badge badge-<?= $order['status'] ?>" style="font-size:14px;padding:8px 20px">
                    <?= statusLabel($order['status']) ?>
                </span>
            </div>

            <div class="track-info-grid">
                <div class="track-info-item">
                    <div class="label">Customer</div>
                    <div class="value"><?= e($order['customer_name']) ?></div>
                    <div style="font-size:12px;color:var(--text-muted)"><?= e($order['customer_email']) ?></div>
                </div>
                <div class="track-info-item">
                    <div class="label">Description</div>
                    <div class="value" style="font-size:13px"><?= e($order['description']) ?></div>
                </div>
                <div class="track-info-item">
                    <div class="label">Quantity / Price</div>
                    <div class="value"><?= $order['quantity'] ?> pcs</div>
                    <div style="font-size:12px;color:var(--text-muted)">$<?= number_format($order['total_price'],2) ?> total</div>
                </div>
                <div class="track-info-item">
                    <div class="label">Created</div>
                    <div class="value" style="font-size:13px"><?= date('M j, Y', strtotime($order['created_at'])) ?></div>
                </div>
                <div class="track-info-item">
                    <div class="label">Due Date</div>
                    <div class="value" style="font-size:13px"><?= $order['due_date'] ? date('M j, Y', strtotime($order['due_date'])) : '—' ?></div>
                </div>
            </div>

            <!-- Progress Bar -->
            <?php
            $statusIdx = array_search($order['status'], $allStatuses);
            $progress  = $statusIdx === false ? 0 : round(($statusIdx + 1) / count($allStatuses) * 100);
            ?>
            <div style="margin-top:20px">
                <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--text-muted);margin-bottom:6px">
                    <span>Progress</span><span><?= $progress ?>%</span>
                </div>
                <div style="height:10px;background:var(--border);border-radius:99px;overflow:hidden">
                    <div style="height:100%;width:<?= $progress ?>%;background:linear-gradient(90deg, var(--primary), var(--green));border-radius:99px;transition:width .5s"></div>
                </div>
                <div style="display:flex;justify-content:space-between;margin-top:8px">
                    <?php foreach ($allStatuses as $i => $st): ?>
                    <span style="font-size:11px;font-weight:<?= $i <= $statusIdx ? '700' : '400' ?>;color:<?= $i <= $statusIdx ? statusColor($st) : 'var(--text-light)' ?>"><?= statusLabel($st) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Timeline -->
        <div class="timeline">
            <h3>📍 Order History</h3>
            <ul class="timeline-list">
                <?php
                $doneStatuses = array_column($activity, 'status');
                foreach ($allStatuses as $st):
                    $isDone   = in_array($st, $doneStatuses);
                    $isActive = $st === $order['status'];
                    $actEntry = null;
                    foreach ($activity as $a) { if ($a['status']===$st) { $actEntry=$a; break; } }
                ?>
                <li class="timeline-item <?= $isDone ? 'done' : ($isActive ? 'active' : '') ?>">
                    <div class="timeline-label"><?= statusLabel($st) ?></div>
                    <div class="timeline-time">
                        <?php if ($actEntry): ?>
                            <?= $actEntry['note'] ? e($actEntry['note']) : date('M j, Y g:i A', strtotime($actEntry['created_at'])) ?>
                        <?php else: ?>
                            <span style="color:var(--text-light)">Not yet reached</span>
                        <?php endif; ?>
                    </div>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
