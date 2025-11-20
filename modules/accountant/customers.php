<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
redirectIfNotLoggedIn();

// Allow both admin and accountant
if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'accountant') {
    header("Location: ../../dashboard.php");
    exit();
}

// Handle customer actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_customer'])) {
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $address = $_POST['address'];
    
    $sql = "INSERT INTO Customer (Name, Phone, Email, Address) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([$name, $phone, $email, $address])) {
        logAction($pdo, $_SESSION['user_id'], $_SESSION['role'], "Added customer: $name");
        $success = "Customer added successfully!";
    } else {
        $error = "Failed to add customer. Please try again.";
    }
}

// Get all customers
$customers = $pdo->query("SELECT * FROM Customer ORDER BY Name")->fetchAll();

require_once '../../includes/header.php';
?>

<div class="container main-content">
    <div class="page-header">
        <h1>👥 Customer Management</h1>
        <p>Manage your business customers - Accountant Access</p>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success">✅ <?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-error">❌ <?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Add Customer Form -->
    <div class="table-container">
        <div class="table-header">
            <h2>➕ Add New Customer</h2>
        </div>
        <form method="POST" style="padding: 2rem;">
            <div class="form-row">
                <div class="form-group">
                    <label>Customer Name: *</label>
                    <input type="text" name="name" required placeholder="Enter customer name">
                </div>
                <div class="form-group">
                    <label>Phone: *</label>
                    <input type="text" name="phone" required placeholder="0712345678">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Email: *</label>
                    <input type="email" name="email" required placeholder="customer@example.com">
                </div>
                <div class="form-group">
                    <label>Address: *</label>
                    <input type="text" name="address" required placeholder="Customer address">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" name="add_customer" class="btn btn-success">
                    ➕ Add Customer
                </button>
            </div>
        </form>
    </div>

    <!-- Customers List -->
    <div class="table-container">
        <div class="table-header">
            <h2>📋 All Customers (<?php echo count($customers); ?>)</h2>
        </div>
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer Name</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Address</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $customer): ?>
                <tr>
                    <td>#<?php echo $customer['Customer_ID']; ?></td>
                    <td><strong><?php echo htmlspecialchars($customer['Name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($customer['Phone']); ?></td>
                    <td><?php echo htmlspecialchars($customer['Email']); ?></td>
                    <td><?php echo htmlspecialchars($customer['Address']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>