<?php
require_once 'includes/auth.php';
requireLogin();
require_once 'includes/nav.php';

$db   = getDB();
$msg  = '';
$msgType = 'success';

// Create invoice from order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_invoice'])) {
    $orderId    = (int)$_POST['order_id'];
    $noTax      = isset($_POST['no_tax']) && $_POST['no_tax'] === '1';
    $ppn        = $noTax ? 0 : (int)$_POST['ppn']; // PPN percentage (e.g. 11)
    $notes      = trim($_POST['notes']);
    $paymentTerms = trim($_POST['payment_terms']);
    $dueDate    = $_POST['due_date'] ?: null;

    // Check if invoice already exists for this order
    $check = $db->prepare("SELECT id FROM invoices WHERE order_id=?");
    $check->execute([$orderId]);
    if ($check->fetchColumn()) {
        $msg = "An invoice already exists for this order.";
        $msgType = 'error';
    } else {
        $order = $db->prepare("SELECT * FROM orders WHERE id=?");
        $order->execute([$orderId]);
        $o = $order->fetch();
        if ($o) {
            $subtotal   = $o['total_price'];
            $ppnAmount  = $subtotal * $ppn / 100;
            $grandTotal = $subtotal + $ppnAmount;
            $invoiceNum = 'INV-' . date('Ymd') . '-' . str_pad($orderId, 4, '0', STR_PAD_LEFT);

            $stmt = $db->prepare("INSERT INTO invoices (invoice_number, order_id, subtotal, ppn_percent, ppn_amount, grand_total, notes, payment_terms, due_date, status) VALUES (?,?,?,?,?,?,?,?,?,'unpaid')");
            $stmt->execute([$invoiceNum, $orderId, $subtotal, $ppn, $ppnAmount, $grandTotal, $notes, $paymentTerms, $dueDate]);
            $msg = "Invoice $invoiceNum created successfully!";
        }
    }
}

// Update invoice status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_invoice_status'])) {
    $invId  = (int)$_POST['invoice_id'];
    $status = $_POST['status'];
    $allowed = ['unpaid', 'paid', 'cancelled'];
    if (in_array($status, $allowed, true)) {
        $db->prepare("UPDATE invoices SET status=? WHERE id=?")->execute([$status, $invId]);
        $msg = "Invoice status updated.";
    }
}

// Delete invoice
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_invoice'])) {
    $invId = (int)$_POST['invoice_id'];
    $db->prepare("DELETE FROM invoices WHERE id=?")->execute([$invId]);
    $msg = "Invoice deleted.";
}

// Fetch invoices
$search = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$where = "WHERE 1=1";
$params = [];
if ($statusFilter) { $where .= " AND i.status=?"; $params[] = $statusFilter; }
if ($search) {
    $where .= " AND (i.invoice_number LIKE ? OR o.order_number LIKE ? OR c.name LIKE ?)";
    $s = "%$search%"; $params = array_merge($params, [$s,$s,$s]);
}

$invoices = $db->prepare("SELECT i.*, o.order_number, o.description, c.name AS customer_name, c.email AS customer_email
    FROM invoices i
    JOIN orders o ON i.order_id = o.id
    JOIN customers c ON o.customer_id = c.id
    $where ORDER BY i.id DESC");
$invoices->execute($params);
$invoices = $invoices->fetchAll();

// Orders without invoices (for creating new invoice)
$availableOrders = $db->query("SELECT o.id, o.order_number, o.description, o.total_price, c.name AS customer_name
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    WHERE o.id NOT IN (SELECT order_id FROM invoices)
    AND o.status != 'cancelled'
    ORDER BY o.id DESC")->fetchAll();

// Summary stats
$totalInvoices  = $db->query("SELECT COUNT(*) FROM invoices")->fetchColumn();
$totalPaid      = $db->query("SELECT COUNT(*) FROM invoices WHERE status='paid'")->fetchColumn();
$totalUnpaid    = $db->query("SELECT COUNT(*) FROM invoices WHERE status='unpaid'")->fetchColumn();
$revenueCollected = $db->query("SELECT COALESCE(SUM(grand_total),0) FROM invoices WHERE status='paid'")->fetchColumn();
$revenueOutstanding = $db->query("SELECT COALESCE(SUM(grand_total),0) FROM invoices WHERE status='unpaid'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Invoices — PrintFlow</title>
<link rel="stylesheet" href="assets/css/app.css">
<style>
@media print {
    nav, form, .btn, button, .action-btn, .modal-overlay { display: none !important; }
    body { background: #fff !important; color: #000 !important; font-size: 11pt; }
    .page-content { padding: 0 !important; max-width: 100% !important; }
    .panel { border: 1px solid #ddd !important; box-shadow: none !important; }
    table { width: 100% !important; border-collapse: collapse !important; }
    th, td { border: 1px solid #ccc !important; padding: 6px 8px !important; font-size: 10pt; }
    th { background: #f5f5f5 !important; }
    .status-badge { border: 1px solid #999 !important; background: #eee !important; color: #000 !important; }
    a { color: #000 !important; text-decoration: none !important; }
    .stats-grid { display: grid !important; grid-template-columns: repeat(4,1fr) !important; gap: 8px !important; }
    .stat-card { border: 1px solid #ddd !important; background: #fff !important; box-shadow: none !important; }
    .page-header::after { content: "Printed: " attr(data-print-date); display: block; font-size: 9pt; color: #666; margin-top: 4px; }
}
.inv-badge-paid    { background:#dcfce7;color:#166534;padding:3px 10px;border-radius:999px;font-size:12px;font-weight:600; }
.inv-badge-unpaid  { background:#fef9c3;color:#854d0e;padding:3px 10px;border-radius:999px;font-size:12px;font-weight:600; }
.inv-badge-cancelled { background:#fee2e2;color:#991b1b;padding:3px 10px;border-radius:999px;font-size:12px;font-weight:600; }
</style>
</head>
<body>
<?php renderNav('invoices'); ?>

<div class="page-content">
    <?php if ($msg): ?>
    <div class="alert alert-<?= $msgType === 'error' ? 'danger' : 'success' ?>">
        <?= $msgType === 'error' ? '❌' : '✅' ?> <?= e($msg) ?>
    </div>
    <?php endif; ?>

    <!-- Header -->
    <div class="page-header" id="pageHeader">
        <div class="page-header-title">
            <h1>🧾 Invoices</h1>
            <p><?= $totalInvoices ?> total invoices</p>
        </div>
        <div style="display:flex;gap:8px;align-items:center;">
            <button onclick="window.print()" class="btn btn-secondary" style="display:flex;align-items:center;gap:6px;">
                🖨️ Print
            </button>
            <?php if (!empty($availableOrders)): ?>
            <button class="btn btn-primary" onclick="document.getElementById('newInvoiceModal').classList.remove('hidden')">
                ➕ New Invoice
            </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Stats -->
    <div class="stats-grid" style="margin-bottom:20px;">
        <div class="stat-card blue">
            <div>
                <div class="stat-card-label">Total Invoices</div>
                <div class="stat-card-value"><?= $totalInvoices ?></div>
            </div>
            <div class="stat-card-icon">🧾</div>
        </div>
        <div class="stat-card orange">
            <div>
                <div class="stat-card-label">Unpaid</div>
                <div class="stat-card-value"><?= $totalUnpaid ?></div>
                <div class="stat-card-sub">IDR <?= number_format($revenueOutstanding, 0, ',', '.') ?></div>
            </div>
            <div class="stat-card-icon">⏳</div>
        </div>
        <div class="stat-card green">
            <div>
                <div class="stat-card-label">Paid</div>
                <div class="stat-card-value"><?= $totalPaid ?></div>
                <div class="stat-card-sub">IDR <?= number_format($revenueCollected, 0, ',', '.') ?></div>
            </div>
            <div class="stat-card-icon">✅</div>
        </div>
        <div class="stat-card purple">
            <div>
                <div class="stat-card-label">Outstanding</div>
                <div class="stat-card-value" style="font-size:16px;">IDR <?= number_format($revenueOutstanding, 0, ',', '.') ?></div>
            </div>
            <div class="stat-card-icon">📈</div>
        </div>
    </div>

    <!-- Filters -->
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;">
        <input type="text" name="q" class="form-control" placeholder="Search invoice, order, customer..." value="<?= e($search) ?>" style="max-width:280px;">
        <select name="status" class="form-control" style="width:auto;">
            <option value="">All Statuses</option>
            <option value="unpaid"    <?= $statusFilter==='unpaid'    ?'selected':'' ?>>Unpaid</option>
            <option value="paid"      <?= $statusFilter==='paid'      ?'selected':'' ?>>Paid</option>
            <option value="cancelled" <?= $statusFilter==='cancelled' ?'selected':'' ?>>Cancelled</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <?php if ($search || $statusFilter): ?>
        <a href="invoice.php" class="btn btn-ghost btn-sm">Clear</a>
        <?php endif; ?>
    </form>

    <!-- Table -->
    <div class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Subtotal</th>
                        <th>PPN</th>
                        <th>Total</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($invoices)): ?>
                    <tr><td colspan="9" style="text-align:center;padding:40px;color:var(--text-muted)">No invoices found</td></tr>
                <?php else: ?>
                <?php foreach ($invoices as $inv): ?>
                <tr>
                    <td><a href="invoice_view.php?id=<?= $inv['id'] ?>" style="color:var(--primary);font-weight:700"><?= e($inv['invoice_number']) ?></a></td>
                    <td><a href="orders.php?view=<?= $inv['order_id'] ?>" style="color:var(--primary)"><?= e($inv['order_number']) ?></a></td>
                    <td>
                        <div style="font-weight:600"><?= e($inv['customer_name']) ?></div>
                        <div style="font-size:12px;color:var(--text-muted)"><?= e($inv['customer_email']) ?></div>
                    </td>
                    <td>IDR <?= number_format($inv['subtotal'], 0, ',', '.') ?></td>
                    <td><?= $inv['ppn_percent'] == 0 ? '<span style="background:#dcfce7;color:#166534;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:600;">Tax Exempt</span>' : $inv['ppn_percent'].'%' ?></td>
                    <td style="font-weight:700">IDR <?= number_format($inv['grand_total'], 0, ',', '.') ?></td>
                    <td style="color:var(--text-muted);font-size:12.5px">
                        <?= $inv['due_date'] ? date('M j, Y', strtotime($inv['due_date'])) : '—' ?>
                    </td>
                    <td>
                        <span class="inv-badge-<?= $inv['status'] ?>"><?= ucfirst($inv['status']) ?></span>
                    </td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            <a href="invoice_view.php?id=<?= $inv['id'] ?>" class="action-btn">View</a>
                            <form method="POST" style="display:inline">
                                <input type="hidden" name="invoice_id" value="<?= $inv['id'] ?>">
                                <input type="hidden" name="update_invoice_status" value="1">
                                <select name="status" class="form-control" style="width:auto;padding:3px 6px;font-size:12px;" onchange="this.form.submit()">
                                    <option value="unpaid"    <?= $inv['status']==='unpaid'    ?'selected':'' ?>>Unpaid</option>
                                    <option value="paid"      <?= $inv['status']==='paid'      ?'selected':'' ?>>Paid</option>
                                    <option value="cancelled" <?= $inv['status']==='cancelled' ?'selected':'' ?>>Cancelled</option>
                                </select>
                            </form>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this invoice?')">
                                <input type="hidden" name="invoice_id" value="<?= $inv['id'] ?>">
                                <input type="hidden" name="delete_invoice" value="1">
                                <button type="submit" class="action-btn danger">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- New Invoice Modal -->
<div class="modal-overlay hidden" id="newInvoiceModal">
    <div class="modal">
        <div class="modal-header">
            <h2>🧾 New Invoice</h2>
            <button class="modal-close" onclick="document.getElementById('newInvoiceModal').classList.add('hidden')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="create_invoice" value="1">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Select Order *</label>
                    <select name="order_id" id="orderSelect" class="form-control" required onchange="updateOrderPreview(this)">
                        <option value="">— Select Order —</option>
                        <?php foreach ($availableOrders as $o): ?>
                        <option value="<?= $o['id'] ?>"
                            data-total="<?= $o['total_price'] ?>"
                            data-customer="<?= htmlspecialchars($o['customer_name']) ?>"
                            data-desc="<?= htmlspecialchars($o['description']) ?>">
                            <?= e($o['order_number']) ?> — <?= e($o['customer_name']) ?> (IDR <?= number_format($o['total_price'], 0, ',', '.') ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <!-- Order preview -->
                <div id="orderPreview" style="display:none;background:var(--bg);border-radius:8px;padding:12px;margin-bottom:12px;font-size:13px;">
                    <div><strong>Customer:</strong> <span id="prevCustomer"></span></div>
                    <div><strong>Description:</strong> <span id="prevDesc"></span></div>
                    <div><strong>Subtotal:</strong> IDR <span id="prevSubtotal"></span></div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Tax Options</label>
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:8px 10px;border:1px solid var(--border);border-radius:6px;background:var(--bg);">
                            <input type="checkbox" name="no_tax" id="noTaxCheck" value="1" onchange="toggleTax(this)" style="width:16px;height:16px;cursor:pointer;">
                            <span style="font-size:13px;font-weight:600;">🚫 No Tax (Tax Exempt)</span>
                        </label>
                    </div>
                    <div class="form-group" id="ppnGroup">
                        <label class="form-label">PPN (%)</label>
                        <select name="ppn" id="ppnSelect" class="form-control" onchange="calcTotal()">
                            <option value="0">0% (No PPN)</option>
                            <option value="11" selected>11%</option>
                            <option value="12">12%</option>
                        </select>
                    </div>
                    </div>
                <!-- Total preview -->
                <div id="totalPreview" style="display:none;background:#ede9fe;border-radius:8px;padding:12px;margin-bottom:12px;font-size:13px;">
                    <div style="display:flex;justify-content:space-between;"><span>Subtotal</span><span>IDR <span id="calcSubtotal">0</span></span></div>
                    <div id="ppnRow" style="display:flex;justify-content:space-between;"><span>PPN (<span id="calcPpnPct">11</span>%)</span><span>IDR <span id="calcPpn">0</span></span></div>
                    <div id="noTaxRow" style="display:none;color:#16a34a;font-weight:600;"><span>🚫 Tax Exempt (No PPN)</span></div>
                    <div style="display:flex;justify-content:space-between;font-weight:700;margin-top:6px;border-top:1px solid #c4b5fd;padding-top:6px;"><span>Grand Total</span><span>IDR <span id="calcTotal">0</span></span></div>
                </div>
                <div class="form-group">
                    <label class="form-label">Due Date</label>
                    <input type="date" name="due_date" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Payment Terms</label>
                    <input type="text" name="payment_terms" class="form-control" placeholder="e.g. Transfer to BCA 1234567890 a/n PrintFlow" value="Transfer to BCA 1234567890 a/n PrintFlow">
                </div>
                <div class="form-group">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Thank you for your business!">Thank you for your business!</textarea>
                </div>
                <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px;">
                    <button type="button" class="btn btn-ghost" onclick="document.getElementById('newInvoiceModal').classList.add('hidden')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Invoice →</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('pageHeader').setAttribute('data-print-date', new Date().toLocaleString());

function formatIDR(n) {
    return Math.round(n).toLocaleString('id-ID');
}

function updateOrderPreview(sel) {
    const opt = sel.options[sel.selectedIndex];
    if (!opt.value) { document.getElementById('orderPreview').style.display='none'; document.getElementById('totalPreview').style.display='none'; return; }
    document.getElementById('prevCustomer').textContent = opt.dataset.customer;
    document.getElementById('prevDesc').textContent = opt.dataset.desc;
    document.getElementById('prevSubtotal').textContent = formatIDR(opt.dataset.total);
    document.getElementById('orderPreview').style.display='block';
    calcTotal();
}

function toggleTax(cb) {
    const ppnGroup = document.getElementById('ppnGroup');
    const ppnSelect = document.getElementById('ppnSelect');
    if (cb.checked) {
        ppnGroup.style.opacity = '0.4';
        ppnGroup.style.pointerEvents = 'none';
        ppnSelect.value = '0';
    } else {
        ppnGroup.style.opacity = '1';
        ppnGroup.style.pointerEvents = '';
    }
    calcTotal();
}

function calcTotal() {
    const sel = document.getElementById('orderSelect');
    const opt = sel.options[sel.selectedIndex];
    if (!opt.value) return;
    const subtotal = parseFloat(opt.dataset.total) || 0;
    const noTax = document.getElementById('noTaxCheck').checked;
    const ppn = noTax ? 0 : (parseInt(document.getElementById('ppnSelect').value) || 0);
    const ppnAmt = subtotal * ppn / 100;
    const grand = subtotal + ppnAmt;
    document.getElementById('calcSubtotal').textContent = formatIDR(subtotal);
    document.getElementById('calcPpnPct').textContent = ppn;
    document.getElementById('calcPpn').textContent = formatIDR(ppnAmt);
    document.getElementById('calcTotal').textContent = formatIDR(grand);
    document.getElementById('totalPreview').style.display='block';
    // Toggle tax exempt display
    document.getElementById('ppnRow').style.display = noTax ? 'none' : 'flex';
    document.getElementById('noTaxRow').style.display = noTax ? 'block' : 'none';
}
</script>
</body>
</html>
