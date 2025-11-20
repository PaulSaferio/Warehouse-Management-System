<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
redirectIfNotLoggedIn();
checkRole('admin');

$supplier_id = $_GET['id'] ?? null;

if (!$supplier_id) {
    header("Location: suppliers.php");
    exit();
}

// Get supplier details
$sql = "SELECT * FROM Supplier WHERE Supplier_ID = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$supplier_id]);
$supplier = $stmt->fetch();

if (!$supplier) {
    header("Location: suppliers.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_supplier'])) {
    $name = $_POST['supplier_name'];
    $contact_person = $_POST['contact_person'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $address = $_POST['address'];
    
    $sql = "UPDATE Supplier SET Supplier_Name=?, Contact_Person=?, Phone=?, Email=?, Address=? 
            WHERE Supplier_ID=?";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([$name, $contact_person, $phone, $email, $address, $supplier_id])) {
        logAction($pdo, $_SESSION['user_id'], 'admin', "Updated supplier: $name");
        $success = "Supplier updated successfully!";
        
        // Refresh supplier data
        $sql = "SELECT * FROM Supplier WHERE Supplier_ID = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$supplier_id]);
        $supplier = $stmt->fetch();
    } else {
        $error = "Failed to update supplier. Please try again.";
    }
}

// Get products from this supplier
$products_sql = "SELECT * FROM Product WHERE Supplier_ID = ?";
$products_stmt = $pdo->prepare($products_sql);
$products_stmt->execute([$supplier_id]);
$products = $products_stmt->fetchAll();

require_once '../../includes/header.php';
?>

<div class="container main-content">
    <div class="page-header">
        <h1>✏️ Edit Supplier</h1>
        <p>Update supplier information: <?php echo htmlspecialchars($supplier['Supplier_Name']); ?></p>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success">✅ <?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-error">❌ <?php echo $error; ?></div>
    <?php endif; ?>

    <div class="card-grid">
        <!-- Edit Supplier Form -->
        <div class="card">
            <div class="card-header">
                <h3>📝 Supplier Information</h3>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Supplier Name: *</label>
                            <input type="text" name="supplier_name" required 
                                   value="<?php echo htmlspecialchars($supplier['Supplier_Name']); ?>"
                                   placeholder="Enter supplier company name">
                        </div>
                        <div class="form-group">
                            <label>Contact Person: *</label>
                            <input type="text" name="contact_person" required 
                                   value="<?php echo htmlspecialchars($supplier['Contact_Person']); ?>"
                                   placeholder="Contact person name">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Phone: *</label>
                            <input type="text" name="phone" required 
                                   value="<?php echo htmlspecialchars($supplier['Phone']); ?>"
                                   placeholder="0712345678">
                        </div>
                        <div class="form-group">
                            <label>Email: *</label>
                            <input type="email" name="email" required 
                                   value="<?php echo htmlspecialchars($supplier['Email']); ?>"
                                   placeholder="supplier@example.com">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Address: *</label>
                        <textarea name="address" required placeholder="Supplier company address" rows="3"><?php echo htmlspecialchars($supplier['Address']); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="update_supplier" class="btn btn-success">
                            💾 Update Supplier
                        </button>
                        <a href="suppliers.php" class="btn btn-secondary">← Back to Suppliers</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Supplier Products -->
        <div class="card">
            <div class="card-header">
                <h3>📦 Supplier Products</h3>
                <span class="badge badge-primary"><?php echo count($products); ?> products</span>
            </div>
            <div class="card-body">
                <?php if (empty($products)): ?>
                    <p style="text-align: center; color: var(--gray); padding: 2rem;">
                        No products assigned to this supplier.
                    </p>
                <?php else: ?>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <table class="table" style="font-size: 0.9rem;">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($product['Product_Name']); ?></strong>
                                        <?php if ($product['Description']): ?>
                                            <br><small><?php echo htmlspecialchars($product['Description']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($product['Category']); ?></td>
                                    <td>KSh <?php echo number_format($product['Unit_Price'], 2); ?></td>
                                    <td>
                                        <span style="color: <?php echo $product['Quantity_Available'] < 10 ? 'var(--warning)' : 'var(--success)'; ?>">
                                            <?php echo $product['Quantity_Available']; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div style="margin-top: 1rem; text-align: center;">
                        <a href="products.php?supplier=<?php echo $supplier_id; ?>" class="btn btn-info btn-sm">
                            📦 View All Products
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Supplier Statistics -->
    <div class="table-container">
        <div class="table-header">
            <h3>📊 Supplier Details</h3>
        </div>
        <div style="padding: 1.5rem;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <div style="text-align: center; padding: 1rem; background: var(--light); border-radius: 8px;">
                    <div style="font-size: 1.5rem; font-weight: bold; color: var(--primary);">
                        <?php echo count($products); ?>
                    </div>
                    <div>Total Products</div>
                </div>
                
                <?php
                // Calculate total stock value for this supplier
                $stock_value_sql = "SELECT SUM(Unit_Price * Quantity_Available) as Total_Value 
                                   FROM Product 
                                   WHERE Supplier_ID = ?";
                $stock_value_stmt = $pdo->prepare($stock_value_sql);
                $stock_value_stmt->execute([$supplier_id]);
                $stock_value = $stock_value_stmt->fetchColumn();
                ?>
                
                <div style="text-align: center; padding: 1rem; background: var(--light); border-radius: 8px;">
                    <div style="font-size: 1.5rem; font-weight: bold; color: var(--success);">
                        KSh <?php echo number_format($stock_value ?: 0, 2); ?>
                    </div>
                    <div>Stock Value</div>
                </div>
                
                <?php
                // Calculate low stock items
                $low_stock_sql = "SELECT COUNT(*) as Low_Stock_Count 
                                 FROM Product 
                                 WHERE Supplier_ID = ? AND Quantity_Available < 10";
                $low_stock_stmt = $pdo->prepare($low_stock_sql);
                $low_stock_stmt->execute([$supplier_id]);
                $low_stock_count = $low_stock_stmt->fetchColumn();
                ?>
                
                <div style="text-align: center; padding: 1rem; background: var(--light); border-radius: 8px;">
                    <div style="font-size: 1.5rem; font-weight: bold; color: <?php echo $low_stock_count > 0 ? 'var(--warning)' : 'var(--success)'; ?>;">
                        <?php echo $low_stock_count; ?>
                    </div>
                    <div>Low Stock Items</div>
                </div>
                
                <div style="text-align: center; padding: 1rem; background: var(--light); border-radius: 8px;">
                    <div style="font-size: 1.5rem; font-weight: bold; color: var(--info);">
                        <?php echo $supplier_id; ?>
                    </div>
                    <div>Supplier ID</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Danger Zone -->
    <div class="table-container" style="border-left: 5px solid var(--danger);">
        <div class="table-header" style="background: var(--danger);">
            <h3>⚠️ Danger Zone</h3>
        </div>
        <div style="padding: 1.5rem;">
            <p><strong>Delete this supplier:</strong> This action cannot be undone. All products from this supplier will need to be reassigned.</p>
            
            <?php if (count($products) > 0): ?>
                <div class="alert alert-warning">
                    ⚠️ <strong>Warning:</strong> This supplier has <?php echo count($products); ?> products. 
                    You cannot delete a supplier that has products assigned to it.
                </div>
                <button class="btn btn-danger" disabled>
                    🗑️ Cannot Delete - Has Products
                </button>
            <?php else: ?>
                <a href="suppliers.php?delete=<?php echo $supplier_id; ?>" 
                   class="btn btn-danger"
                   onclick="return confirm('Are you sure you want to delete <?php echo htmlspecialchars($supplier['Supplier_Name']); ?>? This action cannot be undone.')">
                   🗑️ Delete Supplier
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>