<?php
/**
 * ==================================================
 * @File: appointments.php
 * @Path: C:\xampp\htdocs\project\BarberSystem\barber\appointments.php
 * @Purpose: إدارة الحجوزات - عرض الحجوزات حسب التاريخ
 * ==================================================
 */

require_once '../config/config.php';
require_once '../includes/db_conn.php';
require_once '../includes/auth.php';

$auth->checkPermission('barber');
$barbershop_id = $_SESSION['barbershop_id'];

// التاريخ المحدد (افتراضي اليوم)
$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// جلب حجوزات التاريخ المحدد
$sql = "SELECT * FROM customers 
        WHERE barbershop_id = :id AND appointment_date = :date 
        ORDER BY queue_number ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $barbershop_id, ':date' => $selected_date]);
$appointments = $stmt->fetchAll();

// إحصائيات اليوم
$total = count($appointments);
$completed = count(array_filter($appointments, function($a) { return $a['status'] == 'completed'; }));
$waiting = count(array_filter($appointments, function($a) { return $a['status'] == 'waiting'; }));
$skipped = count(array_filter($appointments, function($a) { return $a['status'] == 'skipped'; }));

// الحصول على أيام الأسبوع للتنقل
$prev_date = date('Y-m-d', strtotime($selected_date . ' -1 day'));
$next_date = date('Y-m-d', strtotime($selected_date . ' +1 day'));
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الحجوزات - <?php echo SITE_NAME; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Tajawal', sans-serif; background: #f3f4f6; }
        
        .sidebar {
            position: fixed; right: 0; top: 0; width: 260px; height: 100%;
            background: #1f2937; color: white; padding: 20px;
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
        
        .date-navigation {
            display: flex; justify-content: center; gap: 20px;
            margin-bottom: 20px; align-items: center;
        }
        .date-nav-btn {
            background: white; padding: 10px 20px; border-radius: 8px;
            text-decoration: none; color: #4F46E5; font-weight: bold;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .current-date {
            background: #4F46E5; color: white; padding: 10px 30px;
            border-radius: 8px; font-weight: bold;
        }
        
        .stats-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px; margin-bottom: 30px;
        }
        .stat-card {
            background: white; padding: 15px; border-radius: 12px;
            text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .stat-number { font-size: 28px; font-weight: bold; color: #4F46E5; }
        .stat-label { color: #666; font-size: 14px; margin-top: 5px; }
        
        .card {
            background: white; border-radius: 12px; padding: 20px;
            margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .card h3 { margin-bottom: 20px; border-right: 4px solid #4F46E5; padding-right: 12px; }
        
        .appointment-item {
            display: flex; justify-content: space-between; align-items: center;
            padding: 15px; background: #f9fafb; border-radius: 10px;
            margin-bottom: 10px; border-right: 4px solid #4F46E5;
        }
        .appointment-number {
            font-size: 24px; font-weight: bold; color: #4F46E5;
            background: white; padding: 5px 15px; border-radius: 8px;
        }
        .appointment-info { flex: 1; margin-right: 15px; }
        .appointment-name { font-weight: bold; font-size: 16px; }
        .appointment-phone { color: #666; font-size: 12px; }
        .appointment-time { font-size: 12px; color: #10b981; }
        
        .badge {
            display: inline-block; padding: 4px 10px; border-radius: 20px;
            font-size: 12px; font-weight: bold;
        }
        .badge-waiting { background: #fef3c7; color: #d97706; }
        .badge-completed { background: #d1fae5; color: #059669; }
        .badge-skipped { background: #fee2e2; color: #dc2626; }
        
        @media (max-width: 768px) {
            .sidebar { width: 100%; height: auto; position: relative; }
            .main-content { margin-right: 0; }
            .appointment-item { flex-direction: column; text-align: center; }
            .appointment-info { margin: 10px 0; }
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
                <li><a href="appointments.php" class="active"><i class="fas fa-calendar"></i> الحجوزات</a></li>
                <li><a href="invoices.php"><i class="fas fa-file-invoice"></i> الفواتير</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> الإعدادات</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> تسجيل الخروج</a></li>
            </ul>
        </nav>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1><i class="fas fa-calendar"></i> الحجوزات</h1>
        </div>
        
        <div class="date-navigation">
            <a href="?date=<?php echo $prev_date; ?>" class="date-nav-btn"><i class="fas fa-chevron-right"></i> اليوم السابق</a>
            <div class="current-date">
                <i class="fas fa-calendar-day"></i> 
                <?php echo getArabicDay($selected_date) . ' - ' . date('Y-m-d', strtotime($selected_date)); ?>
            </div>
            <a href="?date=<?php echo $next_date; ?>" class="date-nav-btn">اليوم التالي <i class="fas fa-chevron-left"></i></a>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total; ?></div>
                <div class="stat-label">إجمالي الحجوزات</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #f59e0b;"><?php echo $waiting; ?></div>
                <div class="stat-label">في الانتظار</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #10b981;"><?php echo $completed; ?></div>
                <div class="stat-label">تم الخدمة</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #ef4444;"><?php echo $skipped; ?></div>
                <div class="stat-label">تم التخطي</div>
            </div>
        </div>
        
        <div class="card">
            <h3><i class="fas fa-list"></i> قائمة الحجوزات</h3>
            <?php if (count($appointments) > 0): ?>
                <?php foreach ($appointments as $appointment): ?>
                <div class="appointment-item">
                    <div class="appointment-number">#<?php echo $appointment['queue_number']; ?></div>
                    <div class="appointment-info">
                        <div class="appointment-name"><?php echo htmlspecialchars($appointment['customer_name']); ?></div>
                        <div class="appointment-phone"><i class="fas fa-phone"></i> <?php echo htmlspecialchars($appointment['customer_phone']); ?></div>
                        <div class="appointment-time"><i class="fas fa-clock"></i> <?php echo date('h:i A', strtotime($appointment['appointment_time'])); ?></div>
                    </div>
                    <div>
                        <?php
                        $status_class = '';
                        $status_text = '';
                        if ($appointment['status'] == 'waiting') {
                            $status_class = 'badge-waiting';
                            $status_text = 'في الانتظار';
                        } elseif ($appointment['status'] == 'completed') {
                            $status_class = 'badge-completed';
                            $status_text = 'تم الخدمة';
                        } else {
                            $status_class = 'badge-skipped';
                            $status_text = 'تم التخطي';
                        }
                        ?>
                        <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align: center; padding: 40px; color: #666;">
                    <i class="fas fa-calendar-times"></i> لا توجد حجوزات في هذا التاريخ
                </p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>