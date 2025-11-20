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
$supplier_sql = "SELECT * FROM Supplier WHERE Supplier_ID = ?";
$supplier_stmt = $pdo->prepare($supplier_sql);
$supplier_stmt->execute([$supplier_id]);
$supplier = $supplier_stmt->fetch();

if (!$supplier) {
    header("Location: suppliers.php");
    exit();
}

// Get products from this supplier
$products_sql = "SELECT * FROM Product WHERE Supplier_ID = ? ORDER BY Product_Name";
$products_stmt = $pdo->prepare($products_sql);
$products_stmt->execute([$supplier_id]);
$products = $products_stmt->fetchAll();

require_once '../../includes/header.php';
?>

<div class="container main-content">
    <div class="page-header">
        <h1>📦 Products from <?php echo htmlspecialchars($supplier['Supplier_Name']); ?></h1>
        <p>All products supplied by this vendor</p>
    </div>

    <div class="stats-grid" style="margin-bottom: 2rem;">
        <div class="stat-card">
            <h3><?php echo count($products); ?></h3>
            <p>Total Products</p>
        </div>
        <?php
        $total_stock = array_sum(array_column($products, 'Quantity_Available'));
        $total_value = 0;
        foreach ($products as $product) {
            $total_value += $product['Unit_Price'] * $product['Quantity_Available'];
        }
        ?>
        <div class="stat-card">
            <h3><?php echo $total_stock; ?></h3>
            <p>Total Stock</p>
        </div>
        <div class="stat-card">
            <h3>KSh <?php echo number_format($total_value, 2); ?></h3>
            <p>Stock Value</p>
        </div>
    </div>

    <!-- Products Table -->
    <div class="table-container">
        <div class="table-header">
            <h2>📋 All Products</h2>
        </div>
        <?php if (empty($products)): ?>
            <div style="padding: 3rem; text-align: center; color: var(--gray);">
                <h3>📭 No Products Found</h3>
                <p>This supplier doesn't have any products assigned yet.</p>
                <a href="products.php" class="btn btn-success">➕ Add Products</a>
            </div>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Product ID</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Unit Price</th>
                        <th>Stock</th>
                        <th>Stock Value</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): 
                        $stock_value = $product['Unit_Price'] * $product['Quantity_Available'];
                    ?>
                    <tr>
                        <td>#<?php echo $product['Product_ID']; ?></td>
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
                        <td>KSh <?php echo number_format($stock_value, 2); ?></td>
                        <td>
                            <a href="edit_product.php?id=<?php echo $product['Product_ID']; ?>" 
                               class="btn btn-info btn-sm">✏️ Edit</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <a href="suppliers.php" class="btn btn-secondary">← Back to Suppliers</a>
        <a href="edit_supplier.php?id=<?php echo $supplier_id; ?>" class="btn btn-info">✏️ Edit Supplier</a>
        <a href="products.php" class="btn btn-success">📦 Manage All Products</a>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>