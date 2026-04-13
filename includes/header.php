<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CampusBuy | College Marketplace</title>
    <meta name="description" content="Buy and sell products within your campus community safely and easily.">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav>
        <div class="brand">
            <a href="index.php">CampusBuy</a>
        </div>
        <ul>
            <li><a href="index.php">Home</a></li>
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php $role = $_SESSION['role'] ?? 'buyer'; ?>
                
                <?php if ($role === 'admin'): ?>
                    <li><a href="admin.php">Admin Panel</a></li>
                <?php else: ?>
                    <li><a href="dashboard.php">Dashboard</a></li>
                <?php endif; ?>
                
                <?php if ($role === 'seller'): ?>
                    <li><a href="add_product.php">Sell Item</a></li>
                <?php endif; ?>
                
                <?php if ($role !== 'admin'): ?>
                    <li><a href="contact_admin.php">Contact Admin</a></li>
                <?php endif; ?>
                
                <li><a href="messages.php">Messages</a></li>
                <li><a href="logout.php" class="btn btn-outline" style="padding: 0.4rem 1rem;">Logout</a></li>
            <?php else: ?>
                <li><a href="login.php">Login</a></li>
                <li><a href="register.php" class="btn" style="padding: 0.4rem 1rem;">Sign Up</a></li>
            <?php endif; ?>
        </ul>
    </nav>
    <main class="container">
