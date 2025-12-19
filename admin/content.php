<?php
session_start();
include("../connect.php");


if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}


$message = '';
if (isset($_GET['msg'])) {
    $message = htmlspecialchars($_GET['msg']);
}


$create_content_sql = "CREATE TABLE IF NOT EXISTS content (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    page VARCHAR(100) NOT NULL,
    section VARCHAR(100) NOT NULL,
    content TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_page_section (page, section)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
if (!$conn->query($create_content_sql)) {
        $message = 'Error creating content table: ' . $conn->error;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $page = trim($_POST['page']);
    $section = trim($_POST['section']);
    $content = trim($_POST['content']);

    if (empty($page) || empty($section)) {
        $message = 'Page and section are required.';
    } else {
        $stmt = $conn->prepare("SELECT id FROM content WHERE page = ? AND section = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('ss', $page, $section);
            $stmt->execute();
            $result = $stmt->get_result();
            $exists = $result->fetch_assoc();
            $stmt->close();

            if ($exists) {
                $stmt = $conn->prepare("UPDATE content SET content = ?, updated_at = CURRENT_TIMESTAMP WHERE page = ? AND section = ?");
                if ($stmt) {
                    $stmt->bind_param('sss', $content, $page, $section);
                    if ($stmt->execute()) {
                        $stmt->close();
                        header('Location: content.php?msg=' . urlencode('Content updated successfully.'));
                        exit;
                    } else {
                        $message = 'Error updating content: ' . $stmt->error;
                        $stmt->close();
                    }
                } else {
                    $message = 'Prepare failed: ' . $conn->error;
                }
            } else {
                $stmt = $conn->prepare("INSERT INTO content (page, section, content) VALUES (?, ?, ?)");
                if ($stmt) {
                    $stmt->bind_param('sss', $page, $section, $content);
                    if ($stmt->execute()) {
                        $stmt->close();
                        header('Location: content.php?msg=' . urlencode('Content added successfully.'));
                        exit;
                    } else {
                        $message = 'Error adding content: ' . $stmt->error;
                        $stmt->close();
                    }
                } else {
                    $message = 'Prepare failed: ' . $conn->error;
                }
            }
        } else {
            $message = 'Prepare failed: ' . $conn->error;
        }
    }
}


$content_items = $conn->query("SELECT * FROM content ORDER BY page, section");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Content - Admin</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .admin-container { display: flex; min-height: 100vh; }
        .admin-sidebar { width: 250px; background: #343a40; color: white; padding: 20px; }
        .admin-sidebar h3 { margin-top: 0; }
        .admin-sidebar ul { list-style: none; padding: 0; }
        .admin-sidebar li { margin-bottom: 10px; }
        .admin-sidebar a { color: white; text-decoration: none; display: block; padding: 10px; border-radius: 4px; }
        .admin-sidebar a:hover, .admin-sidebar a.active { background: #495057; }
        .admin-main { flex: 1; padding: 20px; }
        .form-section { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .form-row { display: flex; gap: 15px; }
        .form-row .form-group { flex: 1; }
        .btn { padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; }
        .btn-primary { background: #007bff; color: white; }
        .table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .table th, .table td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        .table th { background: #f8f9fa; }
        .message { padding: 10px; margin-bottom: 20px; border-radius: 4px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .content-preview { max-height: 100px; overflow-y: auto; background: #f8f9fa; padding: 8px; border-radius: 4px; font-size: 0.9em; }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-sidebar">
            <h3>Admin Panel</h3>
            <ul>
                <li><a href="index.php">Dashboard</a></li>
                <li><a href="products.php">Products</a></li>
                <li><a href="orders.php">Orders</a></li>
                <li><a href="users.php">Users</a></li>
                <li><a href="categories.php">Categories</a></li>
                <li><a href="banners.php">Banners</a></li>
                <li><a href="content.php" class="active">Content</a></li>
                <li><a href="reports.php">Reports</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
        <div class="admin-main">
            <h1>Manage Content</h1>

            <?php if ($message): ?>
                <div class="message <?php echo strpos($message, 'success') !== false ? 'success' : 'error'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="form-section">
                <h2>Add/Edit Content</h2>
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="page">Page *</label>
                            <select id="page" name="page" required>
                                <option value="">Select Page</option>
                                <option value="home">Home</option>
                                <option value="about">About</option>
                                <option value="contact">Contact</option>
                                <option value="footer">Footer</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="section">Section *</label>
                            <input type="text" id="section" name="section" placeholder="e.g., hero_title, about_text" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="content">Content</label>
                        <textarea id="content" name="content" rows="6" placeholder="Enter HTML content here..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Save Content</button>
                </form>
            </div>

            <div class="form-section">
                <h2>Existing Content</h2>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Page</th>
                            <th>Section</th>
                            <th>Content Preview</th>
                            <th>Last Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($item = $content_items->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['page']); ?></td>
                                <td><?php echo htmlspecialchars($item['section']); ?></td>
                                <td>
                                    <div class="content-preview">
                                        <?php echo htmlspecialchars(substr($item['content'], 0, 100)) . (strlen($item['content']) > 100 ? '...' : ''); ?>
                                    </div>
                                </td>
                                <td><?php echo date('M d, Y H:i', strtotime($item['updated_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>