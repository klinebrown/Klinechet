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

// --- HANDLE PATTERN SUBMISSION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    
    $pattern_name = trim($_POST['pattern_name']);
    $category = trim($_POST['category']);
    
    $target_dir = "patterns_uploads/"; 
    $file_path = null;

    // 1. Handle File Upload
    if (isset($_FILES["pattern_file"]) && $_FILES["pattern_file"]["error"] == 0) {
        $file_name = basename($_FILES["pattern_file"]["name"]);
        // Create a unique file name
        $unique_name = time() . "_" . $file_name;
        $target_file = $target_dir . $unique_name;
        
        // Ensure the directory exists
        if (!is_dir($target_dir)) {
            // Use 0777 permissions for XAMPP development
            mkdir($target_dir, 0777, true);
        }

        if (move_uploaded_file($_FILES["pattern_file"]["tmp_name"], $target_file)) {
            // Save the full relative path to the database
            $file_path = $target_file;
        } else {
            $error = "Sorry, there was an error uploading the pattern file.";
        }
    } else {
        $error = "A pattern file is required.";
    }

    // 2. Validate essential fields and proceed if no upload error occurred
    if (empty($pattern_name) || empty($category)) {
        $error = "Pattern Name and Category are required fields.";
    } elseif ($file_path && $conn) {
        // 3. Insert into Database
        try {
            $sql = "INSERT INTO patterns (pattern_name, category, image_path) 
                    VALUES (:name, :category, :path)";
            $stmt = $conn->prepare($sql);
            
            $stmt->execute([
                ':name' => $pattern_name,
                ':category' => $category,
                ':path' => $file_path // This is the full path: patterns_uploads/unique_name.pdf
            ]);

            $message = "Pattern '" . htmlspecialchars($pattern_name) . "' added successfully!";
            
            // Redirect to pattern library after success
            header("Location: patterns.php?message=" . urlencode($message));
            exit;

        } catch(PDOException $e) {
            $error = "Error adding pattern to database: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Pattern</title>
    <link rel="stylesheet" href="style.css"> 
</head>
<body>
    <header>
        <div class="nav-bar">
            <h1 class="logo">Klinchet Patterns</h1>
            <nav>
                <a href="dashboard.php">Dashboard</a>
                <a href="patterns.php">Pattern Library</a>
                <a href="gallery.php">Gallery</a>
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
            <h2>Add New Pattern to Library</h2>
            <form action="add_pattern.php" method="POST" enctype="multipart/form-data">
                
                <label for="pattern_name">Pattern Name:</label>
                <input type="text" id="pattern_name" name="pattern_name" required placeholder="e.g., Simple Shell Stitch Hat">

                <label for="category">Category:</label>
                <input type="text" id="category" name="category" required placeholder="e.g., Beanie, Afghan, Amigurumi">
                
                <label for="pattern_file">Upload Pattern File (PDF, Image, etc.):</label>
                <input type="file" id="pattern_file" name="pattern_file" required accept=".pdf,image/*">
                
                <button type="submit">Upload Pattern</button>
            </form>
        </div>
    </main>
</body>
</html>