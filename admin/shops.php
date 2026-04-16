<?php
/**
 * ==================================================
 * @File: shops.php
 * @Path: C:\xampp\htdocs\project\BarberSystem\admin\shops.php
 * @Purpose: إدارة المحلات - عرض جميع المحلات المسجلة
 * ==================================================
 */

require_once '../config/config.php';
require_once '../includes/db_conn.php';
require_once '../includes/auth.php';

$auth->checkPermission('admin');

// جلب جميع المحلات (ما عدا المدير)
$sql = "SELECT * FROM barbershops WHERE id != 1 ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$shops = $stmt->fetchAll();

// إحصائيات
$active_shops = count(array_filter($shops, function($s) { return $s['subscription_status'] == 'active'; }));
$inactive_shops = count(array_filter($shops, function($s) { return $s['subscription_status'] == 'inactive'; }));
$pending_shops = count(array_filter($shops, function($s) { return $s['subscription_status'] == 'pending'; }));

// معالجة تعليق/تفعيل محل
if (isset($_GET['toggle_status']) && isset($_GET['id'])) {
    $shop_id = intval($_GET['id']);
    $sql = "SELECT subscription_status FROM barbershops WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $shop_id]);
    $shop = $stmt->fetch();
    
    $new_status = $shop['subscription_status'] == 'active' ? 'inactive' : 'active';
    $sql = "UPDATE barbershops SET subscription_status = :status WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':status' => $new_status, ':id' => $shop_id]);
    
    // تسجيل النشاط
    logActivity($shop_id, 'admin', $_SESSION['user_id'], 'toggle_shop_status', "تم تغيير حالة المحل إلى: $new_status");
    
    header("Location: shops.php?success=1");
    exit();
}

// معالجة حذف محل
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $shop_id = intval($_GET['id']);
    
    // حذف جميع بيانات المحل
    $pdo->beginTransaction();
    $pdo->exec("DELETE FROM customers WHERE barbershop_id = $shop_id");
    $pdo->exec("DELETE FROM invoices WHERE barbershop_id = $shop_id");
    $pdo->exec("DELETE FROM barbershop_settings WHERE barbershop_id = $shop_id");
    $pdo->exec("DELETE FROM barbershops WHERE id = $shop_id");
    $pdo->commit();
    
    // تسجيل النشاط
    logActivity($shop_id, 'admin', $_SESSION['user_id'], 'delete_shop', "تم حذف المحل رقم: $shop_id");
    
    header("Location: shops.php?success=2");
    exit();
}

// عرض رسائل النجاح
if (isset($_GET['success'])) {
    if ($_GET['success'] == 1) $success = "تم تغيير حالة المحل بنجاح";
    if ($_GET['success'] == 2) $success = "تم حذف المحل بنجاح";
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المحلات - لوحة المدير</title>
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
            display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px; margin-bottom: 30px;
        }
        .stat-card {
            background: white; padding: 20px; border-radius: 12px;
            text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .stat-number { font-size: 32px; font-weight: bold; color: #4F46E5; }
        .stat-label { color: #666; margin-top: 5px; }
        
        .card {
            background: white; border-radius: 12px; padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .card h3 { margin-bottom: 20px; border-right: 4px solid #4F46E5; padding-right: 12px; }
        
        table { width: 100%; border-collapse: collapse; }
        table th, table td { padding: 12px; text-align: right; border-bottom: 1px solid #e5e7eb; }
        table th { background: #f9fafb; font-weight: bold; }
        table tr:hover { background: #f9fafb; }
        
        .btn {
            padding: 6px 12px; border: none; border-radius: 6px; cursor: pointer;
            font-size: 12px; transition: all 0.3s ease; display: inline-flex;
            align-items: center; gap: 5px; text-decoration: none;
        }
        .btn-success { background: #10b981; color: white; }
        .btn-danger { background: #ef4444; color: white; }
        .btn-warning { background: #f59e0b; color: white; }
        .btn-sm { padding: 4px 8px; font-size: 11px; }
        
        .badge {
            display: inline-block; padding: 4px 10px; border-radius: 20px;
            font-size: 12px; font-weight: bold;
        }
        .badge-active { background: #d1fae5; color: #059669; }
        .badge-inactive { background: #fee2e2; color: #dc2626; }
        .badge-pending { background: #fed7aa; color: #c2410c; }
        
        .alert {
            padding: 12px; border-radius: 8px; margin-bottom: 20px;
            display: flex; align-items: center; gap: 10px;
        }
        .alert-success { background: #d1fae5; color: #059669; }
        
        @media (max-width: 768px) {
            .sidebar { width: 100%; height: auto; position: relative; }
            .main-content { margin-right: 0; }
            table { display: block; overflow-x: auto; }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2><i class="fas fa-cut"></i> نظام الحلاقين</h2>
        <nav>
            <ul>
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> الرئيسية</a></li>
                <li><a href="shops.php" class="active"><i class="fas fa-store"></i> المحلات</a></li>
                <li><a href="subscriptions.php"><i class="fas fa-users"></i> طلبات الاشتراك</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-line"></i> التقارير</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> تسجيل الخروج</a></li>
            </ul>
        </nav>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1><i class="fas fa-store"></i> إدارة المحلات</h1>
            <div class="user-info">
                <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
            </div>
        </div>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($shops); ?></div>
                <div class="stat-label">إجمالي المحلات</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #10b981;"><?php echo $active_shops; ?></div>
                <div class="stat-label">محلات نشطة</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #ef4444;"><?php echo $inactive_shops; ?></div>
                <div class="stat-label">محلات غير نشطة</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #f59e0b;"><?php echo $pending_shops; ?></div>
                <div class="stat-label">قيد الانتظار</div>
            </div>
        </div>
        
        <div class="card">
            <h3><i class="fas fa-list"></i> قائمة المحلات</h3>
            <div style="overflow-x: auto;">
                <?php if (count($shops) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>اسم المحل</th>
                            <th>المالك</th>
                            <th>رقم الهاتف</th>
                            <th>البريد الإلكتروني</th>
                            <th>تاريخ التسجيل</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($shops as $index => $shop): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td><strong><?php echo htmlspecialchars($shop['shop_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($shop['owner_name']); ?></td>
                            <td><?php echo htmlspecialchars($shop['phone']); ?></td>
                            <td><?php echo htmlspecialchars($shop['email'] ?? '-'); ?></td>
                            <td><?php echo date('Y-m-d', strtotime($shop['created_at'])); ?></td>
                            <td>
                                <?php
                                $status_class = '';
                                $status_text = '';
                                if ($shop['subscription_status'] == 'active') {
                                    $status_class = 'badge-active';
                                    $status_text = 'نشط';
                                } elseif ($shop['subscription_status'] == 'inactive') {
                                    $status_class = 'badge-inactive';
                                    $status_text = 'غير نشط';
                                } else {
                                    $status_class = 'badge-pending';
                                    $status_text = 'قيد الانتظار';
                                }
                                ?>
                                <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                            </td>
                            <td>
                                <a href="?toggle_status=1&id=<?php echo $shop['id']; ?>" class="btn btn-warning btn-sm" onclick="return confirm('هل أنت متأكد من تغيير حالة هذا المحل؟')">
                                    <i class="fas fa-power-off"></i> تغيير الحالة
                                </a>
                                <a href="?delete=1&id=<?php echo $shop['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('⚠️ تحذير: سيتم حذف جميع بيانات هذا المحل! هل أنت متأكد؟')">
                                    <i class="fas fa-trash"></i> حذف
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p style="text-align: center; padding: 40px; color: #666;">
                    <i class="fas fa-store"></i> لا توجد محلات مسجلة بعد
                </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>