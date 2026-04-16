<?php
/**
 * ==================================================
 * @File: settings.php
 * @Path: C:\xampp\htdocs\project\BarberSystem\barber\settings.php
 * @Purpose: إعدادات المحل - تغيير البيانات والإعدادات
 * ==================================================
 */

require_once '../config/config.php';
require_once '../includes/db_conn.php';
require_once '../includes/auth.php';

$auth->checkPermission('barber');
$barbershop_id = $_SESSION['barbershop_id'];

// جلب بيانات المحل
$sql = "SELECT * FROM barbershops WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $barbershop_id]);
$shop = $stmt->fetch();

// جلب إعدادات المحل
$sql = "SELECT * FROM barbershop_settings WHERE barbershop_id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $barbershop_id]);
$settings = $stmt->fetch();

// معالجة تحديث بيانات المحل
if (isset($_POST['update_shop'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = "طلب غير صالح";
    } else {
        $shop_name = sanitizeInput($_POST['shop_name']);
        $owner_name = sanitizeInput($_POST['owner_name']);
        $phone = sanitizeInput($_POST['phone']);
        $email = sanitizeInput($_POST['email']);
        $address = sanitizeInput($_POST['address']);
        
        $sql = "UPDATE barbershops SET shop_name = :name, owner_name = :owner, 
                phone = :phone, email = :email, address = :address WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':name' => $shop_name,
            ':owner' => $owner_name,
            ':phone' => $phone,
            ':email' => $email,
            ':address' => $address,
            ':id' => $barbershop_id
        ]);
        
        $success = "تم تحديث بيانات المحل بنجاح";
        $_SESSION['user_name'] = $shop_name;
        header("Location: settings.php?success=1");
        exit();
    }
}

// معالجة تغيير كلمة المرور
if (isset($_POST['change_password'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = "طلب غير صالح";
    } else {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // التحقق من كلمة المرور الحالية
        if (password_verify($current_password, $shop['password'])) {
            if ($new_password == $confirm_password && strlen($new_password) >= 6) {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $sql = "UPDATE barbershops SET password = :pass WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':pass' => $hashed, ':id' => $barbershop_id]);
                $success = "تم تغيير كلمة المرور بنجاح";
                header("Location: settings.php?success=3");
                exit();
            } else {
                $error = "كلمة المرور الجديدة غير متطابقة أو أقل من 6 أحرف";
            }
        } else {
            $error = "كلمة المرور الحالية غير صحيحة";
        }
    }
}

// معالجة تحديث إعدادات المحل
if (isset($_POST['update_settings'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = "طلب غير صالح";
    } else {
        $working_hours_start = $_POST['working_hours_start'];
        $working_hours_end = $_POST['working_hours_end'];
        $break_time = intval($_POST['break_time']);
        $max_queue_per_day = intval($_POST['max_queue_per_day']);
        $theme_color = $_POST['theme_color'];
        
        $sql = "UPDATE barbershop_settings SET working_hours_start = :start, working_hours_end = :end,
                break_time = :break, max_queue_per_day = :max_queue, theme_color = :color 
                WHERE barbershop_id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':start' => $working_hours_start,
            ':end' => $working_hours_end,
            ':break' => $break_time,
            ':max_queue' => $max_queue_per_day,
            ':color' => $theme_color,
            ':id' => $barbershop_id
        ]);
        
        $success = "تم تحديث إعدادات المحل بنجاح";
        header("Location: settings.php?success=2");
        exit();
    }
}

if (isset($_GET['success'])) {
    if ($_GET['success'] == 1) $success = "تم تحديث بيانات المحل بنجاح";
    if ($_GET['success'] == 2) $success = "تم تحديث إعدادات المحل بنجاح";
    if ($_GET['success'] == 3) $success = "تم تغيير كلمة المرور بنجاح";
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الإعدادات - <?php echo SITE_NAME; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Tajawal', sans-serif; background: #f3f4f6; }
        
        .sidebar {
            position: fixed; right: 0; top: 0; width: 260px; height: 100%;
            background: #1f2937; color: white; padding: 20px;
            overflow-y: auto;
        }
        .sidebar h2 { text-align: center; margin-bottom: 30px; color: #4F46E5; }
        .sidebar nav ul { list-style: none; }
        .sidebar nav ul li { margin-bottom: 10px; }
        .sidebar nav ul li a {
            color: white; text-decoration: none; display: block;
            padding: 12px 15px; border-radius: 8px; transition: all 0.3s ease;
        }
        .sidebar nav ul li a i { margin-left: 10px; width: 20px; }
        .sidebar nav ul li a:hover, .sidebar nav ul li a.active { background: #4F46E5; }
        
        .main-content { margin-right: 260px; padding: 20px; }
        
        .header {
            background: white; padding: 15px 20px; border-radius: 12px;
            margin-bottom: 20px; display: flex; justify-content: space-between;
            align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .card {
            background: white; border-radius: 12px; padding: 20px;
            margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .card h3 { 
            margin-bottom: 20px; 
            border-right: 4px solid #4F46E5; 
            padding-right: 12px;
            color: #333;
        }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { 
            display: block; 
            margin-bottom: 8px; 
            font-weight: bold; 
            color: #333;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; 
            padding: 10px 12px; 
            border: 1px solid #e5e7eb; 
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: #4F46E5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }
        
        .btn {
            padding: 10px 20px; 
            border: none; 
            border-radius: 8px; 
            cursor: pointer;
            font-size: 14px; 
            font-weight: bold;
            transition: all 0.3s ease; 
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-primary { background: #4F46E5; color: white; }
        .btn-primary:hover { background: #4338ca; transform: translateY(-2px); }
        .btn-success { background: #10b981; color: white; }
        .btn-success:hover { background: #059669; transform: translateY(-2px); }
        
        .alert {
            padding: 12px 15px; 
            border-radius: 8px; 
            margin-bottom: 20px; 
            display: flex; 
            align-items: center; 
            gap: 10px;
        }
        .alert-success { background: #d1fae5; color: #059669; border: 1px solid #a7f3d0; }
        .alert-error { background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; }
        
        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .info-label { font-weight: bold; color: #666; }
        .info-value { color: #333; }
        
        .color-preview {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            border: 2px solid #e5e7eb;
            margin-top: 5px;
        }
        
        @media (max-width: 768px) {
            .sidebar { width: 100%; height: auto; position: relative; }
            .main-content { margin-right: 0; }
            .settings-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2><i class="fas fa-cut"></i> نظام الحلاقين</h2>
        <nav>
            <ul>
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> الرئيسية</a></li>
                <li><a href="customers.php"><i class="fas fa-users"></i> العملاء</a></li>
                <li><a href="appointments.php"><i class="fas fa-calendar"></i> الحجوزات</a></li>
                <li><a href="invoices.php"><i class="fas fa-file-invoice"></i> الفواتير</a></li>
                <li><a href="settings.php" class="active"><i class="fas fa-cog"></i> الإعدادات</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> تسجيل الخروج</a></li>
            </ul>
        </nav>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1><i class="fas fa-cog"></i> الإعدادات</h1>
            <div class="user-info">
                <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
            </div>
        </div>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <div class="settings-grid">
            <!-- معلومات المحل -->
            <div class="card">
                <h3><i class="fas fa-store"></i> معلومات المحل</h3>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="form-group">
                        <label>اسم المحل</label>
                        <input type="text" name="shop_name" value="<?php echo htmlspecialchars($shop['shop_name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>اسم المالك</label>
                        <input type="text" name="owner_name" value="<?php echo htmlspecialchars($shop['owner_name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>رقم الهاتف</label>
                        <input type="tel" name="phone" value="<?php echo htmlspecialchars($shop['phone']); ?>" required pattern="01[0-9]{9}">
                    </div>
                    
                    <div class="form-group">
                        <label>البريد الإلكتروني</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($shop['email'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>العنوان</label>
                        <textarea name="address" rows="3"><?php echo htmlspecialchars($shop['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <button type="submit" name="update_shop" class="btn btn-primary">
                        <i class="fas fa-save"></i> تحديث المعلومات
                    </button>
                </form>
            </div>
            
            <!-- تغيير كلمة المرور -->
            <div class="card">
                <h3><i class="fas fa-key"></i> تغيير كلمة المرور</h3>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="form-group">
                        <label>كلمة المرور الحالية</label>
                        <input type="password" name="current_password" required>
                    </div>
                    
                    <div class="form-group">
                        <label>كلمة المرور الجديدة</label>
                        <input type="password" name="new_password" required minlength="6">
                        <small style="color: #666;">كلمة المرور يجب أن تكون 6 أحرف على الأقل</small>
                    </div>
                    
                    <div class="form-group">
                        <label>تأكيد كلمة المرور الجديدة</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                    
                    <button type="submit" name="change_password" class="btn btn-success">
                        <i class="fas fa-sync-alt"></i> تغيير كلمة المرور
                    </button>
                </form>
            </div>
            
            <!-- إعدادات العمل -->
            <div class="card">
                <h3><i class="fas fa-clock"></i> إعدادات العمل</h3>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="form-group">
                        <label>ساعة البدء</label>
                        <input type="time" name="working_hours_start" value="<?php echo $settings['working_hours_start'] ?? '09:00'; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>ساعة الانتهاء</label>
                        <input type="time" name="working_hours_end" value="<?php echo $settings['working_hours_end'] ?? '21:00'; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>مدة الاستراحة (دقيقة)</label>
                        <input type="number" name="break_time" value="<?php echo $settings['break_time'] ?? 30; ?>" min="0" max="120">
                    </div>
                    
                    <div class="form-group">
                        <label>الحد الأقصى للعملاء يومياً</label>
                        <input type="number" name="max_queue_per_day" value="<?php echo $settings['max_queue_per_day'] ?? 50; ?>" min="1" max="500">
                    </div>
                    
                    <div class="form-group">
                        <label>لون الواجهة</label>
                        <input type="color" name="theme_color" value="<?php echo $settings['theme_color'] ?? '#4F46E5'; ?>">
                        <div class="color-preview" style="background: <?php echo $settings['theme_color'] ?? '#4F46E5'; ?>;"></div>
                    </div>
                    
                    <button type="submit" name="update_settings" class="btn btn-primary">
                        <i class="fas fa-save"></i> حفظ الإعدادات
                    </button>
                </form>
            </div>
            
            <!-- معلومات الاشتراك -->
            <div class="card">
                <h3><i class="fas fa-tag"></i> معلومات الاشتراك</h3>
                <div class="info-row">
                    <span class="info-label">حالة الاشتراك:</span>
                    <span class="info-value">
                        <?php if ($shop['subscription_status'] == 'active'): ?>
                            <span style="color: #10b981;"><i class="fas fa-check-circle"></i> نشط</span>
                        <?php else: ?>
                            <span style="color: #ef4444;"><i class="fas fa-times-circle"></i> غير نشط</span>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">تاريخ بدء الاشتراك:</span>
                    <span class="info-value"><?php echo $shop['subscription_start'] ? date('Y-m-d', strtotime($shop['subscription_start'])) : 'غير محدد'; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">تاريخ انتهاء الاشتراك:</span>
                    <span class="info-value"><?php echo $shop['subscription_end'] ? date('Y-m-d', strtotime($shop['subscription_end'])) : 'غير محدد'; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">تاريخ التسجيل:</span>
                    <span class="info-value"><?php echo date('Y-m-d', strtotime($shop['created_at'])); ?></span>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // تغيير لون المعاينة عند اختيار لون جديد
        document.querySelector('input[name="theme_color"]').addEventListener('change', function() {
            document.querySelector('.color-preview').style.background = this.value;
        });
    </script>
</body>
</html>