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

// Get all autopsy records with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build main query
$query = "SELECT a.*, d.name as deceased_name, u.username as performed_by_name 
          FROM autopsy_records a
          JOIN deceased d ON a.deceased_id = d.id
          JOIN users u ON a.performed_by = u.id
          WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (d.name LIKE ? OR a.cause_of_death_confirmed LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm]);
}

$query .= " ORDER BY a.autopsy_date DESC LIMIT ? OFFSET ?";
$params = array_merge($params, [$limit, $offset]);

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$autopsies = $stmt->fetchAll();

// Get total count for pagination
$countQuery = "SELECT COUNT(*) 
               FROM autopsy_records a
               JOIN deceased d ON a.deceased_id = d.id
               WHERE 1=1";
$countParams = [];

if (!empty($search)) {
    $countQuery .= " AND (d.name LIKE ? OR a.cause_of_death_confirmed LIKE ?)";
    $searchTerm = "%$search%";
    $countParams = array_merge($countParams, [$searchTerm, $searchTerm]);
}

$countStmt = $pdo->prepare($countQuery);
$countStmt->execute($countParams);
$total = $countStmt->fetchColumn();
$pages = ceil($total / $limit);

// Log the viewing action
$logMessage = "Viewed autopsy records page (Page: $page)";
if (!empty($search)) {
    $logMessage .= " with search: \"$search\"";
}
logAction($pdo, $_SESSION['user_id'], 'autopsy_view', $logMessage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Autopsy Records | Morgue Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">

</head>
<body>
    <div class="dashboard">
    <?php include '../includes/sidebar.php'; ?>


        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Autopsy Records</h1>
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
                    <h3 class="card-title">All Autopsies</h3>
                </div>
                <div class="card-body">
                    <div class="search-filter">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="search" name="search" placeholder="Search autopsies..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <button type="button" class="btn btn-primary" id="apply-filters">
                            <i class="fas fa-filter"></i> Search
                        </button>
                    </div>

                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Deceased</th>
                                <th>Confirmed Cause</th>
                                <th>Autopsy Date</th>
                                <th>Performed By</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($autopsies)): ?>
                                <tr>
                                    <td colspan="6" style="text-align: center;">No autopsy records found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($autopsies as $autopsy): ?>
                                    <tr>
                                        <td><?php echo $autopsy['id']; ?></td>
                                        <td><?php echo htmlspecialchars($autopsy['deceased_name']); ?></td>
                                        <td><?php echo htmlspecialchars($autopsy['cause_of_death_confirmed']); ?></td>
                                        <td><?php echo date('M j, Y h:i A', strtotime($autopsy['autopsy_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($autopsy['performed_by_name']); ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <a href="view.php?id=<?php echo $autopsy['deceased_id']; ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i> View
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
                            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>" class="page-link">Previous</a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $pages; $i++): ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" class="page-link <?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                        <?php endfor; ?>

                        <?php if ($page < $pages): ?>
                            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>" class="page-link">Next</a>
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
            window.location.href = `autopsies.php?search=${encodeURIComponent(search)}`;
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