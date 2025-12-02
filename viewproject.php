<?php
include 'db.php';

// Get project ID from URL
if (!isset($_GET['id'])) {
    die("Project not found.");
}

$project_id = intval($_GET['id']);

// Fetch project details
$project = $conn->query("SELECT * FROM patterns WHERE id = $project_id")->fetch_assoc();

// Handle new progress upload
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $note = mysqli_real_escape_string($conn, $_POST['note']);

    $target_dir = "uploads/project_images/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $target_file = $target_dir . basename($_FILES["progress_image"]["name"]);
    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

    if (in_array($imageFileType, ["jpg", "jpeg", "png", "gif"])) {
        if (move_uploaded_file($_FILES["progress_image"]["tmp_name"], $target_file)) {
            $conn->query("INSERT INTO project_progress (project_id, image_path, note) VALUES ($project_id, '$target_file', '$note')");
            echo "<script>alert('Progress image uploaded successfully!'); window.location.href='view_project.php?id=$project_id';</script>";
        } else {
            echo "<script>alert('Error uploading image.');</script>";
        }
    } else {
        echo "<script>alert('Invalid file type. Only JPG, PNG, or GIF allowed.');</script>";
    }
}

// Fetch all progress images
$progress = $conn->query("SELECT * FROM project_progress WHERE project_id = $project_id ORDER BY uploaded_at ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($project['pattern_name']); ?> | Klinchet Progress</title>
<style>
body {
    font-family: 'Poppins', sans-serif;
    background: #fff;
    margin: 0;
    color: #333;
}
header {
    background: #000;
    color: white;
    padding: 15px 40px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
header h1 { color: red; }
nav a {
    color: white;
    margin-left: 20px;
    text-decoration: none;
    font-weight: bold;
}
nav a:hover { color: red; }

.container {
    width: 80%;
    margin: 40px auto;
}
h2 {
    border-left: 5px solid red;
    padding-left: 10px;
    color: black;
}
.upload-box {
    background: #f9f9f9;
    padding: 25px;
    border-radius: 10px;
    margin-top: 20px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}
input[type="file"], textarea {
    width: 100%;
    margin-top: 10px;
    padding: 10px;
    border: 2px solid red;
    border-radius: 8px;
}
button {
    background: black;
    color: white;
    border: none;
    padding: 10px 20px;
    margin-top: 15px;
    border-radius: 8px;
    cursor: pointer;
}
button:hover { background: red; }

.gallery {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 25px;
    margin-top: 40px;
}
.card {
    background: white;
    border: 2px solid #eee;
    border-radius: 12px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);
    text-align: center;
    overflow: hidden;
}
.card img {
    width: 100%;
    height: 250px;
    object-fit: cover;
}
.card p {
    padding: 10px;
    font-size: 14px;
    color: #444;
}
footer {
    background: #000;
    color: white;
    text-align: center;
    padding: 20px;
    margin-top: 40px;
}
</style>
</head>
<body>

<header>
    <h1>@2025 Klinchet</h1>
    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="cart.php">Cart</a>
        <a href="patterns.php">Patterns</a>
        <a href="gallery.php">Gallery</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<div class="container">
    <h2><?php echo htmlspecialchars($project['pattern_name']); ?> Progress</h2>

    <div class="upload-box">
        <h3>Add Progress Photo</h3>
        <form action="" method="POST" enctype="multipart/form-data">
            <input type="file" name="progress_image" accept="image/*" required>
            <textarea name="note" rows="3" placeholder="Add a short note about this stage..." required></textarea>
            <button type="submit">Upload Progress</button>
        </form>
    </div>

    <div class="gallery">
        <?php while($row = $progress->fetch_assoc()) { ?>
        <div class="card">
            <img src="<?php echo $row['image_path']; ?>" alt="Progress">
            <p><?php echo nl2br(htmlspecialchars($row['note'])); ?></p>
            <small>Uploaded on: <?php echo $row['uploaded_at']; ?></small>
        </div>
        <?php } ?>
    </div>
</div>

<footer>
    &copy; 2025 Klinchet | All Rights Reserved
</footer>

</body>
</html>
