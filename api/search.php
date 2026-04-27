<?php
require_once '../includes/auth.php';
if (!isLoggedIn()) { echo '[]'; exit; }

header('Content-Type: application/json');
$q = trim($_GET['q'] ?? '');
if (strlen($q) < 2) { echo '[]'; exit; }

$db = getDB();
$s  = "%$q%";
$stmt = $db->prepare("SELECT o.id, o.order_number, o.status, o.machine, c.name AS customer_name FROM orders o JOIN customers c ON o.customer_id=c.id WHERE o.order_number LIKE ? OR c.name LIKE ? OR c.email LIKE ? OR o.machine LIKE ? LIMIT 10");
$stmt->execute([$s,$s,$s,$s]);
echo json_encode($stmt->fetchAll());
