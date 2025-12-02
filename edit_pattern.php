<?php
// --- CONFIGURATION & DATABASE SETUP ---
$servername = "127.0.0.1";
$username = "root"; 
$password = ""; 
$dbname = "Klinechet"; 

$conn = null;
$message = '';
$error = '';
$pattern = null;
$pattern_id = $_GET['id'] ?? null;

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    $error = "Database Connection Failed: " . $e->getMessage();
}

// --- Function to Delete Files Safely ---
function deleteFile($path) {
    if ($path && file_exists($path)) {
        return unlink($path);
    }
    return true; // Return true if there was no path or file didn't exist
}

// ----------------------------------------------------
// --- 1. HANDLE DELETE ACTION ---
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete']) && $pattern_id && $conn) {
    try {
        // Fetch current file path before deleting the record
        $stmt_fetch = $conn->prepare("SELECT image_path FROM patterns WHERE id = :id");
        $stmt_fetch->execute([':id' => $pattern_id]);
        $old_path = $stmt_fetch->fetchColumn();

        // Delete the pattern file from the server
        deleteFile($old_path);
        
        // Delete the record from the database
        $stmt_delete = $conn->prepare("DELETE FROM patterns WHERE id = :id");
        $stmt_delete->execute([':id' => $pattern_id]);

        $message = "Pattern successfully deleted.";
        header("Location: patterns.php?message=" . urlencode($message));
        exit;

    } catch(PDOException $e) {
        $error = "Deletion failed: " . $e->getMessage();
    }
}

// ----------------------------------------------------
// --- 2. HANDLE UPDATE ACTION ---
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update']) && $pattern_id && $conn) {
    
    $new_name = trim($_POST['pattern_name']);
    $new_category = trim($_POST['category']);
    $file_path_update = null; // Path to be updated in DB

    // Start by fetching the current data (needed for old file path)
    $stmt_fetch = $conn->prepare("SELECT image_path FROM patterns WHERE id = :id");
    $stmt_fetch->execute([':id' => $pattern_id]);
    $current_pattern = $stmt_fetch->fetch(PDO::FETCH_ASSOC);

    if (!$current_pattern) {
        $error = "Pattern not found for update.";
    } else {
        $file_path_update = $current_pattern['image_path']; // Default to current path

        // Handle NEW File Upload
        if (isset($_FILES["pattern_file"]) && $_FILES["pattern_file"]["error"] == 0) {
            $target_dir = "patterns_uploads/"; 
            $file_name = basename($_FILES["pattern_file"]["name"]);
            $unique_name = time() . "_" . $file_name;
            $target_file = $target_dir . $unique_name;
            
            if (move_uploaded_file($_FILES["pattern_file"]["tmp_name"], $target_file)) {
                // Delete the old file if it exists and a new one was uploaded
                deleteFile($current_pattern['image_path']);
                $file_path_update = $target_file; 
            } else {
                $error = "Error uploading new file. Update cancelled.";
            }
        }

        // Proceed with update if no critical error occurred
        if (!$error) {
            try {
                $sql = "UPDATE patterns SET pattern_name = :name, category = :category, image_path = :path WHERE id = :id";
                $stmt = $conn->prepare($sql);
                
                $stmt->execute([
                    ':name' => $new_name,
                    ':category' => $new_category,
                    ':path' => $file_path_update,
                    ':id' => $pattern_id
                ]);

                $message = "Pattern updated successfully!";
                
                // Re-fetch data to show updated view
                // Continue to the FETCH DATA section below
                
            } catch(PDOException $e) {
                $error = "Error updating pattern: " . $e->getMessage();
            }
        }
    }
}

// ----------------------------------------------------
// --- 3. FETCH DATA (for display) ---
// ----------------------------------------------------
if ($pattern_id && $conn) {
    try {
        $stmt = $conn->prepare("SELECT id, pattern_name, category, image_path FROM patterns WHERE id = :id");
        $stmt->execute([':id' => $pattern_id]);
        $pattern = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$pattern) {
            $error = "Pattern not found.";
        }
    } catch(PDOException $e) {
        $error = "Error fetching pattern data: " . $e->getMessage();
    }
}

if (!$pattern_id) {
    $error = "No pattern ID provided.";
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Pattern</title>
    <link rel="stylesheet" href="style.css"> 
    <style>
        .delete-section {
            background-color: #fdd;
            border: 1px solid #f99;
            padding: 15px;
            margin-top: 30px;
            border-radius: 8px;
        }
        .delete-btn {
            background-color: #CC0000;
            margin-top: 10px;
        }
    </style>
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

        <?php if ($pattern): ?>
            <div class="form-card">
                <h2>Edit Pattern: <?php echo htmlspecialchars($pattern['pattern_name']); ?></h2>
                <form action="edit_pattern.php?id=<?php echo $pattern['id']; ?>" method="POST" enctype="multipart/form-data">
                    
                    <label for="pattern_name">Pattern Name:</label>
                    <input type="text" id="pattern_name" name="pattern_name" required value="<?php echo htmlspecialchars($pattern['pattern_name']); ?>">

                    <label for="category">Category:</label>
                    <input type="text" id="category" name="category" required value="<?php echo htmlspecialchars($pattern['category']); ?>">
                    
                    <p style="margin-bottom: 5px;">**Current File:** <a href="<?php echo htmlspecialchars($pattern['image_path']); ?>" target="_blank"><?php echo htmlspecialchars(basename($pattern['image_path'])); ?></a></p>

                    <label for="pattern_file">Replace Pattern File (Optional - Upload new file):</label>
                    <input type="file" id="pattern_file" name="pattern_file" accept=".pdf,image/*">
                    
                    <button type="submit" name="update" class="view-btn">Save Changes</button>
                </form>
            </div>

            <div class="delete-section">
                <h3>Danger Zone</h3>
                <p>Use the delete button below to permanently remove this pattern and its associated file from the library and server.</p>
                
                <form action="edit_pattern.php?id=<?php echo $pattern['id']; ?>" method="POST" onsubmit="return confirm('ARE YOU SURE you want to delete the pattern: <?php echo htmlspecialchars($pattern['pattern_name']); ?>? This cannot be undone.');">
                    <input type="hidden" name="delete" value="1">
                    <button type="submit" class="view-btn delete-btn">Delete Pattern</button>
                </form>
            </div>

        <?php elseif (!$error): ?>
            <div class="error-message">Could not load pattern details.</div>
        <?php endif; ?>
    </main>
</body>
</html>