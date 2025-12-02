<?php
// --- CONFIGURATION & DATABASE SETUP ---
$servername = "127.0.0.1";
$username = "root"; 
$password = ""; 
$dbname = "Klinechet"; 

$upload_dir = 'progress_images/'; 

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$conn = null;
$project = null;
$error = '';
$message = '';
$project_id = $_GET['id'] ?? null;

// Ensure ID is present
if (!$project_id || !is_numeric($project_id)) {
    header('Location: dashboard.php?error=' . urlencode('Invalid project ID.'));
    exit;
}

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // --- FETCH CURRENT PROJECT DETAILS ---
    $stmt = $conn->prepare("SELECT * FROM projects WHERE id = :id");
    $stmt->execute([':id' => $project_id]);
    $project = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$project) {
        $error = "Project not found.";
        $project_id = null; // Prevent update attempts later
    }

} catch(PDOException $e) {
    $error = "Database Connection Failed: " . $e->getMessage();
}

// --- HANDLE FORM SUBMISSION (UPDATE) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $project && $conn) {
    
    // Capture ALL updated variables from the form
    $updated_name = $_POST['project_name']; 
    $updated_category = $_POST['category'];
    $updated_status = $_POST['status'];
    $updated_theme = $_POST['color_theme'];
    $updated_yarn = $_POST['yarn_type'] ?? ''; // NEW: Capture yarn type
    $updated_notes = $_POST['notes'];
    
    // Capture SALE fields
    $updated_is_for_sale = isset($_POST['is_for_sale']) ? 1 : 0; // Capture checkbox
    $updated_sale_price = $_POST['sale_price'] ?? null;          // Capture price

    $current_image_path = $project['progress_image_path']; 

    // Handle image upload if a new file is provided
    if (isset($_FILES['progress_image']) && $_FILES['progress_image']['error'] == UPLOAD_ERR_OK) {
        $file_info = $_FILES['progress_image'];
        $file_tmp = $file_info['tmp_name'];
        $file_extension = pathinfo($file_info['name'], PATHINFO_EXTENSION);
        
        $unique_filename = uniqid('proj_') . '.' . $file_extension;
        $target_file = $upload_dir . $unique_filename;
        
        if (move_uploaded_file($file_tmp, $target_file)) {
            // Success: Set new path and delete old image if it wasn't the default
            if ($current_image_path && $current_image_path !== 'placeholder.jpg' && file_exists($current_image_path)) {
                unlink($current_image_path);
            }
            $current_image_path = $target_file;
        } else {
            $error = "Error moving uploaded file. Update failed.";
            goto end_update;
        }
    }
    
    // If no upload error, proceed with DB update
    if (empty($error)) {
        try {
            // UPDATED SQL: Included yarn_type, is_for_sale, and sale_price
            $sql = "UPDATE projects SET 
                    project_name = :name,      
                    category = :category,      
                    status = :status, 
                    color_theme = :theme, 
                    yarn_type = :yarn_type,   
                    notes = :notes, 
                    progress_image_path = :image_path,
                    is_for_sale = :is_for_sale,
                    sale_price = :sale_price 
                    WHERE id = :id";
            
            $stmt = $conn->prepare($sql);
            
            // Execute with ALL parameters
            $stmt->execute([
                ':name' => $updated_name,     
                ':category' => $updated_category, 
                ':status' => $updated_status,
                ':theme' => $updated_theme,
                ':yarn_type' => $updated_yarn,
                ':notes' => $updated_notes,
                ':image_path' => $current_image_path,
                ':is_for_sale' => $updated_is_for_sale,
                ':sale_price' => $updated_sale_price,
                ':id' => $project_id
            ]);

            $message = "Project **{$updated_name}** updated successfully!";
            
            // Re-fetch project data to display latest updates on the page
            $stmt = $conn->prepare("SELECT * FROM projects WHERE id = :id");
            $stmt->execute([':id' => $project_id]);
            $project = $stmt->fetch(PDO::FETCH_ASSOC);

        } catch(PDOException $e) {
            $error = "Error updating project data: " . $e->getMessage();
        }
    }
    
    end_update:
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Project: <?php echo htmlspecialchars($project['project_name'] ?? 'Loading...'); ?></title>
    <link rel="stylesheet" href="style.css"> 
    <style>
        .form-row { margin-bottom: 15px; }
        .current-image-container { 
            margin-bottom: 20px; 
            border: 1px solid #ddd; 
            padding: 10px; 
            text-align: center;
            max-width: 300px;
            margin-left: auto;
            margin-right: auto;
        }
        .current-image-container img { 
            max-width: 100%; 
            height: auto; 
            border-radius: 4px;
        }
        .form-row.sale-fields {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 20px;
            padding: 10px;
            border: 1px dashed #5cb85c;
            border-radius: 4px;
            margin-top: 15px;
        }
        .form-row.sale-fields label {
            margin: 0;
            font-weight: bold;
            color: #5cb85c;
        }
        .form-row.sale-fields input[type="checkbox"] {
            transform: scale(1.3);
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <header>
        <div class="nav-bar">
            <h1 class="logo">Edit Project</h1>
            <nav>
                <a href="dashboard.php">Dashboard</a>
                <a href="gallery.php">Gallery</a>
                <a href="patterns.php">Patterns</a>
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

        <?php if ($project): ?>
            <div class="form-card">
                <h2>Editing: <?php echo htmlspecialchars($project['project_name']); ?> (ID: <?php echo $project['id']; ?>)</h2>
                
                <div class="current-image-container">
                    <p>Current Image:</p>
                    <img src="<?php echo htmlspecialchars($project['progress_image_path'] ?? 'placeholder.jpg'); ?>" 
                         alt="<?php echo htmlspecialchars($project['project_name']); ?>">
                </div>

                <form action="edit_project.php?id=<?php echo $project['id']; ?>" method="POST" enctype="multipart/form-data">
                    
                    <label for="project_name">Project Name</label>
                    <input type="text" id="project_name" name="project_name" 
                           value="<?php echo htmlspecialchars($project['project_name'] ?? ''); ?>" required>

                    <label for="category">Category</label>
                    <input type="text" id="category" name="category" 
                           value="<?php echo htmlspecialchars($project['category'] ?? ''); ?>" 
                           placeholder="e.g., Blanket, Amigurumi">

                    <label for="status">Status</label>
                    <select id="status" name="status" required>
                        <?php $current_status = $project['status'] ?? ''; ?>
                        <option value="In Progress" <?php echo ($current_status == 'In Progress' ? 'selected' : ''); ?>>In Progress</option>
                        <option value="Completed" <?php echo ($current_status == 'Completed' ? 'selected' : ''); ?>>Completed</option>
                        <option value="Abandoned" <?php echo ($current_status == 'Abandoned' ? 'selected' : ''); ?>>Abandoned</option>
                    </select>

                    <label for="color_theme">Color/Theme</label>
                    <input type="text" id="color_theme" name="color_theme" 
                           value="<?php echo htmlspecialchars($project['color_theme'] ?? ''); ?>" 
                           placeholder="e.g., Mint Green & White">

                    <label for="yarn_type">Yarn Type Used</label>
                    <input type="text" id="yarn_type" name="yarn_type" 
                           value="<?php echo htmlspecialchars($project['yarn_type'] ?? ''); ?>" 
                           placeholder="e.g., Acrylic, Cotton Blend">
                    <div class="form-row sale-fields">
                        <label for="is_for_sale" style="display: flex; align-items: center; gap: 5px;">
                            <input type="checkbox" id="is_for_sale" name="is_for_sale" value="1" 
                                   <?php echo (isset($project['is_for_sale']) && $project['is_for_sale'] == 1) ? 'checked' : ''; ?>>
                            Mark as **FOR SALE**
                        </label>
                        <input type="number" name="sale_price" 
                               value="<?php echo htmlspecialchars($project['sale_price'] ?? ''); ?>" 
                               placeholder="Sale Price (e.g., 49.99)" 
                               step="0.01" style="width: 150px;">
                    </div>
                    <label for="notes">Notes</label>
                    <textarea id="notes" name="notes" placeholder="Notes on pattern, changes, or sizing..."><?php echo htmlspecialchars($project['notes'] ?? ''); ?></textarea>
                    
                    <label for="progress_image" class="file-label">Update Progress Image (Optional)</label>
                    <input type="file" id="progress_image" name="progress_image">

                    <button type="submit">Update Project Details</button>
                    
                </form>
            </div>
        <?php endif; ?>

    </main>
</body>
</html>