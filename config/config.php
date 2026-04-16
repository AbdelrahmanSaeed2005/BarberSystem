<?php
/**
 * ==================================================
 * @File: config.php
 * @Path: C:\xampp\htdocs\project\BarberSystem\config\config.php
 * @Purpose: ملف الإعدادات الرئيسي للنظام
 * @Author: Barber System
 * @Date: 2026-03-22
 * @Version: 1.0
 * ==================================================
 * SUBSCRIPTION_PRICE
 */

// منع الوصول المباشر
defined('BASE_PATH') or define('BASE_PATH', dirname(__DIR__));

// إعدادات الوقت والمنطقة
date_default_timezone_set('Africa/Cairo');
setlocale(LC_ALL, 'ar_EG.utf8');

if (empty($_SERVER['HTTP_HOST'])) {
    $_SERVER['HTTP_HOST'] = 'localhost';
}

// إعدادات الأمان - تعديل هنا لتعطيل HTTPS في localhost
$is_localhost = ($_SERVER['HTTP_HOST'] === 'localhost' || $_SERVER['HTTP_HOST'] === '127.0.0.1');

session_name('BarberSystem_SID');
session_set_cookie_params([
    'lifetime' => 3600,
    'path' => '/',
    'domain' => $_SERVER['HTTP_HOST'],
    'secure' => !$is_localhost, // false في localhost
    'httponly' => true,
    'samesite' => 'Strict'
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CSRF Protection
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// إعدادات قاعدة البيانات
define('DB_HOST', 'localhost');
define('DB_NAME', 'barber_saas');
define('DB_USER', 'root');
define('DB_PASS', '');

// إعدادات التطبيق - تعديل هنا
if ($is_localhost) {
    define('APP_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/project/BarberSystem');
} else {
    define('APP_URL', 'https://' . $_SERVER['HTTP_HOST']);
}
define('APP_NAME', 'Barber Management System');
define('APP_VERSION', '1.0.0');
define('APP_ENV', 'development'); // development, production

// مفتاح سري للتشفير عند الطبقة التطبيقية (غيّره في الإنتاج — 32+ حرف عشوائي)
define('APP_SECRET', 'CHANGE_THIS_TO_RANDOM_64_HEX_IN_PRODUCTION');

// إعدادات الصلاحيات
define('ROLE_ADMIN', 'admin');
define('ROLE_BARBER', 'barber');

// إعدادات الاشتراك
define('SUBSCRIPTION_PRICE', 999);
define('TRIAL_DAYS', 0);

// إعدادات الأمان الإضافية
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_TIMEOUT', 900);

// إعدادات الموقع
define('SITE_NAME', 'BarberFlow');
define('SITE_DESCRIPTION', 'BarberFlow — نظام متكامل لإدارة صالونات الحلاقة، الحجوزات، الفواتير، والعملاء.');
define('SITE_KEYWORDS', 'BarberFlow, نظام حلاقين, إدارة صالون, حجوزات, SaaS حلاقة');

// إعدادات الأداء والأخطاء
error_reporting(E_ALL);
if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
} else {
    ini_set('display_errors', '1');
    ini_set('log_errors', '1');
}
ini_set('error_log', BASE_PATH . '/logs/error.log');

require_once BASE_PATH . '/includes/Logger.php';

set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    app_log('php', $message, ['file' => $file, 'line' => $line, 'level' => 'ERROR']);
    return false;
});

// إعدادات تحميل الملفات
ini_set('upload_max_filesize', '10M');
ini_set('post_max_size', '10M');
ini_set('max_execution_time', 300);

// تعريف الثوابت الأساسية
define('BASE_URL', APP_URL);
define('ASSETS_URL', BASE_URL . '/assets');
define('UPLOAD_PATH', BASE_PATH . '/uploads');

// دوال مساعدة للـ SEO
function getPageMeta($page = 'home') {
    $meta = [
        'home' => [
            'title' => SITE_NAME . ' | نظام إدارة صالونات الحلاقة — احجز ونظم عملك',
            'description' => SITE_DESCRIPTION,
            'keywords' => SITE_KEYWORDS,
            'canonical' => BASE_URL
        ],
        'login' => [
            'title' => 'تسجيل الدخول - ' . SITE_NAME,
            'description' => 'تسجيل الدخول إلى نظام إدارة الحلاقين',
            'keywords' => 'تسجيل دخول, حلاق',
            'canonical' => BASE_URL . '/login.php'
        ],
        'register' => [
            'title' => 'طلب اشتراك - ' . SITE_NAME,
            'description' => 'طلب اشتراك في نظام إدارة الحلاقين',
            'keywords' => 'اشتراك, حلاق, نظام حجوزات',
            'canonical' => BASE_URL . '/register.php'
        ]
    ];
    
    return $meta[$page] ?? $meta['home'];
}

// دوال الأمان
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        return false;
    }
    return true;
}

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function validatePhone($phone) {
    // التحقق من رقم مصري (01xxxxxxxxx)
    return preg_match('/^01[0-9]{9}$/', $phone);
}

function generateInvoiceNumber() {
    return 'INV-' . date('Ymd') . '-' . strtoupper(uniqid());
}

// دوال السجلات
function logActivity($barbershop_id, $user_type, $user_id, $action, $details = null) {
    global $pdo;
    
    if (!isset($pdo)) return;
    
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    try {
        $sql = "INSERT INTO activity_logs (barbershop_id, user_type, user_id, action, details, ip_address, user_agent) 
                VALUES (:barbershop_id, :user_type, :user_id, :action, :details, :ip_address, :user_agent)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':barbershop_id' => $barbershop_id,
            ':user_type' => $user_type,
            ':user_id' => $user_id,
            ':action' => $action,
            ':details' => $details,
            ':ip_address' => $ip,
            ':user_agent' => $user_agent
        ]);
    } catch (Exception $e) {
        // لا تفعل شيئاً إذا فشل التسجيل
    }
}

// دوال الصلاحيات
function checkAuth() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
        header('Location: ' . BASE_URL . '/login.php');
        exit();
    }
    return true;
}

function checkPermission($required_role) {
    checkAuth();
    
    if ($_SESSION['user_type'] !== $required_role && $_SESSION['user_type'] !== ROLE_ADMIN) {
        header('HTTP/1.0 403 Forbidden');
        die('غير مصرح لك بالوصول إلى هذه الصفحة');
    }
    return true;
}

/**
 * رؤوس أمان + CSP (ملف عام: app يدعم سكربتات الصفحات الداخلية؛ public أشد للصفحة الرئيسية).
 */
function sendSecurityHeaders(string $profile = 'app'): void {
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header('X-XSS-Protection: 1; mode=block');

    if ($profile === 'public') {
        $csp = "default-src 'self'; base-uri 'self'; form-action 'self'; "
            . "img-src 'self' data: https:; "
            . "font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; "
            . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; "
            . "script-src 'self' https://cdnjs.cloudflare.com; "
            . "frame-src https://www.youtube.com; connect-src 'self'; "
            . "frame-ancestors 'self';";
        header('Content-Security-Policy: ' . $csp);
    } else {
        $csp = "default-src 'self'; base-uri 'self'; form-action 'self'; "
            . "img-src 'self' data: https:; font-src 'self' https://cdnjs.cloudflare.com; "
            . "style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com; "
            . "script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com; "
            . "frame-ancestors 'self'; connect-src 'self';";
        header('Content-Security-Policy: ' . $csp);
    }

    $is_localhost = isset($_SERVER['HTTP_HOST']) && in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1'], true);
    if (!$is_localhost && APP_ENV === 'production') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

if (!defined('CSP_PROFILE')) {
    define('CSP_PROFILE', 'app');
}
if (!headers_sent()) {
    sendSecurityHeaders(CSP_PROFILE);
}
?>