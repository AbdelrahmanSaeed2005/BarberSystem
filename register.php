<?php
/**
 * ==================================================
 * @File: register.php
 * @Path: C:\xampp\htdocs\project\BarberSystem\register.php
 * @Purpose: صفحة طلب الاشتراك في النظام - يقوم المستخدم بإدخال بياناته لطلب اشتراك جديد
 * @Author: Barber System
 * @Date: 2026-03-22
 * @Version: 1.0
 * ==================================================
 */

require_once 'config/config.php';
require_once 'includes/db_conn.php';
require_once 'includes/rate_limit.php';

$error = '';
$success = '';
$csrf_token = generateCSRFToken();

// معالجة طلب التسجيل
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    rateLimitEnforce('register_post', 10, 60);
    // التحقق من CSRF Token
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $error = 'طلب غير صالح. الرجاء المحاولة مرة أخرى.';
    } else {
        // تنظيف البيانات
        $shop_name = sanitizeInput($_POST['shop_name']);
        $owner_name = sanitizeInput($_POST['owner_name']);
        $phone = sanitizeInput($_POST['phone']);
        $username = sanitizeInput($_POST['username']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $email = sanitizeInput($_POST['email'] ?? '');
        $address = sanitizeInput($_POST['address'] ?? '');
        
        // التحقق من صحة البيانات
        $errors = [];
        
        if (empty($shop_name)) {
            $errors[] = 'اسم المحل مطلوب';
        }
        
        if (empty($owner_name)) {
            $errors[] = 'اسم المالك مطلوب';
        }
        
        if (!validatePhone($phone)) {
            $errors[] = 'رقم الهاتف غير صحيح. يجب أن يبدأ بـ 01 ويتكون من 11 رقم';
        }
        
        if (strlen($username) < 4) {
            $errors[] = 'اسم المستخدم يجب أن يكون 4 أحرف على الأقل';
        }
        
        if (strlen($password) < 6) {
            $errors[] = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
        }
        
        if ($password !== $confirm_password) {
            $errors[] = 'كلمة المرور غير متطابقة';
        }
        
        // التحقق من عدم وجود بيانات مكررة
        if (empty($errors)) {
            // التحقق من اسم المستخدم
            $check_sql = "SELECT id FROM barbershops WHERE username = :username";
            $check_stmt = $pdo->prepare($check_sql);
            $check_stmt->execute([':username' => $username]);
            if ($check_stmt->rowCount() > 0) {
                $errors[] = 'اسم المستخدم موجود بالفعل';
            }
            
            // التحقق من رقم الهاتف
            $check_sql = "SELECT id FROM barbershops WHERE phone = :phone";
            $check_stmt = $pdo->prepare($check_sql);
            $check_stmt->execute([':phone' => $phone]);
            if ($check_stmt->rowCount() > 0) {
                $errors[] = 'رقم الهاتف موجود بالفعل';
            }
        }
        
        // إذا لم توجد أخطاء، نقوم بإدخال الطلب
        if (empty($errors)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $sql = "INSERT INTO subscription_requests (shop_name, owner_name, phone, username, password, email, address) 
                    VALUES (:shop_name, :owner_name, :phone, :username, :password, :email, :address)";
            
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute([
                ':shop_name' => $shop_name,
                ':owner_name' => $owner_name,
                ':phone' => $phone,
                ':username' => $username,
                ':password' => $hashed_password,
                ':email' => $email,
                ':address' => $address
            ]);
            
            if ($result) {
                $success = 'تم إرسال طلب الاشتراك بنجاح. سيتم التواصل معك قريباً لتفعيل حسابك.';
                
                // هنا يمكن إرسال إشعار للمدير عبر البريد الإلكتروني أو SMS
                // mail(ADMIN_EMAIL, "طلب اشتراك جديد", "طلب اشتراك من: $shop_name\nرقم الهاتف: $phone");
                
                // تفريغ النموذج
                $_POST = [];
            } else {
                $error = 'حدث خطأ أثناء إرسال الطلب. الرجاء المحاولة مرة أخرى.';
            }
        } else {
            $error = implode('<br>', $errors);
        }
    }
}

// SEO Meta Tags
$page_meta = getPageMeta('register');
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo htmlspecialchars($page_meta['description']); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($page_meta['keywords']); ?>">
    <link rel="canonical" href="<?php echo $page_meta['canonical']; ?>">
    <title><?php echo htmlspecialchars($page_meta['title']); ?></title>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Tajawal', system-ui, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 50px 0;
        }
        
        .register-container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        h1 {
            text-align: center;
            color: #4F46E5;
            margin-bottom: 10px;
        }
        
        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        
        input, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        
        input:focus, textarea:focus {
            outline: none;
            border-color: #4F46E5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }
        
        .btn-submit {
            width: 100%;
            padding: 14px;
            background: #4F46E5;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-submit:hover {
            background: #4338ca;
            transform: translateY(-2px);
        }
        
        .alert {
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #059669;
            border: 1px solid #a7f3d0;
        }
        
        .login-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .login-link a {
            color: #4F46E5;
            text-decoration: none;
        }
        
        .login-link a:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 768px) {
            .register-container {
                margin: 20px;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <h1>طلب اشتراك جديد</h1>
        <p class="subtitle">سجل الآن للاستفادة من نظام إدارة الحلاقين</p>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            
            <div class="form-group">
                <label>اسم المحل *</label>
                <input type="text" name="shop_name" required 
                       value="<?php echo htmlspecialchars($_POST['shop_name'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label>اسم المالك *</label>
                <input type="text" name="owner_name" required
                       value="<?php echo htmlspecialchars($_POST['owner_name'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label>رقم الهاتف (مصري) *</label>
                <input type="tel" name="phone" required pattern="01[0-9]{9}"
                       placeholder="01xxxxxxxxx"
                       value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                <small style="color: #666;">مثال: 01234567890</small>
            </div>
            
            <div class="form-group">
                <label>البريد الإلكتروني</label>
                <input type="email" name="email"
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label>اسم المستخدم *</label>
                <input type="text" name="username" required minlength="4"
                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label>كلمة المرور *</label>
                <input type="password" name="password" required minlength="6">
                <small style="color: #666;">كلمة المرور يجب أن تكون 6 أحرف على الأقل</small>
            </div>
            
            <div class="form-group">
                <label>تأكيد كلمة المرور *</label>
                <input type="password" name="confirm_password" required minlength="6">
            </div>
            
            <div class="form-group">
                <label>عنوان المحل</label>
                <textarea name="address" rows="3"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
            </div>
            
            <button type="submit" class="btn-submit">إرسال طلب الاشتراك</button>
        </form>
        
        <div class="login-link">
            لديك حساب بالفعل؟ <a href="login.php">تسجيل الدخول</a>
        </div>
    </div>
</body>
</html>