<?php
session_start();
include '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

// Check if user is admin
$stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$current_user = $stmt->fetch();

if ($current_user['role'] !== 'admin') {
    header('Location: view_all.php');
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

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    try {
        $pdo->beginTransaction();

        // 1. First delete related autopsy records
        $stmt = $pdo->prepare("DELETE FROM autopsy_records WHERE deceased_id = ?");
        $stmt->execute([$id]);

        // 2. Then delete related release records (if exists)
        $stmt = $pdo->prepare("DELETE FROM release_records WHERE deceased_id = ?");
        $stmt->execute([$id]);
        // Before deleting
        logAction(
            $pdo,
            $_SESSION['user_id'],
            'delete_record',
            "Deleted deceased record ID: $id (Name: {$deceased['name']})"
        );

        // 3. Finally delete the deceased record
        $stmt = $pdo->prepare("DELETE FROM deceased WHERE id = ?");
        $stmt->execute([$id]);

        $pdo->commit();

        $_SESSION['message'] = "Record and all related data deleted successfully";
        header('Location: view_all.php');
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error deleting record: " . $e->getMessage();
        header('Location: edit.php?id=' . $id);
        exit;
    }
}

// Handle update request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $name = $_POST['name'];
    $gender = $_POST['gender'];
    $age = $_POST['age'];
    $dob = $_POST['date_of_birth'];
    $dod = $_POST['date_of_death'];
    $cause = $_POST['cause_of_death'];
    $kin = $_POST['next_of_kin'];
    $kin_contact = $_POST['kin_contact'];
    $location = $_POST['storage_location'];
    $status = $_POST['status'];
    $notes = $_POST['notes'];

    $stmt = $pdo->prepare("UPDATE deceased SET name = ?, gender = ?, age = ?, date_of_birth = ?, date_of_death = ?, cause_of_death = ?, next_of_kin = ?, kin_contact = ?, storage_location = ?, status = ?, notes = ? WHERE id = ?");
    $stmt->execute([$name, $gender, $age, $dob, $dod, $cause, $kin, $kin_contact, $location, $status, $notes, $id]);
    logAction(
        $pdo,
        $_SESSION['user_id'],
        'update_record',
        "Updated deceased record ID: $id (Name: $name)"
    );
    $_SESSION['message'] = "Record updated successfully";
    header('Location: view.php?id=' . $id);
    exit;
}

// Get user data for display
$stmt = $pdo->prepare("SELECT username, email, role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit <?php echo htmlspecialchars($deceased['name']); ?> | Morgue Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>
    <div class="dashboard">
    <?php include '../includes/sidebar.php'; ?>


        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Edit Record: <?php echo htmlspecialchars($deceased['name']); ?></h1>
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
                    <h3 class="card-title">Deceased Information</h3>
                </div>
                <div class="card-body">
                    <form action="edit.php?id=<?php echo $deceased['id']; ?>" method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="name" class="form-label">Full Name *</label>
                                <input type="text" id="name" name="name" class="form-control"
                                    value="<?php echo htmlspecialchars($deceased['name']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="gender" class="form-label">Gender *</label>
                                <select id="gender" name="gender" class="form-control" required>
                                    <option value="male" <?php echo $deceased['gender'] === 'male' ? 'selected' : ''; ?>>
                                        Male</option>
                                    <option value="female" <?php echo $deceased['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                                    <option value="other" <?php echo $deceased['gender'] === 'other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="age" class="form-label">Age</label>
                                <input type="number" id="age" name="age" class="form-control" min="0" max="120"
                                    value="<?php echo htmlspecialchars($deceased['age']); ?>">
                            </div>

                            <div class="form-group">
                                <label for="date_of_birth" class="form-label">Date of Birth</label>
                                <input type="date" id="date_of_birth" name="date_of_birth" class="form-control"
                                    value="<?php echo $deceased['date_of_birth'] ? htmlspecialchars($deceased['date_of_birth']) : ''; ?>">
                            </div>

                            <div class="form-group">
                                <label for="date_of_death" class="form-label">Date of Death *</label>
                                <input type="date" id="date_of_death" name="date_of_death" class="form-control"
                                    value="<?php echo htmlspecialchars($deceased['date_of_death']); ?>" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="cause_of_death" class="form-label">Cause of Death *</label>
                            <input type="text" id="cause_of_death" name="cause_of_death" class="form-control"
                                value="<?php echo htmlspecialchars($deceased['cause_of_death']); ?>" required>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="next_of_kin" class="form-label">Next of Kin *</label>
                                <input type="text" id="next_of_kin" name="next_of_kin" class="form-control"
                                    value="<?php echo htmlspecialchars($deceased['next_of_kin']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="kin_contact" class="form-label">Kin Contact *</label>
                                <input type="text" id="kin_contact" name="kin_contact" class="form-control"
                                    value="<?php echo htmlspecialchars($deceased['kin_contact']); ?>" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="storage_location" class="form-label">Storage Location *</label>
                                <input type="text" id="storage_location" name="storage_location" class="form-control"
                                    value="<?php echo htmlspecialchars($deceased['storage_location']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="status" class="form-label">Status *</label>
                                <select id="status" name="status" class="form-control" required>
                                    <option value="admitted" <?php echo $deceased['status'] === 'admitted' ? 'selected' : ''; ?>>Admitted</option>
                                    <option value="pending" <?php echo $deceased['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="autopsied" <?php echo $deceased['status'] === 'autopsied' ? 'selected' : ''; ?>>Autopsied</option>
                                    <option value="released" <?php echo $deceased['status'] === 'released' ? 'selected' : ''; ?>>Released</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="notes" class="form-label">Additional Notes</label>
                            <textarea id="notes" name="notes" class="form-control"
                                rows="3"><?php echo htmlspecialchars($deceased['notes']); ?></textarea>
                        </div>

                        <div class="btn-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Record
                            </button>
                            <a href="view.php?id=<?php echo $deceased['id']; ?>" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                            <?php if ($user['role'] === 'admin'): ?>
                                <button type="submit" name="delete" class="btn btn-danger"
                                    onclick="return confirmDelete();">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            <?php endif; ?>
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
<script>
    function confirmDelete() {
        return confirm('Are you sure you want to delete this record and ALL related data (autopsies, releases)? This action cannot be undone.');
    }
</script>

</html>