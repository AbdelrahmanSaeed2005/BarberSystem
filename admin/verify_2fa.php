<?php
/**
 * إكمال تسجيل دخول المدير بعد التحقق من رمز TOTP.
 */
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/db_conn.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/crypto_field.php';
require_once dirname(__DIR__) . '/includes/Totp.php';
require_once dirname(__DIR__) . '/includes/rate_limit.php';

$error = '';

if (empty($_SESSION['pre_2fa_admin']) || (int) ($_SESSION['pre_2fa_admin']['uid'] ?? 0) !== 1) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if (time() - (int) ($_SESSION['pre_2fa_admin']['issued'] ?? 0) > 600) {
    unset($_SESSION['pre_2fa_admin']);
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    rateLimitEnforce('admin_2fa_post', 10, 60);
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $error = 'طلب غير صالح';
    } else {
        $code = trim((string) ($_POST['otp'] ?? ''));
        $result = $auth->completeAdmin2FA($code);
        if ($result['success']) {
            header('Location: ' . BASE_URL . '/admin/dashboard.php');
            exit;
        }
        $error = $result['message'] ?? 'رمز غير صحيح';
    }
}

$csrf = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التحقق الثنائي — <?php echo htmlspecialchars(SITE_NAME); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: Tajawal, system-ui, sans-serif; background: linear-gradient(135deg,#667eea,#764ba2); min-height: 100vh; display:flex; align-items:center; justify-content:center; margin:0; }
        .box { background:#fff; padding:2rem; border-radius:16px; max-width:400px; width:100%; box-shadow:0 20px 50px rgba(0,0,0,.2); }
        input { width:100%; padding:12px; font-size:1.2rem; letter-spacing:0.3em; text-align:center; border:2px solid #e5e7eb; border-radius:10px; margin:1rem 0; }
        button { width:100%; padding:12px; background:#4F46E5; color:#fff; border:none; border-radius:10px; font-size:1rem; cursor:pointer; }
        .err { background:#fee2e2; color:#b91c1c; padding:10px; border-radius:8px; margin-bottom:1rem; }
    </style>
</head>
<body>
    <div class="box">
        <h2 style="text-align:center;"><i class="fas fa-shield-alt"></i> التحقق بخطوتين</h2>
        <p style="text-align:center;color:#666;">أدخل الرمز من تطبيق المصادقة</p>
        <?php if ($error): ?><div class="err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf); ?>">
            <input type="text" name="otp" pattern="[0-9]{6}" maxlength="6" inputmode="numeric" autocomplete="one-time-code" required placeholder="••••••">
            <button type="submit">تأكيد</button>
        </form>
    </div>
</body>
</html>
