<?php
session_start(); 

// --- CONFIGURATION & DATABASE SETUP ---
$servername = "127.0.0.1";
$username = "root"; 
$password = ""; 
$dbname = "Klinechet"; 

$conn = null;
$projects = [];
$error = '';
$message = $_GET['message'] ?? ''; 
$search_term = $_GET['search'] ?? ''; 
$selected_category = $_GET['category'] ?? 'All'; 
$sort_order = $_GET['sort'] ?? 'newest'; 

$unique_categories = []; 

// --- CATEGORIES TO EXCLUDE FROM BUTTONS ---
$excluded_categories = ['Granny Square', 'Shell Stitch']; 

// --- HANDLE ADD TO CART ACTION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart']) && isset($_POST['project_id'])) {
    
    $project_id = (int)$_POST['project_id'];

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    if (!isset($_SESSION['cart'][$project_id])) {
        $_SESSION['cart'][$project_id] = 1;
        header('Location: gallery.php?message=' . urlencode('Item added to cart!'));
        exit;
    } else {
        header('Location: gallery.php?message=' . urlencode('Item is already in your cart.'));
        exit;
    }
}


try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Fetch all unique categories
    $stmt_cat = $conn->prepare("SELECT DISTINCT category FROM projects WHERE category IS NOT NULL AND category != '' ORDER BY category ASC");
    $stmt_cat->execute();
    $all_categories = $stmt_cat->fetchAll(PDO::FETCH_COLUMN, 0);
    
    // 1b. Filter out the excluded categories
    $unique_categories = array_filter($all_categories, function($cat) use ($excluded_categories) {
        return !in_array($cat, $excluded_categories);
    });


    // 2. Build the main SQL Query
    // ADDED: Filter to only select projects where status is 'Completed'
    $sql = "SELECT id, project_name, color_theme, yarn_type, progress_image_path, is_for_sale, sale_price, created_at 
            FROM projects 
            WHERE status = 'Completed'"; 
    $params = [];
    
    // Apply Category Filter (Note: This is appended to the initial status filter)
    if ($selected_category === 'ForSale') {
        // Filter for items explicitly marked for sale
        $sql .= " AND is_for_sale = 1 AND sale_price IS NOT NULL AND sale_price > 0";
    } elseif ($selected_category !== 'All' && !empty($selected_category)) {
        // Filter by traditional category
        $sql .= " AND category = :category";
        $params[':category'] = $selected_category;
    }
    
    // Apply Search Filter
    if (!empty($search_term)) {
        $sql .= " AND (project_name LIKE :search OR color_theme LIKE :search)";
        $params[':search'] = '%' . $search_term . '%';
    }
    
    // Apply Sorting
    $order_clause = " ORDER BY created_at DESC"; 
    if ($sort_order === 'oldest') {
        $order_clause = " ORDER BY created_at ASC";
    } elseif ($sort_order === 'name_asc') {
        $order_clause = " ORDER BY project_name ASC";
    }
    $sql .= $order_clause;
    
    // 3. Execute the main query
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    $error = "Error connecting to database or fetching projects: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klinchet Gallery</title>
    <link rel="stylesheet" href="style.css"> 
    <style>
        /* Simple styling for the new filter bar */
        .filter-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .filter-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
            flex-wrap: wrap;
        }
        .filter-buttons a, .sort-select select {
            padding: 8px 15px;
            border: 1px solid #ccc;
            border-radius: 4px;
            text-decoration: none;
            color: #333;
            background-color: #f9f9f9;
            transition: all 0.2s;
            font-size: 0.9em;
            cursor: pointer;
        }
        .filter-buttons a:hover {
            background-color: #e0e0e0;
        }
        .filter-buttons a.active {
            background-color: #5cb85c;
            color: white;
            border-color: #5cb85c;
            font-weight: bold;
        }
        .sort-select select {
            padding: 7px 15px;
        }
        .gallery-details .view-btn {
            border: none; /* Make buttons consistent */
        }
    </style>
</head>
<body>
    <header>
        <div class="nav-bar">
            <h1 class="logo">Klinchet Gallery</h1>
            
            <div class="search-bar">
                <form method="GET" action="gallery.php">
                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($selected_category); ?>"> 
                    <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort_order); ?>"> 
                    <input type="text" name="search" placeholder="Search projects..." value="<?php echo htmlspecialchars($search_term); ?>">
                    <button type="submit" style="display:none;">Search</button> 
                </form>
            </div>
            
            <nav>
                <a href="dashboard.php">Dashboard</a>
                <a href="patterns.php">Patterns</a>
                <a href="cart.php">Cart</a> 
                <a href="#">Account</a> 
            </nav>
        </div>
    </header>

    <main class="container">
        <?php if ($message): ?>
            <div class="success-message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <h2>Project Gallery
            <?php if (!empty($search_term)): ?>
                (Filtered by "<?php echo htmlspecialchars($search_term); ?>")
            <?php elseif ($selected_category === 'ForSale'): ?>
                (Marketplace)
            <?php elseif ($selected_category !== 'All'): ?>
                (Category: <?php echo htmlspecialchars($selected_category); ?>)
            <?php endif; ?>
        </h2>
        
        <p class="subtitle">Showcasing all your **completed** crocheted items.</p>
        
        <div class="filter-bar">
            <div class="filter-buttons">
                <a href="gallery.php?search=<?php echo urlencode($search_term); ?>&sort=<?php echo urlencode($sort_order); ?>"
                   class="<?php echo ($selected_category === 'All' ? 'active' : ''); ?>">
                    All Completed Projects
                </a>
                
                <a href="gallery.php?category=ForSale&search=<?php echo urlencode($search_term); ?>&sort=<?php echo urlencode($sort_order); ?>"
                   class="<?php echo ($selected_category === 'ForSale' ? 'active' : ''); ?>"
                   style="background-color: #f0ad4e; color: white; border-color: #f0ad4e;">
                    🛒 For Sale
                </a>
                
                <?php foreach ($unique_categories as $category): ?>
                    <a href="gallery.php?category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search_term); ?>&sort=<?php echo urlencode($sort_order); ?>"
                       class="<?php echo ($selected_category === $category ? 'active' : ''); ?>">
                        <?php echo htmlspecialchars($category); ?>
                    </a>
                <?php endforeach; ?>
            </div>
            
            <div class="sort-select">
                <form method="GET" action="gallery.php" style="display:inline;">
                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($selected_category); ?>">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_term); ?>">
                    <select name="sort" onchange="this.form.submit()">
                        <option value="newest" <?php echo ($sort_order === 'newest' ? 'selected' : ''); ?>>Sort: Newest First</option>
                        <option value="oldest" <?php echo ($sort_order === 'oldest' ? 'selected' : ''); ?>>Sort: Oldest First</option>
                        <option value="name_asc" <?php echo ($sort_order === 'name_asc' ? 'selected' : ''); ?>>Sort: Name (A-Z)</option>
                    </select>
                </form>
            </div>
        </div>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (empty($projects)): ?>
            <p class="no-projects">
                No **completed** projects found matching the current filters.
            </p>
        <?php else: ?>
            <div class="gallery-grid">
                <?php foreach ($projects as $project): ?>
                    <div class="gallery-item">
                        <img src="<?php echo htmlspecialchars($project['progress_image_path'] ?? 'placeholder.jpg'); ?>" 
                             alt="<?php echo htmlspecialchars($project['project_name']); ?>" 
                             class="gallery-image">
                        <div class="gallery-details">
                            <h4><?php echo htmlspecialchars($project['project_name']); ?></h4>
                            
                            <p class="yarn-type" style="font-size: 0.9em; color: #555;">
                                Material: <?php echo htmlspecialchars($project['yarn_type'] ?: 'Unknown'); ?>
                            </p>
                            
                            <?php if ($project['is_for_sale'] == 1 && $project['sale_price'] > 0): ?>
                                <p class="sale-info" style="color: #28a745; font-weight: bold; font-size: 1.2em; margin: 8px 0;">
                                    Price: Ksh<?php echo number_format($project['sale_price'], 2); ?>
                                </p>
                                
                                <form method="POST" action="gallery.php" style="display:inline;">
                                    <input type="hidden" name="add_to_cart" value="1">
                                    <input type="hidden" name="project_id" value="<?php echo $project['id']; ?>">
                                    <button type="submit" class="view-btn" style="background-color: #007bff; border: none; width: 100%;">Add to Cart</button>
                                </form>

                            <?php else: ?>
                                <p class="color-theme" style="margin-top: 5px; color: #888;">
                                    Theme: <?php echo htmlspecialchars($project['color_theme'] ?: 'N/A'); ?>
                                </p>
                                <a href="edit_project.php?id=<?php echo $project['id']; ?>" class="view-btn">View/Edit Project</a>
                            <?php endif; ?>

                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </main>
</body>
</html>