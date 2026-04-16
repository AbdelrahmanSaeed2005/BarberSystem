<?php
/**
 * ==================================================
 * @File: dashboard_data.php
 * @Path: C:\xampp\htdocs\project\BarberSystem\includes\dashboard_data.php
 * @Purpose: استعلامات مجمعة للوحة التحكم مع Cache
 * @Version: 2.1 - Optimized
 * ==================================================
 */

require_once __DIR__ . '/cache_simple.php';

/**
 * @return array{stats: array, today_customers: array, recent_invoices: array}
 */
function getBarberDashboardBundle(PDO $pdo, int $barbershop_id, string $today): array {
    $cacheKey = 'barber_bundle_' . $barbershop_id . '_' . $today;
    $cached = simpleCacheGet($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    // ========== استعلامات منفصلة أفضل للأداء ==========
    
    // 1. عدد عملاء اليوم
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE barbershop_id = :id AND appointment_date = :today");
    $stmt->execute([':id' => $barbershop_id, ':today' => $today]);
    $today_customers_count = (int) $stmt->fetchColumn();
    
    // 2. عدد العملاء في الانتظار
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE barbershop_id = :id AND status = 'waiting' AND appointment_date = :today");
    $stmt->execute([':id' => $barbershop_id, ':today' => $today]);
    $waiting_customers = (int) $stmt->fetchColumn();
    
    // 3. إيرادات اليوم
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM invoices WHERE barbershop_id = :id AND DATE(created_at) = :today");
    $stmt->execute([':id' => $barbershop_id, ':today' => $today]);
    $today_revenue = (float) $stmt->fetchColumn();
    
    // 4. إيرادات الشهر
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM invoices WHERE barbershop_id = :id AND YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())");
    $stmt->execute([':id' => $barbershop_id]);
    $monthly_revenue = (float) $stmt->fetchColumn();

    $stats = [
        'today_customers' => $today_customers_count,
        'waiting_customers' => $waiting_customers,
        'today_revenue' => $today_revenue,
        'monthly_revenue' => $monthly_revenue,
    ];

    // جلب عملاء اليوم (للجدول)
    $stmt = $pdo->prepare(
        "SELECT * FROM customers WHERE barbershop_id = :id AND appointment_date = :today ORDER BY queue_number ASC"
    );
    $stmt->execute([':id' => $barbershop_id, ':today' => $today]);
    $today_customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // جلب آخر الفواتير
    $stmt = $pdo->prepare(
        "SELECT i.*, c.customer_name, c.queue_number FROM invoices i
         JOIN customers c ON i.customer_id = c.id
         WHERE i.barbershop_id = :id
         ORDER BY i.created_at DESC LIMIT 5"
    );
    $stmt->execute([':id' => $barbershop_id]);
    $recent_invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $out = [
        'stats' => $stats,
        'today_customers' => $today_customers,
        'recent_invoices' => $recent_invoices,
    ];
    
    simpleCacheSet($cacheKey, $out, 30);
    return $out;
}

function invalidateBarberDashboardCache(int $barbershop_id, string $today): void {
    simpleCacheForget('barber_bundle_' . $barbershop_id . '_' . $today);
}

/**
 * @return array<string, int>
 */
function getAdminDashboardCounts(PDO $pdo): array {
    $cacheKey = 'admin_dash_counts_v1';
    $cached = simpleCacheGet($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    // استعلامات منفصلة للمدير
    $stmt = $pdo->query("SELECT COUNT(*) FROM barbershops WHERE subscription_status = 'active' AND id != 1");
    $active_shops = (int) $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM barbershops WHERE subscription_status = 'pending' AND id != 1");
    $pending_shops = (int) $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM subscription_requests WHERE request_status = 'pending'");
    $new_requests = (int) $stmt->fetchColumn();

    $out = [
        'active_shops' => $active_shops,
        'pending_shops' => $pending_shops,
        'new_requests' => $new_requests,
    ];
    simpleCacheSet($cacheKey, $out, 45);
    return $out;
}

function invalidateAdminDashboardCountCache(): void {
    simpleCacheForget('admin_dash_counts_v1');
}