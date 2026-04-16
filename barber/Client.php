<?php
/**
 * ==================================================
 * @File: Client.php
 * @Path: C:\xampp\htdocs\project\BarberSystem\barber\Client.php
 * @Purpose: عرض بطاقة حجز العميل - لقطة شاشة تلقائية
 * @Version: 6.0 - Auto Screenshot
 * ==================================================
 */

require_once '../config/config.php';
require_once '../includes/db_conn.php';
require_once '../includes/auth.php';

// ========== 1. التحقق من وجود معرف العميل ==========
if (!isset($_GET['id']) || empty($_GET['id']) || !is_numeric($_GET['id'])) {
    die('⚠️ معرف العميل غير صحيح');
}

$customer_id = intval($_GET['id']);

// ========== 2. التحقق من أن المستخدم مسجل دخول ==========
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
    die('⚠️ يرجى تسجيل الدخول أولاً');
}

$barbershop_id = $_SESSION['barbershop_id'];

// ========== 3. جلب بيانات العميل مع التحقق من الصلاحية ==========
$sql = "SELECT c.*, b.shop_name, b.phone as shop_phone, b.address 
        FROM customers c 
        JOIN barbershops b ON c.barbershop_id = b.id 
        WHERE c.id = :id AND c.barbershop_id = :barbershop_id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $customer_id, ':barbershop_id' => $barbershop_id]);
$customer = $stmt->fetch();

// ========== 4. منع الوصول غير المصرح به ==========
if (!$customer) {
    logActivity($barbershop_id, 'barber', $_SESSION['user_id'], 'unauthorized_access', "محاولة الوصول إلى بطاقة عميل غير مصرح به - ID: $customer_id");
    die('⚠️ غير مصرح لك بالوصول إلى بيانات هذا العميل');
}

// ========== 5. إنشاء بيانات QR Code ==========
$qr_data = "BarberFlow - " . $customer['shop_name'] . "\n";
$qr_data .= "رقم الدور: #" . $customer['queue_number'] . "\n";
$qr_data .= "العميل: " . $customer['customer_name'] . "\n";
$qr_data .= "الهاتف: " . $customer['customer_phone'] . "\n";
$qr_data .= "التاريخ: " . date('Y-m-d', strtotime($customer['appointment_date'])) . "\n";
$qr_data .= "الوقت: " . date('h:i A', strtotime($customer['appointment_time']));

$qr_url = "https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=" . urlencode($qr_data) . "&choe=UTF-8";

// حالة العميل بالعربية
$status_text = [
    'waiting' => 'في الانتظار',
    'completed' => 'تم الخدمة',
    'skipped' => 'تم التخطي'
];

// ========== 6. دالة لتحويل الرقم إلى صيغة دولية ==========
function formatWhatsAppNumber($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (substr($phone, 0, 1) == '0') {
        $phone = substr($phone, 1);
    }
    if (substr($phone, 0, 2) != '20') {
        $phone = '20' . $phone;
    }
    return $phone;
}

// ========== 7. إنشاء روابط واتساب ==========
$customer_phone_formatted = formatWhatsAppNumber($customer['customer_phone']);
$shop_phone_formatted = formatWhatsAppNumber($customer['shop_phone']);

$whatsapp_message = "مرحباً، أنا العميل " . $customer['customer_name'] . " (رقم الدور #" . $customer['queue_number'] . ")، أريد الاستفسار عن موعدي";
$whatsapp_link = "https://wa.me/" . $customer_phone_formatted . "?text=" . urlencode($whatsapp_message);

// ========== 8. رسالة واتساب منسقة بشكل صحيح ==========
$share_message_text = "🪒 *بطاقة حجز العميل " . $customer['customer_name'] . "*\n\n";
$share_message_text .= "🎫 *رقم الدور:* #" . $customer['queue_number'] . "\n";
$share_message_text .= "📅 *التاريخ:* " . date('Y-m-d', strtotime($customer['appointment_date'])) . "\n";
$share_message_text .= "⏰ *الوقت:* " . date('h:i A', strtotime($customer['appointment_time'])) . "\n\n";
$share_message_text .= "📍 *الصالون:* " . $customer['shop_name'] . "\n";
$share_message_text .= "📞 *للتواصل:* " . $customer['shop_phone'] . "\n\n";
$share_message_text .= "شكراً لثقتك بنا 🙏";

$share_whatsapp_link = "https://wa.me/" . $customer_phone_formatted . "?text=" . urlencode($share_message_text);
$contact_whatsapp_link = "https://wa.me/" . $shop_phone_formatted . "?text=" . urlencode("مرحباً، أريد الاستفسار عن خدمات صالونكم");

// ========== إضافة شرط iOS ==========
$is_ios = strpos($_SERVER['HTTP_USER_AGENT'], 'iPhone') !== false || 
          strpos($_SERVER['HTTP_USER_AGENT'], 'iPad') !== false || 
          strpos($_SERVER['HTTP_USER_AGENT'], 'iPod') !== false;
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes, viewport-fit=cover">
    <meta name="theme-color" content="#4F46E5">
    <title>بطاقة حجز - <?php echo htmlspecialchars($customer['customer_name']); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Tajawal', 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 16px;
        }
        .card {
            max-width: 100%;
            width: 100%;
            max-width: 500px;
            background: white;
            border-radius: 28px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            animation: fadeInUp 0.5s ease;
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .card-header {
            background: linear-gradient(135deg, #4F46E5 0%, #7C3AED 100%);
            color: white;
            padding: 24px 20px;
            text-align: center;
            position: relative;
        }
        .card-header h1 { font-size: 22px; margin-bottom: 5px; }
        .card-header p { font-size: 11px; opacity: 0.9; }
        .card-header .shop-name {
            font-size: 16px;
            font-weight: bold;
            margin-top: 10px;
            padding: 6px 12px;
            background: rgba(255,255,255,0.2);
            display: inline-block;
            border-radius: 50px;
        }
        .queue-number {
            position: absolute;
            top: 12px;
            left: 12px;
            background: white;
            color: #4F46E5;
            font-size: 18px;
            font-weight: bold;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }
        .queue-number i { font-size: 16px; margin-left: 4px; }
        .card-body { padding: 20px; }
        .info-row {
            display: flex;
            align-items: flex-start;
            padding: 10px 0;
            border-bottom: 1px solid #e5e7eb;
            flex-wrap: wrap;
        }
        .info-icon { width: 36px; color: #4F46E5; font-size: 16px; text-align: center; }
        .info-label { width: 90px; font-weight: bold; color: #6b7280; font-size: 13px; }
        .info-value { flex: 1; color: #1f2937; font-weight: 500; font-size: 14px; word-break: break-word; }
        .qr-section {
            text-align: center;
            padding: 16px 0;
            border-top: 2px dashed #e5e7eb;
            border-bottom: 2px dashed #e5e7eb;
            margin: 16px 0;
        }
        .qr-section img { width: 130px; height: 130px; margin: 10px auto; border: 1px solid #e5e7eb; border-radius: 15px; padding: 8px; }
        .qr-section p { font-size: 11px; color: #6b7280; margin-top: 8px; }
        .status-badge { display: inline-block; padding: 4px 12px; border-radius: 50px; font-size: 11px; font-weight: bold; }
        .status-waiting { background: #fef3c7; color: #d97706; }
        .status-completed { background: #d1fae5; color: #059669; }
        .status-skipped { background: #fee2e2; color: #dc2626; }
        .card-footer { background: #f9fafb; padding: 16px; text-align: center; }
        .btn-group { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin-bottom: 12px; }
        .btn {
            padding: 10px 18px;
            border: none;
            border-radius: 50px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .btn-save { background: #10b981; color: white; }
        .btn-share { background: #25D366; color: white; }
        .btn-print { background: #4F46E5; color: white; }
        .btn-close { background: #6b7280; color: white; }
        .btn-save:hover, .btn-share:hover, .btn-print:hover { transform: translateY(-2px); }
        @media print { .btn-group, .btn { display: none; } }
        @media (max-width: 400px) {
            body { padding: 12px; }
            .card-body { padding: 16px; }
            .info-label { width: 80px; font-size: 12px; }
            .info-value { font-size: 13px; }
            .btn { padding: 8px 14px; font-size: 12px; }
        }
        .security-notice {
            background: #fee2e2;
            color: #dc2626;
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 11px;
            text-align: center;
            margin-top: 12px;
        }
        .share-note { font-size: 10px; color: #9ca3af; margin-top: 12px; text-align: center; }
        .toast {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            background: #333;
            color: white;
            padding: 10px 20px;
            border-radius: 50px;
            font-size: 14px;
            z-index: 1000;
            animation: fadeInUp 0.3s ease;
        }
        .loader-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.7);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 2000;
            flex-direction: column;
            gap: 15px;
        }
        .loader-spinner {
            width: 50px;
            height: 50px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #4F46E5;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .loader-text { color: white; font-size: 14px; }
        /* شرط iOS - إخفاء زر التقاط صورة تلقائي */
        .ios-hide {
            display: none;
        }
    </style>
</head>
<body>
    <div class="card" id="bookingCard">
        <div class="card-header">
            <div class="queue-number">
                <i class="fas fa-ticket-alt"></i> <?php echo $customer['queue_number']; ?>
            </div>
            <i class="fas fa-cut" style="font-size: 32px; margin-bottom: 8px;"></i>
            <h1>بطاقة الحجز</h1>
            <p>تأكيد حجزك في صالوننا</p>
            <div class="shop-name">
                <i class="fas fa-store"></i> <?php echo htmlspecialchars($customer['shop_name']); ?>
            </div>
        </div>
        
        <div class="card-body">
            <div class="info-row">
                <div class="info-icon"><i class="fas fa-user"></i></div>
                <div class="info-label">اسم العميل:</div>
                <div class="info-value"><?php echo htmlspecialchars($customer['customer_name']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-icon"><i class="fas fa-phone"></i></div>
                <div class="info-label">رقم الهاتف:</div>
                <div class="info-value"><?php echo htmlspecialchars($customer['customer_phone']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-icon"><i class="fas fa-hashtag"></i></div>
                <div class="info-label">رقم الدور:</div>
                <div class="info-value"><strong style="font-size: 20px; color: #4F46E5;">#<?php echo $customer['queue_number']; ?></strong></div>
            </div>
            <div class="info-row">
                <div class="info-icon"><i class="fas fa-calendar"></i></div>
                <div class="info-label">تاريخ الحجز:</div>
                <div class="info-value"><?php echo date('Y-m-d', strtotime($customer['appointment_date'])); ?> <span style="color: #6b7280;">(<?php echo getArabicDay($customer['appointment_date']); ?>)</span></div>
            </div>
            <div class="info-row">
                <div class="info-icon"><i class="fas fa-clock"></i></div>
                <div class="info-label">وقت الحجز:</div>
                <div class="info-value"><?php echo date('h:i A', strtotime($customer['appointment_time'])); ?></div>
            </div>
            <div class="info-row">
                <div class="info-icon"><i class="fas fa-info-circle"></i></div>
                <div class="info-label">الحالة:</div>
                <div class="info-value">
                    <span class="status-badge status-<?php echo $customer['status']; ?>">
                        <?php echo $status_text[$customer['status']]; ?>
                    </span>
                </div>
            </div>
            <?php if ($customer['total_amount'] > 0): ?>
            <div class="info-row">
                <div class="info-icon"><i class="fas fa-money-bill"></i></div>
                <div class="info-label">المبلغ المدفوع:</div>
                <div class="info-value"><strong style="color: #10b981;"><?php echo number_format($customer['total_amount']); ?> ج.م</strong></div>
            </div>
            <?php endif; ?>
            <div class="info-row">
                <div class="info-icon"><i class="fas fa-map-marker-alt"></i></div>
                <div class="info-label">عنوان الصالون:</div>
                <div class="info-value"><?php echo htmlspecialchars($customer['address'] ?? 'لم يتم تحديد عنوان'); ?></div>
            </div>
            <div class="info-row">
                <div class="info-icon"><i class="fas fa-phone-alt"></i></div>
                <div class="info-label">للتواصل:</div>
                <div class="info-value">
                    <?php echo htmlspecialchars($customer['shop_phone']); ?>
                    <a href="<?php echo $contact_whatsapp_link; ?>" target="_blank" style="color: #25D366; margin-right: 8px;">
                        <i class="fab fa-whatsapp"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <div class="card-footer">
            <div class="btn-group">
                <!-- زر التقاط صورة تلقائي - يظهر فقط على Android وليس iOS -->
                <button onclick="takeAutoScreenshot()" class="btn btn-save" id="saveBtn" <?php if($is_ios) echo 'style="display:none;"'; ?>>
                    <i class="fas fa-camera"></i> التقاط صورة تلقائي
                </button>
                <a href="<?php echo $share_whatsapp_link; ?>" class="btn btn-share" id="shareBtn" target="_blank">
                    <i class="fab fa-whatsapp"></i> إرسال عبر واتساب
                </a>
                <button onclick="window.print()" class="btn btn-print">
                    <i class="fas fa-print"></i> طباعة
                </button>
                <button onclick="window.close()" class="btn btn-close">
                    <i class="fas fa-times"></i> إغلاق
                </button>
            </div>
            <div class="share-note" <?php if($is_ios) echo 'style="display:none;"'; ?>>
                <i class="fas fa-mobile-alt"></i> اضغط "التقاط صورة تلقائي" لحفظ البطاقة مباشرة في المعرض
            </div>
            <!-- تعليمات بديلة لأجهزة iOS -->
            <div class="share-note" <?php if(!$is_ios) echo 'style="display:none;"'; ?>>
                <i class="fab fa-apple"></i> على iPhone: استخدم زر "إرسال عبر واتساب" ثم احفظ الصورة
            </div>
            <div class="security-notice">
                <i class="fas fa-shield-alt"></i> هذه البطاقة خاصة بالعميل <?php echo htmlspecialchars($customer['customer_name']); ?>
            </div>
        </div>
    </div>
    
    <script>
        // كشف نظام iOS في JavaScript أيضًا
        var isIOS = /iPhone|iPad|iPod/i.test(navigator.userAgent);
        
        function showToast(message, isSuccess = true) {
            const toast = document.createElement('div');
            toast.className = 'toast';
            toast.innerHTML = (isSuccess ? '✅ ' : '⚠️ ') + message;
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 3000);
        }
        
        function showLoader(message = 'جاري التقاط الصورة...') {
            const loader = document.createElement('div');
            loader.id = 'loaderOverlay';
            loader.className = 'loader-overlay';
            loader.innerHTML = `
                <div class="loader-spinner"></div>
                <div class="loader-text">${message}</div>
            `;
            document.body.appendChild(loader);
        }
        
        function hideLoader() {
            const loader = document.getElementById('loaderOverlay');
            if (loader) loader.remove();
        }
        
        // دالة التقاط صورة تلقائية للكرت بالكامل (تعمل فقط على Android)
        async function takeAutoScreenshot() {
            // إذا كان الجهاز iOS، لا تفعل شيئاً
            if (isIOS) {
                showToast('هذه الميزة متاحة فقط على أجهزة Android', false);
                return;
            }
            
            const card = document.getElementById('bookingCard');
            const saveBtn = document.getElementById('saveBtn');
            
            saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري التصوير...';
            saveBtn.disabled = true;
            showLoader('جاري التقاط الصورة...');
            
            try {
                // انتظار تحميل الصور
                const images = card.querySelectorAll('img');
                for (const img of images) {
                    if (!img.complete) {
                        await new Promise(resolve => {
                            img.onload = resolve;
                            img.onerror = resolve;
                        });
                    }
                }
                
                // التقاط صورة للكرت
                const canvas = await html2canvas(card, {
                    scale: 2.5,
                    backgroundColor: '#ffffff',
                    logging: false,
                    useCORS: false,
                    allowTaint: true
                });
                
                hideLoader();
                
                // تحويل canvas إلى blob
                const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
                const imageUrl = URL.createObjectURL(blob);
                
                // محاولة حفظ الصورة مباشرة في المعرض
                if (navigator.share && navigator.canShare) {
                    const file = new File([blob], 'booking_card_<?php echo $customer['queue_number']; ?>.png', { type: 'image/png' });
                    if (navigator.canShare({ files: [file] })) {
                        await navigator.share({
                            title: 'بطاقة حجز',
                            text: 'بطاقة حجز العميل <?php echo addslashes($customer['customer_name']); ?>',
                            files: [file]
                        });
                        showToast('تم حفظ الصورة في المعرض!', true);
                        URL.revokeObjectURL(imageUrl);
                        return;
                    }
                }
                
                // طريقة بديلة: فتح الصورة في نافذة جديدة للضغط الطويل
                const newWindow = window.open();
                if (newWindow) {
                    newWindow.document.write(`
                        <!DOCTYPE html>
                        <html dir="rtl">
                        <head>
                            <meta name="viewport" content="width=device-width, initial-scale=1.0">
                            <title>حفظ الصورة</title>
                            <style>
                                body { margin: 0; display: flex; justify-content: center; align-items: center; min-height: 100vh; background: #000; flex-direction: column; font-family: sans-serif; padding: 20px; }
                                img { max-width: 100%; height: auto; border-radius: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); }
                                .instruction { color: white; margin-top: 20px; text-align: center; font-size: 14px; background: rgba(255,255,255,0.2); padding: 12px 20px; border-radius: 50px; }
                                .close-btn { margin-top: 20px; background: #4F46E5; color: white; border: none; padding: 10px 20px; border-radius: 50px; cursor: pointer; font-size: 14px; }
                            </style>
                        </head>
                        <body>
                            <img src="${imageUrl}" alt="بطاقة الحجز" />
                            <div class="instruction">📸 اضغط مع الاستمرار على الصورة<br>اختر "حفظ الصورة" لحفظها في المعرض</div>
                            <button class="close-btn" onclick="window.close()">إغلاق</button>
                        </body>
                        </html>
                    `);
                    showToast('تم فتح الصورة - اضغط مع الاستمرار لحفظها', true);
                } else {
                    // إذا منع المتصفح النوافذ المنبثقة
                    const link = document.createElement('a');
                    link.href = imageUrl;
                    link.download = 'booking_card_<?php echo $customer['queue_number']; ?>.png';
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    URL.revokeObjectURL(imageUrl);
                    showToast('تم حفظ الصورة في مجلد التحميلات', true);
                }
                
            } catch (error) {
                console.error('خطأ:', error);
                hideLoader();
                showToast('حدث خطأ: ' + (error.message || 'فشل التقاط الصورة'), false);
            } finally {
                saveBtn.innerHTML = '<i class="fas fa-camera"></i> التقاط صورة تلقائي';
                saveBtn.disabled = false;
            }
        }
    </script>
</body>
</html>