<?php
// --- CONFIGURATION & DATABASE SETUP ---
$servername = "127.0.0.1";
$username = "root"; 
$password = ""; 
$dbname = "Klinechet"; 

$conn = null;
$message = '';
$error = '';

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    $error = "Database Connection Failed: " . $e->getMessage();
}

// --- Status Options ---
$statuses = ['Started', 'In Progress', 'Completed'];

// --- HANDLE PROJECT SUBMISSION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    
    $project_name = trim($_POST['project_name']);
    $category = trim($_POST['category']);
    $status = $_POST['status']; // Capture the selected status
    $color_theme = trim($_POST['color_theme']);
    $notes = trim($_POST['notes']);
    
    $target_dir = "project_images/"; 
    $image_path = null;

    // 1. Handle File Upload
    if (isset($_FILES["progress_picture"]) && $_FILES["progress_picture"]["error"] == 0) {
        $file_name = basename($_FILES["progress_picture"]["name"]);
        // Create a unique file name to prevent overwrites
        $unique_name = time() . "_" . $file_name;
        $target_file = $target_dir . $unique_name;
        
        // Ensure the directory exists
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        if (move_uploaded_file($_FILES["progress_picture"]["tmp_name"], $target_file)) {
            $image_path = $target_file;
        } else {
            $error = "Sorry, there was an error uploading your file.";
        }
    }

    // 2. Validate essential fields
    if (empty($project_name) || empty($category) || empty($status)) {
        $error = "Project Name, Category, and Status are required fields.";
    } elseif (!in_array($status, $statuses)) {
        $error = "Invalid status selected.";
    } else {
        // 3. Insert into Database
        try {
            $sql = "INSERT INTO projects (project_name, category, status, color_theme, progress_image_path, notes) 
                    VALUES (:name, :category, :status, :theme, :path, :notes)";
            $stmt = $conn->prepare($sql);
            
            $stmt->execute([
                ':name' => $project_name,
                ':category' => $category,
                ':status' => $status, 
                ':theme' => $color_theme,
                ':path' => $image_path,
                ':notes' => $notes
            ]);

            $message = "Project '" . htmlspecialchars($project_name) . "' added successfully with status: " . htmlspecialchars($status) . ".";
            
            // Redirect to dashboard after success to prevent form resubmission
            header("Location: dashboard.php?message=" . urlencode($message));
            exit;

        } catch(PDOException $e) {
            $error = "Error adding project to database: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Project</title>
    <link rel="stylesheet" href="style.css"> 
</head>
<body>
    <header>
        <div class="nav-bar">
            <h1 class="logo">Klinchet Dashboard</h1>
            <nav>
                <a href="dashboard.php">Dashboard</a>
                <a href="patterns.php">Patterns</a>
                <a href="gallery.php">Gallery</a>
                <a href="cart.php">Cart</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <?php if ($message): ?>
            <div class="success-message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="form-card">
            <h2>Add New Project</h2>
            <form action="addproject.php" method="POST" enctype="multipart/form-data">
                
                <label for="project_name">Project Name:</label>
                <input type="text" id="project_name" name="project_name" required>

                <label for="category">Category:</label>
                <input type="text" id="category" name="category" required placeholder="e.g., Hat, Top, Blanket">
                
                <label for="status">Select Status:</label>
                <select id="status" name="status" required>
                    <option value="">-- Select Status --</option>
                    <?php foreach ($statuses as $s): ?>
                        <option value="<?php echo htmlspecialchars($s); ?>"><?php echo htmlspecialchars($s); ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="color_theme">Colour Themes:</label>
                <input type="text" id="color_theme" name="color_theme" placeholder="e.g., Mint, Cream, Navy">
                
                <label for="progress_picture">Upload Current Progress Picture:</label>
                <input type="file" id="progress_picture" name="progress_picture" accept="image/*">
                
                <label for="notes">Optional Notes:</label>
                <textarea id="notes" name="notes" rows="4"></textarea>

                <button type="submit">Add Project</button>
            </form>
        </div>
    </main>
</body>
</html>