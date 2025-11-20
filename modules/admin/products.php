<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/header.php';
redirectIfNotLoggedIn();
checkRole('admin');

// Handle product actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_product'])) {
        $name = $_POST['product_name'];
        $description = $_POST['description'];
        $category = $_POST['category'];
        $price = $_POST['unit_price'];
        $quantity = $_POST['quantity_available'];
        $supplier_id = $_POST['supplier_id'];
        
        $sql = "INSERT INTO Product (Product_Name, Description, Category, Unit_Price, Quantity_Available, Supplier_ID) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $description, $category, $price, $quantity, $supplier_id]);
        
        logAction($pdo, $_SESSION['user_id'], 'admin', "Added product: $name");
        $success = "Product added successfully!";
    }
    
    if (isset($_POST['update_product'])) {
        $product_id = $_POST['product_id'];
        $name = $_POST['product_name'];
        $description = $_POST['description'];
        $category = $_POST['category'];
        $price = $_POST['unit_price'];
        $quantity = $_POST['quantity_available'];
        
        $sql = "UPDATE Product SET Product_Name=?, Description=?, Category=?, Unit_Price=?, Quantity_Available=? 
                WHERE Product_ID=?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $description, $category, $price, $quantity, $product_id]);
        
        logAction($pdo, $_SESSION['user_id'], 'admin', "Updated product: $name");
        $success = "Product updated successfully!";
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $product_id = $_GET['delete'];
    $sql = "DELETE FROM Product WHERE Product_ID=?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$product_id]);
    
    logAction($pdo, $_SESSION['user_id'], 'admin', "Deleted product ID: $product_id");
    $success = "Product deleted successfully!";
}

// Get suppliers for dropdown
$suppliers = $pdo->query("SELECT * FROM Supplier")->fetchAll();
$products = $pdo->query("SELECT p.*, s.Supplier_Name FROM Product p LEFT JOIN Supplier s ON p.Supplier_ID = s.Supplier_ID")->fetchAll();


?>

<div class="container main-content">
    <div class="page-header">
        <h1>Product Management</h1>
        <p>Manage your warehouse products, inventory, and suppliers</p>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <!-- Add Product Card -->
    <div class="table-container">
        <div class="table-header">
            <h2>Add New Product</h2>
        </div>
        <form method="POST" style="padding: 2rem;">
            <div class="form-row">
                <div class="form-group">
                    <label>Product Name:</label>
                    <input type="text" name="product_name" required placeholder="Enter product name">
                </div>
                <div class="form-group">
                    <label>Category:</label>
                    <select name="category" style="color: grey;">
                        <option>Select Category</option>
                        <option value="Electronics"> Electronics</option>
                        <option value="Mobile Phones"> Mobile phones</option>
                        <option value="Home Appliances"> Home appliances</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Unit Price (KSh):</label>
                    <input type="number" name="unit_price" step="0.01" required placeholder="0.00">
                </div>
                <div class="form-group">
                    <label>Quantity Available:</label>
                    <input type="number" name="quantity_available" required placeholder="0">
                </div>
                <div class="form-group">
                    <label>Supplier:</label>
                    <select name="supplier_id" style="color: grey;">
                        <option value="">Select Supplier</option>
                        <?php foreach ($suppliers as $supplier): ?>
                            <option value="<?php echo $supplier['supplier_ID']; ?>">
                                <?php echo $supplier['Supplier_Name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Description:</label>
                <textarea name="description" rows="3" placeholder="Enter product description..."></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" name="add_product" class="btn btn-success">
                    <span> Add Product</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Products List -->
    <div class="table-container">
        <div class="table-header">
            <h2>All Products</h2>
            <div class="search-box">
                <input type="text" id="searchProducts" placeholder=" Search products..." onkeyup="filterTable('productsTable', 'searchProducts')">
            </div>
        </div>
        <div class="table-responsive">
            <table class="table" id="productsTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Quantity</th>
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
                            $stock_class = 'badge-danger';
                        } elseif ($product['Quantity_Available'] < 10) {
                            $stock_class = 'badge-warning';
                        } else {
                            $stock_class = 'badge-success';
                        }
                    ?>
                    <tr>
                        <td><strong>#<?php echo $product['Product_ID']; ?></strong></td>
                        <td>
                            <div>
                                <strong><?php echo $product['Product_Name']; ?></strong>
                                <?php if ($product['Description']): ?>
                                    <br><small class="text-muted"><?php echo $product['Description']; ?></small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td><span class="badge badge-primary"><?php echo $product['Category']; ?></span></td>
                        <td><strong>KSh <?php echo number_format($product['Unit_Price'], 2); ?></strong></td>
                        <td>
                            <span class="badge <?php echo $stock_class; ?>">
                                <?php echo $product['Quantity_Available']; ?> units
                            </span>
                        </td>
                        <td><?php echo $product['Supplier_Name'] ?: 'No Supplier'; ?></td>
                        <td><strong>KSh <?php echo number_format($stock_value, 2); ?></strong></td>
                        <td>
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