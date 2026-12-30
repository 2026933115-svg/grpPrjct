<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

requireLogin();
$pageTitle = 'My Profile';
$errors = [];

$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // UPDATE profile info
    if ($action === 'update_profile') {
        $fullName = trim($_POST['full_name'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $address  = trim($_POST['address'] ?? '');

        if (strlen($fullName) < 3) $errors[] = 'Full name must be at least 3 characters.';
        if (strlen($phone) < 9) $errors[] = 'Please enter a valid phone number.';
        if (strlen($address) < 8) $errors[] = 'Please enter a valid delivery address.';

        if (empty($errors)) {
            $upd = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, address = ? WHERE user_id = ?");
            $upd->execute([$fullName, $phone, $address, $_SESSION['user_id']]);
            $_SESSION['full_name'] = $fullName;
            setFlashMessage('success', 'Profile details updated successfully.');
            header('Location: profile.php');
            exit;
        }
    }

    // UPDATE / Reset Password
    if ($action === 'reset_password') {
        $currentPwd = $_POST['current_password'] ?? '';
        $newPwd     = $_POST['new_password'] ?? '';
        $confirmPwd = $_POST['confirm_password'] ?? '';

        if (!verifyAndUpgradePassword($pdo, $user, $currentPwd)) {
            $errors[] = 'Current password is incorrect.';
        }
        if (strlen($newPwd) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        }
        if ($newPwd !== $confirmPwd) {
            $errors[] = 'New password and confirmation do not match.';
        }

        if (empty($errors)) {
            $newHash = password_hash($newPwd, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
            $upd->execute([$newHash, $_SESSION['user_id']]);
            setFlashMessage('success', 'Password changed successfully.');
            header('Location: profile.php');
            exit;
        }
    }
}

require_once 'includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Account Profile & Password</h1>
        <p class="subtitle">Manage your personal details and account security</p>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="error-box">
        <ul>
            <?php foreach ($errors as $err): ?>
                <li><?php echo htmlspecialchars($err); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="form-row">
    <div class="card">
        <h2 style="margin-bottom:14px;">Personal Information</h2>
        <form method="POST" action="profile.php">
            <input type="hidden" name="action" value="update_profile">
            <div class="form-group">
                <label>Email Address (Read-only)</label>
                <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
            </div>
            <div class="form-group">
                <label for="full_name">Full Name *</label>
                <input type="text" id="full_name" name="full_name" class="form-control" required value="<?php echo htmlspecialchars($user['full_name']); ?>">
            </div>
            <div class="form-group">
                <label for="phone">Phone Number *</label>
                <input type="text" id="phone" name="phone" class="form-control" required value="<?php echo htmlspecialchars($user['phone']); ?>">
            </div>
            <div class="form-group">
                <label for="address">Delivery Address *</label>
                <textarea id="address" name="address" rows="3" class="form-control" required><?php echo htmlspecialchars($user['address']); ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Save Profile Changes</button>
        </form>
    </div>

    <div class="card">
        <h2 style="margin-bottom:14px;">Reset Password</h2>
        <form method="POST" action="profile.php">
            <input type="hidden" name="action" value="reset_password">
            <div class="form-group">
                <label for="current_password">Current Password *</label>
                <input type="password" id="current_password" name="current_password" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="new_password">New Password (min 6 chars) *</label>
                <input type="password" id="new_password" name="new_password" class="form-control" required onkeyup="checkPasswordMatch('new_password', 'confirm_password', 'resetMatchMsg')">
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm New Password *</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" required onkeyup="checkPasswordMatch('new_password', 'confirm_password', 'resetMatchMsg')">
            </div>
            <p id="resetMatchMsg" style="font-size:13px;font-weight:600;margin:-8px 0 14px;"></p>
            <button type="submit" class="btn btn-secondary">Update Password</button>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
