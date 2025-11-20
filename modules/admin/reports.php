<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
redirectIfNotLoggedIn();
checkRole('admin');

// Handle report generation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['generate_report'])) {
    $report_type = $_POST['report_type'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    
    // Generate the requested report
    switch ($report_type) {
        case 'inventory':
            generateInventoryReport($pdo, $start_date, $end_date);
            break;
        case 'sales':
            generateSalesReport($pdo, $start_date, $end_date);
            break;
        case 'orders':
            generateOrdersReport($pdo, $start_date, $end_date);
            break;
        case 'customers':
            generateCustomerReport($pdo, $start_date, $end_date);
            break;
        case 'shipments':
            generateShipmentsReport($pdo, $start_date, $end_date);
            break;
        case 'users':
            generateUsersReport($pdo);
            break;
        default:
            $_SESSION['report_error'] = "Invalid report type selected!";
    }
}

// Admin Report Generation Functions
function generateInventoryReport($pdo, $start_date, $end_date) {
    $sql = "SELECT 
                p.Product_ID,
                p.Product_Name,
                p.Category,
                p.Unit_Price,
                p.Quantity_Available as Current_Stock,
                s.Supplier_Name,
                (p.Unit_Price * p.Quantity_Available) as Stock_Value,
                SUM(od.Quantity) as Units_Sold,
                SUM(od.Quantity * od.Price) as Revenue_Generated
            FROM Product p
            LEFT JOIN Supplier s ON p.Supplier_ID = s.Supplier_ID
            LEFT JOIN Order_Details od ON p.Product_ID = od.Product_ID
            LEFT JOIN `Order` o ON od.Order_ID = o.Order_ID AND o.Order_Date BETWEEN ? AND ?
            GROUP BY p.Product_ID
            ORDER BY Stock_Value DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$start_date, $end_date . ' 23:59:59']);
    $data = $stmt->fetchAll();
    
    $filename = "inventory_report_" . date('Y-m-d') . ".csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    fputcsv($output, ['Inventory Report - ' . $start_date . ' to ' . $end_date]);
    fputcsv($output, ['Generated on: ' . date('F j, Y g:i A')]);
    fputcsv($output, []);
    fputcsv($output, ['Product ID', 'Product Name', 'Category', 'Unit Price', 'Current Stock', 'Supplier', 'Stock Value', 'Units Sold', 'Revenue Generated']);
    
    $total_stock_value = 0;
    $total_revenue = 0;
    
    foreach ($data as $row) {
        fputcsv($output, [
            $row['Product_ID'],
            $row['Product_Name'],
            $row['Category'],
            number_format($row['Unit_Price'], 2),
            $row['Current_Stock'],
            $row['Supplier_Name'] ?: 'No Supplier',
            number_format($row['Stock_Value'], 2),
            $row['Units_Sold'] ?: 0,
            number_format($row['Revenue_Generated'] ?: 0, 2)
        ]);
        $total_stock_value += $row['Stock_Value'];
        $total_revenue += $row['Revenue_Generated'] ?: 0;
    }
    
    fputcsv($output, []);
    fputcsv($output, ['TOTALS', '', '', '', '', '', number_format($total_stock_value, 2), '', number_format($total_revenue, 2)]);
    
    fclose($output);
    exit();
}

function generateSalesReport($pdo, $start_date, $end_date) {
    $sql = "SELECT 
                DATE(o.Order_Date) as Order_Date,
                COUNT(*) as Orders_Count,
                SUM(o.Total_Amount) as Daily_Revenue,
                AVG(o.Total_Amount) as Avg_Order_Value,
                SUM(CASE WHEN o.Status = 'Delivered' THEN 1 ELSE 0 END) as Delivered_Orders,
                SUM(CASE WHEN o.Status = 'Pending' THEN 1 ELSE 0 END) as Pending_Orders
            FROM `Order` o
            WHERE o.Order_Date BETWEEN ? AND ?
            GROUP BY DATE(o.Order_Date)
            ORDER BY Order_Date DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$start_date, $end_date . ' 23:59:59']);
    $data = $stmt->fetchAll();
    
    if (empty($data)) {
        $_SESSION['report_error'] = "No sales data found for the selected period.";
        return;
    }
    
    $filename = "sales_report_" . date('Y-m-d') . ".csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    fputcsv($output, ['Sales Performance Report - ' . $start_date . ' to ' . $end_date]);
    fputcsv($output, ['Generated on: ' . date('F j, Y g:i A')]);
    fputcsv($output, []);
    fputcsv($output, ['Date', 'Total Orders', 'Daily Revenue', 'Avg Order Value', 'Delivered', 'Pending']);
    
    $total_revenue = 0;
    $total_orders = 0;
    $total_delivered = 0;
    $total_pending = 0;
    
    foreach ($data as $row) {
        fputcsv($output, [
            $row['Order_Date'],
            $row['Orders_Count'],
            number_format($row['Daily_Revenue'], 2),
            number_format($row['Avg_Order_Value'], 2),
            $row['Delivered_Orders'],
            $row['Pending_Orders']
        ]);
        $total_revenue += $row['Daily_Revenue'];
        $total_orders += $row['Orders_Count'];
        $total_delivered += $row['Delivered_Orders'];
        $total_pending += $row['Pending_Orders'];
    }
    
    fputcsv($output, []);
    fputcsv($output, ['TOTALS', $total_orders, number_format($total_revenue, 2), number_format($total_revenue/$total_orders, 2), $total_delivered, $total_pending]);
    
    fclose($output);
    exit();
}

function generateOrdersReport($pdo, $start_date, $end_date) {
    $sql = "SELECT 
                o.Order_ID,
                c.Name as Customer_Name,
                o.Order_Date,
                o.Total_Amount,
                o.Status,
                s.Status as Shipment_Status,
                lc.Company_Name as Logistics_Company,
                COUNT(od.Product_ID) as Items_Count
            FROM `Order` o
            JOIN Customer c ON o.Customer_ID = c.Customer_ID
            LEFT JOIN Shipment s ON o.Order_ID = s.Order_ID
            LEFT JOIN Logistics_Company lc ON s.Logistics_ID = lc.Logistics_ID
            LEFT JOIN Order_Details od ON o.Order_ID = od.Order_ID
            WHERE o.Order_Date BETWEEN ? AND ?
            GROUP BY o.Order_ID
            ORDER BY o.Order_Date DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$start_date, $end_date . ' 23:59:59']);
    $data = $stmt->fetchAll();
    
    if (empty($data)) {
        $_SESSION['report_error'] = "No orders found for the selected period.";
        return;
    }
    
    $filename = "orders_report_" . date('Y-m-d') . ".csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    fputcsv($output, ['Orders Report - ' . $start_date . ' to ' . $end_date]);
    fputcsv($output, ['Generated on: ' . date('F j, Y g:i A')]);
    fputcsv($output, []);
    fputcsv($output, ['Order ID', 'Customer', 'Order Date', 'Total Amount', 'Order Status', 'Shipment Status', 'Logistics Company', 'Items Count']);
    
    foreach ($data as $row) {
        fputcsv($output, [
            $row['Order_ID'],
            $row['Customer_Name'],
            $row['Order_Date'],
            number_format($row['Total_Amount'], 2),
            $row['Status'],
            $row['Shipment_Status'] ?: 'Not Shipped',
            $row['Logistics_Company'] ?: 'Not Assigned',
            $row['Items_Count']
        ]);
    }
    
    fclose($output);
    exit();
}

function generateCustomerReport($pdo, $start_date, $end_date) {
    $sql = "SELECT 
                c.Customer_ID,
                c.Name,
                c.Email,
                c.Phone,
                c.Address,
                COUNT(o.Order_ID) as Total_Orders,
                SUM(CASE WHEN o.Status = 'Delivered' THEN o.Total_Amount ELSE 0 END) as Total_Spent,
                AVG(CASE WHEN o.Status = 'Delivered' THEN o.Total_Amount ELSE NULL END) as Avg_Order_Value,
                MAX(o.Order_Date) as Last_Order_Date,
                DATEDIFF(CURDATE(), MAX(o.Order_Date)) as Days_Since_Last_Order
            FROM Customer c
            LEFT JOIN `Order` o ON c.Customer_ID = o.Customer_ID AND o.Order_Date BETWEEN ? AND ?
            GROUP BY c.Customer_ID
            ORDER BY Total_Spent DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$start_date, $end_date . ' 23:59:59']);
    $data = $stmt->fetchAll();
    
    $filename = "customers_report_" . date('Y-m-d') . ".csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    fputcsv($output, ['Customers Report - ' . $start_date . ' to ' . $end_date]);
    fputcsv($output, ['Generated on: ' . date('F j, Y g:i A')]);
    fputcsv($output, []);
    fputcsv($output, ['Customer ID', 'Name', 'Email', 'Phone', 'Address', 'Total Orders', 'Total Spent', 'Avg Order Value', 'Last Order', 'Days Since Last Order']);
    
    foreach ($data as $row) {
        fputcsv($output, [
            $row['Customer_ID'],
            $row['Name'],
            $row['Email'],
            $row['Phone'],
            $row['Address'],
            $row['Total_Orders'],
            number_format($row['Total_Spent'], 2),
            $row['Avg_Order_Value'] ? number_format($row['Avg_Order_Value'], 2) : '0.00',
            $row['Last_Order_Date'] ?: 'No orders',
            $row['Days_Since_Last_Order'] ?: 'N/A'
        ]);
    }
    
    fclose($output);
    exit();
}

function generateShipmentsReport($pdo, $start_date, $end_date) {
    $sql = "SELECT 
                s.Shipment_ID,
                o.Order_ID,
                c.Name as Customer_Name,
                lc.Company_Name as Logistics_Company,
                s.Shipment_Date,
                s.Delivery_Date,
                s.Status,
                DATEDIFF(s.Delivery_Date, s.Shipment_Date) as Delivery_Days,
                CASE 
                    WHEN s.Proof_of_Delivery IS NOT NULL THEN 'Yes'
                    ELSE 'No'
                END as POD_Uploaded
            FROM Shipment s
            JOIN `Order` o ON s.Order_ID = o.Order_ID
            JOIN Customer c ON o.Customer_ID = c.Customer_ID
            JOIN Logistics_Company lc ON s.Logistics_ID = lc.Logistics_ID
            WHERE s.Shipment_Date BETWEEN ? AND ?
            ORDER BY s.Shipment_Date DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$start_date, $end_date . ' 23:59:59']);
    $data = $stmt->fetchAll();
    
    if (empty($data)) {
        $_SESSION['report_error'] = "No shipments found for the selected period.";
        return;
    }
    
    $filename = "shipments_report_" . date('Y-m-d') . ".csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    fputcsv($output, ['Shipments Report - ' . $start_date . ' to ' . $end_date]);
    fputcsv($output, ['Generated on: ' . date('F j, Y g:i A')]);
    fputcsv($output, []);
    fputcsv($output, ['Shipment ID', 'Order ID', 'Customer', 'Logistics Company', 'Shipment Date', 'Delivery Date', 'Status', 'Delivery Days', 'POD Uploaded']);
    
    foreach ($data as $row) {
        fputcsv($output, [
            $row['Shipment_ID'],
            $row['Order_ID'],
            $row['Customer_Name'],
            $row['Logistics_Company'],
            $row['Shipment_Date'],
            $row['Delivery_Date'] ?: 'Not Delivered',
            $row['Status'],
            $row['Delivery_Days'] ?: 'N/A',
            $row['POD_Uploaded']
        ]);
    }
    
    fclose($output);
    exit();
}

function generateUsersReport($pdo) {
    // Combine all user types
    $users = [];
    
    // Admins
    $admins = $pdo->query("SELECT 'Admin' as Role, admin_ID as User_ID, Name, Email, Username FROM Admin")->fetchAll();
    $users = array_merge($users, $admins);
    
    // Staff
    $staff = $pdo->query("SELECT 'Staff' as Role, staff_ID as User_ID, Name, Email, Phone, Username FROM Warehouse_Staff")->fetchAll();
    $users = array_merge($users, $staff);
    
    // Accountants
    $accountants = $pdo->query("SELECT 'Accountant' as Role, accountant_ID as User_ID, Name, Email, Phone, Username FROM Accountant")->fetchAll();
    $users = array_merge($users, $accountants);
    
    // Logistics Companies
    $logistics = $pdo->query("SELECT 'Logistics' as Role, logistics_ID as User_ID, Company_Name as Name, Email, Phone, Username FROM Logistics_Company")->fetchAll();
    $users = array_merge($users, $logistics);
    
    $filename = "users_report_" . date('Y-m-d') . ".csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    fputcsv($output, ['System Users Report - Generated on ' . date('F j, Y g:i A')]);
    fputcsv($output, []);
    fputcsv($output, ['Role', 'User ID', 'Name/Company', 'Email', 'Phone', 'Username']);
    
    foreach ($users as $user) {
        fputcsv($output, [
            $user['Role'],
            $user['User_ID'],
            $user['Name'],
            $user['Email'],
            $user['Phone'],
            $user['Username']
        ]);
    }
    
    fclose($output);
    exit();
}

// Get report statistics
$total_products = $pdo->query("SELECT COUNT(*) FROM Product")->fetchColumn();
$total_orders = $pdo->query("SELECT COUNT(*) FROM `Order`")->fetchColumn();
$total_customers = $pdo->query("SELECT COUNT(*) FROM Customer")->fetchColumn();
$revenue = $pdo->query("SELECT SUM(Total_Amount) FROM `Order` WHERE Status = 'Delivered'")->fetchColumn();
$pending_orders = $pdo->query("SELECT COUNT(*) FROM `Order` WHERE Status = 'Pending'")->fetchColumn();

// Get user counts
$total_admins = $pdo->query("SELECT COUNT(*) FROM Admin")->fetchColumn();
$total_staff = $pdo->query("SELECT COUNT(*) FROM Warehouse_Staff")->fetchColumn();
$total_accountants = $pdo->query("SELECT COUNT(*) FROM Accountant")->fetchColumn();
$total_logistics = $pdo->query("SELECT COUNT(*) FROM Logistics_Company")->fetchColumn();

require_once '../../includes/header.php';

// Show error from report generation if any
if (isset($_SESSION['report_error'])) {
    $error = $_SESSION['report_error'];
    unset($_SESSION['report_error']);
}
?>

<div class="container main-content">
    <div class="page-header">
        <h1>📊 System Reports & Analytics</h1>
        <p>Generate comprehensive system reports and business analytics</p>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-error">❌ <?php echo $error; ?></div>
    <?php endif; ?>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">✅ Report generated successfully!</div>
    <?php endif; ?>

    <!-- Key Metrics -->
    <div class="stats-grid">
        <div class="stat-card">
            <h3><?php echo $total_products; ?></h3>
            <p>📦 Total Products</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $total_orders; ?></h3>
            <p>📋 Total Orders</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $total_customers; ?></h3>
            <p>👥 Total Customers</p>
        </div>
        <div class="stat-card">
            <h3>KSh <?php echo number_format($revenue ?: 0, 2); ?></h3>
            <p>💰 Total Revenue</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $pending_orders; ?></h3>
            <p>⏳ Pending Orders</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $total_admins + $total_staff + $total_accountants + $total_logistics; ?></h3>
            <p>👨‍💼 System Users</p>
        </div>
    </div>

    <!-- Report Generator -->
    <div class="table-container">
        <div class="table-header">
            <h2>📈 Generate System Report</h2>
        </div>
        <form method="POST" style="padding: 2rem;">
            <div class="form-row">
                <div class="form-group">
                    <label>Report Type: *</label>
                    <select name="report_type" required class="form-control">
                        <option value="">Select Report Type</option>
                        <option value="inventory">📦 Inventory Analysis</option>
                        <option value="sales">💰 Sales Performance</option>
                        <option value="orders">📋 Orders Overview</option>
                        <option value="customers">👥 Customer Analytics</option>
                        <option value="shipments">🚚 Shipments Tracking</option>
                        <option value="users">👨‍💼 System Users</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Start Date: *</label>
                    <input type="date" name="start_date" required class="form-control"
                           value="<?php echo date('Y-m-01'); ?>"> <!-- Default to start of month -->
                </div>
                <div class="form-group">
                    <label>End Date: *</label>
                    <input type="date" name="end_date" required class="form-control"
                           value="<?php echo date('Y-m-d'); ?>"> <!-- Default to today -->
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" name="generate_report" class="btn btn-success">
                    📊 Generate Report (CSV)
                </button>
                <button type="reset" class="btn btn-secondary">🔄 Clear</button>
            </div>
            
            <div style="margin-top: 1rem; padding: 1rem; background: var(--light); border-radius: 5px;">
                <small>💡 <strong>Note:</strong> System reports are generated in CSV format for easy analysis in Excel or Google Sheets. 
                The Users report does not require date range selection.</small>
            </div>
        </form>
    </div>

    <!-- Quick System Reports -->
    <div class="card-grid">
        <div class="card">
            <div class="card-header">
                <h3>🚀 Quick System Reports</h3>
            </div>
            <div class="card-body">
                <div style="display: grid; gap: 1rem;">
                    <a href="?quick_report=full_inventory" class="btn btn-info btn-sm">
                        📦 Complete Inventory
                    </a>
                    <a href="?quick_report=all_users" class="btn btn-info btn-sm">
                        👥 All System Users
                    </a>
                    <a href="?quick_report=monthly_performance" class="btn btn-info btn-sm">
                        📊 Monthly Performance
                    </a>
                    <a href="?quick_report=shipping_analysis" class="btn btn-info btn-sm">
                        🚚 Shipping Analysis
                    </a>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h3>📋 Admin Report Types</h3>
            </div>
            <div class="card-body">
                <div style="font-size: 0.9rem;">
                    <p><strong>📦 Inventory Analysis:</strong> Stock levels, values, and sales performance</p>
                    <p><strong>💰 Sales Performance:</strong> Daily sales metrics and order status</p>
                    <p><strong>📋 Orders Overview:</strong> Complete order details with shipping info</p>
                    <p><strong>👥 Customer Analytics:</strong> Customer behavior and spending patterns</p>
                    <p><strong>🚚 Shipments Tracking:</strong> Delivery performance and logistics</p>
                    <p><strong>👨‍💼 System Users:</strong> All user accounts and roles</p>
                </div>
            </div>
        </div>
    </div>

    <!-- User Distribution -->
    <div class="table-container">
        <h2>👨‍💼 User Distribution</h2>
        <div style="padding: 1.5rem;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <div style="text-align: center; padding: 1rem; background: var(--primary); color: white; border-radius: 10px;">
                    <h3><?php echo $total_admins; ?></h3>
                    <p>Administrators</p>
                </div>
                <div style="text-align: center; padding: 1rem; background: var(--info); color: white; border-radius: 10px;">
                    <h3><?php echo $total_staff; ?></h3>
                    <p>Warehouse Staff</p>
                </div>
                <div style="text-align: center; padding: 1rem; background: var(--success); color: white; border-radius: 10px;">
                    <h3><?php echo $total_accountants; ?></h3>
                    <p>Accountants</p>
                </div>
                <div style="text-align: center; padding: 1rem; background: var(--warning); color: white; border-radius: 10px;">
                    <h3><?php echo $total_logistics; ?></h3>
                    <p>Logistics Companies</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent System Activity -->
    <div class="table-container">
        <div class="table-header">
            <h2>📊 Recent System Activity</h2>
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
            </tbody>
        </table>
    </div>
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

<?php require_once '../../includes/footer.php'; ?>