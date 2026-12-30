<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    header('Location: ' . (isAdmin() ? 'admin/dashboard.php' : 'menu.php'));
    exit;
}

$pageTitle = 'Sign In';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!validateEmail($email)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && verifyAndUpgradePassword($pdo, $user, $password)) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = (int)$user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email']     = $user['email'];
            $_SESSION['role']      = $user['role'];

            setFlashMessage('success', 'Welcome back, ' . $user['full_name'] . '!');
            header('Location: ' . ($user['role'] === 'admin' ? 'admin/dashboard.php' : 'menu.php'));
            exit;
        } else {
            $errors[] = 'Invalid email or password.';
        }
    }
}

require_once 'includes/header.php';
?>

<div class="card form-card">
    <h1 style="margin-bottom:6px;">Sign In to FooDash©</h1>
    <p class="subtitle" style="margin-bottom:20px;">Access your customer orders or admin dashboard.</p>

    <?php if (!empty($errors)): ?>
        <div class="error-box">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?php echo htmlspecialchars($err); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="login_password">Password</label>
            <div style="display:flex;gap:8px;">
                <input type="password" id="login_password" name="password" class="form-control" required>
                <button type="button" class="btn btn-outline btn-sm" onclick="togglePassword('login_password', this)">Show</button>
            </div>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;">Sign In</button>
    </form>

    <div style="margin-top:20px;padding:12px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:8px;font-size:13px;">
        <strong>Demo Accounts (for Testing / Presentation):</strong><br>
        Admin: <code>admin@foodash.com</code> / <code>admin123</code><br>
        Customer: <code>aisyah@student.uitm.edu.my</code> / <code>customer123</code>
    </div>

    <p style="text-align:center;margin-top:16px;font-size:14px;">
        New to FooDash©? <a href="register.php"><strong>Create an Account</strong></a>
    </p>
</div>

<?php require_once 'includes/footer.php'; ?>
