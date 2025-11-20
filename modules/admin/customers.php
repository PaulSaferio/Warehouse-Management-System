<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
redirectIfNotLoggedIn();
checkRole('admin');

// Handle customer actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_customer'])) {
        $name = $_POST['name'];
        $phone = $_POST['phone'];
        $email = $_POST['email'];
        $address = $_POST['address'];
        
        $sql = "INSERT INTO Customer (Name, Phone, Email, Address) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $phone, $email, $address]);
        
        logAction($pdo, $_SESSION['user_id'], 'admin', "Added customer: $name");
        $success = "Customer added successfully!";
    }
    
    if (isset($_POST['update_customer'])) {
        $customer_id = $_POST['customer_id'];
        $name = $_POST['name'];
        $phone = $_POST['phone'];
        $email = $_POST['email'];
        $address = $_POST['address'];
        
        $sql = "UPDATE Customer SET Name=?, Phone=?, Email=?, Address=? WHERE Customer_ID=?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $phone, $email, $address, $customer_id]);
        
        logAction($pdo, $_SESSION['user_id'], 'admin', "Updated customer: $name");
        $success = "Customer updated successfully!";
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $customer_id = $_GET['delete'];
    $sql = "DELETE FROM Customer WHERE Customer_ID=?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$customer_id]);
    
    logAction($pdo, $_SESSION['user_id'], 'admin', "Deleted customer ID: $customer_id");
    $success = "Customer deleted successfully!";
}

// Get all customers
$customers = $pdo->query("SELECT * FROM Customer ORDER BY Name")->fetchAll();

require_once '../../includes/header.php';
?>

<div class="container main-content">
    <div class="page-header">
        <h1>👥 Customer Management</h1>
        <p>Manage your business customers and their information</p>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success">✅ <?php echo $success; ?></div>
    <?php endif; ?>

    <!-- Add Customer Card -->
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
                    <span>➕ Add Customer</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Customers List -->
    <div class="table-container">
        <div class="table-header">
            <h2>📋 All Customers</h2>
            <div class="search-box">
                <input type="text" id="searchCustomers" placeholder="🔍 Search customers..." onkeyup="filterTable('customersTable', 'searchCustomers')">
            </div>
        </div>
        <div class="table-responsive">
            <table class="table" id="customersTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Address</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $customer): ?>
                    <tr>
                        <td><strong>#<?php echo $customer['Customer_ID']; ?></strong></td>
                        <td>
                            <strong><?php echo htmlspecialchars($customer['Name']); ?></strong>
                        </td>
                        <td><?php echo htmlspecialchars($customer['Phone']); ?></td>
                        <td><?php echo htmlspecialchars($customer['Email']); ?></td>
                        <td><?php echo htmlspecialchars($customer['Address']); ?></td>
                        <td>
                            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                <a href="edit_customer.php?id=<?php echo $customer['Customer_ID']; ?>" 
                                   class="btn btn-info btn-sm">✏️ Edit</a>
                                <a href="?delete=<?php echo $customer['Customer_ID']; ?>" 
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Are you sure you want to delete this customer?')">🗑️ Delete</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($customers)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 2rem; color: var(--gray);">
                            📝 No customers found. Add your first customer above!
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function filterTable(tableId, searchId) {
    const search = document.getElementById(searchId).value.toLowerCase();
    const table = document.getElementById(tableId);
    const rows = table.getElementsByTagName('tr');
    
    for (let i = 1; i < rows.length; i++) {
        let found = false;
        const cells = rows[i].getElementsByTagName('td');
        
        for (let j = 0; j < cells.length; j++) {
            if (cells[j].textContent.toLowerCase().includes(search)) {
                found = true;
                break;
            }
        }
        
        rows[i].style.display = found ? '' : 'none';
    }
}
</script>

<?php require_once '../../includes/footer.php'; ?>