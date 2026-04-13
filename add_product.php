<?php
require_once 'includes/config.php';

if (!isLoggedIn() || !isset($_SESSION['role']) || $_SESSION['role'] !== 'seller') {
    redirect('dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $price = trim($_POST['price']);
    $quantity = (int)$_POST['quantity'];
    $image_url = '';

    // Handle file upload
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['product_image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            // Create uploads directory if it doesn't exist
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }
            $new_filename = uniqid() . '.' . $ext;
            $destination = 'uploads/' . $new_filename;
            
            if (move_uploaded_file($_FILES['product_image']['tmp_name'], $destination)) {
                $image_url = $destination;
            } else {
                $error = "Failed to upload image.";
            }
        } else {
            $error = "Invalid file type. Only JPG, PNG and GIF allowed.";
        }
    }

    if (empty($title) || empty($description) || empty($price)) {
        $error = "Please fill in all required fields.";
    } elseif (!is_numeric($price)) {
        $error = "Price must be a valid number.";
    } elseif (empty($error)) {
        $stmt = $pdo->prepare("INSERT INTO products (seller_id, title, description, price, quantity, image_url) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$_SESSION['user_id'], $title, $description, $price, $quantity, $image_url])) {
            $success = "Product listed successfully!";
        } else {
            $error = "Failed to list product.";
        }
    }
}

require_once 'includes/header.php';
?>

<div class="form-container" style="max-width: 600px;">
    <h2 style="margin-bottom: 1.5rem;">Sell an Item</h2>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo h($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?> <a href="dashboard.php" style="color: var(--primary-color);">Setup another one or View Dashboard</a></div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data">
        <div class="form-group">
            <label for="title">Product Title *</label>
            <input type="text" id="title" name="title" required placeholder="e.g. Physics Textbook 3rd Ed">
        </div>
        <div class="form-group">
            <label for="price">Price (Rs) *</label>
            <input type="number" id="price" name="price" step="0.01" required placeholder="e.g. 45.00">
        </div>
        <div class="form-group">
            <label for="quantity">Quantity (Stock) *</label>
            <input type="number" id="quantity" name="quantity" min="1" value="1" required>
        </div>
        <div class="form-group">
            <label for="description">Description *</label>
            <textarea id="description" name="description" rows="5" required placeholder="Condition, edition, notes..."></textarea>
        </div>
        <div class="form-group">
            <label for="product_image">Product Image (Optional)</label>
            <input type="file" id="product_image" name="product_image" accept="image/jpeg, image/png, image/gif" style="background: rgba(15, 23, 42, 0.4); padding: 0.5rem; border: 1px dashed var(--border-color); color: var(--text-secondary);">
        </div>
        <button type="submit" class="btn" style="width: 100%;">List Product</button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
