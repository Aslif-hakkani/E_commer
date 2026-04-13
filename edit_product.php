<?php
require_once 'includes/config.php';

if (!isLoggedIn() || !isset($_SESSION['role']) || $_SESSION['role'] !== 'seller') {
    redirect('dashboard.php');
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('dashboard.php');
}

$product_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// Get existing product details and verify ownership
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND seller_id = ?");
$stmt->execute([$product_id, $user_id]);
$product = $stmt->fetch();

if (!$product) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $price = trim($_POST['price']);
    $quantity = (int)$_POST['quantity'];
    $status = $_POST['status'];
    $image_url = $product['image_url']; // Default to current image

    // Handle file upload if a new one is provided
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['product_image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }
            $new_filename = uniqid() . '.' . $ext;
            $destination = 'uploads/' . $new_filename;
            
            if (move_uploaded_file($_FILES['product_image']['tmp_name'], $destination)) {
                $image_url = $destination;
            } else {
                $error = "Failed to upload new image.";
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
        $stmt = $pdo->prepare("UPDATE products SET title = ?, description = ?, price = ?, quantity = ?, image_url = ?, status = ? WHERE id = ? AND seller_id = ?");
        if ($stmt->execute([$title, $description, $price, $quantity, $image_url, $status, $product_id, $user_id])) {
            $success = "Product updated successfully!";
            // Refresh product data
            $product['title'] = $title;
            $product['description'] = $description;
            $product['price'] = $price;
            $product['quantity'] = $quantity;
            $product['image_url'] = $image_url;
            $product['status'] = $status;
        } else {
            $error = "Failed to update product.";
        }
    }
}

require_once 'includes/header.php';
?>

<div class="form-container" style="max-width: 600px;">
    <h2 style="margin-bottom: 1.5rem;">Edit Product</h2>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo h($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?> <a href="dashboard.php" style="color: var(--primary-color);">Return to Dashboard</a></div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data">
        <div class="form-group">
            <label for="title">Product Title *</label>
            <input type="text" id="title" name="title" required value="<?php echo h($product['title']); ?>">
        </div>
        <div class="form-group">
            <label for="price">Price (Rs) *</label>
            <input type="number" id="price" name="price" step="0.01" required value="<?php echo h($product['price']); ?>">
        </div>
        <div class="form-group">
            <label for="quantity">Quantity (Stock) *</label>
            <input type="number" id="quantity" name="quantity" min="0" required value="<?php echo h($product['quantity']); ?>">
        </div>
        <div class="form-group">
            <label for="description">Description *</label>
            <textarea id="description" name="description" rows="5" required><?php echo h($product['description']); ?></textarea>
        </div>
        <div class="form-group">
            <label for="status">Availability</label>
            <select name="status" id="status" required>
                <option value="available" <?php echo $product['status'] == 'available' ? 'selected' : ''; ?>>Available</option>
                <option value="sold" <?php echo $product['status'] == 'sold' ? 'selected' : ''; ?>>Sold</option>
            </select>
        </div>
        <div class="form-group">
            <label for="product_image">Product Image (Leave empty to keep current)</label>
            <?php if ($product['image_url']): ?>
                <div style="margin-bottom: 10px;">
                    <img src="<?php echo h($product['image_url']); ?>" alt="Current Image" style="max-width: 100px; border-radius: 8px;">
                </div>
            <?php endif; ?>
            <input type="file" id="product_image" name="product_image" accept="image/jpeg, image/png, image/gif" style="background: rgba(15, 23, 42, 0.4); padding: 0.5rem; border: 1px dashed var(--border-color); color: var(--text-secondary);">
        </div>
        <button type="submit" class="btn" style="width: 100%;">Update Product</button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
