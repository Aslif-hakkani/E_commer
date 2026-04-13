<?php
require_once 'includes/config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'buyer';

if ($role === 'admin') {
    redirect('admin.php');
}

// Handle order confirmation (Seller confirming cash received)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_order'])) {
    $order_id = (int)$_POST['order_id'];
    try {
        $pdo->beginTransaction();

        // Fetch the order to get product_id and quantity (only if it belongs to this seller and is still pending)
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND seller_id = ? AND status = 'pending' AND payment_method = 'cash'");
        $stmt->execute([$order_id, $user_id]);
        $order = $stmt->fetch();

        if ($order) {
            // Mark order as completed
            $pdo->prepare("UPDATE orders SET status = 'completed' WHERE id = ?")->execute([$order_id]);

            // Now decrement product stock (deferred from checkout for meetup orders)
            $stmt = $pdo->prepare("SELECT quantity FROM products WHERE id = ?");
            $stmt->execute([$order['product_id']]);
            $current_qty = (int)$stmt->fetchColumn();
            $new_qty = max(0, $current_qty - (int)$order['quantity']);
            $new_status = ($new_qty <= 0) ? 'sold' : 'available';
            $pdo->prepare("UPDATE products SET quantity = ?, status = ? WHERE id = ?")->execute([$new_qty, $new_status, $order['product_id']]);
        }

        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
    }
    redirect('dashboard.php');
}

// Get user's products
$products = [];
if ($role === 'seller') {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE seller_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $products = $stmt->fetchAll();
}

// Get sales (orders where user is the seller)
$sales = [];
$purchases = [];
if ($role === 'seller') {
    $stmt = $pdo->prepare("SELECT o.*, p.title FROM orders o JOIN products p ON o.product_id = p.id WHERE o.seller_id = ? ORDER BY o.created_at DESC");
    $stmt->execute([$user_id]);
    $sales = $stmt->fetchAll();

    // Also fetch purchases made by this seller
    $stmt = $pdo->prepare("SELECT o.*, p.title FROM orders o JOIN products p ON o.product_id = p.id WHERE o.buyer_id = ? ORDER BY o.created_at DESC");
    $stmt->execute([$user_id]);
    $purchases = $stmt->fetchAll();
} elseif ($role === 'buyer') {
    $stmt = $pdo->prepare("SELECT o.*, p.title FROM orders o JOIN products p ON o.product_id = p.id WHERE o.buyer_id = ? ORDER BY o.created_at DESC");
    $stmt->execute([$user_id]);
    $purchases = $stmt->fetchAll();
}

require_once 'includes/header.php';
?>

<div class="dashboard-header">
    <h2>Welcome, <?php echo h($_SESSION['full_name']); ?>!</h2>
    <?php if ($role === 'seller'): ?>
        <a href="add_product.php" class="btn">Sell New Item</a>
    <?php endif; ?>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
    
    <!-- My Products Section (Sellers Only) -->
    <?php if ($role === 'seller'): ?>
    <div style="background: var(--surface-color); border: 1px solid var(--border-color); border-radius: 16px; padding: 1.5rem;">
        <h3 style="margin-bottom: 1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">My Active Listings</h3>
        <?php if (count($products) > 0): ?>
            <ul style="list-style: none;">
                <?php foreach ($products as $product): ?>
                    <li style="padding: 1rem 0; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <strong><?php echo h($product['title']); ?></strong>
                            <div style="color: var(--primary-color); font-weight: 600;">Rs <?php echo number_format($product['price'], 2); ?> /=</div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <a href="edit_product.php?id=<?php echo $product['id']; ?>" style="color: var(--text-secondary); font-size: 0.85rem; text-decoration: none; border: 1px solid var(--border-color); padding: 0.2rem 0.5rem; border-radius: 4px;">Edit</a>
                            <span style="font-size: 0.8rem; padding: 0.3rem 0.6rem; border-radius: 4px; background: var(--secondary-bg); color: var(--text-secondary); border: 1px solid var(--border-color);">
                                <?php echo ucfirst($product['status']); ?>
                            </span>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p style="color: var(--text-secondary);">You haven't listed any items yet.</p>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Sales Section (Sellers Only) -->
    <?php if ($role === 'seller'): ?>
    <div style="background: var(--surface-color); border: 1px solid var(--border-color); border-radius: 16px; padding: 1.5rem;">
        <h3 style="margin-bottom: 1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">Recent Sales</h3>
        <?php if (count($sales) > 0): ?>
            <ul style="list-style: none;">
                <?php foreach ($sales as $order): ?>
                    <li style="padding: 1rem 0; border-bottom: 1px solid var(--border-color);">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                            <strong><?php echo h($order['title']); ?></strong>
                            <span style="color: var(--success);">+Rs <?php echo number_format($order['amount'], 2); ?> /=</span>
                        </div>
                        <div style="font-size: 0.85rem; color: var(--text-secondary); display: flex; justify-content: space-between; align-items: center;">
                            <span><?php echo date('M d, Y', strtotime($order['created_at'])); ?></span>
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <span style="color: <?php echo $order['status'] === 'pending' ? 'var(--warning)' : 'var(--text-secondary)'; ?>;">Status: <?php echo ucfirst($order['status']); ?></span>
                                <?php if ($order['status'] === 'pending' && $order['payment_method'] === 'cash'): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <button type="submit" name="confirm_order" class="btn" style="padding: 0.2rem 0.6rem; font-size: 0.75rem; background: var(--success);">Confirm Cash Received</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p style="color: var(--text-secondary);">No sales yet.</p>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Purchase History (All roles — spans full width for sellers since they already have 2 cols above) -->
    <div style="background: var(--surface-color); border: 1px solid var(--border-color); border-radius: 16px; padding: 1.5rem; <?php echo $role === 'seller' ? 'grid-column: 1 / -1;' : ''; ?>">
        <h3 style="margin-bottom: 1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">Purchase History</h3>
        <?php if (count($purchases) > 0): ?>
            <ul style="list-style: none;">
                <?php foreach ($purchases as $order): ?>
                    <li style="padding: 1rem 0; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <strong><?php echo h($order['title']); ?></strong>
                            <div style="font-size: 0.85rem; color: var(--text-secondary); margin-top: 0.25rem;">
                                <?php echo date('M d, Y', strtotime($order['created_at'])); ?>
                                &middot; <?php echo ucfirst($order['payment_method']); ?>
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <div style="color: var(--danger); font-weight: 600;">-Rs <?php echo number_format($order['amount'], 2); ?> /=</div>
                            <span style="font-size: 0.8rem; padding: 0.2rem 0.6rem; border-radius: 20px; margin-top: 0.3rem; display: inline-block;
                                background: <?php echo $order['status'] === 'pending' ? 'rgba(255,180,50,0.15)' : 'rgba(90,143,90,0.12)'; ?>;
                                color: <?php echo $order['status'] === 'pending' ? '#b8860b' : '#5A8F5A'; ?>;">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p style="color: var(--text-secondary);">You haven't purchased anything yet.</p>
        <?php endif; ?>
    </div>

</div>

<?php require_once 'includes/footer.php'; ?>
