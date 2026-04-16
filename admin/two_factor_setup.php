<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/db_conn.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/crypto_field.php';
require_once dirname(__DIR__) . '/includes/Totp.php';

$auth->checkPermission('admin');

if ((int) $_SESSION['user_id'] !== 1) {
    die('إعداد 2FA متاح لحساب المدير الرئيسي فقط.');
}

$message = '';
$error = '';

try {
    $pdo->exec("ALTER TABLE barbershops ADD COLUMN admin_totp_secret TEXT NULL");
} catch (PDOException $e) {
    // exists
}
try {
    $pdo->exec("ALTER TABLE barbershops ADD COLUMN admin_totp_enabled TINYINT(1) NOT NULL DEFAULT 0");
} catch (PDOException $e) {
}

$stmt = $pdo->prepare("SELECT admin_totp_secret, admin_totp_enabled FROM barbershops WHERE id = 1");
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enable_2fa'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'طلب غير صالح';
    } else {
        $code = preg_replace('/\s+/', '', (string) ($_POST['verify_code'] ?? ''));
        $plain = $_SESSION['new_totp_plain'] ?? '';
        if ($plain === '' || !Totp::verify($plain, $code)) {
            $error = 'الرمز غير صحيح';
        } else {
            $enc = encryptField($plain);
            $u = $pdo->prepare("UPDATE barbershops SET admin_totp_secret = :s, admin_totp_enabled = 1 WHERE id = 1");
            $u->execute([':s' => $enc]);
            unset($_SESSION['new_totp_plain']);
            $message = 'تم تفعيل التحقق بخطوتين.';
            $row['admin_totp_enabled'] = 1;
            $row['admin_totp_secret'] = $enc;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['disable_2fa'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'طلب غير صالح';
    } else {
        $u = $pdo->prepare("UPDATE barbershops SET admin_totp_secret = NULL, admin_totp_enabled = 0 WHERE id = 1");
        $u->execute();
        $message = 'تم إيقاف التحقق بخطوتين.';
        $row['admin_totp_enabled'] = 0;
        $row['admin_totp_secret'] = null;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_secret'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'طلب غير صالح';
    } else {
        $_SESSION['new_totp_plain'] = Totp::generateSecret(20);
        $message = 'تم إنشاء مفتاح جديد. امسح رمز QR ثم أدخل الرمز للتفعيل.';
    }
}

$newPlain = $_SESSION['new_totp_plain'] ?? null;
$issuer = rawurlencode('BarberFlow');
$account = rawurlencode('admin');
$otpauth = $newPlain ? 'otpauth://totp/' . $issuer . ':' . $account . '?secret=' . $newPlain . '&issuer=' . $issuer : '';
$qrUrl = $newPlain ? 'https://chart.googleapis.com/chart?chs=200x200&chld=M|0&cht=qr&chl=' . rawurlencode($otpauth) : '';

$csrf = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التحقق بخطوتين — إعداد</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: Tajawal, sans-serif; background:#f3f4f6; margin:0; padding:2rem; }
        .card { max-width:520px; margin:0 auto; background:#fff; padding:1.5rem; border-radius:12px; box-shadow:0 4px 20px rgba(0,0,0,.08); }
        .ok { background:#d1fae5; color:#065f46; padding:10px; border-radius:8px; margin:10px 0; }
        .err { background:#fee2e2; color:#991b1b; padding:10px; border-radius:8px; margin:10px 0; }
        input[type=text] { width:100%; padding:10px; border-radius:8px; border:1px solid #d1d5db; }
        button, .btn { padding:10px 16px; border-radius:8px; border:none; cursor:pointer; margin:4px 0; display:inline-block; text-decoration:none; }
        .btn-primary { background:#4F46E5; color:#fff; }
        .btn-danger { background:#dc2626; color:#fff; }
    </style>
</head>
<body>
    <div class="card">
        <h2><i class="fas fa-key"></i> إعداد المصادقة الثنائية (المدير)</h2>
        <?php if ($message): ?><div class="ok"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <p>الحالة: <?php echo !empty($row['admin_totp_enabled']) ? 'مفعّل' : 'غير مفعّل'; ?></p>

        <?php if ($newPlain): ?>
            <p>المفتاح (احفظه في مكان آمن):</p>
            <code style="display:block;word-break:break-all;background:#f3f4f6;padding:8px;"><?php echo htmlspecialchars($newPlain); ?></code>
            <?php if ($qrUrl): ?>
                <p style="text-align:center;"><img src="<?php echo htmlspecialchars($qrUrl); ?>" width="200" height="200" alt="QR"></p>
            <?php endif; ?>
            <form method="post" style="margin-top:1rem;">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf); ?>">
                <label>أدخل الرمز من التطبيق للتفعيل</label>
                <input type="text" name="verify_code" pattern="[0-9]{6}" required maxlength="6">
                <button type="submit" name="enable_2fa" class="btn-primary">تفعيل</button>
            </form>
        <?php else: ?>
            <form method="post" style="margin-top:1rem;">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf); ?>">
                <button type="submit" name="generate_secret" class="btn-primary">إنشاء مفتاح جديد + QR</button>
            </form>
            <?php if (!empty($row['admin_totp_enabled'])): ?>
                <form method="post" onsubmit="return confirm('إيقاف 2FA؟');" style="margin-top:1rem;">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf); ?>">
                    <button type="submit" name="disable_2fa" class="btn-danger">إيقاف التحقق بخطوتين</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
        <p style="margin-top:1.5rem;"><a href="dashboard.php">← العودة للوحة التحكم</a></p>
    </div>
</body>
</html>
