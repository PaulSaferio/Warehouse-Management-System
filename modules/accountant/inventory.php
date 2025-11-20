<?php
require_once '../../includes/header.php';
require_once '../../config/database.php';
require_once '../../includes/auth.php';
redirectIfNotLoggedIn();

if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'accountant') {
    header("Location: ../../dashboard.php");
    exit();
}

// Get inventory data
$products = $pdo->query("SELECT p.*, s.Supplier_Name 
                        FROM Product p 
                        LEFT JOIN Supplier s ON p.Supplier_ID = s.Supplier_ID 
                        ORDER BY p.Quantity_Available ASC")->fetchAll();

// Handle stock update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_stock'])) {
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'];
    
    $sql = "UPDATE Product SET Quantity_Available = ? WHERE Product_ID = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$quantity, $product_id]);
    
    logAction($pdo, $_SESSION['user_id'], 'staff', "Updated stock for product ID: $product_id to $quantity");
    $success = "Stock updated successfully!";
}
?>

<div class="container">
    <h1>Inventory Management</h1>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div class="stats-grid" style="margin-bottom: 2rem;">
        <?php
        $total_products = $pdo->query("SELECT COUNT(*) FROM Product")->fetchColumn();
        $low_stock = $pdo->query("SELECT COUNT(*) FROM Product WHERE Quantity_Available < 10")->fetchColumn();
        $out_of_stock = $pdo->query("SELECT COUNT(*) FROM Product WHERE Quantity_Available = 0")->fetchColumn();
        $total_value = $pdo->query("SELECT SUM(Unit_Price * Quantity_Available) FROM Product")->fetchColumn();
        ?>
        
        <div class="stat-card">
            <h3><?php echo $total_products; ?></h3>
            <p>Total Products</p>
        </div>
        <div class="stat-card">
            <h3 style="color: orange;"><?php echo $low_stock; ?></h3>
            <p>Low Stock Items</p>
        </div>
        <div class="stat-card">
            <h3 style="color: red;"><?php echo $out_of_stock; ?></h3>
            <p>Out of Stock</p>
        </div>
        <div class="stat-card">
            <h3>KSh <?php echo number_format($total_value ?: 0, 2); ?></h3>
            <p>Total Inventory Value</p>
        </div>
    </div>

    <div class="table-container">
        <h2>Product Inventory</h2>
        <table class="table">
            <thead>
                <tr>
                    <th>Product ID</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Current Stock</th>
                    <th>Unit Price</th>
                    <th>Supplier</th>
                    <th>Stock Value</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): 
                    $stock_value = $product['Unit_Price'] * $product['Quantity_Available'];
                    $stock_class = '';
                    if ($product['Quantity_Available'] == 0) {
                        $stock_class = 'status-pending';
                    } elseif ($product['Quantity_Available'] < 10) {
                        $stock_class = 'status-processing';
                    }
                ?>
                <tr>
                    <td><?php echo $product['Product_ID']; ?></td>
                    <td><?php echo $product['Product_Name']; ?></td>
                    <td><?php echo $product['Category']; ?></td>
                    <td class="<?php echo $stock_class; ?>">
                        <?php echo $product['Quantity_Available']; ?>
                    </td>
                    <td>KSh <?php echo number_format($product['Unit_Price'], 2); ?></td>
                    <td><?php echo $product['Supplier_Name']; ?></td>
                    <td>KSh <?php echo number_format($stock_value, 2); ?></td>
                    <td>
                        <button onclick="openStockModal(<?php echo $product['Product_ID']; ?>, '<?php echo $product['Product_Name']; ?>', <?php echo $product['Quantity_Available']; ?>)" 
                                class="btn" style="background: #28a745;">
                            Update Stock
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Stock Update Modal -->
<div id="stockModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center;">
    <div style="background: white; padding: 2rem; border-radius: 10px; width: 400px;">
        <h3>Update Stock Level</h3>
        <form method="POST" id="stockForm">
            <input type="hidden" name="product_id" id="modalProductId">
            <div class="form-group">
                <label>Product:</label>
                <input type="text" id="modalProductName" readonly style="background: #f8f9fa;">
            </div>
            <div class="form-group">
                <label>New Quantity:</label>
                <input type="number" name="quantity" id="modalQuantity" required min="0">
            </div>
            <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                <button type="submit" name="update_stock" class="btn">Update Stock</button>
                <button type="button" onclick="closeStockModal()" class="btn" style="background: #6c757d;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openStockModal(productId, productName, currentQuantity) {
    document.getElementById('modalProductId').value = productId;
    document.getElementById('modalProductName').value = productName;
    document.getElementById('modalQuantity').value = currentQuantity;
    document.getElementById('stockModal').style.display = 'flex';
}

function closeStockModal() {
    document.getElementById('stockModal').style.display = 'none';
}

// Close modal when clicking outside
document.getElementById('stockModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeStockModal();
    }
});
</script>

<?php require_once '../../includes/footer.php'; ?>