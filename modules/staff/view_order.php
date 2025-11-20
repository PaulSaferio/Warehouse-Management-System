<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
redirectIfNotLoggedIn();

if ($_SESSION['role'] != 'staff') {
    header("Location: ../../dashboard.php");
    exit();
}

$order_id = $_GET['id'] ?? null;

if (!$order_id) {
    header("Location: delivery_notes.php");
    exit();
}

// Get order details
$order_sql = "SELECT o.*, c.Name as Customer_Name, c.Email as Customer_Email, 
                     c.Phone as Customer_Phone, c.Address as Customer_Address
              FROM `Order` o 
              JOIN Customer c ON o.Customer_ID = c.Customer_ID 
              WHERE o.Order_ID = ?";
$order_stmt = $pdo->prepare($order_sql);
$order_stmt->execute([$order_id]);
$order = $order_stmt->fetch();

if (!$order) {
    header("Location: delivery_notes.php");
    exit();
}

// Get order items with stock information
$items_sql = "SELECT od.*, p.Product_Name, p.Description, p.Quantity_Available as Stock_Quantity
              FROM Order_Details od 
              JOIN Product p ON od.Product_ID = p.Product_ID 
              WHERE od.Order_ID = ?";
$items_stmt = $pdo->prepare($items_sql);
$items_stmt->execute([$order_id]);
$order_items = $items_stmt->fetchAll();

// Check if all items are in stock
$all_in_stock = true;
foreach ($order_items as $item) {
    if ($item['Stock_Quantity'] < $item['Quantity']) {
        $all_in_stock = false;
        break;
    }
}

require_once '../../includes/header.php';
?>

<div class="container main-content">
    <div class="page-header">
        <h1>📦 Order Details #<?php echo $order_id; ?></h1>
        <p>Review order before creating delivery note</p>
    </div>

    <div class="card-grid">
        <!-- Order Information -->
        <div class="card">
            <div class="card-header">
                <h3>📋 Order Information</h3>
            </div>
            <div class="card-body">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div>
                        <strong>Order ID:</strong><br>
                        #<?php echo $order['Order_ID']; ?>
                    </div>
                    <div>
                        <strong>Order Date:</strong><br>
                        <?php echo date('F j, Y g:i A', strtotime($order['Order_Date'])); ?>
                    </div>
                    <div>
                        <strong>Assigned Logistics:</strong><br>
                        <?php if ($order['Assigned_Logistics']): ?>
                            <span class="badge badge-success"><?php echo htmlspecialchars($order['Assigned_Logistics']); ?></span>
                        <?php else: ?>
                            <span class="badge badge-warning">Not Assigned</span>
                            <br><small>Contact accountant for assignment</small>
                        <?php endif; ?>
                    </div>
                    <div>
                        <strong>Status:</strong><br>
                        <span class="status-<?php echo strtolower($order['Status']); ?>">
                            <?php echo $order['Status']; ?>
                        </span>
                    </div>
                    <div>
                        <strong>Total Amount:</strong><br>
                        <span style="font-size: 1.2rem; font-weight: bold; color: var(--primary);">
                            KSh <?php echo number_format($order['Total_Amount'], 2); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Customer Information -->
        <div class="card">
            <div class="card-header">
                <h3>👤 Customer Information</h3>
            </div>
            <div class="card-body">
                <p><strong>Name:</strong> <?php echo htmlspecialchars($order['Customer_Name']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($order['Customer_Email']); ?></p>
                <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['Customer_Phone']); ?></p>
                <p><strong>Delivery Address:</strong> <?php echo htmlspecialchars($order['Customer_Address']); ?></p>
            </div>
        </div>

        <!-- Stock Availability -->
        <div class="card">
            <div class="card-header">
                <h3>📊 Stock Status</h3>
            </div>
            <div class="card-body">
                <?php if ($all_in_stock): ?>
                    <div style="color: var(--success); font-weight: bold; font-size: 1.1rem;">
                        ✅ All items are in stock and ready for delivery
                    </div>
                <?php else: ?>
                    <div style="color: var(--warning); font-weight: bold; font-size: 1.1rem;">
                        ⚠️ Some items have low stock - check availability
                    </div>
                <?php endif; ?>
                
                <div style="margin-top: 1rem;">
                    <strong>Quick Check:</strong>
                    <ul style="margin-top: 0.5rem;">
                        <li>Total Items: <?php echo count($order_items); ?></li>
                        <li>Items in Stock: 
                            <?php 
                            $in_stock_count = 0;
                            foreach ($order_items as $item) {
                                if ($item['Stock_Quantity'] >= $item['Quantity']) {
                                    $in_stock_count++;
                                }
                            }
                            echo "$in_stock_count/" . count($order_items);
                            ?>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Order Items with Stock Check -->
    <div class="table-container">
        <div class="table-header">
            <h3>🛒 Order Items & Stock Availability</h3>
        </div>
        <table class="table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Description</th>
                    <th>Ordered Qty</th>
                    <th>Available Stock</th>
                    <th>Status</th>
                    <th>Unit Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $subtotal = 0;
                foreach ($order_items as $item): 
                    $item_total = $item['Quantity'] * $item['Price'];
                    $subtotal += $item_total;
                    $has_sufficient_stock = ($item['Stock_Quantity'] >= $item['Quantity']);
                ?>
                <tr>
                    <td>
                        <strong><?php echo htmlspecialchars($item['Product_Name']); ?></strong>
                    </td>
                    <td><?php echo htmlspecialchars($item['Description'] ?? 'No description'); ?></td>
                    <td><?php echo $item['Quantity']; ?></td>
                    <td>
                        <span style="color: <?php echo $item['Stock_Quantity'] < 10 ? 'var(--warning)' : 'var(--success)'; ?>">
                            <?php echo $item['Stock_Quantity']; ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($has_sufficient_stock): ?>
                            <span class="status-delivered">✅ In Stock</span>
                        <?php else: ?>
                            <span class="status-pending">❌ Low Stock</span>
                            <br><small>Short by: <?php echo $item['Quantity'] - $item['Stock_Quantity']; ?></small>
                        <?php endif; ?>
                    </td>
                    <td>KSh <?php echo number_format($item['Price'], 2); ?></td>
                    <td><strong>KSh <?php echo number_format($item_total, 2); ?></strong></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="6" style="text-align: right; font-weight: bold;">Subtotal:</td>
                    <td style="font-weight: bold;">KSh <?php echo number_format($subtotal, 2); ?></td>
                </tr>
                <tr>
                    <td colspan="6" style="text-align: right; font-weight: bold;">Total Amount:</td>
                    <td style="font-size: 1.1rem; font-weight: bold; color: var(--primary);">
                        KSh <?php echo number_format($order['Total_Amount'], 2); ?>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Actions -->
    <div class="form-actions">
        <?php if ($all_in_stock && $order['Status'] == 'Pending'): ?>
            <a href="delivery_notes.php?create_dn=<?php echo $order_id; ?>" 
               class="btn btn-success"
               onclick="return confirm('Create delivery note for Order #<?php echo $order_id; ?>?')">
               📝 Create Delivery Note
            </a>
        <?php elseif (!$all_in_stock): ?>
            <div class="alert alert-warning">
                ⚠️ <strong>Cannot create delivery note:</strong> Some items are out of stock. 
                Please update inventory first.
            </div>
            <a href="inventory.php" class="btn btn-warning">📋 Update Inventory</a>
        <?php elseif ($order['Status'] != 'Pending'): ?>
            <div class="alert alert-info">
                ℹ️ <strong>Order already processed:</strong> This order is currently "<?php echo $order['Status']; ?>"
            </div>
        <?php endif; ?>
        
        <a href="delivery_notes.php" class="btn btn-secondary">← Back to Delivery Notes</a>
        
        <?php if ($_SESSION['role'] == 'admin'): ?>
            <a href="../admin/edit_order.php?id=<?php echo $order_id; ?>" class="btn btn-info">
                ✏️ Edit Order (Admin)
            </a>
        <?php endif; ?>
    </div>

    <!-- Delivery Instructions -->
    <div class="table-container">
        <div class="table-header">
            <h3>🚚 Delivery Preparation Notes</h3>
        </div>
        <div style="padding: 1.5rem;">
            <div class="form-group">
                <label><strong>Special Instructions:</strong></label>
                <textarea placeholder="Add any special handling instructions, packaging requirements, or delivery notes..." 
                         style="width: 100%; padding: 1rem; border: 1px solid var(--border); border-radius: 5px;"
                         rows="3"></textarea>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 1rem;">
                <div>
                    <strong>Packing Checklist:</strong>
                    <ul style="margin-top: 0.5rem;">
                        <li>✅ Verify all items are correct</li>
                        <li>✅ Check product conditions</li>
                        <li>✅ Include invoice copy</li>
                        <li>✅ Secure packaging</li>
                    </ul>
                </div>
                <div>
                    <strong>Next Steps:</strong>
                    <ul style="margin-top: 0.5rem;">
                        <li>1. Create delivery note</li>
                        <li>2. Assign to logistics</li>
                        <li>3. Prepare for pickup</li>
                        <li>4. Update inventory</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>