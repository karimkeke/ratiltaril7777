<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

require_login();
$user = get_logged_in_user($pdo);

if (!$user) {
    redirect('login.php');
}

// Check if user has active subscription or trial
if ($user['user_type'] !== 'admin') {
    $has_active_access = has_active_access($pdo, $user['id']);
    if (!$has_active_access) {
        $_SESSION['subscription_required'] = true;
        $_SESSION['subscription_message'] = 'انتهت فترة التجربة. يجب الاشتراك في إحدى الباقات للمتابعة.';
        redirect('subscription.php?required=1');
    }
}

// Get progress data
$progress_data = [];
$total_memorized = 0;
$total_surahs = 0;

if ($user['user_type'] === 'student') {
    $stmt = $pdo->prepare("
        SELECT surah_name, memorized_verses, total_verses, last_updated
        FROM progress
        WHERE student_id = ?
        ORDER BY last_updated DESC
    ");
    $stmt->execute([$user['id']]);
    $progress_data = $stmt->fetchAll();
    
    $stmt = $pdo->prepare("SELECT SUM(memorized_verses) as total FROM progress WHERE student_id = ?");
    $stmt->execute([$user['id']]);
    $total_data = $stmt->fetch();
    $total_memorized = $total_data['total'] ?? 0;
    $total_surahs = count($progress_data);
    
    // Get recitation statistics
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'reviewed' THEN 1 ELSE 0 END) as reviewed,
            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved
        FROM recitations
        WHERE student_id = ?
    ");
    $stmt->execute([$user['id']]);
    $recitation_stats = $stmt->fetch();
}

// Get performance reports for teacher (only students with same gender)
$reports = [];
if ($user['user_type'] === 'teacher' && !empty($user['gender'])) {
    $stmt = $pdo->prepare("
        SELECT 
            u.id as student_id,
            u.full_name as student_name,
            COUNT(r.id) as total_recitations,
            SUM(CASE WHEN r.status = 'reviewed' THEN 1 ELSE 0 END) as reviewed_count,
            AVG(c.rating) as avg_rating
        FROM users u
        LEFT JOIN recitations r ON u.id = r.student_id AND r.teacher_id = ?
        LEFT JOIN corrections c ON r.id = c.recitation_id
        WHERE u.user_type = 'student' AND u.gender = ? AND EXISTS (
            SELECT 1 FROM recitations WHERE student_id = u.id AND teacher_id = ?
        )
        GROUP BY u.id, u.full_name
        ORDER BY avg_rating DESC
    ");
    $stmt->execute([$user['id'], $user['gender'], $user['id']]);
    $reports = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>متابعة التقدم - رتل معي</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/animations.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .progress-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .chart-container {
            background-color: var(--white);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 8px var(--shadow);
        }
        
        .progress-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .progress-item {
            background-color: var(--white);
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 8px var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .progress-bar-container {
            flex: 1;
            margin: 0 1rem;
        }
        
        .progress-bar {
            width: 100%;
            height: 20px;
            background-color: var(--cream-bg);
            border-radius: 10px;
            overflow: hidden;
        }
        
        .progress-bar-fill {
            height: 100%;
            background-color: var(--secondary-green);
            transition: width 0.3s ease;
        }
        
        .report-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        
        .report-table th,
        .report-table td {
            padding: 1rem;
            text-align: right;
            border-bottom: 1px solid var(--cream-bg);
        }
        
        .report-table th {
            background-color: var(--muted-blue);
            color: var(--white);
            font-weight: 600;
        }
        
        .report-table tr:hover {
            background-color: var(--cream-bg);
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
    
    <div class="progress-container">
        <?php if ($user['user_type'] === 'student'): ?>
            <!-- Student Progress View -->
            <h1 style="margin-bottom: 2rem; color: var(--dark-blue);">متابعة التقدم في الحفظ</h1>
            
            <div class="stats-overview">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $total_memorized; ?></div>
                    <div class="stat-label">إجمالي الآيات المحفوظة</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $total_surahs; ?></div>
                    <div class="stat-label">عدد السور</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $recitation_stats['total'] ?? 0; ?></div>
                    <div class="stat-label">إجمالي التلاوات</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $recitation_stats['reviewed'] ?? 0; ?></div>
                    <div class="stat-label">تلاوات تمت مراجعتها</div>
                </div>
            </div>
            
            <?php if (count($progress_data) > 0): ?>
            <div class="chart-container">
                <h2 style="margin-bottom: 1.5rem; color: var(--dark-blue);">التقدم حسب السور</h2>
                <canvas id="progressChart" style="max-height: 400px;"></canvas>
            </div>
            
            <div class="chart-container">
                <h2 style="margin-bottom: 1.5rem; color: var(--dark-blue);">تفاصيل التقدم</h2>
                <div class="progress-list">
                    <?php foreach ($progress_data as $progress): 
                        $percentage = $progress['total_verses'] > 0 
                            ? round(($progress['memorized_verses'] / $progress['total_verses']) * 100) 
                            : 0;
                    ?>
                    <div class="progress-item">
                        <div>
                            <h3 style="margin-bottom: 0.5rem;"><?php echo htmlspecialchars($progress['surah_name']); ?></h3>
                            <p style="color: var(--text-light); font-size: 0.9rem;">
                                <?php echo $progress['memorized_verses']; ?> / <?php echo $progress['total_verses']; ?> آية
                            </p>
                        </div>
                        <div class="progress-bar-container">
                            <div class="progress-bar">
                                <div class="progress-bar-fill" style="width: <?php echo $percentage; ?>%;"></div>
                            </div>
                        </div>
                        <div style="min-width: 60px; text-align: left;">
                            <strong><?php echo $percentage; ?>%</strong>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <script>
                // Progress Chart
                const ctx = document.getElementById('progressChart');
                if (ctx) {
                    const progressData = <?php echo json_encode($progress_data); ?>;
                    
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: progressData.map(p => p.surah_name),
                            datasets: [{
                                label: 'الآيات المحفوظة',
                                data: progressData.map(p => p.memorized_verses),
                                backgroundColor: 'rgba(79, 124, 42, 0.8)',
                                borderColor: 'rgba(45, 80, 22, 1)',
                                borderWidth: 2
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: true,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        stepSize: 1
                                    }
                                }
                            },
                            plugins: {
                                legend: {
                                    display: true,
                                    position: 'top'
                                }
                            }
                        }
                    });
                }
            </script>
            <?php else: ?>
            <div class="card" style="text-align: center; padding: 3rem;">
                <p style="color: var(--text-light); font-size: 1.1rem;">
                    لم يتم حفظ أي سور بعد. ابدأ برفع تلاوتك الأولى!
                </p>
                <a href="recitation.php" class="btn btn-primary btn-large" style="margin-top: 1.5rem;">رفع تلاوة جديدة</a>
            </div>
            <?php endif; ?>
            
        <?php else: ?>
            <!-- Teacher Reports View -->
            <h1 style="margin-bottom: 2rem; color: var(--dark-blue);">تقارير الأداء</h1>
            
            <?php if (count($reports) > 0): ?>
            <div class="chart-container">
                <h2 style="margin-bottom: 1.5rem; color: var(--dark-blue);">أداء الطلاب</h2>
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>اسم الطالب</th>
                            <th>إجمالي التلاوات</th>
                            <th>تمت مراجعتها</th>
                            <th>متوسط التقييم</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reports as $report): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($report['student_name']); ?></td>
                            <td><?php echo $report['total_recitations']; ?></td>
                            <td><?php echo $report['reviewed_count']; ?></td>
                            <td>
                                <?php 
                                if ($report['avg_rating']) {
                                    echo number_format($report['avg_rating'], 1) . '/5';
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="chart-container">
                <h2 style="margin-bottom: 1.5rem; color: var(--dark-blue);">مخطط الأداء</h2>
                <canvas id="performanceChart" style="max-height: 400px;"></canvas>
            </div>
            
            <script>
                const perfCtx = document.getElementById('performanceChart');
                if (perfCtx) {
                    const reports = <?php echo json_encode($reports); ?>;
                    
                    new Chart(perfCtx, {
                        type: 'bar',
                        data: {
                            labels: reports.map(r => r.student_name),
                            datasets: [{
                                label: 'متوسط التقييم',
                                data: reports.map(r => r.avg_rating || 0),
                                backgroundColor: 'rgba(127, 168, 215, 0.8)',
                                borderColor: 'rgba(45, 62, 80, 1)',
                                borderWidth: 2
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: true,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    max: 5,
                                    ticks: {
                                        stepSize: 1
                                    }
                                }
                            },
                            plugins: {
                                legend: {
                                    display: true,
                                    position: 'top'
                                }
                            }
                        }
                    });
                }
            </script>
            <?php else: ?>
            <div class="card" style="text-align: center; padding: 3rem;">
                <p style="color: var(--text-light); font-size: 1.1rem;">
                    لا توجد تقارير متاحة بعد.
                </p>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <script src="assets/js/dashboard.js"></script>
</body>
</html>

