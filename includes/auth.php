<?php

// Configure session cookies before starting the session.
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

// The previous shop stored product IDs in the cart. Campus Kicks stores
// product-variant IDs (size + colour), so clear any legacy cart once.
if (($_SESSION['cart_schema'] ?? '') !== 'campus_kicks_variants_v1') {
    unset($_SESSION['cart']);
    $_SESSION['cart_schema'] = 'campus_kicks_variants_v1';
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Only authentication, sign-out, and the external M-Pesa callback stay public.
$currentScript = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
$publicScripts = ['login.php', 'register.php', 'logout.php'];
if (empty($_SESSION['user_id']) && !in_array($currentScript, $publicScripts, true)) {
    $returnScripts = ['index.php', 'product.php', 'cart.php', 'checkout.php', 'account.php', 'about.php', 'contact.php'];
    $returnTarget = in_array($currentScript, $returnScripts, true) ? $currentScript : 'index.php';
    if ($returnTarget === $currentScript && !empty($_GET)) {
        $returnTarget .= '?' . http_build_query($_GET);
    }
    $_SESSION['return_after_login'] = $returnTarget;
    $_SESSION['flash'] = 'Sign in or create an account to browse and shop Campus Kicks.';
    header('Location: login.php');
    exit;
}

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function field(string $key): string
{
    return isset($_POST[$key]) && is_string($_POST[$key])
        ? $_POST[$key]
        : '';
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}
