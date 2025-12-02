<?php
// --- CONFIGURATION & DATABASE SETUP ---
$servername = "127.0.0.1";
$username = "root"; 
$password = ""; 
$dbname = "Klinechet"; 

$conn = null;
$error = '';
$project_count = 0;
$pattern_count = 0;
$latest_projects = [];
$latest_orders = []; 

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Get Project Count
    $stmt_proj_count = $conn->prepare("SELECT COUNT(id) FROM projects");
    $stmt_proj_count->execute();
    $project_count = $stmt_proj_count->fetchColumn();

    // 2. Get Pattern Count
    $stmt_pat_count = $conn->prepare("SELECT COUNT(id) FROM patterns");
    $stmt_pat_count->execute();
    $pattern_count = $stmt_pat_count->fetchColumn();

    // 3. Get Latest 5 Projects
    $stmt_latest = $conn->prepare("SELECT id, project_name, status, category, progress_image_path FROM projects ORDER BY created_at DESC LIMIT 5");
    $stmt_latest->execute();
    $latest_projects = $stmt_latest->fetchAll(PDO::FETCH_ASSOC);
    
    // 4. Get Latest 5 Orders
    $stmt_orders = $conn->prepare("SELECT id, customer_name, total_amount, status FROM orders ORDER BY order_date DESC LIMIT 5");
    $stmt_orders->execute();
    $latest_orders = $stmt_orders->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    $error = "Database Connection Failed: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klinchet Dashboard</title>
    <link rel="stylesheet" href="style.css"> 
    <style>
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        .summary-card {
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            text-align: center;
        }
        .summary-card h3 {
            margin-top: 0;
            color: #5cb85c;
        }
        .summary-card p {
            font-size: 2.5em;
            font-weight: bold;
            margin: 10px 0;
            color: #333;
        }
        .recent-projects-list, .recent-orders-list {
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .project-item, .order-item {
            display: flex;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .project-item:last-child, .order-item:last-child {
            border-bottom: none;
        }
        .project-item img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 4px;
            margin-right: 15px;
        }
        .project-details, .order-details {
            flex-grow: 1;
            text-align: left;
        }
        .project-details p, .order-details p {
            margin: 0;
            font-size: 0.9em;
            color: #777;
        }
        .project-details strong, .order-details strong {
            color: #333;
            display: block;
            font-size: 1.1em;
        }
        .status-badge { 
            padding: 4px 8px; 
            border-radius: 4px; 
            font-size: 0.8em; 
            font-weight: bold; 
            color: white; 
            margin-left: 10px; 
        }
        .status-badge.pending { background-color: #f0ad4e; }
        .status-badge.completed { background-color: #5cb85c; }
    </style>
</head>
<body>
    <header>
        <div class="nav-bar">
            <h1 class="logo">Klinchet Dashboard</h1>
            <nav>
                <a href="patterns.php">Patterns</a>
                <a href="gallery.php">Gallery</a>
                <a href="orders.php">Orders</a>
                <a href="cart.php">Cart</a>
                <a href="#">Account</a> 
            </nav>
        </div>
    </header>

    <main class="container">
        <h2>Welcome to Klinchets</h2>
        
        <p class="subtitle">Quick overview of your inventory and latest activities.</p>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="dashboard-grid">
            <div class="summary-card">
                <h3>Total Projects</h3>
                <p><?php echo $project_count; ?></p>
                <a href="gallery.php" class="view-btn">View All Projects</a>
            </div>
            <div class="summary-card">
                <h3>Total Patterns</h3>
                <p><?php echo $pattern_count; ?></p>
                <a href="patterns.php" class="view-btn">View All Patterns</a>
            </div>
             <div class="summary-card">
                <h3>New Orders</h3>
                <p><?php echo count($latest_orders); ?></p>
                <a href="orders.php" class="view-btn" style="background-color: #f0ad4e;">Manage Orders</a>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="recent-projects-list">
                <h3>Recent Project Updates</h3>
                <?php if (!empty($latest_projects)): ?>
                    <?php foreach ($latest_projects as $project): ?>
                        <a href="edit_project.php?id=<?php echo $project['id']; ?>" class="project-item" style="text-decoration:none; color:inherit;">
                            <img src="<?php echo htmlspecialchars($project['progress_image_path'] ?? 'placeholder.jpg'); ?>" alt="<?php echo htmlspecialchars($project['project_name']); ?>">
                            <div class="project-details">
                                <strong><?php echo htmlspecialchars($project['project_name']); ?></strong>
                                <p>Category: <?php echo htmlspecialchars($project['category'] ?: 'N/A'); ?></p>
                            </div>
                            <span class="status-badge <?php echo (strtolower($project['status']) == 'completed' ? 'completed' : 'pending'); ?>">
                                <?php echo htmlspecialchars($project['status']); ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No projects found. <a href="#">Start a new project!</a></p>
                <?php endif; ?>
            </div>
            
            <div class="recent-orders-list">
                <h3>Latest Customer Orders</h3>
                <?php if (!empty($latest_orders)): ?>
                    <?php foreach ($latest_orders as $order): ?>
                        <a href="orders.php" class="order-item" style="text-decoration:none; color:inherit;">
                            <div class="order-details">
                                <strong>Order <?php echo htmlspecialchars($order['id']); ?></strong>
                                <p>Customer: <?php echo htmlspecialchars($order['customer_name']); ?></p>
                                <p>Total: Ksh<?php echo number_format($order['total_amount'], 2); ?></p>
                            </div>
                            <span class="status-badge pending">
                                <?php echo htmlspecialchars($order['status']); ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No new orders yet!</p>
                <?php endif; ?>
            </div>
            </div>

    </main>
</body>
</html>