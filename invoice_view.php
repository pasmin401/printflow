<?php
require_once 'includes/auth.php';
requireLogin();

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

if (!$id) { header('Location: invoice.php'); exit; }

$stmt = $db->prepare("
    SELECT i.*, 
           o.order_number, o.description, o.quantity, o.unit_price, o.total_price, o.notes AS order_notes, o.due_date AS order_due,
           c.name AS customer_name, c.email AS customer_email, c.phone AS customer_phone, c.address AS customer_address
    FROM invoices i
    JOIN orders o ON i.order_id = o.id
    JOIN customers c ON o.customer_id = c.id
    WHERE i.id = ?
");
$stmt->execute([$id]);
$inv = $stmt->fetch();

if (!$inv) { header('Location: invoice.php'); exit; }

// Company info — edit these to match your shop
$company = [
    'name'    => 'PrintFlow',
    'tagline' => 'Professional Printing Services',
    'address' => 'Jl. Assirot No.6, RT.2/RW.1, Sukabumi Selatan, Kebon Jeruk, Jakarta 11560',
    'phone'   => 'Phone : +62 21 5367 0000,',
    'email'   => 'email : csmprinting@yahoo.co.id',
    'website' => 'www.csmprinting.com',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Invoice <?= e($inv['invoice_number']) ?> — PrintFlow</title>
<style>
/* ── Base ── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Segoe UI', Arial, sans-serif; background: #f3f4f6; color: #111; font-size: 14px; }

/* ── Screen toolbar ── */
.toolbar {
    position: fixed; top: 0; left: 0; right: 0; z-index: 100;
    background: #fff; border-bottom: 1px solid #e5e7eb;
    padding: 12px 32px; display: flex; align-items: center; gap: 12px;
    box-shadow: 0 1px 4px rgba(0,0,0,.08);
}
.toolbar a, .toolbar button {
    padding: 8px 18px; border-radius: 8px; font-size: 13px; font-weight: 600;
    cursor: pointer; border: none; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;
}
.btn-back   { background: #f3f4f6; color: #374151; }
.btn-print  { background: #7c3aed; color: #fff; }
.btn-back:hover  { background: #e5e7eb; }
.btn-print:hover { background: #6d28d9; }
.toolbar-title { margin-left: auto; font-size: 13px; color: #6b7280; }

/* ── Page wrapper ── */
.page-wrap { padding: 100px 32px 48px; max-width: 860px; margin: 0 auto; }

/* ── Invoice card ── */
.invoice-card {
    background: #fff; border-radius: 16px;
    box-shadow: 0 4px 24px rgba(0,0,0,.08);
    overflow: hidden;
}

/* ── Header band ── */
.inv-header {
    background: linear-gradient(135deg, #7c3aed 0%, #4f46e5 100%);
    color: #fff; padding: 36px 40px;
    display: flex; justify-content: space-between; align-items: flex-start;
}
.inv-company-name { font-size: 26px; font-weight: 800; letter-spacing: -.5px; }
.inv-company-tagline { font-size: 12px; opacity: .8; margin-top: 2px; }
.inv-company-info { font-size: 12px; opacity: .85; margin-top: 12px; line-height: 1.7; }
.inv-number-block { text-align: right; }
.inv-label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; opacity: .7; }
.inv-number { font-size: 22px; font-weight: 800; margin-top: 2px; }
.inv-date-row { font-size: 12px; opacity: .85; margin-top: 6px; line-height: 1.7; }
.inv-status-badge {
    display: inline-block; margin-top: 10px;
    padding: 4px 14px; border-radius: 999px; font-size: 12px; font-weight: 700;
    background: rgba(255,255,255,.2); border: 1px solid rgba(255,255,255,.4);
}
.inv-status-badge.paid { background: #dcfce7; color: #166534; border-color: #bbf7d0; }
.inv-status-badge.unpaid { background: #fef9c3; color: #854d0e; border-color: #fde68a; }
.inv-status-badge.cancelled { background: #fee2e2; color: #991b1b; border-color: #fca5a5; }

/* ── Body ── */
.inv-body { padding: 36px 40px; }

/* ── Bill to / from grid ── */
.bill-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 32px; }
.bill-block h4 { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #9ca3af; margin-bottom: 8px; }
.bill-block .name { font-size: 16px; font-weight: 700; color: #111; margin-bottom: 4px; }
.bill-block .detail { font-size: 13px; color: #6b7280; line-height: 1.6; }

/* ── Items table ── */
.inv-table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
.inv-table thead tr { background: #f9fafb; }
.inv-table th {
    padding: 10px 14px; text-align: left; font-size: 11px;
    text-transform: uppercase; letter-spacing: .5px; color: #6b7280;
    border-bottom: 2px solid #e5e7eb;
}
.inv-table th:last-child, .inv-table td:last-child { text-align: right; }
.inv-table td { padding: 14px; font-size: 13px; border-bottom: 1px solid #f3f4f6; color: #374151; }
.inv-table tbody tr:last-child td { border-bottom: none; }
.item-name { font-weight: 600; color: #111; }
.item-order { font-size: 12px; color: #9ca3af; margin-top: 2px; }

/* ── Totals ── */
.totals-wrap { display: flex; justify-content: flex-end; margin-bottom: 32px; }
.totals-table { width: 300px; }
.totals-row { display: flex; justify-content: space-between; padding: 7px 0; font-size: 13px; color: #374151; border-bottom: 1px solid #f3f4f6; }
.totals-row.grand { font-size: 16px; font-weight: 800; color: #111; border-bottom: none; border-top: 2px solid #7c3aed; padding-top: 12px; margin-top: 4px; }
.totals-row.grand span:last-child { color: #7c3aed; }

/* ── Footer notes ── */
.inv-footer { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
.inv-footer-block { background: #f9fafb; border-radius: 10px; padding: 16px 18px; }
.inv-footer-block h4 { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #9ca3af; margin-bottom: 8px; }
.inv-footer-block p { font-size: 13px; color: #374151; line-height: 1.6; }

/* ── Bottom strip ── */
.inv-strip {
    background: #f9fafb; border-top: 1px solid #e5e7eb;
    padding: 16px 40px; text-align: center;
    font-size: 12px; color: #9ca3af;
}

/* ── PRINT ── */
@media print {
    .toolbar { display: none !important; }
    body { background: #fff !important; }
    .page-wrap { padding: 0 !important; max-width: 100% !important; }
    .invoice-card { box-shadow: none !important; border-radius: 0 !important; }
    .inv-header { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .inv-status-badge { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .inv-footer-block { background: #f9fafb !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    a { color: inherit !important; text-decoration: none !important; }
    @page { margin: 1cm; }
}
</style>
</head>
<body>

<!-- Toolbar (screen only) -->
<div class="toolbar">
    <a href="invoice.php" class="btn-back">← Back to Invoices</a>
    <button onclick="window.print()" class="btn-print">🖨️ Print / Save PDF</button>
    <span class="toolbar-title"><?= e($inv['invoice_number']) ?> &nbsp;·&nbsp; <?= e($inv['customer_name']) ?></span>
</div>

<div class="page-wrap">
<div class="invoice-card">

    <!-- Header -->
    <div class="inv-header">
        <div>
            <div class="inv-company-name">🖨️ <?= e($company['name']) ?></div>
            <div class="inv-company-tagline"><?= e($company['tagline']) ?></div>
            <div class="inv-company-info">
                <?= e($company['address']) ?><br>
                <?= e($company['phone']) ?> &nbsp;·&nbsp; <?= e($company['email']) ?><br>
                <?= e($company['website']) ?>
            </div>
        </div>
        <div class="inv-number-block">
            <div class="inv-label">Invoice</div>
            <div class="inv-number"><?= e($inv['invoice_number']) ?></div>
            <div class="inv-date-row">
                <strong>Date:</strong> <?= date('d M Y', strtotime($inv['created_at'])) ?><br>
                <?php if ($inv['due_date']): ?>
                <strong>Due:</strong> <?= date('d M Y', strtotime($inv['due_date'])) ?>
                <?php endif; ?>
            </div>
            <div>
                <span class="inv-status-badge <?= $inv['status'] ?>"><?= ucfirst($inv['status']) ?></span>
            </div>
        </div>
    </div>

    <!-- Body -->
    <div class="inv-body">

        <!-- Bill To / Order Info -->
        <div class="bill-grid">
            <div class="bill-block">
                <h4>Bill To</h4>
                <div class="name"><?= e($inv['customer_name']) ?></div>
                <div class="detail">
                    <?php if ($inv['customer_email']): ?><?= e($inv['customer_email']) ?><br><?php endif; ?>
                    <?php if ($inv['customer_phone']): ?><?= e($inv['customer_phone']) ?><br><?php endif; ?>
                    <?php if ($inv['customer_address']): ?><?= nl2br(e($inv['customer_address'])) ?><?php endif; ?>
                </div>
            </div>
            <div class="bill-block">
                <h4>Order Reference</h4>
                <div class="name"><?= e($inv['order_number']) ?></div>
                <div class="detail">
                    Issued: <?= date('d M Y', strtotime($inv['created_at'])) ?><br>
                    <?php if ($inv['due_date']): ?>Due: <?= date('d M Y', strtotime($inv['due_date'])) ?><br><?php endif; ?>
                    Status: <strong><?= ucfirst($inv['status']) ?></strong>
                </div>
            </div>
        </div>

        <!-- Items Table -->
        <table class="inv-table">
            <thead>
                <tr>
                    <th style="width:50%">Description</th>
                    <th style="text-align:right">Qty</th>
                    <th style="text-align:right">Unit Price</th>
                    <th style="text-align:right">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div class="item-name"><?= e($inv['description']) ?></div>
                        <div class="item-order">Order #<?= e($inv['order_number']) ?></div>
                    </td>
                    <td style="text-align:right"><?= $inv['quantity'] ?></td>
                    <td style="text-align:right">IDR <?= number_format($inv['unit_price'], 0, ',', '.') ?></td>
                    <td style="text-align:right">IDR <?= number_format($inv['subtotal'], 0, ',', '.') ?></td>
                </tr>
            </tbody>
        </table>

        <!-- Totals -->
        <div class="totals-wrap">
            <div class="totals-table">
                <div class="totals-row">
                    <span>Subtotal</span>
                    <span>IDR <?= number_format($inv['subtotal'], 0, ',', '.') ?></span>
                </div>
                <div class="totals-row">
                    <span>PPN (<?= $inv['ppn_percent'] ?>%)</span>
                    <span>IDR <?= number_format($inv['ppn_amount'], 0, ',', '.') ?></span>
                </div>
                <div class="totals-row grand">
                    <span>Grand Total</span>
                    <span>IDR <?= number_format($inv['grand_total'], 0, ',', '.') ?></span>
                </div>
            </div>
        </div>

        <!-- Footer Notes -->
        <div class="inv-footer">
            <?php if ($inv['payment_terms']): ?>
            <div class="inv-footer-block">
                <h4>💳 Payment Terms</h4>
                <p><?= nl2br(e($inv['payment_terms'])) ?></p>
            </div>
            <?php endif; ?>
            <div class="inv-footer-block">
                <h4>📝 Notes</h4>
                <p><?= nl2br(e($inv['notes'] ?: 'Thank you for your business!')) ?></p>
            </div>
        </div>

    </div><!-- /inv-body -->

    <!-- Bottom strip -->
    <div class="inv-strip">
        <?= e($company['name']) ?> &nbsp;·&nbsp; <?= e($company['email']) ?> &nbsp;·&nbsp; <?= e($company['phone']) ?>
        &nbsp;·&nbsp; This invoice was generated by PrintFlow
    </div>

</div><!-- /invoice-card -->
</div><!-- /page-wrap -->

</body>
</html>
