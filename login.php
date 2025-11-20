<?php
require_once 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $role = $_POST['role'];
    
    // Determine which table to query based on role
    $tables = [
        'admin' => 'Admin',
        'staff' => 'Warehouse_Staff',
        'accountant' => 'Accountant',
        'logistics' => 'Logistics_Company'
    ];
    
    $table = $tables[$role] ?? null;
    
    if ($table) {
        $id_field = $role . '_ID';
        
        $sql = "SELECT * FROM $table WHERE Username = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['Password'])) {
            $_SESSION['user_id'] = $user[$id_field];
            $_SESSION['username'] = $user['Username'];
            $_SESSION['role'] = $role;
            $_SESSION['name'] = $role == 'logistics' ? $user['Company_Name'] : $user['Name'];
            
            // Log the login action
            $log_sql = "INSERT INTO Audit_Log (User_ID, Role, Action_Performed) VALUES (?, ?, ?)";
            $log_stmt = $pdo->prepare($log_sql);
            $log_stmt->execute([$user[$id_field], $role, 'User logged in']);
            
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Invalid username or password!";
        }
    } else {
        $error = "Invalid role selected!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - StockPro WMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="login-container">
        <form class="login-form" method="POST">
            <h2>StockPro WMS Login</h2>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="form-group">
                <label for="role">Login As:</label>
                <select name="role" id="role" required>
                    <option value="">Select Role</option>
                    <option value="admin">Administrator</option>
                    <option value="staff">Warehouse Staff</option>
                    <option value="accountant">Accountant</option>
                    <option value="logistics">Logistics Company</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit" class="btn btn-block">Login</button>
        </form>
    </div>
</body>
</html>