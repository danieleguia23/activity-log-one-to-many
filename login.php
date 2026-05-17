<?php
require 'db.php';
session_start();
$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_id'] = $user['id'];
        
        logActivity($pdo, $username, 'READ', "User logged in successfully.");
        header("Location: index.php");
        exit;
    } else {
        $error = "Invalid username or password.";
    }
}
?>
<!DOCTYPE html>
<html>
<head><title>Login</title></head>
<body style="font-family: Arial, sans-serif; margin: 40px; background-color: #f9f9f9;">
    <h2>IV. USER LOGGING IN</h2>
    <?php if($error) echo "<p style='color:red; font-weight:bold;'>$error</p>"; ?>
    <form method="POST">
        <input type="text" name="username" placeholder="Username" required style="padding: 8px; width: 250px;"><br><br>
        <input type="password" name="password" placeholder="Password" required style="padding: 8px; width: 250px;"><br><br>
        <button type="submit" style="padding: 8px 15px; cursor: pointer;">Login</button>
    </form>
</body>
</html>