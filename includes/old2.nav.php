<?php
function renderNav(string $activePage = ''): void {
    $user = getCurrentUser();
    $email = $user ? htmlspecialchars($user['email']) : '';
?>
<nav class="navbar">
    <a href="index.php" class="navbar-brand">
        <img src="assets/images/logo.svg" alt="CSM Printing" style="height:42px;width:auto;display:block;">
    </a>
    <div class="nav-links">
        <a href="index.php" class="nav-link <?= $activePage==='dashboard' ? 'active' : '' ?>">
            <span class="nav-icon">📊</span> Dashboard
        </a>
        <a href="orders.php" class="nav-link <?= $activePage==='orders' ? 'active' : '' ?>">
            <span class="nav-icon">📋</span> Orders
        </a>
        <a href="customers.php" class="nav-link <?= $activePage==='customers' ? 'active' : '' ?>">
            <span class="nav-icon">👥</span> Customers
        </a>
        <a href="invoice.php" class="nav-link <?= $activePage==='invoices' ? 'active' : '' ?>">
            <span class="nav-icon">🧾</span> Invoices
        </a>
        <a href="orders.php?action=new" class="nav-link <?= $activePage==='new' ? 'active' : '' ?>">
            <span class="nav-icon">➕</span> New Order
        </a>
        <a href="track.php" class="nav-link <?= $activePage==='track' ? 'active' : '' ?>">
            <span class="nav-icon">🔍</span> Track Order
        </a>
    </div>
    <div class="nav-right">
        <span class="user-menu">👤 <?= $email ?></span>
        <a href="logout.php" class="logout-link">Logout</a>
    </div>
</nav>
<?php
}
