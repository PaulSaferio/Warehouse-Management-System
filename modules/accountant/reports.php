<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
redirectIfNotLoggedIn();

if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'accountant') {
    header("Location: ../../dashboard.php");
    exit();
}

// Handle report generation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['generate_report'])) {
    $report_type = $_POST['report_type'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    
    // Generate the requested report
    switch ($report_type) {
        case 'sales':
            generateSalesReport($pdo, $start_date, $end_date);
            break;
        case 'revenue':
            generateRevenueReport($pdo, $start_date, $end_date);
            break;
        case 'customers':
            generateCustomerReport($pdo, $start_date, $end_date);
            break;
        case 'products':
            generateProductReport($pdo, $start_date, $end_date);
            break;
        default:
            $error = "Invalid report type selected!";
    }
}

// Report Generation Functions
function generateSalesReport($pdo, $start_date, $end_date) {
    $sql = "SELECT 
                DATE(o.Order_Date) as Order_Date,
                COUNT(*) as Orders_Count,
                SUM(o.Total_Amount) as Daily_Revenue,
                AVG(o.Total_Amount) as Avg_Order_Value
            FROM `Order` o
            WHERE o.Order_Date BETWEEN ? AND ?
            AND o.Status = 'Delivered'
            GROUP BY DATE(o.Order_Date)
            ORDER BY Order_Date";
    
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
    
    // CSV Header
    fputcsv($output, ['Sales Report - ' . $start_date . ' to ' . $end_date]);
    fputcsv($output, []); // Empty row
    fputcsv($output, ['Date', 'Orders Count', 'Daily Revenue (KSh)', 'Average Order Value (KSh)']);
    
    $total_revenue = 0;
    $total_orders = 0;
    
    foreach ($data as $row) {
        fputcsv($output, [
            $row['Order_Date'],
            $row['Orders_Count'],
            number_format($row['Daily_Revenue'], 2),
            number_format($row['Avg_Order_Value'], 2)
        ]);
        $total_revenue += $row['Daily_Revenue'];
        $total_orders += $row['Orders_Count'];
    }
    
    // Summary
    fputcsv($output, []);
    fputcsv($output, ['TOTAL', $total_orders, number_format($total_revenue, 2), '']);
    
    fclose($output);
    exit();
}

function generateRevenueReport($pdo, $start_date, $end_date) {
    $sql = "SELECT 
                c.Name as Customer_Name,
                COUNT(o.Order_ID) as Orders_Count,
                SUM(o.Total_Amount) as Total_Spent,
                MAX(o.Order_Date) as Last_Order_Date
            FROM `Order` o
            JOIN Customer c ON o.Customer_ID = c.Customer_ID
            WHERE o.Order_Date BETWEEN ? AND ?
            AND o.Status = 'Delivered'
            GROUP BY c.Customer_ID
            HAVING Total_Spent > 0
            ORDER BY Total_Spent DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$start_date, $end_date . ' 23:59:59']);
    $data = $stmt->fetchAll();
    
    if (empty($data)) {
        $_SESSION['report_error'] = "No revenue data found for the selected period.";
        return;
    }
    
    $filename = "revenue_report_" . date('Y-m-d') . ".csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    fputcsv($output, ['Revenue by Customer Report - ' . $start_date . ' to ' . $end_date]);
    fputcsv($output, []);
    fputcsv($output, ['Customer Name', 'Orders Count', 'Total Revenue (KSh)', 'Last Order Date']);
    
    $grand_total = 0;
    
    foreach ($data as $row) {
        fputcsv($output, [
            $row['Customer_Name'],
            $row['Orders_Count'],
            number_format($row['Total_Spent'], 2),
            $row['Last_Order_Date']
        ]);
        $grand_total += $row['Total_Spent'];
    }
    
    fputcsv($output, []);
    fputcsv($output, ['GRAND TOTAL', '', number_format($grand_total, 2), '']);
    
    fclose($output);
    exit();
}

function generateCustomerReport($pdo, $start_date, $end_date) {
    $sql = "SELECT 
                c.Name,
                c.Email,
                c.Phone,
                c.Address,
                COUNT(o.Order_ID) as Total_Orders,
                SUM(CASE WHEN o.Status = 'Delivered' THEN o.Total_Amount ELSE 0 END) as Total_Spent,
                MAX(o.Order_Date) as Last_Order_Date
            FROM Customer c
            LEFT JOIN `Order` o ON c.Customer_ID = o.Customer_ID
            WHERE (o.Order_Date BETWEEN ? AND ? OR o.Order_Date IS NULL)
            GROUP BY c.Customer_ID
            ORDER BY Total_Spent DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$start_date, $end_date . ' 23:59:59']);
    $data = $stmt->fetchAll();
    
    $filename = "customer_report_" . date('Y-m-d') . ".csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    fputcsv($output, ['Customer Activity Report - ' . $start_date . ' to ' . $end_date]);
    fputcsv($output, []);
    fputcsv($output, ['Customer Name', 'Email', 'Phone', 'Address', 'Total Orders', 'Total Spent (KSh)', 'Last Order']);
    
    foreach ($data as $row) {
        fputcsv($output, [
            $row['Name'],
            $row['Email'],
            $row['Phone'],
            $row['Address'],
            $row['Total_Orders'],
            number_format($row['Total_Spent'], 2),
            $row['Last_Order_Date'] ?: 'No orders'
        ]);
    }
    
    fclose($output);
    exit();
}

function generateProductReport($pdo, $start_date, $end_date) {
    $sql = "SELECT 
                p.Product_Name,
                p.Category,
                p.Unit_Price,
                SUM(od.Quantity) as Units_Sold,
                SUM(od.Quantity * od.Price) as Total_Revenue,
                p.Quantity_Available as Current_Stock
            FROM Order_Details od
            JOIN `Order` o ON od.Order_ID = o.Order_ID
            JOIN Product p ON od.Product_ID = p.Product_ID
            WHERE o.Order_Date BETWEEN ? AND ?
            AND o.Status = 'Delivered'
            GROUP BY p.Product_ID
            ORDER BY Total_Revenue DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$start_date, $end_date . ' 23:59:59']);
    $data = $stmt->fetchAll();
    
    if (empty($data)) {
        $_SESSION['report_error'] = "No product sales data found for the selected period.";
        return;
    }
    
    $filename = "product_report_" . date('Y-m-d') . ".csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    fputcsv($output, ['Product Sales Report - ' . $start_date . ' to ' . $end_date]);
    fputcsv($output, []);
    fputcsv($output, ['Product Name', 'Category', 'Unit Price (KSh)', 'Units Sold', 'Total Revenue (KSh)', 'Current Stock']);
    
    $total_revenue = 0;
    $total_units = 0;
    
    foreach ($data as $row) {
        fputcsv($output, [
            $row['Product_Name'],
            $row['Category'],
            number_format($row['Unit_Price'], 2),
            $row['Units_Sold'],
            number_format($row['Total_Revenue'], 2),
            $row['Current_Stock']
        ]);
        $total_revenue += $row['Total_Revenue'];
        $total_units += $row['Units_Sold'];
    }
    
    fputcsv($output, []);
    fputcsv($output, ['TOTALS', '', '', $total_units, number_format($total_revenue, 2), '']);
    
    fclose($output);
    exit();
}

// Get financial statistics for dashboard
$total_revenue = $pdo->query("SELECT SUM(Total_Amount) FROM `Order` WHERE Status = 'Delivered'")->fetchColumn();
$this_month_revenue = $pdo->query("SELECT SUM(Total_Amount) FROM `Order` WHERE Status = 'Delivered' AND MONTH(Order_Date) = MONTH(CURRENT_DATE()) AND YEAR(Order_Date) = YEAR(CURRENT_DATE())")->fetchColumn();
$pending_orders_value = $pdo->query("SELECT SUM(Total_Amount) FROM `Order` WHERE Status = 'Pending'")->fetchColumn();
$total_customers = $pdo->query("SELECT COUNT(*) FROM Customer")->fetchColumn();

// Get recent sales
$recent_sales = $pdo->query("SELECT o.*, c.Name as Customer_Name 
                            FROM `Order` o 
                            JOIN Customer c ON o.Customer_ID = c.Customer_ID 
                            ORDER BY o.Order_Date DESC 
                            LIMIT 10")->fetchAll();

// Get top products
$top_products = $pdo->query("SELECT p.Product_Name, SUM(od.Quantity) as Total_Sold, SUM(od.Quantity * od.Price) as Total_Revenue
                            FROM Order_Details od
                            JOIN Product p ON od.Product_ID = p.Product_ID
                            JOIN `Order` o ON od.Order_ID = o.Order_ID
                            WHERE o.Status = 'Delivered'
                            GROUP BY p.Product_ID
                            ORDER BY Total_Sold DESC
                            LIMIT 5")->fetchAll();

require_once '../../includes/header.php';

// Show error from report generation if any
if (isset($_SESSION['report_error'])) {
    $error = $_SESSION['report_error'];
    unset($_SESSION['report_error']);
}
?>

<div class="container main-content">
    <div class="page-header">
        <h1>📊 Financial Reports & Analytics</h1>
        <p>Generate detailed financial reports and sales analytics</p>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-error">❌ <?php echo $error; ?></div>
    <?php endif; ?>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">✅ Report generated successfully!</div>
    <?php endif; ?>

    <div class="stats-grid" style="margin-bottom: 2rem;">
        <div class="stat-card">
            <h3>KSh <?php echo number_format($total_revenue ?: 0, 2); ?></h3>
            <p>Total Revenue</p>
        </div>
        <div class="stat-card">
            <h3>KSh <?php echo number_format($this_month_revenue ?: 0, 2); ?></h3>
            <p>This Month Revenue</p>
        </div>
        <div class="stat-card">
            <h3>KSh <?php echo number_format($pending_orders_value ?: 0, 2); ?></h3>
            <p>Pending Orders Value</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $total_customers; ?></h3>
            <p>Total Customers</p>
        </div>
    </div>

    <!-- Report Generator -->
    <div class="table-container">
        <div class="table-header">
            <h2>📈 Generate Financial Report</h2>
        </div>
        <form method="POST" style="padding: 2rem;">
            <div class="form-row">
                <div class="form-group">
                    <label>Report Type: *</label>
                    <select name="report_type" required class="form-control">
                        <option value="">Select Report Type</option>
                        <option value="sales">💰 Sales Summary Report</option>
                        <option value="revenue">👥 Revenue by Customer</option>
                        <option value="customers">📋 Customer Activity Report</option>
                        <option value="products">📦 Product Sales Report</option>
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
                <small>💡 <strong>Note:</strong> Reports are generated in CSV format and will download automatically. 
                You can open them in Excel, Google Sheets, or any spreadsheet software.</small>
            </div>
        </form>
    </div>

    <!-- Quick Reports -->
    <div class="card-grid" style="margin-bottom: 2rem;">
        <div class="card">
            <div class="card-header">
                <h3>🚀 Quick Reports</h3>
            </div>
            <div class="card-body">
                <div style="display: grid; gap: 1rem;">
                    <a href="?quick_report=today_sales" class="btn btn-info btn-sm">
                        📊 Today's Sales
                    </a>
                    <a href="?quick_report=this_week" class="btn btn-info btn-sm">
                        📈 This Week's Performance
                    </a>
                    <a href="?quick_report=this_month" class="btn btn-info btn-sm">
                        📅 This Month's Summary
                    </a>
                    <a href="?quick_report=top_customers" class="btn btn-info btn-sm">
                        👥 Top 10 Customers
                    </a>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h3>📋 Report Types Explained</h3>
            </div>
            <div class="card-body">
                <div style="font-size: 0.9rem;">
                    <p><strong>💰 Sales Summary:</strong> Daily sales, order counts, and average order values</p>
                    <p><strong>👥 Revenue by Customer:</strong> Customer spending analysis and loyalty</p>
                    <p><strong>📋 Customer Activity:</strong> Complete customer profile with order history</p>
                    <p><strong>📦 Product Sales:</strong> Best-selling products and revenue contribution</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Sales & Top Products -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 2rem;">
        <!-- Recent Sales -->
        <div class="table-container">
            <h2>🔄 Recent Sales</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_sales as $sale): ?>
                    <tr>
                        <td>#<?php echo $sale['Order_ID']; ?></td>
                        <td><?php echo htmlspecialchars($sale['Customer_Name']); ?></td>
                        <td>KSh <?php echo number_format($sale['Total_Amount'], 2); ?></td>
                        <td>
                            <span class="status-<?php echo strtolower($sale['Status']); ?>">
                                <?php echo $sale['Status']; ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Top Products -->
        <div class="table-container">
            <h2>🏆 Top Selling Products</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Units Sold</th>
                        <th>Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($top_products as $product): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($product['Product_Name']); ?></td>
                        <td><?php echo $product['Total_Sold']; ?></td>
                        <td>KSh <?php echo number_format($product['Total_Revenue'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Monthly Sales Chart (Simple HTML version) -->
    <div class="table-container">
        <h2>📅 Monthly Sales Overview</h2>
        <div style="padding: 1rem;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Orders</th>
                        <th>Revenue</th>
                        <th>Progress</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $monthly_sales = $pdo->query("SELECT 
                        MONTHNAME(Order_Date) as Month,
                        COUNT(*) as Orders,
                        SUM(Total_Amount) as Revenue
                        FROM `Order` 
                        WHERE YEAR(Order_Date) = YEAR(CURRENT_DATE()) AND Status = 'Delivered'
                        GROUP BY MONTH(Order_Date)
                        ORDER BY MONTH(Order_Date) DESC
                        LIMIT 6")->fetchAll();
                    
                    $max_revenue = 0;
                    foreach ($monthly_sales as $sale) {
                        if ($sale['Revenue'] > $max_revenue) $max_revenue = $sale['Revenue'];
                    }
                    
                    foreach ($monthly_sales as $sale): 
                        $percentage = $max_revenue > 0 ? ($sale['Revenue'] / $max_revenue) * 100 : 0;
                    ?>
                    <tr>
                        <td><?php echo $sale['Month']; ?></td>
                        <td><?php echo $sale['Orders']; ?></td>
                        <td>KSh <?php echo number_format($sale['Revenue'], 2); ?></td>
                        <td>
                            <div style="background: #e9ecef; height: 20px; border-radius: 10px; overflow: hidden;">
                                <div style="background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); height: 100%; width: <?php echo $percentage; ?>%;"></div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>