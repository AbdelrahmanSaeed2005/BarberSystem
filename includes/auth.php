<?php
/**
 * ==================================================
 * @File: auth.php
 * @Path: C:\xampp\htdocs\project\BarberSystem\includes\auth.php
 * @Purpose: ملف التحقق من الصلاحيات والمصادقة
 * ==================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/db_conn.php';

class Auth {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        
        // بدء الجلسة إذا لم تكن بدأت
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (isset($_SESSION['last_regeneration'])) {
            if (time() - $_SESSION['last_regeneration'] > 300) {
                session_regenerate_id(true);
                $_SESSION['last_regeneration'] = time();
            }
        } else {
            $_SESSION['last_regeneration'] = time();
        }
    }
    
    /**
     * تسجيل الدخول
     */
    public function login($username, $password, $userType = 'barber') {
        if ($userType === 'admin') {
            return $this->adminLogin($username, $password);
        } else {
            return $this->barberLogin($username, $password);
        }
    }
    
    private function barberLogin($username, $password) {
        // التحقق من محاولات تسجيل الدخول الفاشلة
        if ($this->isLoginBlocked($username)) {
            return ['success' => false, 'message' => 'تم حظر حسابك مؤقتاً. الرجاء المحاولة بعد 15 دقيقة.'];
        }
        
        $sql = "SELECT * FROM barbershops WHERE username = :username AND subscription_status = 'active'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // تنظيف محاولات الفشل
            $this->clearLoginAttempts($username);

            session_regenerate_id(true);

            // إعداد الجلسة
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_type'] = 'barber';
            $_SESSION['user_name'] = $user['shop_name'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['barbershop_id'] = $user['id'];
            $_SESSION['login_time'] = time();
            $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
            $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
            
            // تسجيل النشاط
            logActivity($user['id'], 'barber', $user['id'], 'login', 'تسجيل دخول ناجح');
            
            return ['success' => true, 'user' => $user];
        } else {
            $this->logFailedAttempt($username);
            return ['success' => false, 'message' => 'اسم المستخدم أو كلمة المرور غير صحيحة'];
        }
    }
    
    private function adminLogin($username, $password) {
        if ($this->isLoginBlocked($username)) {
            return ['success' => false, 'message' => 'تم حظر المحاولة مؤقتاً. حاول لاحقاً.'];
        }

        $sql = "SELECT * FROM barbershops WHERE username = :username AND id = 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $this->clearLoginAttempts($username);

            $totpOn = false;
            try {
                $st = $this->pdo->query("SELECT admin_totp_enabled, admin_totp_secret FROM barbershops WHERE id = 1 LIMIT 1");
                $t = $st ? $st->fetch(PDO::FETCH_ASSOC) : null;
                if ($t && !empty($t['admin_totp_secret']) && !empty($t['admin_totp_enabled'])) {
                    $totpOn = (int) $t['admin_totp_enabled'] === 1;
                }
            } catch (Exception $e) {
                $totpOn = false;
            }

            if ($totpOn) {
                session_regenerate_id(true);
                $_SESSION['pre_2fa_admin'] = ['uid' => 1, 'issued' => time()];
                return ['success' => true, 'require_2fa' => true];
            }

            session_regenerate_id(true);
            $this->fillAdminSession($user);
            logActivity(0, 'admin', 1, 'login', 'تسجيل دخول مدير');
            return ['success' => true, 'user' => $user];
        }

        $this->logFailedAttempt($username);
        if (function_exists('app_log')) {
            app_log('security', 'Failed admin login', ['username' => $username, 'ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
        }
        return ['success' => false, 'message' => 'بيانات الدخول غير صحيحة'];
    }

    private function fillAdminSession(array $user): void {
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_type'] = 'admin';
        $_SESSION['user_name'] = 'Admin';
        $_SESSION['username'] = $user['username'] ?? 'admin';
        $_SESSION['login_time'] = time();
        $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? '';
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
    }

    public function completeAdmin2FA(string $code): array {
        if (empty($_SESSION['pre_2fa_admin']) || (int) ($_SESSION['pre_2fa_admin']['uid'] ?? 0) !== 1) {
            return ['success' => false, 'message' => 'انتهت الجلسة'];
        }

        require_once dirname(__DIR__) . '/includes/crypto_field.php';
        require_once dirname(__DIR__) . '/includes/Totp.php';

        $stmt = $this->pdo->prepare("SELECT admin_totp_secret FROM barbershops WHERE id = 1");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || empty($row['admin_totp_secret'])) {
            return ['success' => false, 'message' => 'لم يُضبط التحقق بخطوتين'];
        }

        $secret = decryptField($row['admin_totp_secret']);
        if ($secret === '' || !Totp::verify($secret, $code)) {
            if (function_exists('app_log')) {
                app_log('security', 'Invalid admin 2FA', ['ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
            }
            return ['success' => false, 'message' => 'رمز غير صحيح'];
        }

        unset($_SESSION['pre_2fa_admin']);
        session_regenerate_id(true);

        $stmt = $this->pdo->prepare("SELECT * FROM barbershops WHERE id = 1");
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            return ['success' => false, 'message' => 'خطأ في الحساب'];
        }

        $this->fillAdminSession($user);
        logActivity(0, 'admin', 1, 'login', 'تسجيل دخول مدير مع 2FA');
        return ['success' => true];
    }
    
    /**
     * التحقق من صلاحية الجلسة
     */
    public function checkSession() {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
            return false;
        }
        
        // التحقق من انتهاء الجلسة (ساعتين)
        if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > 7200)) {
            $this->logout();
            return false;
        }
        
        // في localhost نمرر التحقق من IP
        $is_localhost = ($_SERVER['HTTP_HOST'] == 'localhost' || $_SERVER['HTTP_HOST'] == '127.0.0.1');
        
        if (!$is_localhost) {
            // التحقق من تطابق IP و User Agent فقط في الإنتاج
            if (isset($_SESSION['ip_address']) && isset($_SESSION['user_agent'])) {
                if ($_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR'] || 
                    $_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
                    $this->logout();
                    return false;
                }
            }
        }
        
        return true;
    }
    
    /**
     * تسجيل الخروج
     */
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            logActivity($_SESSION['barbershop_id'] ?? 0, $_SESSION['user_type'], $_SESSION['user_id'], 'logout', 'تسجيل خروج');
        }
        
        session_unset();
        session_destroy();
        
        // حذف كوكي الجلسة
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
    }
    
    /**
     * التحقق من الصلاحيات
     */
    public function checkPermission($requiredRole) {
        if (!$this->checkSession()) {
            header('Location: ' . BASE_URL . '/login.php');
            exit();
        }
        
        if ($_SESSION['user_type'] !== $requiredRole && $_SESSION['user_type'] !== 'admin') {
            die('غير مصرح لك بالوصول إلى هذه الصفحة');
        }
        
        return true;
    }
    
    private function isLoginBlocked($username) {
        // التحقق من وجود الجدول
        try {
            $sql = "SELECT COUNT(*) as attempts FROM login_attempts 
                    WHERE username = :username AND attempt_time > DATE_SUB(NOW(), INTERVAL 15 MINUTE)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':username' => $username]);
            $result = $stmt->fetch();
            
            return $result['attempts'] >= MAX_LOGIN_ATTEMPTS;
        } catch (Exception $e) {
            return false;
        }
    }
    
    private function logFailedAttempt($username) {
        try {
            $sql = "INSERT INTO login_attempts (username, ip_address, attempt_time) 
                    VALUES (:username, :ip, NOW())";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':username' => $username,
                ':ip' => $_SERVER['REMOTE_ADDR']
            ]);
        } catch (Exception $e) {
            // تجاهل الخطأ
        }
    }
    
    private function clearLoginAttempts($username) {
        try {
            $sql = "DELETE FROM login_attempts WHERE username = :username";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':username' => $username]);
        } catch (Exception $e) {
            // تجاهل الخطأ
        }
    }
}

// إنشاء جدول محاولات الدخول إذا لم يكن موجوداً
try {
    $sql = "CREATE TABLE IF NOT EXISTS login_attempts (
        id INT PRIMARY KEY AUTO_INCREMENT,
        username VARCHAR(50) NOT NULL,
        ip_address VARCHAR(45) NOT NULL,
        attempt_time DATETIME NOT NULL,
        INDEX idx_username (username),
        INDEX idx_time (attempt_time)
    )";
    $pdo->exec($sql);
} catch (Exception $e) {
    // تجاهل الخطأ إذا كان الجدول موجوداً
}

// إنشاء كائن المصادقة
$auth = new Auth($pdo);
?>