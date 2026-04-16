<?php
/**
 * ==================================================
 * @File: logout.php
 * @Path: C:\xampp\htdocs\project\BarberSystem\logout.php
 * @Purpose: تسجيل الخروج من النظام وإنهاء الجلسة
 * @Author: Barber System
 * @Date: 2026-03-22
 * @Version: 1.0
 * ==================================================
 */

require_once 'config/config.php';
require_once 'includes/db_conn.php';
require_once 'includes/auth.php';

// تسجيل الخروج
$auth->logout();

// توجيه المستخدم إلى صفحة تسجيل الدخول
header('Location: login.php');
exit();
?>