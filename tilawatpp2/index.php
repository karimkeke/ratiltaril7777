<?php
require_once 'includes/config.php';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>رتل معي - منصة تعليم القرآن الكريم</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/animations.css">
    <style>
        .hero-section {
            background: linear-gradient(135deg, var(--cream-bg) 0%, var(--light-blue) 100%);
            padding: 4rem 2rem;
            min-height: 80vh;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        
        .hero-content {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: center;
        }
        
        .hero-text {
            z-index: 2;
        }
        
        .hero-title-main {
            font-size: 3.5rem;
            margin-bottom: 1.5rem;
            line-height: 1.3;
            font-weight: 900;
            font-family: 'Cairo', 'Tajawal', 'Amiri', serif;
            background: linear-gradient(135deg, #1a2a3a 0%, #2D3E50 50%, #4A6FA5 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.03em;
            text-shadow: 0 4px 12px rgba(45, 62, 80, 0.15);
            position: relative;
            animation: fadeInUp 1s ease-out;
        }
        
        .gooey-text-wrapper {
            display: inline-block;
            min-width: 250px;
            text-align: right;
            position: relative;
            vertical-align: baseline;
            margin-top: 0.5em;
        }
        
        .hero-title-gooey {
            font-size: 3.5rem;
            font-weight: 900;
            font-family: 'Cairo', 'Tajawal', 'Amiri', serif;
            background: linear-gradient(135deg, #1a2a3a 0%, #2D3E50 50%, #4A6FA5 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.03em;
            text-shadow: 0 4px 12px rgba(45, 62, 80, 0.15);
            white-space: nowrap;
        }
        
        @media (max-width: 968px) {
            .hero-title-gooey {
                font-size: 2.5rem;
            }
            
            .gooey-text-wrapper {
                min-width: 180px;
            }
        }
        
        .hero-title-main::after {
            content: '';
            position: absolute;
            bottom: -10px;
            right: 0;
            width: 100px;
            height: 4px;
            background: linear-gradient(90deg, transparent 0%, #7FA8D7 50%, transparent 100%);
            border-radius: 2px;
            opacity: 0.6;
        }
        
        .hero-subtitle-main {
            font-size: 1.6rem;
            color: #2D3E50;
            margin-bottom: 2.5rem;
            line-height: 2.2;
            font-family: 'Amiri', 'Scheherazade New', 'Cairo', serif;
            font-weight: 400;
            letter-spacing: 0.03em;
            text-shadow: 0 2px 12px rgba(45, 62, 80, 0.12);
            opacity: 0.96;
            animation: fadeInUp 1.2s ease-out 0.2s both;
            position: relative;
            padding-right: 1.5rem;
            transition: all 0.3s ease;
        }
        
        .hero-subtitle-main:hover {
            opacity: 1;
            text-shadow: 0 4px 16px rgba(45, 62, 80, 0.18);
            transform: translateX(-3px);
        }
        
        .hero-subtitle-main::before {
            content: '';
            position: absolute;
            right: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: linear-gradient(180deg, transparent 0%, #7FA8D7 50%, transparent 100%);
            border-radius: 2px;
            opacity: 0.5;
            transition: opacity 0.3s ease;
        }
        
        .hero-subtitle-main:hover::before {
            opacity: 0.7;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .hero-buttons-main {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .hero-illustration {
            position: relative;
            z-index: 1;
            transform-style: preserve-3d;
            transition: transform 0.1s ease-out;
        }
        
        .hero-photo {
            width: 100%;
            max-height: 420px;
            border-radius: 20px;
            object-fit: cover;
            box-shadow: 0 10px 30px rgba(0,0,0,0.10);
            display: block;
        }
        
        .illustration-placeholder {
            width: 100%;
            height: 400px;
            background: linear-gradient(135deg, var(--muted-blue) 0%, var(--light-blue) 100%);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        
        .illustration-placeholder::before {
            content: '📖';
            font-size: 8rem;
            opacity: 0.3;
        }
        
        .features-section {
            padding: 4rem 2rem;
            background-color: var(--white);
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .feature-card {
            text-align: center;
            padding: 2rem;
        }
        
        .feature-icon {
            margin-bottom: 1rem;
        }
        .feature-icon img {
            width: 64px;
            height: 64px;
            display: inline-block;
        }
        
        .feature-title {
            font-size: 1.6rem;
            font-weight: 700;
            font-family: 'Cairo', 'Tajawal', serif;
            background: linear-gradient(135deg, #2D3E50 0%, #4A6FA5 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 1rem;
            letter-spacing: -0.01em;
            text-shadow: 0 2px 6px rgba(45, 62, 80, 0.1);
        }
        
        .feature-description {
            color: var(--text-light);
            font-size: 1.05rem;
            line-height: 1.8;
            font-family: 'Cairo', 'Tajawal', sans-serif;
        }
        
        @media (max-width: 968px) {
            .hero-content {
                grid-template-columns: 1fr;
            }
            
            .hero-title-main {
                font-size: 2.5rem;
            }
            
            .features-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <img src="assets/logo.svg" alt="رتل معي" class="site-logo">
                </div>
                <div class="nav-buttons">
                    <a href="register.php" class="btn btn-outline">تجربة مجانية</a>
                    <a href="login.php" class="btn btn-primary">تسجيل الدخول</a>
                </div>
            </div>
        </div>
    </header>

    <main>
        <section class="hero-section">
            <div class="hero-content">
                <div class="hero-text">
                    <h1 class="hero-title-main">
                        رتل معي... لأن الجمال كله في 
                        <span class="gooey-text-wrapper" 
                              data-gooey-text="تلاوة القرآن|حفظ القرآن|تلاوة القرآن|حفظ القرآن" 
                              data-morph-time="1" 
                              data-cooldown-time="0.25"
                              data-text-class-name="hero-title-gooey"></span>
                    </h1>
                    <p class="hero-subtitle-main">
                        هنا يبدأ نور القرآن يلامس قلبك، وتهمس الآيات بسكينة تفيض على روحك.
                    </p>
                    <div class="hero-buttons-main">
                        <a href="register.php" class="btn btn-primary btn-large">انشاء حساب</a>
                        <a href="login.php" class="btn btn-secondary btn-large">تسجيل الدخول</a>
                    </div>
                </div>
                <div class="hero-illustration" data-tilt data-tilt-rotation="15">
                    <img src="https://images.unsplash.com/photo-1596125160970-6f02eeba00d3?w=1200&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8MTB8fHF1cmFofGVufDB8fDB8fHww" alt="صورة مصحف بلمسة فنية تعزز الطابع التعليمي والروحاني" class="hero-photo" loading="lazy" decoding="async" referrerpolicy="no-referrer">
                </div>
            </div>
        </section>

        <section class="features-section">
            <div class="container">
                <h2 class="text-center mb-4" style="font-size: 2.8rem; font-weight: 800; font-family: 'Cairo', 'Tajawal', serif; background: linear-gradient(135deg, #1a2a3a 0%, #2D3E50 50%, #4A6FA5 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; letter-spacing: -0.02em; text-shadow: 0 4px 12px rgba(45, 62, 80, 0.15);">مميزات المنصة</h2>
                <div class="features-grid">
                    <div class="feature-card">
                        <div class="feature-icon" aria-hidden="true"><img src="assets/icons/target.svg" alt=""></div>
                        <h3 class="feature-title">تسهيل حفظ القرآن</h3>
                        <p class="feature-description">منصة متكاملة لتسهيل حفظ القرآن الكريم وضبطه عن بعد</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon" aria-hidden="true"><img src="assets/icons/chart.svg" alt=""></div>
                        <h3 class="feature-title">لوحة متابعة التقدم</h3>
                        <p class="feature-description">تتبع تقدمك في الحفظ مع إحصائيات مفصلة وسهلة الفهم</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon" aria-hidden="true"><img src="assets/icons/check.svg" alt=""></div>
                        <h3 class="feature-title">تصحيح التلاوة</h3>
                        <p class="feature-description">احصل على تصحيح احترافي لتلاوتك من معلمين مؤهلين</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 رتل معي. جميع الحقوق محفوظة.</p>
        </div>
    </footer>
    <script src="assets/js/tilt-effect.js"></script>
    <script src="assets/js/gooey-text.js"></script>
</body>
</html>

