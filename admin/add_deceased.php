<?php
session_start();
include '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT username, email, role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Process form submission
    $name = $_POST['name'];
    $gender = $_POST['gender'];
    $age = $_POST['age'];
    $dob = $_POST['date_of_birth'];
    $dod = $_POST['date_of_death'];
    $cause = $_POST['cause_of_death'];
    $kin = $_POST['next_of_kin'];
    $kin_contact = $_POST['kin_contact'];
    $location = $_POST['storage_location'];
    $notes = $_POST['notes'];
    
    $stmt = $pdo->prepare("INSERT INTO deceased (name, gender, age, date_of_birth, date_of_death, cause_of_death, next_of_kin, kin_contact, storage_location, notes, added_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $gender, $age, $dob, $dod, $cause, $kin, $kin_contact, $location, $notes, $_SESSION['user_id']]);
     // Log the action
     $deceasedId = $pdo->lastInsertId();
     logAction(
         $pdo,
         $_SESSION['user_id'],
         'deceased_added',
         "Added deceased record: $name (ID: $deceasedId)"
     );
    header('Location: view.php?id=' . $pdo->lastInsertId());
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Deceased | Morgue Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">

</head>
<body>
    <div class="dashboard">
    <?php include '../includes/sidebar.php'; ?>


        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Add New Deceased Record</h1>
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
                    <h3 class="card-title">Deceased Information</h3>
                </div>
                <div class="card-body">
                    <form action="add_deceased.php" method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="name" class="form-label">Full Name *</label>
                                <input type="text" id="name" name="name" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="gender" class="form-label">Gender *</label>
                                <select id="gender" name="gender" class="form-control" required>
                                    <option value="">Select Gender</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="age" class="form-label">Age</label>
                                <input type="number" id="age" name="age" class="form-control" min="0" max="120">
                            </div>
                            
                            <div class="form-group">
                                <label for="date_of_birth" class="form-label">Date of Birth</label>
                                <input type="date" id="date_of_birth" name="date_of_birth" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="date_of_death" class="form-label">Date of Death *</label>
                                <input type="date" id="date_of_death" name="date_of_death" class="form-control" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="cause_of_death" class="form-label">Cause of Death *</label>
                            <input type="text" id="cause_of_death" name="cause_of_death" class="form-control" required>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="next_of_kin" class="form-label">Next of Kin *</label>
                                <input type="text" id="next_of_kin" name="next_of_kin" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="kin_contact" class="form-label">Kin Contact *</label>
                                <input type="text" id="kin_contact" name="kin_contact" class="form-control" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="storage_location" class="form-label">Storage Location *</label>
                                <input type="text" id="storage_location" name="storage_location" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="status" class="form-label">Status *</label>
                                <select id="status" name="status" class="form-control" required>
                                    <option value="admitted">Admitted</option>
                                    <option value="pending">Pending</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="notes" class="form-label">Additional Notes</label>
                            <textarea id="notes" name="notes" class="form-control" rows="3"></textarea>
                        </div>

                        <div class="btn-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Record
                            </button>
                            <a href="index.php" class="btn btn-secondary">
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