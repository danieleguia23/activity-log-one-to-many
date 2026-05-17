<?php
require 'db.php';
$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
        $stmt->execute([$username, $password]);
        
        logActivity($pdo, $username, 'CREATE', "Registered a new user account: $username");
        $message = "Registration successful! You can now log in.";
    } catch (Exception $e) {
        $message = "Username already exists or error occurred.";
    }
}
?>
<!DOCTYPE html>
<html>
<head><title>Register</title></head>
<body style="font-family: Arial, sans-serif; margin: 40px; background-color: #f9f9f9;">
    <h2>III. USER REGISTRATION</h2>
    <?php if($message) echo "<p style='color:green; font-weight:bold;'>$message</p>"; ?>
    <form method="POST">
        <input type="text" name="username" placeholder="Username (Type duaneivan)" required style="padding: 8px; width: 250px;"><br><br>
        <input type="password" name="password" placeholder="Password" required style="padding: 8px; width: 250px;"><br><br>
        <button type="submit" style="padding: 8px 15px; cursor: pointer;">Register Account</button>
    </form>
    <p><a href="login.php">Go to Login</a></p>
</body>
</html>