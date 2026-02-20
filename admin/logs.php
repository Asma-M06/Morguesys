<?php
session_start();
include '../includes/db.php';

// Authentication and authorization check
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

// Check if user is admin
$stmt = $pdo->prepare("SELECT username, role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if ($user['role'] !== 'admin' && $user['role'] !== 'auditor') {
    header('Location: index.php');
    exit;
}

// Get filter parameters
$action_filter = isset($_GET['action']) ? $_GET['action'] : '';
$user_filter = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build base query
$query = "SELECT l.*, u.username 
          FROM system_logs l
          LEFT JOIN users u ON l.user_id = u.id
          WHERE 1=1";
$params = [];

// Apply filters
if (!empty($action_filter)) {
    $query .= " AND l.action LIKE ?";
    $params[] = "%$action_filter%";
}

if ($user_filter > 0) {
    $query .= " AND l.user_id = ?";
    $params[] = $user_filter;
}

if (!empty($date_from)) {
    $query .= " AND l.created_at >= ?";
    $params[] = $date_from . ' 00:00:00';
}

if (!empty($date_to)) {
    $query .= " AND l.created_at <= ?";
    $params[] = $date_to . ' 23:59:59';
}

// Get logs data with sorting
$query .= " ORDER BY l.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Get distinct actions for filter dropdown
$actions = $pdo->query("SELECT DISTINCT action FROM system_logs ORDER BY action")->fetchAll();

// Get users for filter dropdown
$users = $pdo->query("SELECT id, username FROM users ORDER BY username")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Logs | Morgue Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard">
    <?php include '../includes/sidebar.php'; ?>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>System Activity Logs</h1>
                <div class="user-profile">
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user['username']); ?>&background=random" alt="User">
                    <div>
                        <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                        <small><?php echo htmlspecialchars(ucfirst($user['role'])); ?></small>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Audit Trail</h3>
                </div>
                <div class="card-body">
                    <!-- Filter Form -->
                    <form method="GET" class="filter-form">
                        <div class="form-group">
                            <label class="form-label">Action Type</label>
                            <select name="action" class="form-control">
                                <option value="">All Actions</option>
                                <?php foreach ($actions as $action): ?>
                                <option value="<?php echo htmlspecialchars($action['action']); ?>" 
                                    <?php echo $action_filter === $action['action'] ? 'selected' : '' ?>>
                                    <?php echo htmlspecialchars($action['action']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">User</label>
                            <select name="user_id" class="form-control">
                                <option value="0">All Users</option>
                                <?php foreach ($users as $u): ?>
                                <option value="<?php echo $u['id']; ?>" 
                                    <?php echo $user_filter === $u['id'] ? 'selected' : '' ?>>
                                    <?php echo htmlspecialchars($u['username']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Date From</label>
                            <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($date_from); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Date To</label>
                            <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($date_to); ?>">
                        </div>
                        
                        <div class="form-group" style="align-self: flex-end;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                            <a href="logs.php" class="btn btn-outline-primary">
                                <i class="fas fa-sync-alt"></i> Reset
                            </a>
                        </div>
                    </form>

                    <!-- Logs Table -->
                    <div class="table-responsive">
                        <table class="table table-striped" id="logsTable">
                            <thead>
                                <tr>
                                    <th>Timestamp</th>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Details</th>
                                    <th>IP Address</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td><?php echo date('M j, Y H:i:s', strtotime($log['created_at'])); ?></td>
                                    <td>
                                        <?php if ($log['user_id']): ?>
                                            <span class="badge badge-primary"><?php echo htmlspecialchars($log['username']); ?></span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">System</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $badge_class = 'badge-primary';
                                        if (strpos($log['action'], 'delete') !== false) $badge_class = 'badge-danger';
                                        elseif (strpos($log['action'], 'error') !== false) $badge_class = 'badge-warning';
                                        elseif (strpos($log['action'], 'login') !== false) $badge_class = 'badge-success';
                                        ?>
                                        <span class="badge <?php echo $badge_class; ?>">
                                            <?php echo htmlspecialchars($log['action']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($log['description']); ?></td>
                                    <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#logsTable').DataTable({
                responsive: true,
                paging: true,
                pageLength: 25,
                lengthMenu: [10, 25, 50, 100],
                order: [[0, 'desc']], // Sort by timestamp descending
                dom: '<"top"l>rt<"bottom"ip><"clear">', // Removed 'f' (search box) from dom
                searching: false, // Disable search functionality
                language: {
                    lengthMenu: "Show _MENU_ entries per page",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries",
                    infoEmpty: "Showing 0 to 0 of 0 entries",
                    infoFiltered: "", // Removed filtered text
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "Next",
                        previous: "Previous"
                    }
                }
            });
        });
    </script>
</body>
</html>