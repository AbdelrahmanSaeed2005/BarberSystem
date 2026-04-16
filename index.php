<?php
/**
 * الصفحة الرئيسية — BarberFlow (SEO + أداء)
 */
define('CSP_PROFILE', 'public');
require_once __DIR__ . '/config/config.php';

$page_meta = getPageMeta('home');
$canonical = $page_meta['canonical'] ?? BASE_URL;
$ogImage = rtrim(BASE_URL, '/') . '/assets/images/og-image.jpg';

ob_start();

$jsonLd = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'SoftwareApplication',
            'name' => 'BarberFlow',
            'operatingSystem' => 'Web',
            'applicationCategory' => 'BusinessApplication',
            'description' => $page_meta['description'],
            'offers' => [
                '@type' => 'Offer',
                'price' => (string) SUBSCRIPTION_PRICE,
                'priceCurrency' => 'EGP',
                'availability' => 'https://schema.org/OnlineOnly',
                'validFrom' => date('Y-m-d'),
            ],
        ],
        [
            '@type' => 'Organization',
            'name' => 'BarberFlow',
            'url' => $canonical,
            'logo' => $ogImage,
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'telephone' => '+201099319899',
                'contactType' => 'customer service',
                'availableLanguage' => ['ar', 'Arabic'],
            ],
        ],
        [
            '@type' => 'WebSite',
            'name' => 'BarberFlow',
            'url' => $canonical,
            'potentialAction' => [
                '@type' => 'RegisterAction',
                'target' => rtrim(BASE_URL, '/') . '/register.php',
            ],
        ],
    ],
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl" class="">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">

    <title><?php echo htmlspecialchars($page_meta['title'] ?? 'BarberFlow'); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($page_meta['description']); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($page_meta['keywords']); ?>">
    <meta name="author" content="BarberFlow">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="<?php echo htmlspecialchars($canonical); ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" href="<?php echo htmlspecialchars(BASE_URL . '/assets/css/landing.min.css'); ?>" as="style">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(BASE_URL . '/assets/css/landing.min.css'); ?>">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700&display=swap" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700&display=swap"></noscript>

    <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars(BASE_URL . '/favicon.ico'); ?>">

    <meta property="og:title" content="<?php echo htmlspecialchars($page_meta['title'] ?? 'BarberFlow'); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($page_meta['description']); ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo htmlspecialchars($canonical); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($ogImage); ?>">
    <meta property="og:locale" content="ar_EG">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($page_meta['title'] ?? 'BarberFlow'); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($page_meta['description']); ?>">

    <script type="application/ld+json"><?php echo json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
</head>
<body>
    <div class="theme-bar">
        <button type="button" id="themeLanding" aria-label="تبديل الوضع الداكن">وضع داكن</button>
    </div>

    <a href="https://wa.me/201099319899?text=%D8%A7%D9%84%D8%B3%D9%84%D8%A7%D9%85%20%D8%B9%D9%84%D9%8A%D9%83%D9%85%20%D8%A3%D8%B1%D9%8A%D8%AF%20%D8%A7%D9%84%D8%A7%D8%B3%D8%AA%D9%81%D8%B3%D8%A7%D8%B1%20%D8%B9%D9%86%20%D9%86%D8%B8%D8%A7%D9%85%20BarberFlow"
       class="whatsapp-float"
       target="_blank"
       rel="noopener noreferrer"
       aria-label="واتساب">
        <span aria-hidden="true">&#128222;</span>
    </a>

    <div class="container">
        <header class="header">
            <h1>BarberFlow | نظام إدارة صالونك</h1>
            <p>الحل الأمثل لإدارة حجوزات ومواعيد عملاء صالونك بكل احترافية</p>
            <div class="cta-buttons">
                <a href="<?php echo htmlspecialchars(BASE_URL . '/register.php'); ?>" class="btn btn-primary">ابدأ الآن </a>
                <a href="<?php echo htmlspecialchars(BASE_URL . '/login.php'); ?>" class="btn btn-secondary">تسجيل الدخول</a>
                <a href="https://wa.me/201099319899" class="btn btn-whatsapp" target="_blank" rel="noopener noreferrer">تواصل واتساب</a>
            </div>
        </header>

        <section class="features" aria-label="المميزات">
            <div class="feature-card">
                <div class="feature-icon" aria-hidden="true">&#128197;</div>
                <h3>إدارة الحجوزات</h3>
                <p>نظام متكامل لإدارة حجوزات العملاء مع تحديد الأوقات والأولويات</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon" aria-hidden="true">&#128176;</div>
                <h3>إدارة الفواتير</h3>
                <p>تتبع الإيرادات والفواتير مع تقارير مفصلة عن أرباحك اليومية</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon" aria-hidden="true">&#128274;</div>
                <h3>أمان عالي</h3>
                <p>جلسات آمنة، CSRF، وتخزين مؤقت للأداء</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon" aria-hidden="true">&#128202;</div>
                <h3>تقارير دقيقة</h3>
                <p>تقارير شاملة عن الأداء والإيرادات وتحليل البيانات</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon" aria-hidden="true">&#128241;</div>
                <h3>متجاوب مع الجوال</h3>
                <p>تصميم عصري يعمل بشكل مثالي على جميع الأجهزة</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon" aria-hidden="true">&#9889;</div>
                <h3>سرعة فائقة</h3>
                <p>ضغط Gzip/Brotli، تخزين مؤقت للأصول، وCSS محسّن</p>
            </div>
        </section>

        <section class="video-section" aria-label="فيديو تعريفي">
            <h2>شاهد الفيديو التعريفي للنظام</h2>
            <p>تعرف على كيفية استخدام النظام والاستفادة من جميع ميزاته</p>
            <div class="video-container">
                <iframe loading="lazy"
                        src="https://www.youtube.com/embed/your-video-id"
                        title="شرح نظام BarberFlow"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen></iframe>
            </div>
        </section>

        <section class="pricing" aria-label="الأسعار">
            <h2>خطط الأسعار</h2>
            <p>اختر الخطة المناسبة لصالونك</p>
            <div class="price-card">
                <h3>الاشتراك الشهري</h3>
                <div class="price"><?php echo (int) SUBSCRIPTION_PRICE; ?> جنيه</div>
                <p>شهرياً - شامل جميع الميزات</p>
                <p>✓ نظام إدارة الحجوزات</p>
                <p>✓ نظام الفواتير والتقارير</p>
                <p>✓ دعم فني على مدار الساعة</p>
                <p>✓ تحديثات مستمرة مجانية</p>
                <br>
                <a href="<?php echo htmlspecialchars(BASE_URL . '/register.php'); ?>" class="btn btn-primary">ابدأ الآن</a>
            </div>
        </section>

        <footer style="text-align: center; color: white; padding: 40px 0; margin-top: 50px;">
            <p>&copy; <?php echo date('Y'); ?> BarberFlow - جميع الحقوق محفوظة</p>
            <p style="margin-top: 10px;">
                <!-- <a href="<?php echo htmlspecialchars(BASE_URL . '/privacy.php'); ?>" style="color: white;">سياسة الخصوصية</a> | -->
                <!-- <a href="<?php echo htmlspecialchars(BASE_URL . '/terms.php'); ?>" style="color: white;">الشروط والأحكام</a> | -->
                <a href="https://wa.me/201099319899" style="color: white;" target="_blank" rel="noopener noreferrer">تواصل واتساب</a>
            </p>
        </footer>
    </div>

    <script src="<?php echo htmlspecialchars(BASE_URL . '/assets/js/landing.js'); ?>" defer></script>
</body>
</html>
<?php
ob_end_flush();
