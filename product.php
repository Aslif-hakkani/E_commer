<?php
require_once 'includes/config.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('index.php');
}

$product_id = $_GET['id'];

// Get product details
$stmt = $pdo->prepare("SELECT p.*, u.full_name as seller_name, u.email as seller_email, u.phone as seller_phone FROM products p JOIN users u ON p.seller_id = u.id WHERE p.id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    redirect('index.php');
}

$is_owner = isLoggedIn() && $_SESSION['user_id'] == $product['seller_id'];

require_once 'includes/header.php';
?>

<div style="background: var(--surface-color); border-radius: 16px; border: 1px solid var(--border-color); overflow: hidden; display: flex; flex-wrap: wrap;">
    <!-- Image Section -->
    <div style="flex: 1 1 400px; min-height: 300px; background: var(--border-color); display: flex; align-items: center; justify-content: center;">
        <?php if ($product['image_url']): ?>
            <img src="<?php echo h($product['image_url']); ?>" alt="<?php echo h($product['title']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
        <?php else: ?>
            <span style="color: var(--text-secondary); font-size: 1.2rem;">No Image Available</span>
        <?php endif; ?>
    </div>

    <!-- Product Info Section -->
    <div style="flex: 1 1 400px; padding: 2rem;">
        <h1 style="margin-bottom: 0.5rem;"><?php echo h($product['title']); ?></h1>
        <div style="font-size: 2rem; font-weight: 700; color: var(--primary-color); margin-bottom: 1.5rem;">
            Rs <?php echo number_format($product['price'], 2); ?> /=
        </div>
        
        <div style="background: var(--secondary-bg); padding: 1.5rem; border-radius: 16px; margin-bottom: 2rem; border: 1px solid var(--border-color);">
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 0.6rem; display: flex; align-items: center; gap: 0.5rem;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="var(--primary-color)" style="opacity: 0.9;"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
                Listed by: <strong><?php echo h($product['seller_name']); ?></strong>
                <span style="font-size: 0.7rem; background: var(--success); color: #2D4B2D; padding: 0.15rem 0.6rem; border-radius: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border: 1px solid rgba(0,0,0,0.05);">Verified Seller</span>
            </p>
            <?php if (!empty($product['seller_phone'])): ?>
                <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 0.5rem;">Contact Number: <strong><?php echo h($product['seller_phone']); ?></strong></p>
            <?php endif; ?>
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 0.5rem;">Available Quantity: <strong><?php echo $product['quantity']; ?></strong></p>
            <p style="color: var(--text-secondary); font-size: 0.9rem;">Status: <span style="color: <?php echo ($product['status'] == 'available' && $product['quantity'] > 0) ? 'var(--success)' : 'var(--danger)'; ?>"><?php echo ($product['status'] == 'available' && $product['quantity'] > 0) ? 'Available' : 'Sold/Out of Stock'; ?></span></p>
        </div>

        <div style="margin-bottom: 2rem; line-height: 1.6;">
            <h3>Description</h3>
            <p style="margin-top: 0.5rem; color: var(--text-secondary); white-space: pre-wrap;"><?php echo h($product['description']); ?></p>
        </div>

        <?php if ($product['status'] == 'available' && $product['quantity'] > 0): ?>
            <?php if (!$is_owner): ?>
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <?php 
                        $viewer_role = $_SESSION['role'] ?? 'buyer';
                        $can_buy = ($viewer_role === 'buyer' || $viewer_role === 'seller') && !$is_owner;
                        if ($can_buy): 
                    ?>
                        <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 0.5rem;">
                            <label for="buy_qty" style="font-weight: 600; color: var(--text-secondary);">Select Quantity:</label>
                            <input type="number" id="buy_qty" name="quantity" value="1" min="1" max="<?php echo $product['quantity']; ?>" style="width: 80px; padding: 0.5rem; background: var(--secondary-bg); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary);">
                        </div>
                        <div style="display: flex; gap: 1rem;">
                            <a href="#" id="buy_now_btn" class="btn" style="flex: 1; text-align: center;">Buy Now</a>
                            <a href="messages.php?compose=<?php echo $product['seller_id']; ?>&product=<?php echo $product['id']; ?>" class="btn btn-outline" style="flex: 1; text-align: center;">Message Seller</a>
                        </div>
                        <script>
                            const qtyInput = document.getElementById('buy_qty');
                            const buyBtn = document.getElementById('buy_now_btn');
                            const updateLink = () => {
                                buyBtn.href = `checkout.php?id=<?php echo $product['id']; ?>&qty=${qtyInput.value}`;
                            };
                            qtyInput.addEventListener('change', updateLink);
                            qtyInput.addEventListener('input', updateLink);
                            updateLink();
                        </script>
                    <?php elseif (!$is_owner): ?>
                        <!-- If guest, they see message seller but not buy now -->
                        <a href="messages.php?compose=<?php echo $product['seller_id']; ?>&product=<?php echo $product['id']; ?>" class="btn btn-outline" style="flex: 1; text-align: center;">Message Seller</a>
                    <?php else: ?>
                        <div class="alert alert-success">This is your listing.</div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-success">This is your listing.</div>
            <?php endif; ?>
        <?php else: ?>
            <div class="alert alert-error" style="text-align: center; font-weight: 700;">OUT OF STOCK</div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
