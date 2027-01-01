<?php
// Shared authentication, session, CSRF, escaping, and flash message helpers.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Safely escape output before displaying in HTML.
function e($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Format item ID for display (e.g., #LF-0001).
function format_item_ref($item_id)
{
    return '#LF-' . str_pad((string) (int) $item_id, 4, '0', STR_PAD_LEFT);
}

// Check if a user is currently logged in.
function is_logged_in()
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Check if the logged-in user has the ADMIN role.
function is_admin()
{
    return is_logged_in() && isset($_SESSION['role']) && $_SESSION['role'] === 'ADMIN';
}

// Get current logged-in user ID (0 if guest).
function current_user_id()
{
    return is_logged_in() ? (int) $_SESSION['user_id'] : 0;
}

// Redirect to login page if user is not signed in.
function require_login($base_path = '')
{
    if (!is_logged_in()) {
        set_flash('error', 'Please sign in to access that page.');
        header('Location: ' . $base_path . 'auth.php');
        exit;
    }
}

// Redirect away if user is not an administrator.
function require_admin($base_path = '')
{
    if (!is_logged_in()) {
        set_flash('error', 'Please sign in as an administrator.');
        header('Location: ' . $base_path . 'auth.php');
        exit;
    }
    if (!is_admin()) {
        set_flash('error', 'Access denied. Administrators only.');
        header('Location: ' . $base_path . 'index.php');
        exit;
    }
}

// Generate or return the current session CSRF token.
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify a submitted CSRF token.
function verify_csrf_token($token)
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], (string) $token);
}

// Store a one-time flash message in session.
function set_flash($type, $message)
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

// Retrieve and clear the one-time flash message.
function get_flash()
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

// Validate and save an uploaded item image into images/.
// Returns array: ['ok' => bool, 'path' => string|null, 'error' => string|null]
function handle_item_image_upload($file_field, $base_path = '')
{
    if (!isset($_FILES[$file_field]) || $_FILES[$file_field]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null, 'error' => null];
    }

    $file = $_FILES[$file_field];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => null, 'error' => 'Image upload failed. Please try again.'];
    }

    $max_size = 2 * 1024 * 1024; // 2 MB
    if ($file['size'] > $max_size) {
        return ['ok' => false, 'path' => null, 'error' => 'Image must be 2 MB or smaller.'];
    }

    $allowed_types = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime_type = $finfo->file($file['tmp_name']);

    if (!isset($allowed_types[$mime_type])) {
        return ['ok' => false, 'path' => null, 'error' => 'Only JPG, PNG, WebP, or GIF images are allowed.'];
    }

    $ext = $allowed_types[$mime_type];
    $filename = 'upload_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $target_dir = __DIR__ . '/../images';

    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }

    $target_path = $target_dir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $target_path)) {
        return ['ok' => false, 'path' => null, 'error' => 'Could not save the uploaded image.'];
    }

    return ['ok' => true, 'path' => 'images/' . $filename, 'error' => null];
}

// Resolve a safe image URL for display, falling back to a default placeholder if missing.
function item_image_src($image_path, $base_path = '')
{
    if (!empty($image_path)) {
        if (preg_match('#^https?://#i', $image_path)) {
            return $image_path;
        }
        $clean = ltrim($image_path, '/');
        if (file_exists(__DIR__ . '/../' . $clean)) {
            return $base_path . $clean;
        }
    }
    return '';
}

// Return a Material icon name for a category name.
function category_icon($category_name)
{
    $name = strtolower((string) $category_name);
    if (strpos($name, 'electr') !== false) return 'devices';
    if (strpos($name, 'key') !== false || strpos($name, 'id') !== false) return 'key';
    if (strpos($name, 'bottle') !== false || strpos($name, 'gear') !== false) return 'water_bottle';
    if (strpos($name, 'bag') !== false) return 'backpack';
    if (strpos($name, 'eye') !== false || strpos($name, 'glass') !== false) return 'eyeglasses';
    return 'category';
}
