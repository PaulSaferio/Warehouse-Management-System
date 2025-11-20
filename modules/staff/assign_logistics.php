<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
redirectIfNotLoggedIn();

if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'staff') {
    header("Location: ../../dashboard.php");
    exit();
}

// Handle logistics assignment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_logistics'])) {
    $order_id = $_POST['order_id'];
    $logistics_id = $_POST['logistics_id'];
    
    // Update order with assigned logistics
    $sql = "UPDATE `Order` SET Assigned_Logistics_ID = ? WHERE Order_ID = ?";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([$logistics_id, $order_id])) {
        // Create shipment record if it doesn't exist
        $check_shipment = "SELECT COUNT(*) FROM Shipment WHERE Order_ID = ?";
        $check_stmt = $pdo->prepare($check_shipment);
        $check_stmt->execute([$order_id]);
        
        if ($check_stmt->fetchColumn() == 0) {
            $shipment_sql = "INSERT INTO Shipment (Order_ID, Logistics_ID, Status) VALUES (?, ?, 'Pending')";
            $shipment_stmt = $pdo->prepare($shipment_sql);
            $shipment_stmt->execute([$order_id, $logistics_id]);
        } else {
            // Update existing shipment
            $update_shipment = "UPDATE Shipment SET Logistics_ID = ? WHERE Order_ID = ?";
            $update_stmt = $pdo->prepare($update_shipment);
            $update_stmt->execute([$logistics_id, $order_id]);
        }
        
        logAction($pdo, $_SESSION['user_id'], $_SESSION['role'], "Assigned logistics to order #$order_id");
        $success = "Logistics company assigned successfully to Order #$order_id!";
    } else {
        $error = "Failed to assign logistics company. Please try again.";
    }
}

// Handle bulk assignment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_assign'])) {
    $order_ids = $_POST['order_ids'] ?? [];
    $logistics_id = $_POST['bulk_logistics_id'];
    
    if (empty($order_ids)) {
        $error = "Please select at least one order to assign.";
    } else {
        $success_count = 0;
        foreach ($order_ids as $order_id) {
            $sql = "UPDATE `Order` SET Assigned_Logistics_ID = ? WHERE Order_ID = ?";
            $stmt = $pdo->prepare($sql);
            
            if ($stmt->execute([$logistics_id, $order_id])) {
                // Create/update shipment record
                $check_shipment = "SELECT COUNT(*) FROM Shipment WHERE Order_ID = ?";
                $check_stmt = $pdo->prepare($check_shipment);
                $check_stmt->execute([$order_id]);
                
                if ($check_stmt->fetchColumn() == 0) {
                    $shipment_sql = "INSERT INTO Shipment (Order_ID, Logistics_ID, Status) VALUES (?, ?, 'Pending')";
                    $shipment_stmt = $pdo->prepare($shipment_sql);
                    $shipment_stmt->execute([$order_id, $logistics_id]);
                } else {
                    $update_shipment = "UPDATE Shipment SET Logistics_ID = ? WHERE Order_ID = ?";
                    $update_stmt = $pdo->prepare($update_shipment);
                    $update_stmt->execute([$logistics_id, $order_id]);
                }
                $success_count++;
            }
        }
        
        logAction($pdo, $_SESSION['user_id'], $_SESSION['role'], "Bulk assigned $success_count orders to logistics");
        $success = "Successfully assigned $success_count orders to logistics company!";
    }
}

// Get orders that need logistics assignment (Pending and Verified orders without logistics)
$orders_needing_assignment = $pdo->query("SELECT o.*, c.Name as Customer_Name, lc.Company_Name as Assigned_Logistics
                                         FROM `Order` o 
                                         JOIN Customer c ON o.Customer_ID = c.Customer_ID 
                                         LEFT JOIN Logistics_Company lc ON o.Assigned_Logistics_ID = lc.Logistics_ID
                                         WHERE o.Status IN ('Pending', 'Verified')
                                         ORDER BY o.Order_Date DESC")->fetchAll();

// Get all logistics companies
$logistics_companies = $pdo->query("SELECT * FROM Logistics_Company ORDER BY Company_Name")->fetchAll();

// Get logistics performance stats
$logistics_stats = $pdo->query("SELECT lc.Logistics_ID, lc.Company_Name, 
                                       COUNT(s.Shipment_ID) as Total_Shipments,
                                       SUM(CASE WHEN s.Status = 'Delivered' THEN 1 ELSE 0 END) as Delivered_Shipments,
                                       AVG(CASE WHEN s.Status = 'Delivered' THEN DATEDIFF(s.Delivery_Date, s.Shipment_Date) ELSE NULL END) as Avg_Delivery_Days
                                FROM Logistics_Company lc
                                LEFT JOIN Shipment s ON lc.Logistics_ID = s.Logistics_ID
                                GROUP BY lc.Logistics_ID
                                ORDER BY Delivered_Shipments DESC")->fetchAll();

require_once '../../includes/header.php';
?>

<div class="container main-content">
    <div class="page-header">
        <h1>🚚 Assign Logistics Companies</h1>
        <p>Assign logistics partners to orders for efficient delivery management</p>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success">✅ <?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-error">❌ <?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Logistics Company Statistics -->
    <div class="table-container">
        <div class="table-header">
            <h2>📊 Logistics Company Performance</h2>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Company</th>
                        <th>Total Shipments</th>
                        <th>Delivered</th>
                        <th>Success Rate</th>
                        <th>Avg. Delivery Days</th>
                        <th>Performance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logistics_stats as $stats): 
                        $success_rate = $stats['Total_Shipments'] > 0 ? ($stats['Delivered_Shipments'] / $stats['Total_Shipments']) * 100 : 0;
                        $performance_color = $success_rate >= 90 ? 'var(--success)' : ($success_rate >= 70 ? 'var(--warning)' : 'var(--danger)');
                    ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($stats['Company_Name']); ?></strong></td>
                        <td><?php echo $stats['Total_Shipments']; ?></td>
                        <td><?php echo $stats['Delivered_Shipments']; ?></td>
                        <td>
                            <span style="color: <?php echo $performance_color; ?>; font-weight: bold;">
                                <?php echo number_format($success_rate, 1); ?>%
                            </span>
                        </td>
                        <td>
                            <?php echo $stats['Avg_Delivery_Days'] ? number_format($stats['Avg_Delivery_Days'], 1) . ' days' : 'N/A'; ?>
                        </td>
                        <td>
                            <div style="background: #e9ecef; height: 10px; border-radius: 5px; overflow: hidden;">
                                <div style="background: <?php echo $performance_color; ?>; height: 100%; width: <?php echo $success_rate; ?>%;"></div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Bulk Assignment -->
    <div class="table-container">
        <div class="table-header">
            <h2>📦 Bulk Logistics Assignment</h2>
        </div>
        <form method="POST" style="padding: 2rem;">
            <div class="form-row">
                <div class="form-group" style="flex: 2;">
                    <label>Select Orders to Assign:</label>
                    <div style="max-height: 200px; overflow-y: auto; border: 1px solid var(--border); border-radius: 5px; padding: 1rem;">
                        <?php foreach ($orders_needing_assignment as $order): ?>
                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                            <input type="checkbox" name="order_ids[]" value="<?php echo $order['Order_ID']; ?>" id="order_<?php echo $order['Order_ID']; ?>">
                            <label for="order_<?php echo $order['Order_ID']; ?>" style="margin: 0;">
                                Order #<?php echo $order['Order_ID']; ?> - 
                                <?php echo htmlspecialchars($order['Customer_Name']); ?> - 
                                KSh <?php echo number_format($order['Total_Amount'], 2); ?>
                                <?php if ($order['Assigned_Logistics']): ?>
                                    <small>(Currently: <?php echo htmlspecialchars($order['Assigned_Logistics']); ?>)</small>
                                <?php endif; ?>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="form-group" style="flex: 1;">
                    <label>Assign to Logistics Company: *</label>
                    <select name="bulk_logistics_id" required class="form-control">
                        <option value="">Select Logistics Company</option>
                        <?php foreach ($logistics_companies as $logistics): ?>
                            <option value="<?php echo $logistics['logistics_ID']; ?>">
                                <?php echo htmlspecialchars($logistics['Company_Name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" name="bulk_assign" class="btn btn-success">
                    🚀 Assign Selected Orders
                </button>
                <button type="button" onclick="selectAllOrders()" class="btn btn-info">
                    📋 Select All Orders
                </button>
            </div>
        </form>
    </div>

    <!-- Individual Order Assignment -->
    <div class="table-container">
        <div class="table-header">
            <h2>📋 Orders Needing Logistics Assignment</h2>
        </div>
        
        <?php if (empty($orders_needing_assignment)): ?>
            <div style="padding: 3rem; text-align: center; color: var(--gray);">
                <h3>🎉 All orders have been assigned!</h3>
                <p>No pending orders need logistics assignment at the moment.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Order Date</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Current Logistics</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders_needing_assignment as $order): ?>
                        <tr>
                            <td><strong>#<?php echo $order['Order_ID']; ?></strong></td>
                            <td><?php echo htmlspecialchars($order['Customer_Name']); ?></td>
                            <td><?php echo date('M j, Y H:i', strtotime($order['Order_Date'])); ?></td>
                            <td>KSh <?php echo number_format($order['Total_Amount'], 2); ?></td>
                            <td>
                                <span class="status-<?php echo strtolower($order['Status']); ?>">
                                    <?php echo $order['Status']; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($order['Assigned_Logistics']): ?>
                                    <span class="badge badge-success"><?php echo htmlspecialchars($order['Assigned_Logistics']); ?></span>
                                <?php else: ?>
                                    <span class="badge badge-warning">Not Assigned</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" style="display: flex; gap: 0.5rem; align-items: center;">
                                    <input type="hidden" name="order_id" value="<?php echo $order['Order_ID']; ?>">
                                    <select name="logistics_id" required style="padding: 0.25rem; border: 1px solid var(--border); border-radius: 3px;">
                                        <option value="">Select Logistics</option>
                                        <?php foreach ($logistics_companies as $logistics): ?>
                                            <option value="<?php echo $logistics['Logistics_ID']; ?>" 
                                                <?php echo $order['Assigned_Logistics_ID'] == $logistics['Logistics_ID'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($logistics['Company_Name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" name="assign_logistics" class="btn btn-success btn-sm">
                                        ✅ Assign
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Quick Actions -->
    <div class="form-actions">
        <a href="invoices.php" class="btn btn-info">🧾 Back to Invoices</a>
        <a href="../admin/reports.php?report_type=shipments" class="btn btn-secondary">📊 Shipping Reports</a>
    </div>
</div>

<script>
function selectAllOrders() {
    const checkboxes = document.querySelectorAll('input[name="order_ids[]"]');
    checkboxes.forEach(checkbox => {
        checkbox.checked = true;
    });
}

// Auto-submit forms when logistics is selected (optional)
document.addEventListener('DOMContentLoaded', function() {
    const logisticsSelects = document.querySelectorAll('select[name="logistics_id"]');
    logisticsSelects.forEach(select => {
        select.addEventListener('change', function() {
            if (this.value) {
                this.closest('form').querySelector('button[type="submit"]').click();
            }
        });
    });
});
</script>

<?php require_once '../../includes/footer.php'; ?>