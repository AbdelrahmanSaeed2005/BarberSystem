<?php
/**
 * ملف اتصال قاعدة البيانات باستخدام PDO
 * مع Prepared Statements لمنع SQL Injection
 */

require_once dirname(__DIR__) . '/config/config.php';

try {
    // إعدادات PDO للأمان
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false, // منع SQL Injection
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        PDO::ATTR_PERSISTENT => false
    ];
    
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
} catch (PDOException $e) {
    // تسجيل الخطأ دون عرضه للمستخدم
    error_log("Database Connection Error: " . $e->getMessage());
    
    if (APP_ENV === 'development') {
        die("خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage());
    } else {
        die("حدث خطأ في الاتصال بقاعدة البيانات. الرجاء المحاولة لاحقاً.");
    }
}

// دالة مساعدة للاستعلامات الآمنة
function dbQuery($sql, $params = []) {
    global $pdo;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

// دالة للحصول على سجل واحد
function dbFetchOne($sql, $params = []) {
    $stmt = dbQuery($sql, $params);
    return $stmt->fetch();
}

// دالة للحصول على جميع السجلات
function dbFetchAll($sql, $params = []) {
    $stmt = dbQuery($sql, $params);
    return $stmt->fetchAll();
}

// دالة لإدراج سجل جديد (أسماء الجداول من قائمة بيضاء فقط)
function dbInsert($table, $data) {
    global $pdo;

    static $allowedTables = [
        'barbershops', 'barbershop_settings', 'customers', 'invoices',
        'subscription_requests', 'activity_logs', 'login_attempts', 'failed_attempts',
    ];
    if (!in_array($table, $allowedTables, true)) {
        throw new InvalidArgumentException('Invalid insert target');
    }

    $fields = array_keys($data);
    $placeholders = ':' . implode(', :', $fields);

    $sql = 'INSERT INTO `' . str_replace('`', '', $table) . '` (' . implode(', ', $fields) . ') VALUES (' . $placeholders . ')';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($data);

    return $pdo->lastInsertId();
}

// دالة لتحديث سجل
function dbUpdate($table, $data, $where, $whereParams = []) {
    global $pdo;
    
    $set = [];
    foreach ($data as $field => $value) {
        $set[] = "$field = :$field";
    }
    
    $sql = "UPDATE $table SET " . implode(', ', $set) . " WHERE $where";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge($data, $whereParams));
    
    return $stmt->rowCount();
}

// دالة لحذف سجل
function dbDelete($table, $where, $params = []) {
    global $pdo;
    
    $sql = "DELETE FROM $table WHERE $where";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    return $stmt->rowCount();
}
require_once __DIR__ . '/functions.php';
?>
