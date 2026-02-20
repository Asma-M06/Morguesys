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


$stmt = $pdo->prepare("SELECT username, role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();


if ($user['role'] !== 'admin' && $user['role'] !== 'doctor') {
    header('Location: index.php');
    exit;
}


// Get deceased record
$stmt = $pdo->prepare("SELECT * FROM deceased WHERE id = ?");
$stmt->execute([$id]);
$deceased = $stmt->fetch();

if (!$deceased) {
    header('Location: view_all.php');
    exit;
}

// Check if autopsy already exists
$autopsy = $pdo->prepare("SELECT * FROM autopsy_records WHERE deceased_id = ?");
$autopsy->execute([$id]);
$autopsy = $autopsy->fetch();

if ($autopsy) {
    header('Location: view.php?id=' . $id);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cause = $_POST['cause_of_death_confirmed'];
    $findings = $_POST['findings'];
    $date = date('Y-m-d H:i:s');

    $stmt = $pdo->prepare("INSERT INTO autopsy_records (deceased_id, performed_by, autopsy_date, cause_of_death_confirmed, findings) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$id, $_SESSION['user_id'], $date, $cause, $findings]);

    // Update deceased status
    $pdo->prepare("UPDATE deceased SET status = 'autopsied' WHERE id = ?")->execute([$id]);
    // Log the autopsy creation
    $logMessage = "Performed autopsy on deceased ID $id (Cause: $cause)";
    logAction($pdo, $_SESSION['user_id'], 'autopsy_performed', $logMessage);
    header('Location: view.php?id=' . $id);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perform Autopsy | Morgue Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>
    <div class="dashboard">
    <?php include '../includes/sidebar.php'; ?>


        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Perform Autopsy: <?php echo htmlspecialchars($deceased['name']); ?></h1>
                <div class="user-profile">
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user['username']); ?>&background=random"
                        alt="User">
                    <div>
                        <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                        <small><?php echo htmlspecialchars(ucfirst($user['role'])); ?></small>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Autopsy Details</h3>
                </div>
                <div class="card-body">
                    <form action="autopsy.php?id=<?php echo $deceased['id']; ?>" method="POST">
                        <div class="form-group">
                            <label for="cause_of_death_confirmed" class="form-label">Confirmed Cause of Death *</label>
                            <input type="text" id="cause_of_death_confirmed" name="cause_of_death_confirmed"
                                class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label for="findings" class="form-label">Findings *</label>
                            <textarea id="findings" name="findings" class="form-control" required></textarea>
                        </div>

                        <div class="btn-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Autopsy
                            </button>
                            <a href="view.php?id=<?php echo $deceased['id']; ?>" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="footer">
                <p>Morgue Management System &copy; <?php echo date('Y'); ?> | Version 2.0</p>
            </div>
        </div>
    </div>
</body>

</html>