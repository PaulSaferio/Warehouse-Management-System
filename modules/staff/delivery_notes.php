<?php
require_once '../../includes/header.php';
require_once '../../config/database.php';
require_once '../../includes/auth.php';
redirectIfNotLoggedIn();

if ($_SESSION['role'] != 'staff') {
    header("Location: ../../dashboard.php");
    exit();
}

// Get pending orders
$orders = $pdo->query("SELECT o.*, c.Name as Customer_Name, lc.Company_Name as Assigned_Logistics
                      FROM `Order` o 
                      JOIN Customer c ON o.Customer_ID = c.Customer_ID 
                      LEFT JOIN Logistics_Company lc ON o.Assigned_Logistics_ID = lc.Logistics_ID
                      WHERE o.Status = 'Verified'
                      ORDER BY o.Order_Date DESC")->fetchAll();

// Handle delivery note creation
if (isset($_GET['create_dn'])) {
    $order_id = $_GET['create_dn'];
    
    // Update order status
    $sql = "UPDATE `Order` SET Status = 'Processing' WHERE Order_ID = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$order_id]);
    
    // Create shipment record
    $sql = "INSERT INTO Shipment (Order_ID, Logistics_ID, Status) VALUES (?, 1, 'Pending')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$order_id]);
    
    logAction($pdo, $_SESSION['user_id'], 'staff', "Created delivery note for Order #$order_id");
    $success = "Delivery note created successfully! Order is now being processed.";
}
?>

<div class="container">
    <h1>Delivery Notes Management</h1>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div class="table-container">
        <h2>Pending Orders - Ready for Delivery Notes</h2>
        <table class="table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Order Date</th>
                    <th>Assigned Logistics</th>
                    <th>Total Amount</th>
                    <th>Actions</th>
                    
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                <tr>
                    <td>#<?php echo $order['Order_ID']; ?></td>
                    <td><?php echo $order['Customer_Name']; ?></td>
                    <td><?php echo date('M j, Y H:i', strtotime($order['Order_Date'])); ?></td>
                    <td>
                        <?php if ($order['Assigned_Logistics']): ?>
                            <span class="badge badge-success"><?php echo htmlspecialchars($order['Assigned_Logistics']); ?></span>
                        <?php else: ?>
                            <span class="badge badge-warning">Not Assigned</span>
                            <br><small>Ask accountant to assign</small>
                        <?php endif; ?>
                    </td>
                    <td>KSh <?php echo number_format($order['Total_Amount'], 2); ?></td>
                    <td>
                        <a href="?create_dn=<?php echo $order['Order_ID']; ?>" class="btn" 
                           onclick="return confirm('Create delivery note for this order?')">
                            Create Delivery Note
                        </a>
                        <a href="view_order.php?id=<?php echo $order['Order_ID']; ?>" class="btn" style="background: #17a2b8;">
                            View Details
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                
                <?php if (empty($orders)): ?>
                <tr>
                    <td colspan="5" style="text-align: center;">No pending orders found.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Recent Delivery Notes -->
    <div class="table-container" style="margin-top: 2rem;">
        <h2>Recent Delivery Notes</h2>
        <table class="table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Created Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $recent_orders = $pdo->query("SELECT o.*, c.Name as Customer_Name 
                                            FROM `Order` o 
                                            JOIN Customer c ON o.Customer_ID = c.Customer_ID 
                                            WHERE o.Status = 'Processing' 
                                            ORDER BY o.Order_Date DESC 
                                            LIMIT 10")->fetchAll();
                foreach ($recent_orders as $order): ?>
                <tr>
                    <td>#<?php echo $order['Order_ID']; ?></td>
                    <td><?php echo $order['Customer_Name']; ?></td>
                    <td><?php echo date('M j, Y H:i', strtotime($order['Order_Date'])); ?></td>
                    <td><span class="status-processing">Processing</span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>