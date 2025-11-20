<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
redirectIfNotLoggedIn();

// Allow both admin and accountant to view invoices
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

require_once '../../includes/header.php';
?>

<div class="container main-content">
    <div class="page-header">
        <h1>🧾 Invoice Details</h1>
        <p>Order #<?php echo $order_id; ?> - <?php echo $order['Customer_Name']; ?></p>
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
                <p><strong>Address:</strong> <?php echo htmlspecialchars($order['Customer_Address']); ?></p>
            </div>
        </div>
    </div>

    <!-- Order Items -->
    <div class="table-container">
        <div class="table-header">
            <h3>🛒 Order Items</h3>
        </div>
        <table class="table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Description</th>
                    <th>Quantity</th>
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
                ?>
                <tr>
                    <td>
                        <strong><?php echo htmlspecialchars($item['Product_Name']); ?></strong>
                    </td>
                    <td><?php echo htmlspecialchars($item['Description'] ?? 'No description'); ?></td>
                    <td><?php echo $item['Quantity']; ?></td>
                    <td>KSh <?php echo number_format($item['Price'], 2); ?></td>
                    <td><strong>KSh <?php echo number_format($item_total, 2); ?></strong></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" style="text-align: right; font-weight: bold;">Subtotal:</td>
                    <td style="font-weight: bold;">KSh <?php echo number_format($subtotal, 2); ?></td>
                </tr>
                <tr>
                    <td colspan="4" style="text-align: right; font-weight: bold;">Total Amount:</td>
                    <td style="font-size: 1.1rem; font-weight: bold; color: var(--primary);">
                        KSh <?php echo number_format($order['Total_Amount'], 2); ?>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Actions -->
    <div class="form-actions">
        <a href="print_invoice.php?id=<?php echo $order_id; ?>" target="_blank" class="btn btn-success">
            🖨️ Print Invoice
        </a>
        <a href="invoices.php" class="btn btn-secondary">← Back to Invoices</a>
        
        <?php if ($_SESSION['role'] == 'admin'): ?>
            <a href="edit_invoice.php?id=<?php echo $order_id; ?>" class="btn btn-info">
                ✏️ Edit Invoice
            </a>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>