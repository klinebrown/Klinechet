<?php
// --- CONFIGURATION & DATABASE SETUP ---
$servername = "127.0.0.1";
$username = "root"; 
$password = ""; 
$dbname = "Klinechet"; 

$conn = null;
$error = '';
$orders = [];

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // SQL Query to fetch all orders
    $sql = "SELECT id, customer_name, customer_email, customer_address, order_date, total_amount, status 
            FROM orders 
            ORDER BY order_date DESC";
            
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    $error = "Database Error: Could not fetch orders. " . $e->getMessage();
}

/**
 * Function to get order items for a specific order ID
 */
function getOrderItems($conn, $order_id) {
    try {
        $sql = "SELECT project_name, unit_price FROM order_items WHERE order_id = :order_id";
        $stmt = $conn->prepare($sql);
        $stmt->execute([':order_id' => $order_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        return [];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management</title>
    <link rel="stylesheet" href="style.css"> 
    <style>
        .orders-container { max-width: 1000px; margin: 20px auto; padding: 20px; }
        .order-card { 
            border: 1px solid #ccc; 
            border-radius: 8px; 
            margin-bottom: 20px; 
            padding: 15px; 
            background-color: #f9f9f9;
        }
        .order-header { 
            display: flex; 
            justify-content: space-between; 
            border-bottom: 2px solid #5cb85c; 
            padding-bottom: 10px; 
            margin-bottom: 10px;
        }
        .order-header h3 { margin: 0; color: #333; }
        .order-details p { margin: 5px 0; font-size: 0.9em; }
        .order-items { margin-top: 10px; padding: 10px; background-color: #fff; border-radius: 4px; }
        .order-item-list li { list-style: disc; margin-left: 20px; font-size: 0.9em; }
        .total-amount { font-weight: bold; color: #d9534f; font-size: 1.1em; }
        .status-badge { 
            display: inline-block; 
            padding: 5px 10px; 
            border-radius: 4px; 
            font-weight: bold; 
            color: white; 
            background-color: #f0ad4e; /* Pending shipment */
        }
    </style>
</head>
<body>
    <header>
        <div class="nav-bar">
            <h1 class="logo">Order Management</h1>
            <nav>
                <a href="dashboard.php">Dashboard</a>
                <a href="gallery.php">Gallery</a>
                <a href="patterns.php">Patterns</a>
            </nav>
        </div>
    </header>

    <main class="orders-container">
        <h2>Customer Orders</h2>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (empty($orders)): ?>
            <p>No orders have been placed yet.</p>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <h3>Order <?php echo htmlspecialchars($order['id']); ?></h3>
                        <span class="status-badge"><?php echo htmlspecialchars($order['status']); ?></span>
                    </div>
                    
                    <div class="order-details">
                        <p><strong>Customer:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($order['customer_email']); ?></p>
                        <p><strong>Shipping Address:</strong> <?php echo nl2br(htmlspecialchars($order['customer_address'])); ?></p>
                        <p><strong>Date:</strong> <?php echo date("F j, Y, g:i a", strtotime($order['order_date'])); ?></p>
                        <p class="total-amount">Total: Ksh<?php echo number_format($order['total_amount'], 2); ?></p> 
                    </div>

                    <div class="order-items">
                        <h4>Items Purchased:</h4>
                        <ul class="order-item-list">
                            <?php 
                            $items = getOrderItems($conn, $order['id']); 
                            foreach ($items as $item): 
                            ?>
                                <li>
                                    <?php echo htmlspecialchars($item['project_name']); ?> 
                                    (Unit Price: Ksh<?php echo number_format($item['unit_price'], 2); ?>)
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    </main>
</body>
</html>