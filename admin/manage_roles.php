<?php
session_start();
include '../includes/db.php';

// Check if user is logged in and admin
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT username, role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if ($user['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_role'])) {
        $name = $_POST['name'];
        $description = $_POST['description'];
        
        $stmt = $pdo->prepare("INSERT INTO roles (name, description) VALUES (?, ?)");
        $stmt->execute([$name, $description]);
        
        $_SESSION['message'] = "Role added successfully!";
        header('Location: manage_roles.php');
        exit;
    } 
    elseif (isset($_POST['edit_role'])) {
        $id = $_POST['role_id'];
        $name = $_POST['name'];
        $description = $_POST['description'];
        
        $stmt = $pdo->prepare("UPDATE roles SET name = ?, description = ? WHERE id = ?");
        $stmt->execute([$name, $description, $id]);
        
        $_SESSION['message'] = "Role updated successfully!";
        header('Location: manage_roles.php');
        exit;
    }
}

// Handle delete action
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Check if any users have this role
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role_id = ?");
    $stmt->execute([$id]);
    $user_count = $stmt->fetchColumn();
    
    if ($user_count > 0) {
        $_SESSION['error'] = "Cannot delete role - there are users assigned to it!";
    } else {
        $stmt = $pdo->prepare("DELETE FROM roles WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['message'] = "Role deleted successfully!";
    }
    
    header('Location: manage_roles.php');
    exit;
}

// Get all roles
$roles = $pdo->query("SELECT * FROM roles ORDER BY name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Roles | Morgue Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">

</head>
<body>
    <div class="dashboard">
        
        <?php include '../includes/sidebar.php'; ?>

        <div class="main-content">
            <div class="header">
                <h1>Manage Roles</h1>
                <div class="user-profile">
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user['username']); ?>&background=random"
                        alt="User">
                    <div>
                        <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                        <small><?php echo htmlspecialchars(ucfirst($user['role'])); ?></small>
                    </div>
                </div>
            </div>

            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-success">
                    <?php echo $_SESSION['message'];
                    unset($_SESSION['message']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger">
                    <?php echo $_SESSION['error'];
                    unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Role List</h3>
                    <button class="btn btn-primary btn-sm" onclick="openAddRoleModal()">
                        <i class="fas fa-plus"></i> Add Role
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Description</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($roles as $role): ?>
                                    <tr>
                                        <td><?php echo $role['id']; ?></td>
                                        <td><?php echo htmlspecialchars($role['name']); ?></td>
                                        <td><?php echo htmlspecialchars($role['description']); ?></td>
                                        <td style="white-space: nowrap;">
                                            <div class="btn-group">
                                                <button class="btn btn-outline-primary btn-sm" onclick="openEditRoleModal(
                                                    '<?php echo $role['id']; ?>',
                                                    '<?php echo htmlspecialchars($role['name'], ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($role['description'], ENT_QUOTES); ?>'
                                                )">
                                                    <i class="fas fa-edit"></i> Edit
                                                </button>
                                                <a href="manage_roles.php?delete=<?php echo $role['id']; ?>"
                                                    class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Are you sure you want to delete this role?');">
                                                    <i class="fas fa-trash"></i> Delete
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Role Modal -->
    <div id="addRoleModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Role</h5>
                    <button type="button" class="close" onclick="closeModal('addRoleModal')">&times;</button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="form-group">
                            <label class="form-label">Role Name</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-primary"
                            onclick="closeModal('addRoleModal')">Cancel</button>
                        <button type="submit" class="btn btn-primary" name="add_role">Add Role</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Role Modal -->
    <div id="editRoleModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Role</h5>
                    <button type="button" class="close" onclick="closeModal('editRoleModal')">&times;</button>
                </div>
                <form method="POST">
                    <input type="hidden" name="role_id" id="editRoleId">
                    <div class="modal-body">
                        <div class="form-group">
                            <label class="form-label">Role Name</label>
                            <input type="text" class="form-control" name="name" id="editRoleName" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" id="editRoleDescription" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-primary"
                            onclick="closeModal('editRoleModal')">Cancel</button>
                        <button type="submit" class="btn btn-primary" name="edit_role">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Modal functions
        function openAddRoleModal() {
            document.getElementById('addRoleModal').style.display = 'block';
        }

        function openEditRoleModal(id, name, description) {
            document.getElementById('editRoleId').value = id;
            document.getElementById('editRoleName').value = name;
            document.getElementById('editRoleDescription').value = description;
            document.getElementById('editRoleModal').style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function (event) {
            if (event.target.className === 'modal') {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>