<?php
/**
 * ==================================================
 * @File: dashboard.php
 * @Path: C:\xampp\htdocs\project\BarberSystem\admin\dashboard.php
 * @Purpose: لوحة تحكم المدير - عرض المحلات والاشتراكات فقط
 * ==================================================
 */

require_once '../config/config.php';
require_once '../includes/db_conn.php';
require_once '../includes/auth.php';
require_once '../includes/dashboard_data.php';

// التحقق من صلاحيات المدير
$auth->checkPermission('admin');

$stats = getAdminDashboardCounts($pdo);

// الحصول على طلبات الاشتراك الجديدة (غير المعالجة)
$sql = "SELECT * FROM subscription_requests WHERE request_status = 'pending' ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$pending_requests = $stmt->fetchAll();

// الحصول على المحلات قيد الانتظار (pending)
$sql = "SELECT * FROM barbershops WHERE subscription_status = 'pending' AND id != 1 ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$pending_shops = $stmt->fetchAll();

// الحصول على المحلات النشطة
$sql = "SELECT * FROM barbershops WHERE subscription_status = 'active' AND id != 1 ORDER BY created_at DESC LIMIT 10";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$active_shops = $stmt->fetchAll();

// معالجة تفعيل الاشتراك من طلب جديد
if (isset($_POST['activate_request']) && isset($_POST['request_id'])) {
    $request_id = intval($_POST['request_id']);
    
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = "طلب غير صالح";
    } else {
        try {
            $pdo->beginTransaction();
            
            // جلب بيانات الطلب
            $sql = "SELECT * FROM subscription_requests WHERE id = :id AND request_status = 'pending'";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $request_id]);
            $request = $stmt->fetch();
            
            if ($request) {
                // إضافة المحل الجديد
                $sql = "INSERT INTO barbershops (shop_name, owner_name, phone, username, password, email, address, subscription_status, subscription_start, subscription_end) 
                        VALUES (:shop_name, :owner_name, :phone, :username, :password, :email, :address, 'active', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 MONTH))";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':shop_name' => $request['shop_name'],
                    ':owner_name' => $request['owner_name'],
                    ':phone' => $request['phone'],
                    ':username' => $request['username'],
                    ':password' => $request['password'],
                    ':email' => $request['email'],
                    ':address' => $request['address']
                ]);
                
                $barbershop_id = $pdo->lastInsertId();
                
                // إنشاء إعدادات للمحل الجديد
                $sql = "INSERT INTO barbershop_settings (barbershop_id) VALUES (:barbershop_id)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':barbershop_id' => $barbershop_id]);
                
                // تحديث حالة الطلب إلى approved
                $sql = "UPDATE subscription_requests SET request_status = 'approved', admin_notes = :notes WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':notes' => 'تم تفعيل الحساب بواسطة المدير في ' . date('Y-m-d H:i:s'),
                    ':id' => $request_id
                ]);
                
                // تسجيل النشاط
                logActivity($barbershop_id, 'admin', $_SESSION['user_id'], 'activate_shop', "تم تفعيل حساب محل: {$request['shop_name']}");
                
                $pdo->commit();
                invalidateAdminDashboardCountCache();
                $success = "تم تفعيل حساب {$request['shop_name']} بنجاح";
                
                // إعادة التوجيه لإخفاء الطلب المعالج
                header("Location: dashboard.php?success=1");
                exit();
            } else {
                $pdo->rollBack();
                $error = "الطلب غير موجود أو تم معالجته مسبقاً";
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "حدث خطأ: " . $e->getMessage();
        }
    }
}

// معالجة رفض طلب اشتراك
if (isset($_POST['reject_request']) && isset($_POST['request_id'])) {
    $request_id = intval($_POST['request_id']);
    
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = "طلب غير صالح";
    } else {
        $sql = "UPDATE subscription_requests SET request_status = 'rejected', admin_notes = :notes WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':notes' => $_POST['reject_reason'] ?? 'تم رفض الطلب في ' . date('Y-m-d H:i:s'),
            ':id' => $request_id
        ]);
        
        invalidateAdminDashboardCountCache();
        $success = "تم رفض الطلب بنجاح";
        header("Location: dashboard.php?success=2");
        exit();
    }
}

// معالجة تفعيل محل قيد الانتظار
if (isset($_POST['activate_shop']) && isset($_POST['shop_id'])) {
    $shop_id = intval($_POST['shop_id']);
    
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = "طلب غير صالح";
    } else {
        $sql = "UPDATE barbershops SET subscription_status = 'active', subscription_start = CURDATE(), subscription_end = DATE_ADD(CURDATE(), INTERVAL 1 MONTH) WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $shop_id]);
        
        invalidateAdminDashboardCountCache();
        $success = "تم تفعيل المحل بنجاح";
        header("Location: dashboard.php?success=3");
        exit();
    }
}

// عرض رسائل النجاح
if (isset($_GET['success'])) {
    if ($_GET['success'] == 1) $success = "تم تفعيل الحساب بنجاح";
    if ($_GET['success'] == 2) $success = "تم رفض الطلب بنجاح";
    if ($_GET['success'] == 3) $success = "تم تفعيل المحل بنجاح";
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم المدير - <?php echo SITE_NAME; ?></title>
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
        
        .stats-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px; margin-bottom: 30px;
        }
        .stat-card {
            background: white; padding: 20px; border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center;
        }
        .stat-number { font-size: 32px; font-weight: bold; color: #4F46E5; }
        .stat-label { color: #666; margin-top: 5px; }
        .stat-icon { font-size: 2rem; color: #e5e7eb; margin-bottom: 10px; }
        
        .card {
            background: white; border-radius: 12px; padding: 20px;
            margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .card h3 { 
            margin-bottom: 20px; 
            border-right: 4px solid #4F46E5; 
            padding-right: 12px;
        }
        
        .request-item, .shop-item {
            border: 1px solid #e5e7eb; border-radius: 12px; padding: 15px;
            margin-bottom: 15px; transition: all 0.3s ease;
        }
        .request-item:hover, .shop-item:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .request-header, .shop-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 10px; flex-wrap: wrap; gap: 10px;
        }
        .request-shop, .shop-name { font-size: 18px; font-weight: bold; color: #4F46E5; }
        .request-date { color: #666; font-size: 12px; }
        
        .btn {
            padding: 8px 16px; border: none; border-radius: 6px; cursor: pointer;
            font-size: 14px; transition: all 0.3s ease; display: inline-flex;
            align-items: center; gap: 5px; text-decoration: none;
        }
        .btn-success { background: #10b981; color: white; }
        .btn-danger { background: #ef4444; color: white; }
        .btn-warning { background: #f59e0b; color: white; }
        
        .badge {
            display: inline-block; padding: 4px 12px; border-radius: 20px;
            font-size: 12px; font-weight: bold;
        }
        .badge-active { background: #d1fae5; color: #059669; }
        .badge-pending { background: #fed7aa; color: #c2410c; }
        
        .modal {
            display: none; position: fixed; z-index: 1000; left: 0; top: 0;
            width: 100%; height: 100%; background: rgba(0,0,0,0.5);
        }
        .modal-content {
            background: white; margin: 10% auto; padding: 20px;
            border-radius: 12px; width: 90%; max-width: 500px;
        }
        
        .alert {
            padding: 12px; border-radius: 8px; margin-bottom: 20px;
            display: flex; align-items: center; gap: 10px;
        }
        .alert-success { background: #d1fae5; color: #059669; }
        .alert-error { background: #fee2e2; color: #dc2626; }
        
        @media (max-width: 768px) {
            .sidebar { width: 100%; height: auto; position: relative; }
            .main-content { margin-right: 0; }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2><i class="fas fa-cut"></i> نظام الحلاقين</h2>
        <nav>
            <ul>
                <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> الرئيسية</a></li>
                <li><a href="shops.php"><i class="fas fa-store"></i> المحلات</a></li>
                <li><a href="subscriptions.php"><i class="fas fa-users"></i> طلبات الاشتراك</a></li>
                <?php if ((int) ($_SESSION['user_id'] ?? 0) === 1): ?>
                <li><a href="two_factor_setup.php"><i class="fas fa-shield-alt"></i> التحقق بخطوتين</a></li>
                <?php endif; ?>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> تسجيل الخروج</a></li>
            </ul>
        </nav>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1><i class="fas fa-chart-line"></i> لوحة التحكم</h1>
            <div class="user-info">
                <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                <a href="../logout.php" class="btn btn-danger" style="padding: 5px 10px;">خروج</a>
            </div>
        </div>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- إحصائيات سريعة (بدون فلوس) -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-store"></i></div>
                <div class="stat-number"><?php echo number_format($stats['active_shops']); ?></div>
                <div class="stat-label">محلات نشطة</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-number"><?php echo number_format($stats['pending_shops']); ?></div>
                <div class="stat-label">محلات قيد الانتظار</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-envelope"></i></div>
                <div class="stat-number"><?php echo number_format($stats['new_requests']); ?></div>
                <div class="stat-label">طلبات اشتراك جديدة</div>
            </div>
        </div>
        
        <!-- طلبات اشتراك جديدة (غير معالجة) -->
        <?php if (count($pending_requests) > 0): ?>
        <div class="card">
            <h3><i class="fas fa-envelope"></i> طلبات اشتراك جديدة</h3>
            <?php foreach ($pending_requests as $request): ?>
            <div class="request-item">
                <div class="request-header">
                    <div>
                        <span class="request-shop"><i class="fas fa-store"></i> <?php echo htmlspecialchars($request['shop_name']); ?></span>
                        <span class="request-date"><i class="fas fa-clock"></i> <?php echo date('Y-m-d H:i', strtotime($request['created_at'])); ?></span>
                    </div>
                    <span class="badge badge-pending">قيد الانتظار</span>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; margin: 15px 0; padding: 10px; background: #f9fafb; border-radius: 8px;">
                    <div><strong>المالك:</strong> <?php echo htmlspecialchars($request['owner_name']); ?></div>
                    <div><strong>الهاتف:</strong> <?php echo htmlspecialchars($request['phone']); ?></div>
                    <div><strong>اسم المستخدم:</strong> <?php echo htmlspecialchars($request['username']); ?></div>
                    <div><strong>البريد:</strong> <?php echo htmlspecialchars($request['email'] ?? '-'); ?></div>
                </div>
                <div style="text-align: left;">
                    <button onclick="approveRequest(<?php echo $request['id']; ?>)" class="btn btn-success">
                        <i class="fas fa-check"></i> تفعيل الاشتراك
                    </button>
                    <button onclick="rejectRequest(<?php echo $request['id']; ?>)" class="btn btn-danger">
                        <i class="fas fa-times"></i> رفض الطلب
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <!-- محلات قيد الانتظار -->
        <?php if (count($pending_shops) > 0): ?>
        <div class="card">
            <h3><i class="fas fa-clock"></i> محلات قيد الانتظار</h3>
            <?php foreach ($pending_shops as $shop): ?>
            <div class="shop-item">
                <div class="shop-header">
                    <div>
                        <span class="shop-name"><i class="fas fa-store"></i> <?php echo htmlspecialchars($shop['shop_name']); ?></span>
                        <span class="request-date"><i class="fas fa-clock"></i> منذ <?php echo date('Y-m-d', strtotime($shop['created_at'])); ?></span>
                    </div>
                    <span class="badge badge-pending">قيد الانتظار</span>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; margin: 15px 0; padding: 10px; background: #f9fafb; border-radius: 8px;">
                    <div><strong>المالك:</strong> <?php echo htmlspecialchars($shop['owner_name']); ?></div>
                    <div><strong>الهاتف:</strong> <?php echo htmlspecialchars($shop['phone']); ?></div>
                    <div><strong>اسم المستخدم:</strong> <?php echo htmlspecialchars($shop['username']); ?></div>
                </div>
                <div style="text-align: left;">
                    <button onclick="activateShop(<?php echo $shop['id']; ?>)" class="btn btn-success">
                        <i class="fas fa-check"></i> تفعيل المحل
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <!-- المحلات النشطة -->
        <div class="card">
            <h3><i class="fas fa-check-circle"></i> المحلات النشطة</h3>
            <?php if (count($active_shops) > 0): ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th>اسم المحل</th>
                                <th>المالك</th>
                                <th>رقم الهاتف</th>
                                <th>تاريخ الاشتراك</th>
                                <th>ينتهي في</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($active_shops as $shop): ?>
                            <tr style="border-bottom: 1px solid #e5e7eb;">
                                <td style="padding: 10px;"><strong><?php echo htmlspecialchars($shop['shop_name']); ?></strong></td>
                                <td style="padding: 10px;"><?php echo htmlspecialchars($shop['owner_name']); ?></td>
                                <td style="padding: 10px;"><?php echo htmlspecialchars($shop['phone']); ?></td>
                                <td style="padding: 10px;"><?php echo $shop['subscription_start'] ? date('Y-m-d', strtotime($shop['subscription_start'])) : '-'; ?></td>
                                <td style="padding: 10px;"><?php echo $shop['subscription_end'] ? date('Y-m-d', strtotime($shop['subscription_end'])) : '-'; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; padding: 40px; color: #666;">لا توجد محلات نشطة</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Modal التفعيل -->
    <div id="approveModal" class="modal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; margin-bottom: 20px;">
                <h3><i class="fas fa-check-circle"></i> تأكيد التفعيل</h3>
                <span onclick="closeModal('approveModal')" style="cursor: pointer; font-size: 24px;">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="request_id" id="approve_request_id">
                <p>هل أنت متأكد من تفعيل هذا الاشتراك؟</p>
                <p style="margin-top: 20px; text-align: left;">
                    <button type="submit" name="activate_request" class="btn btn-success">تأكيد التفعيل</button>
                    <button type="button" onclick="closeModal('approveModal')" class="btn btn-danger">إلغاء</button>
                </p>
            </form>
        </div>
    </div>
    
    <!-- Modal الرفض -->
    <div id="rejectModal" class="modal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; margin-bottom: 20px;">
                <h3><i class="fas fa-times-circle"></i> رفض الطلب</h3>
                <span onclick="closeModal('rejectModal')" style="cursor: pointer; font-size: 24px;">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="request_id" id="reject_request_id">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label>سبب الرفض (اختياري)</label>
                    <textarea name="reject_reason" rows="3" style="width: 100%; padding: 10px; border: 1px solid #e5e7eb; border-radius: 6px;"></textarea>
                </div>
                <button type="submit" name="reject_request" class="btn btn-danger">تأكيد الرفض</button>
                <button type="button" onclick="closeModal('rejectModal')" class="btn btn-success">إلغاء</button>
            </form>
        </div>
    </div>
    
    <!-- Modal تفعيل محل -->
    <div id="activateShopModal" class="modal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; margin-bottom: 20px;">
                <h3><i class="fas fa-check-circle"></i> تأكيد تفعيل المحل</h3>
                <span onclick="closeModal('activateShopModal')" style="cursor: pointer; font-size: 24px;">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="shop_id" id="activate_shop_id">
                <p>هل أنت متأكد من تفعيل هذا المحل؟</p>
                <p style="margin-top: 20px; text-align: left;">
                    <button type="submit" name="activate_shop" class="btn btn-success">تأكيد التفعيل</button>
                    <button type="button" onclick="closeModal('activateShopModal')" class="btn btn-danger">إلغاء</button>
                </p>
            </form>
        </div>
    </div>
    
    <script>
        function approveRequest(id) {
            document.getElementById('approve_request_id').value = id;
            document.getElementById('approveModal').style.display = 'block';
        }
        
        function rejectRequest(id) {
            document.getElementById('reject_request_id').value = id;
            document.getElementById('rejectModal').style.display = 'block';
        }
        
        function activateShop(id) {
            document.getElementById('activate_shop_id').value = id;
            document.getElementById('activateShopModal').style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>