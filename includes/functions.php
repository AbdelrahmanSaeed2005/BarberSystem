<?php
/**
 * ==================================================
 * @File: functions.php
 * @Path: C:\xampp\htdocs\project\BarberSystem\includes\functions.php
 * @Purpose: دوال مساعدة إضافية للنظام
 * @Author: Barber System
 * @Date: 2026-03-22
 * @Version: 1.0
 * ==================================================
 */

/**
 * تنسيق التاريخ والوقت
 */
function formatDateTime($datetime, $format = 'Y-m-d H:i') {
    if (empty($datetime)) return '';
    return date($format, strtotime($datetime));
}

/**
 * الحصول على اسم اليوم بالعربية
 */
function getArabicDay($date) {
    $days = [
        'Saturday' => 'السبت',
        'Sunday' => 'الأحد',
        'Monday' => 'الإثنين',
        'Tuesday' => 'الثلاثاء',
        'Wednesday' => 'الأربعاء',
        'Thursday' => 'الخميس',
        'Friday' => 'الجمعة'
    ];
    
    $englishDay = date('l', strtotime($date));
    return $days[$englishDay] ?? $englishDay;
}

/**
 * التحقق من صحة البريد الإلكتروني
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * إنشاء رمز تحقق عشوائي
 */
function generateRandomCode($length = 6) {
    return strtoupper(substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, $length));
}

/**
 * حساب الفرق بين تاريخين
 */
function dateDiff($date1, $date2) {
    $datetime1 = new DateTime($date1);
    $datetime2 = new DateTime($date2);
    $interval = $datetime1->diff($datetime2);
    return $interval->days;
}

/**
 * تحويل المبلغ إلى نص (للفواتير)
 */
function amountToWords($amount) {
    $amount = round($amount, 2);
    $units = ['', 'واحد', 'اثنان', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة'];
    $teens = ['عشرة', 'أحد عشر', 'اثنا عشر', 'ثلاثة عشر', 'أربعة عشر', 'خمسة عشر', 'ستة عشر', 'سبعة عشر', 'ثمانية عشر', 'تسعة عشر'];
    $tens = ['', '', 'عشرون', 'ثلاثون', 'أربعون', 'خمسون', 'ستون', 'سبعون', 'ثمانون', 'تسعون'];
    $hundreds = ['', 'مائة', 'مئتان', 'ثلاثمائة', 'أربعمائة', 'خمسمائة', 'ستمائة', 'سبعمائة', 'ثمانمائة', 'تسعمائة'];
    
    $integerPart = floor($amount);
    $fractionPart = round(($amount - $integerPart) * 100);
    
    if ($integerPart == 0) {
        return 'صفر جنيه' . ($fractionPart > 0 ? " و{$fractionPart} قرش" : '');
    }
    
    return convertNumberToWords($integerPart) . ' جنيه' . 
           ($fractionPart > 0 ? " و{$fractionPart} قرش" : '');
}

/**
 * تحويل الرقم إلى كلمات (دالة مساعدة)
 */
function convertNumberToWords($number) {
    if ($number == 0) return 'صفر';
    
    $words = [];
    $units = ['', 'واحد', 'اثنان', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة'];
    $teens = ['عشرة', 'أحد عشر', 'اثنا عشر', 'ثلاثة عشر', 'أربعة عشر', 'خمسة عشر', 'ستة عشر', 'سبعة عشر', 'ثمانية عشر', 'تسعة عشر'];
    $tens = ['', '', 'عشرون', 'ثلاثون', 'أربعون', 'خمسون', 'ستون', 'سبعون', 'ثمانون', 'تسعون'];
    $hundreds = ['', 'مائة', 'مئتان', 'ثلاثمائة', 'أربعمائة', 'خمسمائة', 'ستمائة', 'سبعمائة', 'ثمانمائة', 'تسعمائة'];
    
    // الآلاف
    $thousands = floor($number / 1000);
    if ($thousands > 0) {
        $words[] = ($thousands == 1 ? 'ألف' : convertNumberToWords($thousands) . ' آلاف');
        $number %= 1000;
        if ($number > 0) $words[] = 'و';
    }
    
    // المئات
    $hundred = floor($number / 100);
    if ($hundred > 0) {
        $words[] = $hundreds[$hundred];
        $number %= 100;
        if ($number > 0) $words[] = 'و';
    }
    
    // العشرات والآحاد
    if ($number >= 10 && $number <= 19) {
        $words[] = $teens[$number - 10];
    } else {
        $ten = floor($number / 10);
        $unit = $number % 10;
        
        if ($ten > 0) {
            $words[] = $tens[$ten];
        }
        if ($unit > 0) {
            if ($ten > 0) $words[] = 'و';
            $words[] = $units[$unit];
        }
    }
    
    return implode(' ', $words);
}

/**
 * إنشاء إشعار في الجلسة
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
        'time' => time()
    ];
}

/**
 * عرض الإشعار وتنظيفه
 */
function getFlashMessage() {
    if (isset($_SESSION['flash']) && (time() - $_SESSION['flash']['time'] < 10)) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    unset($_SESSION['flash']);
    return null;
}

/**
 * التحقق من صلاحية الاشتراك
 */
function checkSubscription($barbershop_id) {
    global $pdo;
    
    $sql = "SELECT subscription_status, subscription_end FROM barbershops WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $barbershop_id]);
    $shop = $stmt->fetch();
    
    if (!$shop) return false;
    
    if ($shop['subscription_status'] != 'active') return false;
    
    if ($shop['subscription_end'] && date('Y-m-d') > $shop['subscription_end']) {
        // تحديث الحالة إلى غير نشط
        $sql = "UPDATE barbershops SET subscription_status = 'inactive' WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $barbershop_id]);
        return false;
    }
    
    return true;
}

/**
 * تجديد الاشتراك
 */
function renewSubscription($barbershop_id, $months = 1) {
    global $pdo;
    
    $sql = "UPDATE barbershops 
            SET subscription_end = DATE_ADD(IFNULL(subscription_end, CURDATE()), INTERVAL :months MONTH),
                subscription_status = 'active'
            WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([':months' => $months, ':id' => $barbershop_id]);
}

/**
 * الحصول على إحصائيات المحل
 */
function getBarberStats($barbershop_id, $period = 'today') {
    global $pdo;
    
    $stats = [];
    
    if ($period == 'today') {
        $date = date('Y-m-d');
        $sql = "SELECT COUNT(*) as customers, SUM(total_amount) as revenue 
                FROM customers 
                WHERE barbershop_id = :id AND appointment_date = :date AND status = 'completed'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $barbershop_id, ':date' => $date]);
        $result = $stmt->fetch();
        
        $stats['customers'] = $result['customers'] ?? 0;
        $stats['revenue'] = $result['revenue'] ?? 0;
        
    } elseif ($period == 'week') {
        $sql = "SELECT DATE(appointment_date) as date, COUNT(*) as customers, SUM(total_amount) as revenue 
                FROM customers 
                WHERE barbershop_id = :id 
                AND appointment_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                AND status = 'completed'
                GROUP BY DATE(appointment_date)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $barbershop_id]);
        $stats = $stmt->fetchAll();
        
    } elseif ($period == 'month') {
        $sql = "SELECT DAY(appointment_date) as day, COUNT(*) as customers, SUM(total_amount) as revenue 
                FROM customers 
                WHERE barbershop_id = :id 
                AND MONTH(appointment_date) = MONTH(CURDATE())
                AND status = 'completed'
                GROUP BY DAY(appointment_date)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $barbershop_id]);
        $stats = $stmt->fetchAll();
    }
    
    return $stats;
}

/**
 * تصدير البيانات إلى CSV
 */
function exportToCSV($data, $filename) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF"); // BOM for UTF-8
    
    if (!empty($data)) {
        fputcsv($output, array_keys($data[0]));
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
    }
    
    fclose($output);
    exit();
}

/**
 * إنشاء تقرير PDF (بسيط) - نسخة معدلة
 */
function generateSimplePDF($html, $filename) {
    // تحذير: هذه الوظيفة تحتاج إلى تثبيت dompdf
    // للتثبيت: قم بتشغيل هذا الأمر في سطر الأوامر من مجلد المشروع:
    // composer require dompdf/dompdf
    
    // التحقق من وجود المكتبة
    $vendorAutoload = __DIR__ . '/../vendor/autoload.php';
    
    if (file_exists($vendorAutoload)) {
        require_once $vendorAutoload;
        
        if (class_exists('Dompdf\Dompdf')) {
            $dompdf = new Dompdf\Dompdf();
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $dompdf->stream($filename . '_' . date('Y-m-d') . '.pdf');
            exit();
        } else {
            // إذا كانت المكتبة موجودة لكن الفئة غير موجودة
            die('مشكلة في مكتبة PDF. يرجى إعادة تثبيت dompdf.');
        }
    } else {
        // إذا لم تكن المكتبة موجودة، قم بعرض رسالة وإرجاع false
        error_log("مكتبة PDF غير مثبتة. قم بتثبيت dompdf عبر composer");
        return false;
    }
}
/**
 * تسجيل خطأ في ملف السجلات
 */
function logError($error, $file = null, $line = null) {
    $logFile = __DIR__ . '/../logs/error.log';
    
    $message = date('Y-m-d H:i:s') . ' - ';
    $message .= $error;
    if ($file) $message .= " in $file";
    if ($line) $message .= " on line $line";
    $message .= PHP_EOL;
    
    error_log($message, 3, $logFile);
}

/**
 * التحقق من أن المستخدم لديه صلاحية الوصول إلى البيانات
 */
function checkBarberAccess($barbershop_id) {
    if ($_SESSION['user_type'] == 'admin') return true;
    
    if ($_SESSION['user_type'] == 'barber' && $_SESSION['barbershop_id'] == $barbershop_id) {
        return true;
    }
    
    return false;
}

/**
 * إنشاء نسخة احتياطية من قاعدة البيانات
 */
function backupDatabase() {
    global $pdo;
    
    $backupDir = __DIR__ . '/../backups/';
    if (!file_exists($backupDir)) {
        mkdir($backupDir, 0777, true);
    }
    
    $filename = $backupDir . 'backup_' . date('Y-m-d_H-i-s') . '.sql';
    
    // الحصول على جميع الجداول
    $tables = [];
    $sql = "SHOW TABLES";
    $stmt = $pdo->query($sql);
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        $tables[] = $row[0];
    }
    
    $output = "-- Backup created on " . date('Y-m-d H:i:s') . "\n\n";
    
    foreach ($tables as $table) {
        // هيكل الجدول
        $sql = "SHOW CREATE TABLE $table";
        $stmt = $pdo->query($sql);
        $row = $stmt->fetch();
        $output .= "\n\n" . $row['Create Table'] . ";\n\n";
        
        // بيانات الجدول
        $sql = "SELECT * FROM $table";
        $stmt = $pdo->query($sql);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $columns = implode('`, `', array_keys($row));
            $values = array_map(function($value) use ($pdo) {
                return $pdo->quote($value);
            }, array_values($row));
            
            $output .= "INSERT INTO `$table` (`$columns`) VALUES (" . implode(', ', $values) . ");\n";
        }
    }
    
    file_put_contents($filename, $output);
    return $filename;
}

/**
 * تنظيف الجلسات القديمة
 */
function cleanupOldSessions() {
    $sessionPath = session_save_path();
    if (empty($sessionPath)) {
        $sessionPath = sys_get_temp_dir();
    }
    
    $maxLifetime = ini_get('session.gc_maxlifetime');
    $now = time();
    
    foreach (glob($sessionPath . '/sess_*') as $file) {
        if (is_file($file) && ($now - filemtime($file) > $maxLifetime)) {
            unlink($file);
        }
    }
}

/**
 * التحقق من وجود ثغرات أمنية في المدخلات
 */
function sanitizeArray($array) {
    $result = [];
    foreach ($array as $key => $value) {
        if (is_array($value)) {
            $result[$key] = sanitizeArray($value);
        } else {
            $result[$key] = sanitizeInput($value);
        }
    }
    return $result;
}

/**
 * إنشاء رمز مميز للجلسة
 */
function generateSessionToken() {
    return bin2hex(random_bytes(32));
}

/**
 * التحقق من صحة الرمز المميز
 */
function validateSessionToken($token) {
    return isset($_SESSION['token']) && hash_equals($_SESSION['token'], $token);
}

/**
 * تسجيل محاولات فاشلة لمنع الهجمات
 */
function logFailedAttempt($type, $identifier, $details = null) {
    global $pdo;
    
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $sql = "INSERT INTO failed_attempts (type, identifier, ip_address, user_agent, details, attempt_time) 
            VALUES (:type, :identifier, :ip, :user_agent, :details, NOW())";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':type' => $type,
        ':identifier' => $identifier,
        ':ip' => $ip,
        ':user_agent' => $user_agent,
        ':details' => $details
    ]);
}

/**
 * التحقق من عدد المحاولات الفاشلة
 */
function checkFailedAttempts($type, $identifier, $maxAttempts = 5, $timeWindow = 900) {
    global $pdo;

    $tw = (int) $timeWindow;
    $sql = "SELECT COUNT(*) as attempts FROM failed_attempts 
            WHERE type = :type AND identifier = :identifier 
            AND attempt_time > DATE_SUB(NOW(), INTERVAL " . $tw . " SECOND)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':type' => $type,
        ':identifier' => $identifier,
    ]);
    $result = $stmt->fetch();

    return ($result['attempts'] ?? 0) >= $maxAttempts;
}

/**
 * إنشاء جدول failed_attempts إذا لم يكن موجوداً
 */
function createFailedAttemptsTable() {
    global $pdo;
    
    $sql = "CREATE TABLE IF NOT EXISTS failed_attempts (
        id INT PRIMARY KEY AUTO_INCREMENT,
        type VARCHAR(50) NOT NULL,
        identifier VARCHAR(255) NOT NULL,
        ip_address VARCHAR(45),
        user_agent TEXT,
        details TEXT,
        attempt_time DATETIME NOT NULL,
        INDEX idx_type_identifier (type, identifier),
        INDEX idx_time (attempt_time)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $pdo->exec($sql);
}

// استدعاء دالة إنشاء الجدول عند تحميل الملف
createFailedAttemptsTable();

/**
 * تنظيف محاولات الفشل القديمة (أكثر من 7 أيام)
 */
function cleanupOldFailedAttempts() {
    global $pdo;
    
    $sql = "DELETE FROM failed_attempts WHERE attempt_time < DATE_SUB(NOW(), INTERVAL 7 DAY)";
    $pdo->exec($sql);
}

// جدولة التنظيف التلقائي (يمكن استدعاؤها مرة في اليوم)
if (rand(1, 100) == 1) {
    cleanupOldFailedAttempts();
}

/**
 * إرسال إشعار عبر البريد الإلكتروني
 */
function sendEmail($to, $subject, $message) {
    // هذه دالة مبسطة - يمكن استخدام PHPMailer أو SwiftMailer
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: " . SITE_NAME . " <noreply@" . $_SERVER['HTTP_HOST'] . ">" . "\r\n";
    
    return mail($to, $subject, $message, $headers);
}

/**
 * إرسال رسالة SMS (مثال باستخدام خدمة خارجية)
 */
function sendSMS($phone, $message) {
    // يمكن إضافة API لإرسال SMS
    // مثال باستخدام Twilio أو أي خدمة أخرى
    return true; // مؤقت
}
?>