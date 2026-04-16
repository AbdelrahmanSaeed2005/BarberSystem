<?php
/**
 * ==================================================
 * @File: reports.php
 * @Path: C:\xampp\htdocs\project\BarberSystem\admin\reports.php
 * @Purpose: تقارير المدير - إحصائيات النظام وجميع المحلات
 * ==================================================
 */

require_once '../config/config.php';
require_once '../includes/db_conn.php';
require_once '../includes/auth.php';

$auth->checkPermission('admin');

// الفترة المحددة
$period = isset($_GET['period']) ? $_GET['period'] : 'month';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// إحصائيات عامة
// عدد المحلات الكلي
$sql = "SELECT COUNT(*) as total FROM barbershops WHERE id != 1";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$stats['total_shops'] = $stmt->fetch()['total'];

// عدد المحلات النشطة
$sql = "SELECT COUNT(*) as total FROM barbershops WHERE subscription_status = 'active' AND id != 1";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$stats['active_shops'] = $stmt->fetch()['total'];

// إجمالي العملاء
$sql = "SELECT COUNT(*) as total FROM customers";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$stats['total_customers'] = $stmt->fetch()['total'];

// إجمالي الإيرادات
$sql = "SELECT SUM(amount) as total FROM invoices";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$stats['total_revenue'] = $stmt->fetch()['total'] ?? 0;

// إيرادات الفترة المحددة
$sql = "SELECT SUM(amount) as total FROM invoices WHERE DATE(created_at) BETWEEN :start AND :end";
$stmt = $pdo->prepare($sql);
$stmt->execute([':start' => $start_date, ':end' => $end_date]);
$stats['period_revenue'] = $stmt->fetch()['total'] ?? 0;

// عدد العملاء في الفترة
$sql = "SELECT COUNT(*) as total FROM customers WHERE DATE(created_at) BETWEEN :start AND :end";
$stmt = $pdo->prepare($sql);
$stmt->execute([':start' => $start_date, ':end' => $end_date]);
$stats['period_customers'] = $stmt->fetch()['total'] ?? 0;

// إحصائيات حسب الفترة
if ($period == 'day') {
    $sql = "SELECT DATE(created_at) as date, COUNT(*) as count, SUM(amount) as revenue 
            FROM invoices 
            WHERE DATE(created_at) BETWEEN :start AND :end 
            GROUP BY DATE(created_at) 
            ORDER BY date DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':start' => $start_date, ':end' => $end_date]);
    $chart_data = $stmt->fetchAll();
    
} elseif ($period == 'month') {
    $sql = "SELECT DATE(created_at) as date, COUNT(*) as count, SUM(amount) as revenue 
            FROM invoices 
            WHERE MONTH(created_at) = MONTH(CURDATE()) 
            GROUP BY DATE(created_at) 
            ORDER BY date ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $chart_data = $stmt->fetchAll();
    
} elseif ($period == 'year') {
    $sql = "SELECT MONTH(created_at) as month, COUNT(*) as count, SUM(amount) as revenue 
            FROM invoices 
            WHERE YEAR(created_at) = YEAR(CURDATE()) 
            GROUP BY MONTH(created_at) 
            ORDER BY month ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $chart_data = $stmt->fetchAll();
}

// أفضل 5 محلات من حيث الإيرادات
$sql = "SELECT b.shop_name, SUM(i.amount) as total_revenue, COUNT(i.id) as invoice_count
        FROM barbershops b
        LEFT JOIN invoices i ON b.id = i.barbershop_id
        WHERE b.id != 1
        GROUP BY b.id
        ORDER BY total_revenue DESC
        LIMIT 5";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$top_shops = $stmt->fetchAll();

// آخر 10 عمليات
$sql = "SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 10";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$activities = $stmt->fetchAll();

// الإيرادات الشهرية (آخر 12 شهر)
$sql = "SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(amount) as revenue, COUNT(*) as count
        FROM invoices 
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$monthly_revenue = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التقارير - لوحة المدير</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px; margin-bottom: 30px;
        }
        .stat-card {
            background: white; padding: 20px; border-radius: 12px;
            text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-number { font-size: 32px; font-weight: bold; color: #4F46E5; }
        .stat-label { color: #666; margin-top: 5px; font-size: 14px; }
        .stat-icon { font-size: 2rem; color: #e5e7eb; margin-bottom: 10px; }
        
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
        
        .filter-bar {
            background: white; padding: 15px; border-radius: 12px;
            margin-bottom: 20px; display: flex; gap: 15px;
            flex-wrap: wrap; align-items: flex-end;
        }
        .filter-group { flex: 1; min-width: 150px; }
        .filter-group label { display: block; margin-bottom: 5px; font-weight: bold; color: #666; font-size: 12px; }
        .filter-group input, .filter-group select {
            width: 100%; padding: 8px 12px; border: 1px solid #e5e7eb;
            border-radius: 8px; font-size: 14px;
        }
        .btn-filter {
            background: #4F46E5; color: white; border: none;
            padding: 8px 20px; border-radius: 8px; cursor: pointer;
        }
        
        .period-buttons {
            display: flex; gap: 10px; margin-bottom: 20px;
        }
        .period-btn {
            padding: 8px 20px; background: white; border: 1px solid #e5e7eb;
            border-radius: 8px; cursor: pointer; text-decoration: none;
            color: #333;
        }
        .period-btn.active {
            background: #4F46E5; color: white; border-color: #4F46E5;
        }
        
        .chart-container {
            max-width: 100%; height: 300px; margin: 20px 0;
        }
        
        table { width: 100%; border-collapse: collapse; }
        table th, table td { padding: 12px; text-align: right; border-bottom: 1px solid #e5e7eb; }
        table th { background: #f9fafb; font-weight: bold; }
        table tr:hover { background: #f9fafb; }
        
        .export-buttons {
            display: flex; gap: 10px; margin-bottom: 20px;
        }
        .btn-export {
            padding: 8px 16px; background: #10b981; color: white;
            border: none; border-radius: 8px; cursor: pointer;
            text-decoration: none; display: inline-flex;
            align-items: center; gap: 5px;
        }
        
        @media (max-width: 768px) {
            .sidebar { width: 100%; height: auto; position: relative; }
            .main-content { margin-right: 0; }
            .stats-grid { grid-template-columns: 1fr; }
            .filter-bar { flex-direction: column; }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2><i class="fas fa-cut"></i> نظام الحلاقين</h2>
        <nav>
            <ul>
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> الرئيسية</a></li>
                <li><a href="shops.php"><i class="fas fa-store"></i> المحلات</a></li>
                <li><a href="subscriptions.php"><i class="fas fa-users"></i> طلبات الاشتراك</a></li>
                <li><a href="reports.php" class="active"><i class="fas fa-chart-line"></i> التقارير</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> تسجيل الخروج</a></li>
            </ul>
        </nav>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1><i class="fas fa-chart-line"></i> التقارير والإحصائيات</h1>
            <div class="user-info">
                <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
            </div>
        </div>
        
        <!-- الإحصائيات السريعة -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-store"></i></div>
                <div class="stat-number"><?php echo number_format($stats['total_shops']); ?></div>
                <div class="stat-label">إجمالي المحلات</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-number" style="color: #10b981;"><?php echo number_format($stats['active_shops']); ?></div>
                <div class="stat-label">محلات نشطة</div>
            </div>
        </div>
        
        <!-- فلتر الفترة -->
        <div class="filter-bar">
            <div class="filter-group">
                <label>من تاريخ</label>
                <input type="date" id="start_date" value="<?php echo $start_date; ?>">
            </div>
            <div class="filter-group">
                <label>إلى تاريخ</label>
                <input type="date" id="end_date" value="<?php echo $end_date; ?>">
            </div>
            <div class="filter-group">
                <button class="btn-filter" onclick="applyFilter()">
                    <i class="fas fa-search"></i> تطبيق
                </button>
            </div>
        </div>
        
        <!-- أزرار الفترة -->
        <div class="period-buttons">
            <a href="?period=day" class="period-btn <?php echo $period == 'day' ? 'active' : ''; ?>">اليوم</a>
            <a href="?period=month" class="period-btn <?php echo $period == 'month' ? 'active' : ''; ?>">الشهر الحالي</a>
            <a href="?period=year" class="period-btn <?php echo $period == 'year' ? 'active' : ''; ?>">السنة الحالية</a>
        </div>
        
        <!-- إحصائيات الفترة -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($stats['period_customers']); ?></div>
                <div class="stat-label">عملاء في الفترة</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($stats['period_revenue']); ?> ج.م</div>
                <div class="stat-label">إيرادات الفترة</div>
            </div>
        </div>
        

        
        <div class="row" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 20px;">
            <!-- أفضل المحلات -->
            <div class="card">
                <h3><i class="fas fa-trophy"></i> أفضل 5 محلات من حيث الإيرادات</h3>
                <?php if (count($top_shops) > 0): ?>
                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>اسم المحل</th>
                                    <th>عدد الفواتير</th>
                                    <th>الإيرادات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_shops as $index => $shop): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td><strong><?php echo htmlspecialchars($shop['shop_name']); ?></strong></td>
                                    <td><?php echo number_format($shop['invoice_count'] ?? 0); ?></td>
                                    <td style="color: #10b981;"><?php echo number_format($shop['total_revenue'] ?? 0); ?> ج.م</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; padding: 40px;">لا توجد بيانات كافية</p>
                <?php endif; ?>
            </div>
            
            <!-- الإيرادات الشهرية -->
            <div class="card">
                <h3><i class="fas fa-calendar-alt"></i> الإيرادات الشهرية (آخر 12 شهر)</h3>
                <?php if (count($monthly_revenue) > 0): ?>
                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>الشهر</th>
                                    <th>عدد الفواتير</th>
                                    <th>الإيرادات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($monthly_revenue as $month): ?>
                                <tr>
                                    <td><?php echo date('F Y', strtotime($month['month'] . '-01')); ?></td>
                                    <td><?php echo number_format($month['count']); ?></td>
                                    <td style="color: #10b981;"><?php echo number_format($month['revenue']); ?> ج.م</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; padding: 40px;">لا توجد بيانات كافية</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- آخر النشاطات -->
        <div class="card">
            <h3><i class="fas fa-history"></i> آخر النشاطات</h3>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>الإجراء</th>
                            <th>التفاصيل</th>
                            <th>المستخدم</th>
                            <th>IP</th>
                            <th>التاريخ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($activities as $activity): ?>
                        <tr>
                            <td><span class="badge"><?php echo htmlspecialchars($activity['action']); ?></span></td>
                            <td><?php echo htmlspecialchars($activity['details']); ?></td>
                            <td><?php echo $activity['user_type'] == 'admin' ? 'مدير' : 'صاحب محل'; ?></td>
                            <td><?php echo htmlspecialchars($activity['ip_address']); ?></td>
                            <td><?php echo date('Y-m-d H:i', strtotime($activity['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- أزرار التصدير -->
        <div class="export-buttons">
            <a href="?export=csv&period=<?php echo $period; ?>" class="btn-export">
                <i class="fas fa-file-csv"></i> تصدير CSV
            </a>
            <a href="?export=pdf&period=<?php echo $period; ?>" class="btn-export">
                <i class="fas fa-file-pdf"></i> تصدير PDF
            </a>
        </div>
    </div>
    
    <script>
        // رسم الرسم البياني
        const ctx = document.getElementById('revenueChart').getContext('2d');
        
        <?php
        $labels = [];
        $values = [];
        foreach ($chart_data as $data) {
            if ($period == 'year') {
                $labels[] = date('F', mktime(0, 0, 0, $data['month'], 1));
            } else {
                $labels[] = $data['date'];
            }
            $values[] = $data['revenue'] ?? 0;
        }
        ?>
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($labels); ?>,
                datasets: [{
                    label: 'الإيرادات (ج.م)',
                    data: <?php echo json_encode($values); ?>,
                    borderColor: '#4F46E5',
                    backgroundColor: 'rgba(79, 70, 229, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        rtl: true
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value + ' ج.م';
                            }
                        }
                    }
                }
            }
        });
        
        function applyFilter() {
            const start_date = document.getElementById('start_date').value;
            const end_date = document.getElementById('end_date').value;
            window.location.href = `?start_date=${start_date}&end_date=${end_date}&period=custom`;
        }
        
        // معالجة التصدير
        <?php if (isset($_GET['export']) && $_GET['export'] == 'csv'): ?>
        <?php
        // تصدير CSV
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="report_' . date('Y-m-d') . '.csv"');
        $output = fopen('php://output', 'w');
        fwrite($output, "\xEF\xBB\xBF");
        
        // كتابة رأس CSV
        fputcsv($output, ['التاريخ', 'عدد العملاء', 'الإيرادات', 'المتوسط']);
        
        // كتابة البيانات
        foreach ($chart_data as $data) {
            $avg = ($data['count'] > 0) ? $data['revenue'] / $data['count'] : 0;
            fputcsv($output, [
                $data['date'] ?? $data['month'],
                $data['count'],
                $data['revenue'],
                round($avg, 2)
            ]);
        }
        
        fclose($output);
        exit();
        ?>
        <?php endif; ?>
    </script>
</body>
</html>