<?php
session_start();
include '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

// Check if user is admin
$stmt = $pdo->prepare("SELECT username, role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if ($user['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

// Get system statistics
$total_bodies = $pdo->query("SELECT COUNT(*) FROM deceased")->fetchColumn();
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$pending_releases = $pdo->query("SELECT COUNT(*) FROM deceased WHERE status = 'pending'")->fetchColumn();
$autopsies_this_month = $pdo->query("SELECT COUNT(*) FROM autopsy_records WHERE MONTH(autopsy_date) = MONTH(CURRENT_DATE())")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel | Morgue Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">

</head>
<body>
    <div class="dashboard">
    <?php include '../includes/sidebar.php'; ?>


        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Admin Panel</h1>
                <div class="user-profile">
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user['username']); ?>&background=random" alt="User">
                    <div>
                        <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                        <small><?php echo htmlspecialchars(ucfirst($user['role'])); ?></small>
                    </div>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-card-header">
                        <span class="stat-card-title">Total Bodies</span>
                        <div class="stat-card-icon primary">
                            <i class="fas fa-database"></i>
                        </div>
                    </div>
                    <div class="stat-card-value"><?php echo $total_bodies; ?></div>
                    <div class="stat-card-desc">In system</div>
                </div>

                <div class="stat-card">
                    <div class="stat-card-header">
                        <span class="stat-card-title">Total Users</span>
                        <div class="stat-card-icon warning">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <div class="stat-card-value"><?php echo $total_users; ?></div>
                    <div class="stat-card-desc">System users</div>
                </div>

                <div class="stat-card">
                    <div class="stat-card-header">
                        <span class="stat-card-title">Pending Releases</span>
                        <div class="stat-card-icon danger">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                    <div class="stat-card-value"><?php echo $pending_releases; ?></div>
                    <div class="stat-card-desc">Awaiting collection</div>
                </div>

                <div class="stat-card">
                    <div class="stat-card-header">
                        <span class="stat-card-title">Autopsies</span>
                        <div class="stat-card-icon success">
                            <i class="fas fa-procedures"></i>
                        </div>
                    </div>
                    <div class="stat-card-value"><?php echo $autopsies_this_month; ?></div>
                    <div class="stat-card-desc">This month</div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">System Actions</h3>
                </div>
                <div class="card-body">
                    <div class="btn-group">
                        <a href="manage_users.php" class="btn btn-primary">
                            <i class="fas fa-users"></i> Manage Users
                        </a>
                        <a href="reports.php" class="btn btn-primary">
                            <i class="fas fa-chart-bar"></i> Generate Reports
                        </a>
                        <a href="settings.php" class="btn btn-outline-primary">
                            <i class="fas fa-cog"></i> System Settings
                        </a>
                    </div>
                </div>
            </div>

            <div class="footer">
                <p>Morgue Management System &copy; <?php echo date('Y'); ?> | Version 2.0</p>
            </div>
        </div>
    </div>
</body>
</html>