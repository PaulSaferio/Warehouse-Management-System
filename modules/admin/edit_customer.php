<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
redirectIfNotLoggedIn();
checkRole('admin');

$customer_id = $_GET['id'] ?? null;

if (!$customer_id) {
    header("Location: customers.php");
    exit();
}

// Get customer details
$sql = "SELECT * FROM Customer WHERE Customer_ID = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$customer_id]);
$customer = $stmt->fetch();

if (!$customer) {
    header("Location: customers.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_customer'])) {
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $address = $_POST['address'];
    
    $sql = "UPDATE Customer SET Name=?, Phone=?, Email=?, Address=? WHERE Customer_ID=?";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([$name, $phone, $email, $address, $customer_id])) {
        logAction($pdo, $_SESSION['user_id'], 'admin', "Updated customer: $name");
        $success = "Customer updated successfully!";
        
        // Refresh customer data
        $stmt->execute([$customer_id]);
        $customer = $stmt->fetch();
    } else {
        $error = "Failed to update customer. Please try again.";
    }
}

// Get customer order history
$orders_sql = "SELECT o.*, COUNT(od.Product_ID) as Items_Count
               FROM `Order` o
               LEFT JOIN Order_Details od ON o.Order_ID = od.Order_ID
               WHERE o.Customer_ID = ?
               GROUP BY o.Order_ID
               ORDER BY o.Order_Date DESC
               LIMIT 10";
$orders_stmt = $pdo->prepare($orders_sql);
$orders_stmt->execute([$customer_id]);
$customer_orders = $orders_stmt->fetchAll();

// Get customer statistics
$stats_sql = "SELECT 
                COUNT(*) as Total_Orders,
                SUM(CASE WHEN Status = 'Delivered' THEN 1 ELSE 0 END) as Delivered_Orders,
                SUM(CASE WHEN Status = 'Pending' THEN 1 ELSE 0 END) as Pending_Orders,
                SUM(CASE WHEN Status = 'Delivered' THEN Total_Amount ELSE 0 END) as Total_Spent,
                AVG(CASE WHEN Status = 'Delivered' THEN Total_Amount ELSE NULL END) as Avg_Order_Value,
                MAX(Order_Date) as Last_Order_Date
              FROM `Order`
              WHERE Customer_ID = ?";
$stats_stmt = $pdo->prepare($stats_sql);
$stats_stmt->execute([$customer_id]);
$customer_stats = $stats_stmt->fetch();

require_once '../../includes/header.php';
?>

<div class="container main-content">
    <div class="page-header">
        <h1>✏️ Edit Customer</h1>
        <p>Update customer information: <?php echo htmlspecialchars($customer['Name']); ?></p>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success">✅ <?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-error">❌ <?php echo $error; ?></div>
    <?php endif; ?>

    <div class="card-grid">
        <!-- Edit Customer Form -->
        <div class="card">
            <div class="card-header">
                <h3>📝 Customer Information</h3>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Customer Name: *</label>
                            <input type="text" name="name" required 
                                   value="<?php echo htmlspecialchars($customer['Name']); ?>"
                                   placeholder="Enter customer name">
                        </div>
                        <div class="form-group">
                            <label>Phone: *</label>
                            <input type="text" name="phone" required 
                                   value="<?php echo htmlspecialchars($customer['Phone']); ?>"
                                   placeholder="0712345678">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Email: *</label>
                            <input type="email" name="email" required 
                                   value="<?php echo htmlspecialchars($customer['Email']); ?>"
                                   placeholder="customer@example.com">
                        </div>
                        <div class="form-group">
                            <label>Customer ID:</label>
                            <input type="text" value="#<?php echo $customer_id; ?>" readonly 
                                   style="background: #f8f9fa; cursor: not-allowed;">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Address: *</label>
                        <textarea name="address" required placeholder="Customer address" rows="3"><?php echo htmlspecialchars($customer['Address']); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="update_customer" class="btn btn-success">
                            💾 Update Customer
                        </button>
                        <a href="customers.php" class="btn btn-secondary">← Back to Customers</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Customer Statistics -->
        <div class="card">
            <div class="card-header">
                <h3>📊 Customer Statistics</h3>
            </div>
            <div class="card-body">
                <?php if ($customer_stats['Total_Orders'] > 0): ?>
                    <div style="display: grid; gap: 1rem;">
                        <div style="display: flex; justify-content: between; align-items: center;">
                            <span>Total Orders:</span>
                            <strong><?php echo $customer_stats['Total_Orders']; ?></strong>
                        </div>
                        <div style="display: flex; justify-content: between; align-items: center;">
                            <span>Delivered Orders:</span>
                            <strong style="color: var(--success);"><?php echo $customer_stats['Delivered_Orders']; ?></strong>
                        </div>
                        <div style="display: flex; justify-content: between; align-items: center;">
                            <span>Pending Orders:</span>
                            <strong style="color: var(--warning);"><?php echo $customer_stats['Pending_Orders']; ?></strong>
                        </div>
                        <div style="display: flex; justify-content: between; align-items: center;">
                            <span>Total Spent:</span>
                            <strong style="color: var(--primary);">
                                KSh <?php echo number_format($customer_stats['Total_Spent'] ?: 0, 2); ?>
                            </strong>
                        </div>
                        <div style="display: flex; justify-content: between; align-items: center;">
                            <span>Average Order:</span>
                            <strong>KSh <?php echo number_format($customer_stats['Avg_Order_Value'] ?: 0, 2); ?></strong>
                        </div>
                        <div style="display: flex; justify-content: between; align-items: center;">
                            <span>Last Order:</span>
                            <strong>
                                <?php echo $customer_stats['Last_Order_Date'] ? date('M j, Y', strtotime($customer_stats['Last_Order_Date'])) : 'No orders'; ?>
                            </strong>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; color: var(--gray); padding: 2rem;">
                        <p>📭 No orders yet</p>
                        <p>This customer hasn't placed any orders.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Orders -->
    <div class="table-container">
        <div class="table-header">
            <h3>📦 Recent Orders</h3>
        </div>
        <?php if (empty($customer_orders)): ?>
            <div style="padding: 2rem; text-align: center; color: var(--gray);">
                <p>No orders found for this customer.</p>
                <a href="../accountant/invoices.php" class="btn btn-success">🧾 Create First Order</a>
            </div>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Order Date</th>
                        <th>Items</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customer_orders as $order): ?>
                    <tr>
                        <td><strong>#<?php echo $order['Order_ID']; ?></strong></td>
                        <td><?php echo date('M j, Y H:i', strtotime($order['Order_Date'])); ?></td>
                        <td><?php echo $order['Items_Count']; ?> items</td>
                        <td>KSh <?php echo number_format($order['Total_Amount'], 2); ?></td>
                        <td>
                            <span class="status-<?php echo strtolower($order['Status']); ?>">
                                <?php echo $order['Status']; ?>
                            </span>
                        </td>
                        <td>
                            <a href="../accountant/view_invoice.php?id=<?php echo $order['Order_ID']; ?>" 
                               class="btn btn-info btn-sm" target="_blank">
                               👁️ View
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div style="padding: 1rem; text-align: center;">
                <a href="../accountant/reports.php?report_type=customers&customer_id=<?php echo $customer_id; ?>" 
                   class="btn btn-info">
                   📊 Full Order History
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Customer Value Analysis -->
    <?php if ($customer_stats['Total_Orders'] > 0): ?>
    <div class="card-grid">
        <div class="card">
            <div class="card-header">
                <h3>💰 Customer Value</h3>
            </div>
            <div class="card-body">
                <?php
                $total_spent = $customer_stats['Total_Spent'] ?: 0;
                $order_count = $customer_stats['Total_Orders'];
                $avg_order = $customer_stats['Avg_Order_Value'] ?: 0;
                
                // Determine customer tier
                if ($total_spent >= 100000) {
                    $tier = 'Premium';
                    $tier_color = 'var(--primary)';
                    $tier_icon = '⭐';
                } elseif ($total_spent >= 50000) {
                    $tier = 'Gold';
                    $tier_color = 'var(--warning)';
                    $tier_icon = '🥇';
                } elseif ($total_spent >= 10000) {
                    $tier = 'Silver';
                    $tier_color = 'var(--gray)';
                    $tier_icon = '🥈';
                } else {
                    $tier = 'Standard';
                    $tier_color = 'var(--info)';
                    $tier_icon = '👤';
                }
                ?>
                
                <div style="text-align: center; padding: 1rem;">
                    <div style="font-size: 2rem; margin-bottom: 0.5rem;">
                        <?php echo $tier_icon; ?>
                    </div>
                    <div style="font-size: 1.5rem; font-weight: bold; color: <?php echo $tier_color; ?>; margin-bottom: 0.5rem;">
                        <?php echo $tier; ?> Customer
                    </div>
                    <div style="color: var(--gray);">
                        Lifetime Value: KSh <?php echo number_format($total_spent, 2); ?>
                    </div>
                </div>
                
                <div style="display: grid; gap: 0.5rem; margin-top: 1rem;">
                    <div style="display: flex; justify-content: between;">
                        <span>Order Frequency:</span>
                        <strong>
                            <?php 
                            if ($order_count > 1 && $customer_stats['Last_Order_Date']) {
                                $first_order_sql = "SELECT MIN(Order_Date) as First_Order FROM `Order` WHERE Customer_ID = ?";
                                $first_order_stmt = $pdo->prepare($first_order_sql);
                                $first_order_stmt->execute([$customer_id]);
                                $first_order = $first_order_stmt->fetch();
                                
                                $days_between = (strtotime($customer_stats['Last_Order_Date']) - strtotime($first_order['First_Order'])) / (60 * 60 * 24);
                                $frequency = $days_between / ($order_count - 1);
                                echo number_format($frequency, 1) . ' days';
                            } else {
                                echo 'N/A';
                            }
                            ?>
                        </strong>
                    </div>
                    <div style="display: flex; justify-content: between;">
                        <span>Customer Since:</span>
                        <strong>
                            <?php
                            $first_order_sql = "SELECT MIN(Order_Date) as First_Order FROM `Order` WHERE Customer_ID = ?";
                            $first_order_stmt = $pdo->prepare($first_order_sql);
                            $first_order_stmt->execute([$customer_id]);
                            $first_order = $first_order_stmt->fetch();
                            
                            echo $first_order['First_Order'] ? date('M Y', strtotime($first_order['First_Order'])) : 'New Customer';
                            ?>
                        </strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>📈 Order Pattern</h3>
            </div>
            <div class="card-body">
                <div style="text-align: center; padding: 1rem;">
                    <div style="font-size: 3rem; color: var(--primary); margin-bottom: 0.5rem;">
                        <?php echo $order_count; ?>
                    </div>
                    <div style="font-weight: bold; margin-bottom: 1rem;">Total Orders</div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 1rem;">
                        <div style="text-align: center;">
                            <div style="font-size: 1.5rem; color: var(--success);">
                                <?php echo $customer_stats['Delivered_Orders']; ?>
                            </div>
                            <div style="font-size: 0.8rem;">Completed</div>
                        </div>
                        <div style="text-align: center;">
                            <div style="font-size: 1.5rem; color: var(--warning);">
                                <?php echo $customer_stats['Pending_Orders']; ?>
                            </div>
                            <div style="font-size: 0.8rem;">Pending</div>
                        </div>
                    </div>
                    
                    <div style="margin-top: 1rem;">
                        <div style="background: #e9ecef; height: 10px; border-radius: 5px; overflow: hidden;">
                            <div style="background: var(--success); height: 100%; width: <?php echo ($customer_stats['Delivered_Orders'] / $order_count) * 100; ?>%;"></div>
                        </div>
                        <div style="font-size: 0.8rem; color: var(--gray); margin-top: 0.5rem;">
                            Success Rate: <?php echo number_format(($customer_stats['Delivered_Orders'] / $order_count) * 100, 1); ?>%
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Danger Zone -->
    <div class="table-container" style="border-left: 5px solid var(--danger);">
        <div class="table-header" style="background: var(--danger);">
            <h3>⚠️ Danger Zone</h3>
        </div>
        <div style="padding: 1.5rem;">
            <p><strong>Delete this customer:</strong> This action cannot be undone. All orders from this customer will be preserved but customer details will be lost.</p>
            
            <?php if ($customer_stats['Total_Orders'] > 0): ?>
                <div class="alert alert-warning">
                    ⚠️ <strong>Warning:</strong> This customer has <?php echo $customer_stats['Total_Orders']; ?> orders. 
                    Deleting will remove customer information but preserve order history.
                </div>
            <?php endif; ?>
            
            <a href="customers.php?delete=<?php echo $customer_id; ?>" 
               class="btn btn-danger"
               onclick="return confirm('Are you sure you want to delete <?php echo htmlspecialchars($customer['Name']); ?>? This action cannot be undone.')">
               🗑️ Delete Customer
            </a>
            
            <div style="margin-top: 1rem; font-size: 0.9rem; color: var(--gray);">
                <strong>Note:</strong> 
                <?php if ($customer_stats['Total_Orders'] > 0): ?>
                    Customer has <?php echo $customer_stats['Total_Orders']; ?> orders. Order history will be preserved.
                <?php else: ?>
                    Customer has no orders. Safe to delete.
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>