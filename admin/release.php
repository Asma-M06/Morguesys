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

// Check if user has permission (not attendant)
$stmt = $pdo->prepare("SELECT username, role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if ($user['role'] === 'attendant') {
    header('Location: view.php?id=' . $id);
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

// Check if already released
if ($deceased['status'] === 'released') {
    header('Location: view.php?id=' . $id);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $released_to = $_POST['released_to'];
    $relationship = $_POST['relationship'];
    $contact_number = $_POST['contact_number'];
    $release_notes = $_POST['release_notes'];
    $date = date('Y-m-d H:i:s');

    // Create release record
    $stmt = $pdo->prepare("INSERT INTO release_records (deceased_id, released_to, release_date, relationship, contact_number, release_notes, released_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$id, $released_to, $date, $relationship, $contact_number, $release_notes, $_SESSION['user_id']]);

    // Update deceased status
    $pdo->prepare("UPDATE deceased SET status = 'released', release_date = ? WHERE id = ?")->execute([$date, $id]);
    // Log release
    $logMessage = "Released deceased ID $id to $released_to (Relationship: $relationship, Contact: $contact_number)";
    logAction($pdo, $_SESSION['user_id'], 'release_record', $logMessage);

    header('Location: view.php?id=' . $id);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Release Body | Morgue Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>
    <div class="dashboard">
        <?php include '../includes/sidebar.php'; ?>


        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Release Body: <?php echo htmlspecialchars($deceased['name']); ?></h1>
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
                    <h3 class="card-title">Release Details</h3>
                </div>
                <div class="card-body">
                    <form action="release.php?id=<?php echo $deceased['id']; ?>" method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="released_to" class="form-label">Released To *</label>
                                <input type="text" id="released_to" name="released_to" class="form-control" required>
                            </div>

                            <div class="form-group">
                                <label for="relationship" class="form-label">Relationship *</label>
                                <input type="text" id="relationship" name="relationship" class="form-control" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="contact_number" class="form-label">Contact Number *</label>
                                <input type="text" id="contact_number" name="contact_number" class="form-control"
                                    required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="release_notes" class="form-label">Release Notes</label>
                            <textarea id="release_notes" name="release_notes" class="form-control"></textarea>
                        </div>

                        <div class="btn-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-check-circle"></i> Confirm Release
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