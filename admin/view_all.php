<?php
session_start();
include '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

// Get user data
$stmt = $pdo->prepare("SELECT username, email, role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Get all deceased records with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$search = isset($_GET['search']) ? $_GET['search'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';

// Initialize log details
$logDetails = "";

// Build main query
$query = "SELECT * FROM deceased WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (name LIKE ? OR next_of_kin LIKE ? OR storage_location LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
    $logDetails .= ", Search: \"$search\"";
}

if (!empty($status)) {
    $query .= " AND status = ?";
    $params[] = $status;
    $logDetails .= ", Status: \"$status\"";
}

$query .= " ORDER BY arrival_date DESC LIMIT ? OFFSET ?";
$params = array_merge($params, [$limit, $offset]);

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$deceased = $stmt->fetchAll();

// Get total count for pagination
$countQuery = "SELECT COUNT(*) FROM deceased WHERE 1=1";
$countParams = [];

if (!empty($search)) {
    $countQuery .= " AND (name LIKE ? OR next_of_kin LIKE ? OR storage_location LIKE ?)";
    $searchTerm = "%$search%";
    $countParams = array_merge($countParams, [$searchTerm, $searchTerm, $searchTerm]);
}

if (!empty($status)) {
    $countQuery .= " AND status = ?";
    $countParams[] = $status;
}

$countStmt = $pdo->prepare($countQuery);
$countStmt->execute($countParams);
$total = $countStmt->fetchColumn();
$pages = ceil($total / $limit);

// Log user action
$logMessage = "Viewed deceased records page (Page: $page$logDetails)";
logAction($pdo, $_SESSION['user_id'], 'Deceased View', $logMessage);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View All Records | Morgue Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">

    </head>
<body>
    <div class="dashboard">
    <?php include '../includes/sidebar.php'; ?>


        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>View All Records</h1>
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
                    <h3 class="card-title">Deceased Records</h3>
                    <a href="add_deceased.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add New
                    </a>
                </div>
                <div class="card-body">
                    <div class="search-filter">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="search" name="search" placeholder="Search records..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="filter-box">
                            <select id="status" name="status">
                                <option value="">All Statuses</option>
                                <option value="admitted" <?php echo $status === 'admitted' ? 'selected' : ''; ?>>Admitted</option>
                                <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="autopsied" <?php echo $status === 'autopsied' ? 'selected' : ''; ?>>Autopsied</option>
                                <option value="released" <?php echo $status === 'released' ? 'selected' : ''; ?>>Released</option>
                            </select>
                        </div>
                        <button type="button" class="btn btn-primary" id="apply-filters">
                            <i class="fas fa-filter"></i> Apply
                        </button>
                    </div>

                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Gender</th>
                                <th>Age</th>
                                <th>Date of Death</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($deceased)): ?>
                                <tr>
                                    <td colspan="7" style="text-align: center;">No records found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($deceased as $record): ?>
                                    <tr>
                                        <td><?php echo $record['id']; ?></td>
                                        <td><?php echo htmlspecialchars($record['name']); ?></td>
                                        <td><?php echo ucfirst($record['gender']); ?></td>
                                        <td><?php echo $record['age'] ? htmlspecialchars($record['age']) : 'N/A'; ?></td>
                                        <td><?php echo date('M j, Y', strtotime($record['date_of_death'])); ?></td>
                                        <td>
                                            <?php 
                                            $badge_class = '';
                                            switch($record['status']) {
                                                case 'admitted': $badge_class = 'badge-primary'; break;
                                                case 'released': $badge_class = 'badge-success'; break;
                                                case 'autopsied': $badge_class = 'badge-warning'; break;
                                                case 'pending': $badge_class = 'badge-danger'; break;
                                            }
                                            ?>
                                            <span class="badge <?php echo $badge_class; ?>"><?php echo ucfirst($record['status']); ?></span>
                                        </td>
                                        <td>
                                            <div class="btn-group">
                                                <a href="view.php?id=<?php echo $record['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i> View
                                                </a>
                                                <a href="edit.php?id=<?php echo $record['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <?php if ($pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>" class="page-link">Previous</a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $pages; $i++): ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>" class="page-link <?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                        <?php endfor; ?>

                        <?php if ($page < $pages): ?>
                            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>" class="page-link">Next</a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="footer">
                <p>Morgue Management System &copy; <?php echo date('Y'); ?> | Version 2.0</p>
            </div>
        </div>
    </div>

    <script>
        // Apply filters when search button is clicked
        document.getElementById('apply-filters').addEventListener('click', function() {
            const search = document.getElementById('search').value;
            const status = document.getElementById('status').value;
            window.location.href = `view_all.php?search=${encodeURIComponent(search)}&status=${encodeURIComponent(status)}`;
        });

        // Apply filters when Enter is pressed in search box
        document.getElementById('search').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                document.getElementById('apply-filters').click();
            }
        });
    </script>
</body>
</html>