<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Sign Up';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $address  = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // Server-side PHP Form Validation
    if (strlen($fullName) < 3) {
        $errors[] = 'Full name must be at least 3 characters.';
    }
    if (!validateEmail($email)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($phone) < 9) {
        $errors[] = 'Please enter a valid phone number.';
    }
    if (strlen($address) < 8) {
        $errors[] = 'Please enter your delivery address.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Password and confirmation password do not match.';
    }

    // Check duplicate email
    if (empty($errors)) {
        $check = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'An account with this email already exists.';
        }
    }

    // CREATE new customer account
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("
            INSERT INTO users (full_name, email, password_hash, phone, address, role)
            VALUES (?, ?, ?, ?, ?, 'customer')
        ");
        $stmt->execute([$fullName, $email, $hash, $phone, $address]);

        setFlashMessage('success', 'Registration successful! Please sign in with your new account.');
        header('Location: login.php');
        exit;
    }
}

require_once 'includes/header.php';
?>

<div class="card form-card">
    <h1 style="margin-bottom:6px;">Create Customer Account</h1>
    <p class="subtitle" style="margin-bottom:20px;">Register to order online and track your food deliveries.</p>

    <?php if (!empty($errors)): ?>
        <div class="error-box">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?php echo htmlspecialchars($err); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="register.php" onsubmit="return validateRegisterForm()">
        <div class="form-group">
            <label for="full_name">Full Name *</label>
            <input type="text" id="full_name" name="full_name" class="form-control" required value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="email">Email Address *</label>
            <input type="email" id="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="phone">Phone Number *</label>
            <input type="text" id="phone" name="phone" class="form-control" placeholder="e.g., 011-23456789" required value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="address">Default Delivery Address *</label>
            <textarea id="address" name="address" rows="2" class="form-control" required><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="password">Password (min 6 chars) *</label>
                <input type="password" id="password" name="password" class="form-control" required onkeyup="checkPasswordMatch('password', 'confirm_password', 'pwdMatchMsg')">
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password *</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" required onkeyup="checkPasswordMatch('password', 'confirm_password', 'pwdMatchMsg')">
            </div>
        </div>
        <p id="pwdMatchMsg" style="font-size:13px;font-weight:600;margin:-8px 0 14px;"></p>

        <button type="submit" class="btn btn-primary" style="width:100%;">Create Account</button>
    </form>

    <p style="text-align:center;margin-top:16px;font-size:14px;">
        Already have an account? <a href="login.php"><strong>Sign In</strong></a>
    </p>
</div>

<?php require_once 'includes/footer.php'; ?>
