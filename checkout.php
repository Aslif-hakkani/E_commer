<?php
require_once 'includes/config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('index.php');
}

$product_id = $_GET['id'];
$quantity = isset($_GET['qty']) && is_numeric($_GET['qty']) ? (int)$_GET['qty'] : 1;
$user_id = $_SESSION['user_id'];

// Get platform fee
$fee_stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'platform_fee'");
$platform_fee = (float)($fee_stmt->fetchColumn() ?: 0);

// Get product details (include seller name for contact card)
$stmt = $pdo->prepare("SELECT p.*, u.phone as seller_phone, u.full_name as seller_name FROM products p JOIN users u ON p.seller_id = u.id WHERE p.id = ? AND p.status = 'available' AND p.quantity > 0");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

$fatal_error = '';
if (!$product) {
    $fatal_error = "Product not found, already sold, or out of stock.";
} elseif ($product['seller_id'] == $user_id) {
    $fatal_error = "You cannot buy your own product.";
} elseif ($quantity > $product['quantity']) {
    $fatal_error = "Selected quantity ($quantity) exceeds available stock (" . $product['quantity'] . ").";
}

$subtotal = ($product) ? ($product['price'] * $quantity) : 0;
$total_amount = $subtotal + $platform_fee;

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['process_payment'])) {
    $payment_method = $_POST['payment_method'];

    try {
        $pdo->beginTransaction();

        if ($payment_method === 'cash') {
            // --- MEETUP FLOW ---
            // Create a PENDING order. Do NOT touch product stock yet.
            // Stock will be decremented only when the seller confirms the meetup.
            $stmt = $pdo->prepare("INSERT INTO orders (buyer_id, seller_id, product_id, quantity, amount, platform_fee, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([$user_id, $product['seller_id'], $product_id, $quantity, $total_amount, $platform_fee, $payment_method]);
            $order_id = $pdo->lastInsertId();
            $pdo->commit();
            // Redirect to the meetup contact page
            redirect('checkout.php?meetup=1&order_id=' . $order_id . '&id=' . $product_id . '&qty=' . $quantity);
        } else {
            // --- CARD / SIMULATED PAYMENT FLOW ---
            // Simulate instant successful payment and decrement stock.
            $stmt = $pdo->prepare("INSERT INTO orders (buyer_id, seller_id, product_id, quantity, amount, platform_fee, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'completed')");
            $stmt->execute([$user_id, $product['seller_id'], $product_id, $quantity, $total_amount, $platform_fee, $payment_method]);
            $order_id = $pdo->lastInsertId();

            // Decrement stock immediately for card payments
            $new_quantity = $product['quantity'] - $quantity;
            $product_status = ($new_quantity <= 0) ? 'sold' : 'available';
            $stmt = $pdo->prepare("UPDATE products SET quantity = ?, status = ? WHERE id = ?");
            $stmt->execute([$new_quantity, $product_status, $product_id]);

            $pdo->commit();
            $success = "Payment successful! Order #" . $order_id . " has been placed.";
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Payment failed. Please try again. (" . $e->getMessage() . ")";
    }
}

// --- MEETUP CONFIRMATION PAGE ---
// Shown after a meetup order is created — display seller contact details.
$meetup_order = null;
if (isset($_GET['meetup']) && isset($_GET['order_id']) && is_numeric($_GET['order_id'])) {
    $stmt = $pdo->prepare(
        "SELECT o.*, p.title as product_title, u.full_name as seller_name, u.phone as seller_phone 
         FROM orders o 
         JOIN products p ON o.product_id = p.id 
         JOIN users u ON o.seller_id = u.id 
         WHERE o.id = ? AND o.buyer_id = ? AND o.payment_method = 'cash'"
    );
    $stmt->execute([$_GET['order_id'], $user_id]);
    $meetup_order = $stmt->fetch();
}

require_once 'includes/header.php';
?>

<div style="max-width: 800px; margin: 0 auto; width: 100%;">

<?php if ($fatal_error): ?>
    <div style="background: var(--surface-color); border: 1px solid var(--border-color); border-radius: 16px; padding: 3rem; text-align: center;">
        <h2 style="color: var(--danger); margin-bottom: 1rem;">Wait a moment...</h2>
        <p style="color: var(--text-secondary); margin-bottom: 2rem; font-size: 1.1rem;"><?php echo h($fatal_error); ?></p>
        <div style="display: flex; gap: 1rem; justify-content: center;">
            <a href="javascript:history.back()" class="btn btn-outline">Go Back</a>
            <a href="index.php" class="btn">Browse More Products</a>
        </div>
    </div>
<?php else: ?>
<div style="display: flex; gap: 2rem; flex-wrap: wrap;">
    
    <!-- Order Summary -->
    <div style="flex: 1; background: var(--surface-color); border: 1px solid var(--border-color); border-radius: 16px; padding: 2rem; min-width: 300px;">
        <h3 style="margin-bottom: 1.5rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-color);">Order Summary</h3>
        <div style="display: flex; justify-content: space-between; margin-bottom: 1rem;">
            <span><?php echo h($product['title']); ?> (x<?php echo $quantity; ?>)</span>
            <strong>Rs <?php echo number_format($subtotal, 2); ?> /=</strong>
        </div>
        <div style="display: flex; justify-content: space-between; color: var(--text-secondary); margin-bottom: 1rem;">
            <span>Platform Fee</span>
            <span>Rs <?php echo number_format($platform_fee, 2); ?> /=</span>
        </div>
        <div style="display: flex; justify-content: space-between; font-size: 1.2rem; font-weight: 700; border-top: 1px solid var(--border-color); padding-top: 1rem; margin-top: 1rem;">
            <span>Total</span>
            <span style="color: var(--primary-color);">Rs <?php echo number_format($total_amount, 2); ?> /=</span>
        </div>
    </div>

    <!-- Payment Processing -->
    <div style="flex: 1; background: var(--surface-color); border: 1px solid var(--border-color); border-radius: 16px; padding: 2rem; min-width: 300px;">
        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-color);">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--success)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
            <h3 style="margin: 0;">Secure Payment</h3>
        </div>
        
        <?php if ($meetup_order): ?>
            <!-- MEETUP CONTACT CARD -->
            <div style="text-align: center; margin-bottom: 1.5rem;">
                <div style="width: 64px; height: 64px; border-radius: 50%; background: rgba(90,143,90,0.15); display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#5A8F5A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                </div>
                <h3 style="margin-bottom: 0.25rem;">Meetup Arranged!</h3>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Order #<?php echo $meetup_order['id']; ?> is <strong>pending</strong> until you meet the seller.</p>
            </div>

            <div style="background: var(--secondary-bg); border: 1px solid var(--border-color); border-radius: 14px; padding: 1.5rem; margin-bottom: 1.5rem;">
                <p style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-secondary); margin-bottom: 1rem;">Seller Contact Details</p>
                <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.75rem;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--text-secondary)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                    <strong><?php echo h($meetup_order['seller_name']); ?></strong>
                </div>
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--text-secondary)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l2.21-2.21a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                    <span style="font-size: 1.1rem; font-weight: 600; color: var(--primary-color);">
                        <?php echo $meetup_order['seller_phone'] ? h($meetup_order['seller_phone']) : '<em style="color:var(--text-secondary); font-weight:400;">Not provided</em>'; ?>
                    </span>
                </div>
            </div>

            <div style="background: rgba(147,191,199,0.08); border: 1px solid rgba(147,191,199,0.25); border-radius: 14px; padding: 1.5rem; margin-bottom: 1.5rem;">
                <p style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-secondary); margin-bottom: 1rem;">Payment Details</p>
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem; font-size: 0.95rem;">
                    <span style="color: var(--text-secondary);"><?php echo h($meetup_order['product_title']); ?></span>
                    <span>Rs <?php echo number_format($meetup_order['amount'] - $platform_fee, 2); ?> /=</span>
                </div>
                <?php if ($platform_fee > 0): ?>
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem; font-size: 0.9rem;">
                    <span style="color: var(--text-secondary);">Platform Fee</span>
                    <span style="color: var(--text-secondary);">Rs <?php echo number_format($platform_fee, 2); ?> /=</span>
                </div>
                <?php endif; ?>
                <div style="display: flex; justify-content: space-between; border-top: 1px solid var(--border-color); padding-top: 0.75rem; margin-top: 0.5rem; font-weight: 700; font-size: 1.15rem;">
                    <span>Total to Pay</span>
                    <span style="color: var(--primary-color);">Rs <?php echo number_format($meetup_order['amount'], 2); ?> /=</span>
                </div>
                <p style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 0.75rem;">Pay this amount <strong>in cash</strong> when you meet the seller on campus.</p>
            </div>

            <div style="background: rgba(255,180,50,0.08); border: 1px solid rgba(255,180,50,0.3); border-radius: 10px; padding: 1rem; margin-bottom: 1.5rem; font-size: 0.85rem; color: var(--text-secondary);">
                ⏳ <strong>Order Status: Pending</strong> — This will only be marked as <em>completed</em> after you meet the seller in person and they confirm the transaction.
            </div>

            <?php if ($meetup_order['seller_phone']): ?>
            <a href="tel:<?php echo h($meetup_order['seller_phone']); ?>" class="btn" style="width: 100%; text-align: center; background: #5A8F5A; display: flex; align-items: center; justify-content: center; gap: 0.5rem; text-decoration: none; margin-bottom: 0.75rem;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l2.21-2.21a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                Call Seller
            </a>
            <?php endif; ?>
            <a href="dashboard.php" class="btn btn-outline" style="text-decoration: none; width: 100%; text-align: center; display: block;">View My Orders</a>
        <?php elseif ($success): ?>
            <!-- CARD PAYMENT SUCCESS -->
            <div class="alert alert-success" style="text-align: center;">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">✅</div>
                <?php echo $success; ?>
            </div>
            <a href="dashboard.php" class="btn" style="text-decoration: none; width: 100%; text-align: center; display: block; margin-top: 1rem;">Go to Dashboard</a>
        <?php elseif ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php else: ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="payment_method">Payment Method</label>
                    <select name="payment_method" id="payment_method" required>
                        <option value="test_card">Test Credit/Debit Card</option>
                        <option value="cash">Cash on Campus (Meetup)</option>
                    </select>
                </div>
                
                <div id="card-details">
                    <div class="form-group">
                        <label>Name on Card</label>
                        <input type="text" placeholder="e.g. John Doe">
                    </div>
                    <div class="form-group">
                        <label>Card Number</label>
                        <input type="text" placeholder="**** **** **** ****">
                    </div>
                    <div style="display: flex; gap: 1rem;">
                        <div class="form-group" style="flex: 1;">
                            <label>Expiry</label>
                            <input type="text" placeholder="MM/YY">
                        </div>
                        <div class="form-group" style="flex: 1;">
                            <label>CVC</label>
                            <input type="text" placeholder="***">
                        </div>
                    </div>
                </div>

                <div class="alert" style="background: var(--background-color); border: 1px solid var(--border-color); color: #4A6B72; font-size: 0.85rem;">
                    <strong>Note:</strong> This is a simulated checkout. Your card details are NOT processed or stored.
                </div>

                <button type="submit" name="process_payment" class="btn" style="width: 100%; font-size: 1.1rem; padding: 1rem;">Pay Rs <?php echo number_format($total_amount, 2); ?> /=</button>
            </form>
            
            <script>
                document.getElementById('payment_method').addEventListener('change', function() {
                    const cardDetails = document.getElementById('card-details');
                    if (this.value === 'cash') {
                        cardDetails.style.display = 'none';
                    } else {
                        cardDetails.style.display = 'block';
                    }
                });
            </script>
        <?php endif; ?>
    </div>
<?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
