<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
redirectIfNotLoggedIn();
checkRole('admin');

$product_id = $_GET['id'] ?? null;

if (!$product_id) {
    header("Location: products.php");
    exit();
}

// Get product details
$sql = "SELECT p.*, s.Supplier_Name 
        FROM Product p 
        LEFT JOIN Supplier s ON p.Supplier_ID = s.Supplier_ID 
        WHERE p.Product_ID = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    header("Location: products.php");
    exit();
}

// Get suppliers for dropdown
$suppliers = $pdo->query("SELECT * FROM Supplier ORDER BY Supplier_Name")->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_product'])) {
    $name = $_POST['product_name'];
    $description = $_POST['description'];
    $category = $_POST['category'];
    $price = $_POST['unit_price'];
    $quantity = $_POST['quantity_available'];
    $supplier_id = $_POST['supplier_id'];
    
    $sql = "UPDATE Product SET Product_Name=?, Description=?, Category=?, Unit_Price=?, Quantity_Available=?, Supplier_ID=? 
            WHERE Product_ID=?";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([$name, $description, $category, $price, $quantity, $supplier_id, $product_id])) {
        logAction($pdo, $_SESSION['user_id'], 'admin', "Updated product: $name");
        $success = "Product updated successfully!";
        
        // Refresh product data
        $sql = "SELECT p.*, s.Supplier_Name FROM Product p LEFT JOIN Supplier s ON p.Supplier_ID = s.Supplier_ID WHERE p.Product_ID = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
    } else {
        $error = "Failed to update product. Please try again.";
    }
}

// Get product sales history
$sales_sql = "SELECT od.Quantity, od.Price, o.Order_Date, c.Name as Customer_Name
              FROM Order_Details od
              JOIN `Order` o ON od.Order_ID = o.Order_ID
              JOIN Customer c ON o.Customer_ID = c.Customer_ID
              WHERE od.Product_ID = ?
              ORDER BY o.Order_Date DESC
              LIMIT 10";
$sales_stmt = $pdo->prepare($sales_sql);
$sales_stmt->execute([$product_id]);
$sales_history = $sales_stmt->fetchAll();

require_once '../../includes/header.php';
?>

<div class="container main-content">
    <div class="page-header">
        <h1>✏️ Edit Product</h1>
        <p>Update product information: <?php echo htmlspecialchars($product['Product_Name']); ?></p>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success">✅ <?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-error">❌ <?php echo $error; ?></div>
    <?php endif; ?>

    <div class="card-grid">
        <!-- Edit Product Form -->
        <div class="card">
            <div class="card-header">
                <h3>📝 Product Information</h3>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Product Name: *</label>
                            <input type="text" name="product_name" required 
                                   value="<?php echo htmlspecialchars($product['Product_Name']); ?>"
                                   placeholder="Enter product name">
                        </div>
                        <div class="form-group">
                            <label>Category: *</label>
                            <input type="text" name="category" required 
                                   value="<?php echo htmlspecialchars($product['Category']); ?>"
                                   placeholder="e.g., Electronics, Appliances">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Unit Price (KSh): *</label>
                            <input type="number" name="unit_price" step="0.01" required 
                                   value="<?php echo $product['Unit_Price']; ?>"
                                   placeholder="0.00">
                        </div>
                        <div class="form-group">
                            <label>Quantity Available: *</label>
                            <input type="number" name="quantity_available" required 
                                   value="<?php echo $product['Quantity_Available']; ?>"
                                   placeholder="0" min="0">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Supplier: *</label>
                            <select name="supplier_id" required>
                                <option value="">Select Supplier</option>
                                <?php foreach ($suppliers as $supplier): ?>
                                    <option value="<?php echo $supplier['supplier_ID']; ?>" 
                                        <?php echo $supplier['supplier_ID'] == $product['Supplier_ID'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($supplier['Supplier_Name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Current Supplier:</label>
                            <input type="text" value="<?php echo htmlspecialchars($product['Supplier_Name'] ?: 'No Supplier'); ?>" 
                                   readonly style="background: #f8f9fa;">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Description:</label>
                        <textarea name="description" placeholder="Enter product description..." rows="3"><?php echo htmlspecialchars($product['Description'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="update_product" class="btn btn-success">
                            💾 Update Product
                        </button>
                        <a href="products.php" class="btn btn-secondary">← Back to Products</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Product Statistics -->
        <div class="card">
            <div class="card-header">
                <h3>📊 Product Statistics</h3>
            </div>
            <div class="card-body">
                <?php
                // Calculate total sales
                $total_sales_sql = "SELECT SUM(od.Quantity) as Total_Sold, SUM(od.Quantity * od.Price) as Total_Revenue
                                   FROM Order_Details od
                                   WHERE od.Product_ID = ?";
                $total_sales_stmt = $pdo->prepare($total_sales_sql);
                $total_sales_stmt->execute([$product_id]);
                $sales_data = $total_sales_stmt->fetch();
                
                $stock_value = $product['Unit_Price'] * $product['Quantity_Available'];
                $stock_status = '';
                $stock_color = '';
                
                if ($product['Quantity_Available'] == 0) {
                    $stock_status = 'Out of Stock';
                    $stock_color = 'var(--danger)';
                } elseif ($product['Quantity_Available'] < 10) {
                    $stock_status = 'Low Stock';
                    $stock_color = 'var(--warning)';
                } else {
                    $stock_status = 'In Stock';
                    $stock_color = 'var(--success)';
                }
                ?>
                
                <div style="display: grid; gap: 1rem;">
                    <div style="display: flex; justify-content: between; align-items: center;">
                        <span>Current Stock:</span>
                        <strong style="color: <?php echo $stock_color; ?>">
                            <?php echo $product['Quantity_Available']; ?> units
                        </strong>
                    </div>
                    <div style="display: flex; justify-content: between; align-items: center;">
                        <span>Stock Status:</span>
                        <strong style="color: <?php echo $stock_color; ?>">
                            <?php echo $stock_status; ?>
                        </strong>
                    </div>
                    <div style="display: flex; justify-content: between; align-items: center;">
                        <span>Stock Value:</span>
                        <strong>KSh <?php echo number_format($stock_value, 2); ?></strong>
                    </div>
                    <div style="display: flex; justify-content: between; align-items: center;">
                        <span>Total Sold:</span>
                        <strong><?php echo $sales_data['Total_Sold'] ?: 0; ?> units</strong>
                    </div>
                    <div style="display: flex; justify-content: between; align-items: center;">
                        <span>Total Revenue:</span>
                        <strong>KSh <?php echo number_format($sales_data['Total_Revenue'] ?: 0, 2); ?></strong>
                    </div>
                    <div style="display: flex; justify-content: between; align-items: center;">
                        <span>Product ID:</span>
                        <strong>#<?php echo $product_id; ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sales History -->
    <div class="table-container">
        <div class="table-header">
            <h3>📈 Recent Sales History</h3>
        </div>
        <?php if (empty($sales_history)): ?>
            <div style="padding: 2rem; text-align: center; color: var(--gray);">
                <p>No sales history found for this product.</p>
            </div>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sales_history as $sale): ?>
                    <tr>
                        <td><?php echo date('M j, Y', strtotime($sale['Order_Date'])); ?></td>
                        <td><?php echo htmlspecialchars($sale['Customer_Name']); ?></td>
                        <td><?php echo $sale['Quantity']; ?></td>
                        <td>KSh <?php echo number_format($sale['Price'], 2); ?></td>
                        <td><strong>KSh <?php echo number_format($sale['Quantity'] * $sale['Price'], 2); ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Danger Zone -->
    <div class="table-container" style="border-left: 5px solid var(--danger);">
        <div class="table-header" style="background: var(--danger);">
            <h3>⚠️ Danger Zone</h3>
        </div>
        <div style="padding: 1.5rem;">
            <p><strong>Delete this product:</strong> This action cannot be undone. This product will be removed from all orders and reports.</p>
            
            <?php
            // Check if product has sales history
            $has_sales = $sales_data['Total_Sold'] > 0;
            ?>
            
            <?php if ($has_sales): ?>
                <div class="alert alert-warning">
                    ⚠️ <strong>Warning:</strong> This product has sales history. 
                    Deleting it may affect historical reports.
                </div>
            <?php endif; ?>
            
            <a href="products.php?delete=<?php echo $product_id; ?>" 
               class="btn btn-danger"
               onclick="return confirm('Are you sure you want to delete <?php echo htmlspecialchars($product['Product_Name']); ?>? This action cannot be undone.')">
               🗑️ Delete Product
            </a>
            
            <div style="margin-top: 1rem; font-size: 0.9rem; color: var(--gray);">
                <strong>Note:</strong> 
                <?php if ($has_sales): ?>
                    Product has <?php echo $sales_data['Total_Sold']; ?> sales. Historical data will be preserved but product details will be lost.
                <?php else: ?>
                    Product has no sales history. Safe to delete.
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Real-time stock value calculation
document.addEventListener('DOMContentLoaded', function() {
    const unitPriceInput = document.querySelector('input[name="unit_price"]');
    const quantityInput = document.querySelector('input[name="quantity_available"]');
    
    function updateStockValue() {
        const unitPrice = parseFloat(unitPriceInput.value) || 0;
        const quantity = parseInt(quantityInput.value) || 0;
        const stockValue = unitPrice * quantity;
        
        // You could update a display element here if needed
        console.log('Stock Value: KSh', stockValue.toFixed(2));
    }
    
    unitPriceInput.addEventListener('input', updateStockValue);
    quantityInput.addEventListener('input', updateStockValue);
});
</script>

<?php require_once '../../includes/footer.php'; ?>