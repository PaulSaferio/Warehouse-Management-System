<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
redirectIfNotLoggedIn();
checkRole('admin');

// Handle supplier actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_supplier'])) {
        $name = $_POST['supplier_name'];
        $contact_person = $_POST['contact_person'];
        $phone = $_POST['phone'];
        $email = $_POST['email'];
        $address = $_POST['address'];
        
        $sql = "INSERT INTO Supplier (Supplier_Name, Contact_Person, Phone, Email, Address) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $contact_person, $phone, $email, $address]);
        
        logAction($pdo, $_SESSION['user_id'], 'admin', "Added supplier: $name");
        $success = "Supplier added successfully!";
    }
    
    if (isset($_POST['update_supplier'])) {
        $supplier_id = $_POST['supplier_id'];
        $name = $_POST['supplier_name'];
        $contact_person = $_POST['contact_person'];
        $phone = $_POST['phone'];
        $email = $_POST['email'];
        $address = $_POST['address'];
        
        $sql = "UPDATE Supplier SET Supplier_Name=?, Contact_Person=?, Phone=?, Email=?, Address=? 
                WHERE Supplier_ID=?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $contact_person, $phone, $email, $address, $supplier_id]);
        
        logAction($pdo, $_SESSION['user_id'], 'admin', "Updated supplier: $name");
        $success = "Supplier updated successfully!";
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $supplier_id = $_GET['delete'];
    
    // Check if supplier has products
    $check_sql = "SELECT COUNT(*) FROM Product WHERE Supplier_ID = ?";
    $check_stmt = $pdo->prepare($check_sql);
    $check_stmt->execute([$supplier_id]);
    $product_count = $check_stmt->fetchColumn();
    
    if ($product_count > 0) {
        $error = "Cannot delete supplier! There are {$product_count} products associated with this supplier. Please reassign products first.";
    } else {
        $sql = "DELETE FROM Supplier WHERE Supplier_ID=?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$supplier_id]);
        
        logAction($pdo, $_SESSION['user_id'], 'admin', "Deleted supplier ID: $supplier_id");
        $success = "Supplier deleted successfully!";
    }
}

// Get all suppliers with product counts
$suppliers = $pdo->query("SELECT s.*, COUNT(p.Product_ID) as Product_Count 
                          FROM Supplier s 
                          LEFT JOIN Product p ON s.Supplier_ID = p.Supplier_ID 
                          GROUP BY s.Supplier_ID 
                          ORDER BY s.Supplier_Name")->fetchAll();

require_once '../../includes/header.php';
?>

<div class="container main-content">
    <div class="page-header">
        <h1>🏢 Supplier Management</h1>
        <p>Manage your product suppliers and vendor relationships</p>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success">✅ <?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-error">❌ <?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Add Supplier Card -->
    <div class="table-container">
        <div class="table-header">
            <h2>➕ Add New Supplier</h2>
        </div>
        <form method="POST" style="padding: 2rem;">
            <div class="form-row">
                <div class="form-group">
                    <label>Supplier Name: *</label>
                    <input type="text" name="supplier_name" required placeholder="Enter supplier company name">
                </div>
                <div class="form-group">
                    <label>Contact Person: *</label>
                    <input type="text" name="contact_person" required placeholder="Contact person name">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Phone: *</label>
                    <input type="text" name="phone" required placeholder="0712345678">
                </div>
                <div class="form-group">
                    <label>Email: *</label>
                    <input type="email" name="email" required placeholder="supplier@example.com">
                </div>
            </div>

            <div class="form-group">
                <label>Address: *</label>
                <textarea name="address" required placeholder="Supplier company address" rows="3"></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" name="add_supplier" class="btn btn-success">
                    <span>➕ Add Supplier</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Suppliers List -->
    <div class="table-container">
        <div class="table-header">
            <h2>📋 All Suppliers</h2>
            <div class="search-box">
                <input type="text" id="searchSuppliers" placeholder="🔍 Search suppliers..." onkeyup="filterTable('suppliersTable', 'searchSuppliers')">
            </div>
        </div>
        <div class="table-responsive">
            <table class="table" id="suppliersTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Supplier Name</th>
                        <th>Contact Person</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Products</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($suppliers as $supplier): ?>
                    <tr>
                        <td><strong>#<?php echo $supplier['supplier_ID']; ?></strong></td>
                        <td>
                            <strong><?php echo htmlspecialchars($supplier['Supplier_Name']); ?></strong>
                            <?php if ($supplier['Address']): ?>
                                <br><small>📍 <?php echo htmlspecialchars($supplier['Address']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($supplier['Contact_Person']); ?></td>
                        <td><?php echo htmlspecialchars($supplier['Phone']); ?></td>
                        <td><?php echo htmlspecialchars($supplier['Email']); ?></td>
                        <td>
                            <span class="badge <?php echo $supplier['Product_Count'] > 0 ? 'badge-primary' : 'badge-secondary'; ?>">
                                <?php echo $supplier['Product_Count']; ?> products
                            </span>
                        </td>
                        <td>
                            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                <a href="edit_supplier.php?id=<?php echo $supplier['supplier_ID']; ?>" 
                                   class="btn btn-info btn-sm">✏️ Edit</a>
                                <a href="?delete=<?php echo $supplier['supplier_ID']; ?>" 
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Are you sure you want to delete <?php echo htmlspecialchars($supplier['Supplier_Name']); ?>?')">
                                   🗑️ Delete
                                </a>
                                <a href="supplier_products.php?id=<?php echo $supplier['supplier_ID']; ?>" 
                                   class="btn btn-success btn-sm">📦 Products</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($suppliers)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 2rem; color: var(--gray);">
                            🏢 No suppliers found. Add your first supplier above!
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Supplier Statistics -->
    <div class="card-grid">
        <div class="card">
            <div class="card-header">
                <h3>📊 Supplier Statistics</h3>
            </div>
            <div class="card-body">
                <?php
                $total_suppliers = count($suppliers);
                $suppliers_with_products = array_filter($suppliers, function($s) { return $s['Product_Count'] > 0; });
                $active_suppliers = count($suppliers_with_products);
                ?>
                <div style="display: grid; gap: 1rem;">
                    <div style="display: flex; justify-content: between; align-items: center;">
                        <span>Total Suppliers:</span>
                        <strong><?php echo $total_suppliers; ?></strong>
                    </div>
                    <div style="display: flex; justify-content: between; align-items: center;">
                        <span>Active Suppliers (with products):</span>
                        <strong><?php echo $active_suppliers; ?></strong>
                    </div>
                    <div style="display: flex; justify-content: between; align-items: center;">
                        <span>Inactive Suppliers:</span>
                        <strong><?php echo $total_suppliers - $active_suppliers; ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>💡 Quick Actions</h3>
            </div>
            <div class="card-body">
                <div style="display: grid; gap: 0.5rem;">
                    <a href="products.php" class="btn btn-info btn-sm">📦 Manage Products</a>
                    <a href="reports.php?report_type=inventory" class="btn btn-info btn-sm">📊 Inventory Report</a>
                    <button onclick="document.querySelector('form').scrollIntoView()" class="btn btn-success btn-sm">
                        ➕ Add Another Supplier
                    </button>
                </div>
            </div>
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