<?php
session_start();
include '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: view_all.php');
    exit;
}



$id = $_GET['id'];

// Get deceased record
$stmt = $pdo->prepare("SELECT * FROM deceased WHERE id = ?");
$stmt->execute([$id]);
$deceased = $stmt->fetch();

if (!$deceased) {
    header('Location: view_all.php');
    exit;
}
// Log viewing of individual deceased record
logAction(
    $pdo, 
    $_SESSION['user_id'], 
    'view_deceased_detail', 
    "Viewed record of: {$deceased['name']} (ID: $id)"
);
// Get user data
$stmt = $pdo->prepare("SELECT username, email, role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Get autopsy record if exists
$autopsy = $pdo->prepare("SELECT a.*, u.username as performed_by_name 
                         FROM autopsy_records a 
                         JOIN users u ON a.performed_by = u.id 
                         WHERE a.deceased_id = ?");
$autopsy->execute([$id]);
$autopsy = $autopsy->fetch();

// Get release record if exists
$release = $pdo->prepare("SELECT r.*, u.username as released_by_name 
                         FROM release_records r 
                         JOIN users u ON r.released_by = u.id 
                         WHERE r.deceased_id = ?");
$release->execute([$id]);
$release = $release->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($deceased['name']); ?> | Morgue Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">

</head>
<body>
    <div class="dashboard">
    <?php include '../includes/sidebar.php'; ?>


        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Deceased Record: <?php echo htmlspecialchars($deceased['name']); ?></h1>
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
                    <h3 class="card-title">Basic Information</h3>
                    <div class="btn-group">
                        <a href="edit.php?id=<?php echo $deceased['id']; ?>" class="btn btn-outline-primary">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <?php if(!$autopsy && $user['role'] !== 'attendant'): ?>
                        <a href="autopsy.php?id=<?php echo $deceased['id']; ?>" class="btn btn-primary">
                            <i class="fas fa-procedures"></i> Perform Autopsy
                        </a>
                        <?php endif; ?>
                        <?php if(!$release && $user['role'] !== 'attendant'): ?>
                        <a href="release.php?id=<?php echo $deceased['id']; ?>" class="btn btn-primary">
                            <i class="fas fa-archive"></i> Release Body
                        </a>
                        <?php endif; ?>
                       
                    </div>
                </div>
                <div class="card-body">
                    <div class="detail-grid">
                        <div>
                            <div class="detail-item">
                                <div class="detail-label">Name</div>
                                <div class="detail-value"><?php echo htmlspecialchars($deceased['name']); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Gender</div>
                                <div class="detail-value"><?php echo ucfirst($deceased['gender']); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Age</div>
                                <div class="detail-value"><?php echo $deceased['age'] ? htmlspecialchars($deceased['age']) : 'N/A'; ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Date of Birth</div>
                                <div class="detail-value">
                                    <?php echo $deceased['date_of_birth'] ? date('M j, Y', strtotime($deceased['date_of_birth'])) : 'N/A'; ?>
                                </div>
                            </div>
                        </div>
                        <div>
                            <div class="detail-item">
                                <div class="detail-label">Date of Death</div>
                                <div class="detail-value"><?php echo date('M j, Y', strtotime($deceased['date_of_death'])); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Arrival Date</div>
                                <div class="detail-value"><?php echo date('M j, Y h:i A', strtotime($deceased['arrival_date'])); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Status</div>
                                <div class="detail-value">
                                    <?php 
                                    $badge_class = '';
                                    switch($deceased['status']) {
                                        case 'admitted': $badge_class = 'badge-primary'; break;
                                        case 'released': $badge_class = 'badge-success'; break;
                                        case 'autopsied': $badge_class = 'badge-warning'; break;
                                        case 'pending': $badge_class = 'badge-danger'; break;
                                    }
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>"><?php echo ucfirst($deceased['status']); ?></span>
                                </div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Storage Location</div>
                                <div class="detail-value"><?php echo htmlspecialchars($deceased['storage_location']); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Next of Kin Information</h3>
                </div>
                <div class="card-body">
                    <div class="detail-grid">
                        <div>
                            <div class="detail-item">
                                <div class="detail-label">Next of Kin</div>
                                <div class="detail-value"><?php echo htmlspecialchars($deceased['next_of_kin']); ?></div>
                            </div>
                        </div>
                        <div>
                            <div class="detail-item">
                                <div class="detail-label">Contact Number</div>
                                <div class="detail-value"><?php echo htmlspecialchars($deceased['kin_contact']); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Death Information</h3>
                </div>
                <div class="card-body">
                    <div class="detail-item">
                        <div class="detail-label">Cause of Death</div>
                        <div class="detail-value"><?php echo htmlspecialchars($deceased['cause_of_death']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Additional Notes</div>
                        <div class="detail-value"><?php echo $deceased['notes'] ? nl2br(htmlspecialchars($deceased['notes'])) : 'N/A'; ?></div>
                    </div>
                </div>
            </div>

            <?php if($autopsy): ?>
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Autopsy Information</h3>
                </div>
                <div class="card-body">
                    <div class="detail-grid">
                        <div>
                            <div class="detail-item">
                                <div class="detail-label">Performed By</div>
                                <div class="detail-value"><?php echo htmlspecialchars($autopsy['performed_by_name']); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Autopsy Date</div>
                                <div class="detail-value"><?php echo date('M j, Y h:i A', strtotime($autopsy['autopsy_date'])); ?></div>
                            </div>
                        </div>
                        <div>
                            <div class="detail-item">
                                <div class="detail-label">Confirmed Cause</div>
                                <div class="detail-value"><?php echo htmlspecialchars($autopsy['cause_of_death_confirmed']); ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Findings</div>
                        <div class="detail-value"><?php echo nl2br(htmlspecialchars($autopsy['findings'])); ?></div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if($release): ?>
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Release Information</h3>
                </div>
                <div class="card-body">
                    <div class="detail-grid">
                        <div>
                            <div class="detail-item">
                                <div class="detail-label">Released To</div>
                                <div class="detail-value"><?php echo htmlspecialchars($release['released_to']); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Relationship</div>
                                <div class="detail-value"><?php echo htmlspecialchars($release['relationship']); ?></div>
                            </div>
                        </div>
                        <div>
                            <div class="detail-item">
                                <div class="detail-label">Release Date</div>
                                <div class="detail-value"><?php echo date('M j, Y h:i A', strtotime($release['release_date'])); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Released By</div>
                                <div class="detail-value"><?php echo htmlspecialchars($release['released_by_name']); ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Contact Number</div>
                        <div class="detail-value"><?php echo htmlspecialchars($release['contact_number']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Release Notes</div>
                        <div class="detail-value"><?php echo nl2br(htmlspecialchars($release['release_notes'])); ?></div>
                    </div>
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