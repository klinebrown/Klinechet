<?php
// --- CONFIGURATION & DATABASE SETUP ---
$servername = "127.0.0.1";
$username = "root"; 
$password = ""; // Use "" or null, matching what works for your dashboard.php
$dbname = "Klinechet"; 
$upload_dir = 'project_images/'; 

$conn = null;
try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database Connection Failed for Edit Page.");
}

$project = null;
$message = '';
$error = '';
$project_id = $_GET['id'] ?? null;

// --- 1. FETCH PROJECT DETAILS ---
if ($project_id) {
    try {
        $stmt = $conn->prepare("SELECT * FROM projects WHERE id = :id");
        $stmt->execute([':id' => $project_id]);
        $project = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$project) {
            die("Error: Project not found.");
        }
    } catch(PDOException $e) {
        die("Error fetching project: " . $e->getMessage());
    }
} else {
    die("Error: No project ID specified.");
}

// --- 3. HANDLE FORM SUBMISSION (UPDATE LOGIC) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_project'])) {
    
    // Get Updated Form Data
    $updated_status = $_POST['status'];
    $updated_theme = $_POST['color_theme'];
    $updated_notes = $_POST['notes'];
    $current_image_path = $project['progress_image_path']; // Start with existing path

    // Handle NEW Image Upload
    if (isset($_FILES['progress_image']) && $_FILES['progress_image']['error'] == UPLOAD_ERR_OK) {
        $file_info = $_FILES['progress_image'];
        $file_tmp = $file_info['tmp_name'];
        $file_ext = pathinfo($file_info['name'], PATHINFO_EXTENSION);
        
        $unique_filename = uniqid('proj_') . '.' . $file_ext;
        $target_file = $upload_dir . $unique_filename;
        
        if (move_uploaded_file($file_tmp, $target_file)) {
            $current_image_path = $target_file; // Use the new path

            // Optional: Delete the old image file if it exists and is not the default
            if ($project['progress_image_path'] && file_exists($project['progress_image_path'])) {
                 // unlink($project['progress_image_path']);
            }
        } else {
            $error = "Error uploading new image. Keeping old image.";
        }
    }

    // Update Database
    try {
        $sql = "UPDATE projects SET 
                status = :status, 
                color_theme = :theme, 
                notes = :notes, 
                progress_image_path = :image_path 
                WHERE id = :id";
                
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':status' => $updated_status,
            ':theme' => $updated_theme,
            ':notes' => $updated_notes,
            ':image_path' => $current_image_path,
            ':id' => $project_id
        ]);
        
        $message = "Project **{$project['project_name']}** updated successfully!";

        // Refresh the project data to show updates on the form immediately
        $project['status'] = $updated_status;
        $project['color_theme'] = $updated_theme;
        $project['notes'] = $updated_notes;
        $project['progress_image_path'] = $current_image_path;

    } catch(PDOException $e) {
        $error = "Error updating project: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Project: <?php echo htmlspecialchars($project['project_name']); ?></title>
    <link rel="stylesheet" href="style.css"> 
</head>
<body>
    <header>
        <div class="nav-bar">
            <h1 class="logo">Klinchet Dashboard</h1>
            <div class="search-bar">
                <input type="text" placeholder="Search projects...">
            </div>
            <nav>
                <a href="dashboard.php">Dashboard</a>
                <a href="#">Gallery</a>
                <a href="#">Logout</a>
            </nav>
        </div>
    </header>

    <main class="container">
        
        <?php if ($message): ?>
            <div class="success-message"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="form-card">
            <h2>Editing Project: <?php echo htmlspecialchars($project['project_name']); ?></h2>
            <div class="current-image-status">
                <img src="<?php echo htmlspecialchars($project['progress_image_path']); ?>" 
                     alt="Current progress" class="project-image-small">
                <div>
                    <p><strong>Current Status:</strong> <?php echo htmlspecialchars($project['status']); ?></p>
                    <p><strong>Colors:</strong> <?php echo htmlspecialchars($project['color_theme']); ?></p>
                </div>
            </div>
            
            <form action="edit_project.php?id=<?php echo $project['id']; ?>" method="POST" enctype="multipart/form-data">
                
                <label for="project_name">Project Name (Read-Only)</label>
                <input type="text" value="<?php echo htmlspecialchars($project['project_name']); ?>" disabled>
                
                <div class="form-row">
                    <select name="status" required>
                        <option value="Started" <?php echo ($project['status'] == 'Started') ? 'selected' : ''; ?>>Started</option>
                        <option value="In Progress" <?php echo ($project['status'] == 'In Progress') ? 'selected' : ''; ?>>In Progress</option>
                        <option value="Completed" <?php echo ($project['status'] == 'Completed') ? 'selected' : ''; ?>>Completed</option>
                    </select>
                    
                    <input type="text" name="color_theme" 
                           value="<?php echo htmlspecialchars($project['color_theme']); ?>" 
                           placeholder="Exact Colour Themes" required>
                </div>
                
                <label for="progress_image" class="file-label">Upload NEW Progress Picture (Optional)</label>
                <input type="file" id="progress_image" name="progress_image" accept="image/*">

                <label for="notes">Notes</label>
                <textarea name="notes" placeholder="Update your notes here"><?php echo htmlspecialchars($project['notes']); ?></textarea>

                <button type="submit" name="update_project">Update Project Progress</button>
            </form>
        </div>
        <br>
        <a href="dashboard.php" class="edit-btn" style="background-color: #555;">← Back to Dashboard</a>

    </main>
</body>
</html>
<style>
/* Add this to your style.css or within <style> tags here */
.current-image-status {
    display: flex;
    align-items: center;
    margin-bottom: 20px;
    padding: 10px;
    border: 1px dashed #ddd;
    border-radius: 4px;
}
.project-image-small {
    width: 100px;
    height: 100px;
    object-fit: cover;
    margin-right: 15px;
    border-radius: 4px;
}
</style>