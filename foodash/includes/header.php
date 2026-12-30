<?php
$basePath = (isset($isAdminPage) && $isAdminPage) ? '../' : '';
$currentFile = basename($_SERVER['PHP_SELF']);
$cartCount = getCartItemCount();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | FooDash' : 'FooDash — FooDash©'; ?></title>
    <!-- External CSS Stylesheet -->
    <link rel="stylesheet" href="<?php echo $basePath; ?>css/style.css">
    <?php if (isset($extraHead)) echo $extraHead; ?>
</head>
<body>
<header class="site-header">
    <div class="container nav-wrapper">
        <a href="<?php echo $basePath; ?>index.php" class="brand">
            <span class="brand-icon">🍛</span>
            <div>
                <span class="brand-title">FooDash</span>
                <span class="brand-sub">FooDash©</span>
            </div>
        </a>

        <button class="nav-toggle" onclick="toggleMobileNav()" aria-label="Toggle Menu">☰</button>

        <nav class="nav-links" id="mainNav">
            <a href="<?php echo $basePath; ?>index.php" class="<?php echo ($currentFile === 'index.php') ? 'active' : ''; ?>">Home</a>
            <a href="<?php echo $basePath; ?>menu.php" class="<?php echo ($currentFile === 'menu.php') ? 'active' : ''; ?>">Menu</a>

            <?php if (!isAdmin()): ?>
                <a href="<?php echo $basePath; ?>cart.php" class="<?php echo ($currentFile === 'cart.php') ? 'active' : ''; ?>">
                    Cart <?php if ($cartCount > 0): ?><span class="cart-pill"><?php echo $cartCount; ?></span><?php endif; ?>
                </a>
            <?php endif; ?>

            <?php if (isLoggedIn()): ?>
                <?php if (isAdmin()): ?>
                    <a href="<?php echo $basePath; ?>admin/dashboard.php" class="<?php echo ($currentFile === 'dashboard.php') ? 'active' : ''; ?>">Dashboard</a>
                    <a href="<?php echo $basePath; ?>admin/menu_manage.php" class="<?php echo ($currentFile === 'menu_manage.php' || $currentFile === 'menu_edit.php') ? 'active' : ''; ?>">Manage Menu</a>
                    <a href="<?php echo $basePath; ?>admin/orders_manage.php" class="<?php echo ($currentFile === 'orders_manage.php') ? 'active' : ''; ?>">Manage Orders</a>
                <?php else: ?>
                    <a href="<?php echo $basePath; ?>orders.php" class="<?php echo ($currentFile === 'orders.php') ? 'active' : ''; ?>">My Orders</a>
                <?php endif; ?>
                <a href="<?php echo $basePath; ?>profile.php" class="<?php echo ($currentFile === 'profile.php') ? 'active' : ''; ?>">Profile</a>
                <a href="<?php echo $basePath; ?>logout.php" class="btn btn-outline-light btn-sm" onclick="return confirm('Sign out of your account?');">Logout</a>
            <?php else: ?>
                <a href="<?php echo $basePath; ?>login.php" class="<?php echo ($currentFile === 'login.php') ? 'active' : ''; ?>">Sign In</a>
                <a href="<?php echo $basePath; ?>register.php" class="btn btn-primary btn-sm">Sign Up</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container main-content">
<?php displayFlashMessage(); ?>
