<?php
/**
 * ==================================================
 * @File: create_admin.php
 * @Path: C:\xampp\htdocs\project\BarberSystem\create_admin.php
 * @Purpose: إنشاء مستخدم Admin بكلمة مرور مخصصة
 * ==================================================
 */

require_once 'config/config.php';
require_once 'includes/db_conn.php';

// كلمة المرور المطلوبة
$password = '111657';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

echo "<h1>إنشاء مستخدم Admin</h1>";
echo "<p>كلمة المرور: <strong>{$password}</strong></p>";
echo "<p>التشفير: <code>{$hashed_password}</code></p>";

try {
    // حذف أي مستخدم Admin موجود
    $pdo->exec("DELETE FROM barbershops WHERE username = 'admin' OR id = 1");
    
    // إضافة Admin جديد
    $sql = "INSERT INTO barbershops (id, shop_name, owner_name, phone, username, password, subscription_status) 
            VALUES (1, 'Admin System', 'System Admin', '01000000000', 'admin', :password, 'active')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':password' => $hashed_password]);
    
    echo "<p style='color: green;'>✅ تم إنشاء Admin بنجاح!</p>";
    echo "<hr>";
    echo "<h3>بيانات الدخول:</h3>";
    echo "<ul>";
    echo "<li><strong>Username:</strong> admin</li>";
    echo "<li><strong>Password:</strong> {$password}</li>";
    echo "<li><strong>نوع المستخدم:</strong> مدير النظام</li>";
    echo "</ul>";
    echo "<br>";
    echo "<a href='login.php' style='display: inline-block; padding: 10px 20px; background: #4F46E5; color: white; text-decoration: none; border-radius: 5px;'>تسجيل الدخول</a>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ خطأ: " . $e->getMessage() . "</p>";
}
?>