<?php
// includes/config.php

$host = 'localhost';
$dbname = 'ecommerce_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Fetch objects by default
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Ensure Master Admin exists and is the only admin
    $admin_id = 'admin';
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
    $stmt->execute([$admin_id]);
    if ($stmt->fetchColumn() == 0) {
        $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (full_name, email, password, role) VALUES ('System Admin', ?, ?, 'admin')")->execute([$admin_id, $hashed_password]);
    }
    // Delete any other admins to enforce "only one admin user in the system" rule
    $pdo->prepare("DELETE FROM users WHERE role = 'admin' AND email != ?")->execute([$admin_id]);

} catch (PDOException $e) {
    die("Database Connection failed: " . $e->getMessage());
}

session_start();

// Utility function to sanitize input
function h($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Redirect utility
function redirect($url) {
    header("Location: $url");
    exit;
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}
?>
