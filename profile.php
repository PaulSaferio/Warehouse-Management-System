<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$username = $_SESSION['username'];

// Determine which table to query based on role
$tables = [
    'admin' => 'Admin',
    'staff' => 'Warehouse_Staff', 
    'accountant' => 'Accountant',
    'logistics' => 'Logistics_Company'
];

$table = $tables[$role];
$id_field = $role . '_id';

// Get user data
$sql = "SELECT * FROM $table WHERE $id_field = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    header("Location: logout.php");
    exit();
}

// Handle profile updates
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        $name = $_POST['name'];
        $email = $_POST['email'];
        $phone = $_POST['phone'] ?? null;
        
        // Different update queries based on role
        if ($role == 'logistics') {
            $contact_person = $_POST['contact_person'] ?? $name;
            $address = $_POST['address'] ?? '';
            
            $update_sql = "UPDATE $table SET Company_Name = ?, Contact_Person = ?, Email = ?, Phone = ?, Address = ? WHERE $id_field = ?";
            $update_stmt = $pdo->prepare($update_sql);
            $update_stmt->execute([$name, $contact_person, $email, $phone, $address, $user_id]);
        } else {
            $update_sql = "UPDATE $table SET Name = ?, Email = ?, Phone = ? WHERE $id_field = ?";
            $update_stmt = $pdo->prepare($update_sql);
            $update_stmt->execute([$name, $email, $phone, $user_id]);
        }
        
        // Update session name if changed
        $_SESSION['name'] = $name;
        
        logAction($pdo, $user_id, $role, "Updated profile information");
        $success = "Profile updated successfully!";
        
        // Refresh user data
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
    }
    
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Verify current password
        if (!password_verify($current_password, $user['Password'])) {
            $password_error = "Current password is incorrect!";
        } elseif ($new_password !== $confirm_password) {
            $password_error = "New passwords do not match!";
        } elseif (strlen($new_password) < 6) {
            $password_error = "New password must be at least 6 characters long!";
        } else {
            // Update password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $password_sql = "UPDATE $table SET Password = ? WHERE $id_field = ?";
            $password_stmt = $pdo->prepare($password_sql);
            
            if ($password_stmt->execute([$hashed_password, $user_id])) {
                logAction($pdo, $user_id, $role, "Changed password");
                $password_success = "Password changed successfully!";
            } else {
                $password_error = "Failed to change password. Please try again.";
            }
        }
    }
}

// Get user activity history
$activity_sql = "SELECT * FROM Audit_Log WHERE User_ID = ? AND Role = ? ORDER BY Timestamp DESC LIMIT 10";
$activity_stmt = $pdo->prepare($activity_sql);
$activity_stmt->execute([$user_id, $role]);
$user_activity = $activity_stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="container main-content">
    <div class="page-header">
        <h1>👤 User Profile</h1>
        <p>Manage your account information and preferences</p>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success">✅ <?php echo $success; ?></div>
    <?php endif; ?>

    <div class="card-grid">
        <!-- Profile Information -->
        <div class="card">
            <div class="card-header">
                <h3>📝 Profile Information</h3>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Username:</label>
                            <input type="text" value="<?php echo htmlspecialchars($user['Username']); ?>" readonly 
                                   style="background: #f8f9fa; cursor: not-allowed;">
                            <small>Username cannot be changed</small>
                        </div>
                        <div class="form-group">
                            <label>Role:</label>
                            <input type="text" value="<?php echo ucfirst($role); ?>" readonly 
                                   style="background: #f8f9fa; cursor: not-allowed;">
                        </div>
                    </div>

                    <div class="form-row">
                        <?php if ($role == 'logistics'): ?>
                            <div class="form-group">
                                <label>Company Name: *</label>
                                <input type="text" name="name" required 
                                       value="<?php echo htmlspecialchars($user['Company_Name']); ?>"
                                       placeholder="Company name">
                            </div>
                            <div class="form-group">
                                <label>Contact Person: *</label>
                                <input type="text" name="contact_person" required 
                                       value="<?php echo htmlspecialchars($user['Contact_Person']); ?>"
                                       placeholder="Contact person name">
                            </div>
                        <?php else: ?>
                            <div class="form-group">
                                <label>Full Name: *</label>
                                <input type="text" name="name" required 
                                       value="<?php echo htmlspecialchars($user['Name']); ?>"
                                       placeholder="Your full name">
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Email Address: *</label>
                            <input type="email" name="email" required 
                                   value="<?php echo htmlspecialchars($user['Email']); ?>"
                                   placeholder="your@email.com">
                        </div>
                        <div class="form-group">
                            <label>Phone Number:</label>
                            <input type="text" name="phone" 
                                   value="<?php echo htmlspecialchars($user['Phone'] ?? ''); ?>"
                                   placeholder="0712345678">
                        </div>
                    </div>

                    <?php if ($role == 'logistics'): ?>
                    <div class="form-group">
                        <label>Company Address:</label>
                        <textarea name="address" placeholder="Company address" rows="2"><?php echo htmlspecialchars($user['Address'] ?? ''); ?></textarea>
                    </div>
                    <?php endif; ?>

                    <div class="form-actions">
                        <button type="submit" name="update_profile" class="btn btn-success">
                            💾 Update Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Change Password -->
        <div class="card">
            <div class="card-header">
                <h3>🔒 Change Password</h3>
            </div>
            <div class="card-body">
                <?php if (isset($password_success)): ?>
                    <div class="alert alert-success">✅ <?php echo $password_success; ?></div>
                <?php endif; ?>
                
                <?php if (isset($password_error)): ?>
                    <div class="alert alert-error">❌ <?php echo $password_error; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label>Current Password: *</label>
                        <input type="password" name="current_password" required 
                               placeholder="Enter current password">
                    </div>
                    
                    <div class="form-group">
                        <label>New Password: *</label>
                        <input type="password" name="new_password" required 
                               placeholder="Enter new password (min. 6 characters)">
                    </div>
                    
                    <div class="form-group">
                        <label>Confirm New Password: *</label>
                        <input type="password" name="confirm_password" required 
                               placeholder="Confirm new password">
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="change_password" class="btn btn-warning">
                            🔑 Change Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- User Statistics -->
    <div class="card-grid">
        <!-- Account Summary -->
        <div class="card">
            <div class="card-header">
                <h3>📊 Account Summary</h3>
            </div>
            <div class="card-body">
                <div style="display: grid; gap: 1rem;">
                    <div style="display: flex; justify-content: between; align-items: center;">
                        <span>User ID:</span>
                        <strong>#<?php echo $user_id; ?></strong>
                    </div>
                    <div style="display: flex; justify-content: between; align-items: center;">
                        <span>Account Type:</span>
                        <span class="badge badge-<?php 
                            switch($role) {
                                case 'admin': echo 'primary'; break;
                                case 'staff': echo 'info'; break;
                                case 'accountant': echo 'success'; break;
                                case 'logistics': echo 'warning'; break;
                            }
                        ?>">
                            <?php echo ucfirst($role); ?>
                        </span>
                    </div>
                    <div style="display: flex; justify-content: between; align-items: center;">
                        <span>Member Since:</span>
                        <strong>
                            <?php 
                            // Get account creation date (approximate from first activity)
                            $first_activity_sql = "SELECT MIN(Timestamp) as First_Activity FROM Audit_Log WHERE User_ID = ? AND Role = ?";
                            $first_activity_stmt = $pdo->prepare($first_activity_sql);
                            $first_activity_stmt->execute([$user_id, $role]);
                            $first_activity = $first_activity_stmt->fetch();
                            
                            if ($first_activity['First_Activity']) {
                                echo date('M j, Y', strtotime($first_activity['First_Activity']));
                            } else {
                                echo 'Recently';
                            }
                            ?>
                        </strong>
                    </div>
                    <div style="display: flex; justify-content: between; align-items: center;">
                        <span>Last Login:</span>
                        <strong>
                            <?php
                            $last_login_sql = "SELECT Timestamp FROM Audit_Log WHERE User_ID = ? AND Role = ? AND Action_Performed = 'User logged in' ORDER BY Timestamp DESC LIMIT 1,1";
                            $last_login_stmt = $pdo->prepare($last_login_sql);
                            $last_login_stmt->execute([$user_id, $role]);
                            $last_login = $last_login_stmt->fetch();
                            
                            if ($last_login) {
                                echo time_elapsed_string($last_login['Timestamp']);
                            } else {
                                echo 'First login';
                            }
                            ?>
                        </strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h3>⚡ Quick Actions</h3>
            </div>
            <div class="card-body">
                <div style="display: grid; gap: 0.5rem;">
                    <a href="dashboard.php" class="btn btn-info btn-sm">📊 Go to Dashboard</a>
                    
                    <?php if ($role == 'admin'): ?>
                        <a href="modules/admin/users.php" class="btn btn-success btn-sm">👥 Manage Users</a>
                    <?php endif; ?>
                    
                    <?php if ($role == 'accountant'): ?>
                        <a href="modules/accountant/invoices.php" class="btn btn-success btn-sm">🧾 Create Invoice</a>
                    <?php endif; ?>
                    
                    <?php if ($role == 'staff'): ?>
                        <a href="modules/staff/delivery_notes.php" class="btn btn-success btn-sm">📝 Delivery Notes</a>
                    <?php endif; ?>
                    
                    <?php if ($role == 'logistics'): ?>
                        <a href="modules/logistics/shipments.php" class="btn btn-success btn-sm">🚚 My Shipments</a>
                    <?php endif; ?>
                    
                    <a href="logout.php" class="btn btn-danger btn-sm">🚪 Logout</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="table-container">
        <div class="table-header">
            <h3>📋 Recent Activity</h3>
        </div>
        <?php if (empty($user_activity)): ?>
            <div style="padding: 2rem; text-align: center; color: var(--gray);">
                <p>No recent activity found.</p>
            </div>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Action</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($user_activity as $activity): ?>
                    <tr>
                        <td><?php echo time_elapsed_string($activity['Timestamp']); ?></td>
                        <td><?php echo htmlspecialchars($activity['Action_Performed']); ?></td>
                        <td>
                            <small>From IP: <?php echo $_SERVER['REMOTE_ADDR']; ?></small>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- System Information -->
    <div class="table-container">
        <div class="table-header">
            <h3>🖥️ System Information</h3>
        </div>
        <div style="padding: 1.5rem;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <div style="text-align: center; padding: 1rem; background: var(--light); border-radius: 8px;">
                    <div style="font-size: 1.2rem; font-weight: bold; color: var(--primary);">
                        StockPro WMS
                    </div>
                    <div>System Version 1.0</div>
                </div>
                
                <div style="text-align: center; padding: 1rem; background: var(--light); border-radius: 8px;">
                    <div style="font-size: 1.2rem; font-weight: bold; color: var(--success);">
                        <?php echo date('Y'); ?>
                    </div>
                    <div>Current Year</div>
                </div>
                
                <div style="text-align: center; padding: 1rem; background: var(--light); border-radius: 8px;">
                    <div style="font-size: 1.2rem; font-weight: bold; color: var(--info);">
                        Rebune
                    </div>
                    <div>Your Organization</div>
                </div>
                
                <div style="text-align: center; padding: 1rem; background: var(--light); border-radius: 8px;">
                    <div style="font-size: 1.2rem; font-weight: bold; color: var(--warning);">
                        Active
                    </div>
                    <div>Account Status</div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Helper function to show time elapsed
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}
?>

<?php require_once 'includes/footer.php'; ?>