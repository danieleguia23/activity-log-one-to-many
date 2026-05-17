<?php
$host = '127.0.0.1';
$db   = 'blog_system';
$user = 'root';
$pass = ''; 
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     throw new \PDOException($e->getMessage(), (int)$e->getCode());
}

// Fixed: Keep database strings raw so quotes render cleanly. 
// XSS escaping happens on output layout inside index.php
function logActivity($pdo, $username, $action, $details) {
    $stmt = $pdo->prepare("INSERT INTO activity_logs (username, action_type, details) VALUES (?, ?, ?)");
    $stmt->execute([$username, $action, $details]);
}
?>