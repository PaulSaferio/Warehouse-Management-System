<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
redirectIfNotLoggedIn();

// Allow both admin and accountant to print invoices
if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'accountant') {
    header("Location: ../../dashboard.php");
    exit();
}

$order_id = $_GET['id'] ?? null;

if (!$order_id) {
    header("Location: invoices.php");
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
    header("Location: invoices.php");
    exit();
}

// Get order items
$items_sql = "SELECT od.*, p.Product_Name, p.Description 
              FROM Order_Details od 
              JOIN Product p ON od.Product_ID = p.Product_ID 
              WHERE od.Order_ID = ?";
$items_stmt = $pdo->prepare($items_sql);
$items_stmt->execute([$order_id]);
$order_items = $items_stmt->fetchAll();

// Set header for print-friendly page
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?php echo $order_id; ?> - StockPro WMS</title>
    <style>
        /* Print-friendly styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            line-height: 1.4;
            color: #333;
            background: white;
            padding: 20px;
        }
        
        .invoice-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #333;
        }
        
        .company-info h1 {
            color: #667eea;
            margin-bottom: 5px;
        }
        
        .invoice-info {
            text-align: right;
        }
        
        .invoice-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: #667eea;
        }
        
        .sections {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
        }
        
        .section h3 {
            margin-bottom: 10px;
            color: #333;
            border-bottom: 1px solid #ddd;
            padding-bottom: 5px;
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        .items-table th {
            background: #667eea;
            color: white;
            padding: 10px;
            text-align: left;
        }
        
        .items-table td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }
        
        .items-table tfoot td {
            font-weight: bold;
            border-top: 2px solid #333;
            padding-top: 15px;
        }
        
        .total-amount {
            font-size: 1.2rem;
            color: #667eea;
        }
        
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #333;
            text-align: center;
            color: #666;
        }
        
        .print-btn {
            text-align: center;
            margin: 20px 0;
        }
        
        .print-btn button {
            background: #667eea;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        
        /* Hide elements when printing */
        @media print {
            .print-btn {
                display: none;
            }
            
            body {
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <div class="invoice-container">
        <!-- Print Button -->
        <div class="print-btn">
            <button onclick="window.print()">🖨️ Print Invoice</button>
            <button onclick="window.close()" style="background: #6c757d; margin-left: 10px;">❌ Close</button>
        </div>

        <!-- Header -->
        <div class="header">
            <div class="company-info">
                <h1>StockPro WMS</h1>
                <p>Rebune Wholesale & Retail</p>
                <p>Home Appliances Supplier</p>
                <p>Nairobi, Kenya</p>
            </div>
            <div class="invoice-info">
                <div class="invoice-number">INVOICE #<?php echo $order_id; ?></div>
                <p><strong>Date:</strong> <?php echo date('F j, Y', strtotime($order['Order_Date'])); ?></p>
                <p><strong>Status:</strong> <?php echo $order['Status']; ?></p>
            </div>
        </div>

        <!-- Customer and Order Info -->
        <div class="sections">
            <div class="section">
                <h3>Bill To:</h3>
                <p><strong><?php echo htmlspecialchars($order['Customer_Name']); ?></strong></p>
                <p><?php echo htmlspecialchars($order['Customer_Email']); ?></p>
                <p><?php echo htmlspecialchars($order['Customer_Phone']); ?></p>
                <p><?php echo htmlspecialchars($order['Customer_Address']); ?></p>
            </div>
            
            <div class="section">
                <h3>Order Details:</h3>
                <p><strong>Order ID:</strong> #<?php echo $order_id; ?></p>
                <p><strong>Order Date:</strong> <?php echo date('F j, Y g:i A', strtotime($order['Order_Date'])); ?></p>
                <p><strong>Due Date:</strong> <?php echo date('F j, Y', strtotime($order['Order_Date'] . ' +30 days')); ?></p>
            </div>
        </div>

        <!-- Order Items -->
        <table class="items-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Description</th>
                    <th>Qty</th>
                    <th>Unit Price</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $subtotal = 0;
                foreach ($order_items as $item): 
                    $item_total = $item['Quantity'] * $item['Price'];
                    $subtotal += $item_total;
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['Product_Name']); ?></td>
                    <td><?php echo htmlspecialchars($item['Description'] ?? '-'); ?></td>
                    <td><?php echo $item['Quantity']; ?></td>
                    <td>KSh <?php echo number_format($item['Price'], 2); ?></td>
                    <td>KSh <?php echo number_format($item_total, 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" style="text-align: right;"><strong>Subtotal:</strong></td>
                    <td><strong>KSh <?php echo number_format($subtotal, 2); ?></strong></td>
                </tr>
                <tr>
                    <td colspan="4" style="text-align: right;"><strong>Total Amount:</strong></td>
                    <td class="total-amount">KSh <?php echo number_format($order['Total_Amount'], 2); ?></td>
                </tr>
            </tfoot>
        </table>

        <!-- Footer -->
        <div class="footer">
            <p><strong>Thank you for your business!</strong></p>
            <p>StockPro Warehouse Management System - Rebune Wholesale & Retail</p>
            <p>Email: info@rebune.com | Phone: +254 XXX XXX XXX</p>
            <p>This is a computer-generated invoice. No signature required.</p>
        </div>

        <!-- Print Button at bottom -->
        <div class="print-btn">
            <button onclick="window.print()">🖨️ Print Invoice</button>
            <button onclick="window.close()" style="background: #6c757d; margin-left: 10px;">❌ Close</button>
        </div>
    </div>

    <script>
        // Auto-print option (uncomment if desired)
        // window.onload = function() {
        //     window.print();
        // };
        
        // Close window after print
        window.onafterprint = function() {
            // Optional: auto-close after printing
            // window.close();
        };
    </script>
</body>
</html>