<?php
/**
 * BuySphere Authentication, Session, and Security Utilities
 */

// 1. Secure Session Initialization
function init_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        if (!headers_sent()) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);

            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'domain'   => '',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
        }

        if (!headers_sent()) {
            session_start();
        } else {
            @session_start();
        }
    }

    // Idle session timeout check (30 minutes)
    $timeout = 1800;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
        session_unset();
        session_destroy();
        if (!headers_sent()) {
            session_start();
        } else {
            @session_start();
        }
    }
    $_SESSION['last_activity'] = time();
}

// 2. CSRF Protection
function csrf_token(): string {
    init_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf_token(?string $token = null): bool {
    init_session();
    $token = $token ?? ($_POST['csrf_token'] ?? '');
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// 3. User & Role Helpers
function is_logged_in(): bool {
    init_session();
    return !empty($_SESSION['user_id']);
}

function is_admin(): bool {
    init_session();
    return is_logged_in() && (($_SESSION['user_role'] ?? '') === 'Admin');
}

function is_customer(): bool {
    init_session();
    return is_logged_in() && (($_SESSION['user_role'] ?? '') === 'Customer');
}

function current_user(): ?array {
    init_session();
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id'       => $_SESSION['user_id'],
        'username' => $_SESSION['username'] ?? '',
        'name'     => $_SESSION['user_name'] ?? '',
        'role'     => $_SESSION['user_role'] ?? 'Customer',
        'email'    => $_SESSION['user_email'] ?? ''
    ];
}

// 4. Access Control Guards
function require_login(string $redirectUrl = '../auth/login.php'): void {
    if (!is_logged_in()) {
        header("Location: $redirectUrl");
        exit;
    }
}

function require_admin(?string $redirectUrl = null): void {
    init_session();
    $sn = $_SERVER['SCRIPT_NAME'] ?? '';
    $inAdmin = (strpos($sn, '/admin/') !== false);

    // If not logged in at all, send to Admin Login
    if (!is_logged_in()) {
        if ($redirectUrl === null) {
            $redirectUrl = $inAdmin ? 'loginadmin.php' : '../admin/loginadmin.php';
        }
        header("Location: $redirectUrl");
        exit;
    }

    // If logged in, but role is not Admin (e.g. Customer)
    // Strictly prevent customer from accessing admin panel!
    if (!is_admin()) {
        $storeUrl = $inAdmin ? '../index.php' : 'index.php';
        header("Location: $storeUrl?denied=admin_only");
        exit;
    }
}

// 5. User Login & Logout
function login_user(array $user): void {
    init_session();
    session_regenerate_id(true);

    $_SESSION['user_id']    = (int)$user['cid'];
    $_SESSION['username']   = $user['username'];
    $_SESSION['user_name']  = $user['cname'];
    $_SESSION['user_role']  = $user['role'];
    $_SESSION['user_email'] = $user['cemail'] ?? '';
    $_SESSION['last_activity'] = time();

    if ($user['role'] === 'Admin') {
        $_SESSION['adminusername'] = $user['username'];
    }

    // Clear legacy plaintext cookies
    setcookie('username', '', time() - 3600, '/');
    setcookie('password', '', time() - 3600, '/');
    setcookie('adminusername', '', time() - 3600, '/');
    setcookie('adminpassword', '', time() - 3600, '/');
}

function logout_user(): void {
    init_session();
    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    setcookie('username', '', time() - 3600, '/');
    setcookie('password', '', time() - 3600, '/');
    setcookie('adminusername', '', time() - 3600, '/');
    setcookie('adminpassword', '', time() - 3600, '/');

    session_destroy();
}
