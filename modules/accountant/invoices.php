<?php
require_once '../../includes/header.php';
require_once '../../config/database.php';
require_once '../../includes/auth.php';
redirectIfNotLoggedIn();

if ($_SESSION['role'] != 'accountant') {
    header("Location: ../../dashboard.php");
    exit();
}

// Handle invoice creation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_invoice'])) {
    $customer_id = $_POST['customer_id'];
    $products = $_POST['products'];
    $quantities = $_POST['quantities'];
    
    // Calculate total amount
    $total_amount = 0;
    for ($i = 0; $i < count($products); $i++) {
        if ($products[$i] && $quantities[$i] > 0) {
            $product = $pdo->prepare("SELECT Unit_Price FROM Product WHERE Product_ID = ?");
            $product->execute([$products[$i]]);
            $product_data = $product->fetch();
            $total_amount += $product_data['Unit_Price'] * $quantities[$i];
        }
    }
    
    // Create order
    $sql = "INSERT INTO `Order` (Customer_ID, Total_Amount, Status) VALUES (?, ?, 'Pending')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$customer_id, $total_amount]);
    $order_id = $pdo->lastInsertId();
    
    // Add order details
    for ($i = 0; $i < count($products); $i++) {
        if ($products[$i] && $quantities[$i] > 0) {
            $product = $pdo->prepare("SELECT Unit_Price FROM Product WHERE Product_ID = ?");
            $product->execute([$products[$i]]);
            $product_data = $product->fetch();
            
            $sql = "INSERT INTO Order_Details (Order_ID, Product_ID, Quantity, Price) VALUES (?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$order_id, $products[$i], $quantities[$i], $product_data['Unit_Price']]);
            
            // Update product quantity
            $update_sql = "UPDATE Product SET Quantity_Available = Quantity_Available - ? WHERE Product_ID = ?";
            $update_stmt = $pdo->prepare($update_sql);
            $update_stmt->execute([$quantities[$i], $products[$i]]);
        }
    }
    
    logAction($pdo, $_SESSION['user_id'], 'accountant', "Created invoice for Order #$order_id");
    $success = "Invoice created successfully! Order #$order_id";
}

// Get data for dropdowns
$customers = $pdo->query("SELECT * FROM Customer")->fetchAll();
$products = $pdo->query("SELECT * FROM Product WHERE Quantity_Available > 0")->fetchAll();
$invoices = $pdo->query("SELECT o.*, c.Name as Customer_Name 
                        FROM `Order` o 
                        JOIN Customer c ON o.Customer_ID = c.Customer_ID 
                        ORDER BY o.Order_Date DESC 
                        LIMIT 10")->fetchAll();
?>

<div class="container">
    <h1>Invoice Management</h1>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div class="table-container" style="margin-bottom: 2rem;">
        <h2>Create New Invoice</h2>
        <form method="POST" style="padding: 1rem;">
            <div class="form-group">
                <label>Customer:</label>
                <select name="customer_id" required>
                    <option value="">Select Customer</option>
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?php echo $customer['Customer_ID']; ?>">
                            <?php echo $customer['Name']; ?> - <?php echo $customer['Email']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <h4>Order Items</h4>
            <div id="orderItems">
                <div class="order-item" style="display: grid; grid-template-columns: 2fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                    <div class="form-group">
                        <label>Product:</label>
                        <select name="products[]" class="product-select" onchange="updatePrice(this)">
                            <option value="">Select Product</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?php echo $product['Product_ID']; ?>" data-price="<?php echo $product['Unit_Price']; ?>">
                                    <?php echo $product['Product_Name']; ?> - KSh <?php echo number_format($product['Unit_Price'], 2); ?> (Stock: <?php echo $product['Quantity_Available']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Quantity:</label>
                        <input type="number" name="quantities[]" min="1" value="1" onchange="calculateTotal()">
                    </div>
                </div>
            </div>
            
            <button type="button" onclick="addOrderItem()" class="btn" style="background: #17a2b8; margin-bottom: 1rem;">Add Another Item</button>
            
            <div class="form-group">
                <label>Total Amount:</label>
                <input type="text" id="totalAmount" readonly style="background: #f8f9fa; font-weight: bold; font-size: 1.2rem;" value="KSh 0.00">
            </div>
            
            <button type="submit" name="create_invoice" class="btn">Create Invoice</button>
        </form>
    </div>

    <div class="table-container">
        <h2>Recent Invoices</h2>
        <table class="table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Order Date</th>
                    <th>Total Amount</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($invoices as $invoice): ?>
                <tr>
                    <td>#<?php echo $invoice['Order_ID']; ?></td>
                    <td><?php echo $invoice['Customer_Name']; ?></td>
                    <td><?php echo date('M j, Y H:i', strtotime($invoice['Order_Date'])); ?></td>
                    <td>KSh <?php echo number_format($invoice['Total_Amount'], 2); ?></td>
                    <td>
                        <span class="status-<?php echo strtolower($invoice['Status']); ?>">
                            <?php echo $invoice['Status']; ?>
                        </span>
                    </td>
                    <td>
                        <a href="view_invoice.php?id=<?php echo $invoice['Order_ID']; ?>" class="btn" style="background: #17a2b8;">View</a>
                        <a href="print_invoice.php?id=<?php echo $invoice['Order_ID']; ?>" class="btn" style="background: #28a745;">Print</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function addOrderItem() {
    const orderItems = document.getElementById('orderItems');
    const newItem = document.createElement('div');
    newItem.className = 'order-item';
    newItem.style.cssText = 'display: grid; grid-template-columns: 2fr 1fr; gap: 1rem; margin-bottom: 1rem;';
    newItem.innerHTML = `
        <div class="form-group">
            <label>Product:</label>
            <select name="products[]" class="product-select" onchange="updatePrice(this)">
                <option value="">Select Product</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?php echo $product['Product_ID']; ?>" data-price="<?php echo $product['Unit_Price']; ?>">
                        <?php echo $product['Product_Name']; ?> - KSh <?php echo number_format($product['Unit_Price'], 2); ?> (Stock: <?php echo $product['Quantity_Available']; ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Quantity:</label>
            <input type="number" name="quantities[]" min="1" value="1" onchange="calculateTotal()">
        </div>
        <button type="button" onclick="this.parentElement.remove(); calculateTotal();" 
                style="grid-column: 1 / -1; background: #dc3545; color: white; border: none; padding: 0.5rem; border-radius: 5px; cursor: pointer;">
            Remove Item
        </button>
    `;
    orderItems.appendChild(newItem);
}

function calculateTotal() {
    let total = 0;
    const productSelects = document.querySelectorAll('.product-select');
    const quantityInputs = document.querySelectorAll('input[name="quantities[]"]');
    
    for (let i = 0; i < productSelects.length; i++) {
        const selectedOption = productSelects[i].options[productSelects[i].selectedIndex];
        if (selectedOption && selectedOption.value) {
            const price = parseFloat(selectedOption.getAttribute('data-price'));
            const quantity = parseInt(quantityInputs[i].value) || 0;
            total += price * quantity;
        }
    }
    
    document.getElementById('totalAmount').value = 'KSh ' + total.toFixed(2);
}

function updatePrice(select) {
    calculateTotal();
}
</script>

<?php require_once '../../includes/footer.php'; ?>