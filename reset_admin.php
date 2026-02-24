<?php
require 'database/config.php';


// Password baru
$newPassword = "admin123";

// Hash password baru
$hash = password_hash($newPassword, PASSWORD_BCRYPT);

// Update database
$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
$stmt->execute([$hash, "admin"]);

echo "Password System Admin berjaya di-reset!";
?>

