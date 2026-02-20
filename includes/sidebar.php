<?php
$current_page = basename($_SERVER['PHP_SELF']);

?>
<style>
    .menu-item:hover,
    .menu-item.active {
        background-color: rgba(67, 97, 238, 0.1);
        color: var(--primary);
        border-left: 3px solid var(--primary);
    }
</style>
<!-- Sidebar -->
<div class="sidebar">
    <div class="sidebar-header">
        <h3>MorgueMS</h3>
    </div>
    <div class="sidebar-menu">
        <a href="dashboard.php" class="menu-item <?= ($current_page == 'dashboard.php') ? 'active' : '' ?>">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
        <?php if ($user['role'] === 'staff' || $user['role'] === 'admin'): ?>
            <a href="add_deceased.php" class="menu-item <?= ($current_page == 'add_deceased.php') ? 'active' : '' ?>">
                <i class="fas fa-plus-circle"></i>
                <span>Add Deceased</span>
            </a>
        <?php endif; ?>
        <?php if ($user['role'] === 'staff' || $user['role'] === 'admin' || $user['role'] === 'doctor'): ?>

            <a href="view_all.php" class="menu-item <?= ($current_page == 'view_all.php') ? 'active' : '' ?>">
                <i class="fas fa-list"></i>
                <span>View Records</span>
            </a>
            <a href="releases.php" class="menu-item <?= ($current_page == 'releases.php') ? 'active' : '' ?>">
                <i class="fas fa-archive"></i>
                <span>Releases</span>
            </a>
        <?php endif; ?>
        <?php if ($user['role'] === 'admin' || $user['role'] === 'doctor'): ?>

        <a href="autopsies.php" class="menu-item <?= ($current_page == 'autopsies.php') ? 'active' : '' ?>">
            <i class="fas fa-procedures"></i>
            <span>Autopsies</span>
        </a>
        <?php endif; ?>


        <?php if ($user['role'] === 'admin'): ?>
            <a href="admin.php" class="menu-item <?= ($current_page == 'admin.php') ? 'active' : '' ?>">
                <i class="fas fa-cog"></i>
                <span>Admin Panel</span>
            </a>
            <a href="manage_users.php" class="menu-item <?= ($current_page == 'manage_users.php') ? 'active' : '' ?>">
                <i class="fas fa-users"></i>
                <span>Manage Users</span>
            </a>
            <a href="manage_roles.php" class="menu-item <?= ($current_page == 'manage_roles.php') ? 'active' : '' ?>">
                <i class="fas fa-user-tag"></i>
                <span>Manage Roles</span>
            </a>
            <a href="reports.php" class="menu-item <?= ($current_page == 'reports.php') ? 'active' : '' ?>">
                <i class="fas fa-chart-bar"></i>
                <span>Reports</span>
            </a>
        <?php endif; ?>
        <?php if ($user['role'] === 'auditor' || $user['role'] === 'admin'): ?>
            <a href="logs.php" class="menu-item <?= ($current_page == 'logs.php') ? 'active' : '' ?>">
                <i class="fas fa-clipboard-list"></i>
                <span>System Logs</span>
            </a>
        <?php endif; ?>
        <a href="settings.php" class="menu-item <?= ($current_page == 'settings.php') ? 'active' : '' ?>">
            <i class="fas fa-user-cog"></i>
            <span>Settings</span>
        </a>
        <a href="logout.php" class="menu-item <?= ($current_page == 'logout.php') ? 'active' : '' ?>">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</div>