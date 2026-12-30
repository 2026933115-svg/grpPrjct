<?php
/**
 * Reusable PHP Functions, Session Helpers & Validation
 * Demonstrates PHP rubric criteria: Sessions, Functions,
 * Arrays, Control Structures, and Form Validation.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Sanitize user input string safely.
 */
function sanitizeInput(string $value): string {
    return trim(htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));
}

/**
 * Format numeric price into Malaysian Ringgit (RM).
 */
function formatRM(float $amount): string {
    return 'RM ' . number_format($amount, 2);
}

/**
 * Validate email format.
 */
function validateEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Check if a user is currently logged in via PHP Session.
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if logged-in user holds the admin role.
 */
function isAdmin(): bool {
    return isLoggedIn() && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Enforce login before accessing protected pages.
 */
function requireLogin(string $redirectPrefix = ''): void {
    if (!isLoggedIn()) {
        setFlashMessage('error', 'Please sign in first to continue.');
        header('Location: ' . $redirectPrefix . 'login.php');
        exit;
    }
}

/**
 * Enforce admin access for management pages.
 */
function requireAdmin(string $redirectPrefix = '../'): void {
    if (!isAdmin()) {
        setFlashMessage('error', 'Administrator access is required for that page.');
        header('Location: ' . $redirectPrefix . 'login.php');
        exit;
    }
}

/**
 * Store a one-time flash notification in $_SESSION.
 */
function setFlashMessage(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Render and clear flash message (uses inline CSS highlight).
 */
function displayFlashMessage(): void {
    if (!empty($_SESSION['flash'])) {
        $type = $_SESSION['flash']['type'];
        $msg  = $_SESSION['flash']['message'];
        unset($_SESSION['flash']);

        $bg = ($type === 'success') ? '#DCFCE7' : '#FEE2E2';
        $fg = ($type === 'success') ? '#166534' : '#991B1B';
        $bd = ($type === 'success') ? '#86EFAC' : '#FCA5A5';

        echo '<div class="alert" style="background:' . $bg . ';color:' . $fg . ';border:1px solid ' . $bd . ';padding:12px 16px;border-radius:8px;margin-bottom:20px;font-weight:500;">'
            . htmlspecialchars($msg)
            . '</div>';
    }
}

/**
 * Count total items currently in the session cart array.
 */
function getCartItemCount(): int {
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return 0;
    }
    $count = 0;
    foreach ($_SESSION['cart'] as $item) {
        $count += (int)$item['quantity'];
    }
    return $count;
}

/**
 * Calculate total order value from $_SESSION['cart'] array.
 */
function calculateCartTotal(array $cart): float {
    $total = 0.0;
    foreach ($cart as $item) {
        $total += ((float)$item['price']) * ((int)$item['quantity']);
    }
    return $total;
}

/**
 * Return an HTML status badge using PHP switch control structure
 * and Inline CSS styling (fulfills Inline CSS + Control Structure criteria).
 */
function getStatusBadge(string $status): string {
    switch ($status) {
        case 'Pending':
            $style = 'background:#FEF3C7;color:#92400E;border:1px solid #FDE68A;';
            break;
        case 'Preparing':
            $style = 'background:#DBEAFE;color:#1E40AF;border:1px solid #BFDBFE;';
            break;
        case 'Completed':
        case 'available':
            $style = 'background:#DCFCE7;color:#166534;border:1px solid #86EFAC;';
            break;
        case 'Cancelled':
        case 'out_of_stock':
            $style = 'background:#FEE2E2;color:#991B1B;border:1px solid #FCA5A5;';
            break;
        default:
            $style = 'background:#F1F5F9;color:#334155;border:1px solid #CBD5E1;';
            break;
    }
    $label = ucwords(str_replace('_', ' ', $status));
    return '<span style="' . $style . 'padding:4px 10px;border-radius:999px;font-size:12px;font-weight:600;display:inline-block;">'
        . htmlspecialchars($label)
        . '</span>';
}

/**
 * Verify password using password_verify(); seamlessly upgrades seeded
 * demo hashes (prefixed with 'sha256:') to bcrypt on first login.
 */
function verifyAndUpgradePassword(PDO $pdo, array $user, string $plainPassword): bool {
    $stored = $user['password_hash'];

    if (strpos($stored, 'sha256:') === 0) {
        $expected = substr($stored, 7);
        if (hash_equals($expected, hash('sha256', $plainPassword))) {
            $newHash = password_hash($plainPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
            $stmt->execute([$newHash, $user['user_id']]);
            return true;
        }
        return false;
    }

    return password_verify($plainPassword, $stored);
}
