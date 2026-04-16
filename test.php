<?php
echo "<h1>اختبار النظام</h1>";
echo "<p>BASE_URL: " . BASE_URL . "</p>";
echo "<p>APP_ENV: " . APP_ENV . "</p>";
echo "<p>Session Status: " . (session_status() === PHP_SESSION_ACTIVE ? 'Active' : 'Inactive') . "</p>";

// اختبار الاتصال بقاعدة البيانات
try {
    require_once 'includes/db_conn.php';
    $sql = "SHOW TABLES";
    $stmt = $pdo->query($sql);
    $tables = $stmt->fetchAll();
    echo "<p>✅ الاتصال بقاعدة البيانات ناجح. عدد الجداول: " . count($tables) . "</p>";
} catch (Exception $e) {
    echo "<p>❌ خطأ في قاعدة البيانات: " . $e->getMessage() . "</p>";
}