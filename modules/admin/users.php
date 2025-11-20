<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
redirectIfNotLoggedIn();
checkRole('admin');

// Handle user registration
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
    error_log("Add user form submitted");
    
    $role = $_POST['role'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    error_log("Form data - Role: $role, Email: $email, Username: $username");
    
    // Validate required fields
    if (empty($email) || empty($username) || empty($password) || empty($role)) {
        $error = "Please fill in all required fields!";
        error_log("Validation failed: Empty fields");
    } else {
        // Determine table based on role
        $table = '';
        $id_field = '';
        
        switch ($role) {
            case 'admin':
                $table = 'Admin';
                $id_field = 'Admin_ID';
                $name = $_POST['name'] ?? '';
                break;
            case 'staff':
                $table = 'Warehouse_Staff';
                $id_field = 'Staff_ID';
                $name = $_POST['name'] ?? '';
                break;
            case 'accountant':
                $table = 'Accountant';
                $id_field = 'Accountant_ID';
                $name = $_POST['name'] ?? '';
                break;
            case 'logistics':
                $table = 'Logistics_Company';
                $id_field = 'Logistics_ID';
                $name = $_POST['company_name'] ?? ''; // Different field name for logistics
                break;
        }
        
        if (empty($name)) {
            $error = "Please enter a name!";
            error_log("Validation failed: Empty name");
        } elseif ($table) {
            try {
                // Check if username already exists
                $check_sql = "SELECT COUNT(*) FROM $table WHERE Username = ?";
                $check_stmt = $pdo->prepare($check_sql);
                $check_stmt->execute([$username]);
                $username_exists = $check_stmt->fetchColumn();
                
                if ($username_exists > 0) {
                    $error = "Username already exists! Please choose a different username.";
                    error_log("Username already exists: $username");
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    if ($role == 'logistics') {
                        $contact_person = $_POST['contact_person'] ?? $name;
                        $address = $_POST['address'] ?? '';
                        
                        $sql = "INSERT INTO $table (Company_Name, Contact_Person, Phone, Email, Address, Username, Password) 
                                VALUES (?, ?, ?, ?, ?, ?, ?)";
                        $stmt = $pdo->prepare($sql);
                        $result = $stmt->execute([$name, $contact_person, $phone, $email, $address, $username, $hashed_password]);
                    } else {
                        $sql = "INSERT INTO $table (Name, Email, Phone, Username, Password) 
                                VALUES (?, ?, ?, ?, ?)";
                        $stmt = $pdo->prepare($sql);
                        $result = $stmt->execute([$name, $email, $phone, $username, $hashed_password]);
                    }
                    
                    if ($result) {
                        $user_id = $pdo->lastInsertId();
                        logAction($pdo, $_SESSION['user_id'], 'admin', "Added $role: $name");
                        $success = "User added successfully! User ID: $user_id";
                        error_log("User added successfully: $name, ID: $user_id, Role: $role");
                        
                        // Clear form fields
                        $_POST = array();
                    } else {
                        $error = "Failed to add user. Please try again.";
                        error_log("Insertion failed without error");
                    }
                }
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
                error_log("Database error: " . $e->getMessage());
            }
        } else {
            $error = "Invalid role selected!";
            error_log("Invalid role: $role");
        }
    }
    
}
// Handle user deletion
if (isset($_GET['delete'])) {
    $user_id = $_GET['delete'];
    $user_role = $_GET['role'];
    
    // Prevent admin from deleting themselves
    if ($user_id == $_SESSION['user_id'] && $user_role == 'admin') {
        $error = "You cannot delete your own account!";
    } else {
        // Determine table based on role
        $tables = [
            'admin' => 'Admin',
            'staff' => 'Warehouse_Staff',
            'accountant' => 'Accountant',
            'logistics' => 'Logistics_Company'
        ];
        
        $table = $tables[$user_role] ?? null;
        $id_field = $user_role . '_id';
        
        if ($table) {
            try {
                // Check if user has any activity in the system
                $activity_sql = "SELECT COUNT(*) FROM Audit_Log WHERE User_ID = ? AND Role = ?";
                $activity_stmt = $pdo->prepare($activity_sql);
                $activity_stmt->execute([$user_id, $user_role]);
                $has_activity = $activity_stmt->fetchColumn() > 0;
                
                // Special checks for logistics companies with shipments
                if ($user_role == 'logistics') {
                    $shipments_sql = "SELECT COUNT(*) FROM Shipment WHERE Logistics_ID = ?";
                    $shipments_stmt = $pdo->prepare($shipments_sql);
                    $shipments_stmt->execute([$user_id]);
                    $has_shipments = $shipments_stmt->fetchColumn() > 0;
                    
                    if ($has_shipments) {
                        $error = "Cannot delete logistics company! There are shipments assigned to this company. Please reassign shipments first.";
                    } else {
                        $sql = "DELETE FROM $table WHERE $id_field = ?";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([$user_id]);
                        
                        logAction($pdo, $_SESSION['user_id'], 'admin', "Deleted $user_role user ID: $user_id");
                        $success = ucfirst($user_role) . " user deleted successfully!";
                    }
                } else {
                    $sql = "DELETE FROM $table WHERE $id_field = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$user_id]);
                    
                    logAction($pdo, $_SESSION['user_id'], 'admin', "Deleted $user_role user ID: $user_id");
                    $success = ucfirst($user_role) . " user deleted successfully!";
                }
            } catch (PDOException $e) {
                $error = "Error deleting user: " . $e->getMessage();
            }
        } else {
            $error = "Invalid user role specified!";
        }
    }
}

// Get all users
$admins = $pdo->query("SELECT * FROM Admin")->fetchAll();
$staff = $pdo->query("SELECT * FROM Warehouse_Staff")->fetchAll();
$accountants = $pdo->query("SELECT * FROM Accountant")->fetchAll();
$logistics = $pdo->query("SELECT * FROM Logistics_Company")->fetchAll();

require_once '../../includes/header.php';
?>

<div class="container main-content">
    <div class="page-header">
        <h1>👥 User Management</h1>
        <p>Manage system users, roles, and permissions</p>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success">✅ <?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-error">❌ <?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Debug Info -->
    <div class="alert alert-info">
        <strong>Debug Info:</strong> 
        Form Method: <?php echo $_SERVER['REQUEST_METHOD']; ?> | 
        Form Submitted: <?php echo isset($_POST['add_user']) ? 'YES' : 'NO'; ?>
    </div>
    <!-- Safety Information -->
    <div class="alert alert-info" style="margin-bottom: 2rem;">
        <h4>⚠️ User Deletion Safety</h4>
        <ul style="margin-bottom: 0;">
            <li>You <strong>cannot delete your own admin account</strong> for security reasons</li>
            <li>Logistics companies <strong>cannot be deleted if they have active shipments</strong></li>
            <li>Deleted users will be immediately removed from the system</li>
            <li>User activity logs will be preserved for audit purposes</li>
        </ul>
    </div>
    <!-- Add User Card -->
    <div class="table-container">
        <div class="table-header">
            <h2> Add New User</h2>
        </div>
        <form method="POST" id="userForm" style="padding: 2rem;">
            <div class="form-row">
                <div class="form-group">
                    <label>Role: *</label>
                    <select name="role" id="roleSelect" required onchange="toggleUserFields()" class="form-control">
                        <option value="">Select Role</option>
                        <option value="admin" <?php echo isset($_POST['role']) && $_POST['role'] == 'admin' ? 'selected' : ''; ?>>👑 Administrator</option>
                        <option value="staff" <?php echo isset($_POST['role']) && $_POST['role'] == 'staff' ? 'selected' : ''; ?>>📦 Warehouse Staff</option>
                        <option value="accountant" <?php echo isset($_POST['role']) && $_POST['role'] == 'accountant' ? 'selected' : ''; ?>>💰 Accountant</option>
                        <option value="logistics" <?php echo isset($_POST['role']) && $_POST['role'] == 'logistics' ? 'selected' : ''; ?>>🚚 Logistics Company</option>
                    </select>
                </div>
                
                <!-- Regular User Fields (Admin, Staff, Accountant) -->
                <div class="form-group" id="nameField">
                    <label id="nameLabel">Full Name: *</label>
                    <input type="text" name="name" id="nameInput" placeholder="Enter full name" 
                           value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                </div>
                
                <!-- Logistics Company Fields -->
                <div class="form-group" id="companyField" style="display: none;">
                    <label>Company Name: *</label>
                    <input type="text" name="company_name" id="companyNameInput" placeholder="Enter company name" 
                           value="<?php echo isset($_POST['company_name']) ? htmlspecialchars($_POST['company_name']) : ''; ?>">
                </div>
                
                <div class="form-group" id="contactField" style="display: none;">
                    <label>Contact Person:</label>
                    <input type="text" name="contact_person" placeholder="Contact person name"
                           value="<?php echo isset($_POST['contact_person']) ? htmlspecialchars($_POST['contact_person']) : ''; ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Email: *</label>
                    <input type="email" name="email" required placeholder="user@example.com" 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>Phone: *</label>
                    <input type="text" name="phone" required placeholder="0712345678" 
                           value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                </div>
                
                <div class="form-group" id="addressField" style="display: none;">
                    <label>Address:</label>
                    <input type="text" name="address" placeholder="Company address"
                           value="<?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Username: *</label>
                    <input type="text" name="username" required placeholder="Choose username" 
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>Password: *</label>
                    <input type="password" name="password" required placeholder="Enter password" 
                           value="<?php echo isset($_POST['password']) ? htmlspecialchars($_POST['password']) : ''; ?>">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" name="add_user" class="btn btn-success">
                    <span>➕ Add User</span>
                </button>
                <button type="button" onclick="clearForm()" class="btn btn-secondary">🔄 Clear Form</button>
            </div>
        </form>
    </div>

    <!-- Users Display -->
    <div class="card-grid">
        <!-- Administrators -->
        <div class="card role-admin">
            <div class="card-header">
                <h3>👑 Administrators</h3>
                <span class="badge badge-primary"><?php echo count($admins); ?> users</span>
            </div>
            <div class="card-body">
                <div style="max-height: 300px; overflow-y: auto;">
                    <?php foreach ($admins as $admin): ?>
                    <div style="padding: 1rem; border-bottom: 1px solid var(--border);">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <strong><?php echo htmlspecialchars($admin['Name']); ?></strong>
                                <div style="font-size: 0.9rem; color: var(--gray);">
                                    @<?php echo htmlspecialchars($admin['Username']); ?> • <?php echo htmlspecialchars($admin['Email']); ?>
                                </div>
                            </div>
                            <div>
                                <?php if ($admin['admin_ID'] == $_SESSION['user_id']): ?>
                                    <span class="badge badge-success">You</span>
                                <?php else: ?>
                                    <a href="?delete=<?php echo $admin['admin_ID']; ?>&role=admin" 
                                    class="btn btn-danger btn-sm"
                                    onclick="return confirm('Are you sure you want to delete administrator <?php echo htmlspecialchars($admin['Name']); ?>?')">
                                    🗑️ Delete
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Warehouse Staff -->
        <div class="card role-staff">
            <div class="card-header">
                <h3>📦 Warehouse Staff</h3>
                <span class="badge badge-info"><?php echo count($staff); ?> users</span>
            </div>
            <div class="card-body">
                <div style="max-height: 300px; overflow-y: auto;">
                    <?php foreach ($staff as $s): ?>
                    <div style="padding: 1rem; border-bottom: 1px solid var(--border);">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <strong><?php echo htmlspecialchars($s['Name']); ?></strong>
                                <div style="font-size: 0.9rem; color: var(--gray);">
                                    @<?php echo htmlspecialchars($s['Username']); ?> • <?php echo htmlspecialchars($s['Phone']); ?>
                                </div>
                            </div>
                            <div>
                                <a href="?delete=<?php echo $s['staff_ID']; ?>&role=staff" 
                                class="btn btn-danger btn-sm"
                                onclick="return confirm('Are you sure you want to delete staff member <?php echo htmlspecialchars($s['Name']); ?>?')">
                                🗑️ Delete
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Accountants -->
        <div class="card role-accountant">
            <div class="card-header">
                <h3>💰 Accountants</h3>
                <span class="badge badge-success"><?php echo count($accountants); ?> users</span>
            </div>
            <div class="card-body">
                <div style="max-height: 300px; overflow-y: auto;">
                    <?php foreach ($accountants as $acc): ?>
                    <div style="padding: 1rem; border-bottom: 1px solid var(--border);">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <strong><?php echo htmlspecialchars($acc['Name']); ?></strong>
                                <div style="font-size: 0.9rem; color: var(--gray);">
                                    @<?php echo htmlspecialchars($acc['Username']); ?> • <?php echo htmlspecialchars($acc['Email']); ?>
                                </div>
                            </div>
                            <div>
                                <a href="?delete=<?php echo $acc['accountant_ID']; ?>&role=accountant" 
                                class="btn btn-danger btn-sm"
                                onclick="return confirm('Are you sure you want to delete accountant <?php echo htmlspecialchars($acc['Name']); ?>?')">
                                🗑️ Delete
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Logistics Companies -->
        <div class="card role-logistics">
            <div class="card-header">
                <h3>🚚 Logistics Companies</h3>
                <span class="badge badge-warning"><?php echo count($logistics); ?> companies</span>
            </div>
            <div class="card-body">
                <div style="max-height: 300px; overflow-y: auto;">
                    <?php foreach ($logistics as $log): ?>
                    <div style="padding: 1rem; border-bottom: 1px solid var(--border);">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <strong><?php echo htmlspecialchars($log['Company_Name']); ?></strong>
                                <div style="font-size: 0.9rem; color: var(--gray);">
                                    Contact: <?php echo htmlspecialchars($log['Contact_Person']); ?> • <?php echo htmlspecialchars($log['Email']); ?>
                                </div>
                                <div style="font-size: 0.8rem; color: var(--gray);">
                                    📍 <?php echo htmlspecialchars($log['Address']); ?>
                                </div>
                            </div>
                            <div>
                                <a href="?delete=<?php echo $log['logistics_ID']; ?>&role=logistics" 
                                class="btn btn-danger btn-sm"
                                onclick="return confirm('Are you sure you want to delete logistics company <?php echo htmlspecialchars($log['Company_Name']); ?>? This will remove all associated data.')">
                                🗑️ Delete
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleUserFields() {
    const role = document.getElementById('roleSelect').value;
    const nameField = document.getElementById('nameField');
    const companyField = document.getElementById('companyField');
    const contactField = document.getElementById('contactField');
    const addressField = document.getElementById('addressField');
    const nameInput = document.getElementById('nameInput');
    const companyNameInput = document.getElementById('companyNameInput');
    const nameLabel = document.getElementById('nameLabel');
    
    if (role === 'logistics') {
        // Show logistics fields, hide regular name field
        nameField.style.display = 'none';
        companyField.style.display = 'block';
        contactField.style.display = 'block';
        addressField.style.display = 'block';
        
        // Make sure company name is required
        companyNameInput.required = true;
        nameInput.required = false;
    } else {
        // Show regular name field, hide logistics fields
        nameField.style.display = 'block';
        companyField.style.display = 'none';
        contactField.style.display = 'none';
        addressField.style.display = 'none';
        
        // Make sure name is required
        nameInput.required = true;
        companyNameInput.required = false;
        
        // Update label based on role
        if (role === 'admin') {
            nameLabel.textContent = 'Administrator Name: *';
        } else if (role === 'staff') {
            nameLabel.textContent = 'Staff Name: *';
        } else if (role === 'accountant') {
            nameLabel.textContent = 'Accountant Name: *';
        } else {
            nameLabel.textContent = 'Full Name: *';
        }
    }
}

function clearForm() {
    document.getElementById('userForm').reset();
    toggleUserFields(); // Reset the field visibility
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    toggleUserFields();
    
    // Debug form submission
    const form = document.getElementById('userForm');
    form.addEventListener('submit', function(e) {
        console.log('Form submitted with role:', document.getElementById('roleSelect').value);
        console.log('Form data:', new FormData(form));
    });
});

// Add real-time validation
document.getElementById('roleSelect').addEventListener('change', function() {
    toggleUserFields();
});
</script>

<?php require_once '../../includes/footer.php'; ?>