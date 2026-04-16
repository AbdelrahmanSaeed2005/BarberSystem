-- BarberFlow: فهارس، حدث مجدول، أعمدة 2FA — انسخ احتياطي قبل التنفيذ.
-- إذا ظهر خطأ "Duplicate column" أو "Duplicate key name" فتجاهل السطر المعني.

ALTER TABLE barbershops ADD COLUMN admin_totp_secret TEXT NULL;
ALTER TABLE barbershops ADD COLUMN admin_totp_enabled TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE customers ADD INDEX idx_barbershop_date_status (barbershop_id, appointment_date, status);
ALTER TABLE invoices ADD INDEX idx_barbershop_created (barbershop_id, created_at);

-- فعّل المجدول: SET GLOBAL event_scheduler = ON;
DELIMITER //
CREATE EVENT IF NOT EXISTS evt_barberflow_purge_activity
ON SCHEDULE EVERY 1 DAY
STARTS CURRENT_TIMESTAMP
DO
BEGIN
    DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 365 DAY);
    DELETE FROM login_attempts WHERE attempt_time < DATE_SUB(NOW(), INTERVAL 30 DAY);
    DELETE FROM failed_attempts WHERE attempt_time < DATE_SUB(NOW(), INTERVAL 30 DAY);
END //
DELIMITER ;

-- Partitioning: غالباً غير مطلوب تحت 百万 صف؛ للأحجام الضخمة يُفضّل أرشفة لجداول _archive.
