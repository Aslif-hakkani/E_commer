<?php
require_once 'includes/config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_message'])) {
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);

    if (empty($subject) || empty($message)) {
        $error = "Please fill in all fields.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO admin_messages (user_id, subject, message) VALUES (?, ?, ?)");
        if ($stmt->execute([$user_id, $subject, $message])) {
            $success = "Message sent to Admin successfully!";
        } else {
            $error = "Failed to send message.";
        }
    }
}

// Fetch user's messages to admin
$stmt = $pdo->prepare("SELECT * FROM admin_messages WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$messages = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div style="max-width: 900px; margin: 0 auto;">
    <div class="dashboard-header">
        <h2>Contact System Admin</h2>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1.5fr; gap: 2rem;">
        <!-- Message Form -->
        <div style="background: var(--surface-color); border: 1px solid var(--border-color); padding: 1.5rem; border-radius: 16px; height: fit-content;">
            <h3 style="margin-bottom: 1.5rem;">New Request/Report</h3>
            <?php if ($error): ?><div class="alert alert-error"><?php echo h($error); ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="subject">Subject *</label>
                    <input type="text" id="subject" name="subject" required placeholder="e.g. Technical Issue, Seller Report">
                </div>
                <div class="form-group">
                    <label for="message">Message *</label>
                    <textarea id="message" name="message" rows="6" required placeholder="Describe your request in detail..."></textarea>
                </div>
                <button type="submit" name="send_message" class="btn" style="width: 100%;">Send to Admin</button>
            </form>
        </div>

        <!-- Previous Messages -->
        <div style="background: var(--surface-color); border: 1px solid var(--border-color); padding: 1.5rem; border-radius: 16px;">
            <h3 style="margin-bottom: 1.5rem;">Your Tickets</h3>
            <?php if (count($messages) > 0): ?>
                <?php foreach ($messages as $msg): ?>
                    <div style="background: #DCFCE7; border: 1px solid #22C55E; border-radius: 12px; padding: 1.2rem; margin-bottom: 1.2rem;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                            <strong style="color: var(--primary-color);"><?php echo h($msg['subject']); ?></strong>
                            <span style="font-size: 0.8rem; color: var(--text-secondary);"><?php echo date('M d, H:i', strtotime($msg['created_at'])); ?></span>
                        </div>
                        <p style="font-size: 0.9rem; margin-bottom: 1rem;"><?php echo h($msg['message']); ?></p>
                        
                        <?php if ($msg['reply']): ?>
                            <div style="background: rgba(255, 255, 255, 0.6); border-left: 4px solid #16A34A; padding: 1rem; border-radius: 8px; margin-top: 1rem; box-shadow: 0 2px 4px rgba(0,0,0,0.02);">
                                <strong style="font-size: 0.85rem; color: var(--primary-color); display: block; margin-bottom: 0.3rem;">Admin Reply:</strong>
                                <p style="font-size: 0.9rem; color: var(--text-primary);"><?php echo h($msg['reply']); ?></p>
                            </div>
                        <?php else: ?>
                            <span style="font-size: 0.8rem; color: var(--text-secondary); font-style: italic;">Awaiting Admin Response...</span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color: var(--text-secondary); text-align: center; padding: 2rem;">No messages sent yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
