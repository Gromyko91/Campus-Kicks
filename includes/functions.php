<?php
function money($amount): string { return 'KSh ' . number_format((float)$amount, 2); }
function campusProductImage(array $product): string {
    $name = trim((string)($product['name'] ?? ''));
    $matchedImages = [
        'Classic White Sneakers' => 'https://images.pexels.com/photos/1461048/pexels-photo-1461048.jpeg?auto=compress&cs=tinysrgb&w=900',
        'Street Runner Sneakers' => 'assets/images/sneaker-04.jpg',
        'Black Official Shoes' => 'https://images.pexels.com/photos/15557044/pexels-photo-15557044.jpeg?auto=compress&cs=tinysrgb&w=900',
        'Everyday Casual Loafers' => 'https://images.pexels.com/photos/27035622/pexels-photo-27035622.jpeg?auto=compress&cs=tinysrgb&w=900',
        'Comfort Slides' => 'https://images.pexels.com/photos/18186215/pexels-photo-18186215.jpeg?auto=compress&cs=tinysrgb&w=900',
        'Sport Training Shoes' => 'assets/images/sneaker-05.jpg',
        'Black Canvas Low Tops' => 'https://images.pexels.com/photos/87835/pexels-photo-87835.jpeg?auto=compress&cs=tinysrgb&w=900',
        'Green Stripe Court Sneakers' => 'https://images.pexels.com/photos/18188494/pexels-photo-18188494.jpeg?auto=compress&cs=tinysrgb&w=900',
        'Pink Grey Retro Sneakers' => 'https://images.pexels.com/photos/1750045/pexels-photo-1750045.jpeg?auto=compress&cs=tinysrgb&w=900',
        'White Black-Stripe Sneakers' => 'https://images.pexels.com/photos/32535805/pexels-photo-32535805.jpeg?auto=compress&cs=tinysrgb&w=900',
        'Black Canvas High-Top Shoes' => 'https://images.pexels.com/photos/33975477/pexels-photo-33975477.jpeg?auto=compress&cs=tinysrgb&w=900',
    ];
    $image = $matchedImages[$name] ?? trim((string)($product['image'] ?? ''));
    return $image !== '' ? $image : 'assets/images/sneaker-01.jpg';
}
function cartCount(): int { return array_sum($_SESSION['cart'] ?? []); }
function csrfField(): string { return '<input type="hidden" name="csrf_token" value="' . escape($_SESSION['csrf_token']) . '">'; }
function verifyCsrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403); exit('Invalid request token. Refresh the page and try again.');
    }
}
function requireLogin(): void { if (!isLoggedIn()) { if (basename((string)($_SERVER['PHP_SELF'] ?? '')) === 'checkout.php') $_SESSION['return_after_login'] = 'checkout.php'; $_SESSION['flash'] = 'Please sign in to continue with checkout.'; header('Location: login.php'); exit; } }
function requireAdmin(): void { requireLogin(); if (($_SESSION['user_role'] ?? 'customer') !== 'admin') { http_response_code(403); exit('Administrator access required.'); } }
