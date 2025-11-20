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
$shipment_id = $_GET['shipment_id'] ?? null;

// Get shipment details
if ($shipment_id) {
    $shipment = $pdo->prepare("SELECT s.*, o.Order_ID, c.Name as Customer_Name 
                              FROM Shipment s
                              JOIN `Order` o ON s.Order_ID = o.Order_ID
                              JOIN Customer c ON o.Customer_ID = c.Customer_ID
                              WHERE s.Shipment_ID = ? AND s.Logistics_ID = ?");
    $shipment->execute([$shipment_id, $logistics_id]);
    $shipment = $shipment->fetch();
    
    if (!$shipment) {
        header("Location: shipments.php");
        exit();
    }
}
$shipment = $pdo->prepare("SELECT s.*, o.Order_ID, c.Name as Customer_Name 
                              FROM Shipment s
                              JOIN `Order` o ON s.Order_ID = o.Order_ID
                              JOIN Customer c ON o.Customer_ID = c.Customer_ID
                              WHERE s.Shipment_ID = ? AND s.Logistics_ID = ?");
    $shipment->execute([$shipment_id, $logistics_id]);
    $shipment = $shipment->fetch();
// Handle POD upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_pod'])) {
    $shipment_id = $_POST['shipment_id'];
    
    // Handle file upload
    if (isset($_FILES['proof_document']) && $_FILES['proof_document']['error'] == 0) {
        $upload_dir = '../../uploads/pod/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_name = time() . '_' . basename($_FILES['proof_document']['name']);
        $file_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['proof_document']['tmp_name'], $file_path)) {
            // Update shipment with POD
            $sql = "UPDATE Shipment SET Proof_of_Delivery = ?, Status = 'Delivered' WHERE Shipment_ID = ? AND Logistics_ID = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$file_path, $shipment_id, $logistics_id]);
            
            // Update order status
            $order_sql = "UPDATE `Order` o 
                         JOIN Shipment s ON o.Order_ID = s.Order_ID 
                         SET o.Status = 'Delivered' 
                         WHERE s.Shipment_ID = ?";
            $order_stmt = $pdo->prepare($order_sql);
            $order_stmt->execute([$shipment_id]);
            
            logAction($pdo, $_SESSION['user_id'], 'logistics', "Uploaded POD for shipment #$shipment_id");
            $success = "Proof of Delivery uploaded successfully!";
        } else {
            $error = "Error uploading file. Please try again.";
        }
    } else {
        $error = "Please select a file to upload.";
    }
}
?>

<div class="container">
    <h1>Upload Proof of Delivery</h1>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($shipment): ?>
    <div class="table-container" style="margin-bottom: 2rem;">
        <h2>Shipment Details</h2>
        <div style="padding: 1rem;">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div>
                    <strong>Shipment ID:</strong> #<?php echo $shipment['Shipment_ID']; ?>
                </div>
                <div>
                    <strong>Order ID:</strong> #<?php echo $shipment['Order_ID']; ?>
                </div>
                <div>
                    <strong>Customer:</strong> <?php echo $shipment['Customer_Name']; ?>
                </div>
                <div>
                    <strong>Current Status:</strong> 
                    <span class="status-<?php echo strtolower(str_replace(' ', '', $shipment['Status'])); ?>">
                        <?php echo $shipment['Status']; ?>
                    </span>
                </div>
                <div>
                    <strong>Shipment Date:</strong> <?php echo date('M j, Y', strtotime($shipment['Shipment_Date'])); ?>
                </div>
                <div>
                    <strong>Delivery Date:</strong> 
                    <?php echo $shipment['Delivery_Date'] ? date('M j, Y', strtotime($shipment['Delivery_Date'])) : 'Not delivered yet'; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="table-container">
        <h2>Upload Proof of Delivery</h2>
        <form method="POST" enctype="multipart/form-data" style="padding: 1rem;">
            <input type="hidden" name="shipment_id" value="<?php echo $shipment['Shipment_ID']; ?>">
            
            <div class="form-group">
                <label>Proof of Delivery Document:</label>
                <input type="file" name="proof_document" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required>
                <small>Accepted formats: PDF, JPG, PNG, DOC (Max: 5MB)</small>
            </div>
            
            <div class="form-group">
                <label>Delivery Notes (Optional):</label>
                <textarea name="delivery_notes" style="width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 5px;" 
                          placeholder="Any additional notes about the delivery..."></textarea>
            </div>
            
            <button type="submit" name="upload_pod" class="btn">Upload Proof of Delivery</button>
            <a href="shipments.php" class="btn" style="background: #6c757d;">Back to Shipments</a>
        </form>
    </div>
    
    <?php if ($shipment['Proof_of_Delivery']): ?>
    <div class="table-container" style="margin-top: 2rem;">
        <h2>Current Proof of Delivery</h2>
        <div style="padding: 1rem;">
            <p><strong>Uploaded File:</strong> 
                <a href="<?php echo $shipment['Proof_of_Delivery']; ?>" target="_blank" class="btn" style="background: #28a745;">
                    View Current POD
                </a>
            </p>
            <p><em>Uploading a new file will replace the current proof of delivery.</em></p>
        </div>
    </div>
    <?php endif; ?>
    
    <?php else: ?>
    <div class="alert alert-error">Shipment not found or you don't have permission to access it.</div>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>