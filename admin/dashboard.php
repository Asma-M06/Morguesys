<?php
session_start();
include '../includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

// Get user data and system statistics
$stmt = $pdo->prepare("SELECT username, email, role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Get recent records
$recent_bodies = $pdo->query("SELECT id, name, arrival_date, status FROM deceased ORDER BY arrival_date DESC LIMIT 5")->fetchAll();
$pending_releases = $pdo->query("SELECT COUNT(*) FROM deceased WHERE release_date IS NULL")->fetchColumn();
$total_cases = $pdo->query("SELECT COUNT(*) FROM deceased")->fetchColumn();
$today_arrivals = $pdo->query("SELECT COUNT(*) FROM deceased WHERE DATE(arrival_date) = CURDATE()")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Morgue Management System - Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
        <link rel="stylesheet" href="../assets/css/dashboard.css">

   
</head>
<body>
    <div class="dashboard">
    <?php include '../includes/sidebar.php'; ?>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Dashboard</h1>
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
                        <span class="stat-card-title">Total Cases</span>
                        <div class="stat-card-icon primary">
                            <i class="fas fa-database"></i>
                        </div>
                    </div>
                    <div class="stat-card-value"><?php echo $total_cases; ?></div>
                    <div class="stat-card-desc">Bodies in system</div>
                </div>

                <div class="stat-card">
                    <div class="stat-card-header">
                        <span class="stat-card-title">Pending Releases</span>
                        <div class="stat-card-icon warning">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                    <div class="stat-card-value"><?php echo $pending_releases; ?></div>
                    <div class="stat-card-desc">Awaiting collection</div>
                </div>

                <div class="stat-card">
                    <div class="stat-card-header">
                        <span class="stat-card-title">Today's Arrivals</span>
                        <div class="stat-card-icon success">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                    </div>
                    <div class="stat-card-value"><?php echo $today_arrivals; ?></div>
                    <div class="stat-card-desc">New admissions</div>
                </div>

                <div class="stat-card">
                    <div class="stat-card-header">
                        <span class="stat-card-title">Autopsies</span>
                        <div class="stat-card-icon danger">
                            <i class="fas fa-procedures"></i>
                        </div>
                    </div>
                    <div class="stat-card-value">
                        <?php 
                        $autopsies = $pdo->query("SELECT COUNT(*) FROM autopsy_records")->fetchColumn();
                        echo $autopsies;
                        ?>
                    </div>
                    <div class="stat-card-desc">Performed this month</div>
                </div>
            </div>

            <!-- Quick Actions -->
            <?php if ($user['role'] === 'admin' || $user['role'] === 'doctor' || $user['role'] === 'staff'): ?>

            <div class="quick-actions">
                <a href="add_deceased.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add New Deceased
                </a>
                <a href="view_all.php" class="btn btn-outline-primary">
                    <i class="fas fa-list"></i> View All Records
                </a>
                <a href="releases.php" class="btn btn-outline-primary">
                    <i class="fas fa-archive"></i> Manage Releases
                </a>
                <a href="autopsies.php" class="btn btn-outline-primary">
                    <i class="fas fa-procedures"></i> Autopsy Records
                </a>
            </div>
            <?php endif; ?>

            <!-- Recent Admissions -->
            <?php if ($user['role'] === 'admin' || $user['role'] === 'doctor' || $user['role'] === 'staff'): ?>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Recent Admissions</h3>
                    <a href="view_all.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Arrival Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recent_bodies as $body): ?>
                            <tr>
                                <td><?php echo $body['id']; ?></td>
                                <td><?php echo htmlspecialchars($body['name']); ?></td>
                                <td><?php echo date('M j, Y h:i A', strtotime($body['arrival_date'])); ?></td>
                                <td>
                                    <?php 
                                    $badge_class = '';
                                    switch($body['status']) {
                                        case 'admitted': $badge_class = 'badge-primary'; break;
                                        case 'released': $badge_class = 'badge-success'; break;
                                        case 'autopsied': $badge_class = 'badge-warning'; break;
                                        case 'pending': $badge_class = 'badge-danger'; break;
                                    }
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>"><?php echo ucfirst($body['status']); ?></span>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <a href="view.php?id=<?php echo $body['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <a href="edit.php?id=<?php echo $body['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <div class="footer">
                <p>Morgue Management System &copy; <?php echo date('Y'); ?> | Version 2.0</p>
            </div>
        </div>
    </div>
</body>
</html>