<?php
require_once __DIR__ . '/db.php';

session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    return [
        'id'    => $_SESSION['user_id'],
        'name'  => $_SESSION['user_name'],
        'email' => $_SESSION['user_email'],
    ];
}

function login($email, $password) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']    = $user['id'];
        $_SESSION['user_name']  = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        return true;
    }
    return false;
}

// Register new user
function register($name, $email, $password) {
    $db = getDB();
    // Cek apakah email sudah terdaftar
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        return false; // Email already exists
    }
    // Hash password
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO users (name, email, password, created_at) VALUES (?, ?, ?, NOW())");
    return $stmt->execute([$name, $email, $hashed]);
}

function logout() {
    session_destroy();
    header('Location: login.php');
    exit;
}

function generateOrderNumber() {
    $db = getDB();
    $stmt = $db->query("SELECT order_number FROM orders ORDER BY id DESC LIMIT 1");
    $last = $stmt->fetchColumn();
    if ($last && preg_match('/SPK(\d+)/', $last, $m)) {
        $next = intval($m[1]) + 1;
    } else {
        $next = 1;
    }
    return 'SPK' . str_pad($next, 4, '0', STR_PAD_LEFT);
}

function statusLabel($status) {
    $map = [
        'pending'   => 'Pending',
        'plating'   => 'Plating',
        'printing'  => 'Printing',
        'finishing' => 'Finishing',
        'packing'   => 'Packing',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];
    return isset($map[$status]) ? $map[$status] : ucfirst($status);
}

function statusColor($status) {
    $map = [
        'pending'   => '#f59e0b',
        'plating'   => '#8b5cf6',
        'printing'  => '#3b82f6',
        'finishing' => '#06b6d4',
        'packing'   => '#10b981',
        'completed' => '#22c55e',
        'cancelled' => '#ef4444',
    ];
    return isset($map[$status]) ? $map[$status] : '#6b7280';
}

function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
