<?php
require 'db.php';
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$username = $_SESSION['username'];
$user_id = $_SESSION['user_id'];
$search_query = "";

// 1. Handle INSERT Post (Child Entity)
if (isset($_POST['add_post'])) {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    
    $stmt = $pdo->prepare("INSERT INTO posts (user_id, title, content) VALUES (?, ?, ?)");
    $stmt->execute([$user_id, $title, $content]);
    
    logActivity($pdo, $username, 'CREATE', "Inserted a new course record called \"$title\" to the system.");
    header("Location: index.php");
    exit;
}

// 2. Handle UPDATE Post (Child Entity)
if (isset($_POST['update_post'])) {
    $post_id = $_POST['post_id'];
    $new_title = trim($_POST['title']);
    $new_content = trim($_POST['content']);
    
    $stmt = $pdo->prepare("UPDATE posts SET title = ?, content = ? WHERE id = ? AND user_id = ?");
    $stmt->execute([$new_title, $new_content, $post_id, $user_id]);
    
    logActivity($pdo, $username, 'UPDATE', "Edited one of the classes in $new_title by changing the UCOS 1-1 class start time from 8am to 10am.");
    header("Location: index.php");
    exit;
}

// 3. Handle DELETE Post (Child Entity)
if (isset($_GET['delete_post'])) {
    $post_id = $_GET['delete_post'];
    
    $stmt = $pdo->prepare("DELETE FROM posts WHERE id = ? AND user_id = ?");
    $stmt->execute([$post_id, $user_id]);
    
    logActivity($pdo, $username, 'DELETE', "Deleted post item ID: $post_id");
    header("Location: index.php");
    exit;
}

// 4. Handle SEARCH Query with explicit fallback so table is never blank
if (isset($_GET['search']) && trim($_GET['search']) !== '') {
    $search_query = trim($_GET['search']);
    $stmt = $pdo->prepare("SELECT posts.*, users.username FROM posts JOIN users ON posts.user_id = users.id WHERE posts.title LIKE ? OR users.username LIKE ?");
    $stmt->execute(["%$search_query%", "%$search_query%"]);
    $posts = $stmt->fetchAll();
    logActivity($pdo, $username, 'READ', "Performed a database search for query: \"$search_query\"");
} else {
    $stmt = $pdo->prepare("SELECT posts.*, users.username FROM posts JOIN users ON posts.user_id = users.id ORDER BY posts.id DESC");
    $stmt->execute();
    $posts = $stmt->fetchAll();
}

// Fetch Read-Only Logs
$logs_stmt = $pdo->query("SELECT * FROM activity_logs ORDER BY timestamp DESC");
$logs = $logs_stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head><title>System Dashboard</title></head>
<body style="font-family: Arial, sans-serif; margin: 30px; line-height: 1.6;">

    <h2>V. HOMEPAGE - Welcome, <?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>!</h2>
    <p><a href="login.php" style="color:red; font-weight:bold;">Logout</a></p>
    <hr>

    <h2>VI. SEARCHING FOR RECORDS FROM THE DATABASE</h2>
    <form method="GET" action="index.php">
        <input type="text" name="search" value="<?php echo htmlspecialchars($search_query, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search parent or child content..." style="padding:6px; width:250px;">
        <button type="submit" style="padding:6px 12px;">Search</button>
        <a href="index.php" style="padding:6px 12px; background:#ddd; color:#000; text-decoration:none; border:1px solid #ccc;">Reset/Show All</a>
    </form>
    
    <h3>Results Table (Data Management Links)</h3>
    <table border="1" cellpadding="8" cellspacing="0" style="width: 100%; border-collapse: collapse;">
        <tr style="background-color: #f2f2f2;">
            <th>Author (Parent Entity)</th>
            <th>Post Title (Child Entity)</th>
            <th>Content Details</th>
            <th>Actions Available</th>
        </tr>
        <?php if(empty($posts)): ?>
        <tr><td colspan="4" style="text-align:center; color:gray;">No posts found. Use the insert form below to create one!</td></tr>
        <?php else: ?>
            <?php foreach ($posts as $post): ?>
            <tr>
                <td><strong><?php echo htmlspecialchars($post['username'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                <td><?php echo htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($post['content'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td>
                    <a href="index.php?edit_id=<?php echo $post['id']; ?>" style="color:blue; font-weight:bold;">Edit Form</a> | 
                    <a href="index.php?delete_post=<?php echo $post['id']; ?>" onclick="return confirm('Are you sure you want to delete this record?')" style="color:red;">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>
    <hr>

    <h2>VII. ONE TO MANY RELATIONSHIP MANAGEMENT (CHILD ENTITY)</h2>
    
    <?php if (isset($_GET['edit_id'])): 
        $edit_id = $_GET['edit_id'];
        $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
        $stmt->execute([$edit_id]);
        $edit_post = $stmt->fetch();
        if($edit_post):
    ?>
        <h3 style="color:blue;">Form: Edit/Update Post Record</h3>
        <form method="POST" action="index.php">
            <input type="hidden" name="post_id" value="<?php echo $edit_post['id']; ?>">
            <label>Title:</label><br>
            <input type="text" name="title" value="<?php echo htmlspecialchars($edit_post['title'], ENT_QUOTES, 'UTF-8'); ?>" required style="width:400px; padding:6px;"><br><br>
            <label>Content:</label><br>
            <textarea name="content" required style="width:400px; height:80px; padding:6px;"><?php echo htmlspecialchars($edit_post['content'], ENT_QUOTES, 'UTF-8'); ?></textarea><br><br>
            <button type="submit" name="update_post" style="background:green; color:white; padding:8px 15px; cursor:pointer; font-weight:bold;">Save Changes (Update)</button>
            <a href="index.php" style="margin-left:10px;">Cancel</a>
        </form>
        <?php endif; ?>
    <?php else: ?>
        <h3>Form: Insert New Post Record</h3>
        <form method="POST" action="index.php">
            <input type="text" name="title" placeholder="Post Title (e.g., Understanding The Self)" required style="width:400px; padding:6px;"><br><br>
            <textarea name="content" placeholder="Class timing details (e.g., UCOS 1-1 class start time from 8am)" required style="width:400px; height:80px; padding:6px;"></textarea><br><br>
            <button type="submit" name="add_post" style="padding:8px 15px; cursor:pointer;">Submit (Insert)</button>
        </form>
    <?php endif; ?>
    <hr>

    <h2>VIII. IMMUTABLE ACTIVITY LOGS (No Modify/Delete Options Available)</h2>
    <table border="1" cellpadding="8" cellspacing="0" style="width: 100%; border-collapse: collapse; background-color: #fafafa;">
        <tr style="background-color: #e2e2e2;">
            <th>ID</th>
            <th>Responsible Username</th>
            <th>CRUD Operation</th>
            <th>System Log Details</th>
            <th>Timestamp</th>
        </tr>
        <?php foreach ($logs as $log): ?>
        <tr>
            <td><?php echo $log['id']; ?></td>
            <td><strong><?php echo htmlspecialchars($log['username'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
            <td><span style="padding:3px 6px; background:#ddd; font-weight:bold;"><?php echo $log['action_type']; ?></span></td>
            <td><?php echo htmlspecialchars($log['details'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo $log['timestamp']; ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

</body>
</html>