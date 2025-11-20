<?php
require_once '../../includes/header.php';
require_once '../../config/database.php';
require_once '../../includes/auth.php';
redirectIfNotLoggedIn();

if ($_SESSION['role'] != 'logistics') {
    header("Location: ../../dashboard.php");
    exit();
}

$logistics_id = $_SESSION['user_id'];

// Get shipments for this logistics company
$shipments = $pdo->prepare("SELECT s.*, o.Order_ID, o.Total_Amount, c.Name as Customer_Name, c.Address as Delivery_Address
                           FROM Shipment s
                           JOIN `Order` o ON s.Order_ID = o.Order_ID
                           JOIN Customer c ON o.Customer_ID = c.Customer_ID
                           WHERE s.Logistics_ID = ?
                           ORDER BY s.Shipment_Date DESC");
$shipments->execute([$logistics_id]);
$shipments = $shipments->fetchAll();

// Handle status update
if (isset($_POST['update_status'])) {
    $shipment_id = $_POST['shipment_id'];
    $status = $_POST['status'];
    
    $sql = "UPDATE Shipment SET Status = ? WHERE Shipment_ID = ? AND Logistics_ID = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$status, $shipment_id, $logistics_id]);
    
    // If delivered, update order status too
    if ($status == 'Delivered') {
        $order_sql = "UPDATE `Order` o 
                     JOIN Shipment s ON o.Order_ID = s.Order_ID 
                     SET o.Status = 'Delivered' 
                     WHERE s.Shipment_ID = ?";
        $order_stmt = $pdo->prepare($order_sql);
        $order_stmt->execute([$shipment_id]);
    }
    
    logAction($pdo, $_SESSION['user_id'], 'logistics', "Updated shipment #$shipment_id status to $status");
    $success = "Shipment status updated successfully!";
}
?>

<div class="container">
    <h1>Shipment Management</h1>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div class="stats-grid" style="margin-bottom: 2rem;">
        <?php
        $total_shipments = $pdo->prepare("SELECT COUNT(*) FROM Shipment WHERE Logistics_ID = ?");
        $total_shipments->execute([$logistics_id]);
        $total_shipments = $total_shipments->fetchColumn();
        
        $in_transit = $pdo->prepare("SELECT COUNT(*) FROM Shipment WHERE Logistics_ID = ? AND Status = 'In Transit'");
        $in_transit->execute([$logistics_id]);
        $in_transit = $in_transit->fetchColumn();
        
        $delivered = $pdo->prepare("SELECT COUNT(*) FROM Shipment WHERE Logistics_ID = ? AND Status = 'Delivered'");
        $delivered->execute([$logistics_id]);
        $delivered = $delivered->fetchColumn();
        
        $pending = $pdo->prepare("SELECT COUNT(*) FROM Shipment WHERE Logistics_ID = ? AND Status = 'Pending'");
        $pending->execute([$logistics_id]);
        $pending = $pending->fetchColumn();
        ?>
        
        <div class="stat-card">
            <h3><?php echo $total_shipments; ?></h3>
            <p>Total Shipments</p>
        </div>
        <div class="stat-card">
            <h3 style="color: #007bff;"><?php echo $in_transit; ?></h3>
            <p>In Transit</p>
        </div>
        <div class="stat-card">
            <h3 style="color: #28a745;"><?php echo $delivered; ?></h3>
            <p>Delivered</p>
        </div>
        <div class="stat-card">
            <h3 style="color: #ffc107;"><?php echo $pending; ?></h3>
            <p>Pending</p>
        </div>
    </div>

    <div class="table-container">
        <h2>All Shipments</h2>
        <table class="table">
            <thead>
                <tr>
                    <th>Shipment ID</th>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Delivery Address</th>
                    <th>Shipment Date</th>
                    <th>Status</th>
                    <th>Proof of Delivery</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($shipments as $shipment): ?>
                <tr>
                    <td>#<?php echo $shipment['Shipment_ID']; ?></td>
                    <td>#<?php echo $shipment['Order_ID']; ?></td>
                    <td><?php echo $shipment['Customer_Name']; ?></td>
                    <td><?php echo $shipment['Delivery_Address']; ?></td>
                    <td><?php echo date('M j, Y', strtotime($shipment['Shipment_Date'])); ?></td>
                    <td>
                        <span class="status-<?php echo strtolower(str_replace(' ', '', $shipment['Status'])); ?>">
                            <?php echo $shipment['Status']; ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($shipment['Proof_of_Delivery']): ?>
                            <a href="<?php echo $shipment['Proof_of_Delivery']; ?>" class="btn" style="background: #28a745;">View POD</a>
                        <?php else: ?>
                            <span style="color: #6c757d;">Not Uploaded</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="shipment_id" value="<?php echo $shipment['Shipment_ID']; ?>">
                            <select name="status" onchange="this.form.submit()" style="padding: 0.25rem; border: 1px solid #ddd; border-radius: 3px;">
                                <option value="Pending" <?php echo $shipment['Status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="In Transit" <?php echo $shipment['Status'] == 'In Transit' ? 'selected' : ''; ?>>In Transit</option>
                                <option value="Delivered" <?php echo $shipment['Status'] == 'Delivered' ? 'selected' : ''; ?>>Delivered</option>
                            </select>
                            <input type="hidden" name="update_status" value="1">
                        </form>
                        <a href="delivery_proof.php?shipment_id=<?php echo $shipment['Shipment_ID']; ?>" class="btn" style="background: #17a2b8;">Upload POD</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                
                <?php if (empty($shipments)): ?>
                <tr>
                    <td colspan="8" style="text-align: center;">No shipments assigned to your company.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>