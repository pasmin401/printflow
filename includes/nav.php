<?php
function renderNav(string $activePage = ''): void {
    $user = getCurrentUser();
    $email = $user ? htmlspecialchars($user['email']) : '';
?>
<style>
/* Dropdown styles - tambahkan ke app.css atau di sini */
.nav-item-dropdown {
    position: relative;
}
.dropdown-menu {
    position: absolute;
    top: 100%;
    left: 0;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    box-shadow: var(--shadow-md);
    min-width: 180px;
    z-index: 1000;
    opacity: 0;
    visibility: hidden;
    transition: all 0.2s ease;
    margin-top: 4px;
}
.nav-item-dropdown:hover .dropdown-menu {
    opacity: 1;
    visibility: visible;
}
.dropdown-menu a {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 16px;
    color: var(--text-muted);
    font-size: 13px;
    font-weight: 500;
    white-space: nowrap;
    border-bottom: 1px solid var(--border);
    text-decoration: none;
}
.dropdown-menu a:last-child {
    border-bottom: none;
}
.dropdown-menu a:hover {
    background: var(--bg);
    color: var(--primary);
}
.dropdown-icon {
    font-size: 14px;
}
.nav-link.dropdown-toggle::after {
    content: '▼';
    font-size: 10px;
    margin-left: 6px;
    display: inline-block;
}
</style>

<nav class="navbar" style="display:flex;align-items:center;justify-content:space-between;">
    <a href="index.php" class="navbar-brand" style="flex-shrink:0;display:flex;align-items:center;gap:20px;text-decoration:none;">
        <img src="assets/images/logo.svg" alt="CSM Printing" style="height:40px;width:auto;display:block;">
        <h2 style="margin:0;">CSM Print Flow</h2>
    </a>
    <div class="nav-links" style="display:flex;gap:21px;align-items:center;justify-content:center;flex:1;margin:0 24px;">
        <a href="orders.php" class="nav-link <?= $activePage === 'orders' ? 'active' : '' ?>">
            <span class="nav-icon">📋</span> Orders
        </a>
        <a href="customers.php" class="nav-link <?= $activePage === 'customers' ? 'active' : '' ?>">
            <span class="nav-icon">👥</span> Customers
        </a>
        <a href="invoice.php" class="nav-link <?= $activePage === 'invoices' ? 'active' : '' ?>">
            <span class="nav-icon">🧾</span> Invoices
        </a>
        <a href="track.php" class="nav-link <?= $activePage === 'track' ? 'active' : '' ?>">
            <span class="nav-icon">🔍</span> Track Order
        </a>
        <a href="inputdata.php" class="nav-link <?= $activePage === 'input-data' ? 'active' : '' ?>">
            <span class="nav-icon">📝</span> Input Data
        </a>
        
        <!-- DROPDOWN LAPORAN -->
        <div class="nav-item-dropdown">
            <a href="#" class="nav-link dropdown-toggle <?= ($activePage === 'laporan' || $activePage === 'problem') ? 'active' : '' ?>">
                <span class="nav-icon">📋</span> Laporan
            </a>
            <div class="dropdown-menu">
                <a href="laporan.php" class="<?= $activePage === 'laporan' ? 'active' : '' ?>">
                    <span class="dropdown-icon">📄</span> Laporan Kerja
                </a>
                <a href="problem.php" class="<?= $activePage === 'problem' ? 'active' : '' ?>">
                    <span class="dropdown-icon">⚠️</span> Laporan Problem
                </a>
            </div>
        </div>
    </div>
    <div class="nav-right" style="flex-shrink:0;display:flex;align-items:center;gap:12px;">
        <span class="user-menu">👤 <?= $email ?></span>
        <a href="logout.php" class="logout-link">Logout</a>
    </div>
</nav>
<?php
}
?>