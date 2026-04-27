<?php
require_once 'includes/auth.php';
requireLogin();
require_once 'includes/nav.php';

$db  = getDB();
$msg = '';

// Create
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['create_customer'])) {
    $name  = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $addr  = trim($_POST['address']);
    try {
        $db->prepare("INSERT INTO customers (name,email,phone,address) VALUES (?,?,?,?)")->execute([$name,$email,$phone,$addr]);
        $msg = "Customer '$name' added successfully!";
    } catch (\Exception $e) {
        $msg = "Error: email may already exist.";
    }
}

// Delete
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['delete_customer'])) {
    $cid = (int)$_POST['customer_id'];
    $db->prepare("DELETE FROM customers WHERE id=?")->execute([$cid]);
    $msg = "Customer deleted.";
}

// Edit
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['edit_customer'])) {
    $cid   = (int)$_POST['customer_id'];
    $name  = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $addr  = trim($_POST['address']);
    $db->prepare("UPDATE customers SET name=?,email=?,phone=?,address=? WHERE id=?")->execute([$name,$email,$phone,$addr,$cid]);
    $msg = "Customer updated.";
}

$search = trim($_GET['q'] ?? '');
$where  = $search ? "WHERE name LIKE ? OR email LIKE ?" : "";
$params = $search ? ["%$search%","%$search%"] : [];

$stmt = $db->prepare("SELECT c.*, (SELECT COUNT(*) FROM orders WHERE customer_id=c.id) AS order_count FROM customers c $where ORDER BY c.name");
$stmt->execute($params);
$customers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Customers — PrintFlow</title>
<link rel="stylesheet" href="assets/css/app.css">
<style>
@media print {
    nav, .modal-overlay, form[method="GET"],
    .btn, button, .action-btn { display: none !important; }

    body { background: #fff !important; color: #000 !important; font-size: 11pt; }
    .page-content { padding: 0 !important; max-width: 100% !important; }
    .panel { border: 1px solid #ddd !important; box-shadow: none !important; }

    table { width: 100% !important; border-collapse: collapse !important; }
    th, td { border: 1px solid #ccc !important; padding: 6px 8px !important; font-size: 10pt; }
    th { background: #f5f5f5 !important; }

    a { color: #000 !important; text-decoration: none !important; }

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
<?php renderNav('customers'); ?>

<div class="page-content">
    <?php if ($msg): ?>
    <div class="alert alert-success">✅ <?= e($msg) ?></div>
    <?php endif; ?>

    <div class="page-header">
        <div class="page-header-title">
            <h1>👥 Customers</h1>
            <p><?= count($customers) ?> customers</p>
        </div>
        <div style="display:flex;gap:8px;align-items:center;">
            <button onclick="window.print()" class="btn btn-secondary" style="display:flex;align-items:center;gap:6px;" title="Print Customers">
                🖨️ Print
            </button>
            <button class="btn btn-primary" onclick="document.getElementById('newCustomerModal').classList.remove('hidden')">
                ➕ Add Customer
            </button>
        </div>
    </div>

    <form method="GET" style="margin-bottom:20px;display:flex;gap:10px;">
        <input type="text" name="q" class="form-control" placeholder="Search by name or email..." value="<?= e($search) ?>" style="max-width:320px;">
        <button type="submit" class="btn btn-primary btn-sm">Search</button>
        <?php if ($search): ?><a href="customers.php" class="btn btn-ghost btn-sm">Clear</a><?php endif; ?>
    </form>

    <div class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Orders</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($customers)): ?>
                <tr><td colspan="8" style="text-align:center;padding:40px;color:var(--text-muted)">No customers found</td></tr>
                <?php else: ?>
                <?php foreach ($customers as $i => $c): ?>
                <tr>
                    <td style="color:var(--text-muted)"><?= $i+1 ?></td>
                    <td style="font-weight:600"><?= e($c['name']) ?></td>
                    <td style="color:var(--text-muted)"><?= e($c['email']) ?></td>
                    <td style="color:var(--text-muted)"><?= e($c['phone']) ?></td>
                    <td style="color:var(--text-muted);max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($c['address']) ?></td>
                    <td><a href="orders.php?q=<?= urlencode($c['name']) ?>" style="color:var(--primary);font-weight:700"><?= $c['order_count'] ?></a></td>
                    <td style="color:var(--text-muted);font-size:12.5px"><?= date('M j, Y', strtotime($c['created_at'])) ?></td>
                    <td>
                        <div style="display:flex;gap:6px;">
                            <button class="action-btn" onclick="editCustomer(<?= htmlspecialchars(json_encode($c)) ?>)">Edit</button>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this customer and all their orders?')">
                                <input type="hidden" name="customer_id" value="<?= $c['id'] ?>">
                                <input type="hidden" name="delete_customer" value="1">
                                <button class="action-btn danger">Delete</button>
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

<!-- New Customer Modal -->
<div class="modal-overlay hidden" id="newCustomerModal">
    <div class="modal">
        <div class="modal-header">
            <h2>➕ Add Customer</h2>
            <button class="modal-close" onclick="document.getElementById('newCustomerModal').classList.add('hidden')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="create_customer" value="1">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Name *</label><input type="text" name="name" class="form-control" required placeholder="Customer or company name"></div>
                <div class="form-group"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" placeholder="+62..."></div>
                <div class="form-group"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="document.getElementById('newCustomerModal').classList.add('hidden')">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Customer →</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Customer Modal -->
<div class="modal-overlay hidden" id="editCustomerModal">
    <div class="modal">
        <div class="modal-header">
            <h2>✏️ Edit Customer</h2>
            <button class="modal-close" onclick="document.getElementById('editCustomerModal').classList.add('hidden')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="edit_customer" value="1">
            <input type="hidden" name="customer_id" id="edit_customer_id">
            <div class="modal-body">
                <div class="form-group"><label class="form-label">Name *</label><input type="text" name="name" id="edit_name" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Email *</label><input type="email" name="email" id="edit_email" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Phone</label><input type="text" name="phone" id="edit_phone" class="form-control"></div>
                <div class="form-group"><label class="form-label">Address</label><textarea name="address" id="edit_address" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="document.getElementById('editCustomerModal').classList.add('hidden')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes →</button>
            </div>
        </form>
    </div>
</div>

<script>
document.querySelector('.page-header') && document.querySelector('.page-header').setAttribute('data-print-date', new Date().toLocaleString());

function editCustomer(c) {
    document.getElementById('edit_customer_id').value = c.id;
    document.getElementById('edit_name').value = c.name;
    document.getElementById('edit_email').value = c.email;
    document.getElementById('edit_phone').value = c.phone || '';
    document.getElementById('edit_address').value = c.address || '';
    document.getElementById('editCustomerModal').classList.remove('hidden');
}
</script>
</body>
</html>
