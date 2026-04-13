<?php
require_once 'includes/config.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $phone = trim($_POST['phone']);
    $role = $_POST['role'];

    if (empty($full_name) || empty($email) || empty($password)) {
        $error = "Please fill in all required fields.";
    } elseif ($role !== 'buyer' && $role !== 'seller') {
        $error = "Invalid role selected.";
    } elseif (strtolower($email) === 'admin') {
        $error = "The ID 'admin' is reserved for system use.";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = "Email is already registered.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, phone, role) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$full_name, $email, $hashed_password, $phone, $role])) {
                $success = "Registration successful! You can now <a href='login.php' style='color:var(--primary-color)'>login here</a>.";
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="form-container">
    <h2 style="margin-bottom: 1.5rem; text-align: center;">Join CampusBuy</h2>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo h($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label for="full_name">Full Name *</label>
            <input type="text" id="full_name" name="full_name" required>
        </div>
        <div class="form-group">
            <label for="email">College Email *</label>
            <input type="email" id="email" name="email" required>
        </div>
        <div class="form-group">
            <label for="phone">Phone Number (Optional)</label>
            <input type="text" id="phone" name="phone">
        </div>
        <div class="form-group">
            <label for="password">Password *</label>
            <input type="password" id="password" name="password" required>
        </div>
        <div class="form-group">
            <label for="role">I want to...</label>
            <select name="role" id="role" required>
                <option value="buyer">Buy Items (Buyer)</option>
                <option value="seller">Sell Items (Seller)</option>
            </select>
        </div>
        <button type="submit" class="btn" style="width: 100%;">Sign Up</button>
    </form>
    
    <p style="text-align: center; margin-top: 1.5rem; color: var(--text-secondary);">
        Already have an account? <a href="login.php" style="color: var(--primary-color); text-decoration: none;">Login</a>
    </p>
</div>

<?php require_once 'includes/footer.php'; ?>
