<?php
session_start();

// --- CONFIGURATION & DATABASE SETUP ---
$servername = "127.0.0.1";
$username = "root"; 
$password = ""; 
$dbname = "Klinechet"; 

$conn = null;
$error = '';
$message = '';
$cart_items = [];
$total_cost = 0;

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); 
} catch(PDOException $e) {
    $error = "Database Connection Failed.";
}

// 1. Initialize the cart session variable
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// --- HANDLE CART ACTIONS (Remove Item) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_item']) && isset($_POST['item_id'])) {
    $remove_id = (int)$_POST['item_id'];
    if (isset($_SESSION['cart'][$remove_id])) {
        unset($_SESSION['cart'][$remove_id]);
        header('Location: cart.php');
        exit;
    }
}

// 2. Fetch details for items currently in the cart
if (!empty($_SESSION['cart']) && $conn) {
    $project_ids = array_keys($_SESSION['cart']); 
    $placeholders = implode(',', array_fill(0, count($project_ids), '?'));
    
    try {
        // Ensure we only fetch items marked for sale
        $sql = "SELECT id, project_name, sale_price, progress_image_path FROM projects WHERE id IN ($placeholders) AND is_for_sale = 1";
        $stmt = $conn->prepare($sql);
        $stmt->execute($project_ids);
        
        $fetched_projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($fetched_projects as $project) {
            $id = $project['id'];
            $quantity = $_SESSION['cart'][$id]; 
            
            $item = [
                'id' => $id,
                'name' => $project['project_name'],
                'price' => (float)$project['sale_price'],
                'image' => $project['progress_image_path'],
                'quantity' => $quantity 
            ];
            $cart_items[] = $item;
            $total_cost += ($item['price'] * $quantity);
        }

    } catch(PDOException $e) {
        $error .= " | Error fetching cart details: " . $e->getMessage();
    }
}


// --- HANDLE CHECKOUT ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout']) && !empty($cart_items) && $conn) {
    
    $customer_name = trim($_POST['customer_name']);
    $customer_email = trim($_POST['customer_email']);
    $customer_address = trim($_POST['customer_address']);
    $final_total = $total_cost;

    if (empty($customer_name) || empty($customer_email) || empty($customer_address)) {
        $error = "Customer Name, Email, and Address are required for checkout.";
    } else {
        try {
            // Start Transaction to ensure all or nothing is saved
            $conn->beginTransaction();
            
            // 1. Insert into the main orders table
            $sql_order = "INSERT INTO orders (customer_name, customer_email, customer_address, total_amount) 
                          VALUES (:name, :email, :address, :total)";
            $stmt_order = $conn->prepare($sql_order);
            $stmt_order->execute([
                ':name' => $customer_name,
                ':email' => $customer_email,
                ':address' => $customer_address,
                ':total' => $final_total
            ]);
            
            $order_id = $conn->lastInsertId();
            
            // 2. Insert items into the order_items table
            $sql_item = "INSERT INTO order_items (order_id, project_id, project_name, unit_price) 
                         VALUES (:order_id, :project_id, :project_name, :unit_price)";
            $stmt_item = $conn->prepare($sql_item);
            
            foreach ($cart_items as $item) {
                $stmt_item->execute([
                    ':order_id' => $order_id,
                    ':project_id' => $item['id'],
                    ':project_name' => $item['name'],
                    ':unit_price' => $item['price']
                ]);
            }

            // 3. Clear the shopping cart session
            $_SESSION['cart'] = [];
            
            // 4. Commit transaction and notify user (Removed #)
            $conn->commit();
            $message = "Thank you for your order! Your Order {$order_id} has been placed successfully for Ksh" . number_format($final_total, 2) . ".";

        } catch (PDOException $e) {
            $conn->rollBack();
            $error = "Checkout failed: " . $e->getMessage();
        }
    }
}
// --- END OF CHECKOUT HANDLER ---
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klinchet Shopping Cart</title>
    <link rel="stylesheet" href="style.css"> 
    <style>
        .cart-container { padding: 20px; max-width: 800px; margin: 0 auto; }
        .cart-item { display: flex; align-items: center; border-bottom: 1px solid #eee; padding: 15px 0; }
        .cart-item:last-child { border-bottom: none; }
        .cart-item img { width: 80px; height: 80px; object-fit: cover; margin-right: 15px; border-radius: 4px; }
        .item-details { flex-grow: 1; }
        .item-details h4 { margin: 0 0 5px 0; }
        .item-details p { margin: 0; color: #555; }
        .item-price { font-weight: bold; color: #333; width: 100px; text-align: right; }
        .remove-btn { background: none; border: none; color: #dc3545; cursor: pointer; padding: 0; margin-left: 20px; font-size: 0.9em; }
        .cart-summary { border-top: 2px solid #333; padding-top: 15px; margin-top: 20px; text-align: right; font-size: 1.2em; }
        .checkout-btn { padding: 10px 20px; background-color: #5cb85c; color: white; border: none; border-radius: 4px; cursor: pointer; margin-top: 15px; width: 100%; }
        .empty-cart { text-align: center; color: #777; padding: 50px; border: 1px dashed #ccc; margin-top: 20px; }
        
        .checkout-form-card { margin-top: 30px; padding: 25px; border: 1px solid #ccc; border-radius: 8px; background: #f9f9f9; }
        .checkout-form-card input[type="text"], .checkout-form-card textarea { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        .checkout-form-card h3 { margin-top: 0; color: #333; }
        .checkout-form-card label { display: block; margin-bottom: 5px; font-weight: bold; }

        .success-message { color: #155724; background-color: #d4edda; border: 1px solid #c3e6cb; padding: 15px; margin-bottom: 20px; border-radius: 5px; text-align: center; }
    </style>
</head>
<body>
    <header>
        <div class="nav-bar">
            <h1 class="logo">Klinchet Shopping Cart</h1>
            <nav>
                <a href="dashboard.php">Dashboard</a>
                <a href="gallery.php">Gallery</a>
                <a href="patterns.php">Patterns</a>
            </nav>
        </div>
    </header>

    <main class="cart-container">
        <h2>Your Shopping Cart</h2>
        
        <?php if ($message): ?>
            <div class="success-message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (empty($cart_items)): ?>
            <div class="empty-cart">
                <p>Your cart is empty. Time to start shopping!</p>
                <a href="gallery.php" class="view-btn" style="background-color: #5cb85c; display: inline-block; margin-top: 10px;">Browse Projects</a>
            </div>
        <?php else: ?>
            <div class="cart-items-list">
                <?php foreach ($cart_items as $item): ?>
                    <div class="cart-item">
                        <img src="<?php echo htmlspecialchars($item['image'] ?? 'placeholder.jpg'); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                        <div class="item-details">
                            <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                            <p>Handmade Item</p>
                        </div>
                        <div class="item-price">Ksh<?php echo number_format($item['price'], 2); ?></div> 
                        <form method="POST" action="cart.php" style="display:inline;">
                            <input type="hidden" name="remove_item" value="1">
                            <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                            <button type="submit" class="remove-btn">Remove</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="cart-summary">
                <strong>Total: Ksh<?php echo number_format($total_cost, 2); ?></strong>
            </div>

            <div class="checkout-form-card">
                <h3>Customer Details</h3>
                <form method="POST" action="cart.php">
                    <label for="customer_name">Full Name:</label>
                    <input type="text" id="customer_name" name="customer_name" required placeholder="Jane Doe">
                    
                    <label for="customer_email">Email:</label>
                    <input type="text" id="customer_email" name="customer_email" required placeholder="jane.doe@example.com">
                    
                    <label for="customer_address">Shipping Address:</label>
                    <textarea id="customer_address" name="customer_address" required placeholder="123 Main St, City, Zip Code"></textarea>
                    
                    <button type="submit" name="checkout" class="checkout-btn">
                        Complete Order (Ksh<?php echo number_format($total_cost, 2); ?>)
                    </button>
                </form>
            </div>
            <?php endif; ?>
    </main>
</body>
</html>