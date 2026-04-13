<?php
require_once 'includes/config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle sending a message
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_message'])) {
    $receiver_id = $_POST['receiver_id'];
    $product_id = $_POST['product_id'];
    $content = trim($_POST['content']);

    if (!empty($content)) {
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, product_id, content) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$user_id, $receiver_id, $product_id, $content])) {
            // Redirect to prevent form resubmission
            redirect("messages.php?chat_user=$receiver_id&product=$product_id");
        } else {
            $error = "Failed to send message.";
        }
    }
}

// Check if we are composing a new message from product page
if (isset($_GET['compose']) && isset($_GET['product'])) {
    $chat_user = $_GET['compose'];
    $chat_product = $_GET['product'];
} elseif (isset($_GET['chat_user']) && isset($_GET['product'])) {
    $chat_user = $_GET['chat_user'];
    $chat_product = $_GET['product'];
} else {
    $chat_user = null;
    $chat_product = null;
}

// Fetch all conversations (unique product + other user)
$stmt = $pdo->prepare("
    SELECT DISTINCT m.product_id, p.title,
    CASE 
        WHEN m.sender_id = :user_id THEN m.receiver_id 
        ELSE m.sender_id 
    END AS other_user_id,
    u.full_name as other_user_name
    FROM messages m
    JOIN products p ON m.product_id = p.id
    LEFT JOIN users u ON u.id = CASE WHEN m.sender_id = :user_id THEN m.receiver_id ELSE m.sender_id END
    WHERE m.sender_id = :user_id OR m.receiver_id = :user_id
");
$stmt->execute(['user_id' => $user_id]);
$conversations = $stmt->fetchAll();

// Fetch active chat messages if selected
$chat_messages = [];
if ($chat_user && $chat_product) {
    // Verify product exists and get title
    $stmt = $pdo->prepare("SELECT title FROM products WHERE id = ?");
    $stmt->execute([$chat_product]);
    $prod = $stmt->fetch();
    $chat_product_title = $prod ? $prod['title'] : 'Unknown Product';

    // Get other user name
    $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
    $stmt->execute([$chat_user]);
    $u = $stmt->fetch();
    $chat_user_name = $u ? $u['full_name'] : 'Unknown User';

    $stmt = $pdo->prepare("
        SELECT * FROM messages 
        WHERE product_id = :product_id 
        AND ((sender_id = :user_id AND receiver_id = :other_id) OR (sender_id = :other_id AND receiver_id = :user_id))
        ORDER BY created_at ASC
    ");
    $stmt->execute([
        'product_id' => $chat_product,
        'user_id' => $user_id,
        'other_id' => $chat_user
    ]);
    $chat_messages = $stmt->fetchAll();
}

require_once 'includes/header.php';
?>

<div style="display: flex; gap: 2rem; max-width: 1000px; margin: 0 auto;">
    
    <!-- Sidebar: Conversations List -->
    <div style="flex: 1; max-width: 300px; background: var(--surface-color); border: 1px solid var(--border-color); border-radius: 16px; padding: 1rem;">
        <h3 style="margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-color);">Your Conversations</h3>
        <?php if (count($conversations) > 0): ?>
            <ul style="list-style: none;">
                <?php foreach ($conversations as $conv): ?>
                    <?php 
                        $is_active = ($conv['other_user_id'] == $chat_user && $conv['product_id'] == $chat_product);
                    ?>
                    <li style="margin-bottom: 0.5rem;">
                        <a href="messages.php?chat_user=<?php echo $conv['other_user_id']; ?>&product=<?php echo $conv['product_id']; ?>" 
                           style="display: block; padding: 0.8rem; border-radius: 8px; text-decoration: none; color: var(--text-primary); background: <?php echo $is_active ? 'rgba(147, 191, 199, 0.2)' : 'transparent'; ?>; border: 1px solid <?php echo $is_active ? 'var(--primary-color)' : 'transparent'; ?>; transition: all 0.2s;">
                            <div style="font-weight: 600; font-size: 0.9rem;"><?php echo h($conv['other_user_name']); ?></div>
                            <div style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 0.2rem;">Item: <?php echo substr(h($conv['title']), 0, 20); ?></div>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p style="color: var(--text-secondary); font-size: 0.9rem;">No messages yet.</p>
        <?php endif; ?>
    </div>

    <!-- Main Content: Chat Window -->
    <div style="flex: 2; display: flex; flex-direction: column;">
        <?php if ($chat_user && $chat_product): ?>
            <div class="message-container">
                <div style="padding: 1rem; border-bottom: 1px solid var(--border-color); background: var(--secondary-bg);">
                    <h3 style="font-size: 1.1rem;"><?php echo h($chat_user_name); ?></h3>
                    <div style="font-size: 0.85rem; color: var(--text-secondary);">Regarding: <a href="product.php?id=<?php echo $chat_product; ?>" style="color: var(--primary-color); text-decoration: none;"><?php echo h($chat_product_title); ?></a></div>
                </div>
                
                <div class="messages-list" id="chatList">
                    <?php if (count($chat_messages) > 0): ?>
                        <?php foreach ($chat_messages as $msg): ?>
                            <?php $is_mine = ($msg['sender_id'] == $user_id); ?>
                            <div class="message-bubble <?php echo $is_mine ? 'message-sent' : 'message-received'; ?>">
                                <?php echo nl2br(h($msg['content'])); ?>
                                <div style="font-size: 0.7rem; margin-top: 0.3rem; opacity: 0.7; text-align: <?php echo $is_mine ? 'right' : 'left'; ?>;">
                                    <?php echo date('M d, H:i', strtotime($msg['created_at'])); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="text-align: center; color: var(--text-secondary); margin-top: 2rem;">No messages yet. Send one below to start the conversation!</div>
                    <?php endif; ?>
                </div>

                <div class="message-input">
                    <form method="POST" action="messages.php?chat_user=<?php echo $chat_user; ?>&product=<?php echo $chat_product; ?>" style="display: flex; width: 100%; gap: 1rem;">
                        <input type="hidden" name="receiver_id" value="<?php echo $chat_user; ?>">
                        <input type="hidden" name="product_id" value="<?php echo $chat_product; ?>">
                        <input type="text" name="content" required placeholder="Type a message..." autocomplete="off">
                        <button type="submit" name="send_message" class="btn">Send</button>
                    </form>
                </div>
            </div>
            <script>
                // Auto-scroll to bottom of chat
                var chatList = document.getElementById('chatList');
                chatList.scrollTop = chatList.scrollHeight;
            </script>
        <?php else: ?>
            <div style="background: var(--surface-color); border: 1px solid var(--border-color); border-radius: 16px; padding: 3rem; text-align: center; color: var(--text-secondary); display: flex; align-items: center; justify-content: center; height: 100%;">
                Select a conversation from the left, or message a seller directly from a product page.
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
