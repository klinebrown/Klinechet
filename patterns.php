<?php
// --- CONFIGURATION & DATABASE SETUP ---
$servername = "127.0.0.1";
$username = "root"; 
$password = ""; 
$dbname = "Klinechet"; 

$conn = null;
$error = '';
$patterns = [];

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Fetch ALL patterns - The simplest way to guarantee all are included
    $sql = "SELECT id, pattern_name, image_path, category, created_at FROM patterns ORDER BY created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $patterns = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    $error = "Database Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pattern Management</title>
    <link rel="stylesheet" href="style.css"> 
    <style>
        .patterns-container { max-width: 1000px; margin: 20px auto; padding: 0 20px; }
        .pattern-list-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .pattern-card {
            background-color: #FFFFFF;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            border: 1px solid #eee;
            text-align: center;
        }
        .pattern-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 4px;
            margin-bottom: 10px;
        }
        .pattern-card h4 {
            margin: 5px 0;
            color: #000000;
        }
        .pattern-card p {
            margin: 3px 0;
            font-size: 0.9em;
            color: #555;
        }
        .pattern-actions {
            margin-top: 15px;
            display: flex;
            justify-content: space-around;
            gap: 10px;
        }
    </style>
</head>
<body>
    <header>
        <div class="nav-bar">
            <h1 class="logo">Pattern Management</h1>
            <nav>
                <a href="dashboard.php">Dashboard</a>
                <a href="gallery.php">Gallery</a>
                <a href="cart.php">Cart</a>
            </nav>
        </div>
    </header>

    <main class="patterns-container">
        <h2>Pattern Library</h2>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div style="text-align: center; margin-bottom: 30px;">
            <a href="add_pattern.php" class="view-btn" style="background-color: #CC0000;">+ Add New Pattern</a>
        </div>

        <?php if (empty($patterns)): ?>
            <p style="text-align: center; padding: 50px;">No patterns have been added yet.</p>
        <?php else: ?>
            <div class="pattern-list-grid">
                <?php foreach ($patterns as $pattern): ?>
                    <div class="pattern-card">
                        <img src="<?php echo htmlspecialchars($pattern['image_path'] ?? 'placeholder.jpg'); ?>" alt="<?php echo htmlspecialchars($pattern['pattern_name']); ?>">
                        
                        <h4><?php echo htmlspecialchars($pattern['pattern_name']); ?></h4>
                        <p>Category: <?php echo htmlspecialchars($pattern['category'] ?: 'N/A'); ?></p>
                        <p>Added: <?php echo date("Y-m-d", strtotime($pattern['created_at'])); ?></p>
                        
                        <div class="pattern-actions">
                            <?php if (!empty($pattern['image_path'])): ?>
                                <a href="<?php echo htmlspecialchars($pattern['image_path']); ?>" 
                                   target="_blank" 
                                   class="view-btn" 
                                   style="flex: 1; margin-right: 5px;">View File</a>
                            <?php else: ?>
                                <span style="color: #CC0000; flex: 1; text-align: center;">No File Attached</span>
                            <?php endif; ?>

                            <a href="edit_pattern.php?id=<?php echo $pattern['id']; ?>" class="view-btn secondary-btn" style="flex: 1; margin-left: 5px;">Edit Details</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </main>
</body>
</html>