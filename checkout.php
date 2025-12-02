<?php
session_start();

$cartItems = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];

$totalAmount = 0;
foreach ($cartItems as $item) {
    $totalAmount += $item['price'];
}

// Handle form submission (simulate payment)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmPayment'])) {
    // In real implementation, you would integrate payment gateway here
    echo "<script>alert('Payment of KSh ".number_format($totalAmount,2)." successful!'); window.location='dashboard.php';</script>";
    $_SESSION['cart'] = []; // Clear cart after payment
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Klinechet Checkout</title>
<style>
body { margin:0; font-family:'Poppins',sans-serif; background:#fff; color:#000; }
header { background:#000; color:#fff; display:flex; justify-content:space-between; align-items:center; padding:20px 40px; }
header h1 { color:#ff4d4d; }
nav a { color:#fff; text-decoration:none; margin-left:20px; font-weight:600; }
nav a:hover { color:#ff4d4d; }

.container { padding:30px 40px; max-width:1000px; margin:auto; }

h2 { color:#ff4d4d; border-bottom:2px solid #ff4d4d; padding-bottom:5px; margin-bottom:20px; }

.checkout-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(200px,1fr)); gap:20px; margin-bottom:30px; }
.checkout-item { background:#f9f9f9; border-radius:12px; padding:15px; text-align:center; box-shadow:0 4px 10px rgba(0,0,0,0.1); }
.checkout-item img { width:100%; height:150px; object-fit:cover; border-radius:8px; margin-bottom:10px; }
.checkout-item h3 { margin:10px 0 5px; color:#000; }
.status { font-weight:bold; color:#ff4d4d; }
.price { font-weight:bold; margin-top:5px; }

.total { font-size:22px; font-weight:bold; text-align:right; color:#ff4d4d; margin-bottom:20px; }

form { max-width:400px; margin:auto; text-align:left; }
form label { display:block; margin:12px 0 5px; font-weight:bold; }
form input, form select { width:100%; padding:10px; border-radius:8px; border:1px solid #ccc; margin-bottom:15px; font-size:15px; }
.btn-checkout { background:#ff4d4d; color:#fff; border:none; padding:12px 25px; border-radius:8px; font-size:16px; cursor:pointer; transition:0.3s; }
.btn-checkout:hover { background:black; color:#ff4d4d; }
</style>
</head>
<body>

<header>
<h1>Klinechet Checkout</h1>
<nav>
<a href="dashboard.php">Dashboard</a>
<a href="patterns.php">Patterns</a>
<a href="gallery.php">Gallery</a>
<a href="cart.php">Cart</a>
<a href="logout.php">Logout</a>
</nav>
</header>

<div class="container">
<h2>Order Summary</h2>

<?php if(!empty($cartItems)): ?>
    <div class="checkout-grid">
        <?php foreach($cartItems as $item): ?>
        <div class="checkout-item">
            <img src="<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>">
            <h3><?php echo $item['name']; ?></h3>
            <p class="status"><?php echo $item['status']; ?></p>
            <p class="price">KSh <?php echo number_format($item['price'],2); ?></p>
        </div>
        <?php endforeach; ?>
    </div>

    <p class="total">Total: KSh <?php echo number_format($totalAmount,2); ?></p>

    <h2>Payment Details</h2>
    <form method="POST">
        <label for="name">Full Name</label>
        <input type="text" id="name" name="name" placeholder="Enter your full name" required>

        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" placeholder="Enter your email" required>

        <label for="address">Delivery Address</label>
        <input type="text" id="address" name="address" placeholder="Enter your delivery address" required>

        <label for="method">Payment Method</label>
        <select id="method" name="method" required>
            <option value="">Select Payment Method</option>
            <option value="mpesa">M-Pesa</option>
            <option value="paypal">PayPal</option>
            <option value="card">Credit/Debit Card</option>
        </select>

        <input type="hidden" name="amount" value="<?php echo $totalAmount; ?>">
        <button type="submit" name="confirmPayment" class="btn-checkout">Confirm Payment</button>
    </form>
<?php else: ?>
    <p>No items in cart to checkout. <a href="dashboard.php" style="color:#ff4d4d;">Go back to dashboard</a></p>
<?php endif; ?>

</div>

</body>
</html>
