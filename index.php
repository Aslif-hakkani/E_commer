<?php
require_once 'includes/config.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Fetch all products (with optional search filter)
if (!empty($search)) {
    $stmt = $pdo->prepare("SELECT p.*, u.full_name as seller_name FROM products p JOIN users u ON p.seller_id = u.id WHERE p.title LIKE ? OR p.description LIKE ? ORDER BY p.created_at DESC");
    $stmt->execute(['%' . $search . '%', '%' . $search . '%']);
} else {
    $stmt = $pdo->query("SELECT p.*, u.full_name as seller_name FROM products p JOIN users u ON p.seller_id = u.id ORDER BY p.created_at DESC");
}
$products = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div style="text-align: center; margin-bottom: 3rem;">
    <h1 style="font-size: 3.5rem; margin-bottom: 1rem; color: var(--primary-color); font-weight: 800; letter-spacing: -1.5px;">Campus Marketplace</h1>
    <p style="color: var(--text-secondary); font-size: 1.2rem; max-width: 600px; margin: 0 auto; margin-bottom: 2rem;">Buy and sell within your student community. Safe, easy, and fast.</p>
    
    <!-- Search Bar -->
    <form method="GET" action="index.php" style="display: flex; justify-content: center; max-width: 500px; margin: 0 auto; gap: 0.5rem;">
        <input type="text" name="search" placeholder="Search for books, electronics, etc..." value="<?php echo h($search); ?>" style="flex: 1; padding: 0.8rem 1rem; border-radius: 8px; border: 1px solid var(--border-color); background: #FFFFFF; color: var(--text-primary); font-size: 1rem; outline: none;">
        <button type="submit" class="btn" style="padding: 0.8rem 1.5rem;">Search</button>
        <?php if (!empty($search)): ?>
            <a href="index.php" class="btn btn-outline" style="padding: 0.8rem 1.5rem; text-decoration: none;">Clear</a>
        <?php endif; ?>
    </form>
</div>

<?php if (count($products) > 0): ?>
    <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <div class="product-card">
                <?php if ($product['image_url']): ?>
                    <img src="<?php echo h($product['image_url']); ?>" alt="<?php echo h($product['title']); ?>" class="product-image">
                <?php else: ?>
                    <div class="product-image" style="display: flex; align-items: center; justify-content: center; color: var(--text-secondary);">No Image</div>
                <?php endif; ?>
                
                <div class="product-info">
                    <h3 class="product-title"><?php echo h($product['title']); ?></h3>
                    <div class="product-price">Rs <?php echo number_format($product['price'], 2); ?> /=</div>
                    <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 1rem; flex: 1;">
                        <?php echo substr(h($product['description']), 0, 60) . '...'; ?>
                    </p>
                    <div style="display:flex; justify-content: space-between; align-items: center;">
                        <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-outline" style="padding: 0.4rem 0.8rem; font-size: 0.9rem;">View Details</a>
                        <?php if ($product['status'] !== 'available'): ?>
                            <span style="background: var(--danger); color: white; padding: 0.3rem 0.6rem; border-radius: 4px; font-size: 0.8rem; font-weight: bold;">SOLD</span>
                        <?php endif; ?>
                    </div>
                    <div class="product-meta">
                        Listed by <?php echo h($product['seller_name']); ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div style="text-align: center; padding: 4rem; background: var(--surface-color); border-radius: 16px; border: 1px solid var(--border-color);">
        <?php if (!empty($search)): ?>
            <h3 style="color: var(--text-secondary);">No products found matching "<?php echo h($search); ?>".</h3>
        <?php else: ?>
            <h3 style="color: var(--text-secondary);">No products available right now.</h3>
        <?php endif; ?>
        <?php if (!isset($_SESSION['role']) || $_SESSION['role'] === 'seller'): ?>
            <p style="margin-top: 1rem;">Be the first to <a href="add_product.php" style="color: var(--primary-color);">sell an item</a>!</p>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
