<?php
/**
 * Rikso Authentication API
 * POST /api/auth/login.php
 * Sets proper PHP session on successful login
 */

require_once __DIR__ . '/../../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit();
}

$email    = trim($_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');

if (empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Email and password are required.']);
    exit();
}

// ----------------------------------------------------------------
// DEMO shortcut: fixed credentials mapped to dashboard routes
// (password is '123456' for all demo accounts)
// ----------------------------------------------------------------
$demoAccounts = [
    'superadmin@gmail.com' => ['role' => 'super_admin',  'redirect' => 'dashboard.php'],
    'pradeep@rikso.com'    => ['role' => 'employer',      'redirect' => 'dashboard-manager.php'],
    'manager@rikso.com'    => ['role' => 'employer',      'redirect' => 'dashboard-manager.php'],
    'recruiter@rikso.com'  => ['role' => 'recruiter',     'redirect' => 'dashboard-recruiter.php'],
    'vendor@rikso.com'     => ['role' => 'vendor',        'redirect' => 'dashboard-vendor.php'],
];

if (isset($demoAccounts[$email]) && $password === '123456') {
    $demo = $demoAccounts[$email];

    // Fetch real user_id from DB
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
    $stmt->execute(['email' => $email]);
    $userId = $stmt->fetchColumn();

    if (!$userId) {
        // Fallback if user doesn't exist in DB yet
        $userId = match($email) {
            'superadmin@gmail.com' => 10,
            'pradeep@rikso.com'    => 11,
            'manager@rikso.com'    => 14,
            'recruiter@rikso.com'  => 12,
            'vendor@rikso.com'     => 13,
            default => 1,
        };
    }

    // Check if employer user is actually a consultancy owner
    $redirect = $demo['redirect'];
    if ($demo['role'] === 'employer') {
        $stmtC = $conn->prepare("SELECT id FROM consultancies WHERE user_id = :uid LIMIT 1");
        $stmtC->execute(['uid' => $userId]);
        $consId = $stmtC->fetchColumn();
        if ($consId) {
            $_SESSION['consultancy_id'] = (int) $consId;
            $redirect = 'dashboard-consultancy.php';
        }
    }

    // Set session
    $_SESSION['user_id']   = (int) $userId;
    $_SESSION['role']      = $demo['role'];
    $_SESSION['email']     = $email;
    $_SESSION['logged_in'] = true;

    // Log login history
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        $stmtHist = $conn->prepare("INSERT INTO login_history (user_id, ip_address, user_agent, status) VALUES (:uid, :ip, :ua, 'success')");
        $stmtHist->execute(['uid' => $userId, 'ip' => $ip, 'ua' => $ua]);
    } catch (\Exception $ex) {}

    echo json_encode([
        'success'  => true,
        'message'  => 'Login successful',
        'role'     => $demo['role'],
        'redirect' => $redirect,
    ]);
    exit();
}

// ----------------------------------------------------------------
// Real DB auth (for production)
// ----------------------------------------------------------------
try {
    $stmt = $conn->prepare("SELECT id, full_name, email, password_hash, role FROM users WHERE email = :email LIMIT 1");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password_hash'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
        exit();
    }

    $_SESSION['user_id']   = (int) $user['id'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['email']     = $user['email'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['logged_in'] = true;

    // Log login history
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        $stmtHist = $conn->prepare("INSERT INTO login_history (user_id, ip_address, user_agent, status) VALUES (:uid, :ip, :ua, 'success')");
        $stmtHist->execute(['uid' => $user['id'], 'ip' => $ip, 'ua' => $ua]);
    } catch (\Exception $ex) {}

    // Check if employer user is actually a consultancy owner
    $redirect = 'index.php';
    if ($user['role'] === 'employer') {
        $stmtC = $conn->prepare("SELECT id FROM consultancies WHERE user_id = :uid LIMIT 1");
        $stmtC->execute(['uid' => $user['id']]);
        $consId = $stmtC->fetchColumn();
        if ($consId) {
            $_SESSION['consultancy_id'] = (int) $consId;
            $redirect = 'dashboard-consultancy.php';
        } else {
            $redirect = 'dashboard-manager.php';
        }
    } else {
        $redirectMap = [
            'super_admin'    => 'dashboard.php',
            'sales_admin'    => 'dashboard.php',
            'finance_admin'  => 'dashboard.php',
            'delivery_admin' => 'dashboard.php',
            'recruiter'      => 'dashboard-recruiter.php',
            'vendor'         => 'dashboard-vendor.php',
            'candidate'      => 'candidate-dashboard.php',
        ];
        $redirect = $redirectMap[$user['role']] ?? 'index.php';
    }

    echo json_encode([
        'success'  => true,
        'message'  => 'Login successful',
        'role'     => $user['role'],
        'redirect' => $redirect,
    ]);

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
