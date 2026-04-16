<?php
/**
 * ==================================================
 * @File: customers.php
 * @Path: C:\xampp\htdocs\project\BarberSystem\barber\customers.php
 * @Purpose: إدارة العملاء - مع بحث متقدم وتقسيم حسب التاريخ
 * ==================================================
 */

require_once '../config/config.php';
require_once '../includes/db_conn.php';
require_once '../includes/auth.php';

$auth->checkPermission('barber');
$barbershop_id = $_SESSION['barbershop_id'];

$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));

// ========== معالجة البحث ==========
$search_date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$search_date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$search_keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
$search_status = isset($_GET['status']) ? $_GET['status'] : '';

// بناء استعلام البحث
$where_conditions = ["barbershop_id = :barbershop_id"];
$params = [':barbershop_id' => $barbershop_id];

// فلتر التاريخ من
if (!empty($search_date_from)) {
    $where_conditions[] = "appointment_date >= :date_from";
    $params[':date_from'] = $search_date_from;
}

// فلتر التاريخ إلى
if (!empty($search_date_to)) {
    $where_conditions[] = "appointment_date <= :date_to";
    $params[':date_to'] = $search_date_to;
}

// فلتر الاسم أو رقم الهاتف
if (!empty($search_keyword)) {
    $where_conditions[] = "(customer_name LIKE :keyword OR customer_phone LIKE :keyword)";
    $params[':keyword'] = "%{$search_keyword}%";
}

// فلتر الحالة
if (!empty($search_status)) {
    $where_conditions[] = "status = :status";
    $params[':status'] = $search_status;
}

$where_clause = implode(" AND ", $where_conditions);

// جلب العملاء حسب شروط البحث
$sql = "SELECT * FROM customers WHERE {$where_clause} ORDER BY appointment_date ASC, queue_number ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$all_customers = $stmt->fetchAll();

// تجميع العملاء حسب التاريخ
$customers_by_date = [];
foreach ($all_customers as $customer) {
    $date = $customer['appointment_date'];
    if (!isset($customers_by_date[$date])) {
        $customers_by_date[$date] = [];
    }
    $customers_by_date[$date][] = $customer;
}

// ========== معالجة الإجراءات (نفس الكود السابق) ==========
// معالجة إنهاء خدمة عميل
if (isset($_POST['complete_service']) && isset($_POST['customer_id'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = "طلب غير صالح";
    } else {
        $customer_id = intval($_POST['customer_id']);
        $amount = floatval($_POST['amount']);
        
        try {
            $pdo->beginTransaction();
            
            $sql = "SELECT * FROM customers WHERE id = :id AND barbershop_id = :barbershop_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $customer_id, ':barbershop_id' => $barbershop_id]);
            $customer = $stmt->fetch();
            
            if ($customer) {
                $sql = "UPDATE customers SET status = 'completed' WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':id' => $customer_id]);
                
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
                
                $sql = "UPDATE customers SET total_amount = total_amount + :amount WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':amount' => $amount, ':id' => $customer_id]);
                
                $pdo->commit();
                
                // الحفاظ على معلمات البحث بعد الإجراء
                $redirect_params = [];
                if (!empty($search_date_from)) $redirect_params['date_from'] = $search_date_from;
                if (!empty($search_date_to)) $redirect_params['date_to'] = $search_date_to;
                if (!empty($search_keyword)) $redirect_params['keyword'] = $search_keyword;
                if (!empty($search_status)) $redirect_params['status'] = $search_status;
                $redirect_params['success'] = 'complete';
                
                header("Location: customers.php?" . http_build_query($redirect_params));
                exit();
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "حدث خطأ: " . $e->getMessage();
        }
    }
}

// معالجة إعادة تفعيل عميل
if (isset($_POST['reactivate_customer']) && isset($_POST['customer_id'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = "طلب غير صالح";
    } else {
        $customer_id = intval($_POST['customer_id']);
        
        $sql = "SELECT * FROM customers WHERE id = :id AND barbershop_id = :barbershop_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $customer_id, ':barbershop_id' => $barbershop_id]);
        $customer = $stmt->fetch();
        
        if ($customer && $customer['status'] == 'skipped') {
            $sql = "UPDATE customers SET status = 'waiting' WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $customer_id]);
            
            // الحفاظ على معلمات البحث بعد الإجراء
            $redirect_params = [];
            if (!empty($search_date_from)) $redirect_params['date_from'] = $search_date_from;
            if (!empty($search_date_to)) $redirect_params['date_to'] = $search_date_to;
            if (!empty($search_keyword)) $redirect_params['keyword'] = $search_keyword;
            if (!empty($search_status)) $redirect_params['status'] = $search_status;
            $redirect_params['success'] = 'reactivate';
            
            header("Location: customers.php?" . http_build_query($redirect_params));
            exit();
        }
    }
}

// معالجة إضافة عميل
if (isset($_POST['add_customer'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = "طلب غير صالح";
    } else {
        $customer_name = sanitizeInput($_POST['customer_name']);
        $customer_phone = sanitizeInput($_POST['customer_phone']);
        $appointment_date = $_POST['appointment_date'];
        $appointment_time = $_POST['appointment_time'];
        
        $sql = "SELECT MAX(queue_number) as max_queue FROM customers 
                WHERE barbershop_id = :barbershop_id AND appointment_date = :date AND status = 'waiting'";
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
        
        header("Location: customers.php?success=add");
        exit();
    }
}

// معالجة تعديل عميل
if (isset($_POST['edit_customer'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = "طلب غير صالح";
    } else {
        $customer_id = intval($_POST['customer_id']);
        $customer_name = sanitizeInput($_POST['customer_name']);
        $customer_phone = sanitizeInput($_POST['customer_phone']);
        $appointment_date = $_POST['appointment_date'];
        $appointment_time = $_POST['appointment_time'];
        
        $sql = "UPDATE customers SET customer_name = :name, customer_phone = :phone, 
                appointment_date = :date, appointment_time = :time 
                WHERE id = :id AND barbershop_id = :bid";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':name' => $customer_name,
            ':phone' => $customer_phone,
            ':date' => $appointment_date,
            ':time' => $appointment_time,
            ':id' => $customer_id,
            ':bid' => $barbershop_id
        ]);
        
        // الحفاظ على معلمات البحث بعد الإجراء
        $redirect_params = [];
        if (!empty($search_date_from)) $redirect_params['date_from'] = $search_date_from;
        if (!empty($search_date_to)) $redirect_params['date_to'] = $search_date_to;
        if (!empty($search_keyword)) $redirect_params['keyword'] = $search_keyword;
        if (!empty($search_status)) $redirect_params['status'] = $search_status;
        $redirect_params['success'] = 'edit';
        
        header("Location: customers.php?" . http_build_query($redirect_params));
        exit();
    }
}

// معالجة تخطي عميل
if (isset($_POST['skip_customer']) && isset($_POST['customer_id'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = "طلب غير صالح";
    } else {
        $customer_id = intval($_POST['customer_id']);
        
        $sql = "SELECT * FROM customers WHERE id = :id AND barbershop_id = :barbershop_id AND status = 'waiting'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $customer_id, ':barbershop_id' => $barbershop_id]);
        $customer = $stmt->fetch();
        
        if ($customer) {
            $sql = "UPDATE customers SET status = 'skipped' WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $customer_id]);
            
            // الحفاظ على معلمات البحث بعد الإجراء
            $redirect_params = [];
            if (!empty($search_date_from)) $redirect_params['date_from'] = $search_date_from;
            if (!empty($search_date_to)) $redirect_params['date_to'] = $search_date_to;
            if (!empty($search_keyword)) $redirect_params['keyword'] = $search_keyword;
            if (!empty($search_status)) $redirect_params['status'] = $search_status;
            $redirect_params['success'] = 'skip';
            
            header("Location: customers.php?" . http_build_query($redirect_params));
            exit();
        }
    }
}

// معالجة حذف عميل
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $customer_id = intval($_GET['id']);
    
    $sql = "DELETE FROM customers WHERE id = :id AND barbershop_id = :bid";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $customer_id, ':bid' => $barbershop_id]);
    
    // الحفاظ على معلمات البحث بعد الإجراء
    $redirect_params = [];
    if (!empty($search_date_from)) $redirect_params['date_from'] = $search_date_from;
    if (!empty($search_date_to)) $redirect_params['date_to'] = $search_date_to;
    if (!empty($search_keyword)) $redirect_params['keyword'] = $search_keyword;
    if (!empty($search_status)) $redirect_params['status'] = $search_status;
    $redirect_params['success'] = 'delete';
    
    header("Location: customers.php?" . http_build_query($redirect_params));
    exit();
}

// رسائل النجاح
if (isset($_GET['success'])) {
    if ($_GET['success'] == 'add') $success = "تم إضافة العميل بنجاح";
    if ($_GET['success'] == 'edit') $success = "تم تعديل العميل بنجاح";
    if ($_GET['success'] == 'delete') $success = "تم حذف العميل بنجاح";
    if ($_GET['success'] == 'complete') $success = "تم إنهاء الخدمة وإضافة الفاتورة بنجاح";
    if ($_GET['success'] == 'skip') $success = "تم تخطي العميل (يمكن إعادة تفعيله لاحقاً)";
    if ($_GET['success'] == 'reactivate') $success = "تم إعادة تفعيل العميل ووضعه في قائمة الانتظار";
}

// إحصائيات البحث
$total_customers = count($all_customers);
$total_days = count($customers_by_date);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة العملاء - <?php echo SITE_NAME; ?></title>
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
        .sidebar nav ul li a i { margin-left: 10px; }
        .sidebar nav ul li a:hover, .sidebar nav ul li a.active { background: #4F46E5; }
        
        .main-content { margin-right: 260px; padding: 20px; }
        
        .header {
            background: white; padding: 15px 20px; border-radius: 12px;
            margin-bottom: 20px; display: flex; justify-content: space-between;
            align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        /* Search Section */
        .search-section {
            background: white; border-radius: 12px; padding: 20px;
            margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .search-title {
            font-size: 18px; font-weight: bold; margin-bottom: 15px;
            color: #333; border-right: 4px solid #4F46E5; padding-right: 12px;
        }
        .search-form {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px; align-items: end;
        }
        .search-group { display: flex; flex-direction: column; }
        .search-group label { font-size: 12px; font-weight: bold; color: #666; margin-bottom: 5px; }
        .search-group input, .search-group select {
            padding: 10px; border: 1px solid #e5e7eb; border-radius: 8px;
            font-size: 14px; transition: all 0.3s ease;
        }
        .search-group input:focus, .search-group select:focus {
            outline: none; border-color: #4F46E5; box-shadow: 0 0 0 3px rgba(79,70,229,0.1);
        }
        .search-buttons { display: flex; gap: 10px; }
        .btn-search { background: #4F46E5; color: white; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; }
        .btn-reset { background: #6b7280; color: white; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; text-decoration: none; display: inline-block; }
        
        .stats-badge {
            background: #f3f4f6; padding: 8px 15px; border-radius: 20px;
            font-size: 14px; color: #333; margin-top: 15px;
        }
        
        .btn {
            padding: 8px 16px; border: none; border-radius: 6px; cursor: pointer;
            font-size: 14px; transition: all 0.3s ease; display: inline-flex;
            align-items: center; gap: 5px; text-decoration: none;
        }
        .btn-primary { background: #4F46E5; color: white; }
        .btn-success { background: #10b981; color: white; }
        .btn-warning { background: #f59e0b; color: white; }
        .btn-danger { background: #ef4444; color: white; }
        .btn-info { background: #3b82f6; color: white; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        
        .day-card {
            background: white; border-radius: 12px; padding: 20px;
            margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-right: 4px solid #4F46E5;
        }
        .day-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #e5e7eb;
        }
        .day-date { font-size: 18px; font-weight: bold; color: #4F46E5; }
        .day-stats { font-size: 14px; color: #666; }
        
        table { width: 100%; border-collapse: collapse; }
        table th, table td { padding: 12px; text-align: right; border-bottom: 1px solid #e5e7eb; }
        table th { background: #f9fafb; font-weight: bold; }
        table tr:hover { background: #f9fafb; }
        
        .badge {
            display: inline-block; padding: 4px 10px; border-radius: 20px;
            font-size: 12px; font-weight: bold;
        }
        .badge-waiting { background: #fef3c7; color: #d97706; }
        .badge-completed { background: #d1fae5; color: #059669; }
        .badge-skipped { background: #fee2e2; color: #dc2626; }
        
        .modal {
            display: none; position: fixed; z-index: 1000; left: 0; top: 0;
            width: 100%; height: 100%; background: rgba(0,0,0,0.5);
        }
        .modal-content {
            background: white; margin: 5% auto; padding: 20px;
            border-radius: 12px; width: 90%; max-width: 500px;
        }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 10px; border: 1px solid #e5e7eb; border-radius: 6px;
        }
        
        .alert {
            padding: 12px; border-radius: 8px; margin-bottom: 20px;
            display: flex; align-items: center; gap: 10px;
        }
        .alert-success { background: #d1fae5; color: #059669; }
        
        @media (max-width: 768px) {
            .sidebar { width: 100%; height: auto; position: relative; }
            .main-content { margin-right: 0; }
            .search-form { grid-template-columns: 1fr; }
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
                <li><a href="customers.php" class="active"><i class="fas fa-users"></i> العملاء</a></li>
                <li><a href="appointments.php"><i class="fas fa-calendar"></i> الحجوزات</a></li>
                <li><a href="invoices.php"><i class="fas fa-file-invoice"></i> الفواتير</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> الإعدادات</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> تسجيل الخروج</a></li>
            </ul>
        </nav>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1><i class="fas fa-users"></i> إدارة العملاء</h1>
            <button onclick="showAddModal()" class="btn btn-primary"><i class="fas fa-plus"></i> إضافة عميل</button>
        </div>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
        <?php endif; ?>
        
        <!-- قسم البحث المتقدم -->
        <div class="search-section">
            <div class="search-title"><i class="fas fa-search"></i> بحث متقدم</div>
            <form method="GET" action="" class="search-form">
                <div class="search-group">
                    <label><i class="fas fa-calendar-alt"></i> من تاريخ</label>
                    <input type="date" name="date_from" value="<?php echo htmlspecialchars($search_date_from); ?>">
                </div>
                <div class="search-group">
                    <label><i class="fas fa-calendar-alt"></i> إلى تاريخ</label>
                    <input type="date" name="date_to" value="<?php echo htmlspecialchars($search_date_to); ?>">
                </div>
                <!-- <div class="search-group">
                    <label><i class="fas fa-user"></i> اسم العميل / رقم الهاتف</label>
                    <input type="text" name="keyword" placeholder="بحث بالاسم أو رقم الهاتف..." value="<?php echo htmlspecialchars($search_keyword); ?>">
                </div> -->
                <div class="search-group">
                    <label><i class="fas fa-tag"></i> الحالة</label>
                    <select name="status">
                        <option value="">الكل</option>
                        <option value="waiting" <?php echo $search_status == 'waiting' ? 'selected' : ''; ?>>في الانتظار</option>
                        <option value="completed" <?php echo $search_status == 'completed' ? 'selected' : ''; ?>>تم الخدمة</option>
                        <option value="skipped" <?php echo $search_status == 'skipped' ? 'selected' : ''; ?>>تم التخطي</option>
                    </select>
                </div>
                <div class="search-buttons">
                    <button type="submit" class="btn-search"><i class="fas fa-search"></i> بحث</button>
                    <a href="customers.php" class="btn-reset"><i class="fas fa-undo"></i> إعادة ضبط</a>
                </div>
            </form>
            <?php if (!empty($search_date_from) || !empty($search_date_to) || !empty($search_keyword) || !empty($search_status)): ?>
                <div class="stats-badge">
                    <i class="fas fa-chart-line"></i> نتائج البحث: 
                    <strong><?php echo $total_customers; ?></strong> عميل 
                    في <strong><?php echo $total_days; ?></strong> يوم
                </div>
            <?php endif; ?>
        </div>
        
        <!-- عرض النتائج مقسمة حسب التاريخ -->
        <?php if (count($customers_by_date) > 0): ?>
            <?php foreach ($customers_by_date as $date => $customers): 
                $waiting_count = count(array_filter($customers, function($c) { return $c['status'] == 'waiting'; }));
                $completed_count = count(array_filter($customers, function($c) { return $c['status'] == 'completed'; }));
                $skipped_count = count(array_filter($customers, function($c) { return $c['status'] == 'skipped'; }));
                $total_amount = array_sum(array_column($customers, 'total_amount'));
            ?>
            
            <div class="day-card">
                <div class="day-header">
                    <div>
                        <span class="day-date"><i class="fas fa-calendar-day"></i> <?php echo date('Y-m-d', strtotime($date)); ?></span>
                        <span class="day-stats" style="margin-right: 15px;">
                            <?php echo getArabicDay($date); ?>
                        </span>
                    </div>
                    <div class="day-stats">
                        <span style="color: #f59e0b;"><i class="fas fa-hourglass-half"></i> <?php echo $waiting_count; ?></span>
                        <span style="color: #10b981; margin-right: 10px;"><i class="fas fa-check-circle"></i> <?php echo $completed_count; ?></span>
                        <span style="color: #ef4444; margin-right: 10px;"><i class="fas fa-forward"></i> <?php echo $skipped_count; ?></span>
                        <span style="color: #4F46E5; margin-right: 10px;"><i class="fas fa-money-bill"></i> <?php echo number_format($total_amount); ?> ج.م</span>
                    </div>
                </div>
                <div style="overflow-x: auto;">
                    <table>
                        <!-- داخل الجدول، أضف عمود جديد للإجراءات -->
<thead>
    <tr>
        <th>#</th>
        <th>رقم الدور</th>
        <th>اسم العميل</th>
        <th>رقم الهاتف</th>
        <th>وقت الحجز</th>
        <th>الحالة</th>
        <th>المبلغ</th>
        <th>بطاقة الحجز</th>
        <th>الإجراءات</th>
    </tr>
</thead>
<tbody>
    <?php foreach ($customers as $index => $customer): ?>
    <tr>
        <td><?php echo $index + 1; ?></td>
        <td><span style="background: #4F46E5; color: white; padding: 4px 10px; border-radius: 20px;">#<?php echo $customer['queue_number']; ?></span></td>
        <td><strong><?php echo htmlspecialchars($customer['customer_name']); ?></strong></td>
        <td><?php echo htmlspecialchars($customer['customer_phone']); ?></td>
        <td><?php echo date('h:i A', strtotime($customer['appointment_time'])); ?></td>
        <td>
            <?php
            $status_classes = [
                'waiting' => 'badge-waiting',
                'completed' => 'badge-completed',
                'skipped' => 'badge-skipped'
            ];
            $status_texts = [
                'waiting' => 'في الانتظار',
                'completed' => 'تم الخدمة',
                'skipped' => 'تم التخطي'
            ];
            ?>
            <span class="badge <?php echo $status_classes[$customer['status']]; ?>">
                <?php echo $status_texts[$customer['status']]; ?>
            </span>
        </td>
        <td><?php echo number_format($customer['total_amount']); ?> ج.م</td>
        <td>
            <!-- زر بطاقة الحجز -->
            <button onclick="showBookingCard(<?php echo $customer['id']; ?>)" class="btn btn-info btn-sm">
                <i class="fas fa-id-card"></i> بطاقة الحجز
            </button>
        </td>
        <td>
            <?php if ($customer['status'] == 'waiting' || $customer['status'] == 'skipped'): ?>
                <button onclick="showCompleteModal(<?php echo $customer['id']; ?>)" class="btn btn-success btn-sm">
                    <i class="fas fa-check"></i> إنهاء
                </button>
            <?php endif; ?>
            
            <?php if ($customer['status'] == 'waiting'): ?>
                <button onclick="skipCustomer(<?php echo $customer['id']; ?>)" class="btn btn-warning btn-sm">
                    <i class="fas fa-forward"></i> تخطي
                </button>
            <?php endif; ?>
            
            <?php if ($customer['status'] == 'skipped'): ?>
                <button onclick="reactivateCustomer(<?php echo $customer['id']; ?>)" class="btn btn-info btn-sm">
                    <i class="fas fa-undo-alt"></i> إعادة تفعيل
                </button>
            <?php endif; ?>
            
            <button onclick="editCustomer(<?php echo htmlspecialchars(json_encode($customer)); ?>)" class="btn btn-primary btn-sm">
                <i class="fas fa-edit"></i> تعديل
            </button>
            <a href="?delete=1&id=<?php echo $customer['id']; ?><?php echo !empty($search_date_from) ? '&date_from=' . urlencode($search_date_from) : ''; ?><?php echo !empty($search_date_to) ? '&date_to=' . urlencode($search_date_to) : ''; ?><?php echo !empty($search_keyword) ? '&keyword=' . urlencode($search_keyword) : ''; ?><?php echo !empty($search_status) ? '&status=' . urlencode($search_status) : ''; ?>" onclick="return confirm('هل أنت متأكد من حذف هذا العميل؟')" class="btn btn-danger btn-sm">
                <i class="fas fa-trash"></i> حذف
            </a>
        </td>
    </tr>
    <?php endforeach; ?>
</tbody>
                    </table>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="day-card" style="text-align: center; padding: 60px;">
                <i class="fas fa-search" style="font-size: 48px; color: #ccc;"></i>
                <p style="margin-top: 15px; color: #666;">لا توجد نتائج مطابقة لمعايير البحث</p>
                <p style="color: #999; font-size: 14px;">جرب تغيير معايير البحث أو إعادة ضبط الفلتر</p>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- باقي الـ Modals بنفس الكود السابق -->
    <div id="completeModal" class="modal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; margin-bottom: 20px;">
                <h3><i class="fas fa-check-circle"></i> إنهاء الخدمة</h3>
                <span onclick="closeModal('completeModal')" style="cursor: pointer; font-size: 24px;">&times;</span>
            </div>
            <form method="POST">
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
    
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; margin-bottom: 20px;">
                <h3><i class="fas fa-user-plus"></i> إضافة عميل جديد</h3>
                <span onclick="closeModal('addModal')" style="cursor: pointer; font-size: 24px;">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <div class="form-group">
                    <label>اسم العميل *</label>
                    <input type="text" name="customer_name" required>
                </div>
                <div class="form-group">
                    <label>رقم الهاتف *</label>
                    <input type="tel" name="customer_phone" required pattern="01[0-9]{9}" placeholder="01xxxxxxxxx">
                </div>
                <div class="form-group">
                    <label>تاريخ الحجز *</label>
                    <select name="appointment_date" required>
                        <option value="<?php echo $today; ?>">اليوم (<?php echo $today; ?>)</option>
                        <option value="<?php echo $tomorrow; ?>">غداً (<?php echo $tomorrow; ?>)</option>
                    </select>
                </div>
                                    <div class="form-group">
                        <label>وقت الحجز *</label>
                        <input type="time" name="appointment_time" required value="10:00">
                    </div>
                    <button type="submit" name="add_customer" class="btn btn-primary" style="width: 100%;">
                        <i class="fas fa-save"></i> إضافة العميل
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; margin-bottom: 20px;">
                <h3><i class="fas fa-edit"></i> تعديل بيانات العميل</h3>
                <span onclick="closeModal('editModal')" style="cursor: pointer; font-size: 24px;">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="customer_id" id="edit_customer_id">
                <div class="form-group">
                    <label>اسم العميل *</label>
                    <input type="text" name="customer_name" id="edit_customer_name" required>
                </div>
                <div class="form-group">
                    <label>رقم الهاتف *</label>
                    <input type="tel" name="customer_phone" id="edit_customer_phone" required>
                </div>
                <div class="form-group">
                    <label>تاريخ الحجز *</label>
                    <input type="date" name="appointment_date" id="edit_appointment_date" required>
                </div>
                <div class="form-group">
                    <label>وقت الحجز *</label>
                    <input type="time" name="appointment_time" id="edit_appointment_time" required>
                </div>
                <button type="submit" name="edit_customer" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-save"></i> تحديث البيانات
                </button>
            </form>
        </div>
    </div>
    
    <div id="skipModal" class="modal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; margin-bottom: 20px;">
                <h3><i class="fas fa-forward"></i> تأكيد التخطي</h3>
                <span onclick="closeModal('skipModal')" style="cursor: pointer; font-size: 24px;">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="customer_id" id="skip_customer_id">
                <p>سيتم تخطي هذا العميل وسيظهر في قسم "تم التخطي".</p>
                <p>يمكنك لاحقاً إعادة تفعيله من خلال زر "إعادة تفعيل".</p>
                <p style="margin-top: 20px; text-align: left;">
                    <button type="submit" name="skip_customer" class="btn btn-warning">تأكيد التخطي</button>
                    <button type="button" onclick="closeModal('skipModal')" class="btn btn-danger">إلغاء</button>
                </p>
            </form>
        </div>
    </div>
    
    <div id="reactivateModal" class="modal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; margin-bottom: 20px;">
                <h3><i class="fas fa-undo-alt"></i> إعادة تفعيل العميل</h3>
                <span onclick="closeModal('reactivateModal')" style="cursor: pointer; font-size: 24px;">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="customer_id" id="reactivate_customer_id">
                <p>سيتم إعادة تفعيل هذا العميل ووضعه في قائمة الانتظار.</p>
                <p style="margin-top: 20px; text-align: left;">
                    <button type="submit" name="reactivate_customer" class="btn btn-info">تأكيد إعادة التفعيل</button>
                    <button type="button" onclick="closeModal('reactivateModal')" class="btn btn-danger">إلغاء</button>
                </p>
            </form>
        </div>
    </div>
    
    <script>
        function showCompleteModal(customerId) {
            document.getElementById('complete_customer_id').value = customerId;
            document.getElementById('completeModal').style.display = 'block';
        }
        
        function showAddModal() {
            document.getElementById('addModal').style.display = 'block';
        }
        
        function editCustomer(customer) {
            document.getElementById('edit_customer_id').value = customer.id;
            document.getElementById('edit_customer_name').value = customer.customer_name;
            document.getElementById('edit_customer_phone').value = customer.customer_phone;
            document.getElementById('edit_appointment_date').value = customer.appointment_date;
            document.getElementById('edit_appointment_time').value = customer.appointment_time;
            document.getElementById('editModal').style.display = 'block';
        }
        
        function skipCustomer(customerId) {
            document.getElementById('skip_customer_id').value = customerId;
            document.getElementById('skipModal').style.display = 'block';
        }
        
        function reactivateCustomer(customerId) {
            document.getElementById('reactivate_customer_id').value = customerId;
            document.getElementById('reactivateModal').style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
        
        // دالة لتصدير النتائج إلى CSV
        function exportToCSV() {
            let csvContent = "\uFEFFالتاريخ,رقم الدور,اسم العميل,رقم الهاتف,وقت الحجز,الحالة,المبلغ\n";
            
            <?php foreach ($customers_by_date as $date => $customers): ?>
                <?php foreach ($customers as $customer): ?>
                    csvContent += "<?php echo $date; ?>,";
                    csvContent += "<?php echo $customer['queue_number']; ?>,";
                    csvContent += "<?php echo addslashes($customer['customer_name']); ?>,";
                    csvContent += "<?php echo $customer['customer_phone']; ?>,";
                    csvContent += "<?php echo date('h:i A', strtotime($customer['appointment_time'])); ?>,";
                    csvContent += "<?php echo $status_texts[$customer['status']]; ?>,";
                    csvContent += "<?php echo $customer['total_amount']; ?>\n";
                <?php endforeach; ?>
            <?php endforeach; ?>
            
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', 'customers_export_<?php echo date('Y-m-d'); ?>.csv');
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
        function showBookingCard(customerId) {
    // فتح نافذة منبثقة لعرض بطاقة الحجز
    window.open('Client.php?id=' + customerId, 'booking_card', 'width=450,height=600,scrollbars=yes,resizable=yes');
}
    </script>
    
    <!-- إضافة زر تصدير في الهيدر -->
    <div style="position: fixed; bottom: 20px; right: 280px; z-index: 999;">
        <?php if (count($customers_by_date) > 0): ?>
        <button onclick="exportToCSV()" class="btn btn-primary" style="background: #10b981; padding: 12px 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
            <i class="fas fa-file-csv"></i> تصدير النتائج إلى CSV
        </button>
        <?php endif; ?>
    </div>
</body>
</html>