<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

require_login();
$user = get_logged_in_user($pdo);

if (!$user) {
    redirect('login.php');
}

// Get all subscription packages
$stmt = $pdo->prepare("SELECT * FROM subscriptions ORDER BY price ASC");
$stmt->execute();
$packages = $stmt->fetchAll();

// Get current subscription
$current_subscription = get_subscription_status($pdo, $user['id']);

$message = '';
if (isset($_SESSION['subscription_message'])) {
    $message = $_SESSION['subscription_message'];
    unset($_SESSION['subscription_message']);
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الاشتراكات - رتل معي</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/animations.css">
    <style>
        .subscription-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 3rem 2rem;
        }
        
        .pricing-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .pricing-header h1 {
            font-size: 3rem;
            font-weight: 800;
            color: var(--dark-blue);
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #2D3E50 0%, #4A6FA5 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .pricing-header p {
            font-size: 1.2rem;
            color: var(--text-light);
            line-height: 1.8;
            white-space: pre-line;
        }
        
        .billing-toggle-container {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 1rem;
            margin-bottom: 3rem;
            flex-wrap: wrap;
        }
        
        .billing-toggle {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .toggle-switch {
            position: relative;
            width: 60px;
            height: 32px;
            background-color: var(--dark-beige);
            border-radius: 16px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        
        .toggle-switch.active {
            background-color: var(--primary-green);
        }
        
        .toggle-slider {
            position: absolute;
            top: 4px;
            right: 4px;
            width: 24px;
            height: 24px;
            background-color: white;
            border-radius: 50%;
            transition: transform 0.3s ease;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }
        
        .toggle-switch.active .toggle-slider {
            transform: translateX(-28px);
        }
        
        .billing-label {
            font-weight: 600;
            color: var(--text-dark);
        }
        
        .billing-label .save-badge {
            color: var(--primary-green);
            margin-right: 0.5rem;
        }
        
        .packages-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
            position: relative;
        }
        
        .package-card {
            background-color: var(--white);
            border-radius: 24px;
            border: 1px solid var(--dark-beige);
            padding: 2rem;
            box-shadow: 0 4px 15px var(--shadow);
            text-align: center;
            transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: center;
            opacity: 0;
            transform: translateY(50px);
            overflow: hidden;
        }
        
        .package-card.animate-in {
            opacity: 1;
            transform: translateY(0);
        }
        
        .package-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
        }
        
        .package-card.popular {
            border: 2px solid var(--primary-green);
            transform: translateY(-20px) scale(1.05);
            z-index: 10;
        }
        
        .package-card.popular.animate-in {
            transform: translateY(-20px) scale(1.05);
        }
        
        .package-card:not(.popular) {
            z-index: 0;
        }
        
        .popular-badge {
            position: absolute;
            top: 0;
            right: 0;
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--secondary-green) 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 0 24px 0 24px;
            font-size: 0.875rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.25rem;
            z-index: 1;
            overflow: hidden;
        }
        
        .popular-badge svg {
            width: 16px;
            height: 16px;
            fill: currentColor;
        }
        
        .current-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background-color: var(--secondary-green);
            color: var(--white);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .package-name {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-light);
            margin-bottom: 1.5rem;
        }
        
        .package-price-container {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .package-price {
            font-size: 3rem;
            font-weight: 700;
            color: var(--dark-blue);
            font-variant-numeric: tabular-nums;
            transition: all 0.5s ease;
        }
        
        .package-period {
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-light);
        }
        
        .package-billing-info {
            font-size: 0.75rem;
            color: var(--text-light);
            margin-bottom: 1.5rem;
        }
        
        .package-features {
            text-align: right;
            margin: 1.5rem 0;
            flex: 1;
        }
        
        .package-features ul {
            list-style: none;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .package-features li {
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
            color: var(--text-dark);
            text-align: right;
        }
        
        .package-features li svg {
            width: 16px;
            height: 16px;
            color: var(--primary-green);
            margin-top: 0.25rem;
            flex-shrink: 0;
        }
        
        .subscribe-btn {
            width: 100%;
            padding: 1rem;
            margin-top: 1rem;
            border-radius: 12px;
            font-size: 1.125rem;
            font-weight: 600;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .subscribe-btn.popular {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--secondary-green) 100%);
            color: white;
            border: none;
        }
        
        .subscribe-btn:not(.popular) {
            background: var(--white);
            color: var(--dark-blue);
            border: 2px solid var(--dark-beige);
        }
        
        .subscribe-btn:not(.popular):hover {
            border-color: var(--primary-green);
            background: var(--primary-green);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(45, 80, 22, 0.3);
        }
        
        .subscribe-btn.popular:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(45, 80, 22, 0.4);
        }
        
        .package-description {
            margin-top: 1rem;
            font-size: 0.75rem;
            color: var(--text-light);
            line-height: 1.5;
        }
        
        .payment-form {
            background-color: var(--white);
            border-radius: 15px;
            padding: 2rem;
            margin-top: 2rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            display: none;
        }
        
        .payment-form.active {
            display: block;
        }
        
        @media (max-width: 968px) {
            .packages-grid {
                grid-template-columns: 1fr;
            }
            
            .package-card.popular {
                transform: translateY(0) scale(1);
            }
            
            .package-card.popular.animate-in {
                transform: translateY(0) scale(1);
            }
            
            .pricing-header h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-header">
        <div class="header-left">
            <a href="dashboard.php" class="brand">
                <img src="assets/logo.svg" alt="رتل معي" class="brand-logo">
                <span class="brand-name"><?php echo $user['user_type'] === 'teacher' ? 'لوحة المعلم' : 'لوحة الطالب'; ?></span>
            </a>
        </div>
        <div class="header-center">
            <nav class="header-nav">
                <a href="dashboard.php" class="nav-link">الرئيسية</a>
                <?php if ($user['user_type'] === 'teacher'): ?>
                    <a href="recitation.php?view=students" class="nav-link">الطلبة</a>
                    <a href="groups.php" class="nav-link">المجموعات</a>
                    <a href="progress.php?view=reports" class="nav-link">التقارير</a>
                <?php else: ?>
                    <a href="recitation.php" class="nav-link">التلاوة</a>
                    <a href="progress.php" class="nav-link">التقدم</a>
                    <a href="my_groups.php" class="nav-link">مجموعاتي</a>
                    <a href="resources.php" class="nav-link">الموارد</a>
                <?php endif; ?>
            </nav>
        </div>
        <div class="header-right">
            <div class="notifications-container" style="position: relative; z-index: 1002;">
                <button class="icon-btn bell-icon" id="notificationsBtn" title="الإشعارات" aria-label="الإشعارات"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0v5l2 2H4l2-2V8"/><path d="M10 21h4"/></svg></button>
                <div class="notifications-dropdown" id="notificationsDropdown">
                    <div class="notifications-header">الإشعارات</div>
                    <div class="notifications-list" id="notificationsList">
                        <div class="notification-item">لا توجد إشعارات جديدة</div>
                    </div>
                </div>
            </div>
            <div class="user-menu-container">
                <button class="icon-btn user-icon" id="userMenuBtn" title="الملف الشخصي" aria-label="الملف الشخصي"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M5 20c0-4 3-7 7-7s7 3 7 7"/></svg></button>
                <div class="user-menu-dropdown" id="userMenuDropdown">
                    <a href="dashboard.php" class="dropdown-item">الملف الشخصي</a>
                    <a href="subscription.php" class="dropdown-item">الاشتراكات</a>
                    <a href="includes/auth.php?logout=1" class="dropdown-item logout-link">تسجيل الخروج</a>
                </div>
            </div>
            <a href="includes/auth.php?logout=1" class="logout-btn" title="تسجيل الخروج" onclick="return confirm('هل أنت متأكد من تسجيل الخروج؟')" aria-label="تسجيل الخروج"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M19 21V3"/></svg></a>
        </div>
    </div>
    
    <div class="subscription-container">
        <div class="pricing-header">
            <h1>أسعار بسيطة وشفافة</h1>
            <p>اختر الباقة التي تناسبك
جميع الباقات تشمل الوصول إلى منصتنا وأدوات التصحيح والدعم المخصص.</p>
        </div>
        
        <?php 
        // Check if subscription is required
        $subscription_required = isset($_GET['required']) || isset($_SESSION['subscription_required']);
        if ($subscription_required) {
            unset($_SESSION['subscription_required']);
        }
        ?>
        
        <?php if ($subscription_required): ?>
            <div class="alert alert-error" style="background: #f8d7da; color: #721c24; border: 2px solid #f5c6cb; padding: 1.5rem; border-radius: 10px; margin-bottom: 2rem; text-align: center;">
                <h3 style="margin-bottom: 0.5rem; color: #721c24;">⚠️ انتهت فترة التجربة</h3>
                <p style="font-size: 1.1rem; font-weight: 600; margin: 0;">
                    يجب الاشتراك في إحدى الباقات للمتابعة في استخدام المنصة
                </p>
            </div>
        <?php endif; ?>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo strpos($message, 'نجاح') !== false ? 'success' : 'info'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <div class="billing-toggle-container">
            <label class="billing-toggle">
                <span class="billing-label">الدفع الشهري</span>
                <div class="toggle-switch" id="billingToggle">
                    <div class="toggle-slider"></div>
                </div>
                <span class="billing-label">الدفع السنوي <span class="save-badge">(وفر 20%)</span></span>
            </label>
        </div>
        
        <div class="packages-grid" id="packagesGrid">
            <?php 
            foreach ($packages as $index => $package): 
                $is_current = $current_subscription && $current_subscription['subscription_id'] == $package['id'];
                $is_popular = $index === 1; // Middle package is popular
                
                // Calculate monthly equivalent price and yearly price
                // Convert package price to monthly equivalent
                if ($package['duration_days'] == 30) {
                    // Monthly package
                    $monthly_equivalent = $package['price'];
                    $yearly_price = $monthly_equivalent * 12 * 0.8; // 20% discount for yearly
                } elseif ($package['duration_days'] == 90) {
                    // Quarterly package (3 months)
                    $monthly_equivalent = $package['price'] / 3; // Price per month
                    $yearly_price = $monthly_equivalent * 12 * 0.8; // 20% discount for yearly
                } else {
                    // Yearly package (365 days)
                    $monthly_equivalent = $package['price'] / 12; // Price per month
                    $yearly_price = $package['price'] * 0.8; // 20% discount for yearly
                }
                
                // Round to 2 decimal places
                $monthly_equivalent = round($monthly_equivalent, 2);
                $yearly_price = round($yearly_price, 2);
                
                // Determine period text for display
                $durations = [
                    30 => 'شهر',
                    90 => '3 أشهر',
                    365 => 'سنة'
                ];
                $period_text = $durations[$package['duration_days']] ?? 'شهر';
            ?>
            <div class="package-card <?php echo $is_popular ? 'popular' : ''; ?>" data-index="<?php echo $index; ?>" data-package-id="<?php echo $package['id']; ?>">
                <?php if ($is_popular): ?>
                    <div class="popular-badge">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                        </svg>
                        <span>الأكثر شعبية</span>
                    </div>
                <?php endif; ?>
                
                <?php if ($is_current): ?>
                    <span class="current-badge">اشتراكك الحالي</span>
                <?php endif; ?>
                
                <div class="package-name"><?php echo htmlspecialchars($package['name_ar']); ?></div>
                
                <div class="package-price-container">
                    <span class="package-price" data-monthly="<?php echo number_format($monthly_equivalent, 0, '.', ','); ?>" data-yearly="<?php echo number_format($yearly_price, 0, '.', ','); ?>">
                        <?php echo number_format($monthly_equivalent, 0, '.', ','); ?>
                    </span>
                    <span class="package-period">/ شهر</span>
                </div>
                
                <p class="package-billing-info" data-monthly="الدفع شهرياً" data-yearly="الدفع سنوياً">الدفع شهرياً</p>
                
                <div class="package-features">
                    <?php if ($package['features']): ?>
                        <ul>
                            <?php 
                            $features = explode(',', $package['features']);
                            foreach ($features as $feature): 
                            ?>
                                <li>
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                    <span><?php echo htmlspecialchars(trim($feature)); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
                
                <hr style="width: 100%; border: none; border-top: 1px solid var(--dark-beige); margin: 1rem 0;">
                
                <?php if (!$is_current): ?>
                    <button class="subscribe-btn <?php echo $is_popular ? 'popular' : ''; ?>" 
                            data-package-id="<?php echo $package['id']; ?>"
                            data-package-name="<?php echo htmlspecialchars($package['name_ar']); ?>"
                            data-monthly-price="<?php echo $monthly_equivalent; ?>"
                            data-yearly-price="<?php echo $yearly_price; ?>"
                            data-package-price="<?php echo $package['price']; ?>"
                            data-duration-days="<?php echo $package['duration_days']; ?>"
                            onclick="handleSubscribe(this)">
                        اشترك الآن
                    </button>
                <?php else: ?>
                    <button class="subscribe-btn" disabled style="opacity: 0.6; cursor: not-allowed;">
                        مشترك حالياً
                    </button>
                <?php endif; ?>
                
                <p class="package-description">
                    <?php 
                    if ($package['duration_days'] == 30) {
                        echo 'يتم تجديد الاشتراك شهرياً';
                    } elseif ($package['duration_days'] == 90) {
                        echo 'يتم تجديد الاشتراك كل 3 أشهر';
                    } else {
                        echo 'يتم تجديد الاشتراك سنوياً';
                    }
                    ?>
                </p>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div id="paymentForm" class="payment-form">
            <h2 style="margin-bottom: 1.5rem; color: var(--dark-blue);">تفعيل الاشتراك</h2>
            <form method="POST" action="api/subscribe.php">
                <input type="hidden" id="subscription_id" name="subscription_id" value="">
                
                <div class="form-group">
                    <label class="form-label">الباقة المختارة</label>
                    <div id="selectedPackage" style="padding: 1rem; background-color: var(--cream-bg); border-radius: 10px; font-weight: 600;"></div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">طريقة الدفع (تجريبي)</label>
                    <select name="payment_method" class="form-select" required>
                        <option value="mock">دفع تجريبي (لا يوجد دفع حقيقي)</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">رقم البطاقة (تجريبي)</label>
                    <input type="text" name="card_number" class="form-input" placeholder="1234 5678 9012 3456" 
                           pattern="[0-9\s]{13,19}" required>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label class="form-label">تاريخ الانتهاء</label>
                        <input type="text" name="expiry" class="form-input" placeholder="MM/YY" 
                               pattern="[0-9]{2}/[0-9]{2}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">CVV</label>
                        <input type="text" name="cvv" class="form-input" placeholder="123" 
                               pattern="[0-9]{3}" required>
                    </div>
                </div>
                
                <div class="alert alert-info" style="margin-bottom: 1rem;">
                    <strong>ملاحظة:</strong> هذا نظام دفع تجريبي. لن يتم خصم أي مبلغ حقيقي من بطاقتك.
                </div>
                
                <div style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary btn-large" style="flex: 1;">تأكيد الاشتراك</button>
                    <button type="button" class="btn btn-outline btn-large" onclick="hidePaymentForm()" style="flex: 1;">إلغاء</button>
                </div>
            </form>
        </div>
        
        <div style="text-align: center; margin-top: 3rem; padding: 1.5rem; background-color: var(--cream-bg); border-radius: 10px;">
            <p style="color: var(--text-light);">
                سيتم تفعيل اشتراكك خلال 24 ساعة من تأكيد الدفع
            </p>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.2/dist/confetti.browser.min.js"></script>
    <script>
        let isYearly = false;
        
        // Initialize animations
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.package-card');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.classList.add('animate-in');
                }, index * 200);
            });
            
            // Setup billing toggle
            const toggle = document.getElementById('billingToggle');
            if (toggle) {
                toggle.addEventListener('click', function() {
                    isYearly = !isYearly;
                    toggle.classList.toggle('active', isYearly);
                    updatePrices();
                    
                    // Confetti effect when switching to yearly
                    if (isYearly) {
                        const rect = toggle.getBoundingClientRect();
                        const x = rect.left + rect.width / 2;
                        const y = rect.top + rect.height / 2;
                        
                        confetti({
                            particleCount: 50,
                            spread: 60,
                            origin: {
                                x: x / window.innerWidth,
                                y: y / window.innerHeight,
                            },
                            colors: [
                                '#2d5016',
                                '#4a7c2a',
                                '#6b9c3d',
                                '#8B6F47'
                            ],
                            ticks: 200,
                            gravity: 1.2,
                            decay: 0.94,
                            startVelocity: 30,
                            shapes: ['circle'],
                        });
                    }
                });
            }
        });
        
        function updatePrices() {
            const priceElements = document.querySelectorAll('.package-price');
            const billingInfoElements = document.querySelectorAll('.package-billing-info');
            const periodElements = document.querySelectorAll('.package-period');
            
            priceElements.forEach((el, index) => {
                const monthlyPrice = parseFloat(el.getAttribute('data-monthly'));
                const yearlyPrice = parseFloat(el.getAttribute('data-yearly'));
                
                if (isYearly) {
                    const currentValue = parseFloat(el.textContent.replace(/[^\d.]/g, '')) || monthlyPrice;
                    animateValue(el, currentValue, yearlyPrice, 500);
                } else {
                    const currentValue = parseFloat(el.textContent.replace(/[^\d.]/g, '')) || yearlyPrice;
                    animateValue(el, currentValue, monthlyPrice, 500);
                }
            });
            
            billingInfoElements.forEach(el => {
                const monthlyText = el.getAttribute('data-monthly');
                const yearlyText = el.getAttribute('data-yearly');
                el.textContent = isYearly ? yearlyText : monthlyText;
            });
            
            // Update period text
            periodElements.forEach(el => {
                el.textContent = isYearly ? '/ سنة' : '/ شهر';
            });
        }
        
        function animateValue(element, start, end, duration) {
            const startTime = performance.now();
            const startValue = start;
            
            function update(currentTime) {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                
                // Easing function (ease-out)
                const easeOut = 1 - Math.pow(1 - progress, 3);
                const current = startValue + (end - startValue) * easeOut;
                
                // Format number with commas, no decimals for display
                element.textContent = Math.round(current).toLocaleString('en-US');
                
                if (progress < 1) {
                    requestAnimationFrame(update);
                } else {
                    element.textContent = Math.round(end).toLocaleString('en-US');
                }
            }
            
            requestAnimationFrame(update);
        }
        
        function handleSubscribe(button) {
            const subscriptionId = button.getAttribute('data-package-id');
            const packageName = button.getAttribute('data-package-name');
            const durationDays = parseInt(button.getAttribute('data-duration-days'));
            const packagePrice = parseFloat(button.getAttribute('data-package-price'));
            const monthlyEquivalent = parseFloat(button.getAttribute('data-monthly-price'));
            const yearlyPrice = parseFloat(button.getAttribute('data-yearly-price'));
            
            // Calculate the actual price to charge based on billing period
            let priceToCharge;
            if (isYearly) {
                // For yearly billing, charge the yearly price
                priceToCharge = yearlyPrice;
            } else {
                // For monthly billing, charge the package price (which may be monthly, quarterly, or yearly)
                priceToCharge = packagePrice;
            }
            
            showPaymentForm(subscriptionId, packageName, priceToCharge);
        }
        
        function showPaymentForm(subscriptionId, packageName, price) {
            document.getElementById('subscription_id').value = subscriptionId;
            const formattedPrice = price.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('selectedPackage').textContent = packageName + ' - ' + formattedPrice + ' دج';
            document.getElementById('paymentForm').classList.add('active');
            document.getElementById('paymentForm').scrollIntoView({ behavior: 'smooth' });
        }
        
        function hidePaymentForm() {
            document.getElementById('paymentForm').classList.remove('active');
        }
    </script>
    <script src="assets/js/main.js"></script>
    <script src="assets/js/dashboard.js"></script>
</body>
</html>

