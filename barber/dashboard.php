<?php
/**
 * ==================================================
 * @File: dashboard.php
 * @Path: C:\xampp\htdocs\project\BarberSystem\barber\dashboard.php
 * @Purpose: لوحة تحكم صاحب المحل - إدارة العملاء والحجوزات والفواتير
 * @Author: Barber System
 * @Date: 2026-03-22
 * @Version: 1.0
 * ==================================================
 */

require_once '../config/config.php';
require_once '../includes/db_conn.php';
require_once '../includes/auth.php';
require_once '../includes/dashboard_data.php';

// التحقق من صلاحيات صاحب المحل
$auth->checkPermission('barber');

$barbershop_id = $_SESSION['barbershop_id'];

$today = date('Y-m-d');
$bundle = getBarberDashboardBundle($pdo, $barbershop_id, $today);
$stats = $bundle['stats'];
$today_customers = $bundle['today_customers'];
$recent_invoices = $bundle['recent_invoices'];

// معالجة إنهاء خدمة عميل
if (isset($_POST['complete_service']) && isset($_POST['customer_id'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = "طلب غير صالح";
    } else {
        $customer_id = intval($_POST['customer_id']);
        $amount = floatval($_POST['amount']);
        
        try {
            $pdo->beginTransaction();
            
            // تحديث حالة العميل
            $sql = "UPDATE customers SET status = 'completed' WHERE id = :id AND barbershop_id = :barbershop_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $customer_id, ':barbershop_id' => $barbershop_id]);
            
            // إنشاء فاتورة
            $invoice_number = generateInvoiceNumber();
            $sql = "INSERT INTO invoices (barbershop_id, customer_id, invoice_number, amount, service_details) 
                    VALUES (:barbershop_id, :customer_id, :invoice_number, :amount, :service_details)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':barbershop_id' => $barbershop_id,
                ':customer_id' => $customer_id,
                ':invoice_number' => $invoice_number,
                ':amount' => $amount,
                ':service_details' => $_POST['service_details'] ?? 'خدمة حلاقة'
            ]);
            
            // تحديث إجمالي العميل
            $sql = "UPDATE customers SET total_amount = total_amount + :amount WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':amount' => $amount, ':id' => $customer_id]);
            
            // تسجيل النشاط
            logActivity($barbershop_id, 'barber', $_SESSION['user_id'], 'complete_service', "تم إنهاء خدمة العميل رقم {$customer_id} بقيمة {$amount} جنيه");

            $pdo->commit();
            invalidateBarberDashboardCache($barbershop_id, $today);
            $success = "تم إنهاء الخدمة وإنشاء الفاتورة بنجاح";

            header("Location: dashboard.php?success=1");
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "حدث خطأ: " . $e->getMessage();
        }
    }
}

// معالجة تخطي عميل
if (isset($_POST['skip_customer']) && isset($_POST['customer_id'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = "طلب غير صالح";
    } else {
        $customer_id = intval($_POST['customer_id']);
        
        $sql = "UPDATE customers SET status = 'skipped' WHERE id = :id AND barbershop_id = :barbershop_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $customer_id, ':barbershop_id' => $barbershop_id]);
        
        // تسجيل النشاط
        logActivity($barbershop_id, 'barber', $_SESSION['user_id'], 'skip_customer', "تم تخطي العميل رقم {$customer_id}");

        invalidateBarberDashboardCache($barbershop_id, $today);
        $success = "تم تخطي العميل بنجاح";
        header("Location: dashboard.php?success=2");
        exit();
    }
}

// معالجة إضافة عميل جديد
if (isset($_POST['add_customer'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = "طلب غير صالح";
    } else {
        $customer_name = sanitizeInput($_POST['customer_name']);
        $customer_phone = sanitizeInput($_POST['customer_phone']);
        $appointment_date = $_POST['appointment_date'];
        $appointment_time = $_POST['appointment_time'];
        
        // الحصول على أكبر رقم دور لليوم
        $sql = "SELECT MAX(queue_number) as max_queue FROM customers 
                WHERE barbershop_id = :barbershop_id AND appointment_date = :date";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':barbershop_id' => $barbershop_id, ':date' => $appointment_date]);
        $result = $stmt->fetch();
        $next_queue = ($result['max_queue'] ?? 0) + 1;
        
        $sql = "INSERT INTO customers (barbershop_id, customer_name, customer_phone, queue_number, appointment_date, appointment_time, status) 
                VALUES (:barbershop_id, :customer_name, :customer_phone, :queue_number, :appointment_date, :appointment_time, 'waiting')";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':barbershop_id' => $barbershop_id,
            ':customer_name' => $customer_name,
            ':customer_phone' => $customer_phone,
            ':queue_number' => $next_queue,
            ':appointment_date' => $appointment_date,
            ':appointment_time' => $appointment_time
        ]);
        
        // تسجيل النشاط
        logActivity($barbershop_id, 'barber', $_SESSION['user_id'], 'add_customer', "تم إضافة عميل جديد: {$customer_name} - دور رقم {$next_queue}");

        invalidateBarberDashboardCache($barbershop_id, $appointment_date);
        $success = "تم إضافة العميل بنجاح - الدور رقم {$next_queue}";
        header("Location: dashboard.php?success=3");
        exit();
    }
}

// عرض رسائل النجاح
if (isset($_GET['success'])) {
    if ($_GET['success'] == 1) {
        $success = "تم إنهاء الخدمة وإنشاء الفاتورة بنجاح";
    } elseif ($_GET['success'] == 2) {
        $success = "تم تخطي العميل بنجاح";
    } elseif ($_GET['success'] == 3) {
        $success = "تم إضافة العميل بنجاح";
    }
}

// الحصول على معلومات المحل
$sql = "SELECT * FROM barbershops WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $barbershop_id]);
$shop = $stmt->fetch();

// الحصول على إعدادات المحل
$sql = "SELECT * FROM barbershop_settings WHERE barbershop_id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $barbershop_id]);
$settings = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl" class="">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - <?php echo htmlspecialchars($shop['shop_name']); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Tajawal', system-ui, sans-serif;
            background: #f3f4f6;
        }
        
        .sidebar {
            position: fixed;
            right: 0;
            top: 0;
            width: 260px;
            height: 100%;
            background: #1f2937;
            color: white;
            padding: 20px;
            overflow-y: auto;
        }
        
        .sidebar h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #4F46E5;
        }
        
        .sidebar nav ul {
            list-style: none;
        }
        
        .sidebar nav ul li {
            margin-bottom: 10px;
        }
        
        .sidebar nav ul li a {
            color: white;
            text-decoration: none;
            display: block;
            padding: 12px 15px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .sidebar nav ul li a i {
            margin-left: 10px;
        }
        
        .sidebar nav ul li a:hover,
        .sidebar nav ul li a.active {
            background: #4F46E5;
        }
        
        .main-content {
            margin-right: 260px;
            padding: 20px;
        }
        
        .header {
            background: white;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .shop-info h1 {
            font-size: 1.3rem;
            color: #333;
        }
        
        .shop-info p {
            color: #666;
            font-size: 0.9rem;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .logout-btn {
            background: #ef4444;
            color: white;
            padding: 8px 15px;
            border-radius: 8px;
            text-decoration: none;
        }

        #themeToggle {
            background: #374151;
            color: #fff;
            border: none;
            padding: 8px 14px;
            border-radius: 8px;
            cursor: pointer;
        }

        html.dark body { background: #0f172a !important; color: #e2e8f0; }
        html.dark .sidebar { background: #020617; }
        html.dark .stat-card, html.dark .card, html.dark .header { background: #1e293b !important; color: #e2e8f0; }
        html.dark .queue-item { background: #334155 !important; }
        html.dark .shop-info h1, html.dark .customer-name { color: #f8fafc; }
        html.dark .shop-info p, html.dark .customer-phone { color: #94a3b8; }

        #global-loader {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }
        #global-loader.active { display: flex; }
        #global-loader .spinner {
            width: 48px;
            height: 48px;
            border: 4px solid #4F46E5;
            border-top-color: transparent;
            border-radius: 50%;
            animation: bfspin 0.8s linear infinite;
        }
        @keyframes bfspin { to { transform: rotate(360deg); } }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #4F46E5;
        }
        
        .card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .card h3 {
            margin-bottom: 20px;
            color: #333;
            border-right: 4px solid #4F46E5;
            padding-right: 12px;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .queue-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .queue-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: #f9fafb;
            border-radius: 10px;
            border-right: 4px solid #4F46E5;
        }
        
        .queue-number {
            font-size: 24px;
            font-weight: bold;
            color: #4F46E5;
            background: white;
            padding: 5px 15px;
            border-radius: 8px;
        }
        
        .customer-info {
            flex: 1;
            margin-right: 15px;
        }
        
        .customer-name {
            font-weight: bold;
            font-size: 16px;
        }
        
        .customer-phone {
            color: #666;
            font-size: 12px;
        }
        
        .customer-time {
            font-size: 12px;
            color: #10b981;
        }
        
        .queue-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-primary {
            background: #4F46E5;
            color: white;
        }
        
        .btn-success {
            background: #10b981;
            color: white;
        }
        
        .btn-warning {
            background: #f59e0b;
            color: white;
        }
        
        .btn-danger {
            background: #ef4444;
            color: white;
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 20px;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .close {
            cursor: pointer;
            font-size: 24px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
        }
        
        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #059669;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #dc2626;
        }
        
        .current-customer {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table th,
        table td {
            padding: 12px;
            text-align: right;
            border-bottom: 1px solid #e5e7eb;
        }
        
        table th {
            background: #f9fafb;
            font-weight: bold;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .main-content {
                margin-right: 0;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .queue-item {
                flex-direction: column;
                text-align: center;
            }
            .queue-actions {
                margin-top: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2><i class="fas fa-cut"></i> <?php echo htmlspecialchars($shop['shop_name']); ?></h2>
        <nav>
            <ul>
                <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> الرئيسية</a></li>
                <li><a href="customers.php"><i class="fas fa-users"></i> العملاء</a></li>
                <li><a href="appointments.php"><i class="fas fa-calendar"></i> الحجوزات</a></li>
                <li><a href="invoices.php"><i class="fas fa-file-invoice"></i> الفواتير</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> الإعدادات</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> تسجيل الخروج</a></li>
            </ul>
        </nav>
    </div>
    
    <div class="main-content">
        <div class="header">
            <div class="shop-info">
                <h1><i class="fas fa-chart-line"></i> لوحة التحكم</h1>
                <p>مرحباً بك في نظام إدارة صالونك</p>
            </div>
            <div class="user-info">
                <button type="button" id="themeToggle" title="وضع داكن/فاتح"><i class="fas fa-moon"></i></button>
                <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> خروج</a>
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
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3>عملاء اليوم</h3>
                <div class="stat-number"><?php echo $stats['today_customers']; ?></div>
            </div>
            <div class="stat-card">
                <h3>في الانتظار</h3>
                <div class="stat-number"><?php echo $stats['waiting_customers']; ?></div>
            </div>
            <div class="stat-card">
                <h3>إيرادات اليوم</h3>
                <div class="stat-number"><?php echo number_format($stats['today_revenue']); ?> ج.م</div>
            </div>
            <div class="stat-card">
                <h3>إيرادات الشهر</h3>
                <div class="stat-number"><?php echo number_format($stats['monthly_revenue']); ?> ج.م</div>
            </div>
        </div>
        
        <?php
        // الحصول على العميل الحالي (أول عميل في قائمة الانتظار)
        $sql = "SELECT * FROM customers 
                WHERE barbershop_id = :barbershop_id AND status = 'waiting' AND appointment_date = :today 
                ORDER BY queue_number ASC LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':barbershop_id' => $barbershop_id, ':today' => $today]);
        $current_customer = $stmt->fetch();
        ?>
        
        <?php if ($current_customer): ?>
        <div class="current-customer">
            <h3><i class="fas fa-user-clock"></i> العميل الحالي</h3>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 15px; flex-wrap: wrap; gap: 15px;">
                <div>
                    <div style="font-size: 2rem; font-weight: bold;">رقم <?php echo $current_customer['queue_number']; ?></div>
                    <div style="font-size: 1.2rem;"><?php echo htmlspecialchars($current_customer['customer_name']); ?></div>
                    <div><i class="fas fa-phone"></i> <?php echo htmlspecialchars($current_customer['customer_phone']); ?></div>
                    <div><i class="fas fa-clock"></i> <?php echo date('h:i A', strtotime($current_customer['appointment_time'])); ?></div>
                </div>
                <div>
                    <button onclick="showCompleteModal(<?php echo $current_customer['id']; ?>)" class="btn btn-success">
                        <i class="fas fa-check"></i> إنهاء الخدمة
                    </button>
                    <button onclick="skipCustomer(<?php echo $current_customer['id']; ?>)" class="btn btn-warning">
                        <i class="fas fa-forward"></i> تخطي
                    </button>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-clock"></i> قائمة الانتظار</h3>
                <button onclick="showAddCustomerModal()" class="btn btn-primary">
                    <i class="fas fa-plus"></i> إضافة عميل
                </button>
            </div>
            <div class="queue-list">
                <?php
                $sql = "SELECT * FROM customers 
                        WHERE barbershop_id = :barbershop_id AND status = 'waiting' AND appointment_date = :today 
                        ORDER BY queue_number ASC";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':barbershop_id' => $barbershop_id, ':today' => $today]);
                $waiting_customers = $stmt->fetchAll();
                ?>
                
                <?php if (count($waiting_customers) > 0): ?>
                    <?php foreach ($waiting_customers as $customer): ?>
                    <div class="queue-item">
                        <div class="queue-number">#<?php echo $customer['queue_number']; ?></div>
                        <div class="customer-info">
                            <div class="customer-name"><?php echo htmlspecialchars($customer['customer_name']); ?></div>
                            <div class="customer-phone">📞 <?php echo htmlspecialchars($customer['customer_phone']); ?></div>
                            <div class="customer-time">🕒 <?php echo date('h:i A', strtotime($customer['appointment_time'])); ?></div>
                        </div>
                        <div class="queue-actions">
                            <button onclick="showCompleteModal(<?php echo $customer['id']; ?>)" class="btn btn-success btn-sm">
                                <i class="fas fa-check"></i> إنهاء
                            </button>
                            <button onclick="skipCustomer(<?php echo $customer['id']; ?>)" class="btn btn-warning btn-sm">
                                <i class="fas fa-forward"></i> تخطي
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="text-align: center; padding: 40px; color: #666;">
                        <i class="fas fa-inbox"></i> لا يوجد عملاء في قائمة الانتظار
                    </p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card">
            <h3><i class="fas fa-file-invoice"></i> آخر الفواتير</h3>
            <?php if (count($recent_invoices) > 0): ?>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>رقم الفاتورة</th>
                                <th>العميل</th>
                                <th>الدور</th>
                                <th>المبلغ</th>
                                <th>التاريخ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_invoices as $invoice): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($invoice['invoice_number']); ?></td>
                                <td><?php echo htmlspecialchars($invoice['customer_name']); ?></td>
                                <td>#<?php echo $invoice['queue_number']; ?></td>
                                <td><?php echo number_format($invoice['amount']); ?> ج.م</td>
                                <td><?php echo date('Y-m-d H:i', strtotime($invoice['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; padding: 40px; color: #666;">
                    <i class="fas fa-file-invoice"></i> لا توجد فواتير بعد
                </p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Modal إنهاء الخدمة -->
    <div id="completeModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-check-circle"></i> إنهاء الخدمة</h3>
                <span class="close" onclick="closeModal('completeModal')">&times;</span>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="customer_id" id="complete_customer_id">
                <div class="form-group">
                    <label>المبلغ المدفوع (ج.م) *</label>
                    <input type="number" name="amount" required step="0.01" min="0" placeholder="أدخل المبلغ">
                </div>
                <div class="form-group">
                    <label>تفاصيل الخدمة</label>
                    <textarea name="service_details" rows="3" placeholder="أدخل تفاصيل الخدمة المقدمة"></textarea>
                </div>
                <button type="submit" name="complete_service" class="btn btn-success" style="width: 100%;">
                    <i class="fas fa-check"></i> تأكيد إنهاء الخدمة
                </button>
            </form>
        </div>
    </div>
    
    <!-- Modal إضافة عميل -->
    <div id="addCustomerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-plus"></i> إضافة عميل جديد</h3>
                <span class="close" onclick="closeModal('addCustomerModal')">&times;</span>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <div class="form-group">
                    <label>اسم العميل *</label>
                    <input type="text" name="customer_name" required placeholder="أدخل اسم العميل">
                </div>
                <div class="form-group">
                    <label>رقم الهاتف *</label>
                    <input type="tel" name="customer_phone" required pattern="01[0-9]{9}" placeholder="01xxxxxxxxx">
                </div>
                <div class="form-group">
                    <label>تاريخ الحجز *</label>
                    <input type="date" name="appointment_date" required value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label>وقت الحجز *</label>
                    <input type="time" name="appointment_time" required value="<?php echo date('H:i'); ?>">
                </div>
                <button type="submit" name="add_customer" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-save"></i> إضافة العميل
                </button>
            </form>
        </div>
    </div>
    
    <!-- Modal تخطي عميل -->
    <div id="skipModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-forward"></i> تأكيد التخطي</h3>
                <span class="close" onclick="closeModal('skipModal')">&times;</span>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="customer_id" id="skip_customer_id">
                <p>هل أنت متأكد من تخطي هذا العميل؟</p>
                <p style="margin-top: 20px; text-align: left;">
                    <button type="submit" name="skip_customer" class="btn btn-warning">تأكيد التخطي</button>
                    <button type="button" onclick="closeModal('skipModal')" class="btn btn-danger">إلغاء</button>
                </p>
            </form>
        </div>
    </div>
    
    <div id="global-loader" aria-hidden="true"><div class="spinner"></div></div>

    <script>
        (function () {
            if (localStorage.getItem('bf_theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
            document.getElementById('themeToggle')?.addEventListener('click', function () {
                document.documentElement.classList.toggle('dark');
                localStorage.setItem('bf_theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light');
            });
            document.querySelectorAll('form').forEach(function (f) {
                f.addEventListener('submit', function () {
                    var l = document.getElementById('global-loader');
                    if (l) { l.classList.add('active'); }
                });
            });
        })();

        function showCompleteModal(customerId) {
            document.getElementById('complete_customer_id').value = customerId;
            document.getElementById('completeModal').style.display = 'block';
        }
        
        function showAddCustomerModal() {
            document.getElementById('addCustomerModal').style.display = 'block';
        }
        
        function skipCustomer(customerId) {
            document.getElementById('skip_customer_id').value = customerId;
            document.getElementById('skipModal').style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
        
        // تحديث الصفحة كل 30 ثانية لتحديث قائمة الانتظار
       // تحديث الصفحة فقط إذا لم يكن هناك Modal مفتوح
let refreshInterval = setInterval(function() {
    // التحقق إذا كان أي Modal مفتوح
    let modals = document.querySelectorAll('.modal');
    let isAnyModalOpen = false;
    modals.forEach(function(modal) {
        if (modal.style.display === 'block') {
            isAnyModalOpen = true;
        }
    });
    
    // إذا لم يكن هناك Modal مفتوح، قم بتحديث الصفحة
    if (!isAnyModalOpen) {
        location.reload();
    }
}, 30000);
    </script>
</body>
</html>