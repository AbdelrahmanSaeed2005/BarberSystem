<?php
/**
 * ==================================================
 * @File: invoices.php
 * @Path: C:\xampp\htdocs\project\BarberSystem\barber\invoices.php
 * @Purpose: إدارة الفواتير - عرض وتقارير
 * ==================================================
 */

require_once '../config/config.php';
require_once '../includes/db_conn.php';
require_once '../includes/auth.php';

$auth->checkPermission('barber');
$barbershop_id = $_SESSION['barbershop_id'];

// جلب قائمة الفواتير
$sql = "SELECT i.*, c.customer_name, c.queue_number 
        FROM invoices i 
        JOIN customers c ON i.customer_id = c.id 
        WHERE i.barbershop_id = :id 
        ORDER BY i.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $barbershop_id]);
$invoices = $stmt->fetchAll();

// حساب الإجماليات
$total_amount = array_sum(array_column($invoices, 'amount'));
$total_invoices = count($invoices);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الفواتير - <?php echo SITE_NAME; ?></title>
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
        
        .stats-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px; margin-bottom: 30px;
        }
        .stat-card {
            background: white; padding: 20px; border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .stat-card h3 { color: #666; font-size: 14px; margin-bottom: 10px; }
        .stat-number { font-size: 32px; font-weight: bold; color: #4F46E5; }
        
        .card {
            background: white; border-radius: 12px; padding: 20px;
            margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .card h3 { margin-bottom: 20px; border-right: 4px solid #4F46E5; padding-right: 12px; }
        
        table { width: 100%; border-collapse: collapse; }
        table th, table td { padding: 12px; text-align: right; border-bottom: 1px solid #e5e7eb; }
        table th { background: #f9fafb; font-weight: bold; }
        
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
                <li><a href="customers.php"><i class="fas fa-users"></i> العملاء</a></li>
                <li><a href="appointments.php"><i class="fas fa-calendar"></i> الحجوزات</a></li>
                <li><a href="invoices.php" class="active"><i class="fas fa-file-invoice"></i> الفواتير</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> الإعدادات</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> تسجيل الخروج</a></li>
            </ul>
        </nav>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1><i class="fas fa-file-invoice"></i> الفواتير</h1>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3>إجمالي الفواتير</h3>
                <div class="stat-number"><?php echo number_format($total_invoices); ?></div>
            </div>
            <div class="stat-card">
                <h3>إجمالي الإيرادات</h3>
                <div class="stat-number"><?php echo number_format($total_amount); ?> ج.م</div>
            </div>
            <div class="stat-card">
                <h3>متوسط الفاتورة</h3>
                <div class="stat-number"><?php echo number_format($total_invoices > 0 ? $total_amount / $total_invoices : 0); ?> ج.م</div>
            </div>
        </div>
        
        <div class="card">
            <h3>قائمة الفواتير</h3>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>رقم الفاتورة</th>
                            <th>اسم العميل</th>
                            <th>رقم الدور</th>
                            <th>المبلغ</th>
                            <th>الخدمة</th>
                            <th>طريقة الدفع</th>
                            <th>التاريخ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($invoices as $invoice): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($invoice['invoice_number']); ?></strong></td>
                            <td><?php echo htmlspecialchars($invoice['customer_name']); ?></td>
                            <td>#<?php echo $invoice['queue_number']; ?></td>
                            <td><span style="color: #10b981; font-weight: bold;"><?php echo number_format($invoice['amount']); ?> ج.م</span></td>
                            <td><?php echo htmlspecialchars($invoice['service_details'] ?? '-'); ?></td>
                            <td>
                                <?php
                                $method = $invoice['payment_method'] ?? 'cash';
                                $method_text = $method == 'cash' ? 'كاش' : ($method == 'card' ? 'بطاقة' : 'أونلاين');
                                echo $method_text;
                                ?>
                            </td>
                            <td><?php echo date('Y-m-d H:i', strtotime($invoice['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>