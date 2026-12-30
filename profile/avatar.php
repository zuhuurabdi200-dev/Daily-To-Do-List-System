<?php
// Sends the logged-in user's own picture. The uploads folder itself is closed to browsers.
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
$name = (string) $user['profile_picture'];
$path = APP_ROOT . '/uploads/avatars/' . $name;
if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name) || !is_file($path)) {
    http_response_code(404);
    exit;
}
header('Content-Type: ' . ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][pathinfo($name, PATHINFO_EXTENSION)]);
readfile($path);
