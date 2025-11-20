<?php
require_once 'includes/header.php';
require_once 'config/database.php';
require_once 'includes/auth.php';
redirectIfNotLoggedIn();

// Get stats based on user role
$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// Common stats for all roles
$product_count = $pdo->query("SELECT COUNT(*) FROM Product")->fetchColumn();
$order_count = $pdo->query("SELECT COUNT(*) FROM `Order`")->fetchColumn();

// Role-specific stats
$pending_orders = $pdo->query("SELECT COUNT(*) FROM `Order` WHERE Status = 'Pending'")->fetchColumn();
$low_stock = $pdo->query("SELECT COUNT(*) FROM Product WHERE Quantity_Available < 10")->fetchColumn();

// For logistics
if ($role == 'logistics') {
    $my_shipments = $pdo->prepare("SELECT COUNT(*) FROM Shipment WHERE Logistics_ID = ?");
    $my_shipments->execute([$user_id]);
    $shipment_count = $my_shipments->fetchColumn();
}
?>

<div class="container dashboard">
    <div class="dashboard-header">
        <h1>Welcome, <?php echo $_SESSION['name']; ?>!</h1>
        <p>Role: <?php echo ucfirst($_SESSION['role']); ?></p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <h3><?php echo $product_count; ?></h3>
            <p>Total Products</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $order_count; ?></h3>
            <p>Total Orders</p>
        </div>
        
        <?php if ($role == 'admin' || $role == 'staff'): ?>
        <div class="stat-card">
            <h3><?php echo $pending_orders; ?></h3>
            <p>Pending Orders</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $low_stock; ?></h3>
            <p>Low Stock Items</p>
        </div>
        <?php endif; ?>
        
        <?php if ($role == 'logistics'): ?>
        <div class="stat-card">
            <h3><?php echo $shipment_count; ?></h3>
            <p>My Shipments</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Quick Actions based on Role -->
    <div style="margin-bottom: 2rem;">
        <h2>Quick Actions</h2>
        <div style="display: flex; gap: 1rem; margin-top: 1rem;">
            <?php if ($role == 'admin'): ?>
                <a href="modules/admin/products.php" class="btn">Manage Products</a>
                <a href="modules/admin/users.php" class="btn">Manage Users</a>
                <a href="modules/admin/suppliers.php" class="btn">Suppliers</a>
                <a href="modules/admin/customers.php" class="btn">Customers</a>
                <a href="modules/admin/reports.php" class="btn">View Reports</a>
                <a href="modules/accountant/inventory.php" class="btn">View Inventory</a>

            <?php elseif ($role == 'staff'): ?>
                <a href="modules/staff/delivery_notes.php" class="btn">Create Delivery Notes</a>
                <a href="modules/staff/assign_logistics.php" class="btn">Assign Logistics</a>

            <?php elseif ($role == 'accountant'): ?>
                <a href="modules/accountant/customers.php" class="btn">Customers</a>
                <a href="modules/accountant/invoices.php" class="btn">Create Invoices</a>
                <a href="modules/accountant/reports.php" class="btn">Sales Reports</a>
                <a href="modules/accountant/inventory.php" class="btn">View Inventory</a>
               
                
            <?php elseif ($role == 'logistics'): ?>
                <a href="modules/logistics/shipments.php" class="btn">View Shipments</a>
                <a href="modules/logistics/delivery_proof.php" class="btn">Upload Proof of Delivery</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Activity - ONLY FOR ADMIN -->
    <?php if ($role == 'admin'): ?>
    <div class="table-container">
        <div class="table-header">
            <h3>📊 Recent System Activity</h3>
        </div>
        <table class="table">
            <thead>
                <tr>
                    <th>Time</th>
                    <th>Action</th>
                    <th>User</th>
                    <th>Role</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "SELECT * FROM Audit_Log ORDER BY Timestamp DESC LIMIT 10";
                $stmt = $pdo->query($sql);
                while ($row = $stmt->fetch()): 
                    $time_ago = time_elapsed_string($row['Timestamp']);
                ?>
                <tr>
                    <td><?php echo $time_ago; ?></td>
                    <td><?php echo htmlspecialchars($row['Action_Performed']); ?></td>
                    <td>User #<?php echo $row['User_ID']; ?></td>
                    <td>
                        <span class="badge badge-<?php 
                            switch($row['Role']) {
                                case 'admin': echo 'primary'; break;
                                case 'staff': echo 'info'; break;
                                case 'accountant': echo 'success'; break;
                                case 'logistics': echo 'warning'; break;
                                default: echo 'secondary';
                            }
                        ?>">
                            <?php echo ucfirst($row['Role']); ?>
                        </span>
                    </td>
                </tr>
                <?php endwhile; ?>
                
                <?php if ($stmt->rowCount() == 0): ?>
                <tr>
                    <td colspan="4" style="text-align: center; padding: 2rem; color: var(--gray);">
                        No recent activity found.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <!-- Role-Specific Recent Items -->
    <?php if ($role == 'staff'): ?>
    <!-- Recent Pending Orders for Staff -->
    <div class="table-container">
        <div class="table-header">
            <h3>📦 Recent Pending Orders</h3>
        </div>
        <table class="table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Order Date</th>
                    <th>Amount</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $recent_orders = $pdo->query("SELECT o.*, c.Name as Customer_Name 
                                            FROM `Order` o 
                                            JOIN Customer c ON o.Customer_ID = c.Customer_ID 
                                            WHERE o.Status = 'Pending' 
                                            ORDER BY o.Order_Date DESC 
                                            LIMIT 5")->fetchAll();
                foreach ($recent_orders as $order): ?>
                <tr>
                    <td>#<?php echo $order['Order_ID']; ?></td>
                    <td><?php echo htmlspecialchars($order['Customer_Name']); ?></td>
                    <td><?php echo date('M j, Y H:i', strtotime($order['Order_Date'])); ?></td>
                    <td>KSh <?php echo number_format($order['Total_Amount'], 2); ?></td>
                    <td>
                        <a href="modules/staff/delivery_notes.php?create_dn=<?php echo $order['Order_ID']; ?>" 
                           class="btn btn-sm">Create DN</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                
                <?php if (empty($recent_orders)): ?>
                <tr>
                    <td colspan="5" style="text-align: center; padding: 2rem; color: var(--gray);">
                        No pending orders found.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if ($role == 'accountant'): ?>
    <!-- Recent Invoices for Accountant -->
    <div class="table-container">
        <div class="table-header">
            <h3>🧾 Recent Invoices</h3>
        </div>
        <table class="table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $recent_invoices = $pdo->query("SELECT o.*, c.Name as Customer_Name 
                                              FROM `Order` o 
                                              JOIN Customer c ON o.Customer_ID = c.Customer_ID 
                                              ORDER BY o.Order_Date DESC 
                                              LIMIT 5")->fetchAll();
                foreach ($recent_invoices as $invoice): ?>
                <tr>
                    <td>#<?php echo $invoice['Order_ID']; ?></td>
                    <td><?php echo htmlspecialchars($invoice['Customer_Name']); ?></td>
                    <td><?php echo date('M j, Y', strtotime($invoice['Order_Date'])); ?></td>
                    <td>KSh <?php echo number_format($invoice['Total_Amount'], 2); ?></td>
                    <td>
                        <span class="status-<?php echo strtolower($invoice['Status']); ?>">
                            <?php echo $invoice['Status']; ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if ($role == 'logistics'): ?>
    <!-- Recent Shipments for Logistics -->
    <div class="table-container">
        <div class="table-header">
            <h3>🚚 Recent Shipments</h3>
        </div>
        <table class="table">
            <thead>
                <tr>
                    <th>Shipment ID</th>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $recent_shipments = $pdo->prepare("SELECT s.*, o.Order_ID, c.Name as Customer_Name 
                                                 FROM Shipment s
                                                 JOIN `Order` o ON s.Order_ID = o.Order_ID
                                                 JOIN Customer c ON o.Customer_ID = c.Customer_ID
                                                 WHERE s.Logistics_ID = ?
                                                 ORDER BY s.Shipment_Date DESC 
                                                 LIMIT 5");
                $recent_shipments->execute([$user_id]);
                $recent_shipments = $recent_shipments->fetchAll();
                
                foreach ($recent_shipments as $shipment): ?>
                <tr>
                    <td>#<?php echo $shipment['Shipment_ID']; ?></td>
                    <td>#<?php echo $shipment['Order_ID']; ?></td>
                    <td><?php echo htmlspecialchars($shipment['Customer_Name']); ?></td>
                    <td>
                        <span class="status-<?php echo strtolower(str_replace(' ', '', $shipment['Status'])); ?>">
                            <?php echo $shipment['Status']; ?>
                        </span>
                    </td>
                    <td>
                        <a href="modules/logistics/delivery_proof.php?shipment_id=<?php echo $shipment['Shipment_ID']; ?>" 
                           class="btn btn-sm">Upload POD</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                
                <?php if (empty($recent_shipments)): ?>
                <tr>
                    <td colspan="5" style="text-align: center; padding: 2rem; color: var(--gray);">
                        No shipments assigned to your company.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php
// Helper function to show time elapsed
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}
?>

<?php require_once 'includes/footer.php'; ?>