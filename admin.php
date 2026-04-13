<?php
require_once 'includes/config.php';

if (!isLoggedIn() || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    redirect('index.php');
}

$message = '';
$error = '';

// Handle deletions
if (isset($_POST['delete_user'])) {
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$_POST['user_id']]);
    $message = "User removed successfully.";
}

if (isset($_POST['delete_product'])) {
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$_POST['product_id']]);
    $message = "Product deleted successfully.";
}

// Handle reply to a user message — redirect back to their chat after sending
if (isset($_POST['submit_reply'])) {
    $reply = trim($_POST['reply']);
    $msg_id = (int)$_POST['msg_id'];
    $chat_uid = (int)$_POST['chat_uid'];
    $pdo->prepare("UPDATE admin_messages SET reply = ? WHERE id = ?")->execute([$reply, $msg_id]);
    redirect('admin.php?section=messages&chat=' . $chat_uid);
}

// Handle Platform Fee Update
if (isset($_POST['update_fee'])) {
    $new_fee = $_POST['platform_fee'];
    if (is_numeric($new_fee) && $new_fee >= 0) {
        $stmt = $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'platform_fee'");
        $stmt->execute([$new_fee]);
        $message = "Platform fee updated successfully.";
    } else {
        $error = "Invalid fee amount.";
    }
}

// Active section (for sidebar nav active state)
$active_section = $_GET['section'] ?? 'stats';
// Active chat user (for messages)
$active_chat_uid = isset($_GET['chat']) && is_numeric($_GET['chat']) ? (int)$_GET['chat'] : null;

// Fetch stats
$user_count   = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$buyer_count  = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'buyer'")->fetchColumn();
$seller_count = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'seller'")->fetchColumn();
$product_count= $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$order_count  = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();

// Fetch current platform fee
$platform_fee = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'platform_fee'")->fetchColumn() ?: '0.00';

// Fetch all users
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();

// Fetch all products
$products = $pdo->query("SELECT p.*, u.full_name as seller_name FROM products p JOIN users u ON p.seller_id = u.id ORDER BY p.created_at DESC")->fetchAll();

// --- Messages: group by user for chat sidebar ---
// Get one representative row per user (latest subject + unread check)
$chat_users = $pdo->query("
    SELECT u.id, u.full_name, u.role,
           COUNT(m.id) as total_msgs,
           SUM(CASE WHEN m.reply IS NULL THEN 1 ELSE 0 END) as unread,
           MAX(m.created_at) as last_at
    FROM admin_messages m
    JOIN users u ON m.user_id = u.id
    GROUP BY u.id, u.full_name, u.role
    ORDER BY last_at DESC
")->fetchAll();

// Fetch active chat messages for selected user
$chat_messages = [];
$chat_user_info = null;
if ($active_chat_uid) {
    $stmt = $pdo->prepare("SELECT id, full_name, role FROM users WHERE id = ?");
    $stmt->execute([$active_chat_uid]);
    $chat_user_info = $stmt->fetch();

    $stmt = $pdo->prepare("SELECT * FROM admin_messages WHERE user_id = ? ORDER BY created_at ASC");
    $stmt->execute([$active_chat_uid]);
    $chat_messages = $stmt->fetchAll();
}

// --- Transactions: full order details ---
$transactions = $pdo->query("
    SELECT o.*,
           b.full_name  as buyer_name,  b.email as buyer_email,
           s.full_name  as seller_name, s.email as seller_email,
           p.title      as product_title
    FROM orders o
    JOIN users b    ON o.buyer_id  = b.id
    JOIN users s    ON o.seller_id = s.id
    JOIN products p ON o.product_id = p.id
    ORDER BY o.created_at DESC
")->fetchAll();

require_once 'includes/header.php';
?>

<style>
    .admin-grid {
        display: grid;
        grid-template-columns: 250px 1fr;
        gap: 2rem;
        align-items: start;
    }
    .sidebar {
        background: var(--surface-color);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        padding: 1.5rem;
        position: sticky;
        top: 2rem;
    }
    .sidebar-nav {
        list-style: none;
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }
    .sidebar-nav a {
        display: block;
        padding: 0.8rem 1rem;
        border-radius: 8px;
        color: var(--text-secondary);
        text-decoration: none;
        transition: all 0.2s;
    }
    .sidebar-nav a:hover, .sidebar-nav a.active {
        background: rgba(147, 191, 199, 0.2);
        color: #4A6B72;
    }
    .admin-card {
        background: var(--surface-color);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        padding: 2rem;
        margin-bottom: 2rem;
    }
    .stats-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    .stat-box {
        background: var(--secondary-bg);
        border: 1px solid var(--border-color);
        padding: 1.5rem;
        border-radius: 12px;
        text-align: center;
    }
    .data-table {
        width: 100%;
        border-collapse: collapse;
    }
    .data-table th {
        text-align: left;
        padding: 1rem;
        color: var(--text-secondary);
        border-bottom: 1px solid var(--border-color);
        font-weight: 600;
        font-size: 0.9rem;
    }
    .data-table td {
        padding: 1rem;
        border-bottom: 1px solid var(--border-color);
        font-size: 0.95rem;
    }
    .badge {
        font-size: 0.75rem;
        padding: 0.2rem 0.6rem;
        border-radius: 20px;
        font-weight: 600;
        text-transform: uppercase;
    }
    /* Chat UI */
    .chat-layout {
        display: flex;
        height: 560px;
        border: 1px solid var(--border-color);
        border-radius: 14px;
        overflow: hidden;
    }
    .chat-sidebar {
        width: 260px;
        flex-shrink: 0;
        border-right: 1px solid var(--border-color);
        overflow-y: auto;
        background: var(--secondary-bg);
    }
    .chat-sidebar-header {
        padding: 1rem 1.2rem;
        font-weight: 700;
        font-size: 0.95rem;
        border-bottom: 1px solid var(--border-color);
        background: var(--surface-color);
        position: sticky;
        top: 0;
    }
    .chat-user-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.9rem 1.2rem;
        cursor: pointer;
        border-bottom: 1px solid var(--border-color);
        text-decoration: none;
        color: var(--text-primary);
        transition: background 0.15s;
    }
    .chat-user-item:hover { background: rgba(147,191,199,0.12); }
    .chat-user-item.active { background: rgba(147,191,199,0.22); border-left: 3px solid #4A6B72; }
    .chat-avatar {
        width: 40px; height: 40px; border-radius: 50%;
        background: linear-gradient(135deg, #93BFC7, #5A8F5A);
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 1rem; color: #fff;
        flex-shrink: 0;
    }
    .unread-dot {
        width: 8px; height: 8px; border-radius: 50%;
        background: #4A6B72; margin-left: auto; flex-shrink: 0;
    }
    .chat-main {
        flex: 1;
        display: flex;
        flex-direction: column;
        background: var(--surface-color);
        overflow: hidden;
    }
    .chat-header {
        padding: 1rem 1.5rem;
        border-bottom: 1px solid var(--border-color);
        background: var(--secondary-bg);
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    .chat-messages {
        flex: 1;
        overflow-y: auto;
        padding: 1.5rem;
        display: flex;
        flex-direction: column;
        gap: 1.2rem;
    }
    .chat-bubble-user {
        align-self: flex-start;
        max-width: 75%;
    }
    .chat-bubble-admin {
        align-self: flex-end;
        max-width: 75%;
    }
    .bubble-text {
        padding: 0.8rem 1.1rem;
        border-radius: 16px;
        font-size: 0.92rem;
        line-height: 1.5;
    }
    .bubble-text-user {
        background: var(--secondary-bg);
        border: 1px solid var(--border-color);
        border-bottom-left-radius: 4px;
    }
    .bubble-text-admin {
        background: linear-gradient(135deg, #4A6B72, #5A8F5A);
        color: #fff;
        border-bottom-right-radius: 4px;
    }
    .bubble-meta {
        font-size: 0.72rem;
        color: var(--text-secondary);
        margin-top: 0.3rem;
        padding: 0 0.3rem;
    }
    .chat-reply-bar {
        padding: 1rem 1.5rem;
        border-top: 1px solid var(--border-color);
        background: var(--secondary-bg);
    }
    .chat-empty-state {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-direction: column;
        gap: 0.75rem;
        color: var(--text-secondary);
        font-size: 0.95rem;
    }
    @media (max-width: 900px) {
        .admin-grid { grid-template-columns: 1fr; }
        .sidebar { position: static; }
        .chat-layout { flex-direction: column; height: auto; }
        .chat-sidebar { width: 100%; border-right: none; border-bottom: 1px solid var(--border-color); max-height: 220px; }
    }
</style>

<div class="dashboard-header" style="margin-bottom: 2rem;">
    <h2>Admin Management System</h2>
    <p style="color: var(--text-secondary);">Oversee users, products, and platform configurations.</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-success" style="margin-bottom: 2rem;"><?php echo h($message); ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error" style="margin-bottom: 2rem;"><?php echo h($error); ?></div>
<?php endif; ?>

<div class="admin-grid">
    <!-- Sidebar -->
    <aside class="sidebar">
        <nav class="sidebar-nav">
            <a href="#stats"   class="<?php echo $active_section==='stats'   ? 'active':'' ?>">Overview Stats</a>
            <a href="#settings" class="<?php echo $active_section==='settings' ? 'active':'' ?>">System Settings</a>
            <a href="#users"   class="<?php echo $active_section==='users'   ? 'active':'' ?>">Manage Users</a>
            <a href="#products" class="<?php echo $active_section==='products' ? 'active':'' ?>">Manage Products</a>
            <a href="admin.php?section=messages" class="<?php echo $active_section==='messages' ? 'active':'' ?>">
                User Messages
                <?php $total_unread = array_sum(array_column($chat_users, 'unread')); if ($total_unread > 0): ?>
                <span style="background:#4A6B72;color:#fff;border-radius:10px;padding:0.1rem 0.5rem;font-size:0.72rem;margin-left:0.4rem;"><?php echo $total_unread; ?></span>
                <?php endif; ?>
            </a>
            <a href="#transactions" class="<?php echo $active_section==='transactions' ? 'active':'' ?>">Transactions</a>
        </nav>
    </aside>

    <!-- Main Content -->
    <div class="admin-content">
        <!-- Stats Section -->
        <section id="stats" class="admin-card">
            <h3 style="margin-bottom: 1.5rem;">Platform Overview</h3>
            <div class="stats-container">
                <div class="stat-box">
                    <span style="color: var(--text-secondary); font-size: 0.85rem;">Total Users</span>
                    <div style="font-size: 1.8rem; font-weight: 700; margin-top: 0.5rem;"><?php echo $user_count; ?></div>
                </div>
                <div class="stat-box">
                    <span style="color: #4A6B72; font-size: 0.85rem;">Buyers</span>
                    <div style="font-size: 1.8rem; font-weight: 700; margin-top: 0.5rem; color: #4A6B72;"><?php echo $buyer_count; ?></div>
                </div>
                <div class="stat-box">
                    <span style="color: #5A8F5A; font-size: 0.85rem;">Sellers</span>
                    <div style="font-size: 1.8rem; font-weight: 700; margin-top: 0.5rem; color: #5A8F5A;"><?php echo $seller_count; ?></div>
                </div>
                <div class="stat-box">
                    <span style="color: var(--primary-color); font-size: 0.85rem;">Products</span>
                    <div style="font-size: 1.8rem; font-weight: 700; margin-top: 0.5rem; color: var(--primary-color);"><?php echo $product_count; ?></div>
                </div>
                <div class="stat-box">
                    <span style="color: var(--success); font-size: 0.85rem;">Total Orders</span>
                    <div style="font-size: 1.8rem; font-weight: 700; margin-top: 0.5rem; color: var(--success);"><?php echo $order_count; ?></div>
                </div>
            </div>
        </section>

        <!-- System Settings -->
        <section id="settings" class="admin-card" style="background: linear-gradient(145deg, #fff, rgba(147, 191, 199, 0.05)); border: 1px solid rgba(147, 191, 199, 0.1);">
            <h3 style="margin-bottom: 1.5rem; color: var(--primary-color);">System Configurations</h3>
            <form method="POST" style="max-width: 400px;">
                <div class="form-group">
                    <label for="platform_fee" style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Global Platform Fee (Rs)</label>
                    <div style="display: flex; gap: 1rem; align-items: center;">
                        <input type="number" step="0.01" name="platform_fee" id="platform_fee" value="<?php echo h($platform_fee); ?>" style="flex: 1; padding: 0.8rem; background: var(--background-color); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary);">
                        <button type="submit" name="update_fee" class="btn">Update Fee</button>
                    </div>
                    <p style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 0.5rem;">This fee will be added to every order at checkout.</p>
                </div>
            </form>
        </section>

        <!-- Users Section -->
        <section id="users" class="admin-card">
            <h3 style="margin-bottom: 1.5rem;">User Management</h3>
            <div style="overflow-x: auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?php echo $u['id']; ?></td>
                                <td><strong><?php echo h($u['full_name']); ?></strong></td>
                                <td style="color: var(--text-secondary);"><?php echo h($u['email']); ?></td>
                                <td>
                                    <?php 
                                    $bg = 'rgba(147, 191, 199, 0.2)'; $co = '#4A6B72';
                                    if($u['role'] == 'buyer') { $bg = '#CBF3BB'; $co = '#2D4B2D'; }
                                    if($u['role'] == 'seller') { $bg = '#ABE7B2'; $co = '#1F3A1F'; }
                                    ?>
                                    <span class="badge" style="background: <?php echo $bg; ?>; color: <?php echo $co; ?>;">
                                        <?php echo h($u['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('WARNING: Are you sure you want to delete this user?');">
                                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                            <button type="submit" name="delete_user" style="background:none; border:none; color:var(--danger); cursor:pointer; font-size: 0.85rem;">Remove Account</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Products Section -->
        <section id="products" class="admin-card">
            <h3 style="margin-bottom: 1.5rem;">Inventory Control</h3>
            <div style="overflow-x: auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Product</th>
                            <th>Seller</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                            <tr>
                                <td><?php echo $p['id']; ?></td>
                                <td><a href="product.php?id=<?php echo $p['id']; ?>" style="color:var(--text-primary); text-decoration:none; font-weight:600;"><?php echo h($p['title']); ?></a></td>
                                <td style="color: var(--text-secondary);"><?php echo h($p['seller_name']); ?></td>
                                <td style="color: var(--primary-color);">Rs <?php echo number_format($p['price'], 2); ?></td>
                                <td><?php echo $p['quantity']; ?></td>
                                <td>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this product?');">
                                        <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                                        <button type="submit" name="delete_product" style="background:none; border:none; color:var(--danger); cursor:pointer; font-size:0.85rem;">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Messages Section (WhatsApp-style chat) -->
        <section id="messages" class="admin-card" <?php echo ($active_section !== 'messages') ? 'style="display:none;"' : ''; ?>>
            <h3 style="margin-bottom: 1.5rem;">User Messages</h3>
            <?php if (count($chat_users) > 0): ?>
            <div class="chat-layout">
                <!-- Chat Sidebar: list of users -->
                <div class="chat-sidebar">
                    <div class="chat-sidebar-header">Conversations (<?php echo count($chat_users); ?>)</div>
                    <?php foreach ($chat_users as $cu): ?>
                        <?php $initials = strtoupper(substr($cu['full_name'], 0, 1)); ?>
                        <a href="admin.php?section=messages&chat=<?php echo $cu['id']; ?>"
                           class="chat-user-item <?php echo $active_chat_uid == $cu['id'] ? 'active' : ''; ?>">
                            <div class="chat-avatar"><?php echo $initials; ?></div>
                            <div style="flex:1; min-width:0;">
                                <div style="font-weight:600; font-size:0.88rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?php echo h($cu['full_name']); ?></div>
                                <div style="font-size:0.75rem; color:var(--text-secondary); margin-top:0.1rem;">
                                    <?php echo ucfirst($cu['role']); ?> &middot; <?php echo $cu['total_msgs']; ?> msg<?php echo $cu['total_msgs'] != 1 ? 's' : ''; ?>
                                </div>
                            </div>
                            <?php if ($cu['unread'] > 0): ?>
                                <div class="unread-dot" title="<?php echo $cu['unread']; ?> unanswered"></div>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <!-- Chat Main Window -->
                <div class="chat-main">
                    <?php if ($chat_user_info): ?>
                        <!-- Header -->
                        <div class="chat-header">
                            <div class="chat-avatar" style="width:36px;height:36px;font-size:0.85rem;">
                                <?php echo strtoupper(substr($chat_user_info['full_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <div style="font-weight:700;"><?php echo h($chat_user_info['full_name']); ?></div>
                                <div style="font-size:0.78rem; color:var(--text-secondary);">
                                    <?php echo ucfirst($chat_user_info['role']); ?>
                                    &middot; <?php echo count($chat_messages); ?> ticket<?php echo count($chat_messages) != 1 ? 's' : ''; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Messages thread -->
                        <div class="chat-messages" id="chatScrollArea">
                            <?php foreach ($chat_messages as $msg): ?>
                                <!-- User's message bubble -->
                                <div class="chat-bubble-user">
                                    <div style="font-size:0.72rem; color:var(--text-secondary); margin-bottom:0.3rem; padding:0 0.3rem;">
                                        <strong style="color:var(--text-primary);"><?php echo h($msg['subject']); ?></strong>
                                    </div>
                                    <div class="bubble-text bubble-text-user"><?php echo nl2br(h($msg['message'])); ?></div>
                                    <div class="bubble-meta"><?php echo date('M d, H:i', strtotime($msg['created_at'])); ?></div>
                                </div>

                                <?php if ($msg['reply']): ?>
                                <!-- Admin reply bubble -->
                                <div class="chat-bubble-admin">
                                    <div class="bubble-text bubble-text-admin"><?php echo nl2br(h($msg['reply'])); ?></div>
                                    <div class="bubble-meta" style="text-align:right;">You (Admin)</div>
                                </div>
                                <?php else: ?>
                                <!-- Awaiting reply indicator -->
                                <div class="chat-bubble-user" style="opacity:0.6;">
                                    <div style="font-size:0.78rem; color:var(--text-secondary); font-style:italic; padding: 0.3rem 0.5rem;">&#9679; Awaiting your reply...</div>
                                </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>

                        <!-- Reply bar: reply to the latest unanswered message -->
                        <?php
                            $latest_unanswered = null;
                            foreach (array_reverse($chat_messages) as $cm) {
                                if (!$cm['reply']) { $latest_unanswered = $cm; break; }
                            }
                        ?>
                        <div class="chat-reply-bar">
                            <?php if ($latest_unanswered): ?>
                            <div style="font-size:0.78rem; color:var(--text-secondary); margin-bottom:0.5rem;">
                                Replying to: <strong><?php echo h($latest_unanswered['subject']); ?></strong>
                            </div>
                            <form method="POST" action="admin.php?section=messages&chat=<?php echo $active_chat_uid; ?>" style="display:flex; gap:0.75rem; align-items:flex-end;">
                                <input type="hidden" name="msg_id" value="<?php echo $latest_unanswered['id']; ?>">
                                <input type="hidden" name="chat_uid" value="<?php echo $active_chat_uid; ?>">
                                <textarea name="reply" rows="2" required placeholder="Type your reply..." style="flex:1; padding:0.8rem 1rem; background:var(--background-color); border:1px solid var(--border-color); border-radius:10px; color:var(--text-primary); resize:none; font-family:inherit; font-size:0.9rem;"></textarea>
                                <button type="submit" name="submit_reply" class="btn" style="padding:0.75rem 1.5rem; flex-shrink:0;">Send</button>
                            </form>
                            <?php else: ?>
                            <div style="text-align:center; font-size:0.85rem; color:var(--text-secondary);">
                                &#10003; All messages have been replied to.
                            </div>
                            <?php endif; ?>
                        </div>

                    <?php else: ?>
                        <div class="chat-empty-state">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--border-color)" stroke-width="1.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                            <span>Select a conversation to read messages</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php else: ?>
                <div style="text-align: center; padding: 3rem; background: var(--secondary-bg); border-radius: 12px;">
                    <p style="color: var(--text-secondary);">No support messages received yet.</p>
                </div>
            <?php endif; ?>
        </section>

        <!-- Transactions Section -->
        <section id="transactions" class="admin-card">
            <h3 style="margin-bottom: 1.5rem;">All Transactions</h3>
            <?php if (count($transactions) > 0): ?>
            <div style="overflow-x:auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Buyer</th>
                            <th>Seller</th>
                            <th>Qty</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $t): ?>
                        <?php
                            $s_bg = 'rgba(147,191,199,0.15)'; $s_co = '#4A6B72';
                            if ($t['status'] === 'completed') { $s_bg = 'rgba(90,143,90,0.12)'; $s_co = '#5A8F5A'; }
                            if ($t['status'] === 'cancelled') { $s_bg = 'rgba(220,38,38,0.08)'; $s_co = 'var(--danger)'; }
                        ?>
                        <tr>
                            <td style="color:var(--text-secondary); font-size:0.85rem;">#<?php echo $t['id']; ?></td>
                            <td><strong><?php echo h($t['product_title']); ?></strong></td>
                            <td>
                                <div style="font-weight:600; font-size:0.9rem;"><?php echo h($t['buyer_name']); ?></div>
                                <div style="font-size:0.78rem; color:var(--text-secondary);"><?php echo h($t['buyer_email']); ?></div>
                            </td>
                            <td>
                                <div style="font-weight:600; font-size:0.9rem;"><?php echo h($t['seller_name']); ?></div>
                                <div style="font-size:0.78rem; color:var(--text-secondary);"><?php echo h($t['seller_email']); ?></div>
                            </td>
                            <td style="text-align:center;"><?php echo (int)$t['quantity']; ?></td>
                            <td style="color:var(--primary-color); font-weight:600;">Rs <?php echo number_format($t['amount'], 2); ?></td>
                            <td>
                                <span class="badge" style="background:var(--secondary-bg); color:var(--text-secondary); border:1px solid var(--border-color);">
                                    <?php echo $t['payment_method'] === 'cash' ? 'Meetup' : 'Card'; ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge" style="background:<?php echo $s_bg; ?>; color:<?php echo $s_co; ?>;">
                                    <?php echo ucfirst($t['status']); ?>
                                </span>
                            </td>
                            <td style="font-size:0.82rem; color:var(--text-secondary); white-space:nowrap;">
                                <?php echo date('M d, Y', strtotime($t['created_at'])); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
                <div style="text-align:center; padding:3rem; background:var(--secondary-bg); border-radius:12px;">
                    <p style="color:var(--text-secondary);">No transactions recorded yet.</p>
                </div>
            <?php endif; ?>
        </section>

    </div>
</div>

<script>
    // Auto-scroll chat to bottom
    var chatArea = document.getElementById('chatScrollArea');
    if (chatArea) chatArea.scrollTop = chatArea.scrollHeight;

    // Sidebar smooth scroll (for hash-based sections)
    document.querySelectorAll('.sidebar-nav a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelectorAll('.sidebar-nav a').forEach(a => a.classList.remove('active'));
            this.classList.add('active');
            // Show messages section if navigating via hash, hide it otherwise
            document.getElementById('messages').style.display = 'none';
            var target = document.querySelector(this.getAttribute('href'));
            if (target) target.scrollIntoView({ behavior: 'smooth' });
        });
    });

    // On page load, if section=messages, scroll messages into view
    <?php if ($active_section === 'messages'): ?>
    document.addEventListener('DOMContentLoaded', function() {
        var msg = document.getElementById('messages');
        if (msg) { msg.style.display = ''; setTimeout(function(){ msg.scrollIntoView({behavior:'smooth'}); }, 100); }
    });
    <?php endif; ?>
</script>

<?php require_once 'includes/footer.php'; ?>

