<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

require_login();
$user = get_logged_in_user($pdo);

if (!$user) {
    redirect('login.php');
}

// Check if user has active subscription or trial
$subscription = get_subscription_status($pdo, $user['id']);
$has_active_access = has_active_access($pdo, $user['id']);
$trial_days_remaining = get_trial_days_remaining($pdo, $user['id']);

// If trial expired and no active subscription, force subscription
if (!$has_active_access && $user['user_type'] !== 'admin') {
    $_SESSION['subscription_required'] = true;
    $_SESSION['subscription_message'] = 'انتهت فترة التجربة. يجب الاشتراك في إحدى الباقات للمتابعة.';
    redirect('subscription.php?required=1');
}

if ($user['user_type'] === 'teacher') {
    // Get teacher statistics (only from students with same gender)
    if (!empty($user['gender'])) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as total 
            FROM recitations r
            JOIN users u ON r.student_id = u.id
            WHERE r.teacher_id = ? AND r.status = 'pending' AND u.gender = ?
        ");
        $stmt->execute([$user['id'], $user['gender']]);
        $pending_recitations = $stmt->fetch()['total'];
        
        $stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT r.student_id) as total 
            FROM recitations r
            JOIN users u ON r.student_id = u.id
            WHERE r.teacher_id = ? AND u.gender = ?
        ");
        $stmt->execute([$user['id'], $user['gender']]);
        $active_students = $stmt->fetch()['total'];
        
        // Get recent pending recitations
        $stmt = $pdo->prepare("
            SELECT r.*, u.full_name as student_name 
            FROM recitations r
            JOIN users u ON r.student_id = u.id
            WHERE r.teacher_id = ? AND r.status = 'pending' AND u.gender = ?
            ORDER BY r.uploaded_at DESC
            LIMIT 5
        ");
        $stmt->execute([$user['id'], $user['gender']]);
        $recent_recitations = $stmt->fetchAll();
    } else {
        $pending_recitations = 0;
        $active_students = 0;
        $recent_recitations = [];
    }
    
    // Get groups
    $stmt = $pdo->prepare("SELECT * FROM groups WHERE teacher_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user['id']]);
    $groups = $stmt->fetchAll();
    
} else {
    // Get student statistics
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM recitations WHERE student_id = ?");
    $stmt->execute([$user['id']]);
    $total_recitations = $stmt->fetch()['total'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM recitations WHERE student_id = ? AND status = 'reviewed'");
    $stmt->execute([$user['id']]);
    $reviewed_recitations = $stmt->fetch()['total'];
    
    // Get progress summary
    $stmt = $pdo->prepare("SELECT SUM(memorized_verses) as total_verses FROM progress WHERE student_id = ?");
    $stmt->execute([$user['id']]);
    $progress_data = $stmt->fetch();
    $total_memorized = $progress_data['total_verses'] ?? 0;
    
    // Get recent corrections
    $stmt = $pdo->prepare("
        SELECT c.*, r.surah_name, r.ayah_range, u.full_name as teacher_name
        FROM corrections c
        JOIN recitations r ON c.recitation_id = r.id
        JOIN users u ON c.teacher_id = u.id
        WHERE r.student_id = ?
        ORDER BY c.corrected_at DESC
        LIMIT 5
    ");
    $stmt->execute([$user['id']]);
    $recent_corrections = $stmt->fetchAll();
    
    // Get groups student is in
    $stmt = $pdo->prepare("
        SELECT g.* FROM groups g
        JOIN group_members gm ON g.id = gm.group_id
        WHERE gm.student_id = ?
        ORDER BY g.created_at DESC
    ");
    $stmt->execute([$user['id']]);
    $groups = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - رتل معي</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/animations.css">
</head>
<body>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <div class="header-left">
                <a href="index.php" class="brand">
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
        
        <div class="dashboard-main">
            <div class="dashboard-welcome">
                <div class="welcome-header">
                    <h2 class="dashboard-title">رتل معي</h2>
                    <div class="user-name-badge">
                        <?php echo htmlspecialchars($user['full_name']); ?>
                    </div>
                </div>
                <p class="welcome-message">
                    <?php if ($user['user_type'] === 'teacher'): ?>
                        مرحبا بمن أكرمه الله بأن يكون لسانًا للقرآن ومرشدًا للقلوب.
                    <?php else: ?>
                        مرحبا بالساعي إلى الجنة من باب التلاوة.
                    <?php endif; ?>
                </p>
            </div>
            
            <?php if ($user['user_type'] === 'teacher'): ?>
                <!-- Teacher Dashboard -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $pending_recitations; ?></div>
                        <div class="stat-label">تلاوات قيد المراجعة</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $active_students; ?></div>
                        <div class="stat-label">طلاب نشطون</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo count($groups); ?></div>
                        <div class="stat-label">المجموعات</div>
                    </div>
                </div>
                
                <div class="action-grid">
                    <a href="recitation.php?view=students" class="action-card">
                        <div class="action-icon"><img src="assets/icons/group.svg" alt="" aria-hidden="true"></div>
                        <div class="action-title">قائمة الطلبة</div>
                    </a>
                    <a href="recitation.php?view=review" class="action-card">
                        <div class="action-icon"><img src="assets/icons/calendar.svg" alt="" aria-hidden="true"></div>
                        <div class="action-title">الجدول الزمني</div>
                    </a>
                    <a href="progress.php?view=reports" class="action-card">
                        <div class="action-icon"><img src="assets/icons/chart.svg" alt="" aria-hidden="true"></div>
                        <div class="action-title">تقارير الأداء</div>
                    </a>
                    <a href="recitation.php?view=review" class="action-card">
                        <div class="action-icon"><img src="assets/icons/mic.svg" alt="" aria-hidden="true"></div>
                        <div class="action-title">جلسات العرض</div>
                    </a>
                </div>
                
                <?php if (count($recent_recitations) > 0): ?>
                <div class="pending-recitations">
                    <h3>تلاوات قيد المراجعة</h3>
                    <?php foreach ($recent_recitations as $recitation): ?>
                    <div class="recitation-item">
                        <div class="recitation-info">
                            <div class="recitation-student"><?php echo htmlspecialchars($recitation['student_name']); ?></div>
                            <div class="recitation-details">
                                <?php echo htmlspecialchars($recitation['surah_name']); ?>
                                <?php if ($recitation['ayah_range']): ?>
                                    - <?php echo htmlspecialchars($recitation['ayah_range']); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="recitation-actions">
                            <a href="recitation.php?id=<?php echo $recitation['id']; ?>&view=correction" class="btn btn-primary">مراجعة</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <a href="groups.php" class="btn btn-secondary create-group-btn">إدارة المجموعات</a>
                
            <?php else: ?>
                <!-- Student Dashboard -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $total_recitations; ?></div>
                        <div class="stat-label">إجمالي التلاوات</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $reviewed_recitations; ?></div>
                        <div class="stat-label">تلاوات تمت مراجعتها</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $total_memorized; ?></div>
                        <div class="stat-label">آيات محفوظة</div>
                    </div>
                </div>
                
                <div class="action-grid">
                    <a href="progress.php" class="action-card">
                        <div class="action-icon"><img src="assets/icons/book.svg" alt="" aria-hidden="true"></div>
                        <div class="action-title">جدول الحفظ</div>
                    </a>
                    <a href="recitation.php" class="action-card">
                        <div class="action-icon"><img src="assets/icons/play.svg" alt="" aria-hidden="true"></div>
                        <div class="action-title">عرض الحفظ</div>
                    </a>
                    <a href="my_groups.php" class="action-card">
                        <div class="action-icon"><img src="assets/icons/group.svg" alt="" aria-hidden="true"></div>
                        <div class="action-title">مجموعاتي</div>
                    </a>
                    <a href="progress.php" class="action-card">
                        <div class="action-icon"><img src="assets/icons/trophy.svg" alt="" aria-hidden="true"></div>
                        <div class="action-title">الإنجازات</div>
                    </a>
                </div>
                
                <?php if (count($groups) > 0): ?>
                <div class="groups-section">
                    <div class="section-header">
                        <h3>المجموعات</h3>
                        <a href="my_groups.php" class="btn btn-primary">عرض جميع المجموعات</a>
                    </div>
                    <div class="groups-grid">
                        <?php foreach ($groups as $index => $group): ?>
                        <a href="my_groups.php" class="group-box">
                            <?php echo htmlspecialchars(mb_substr($group['group_name'], 0, 2, 'UTF-8')); ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="groups-section">
                    <h3 style="color: var(--muted-blue); margin-bottom: 1rem;">المجموعات</h3>
                    <p style="text-align: center; color: #999; padding: 2rem;">
                        لم يتم إضافتك إلى أي مجموعة بعد. سيقوم المعلم بإضافتك قريباً.
                    </p>
                </div>
                <?php endif; ?>
                
                <?php if (count($recent_corrections) > 0): ?>
                <div class="pending-recitations">
                    <h3>آخر التصحيحات</h3>
                    <?php foreach ($recent_corrections as $correction): ?>
                    <div class="recitation-item">
                        <div class="recitation-info">
                            <div class="recitation-student"><?php echo htmlspecialchars($correction['surah_name']); ?></div>
                            <div class="recitation-details">
                                من المعلم: <?php echo htmlspecialchars($correction['teacher_name']); ?>
                                <?php if ($correction['rating'] > 0): ?>
                                    - التقييم: <?php echo $correction['rating']; ?>/5
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="recitation-actions">
                            <a href="recitation.php?view=correction&id=<?php echo $correction['recitation_id']; ?>" class="btn btn-primary">عرض</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <div class="resources-section">
                    <h3>موارد تعليمية</h3>
                    <div class="resources-grid">
                        <a href="resources.php?resource=virtues" class="resource-card">
                            <div class="resource-icon"><img src="assets/icons/book.svg" alt="" aria-hidden="true"></div>
                            <div class="resource-title">فضل حفظ القرآن</div>
                        </a>
                        <a href="resources.php?resource=etiquette" class="resource-card">
                            <div class="resource-icon"><img src="assets/icons/check.svg" alt="" aria-hidden="true"></div>
                            <div class="resource-title">آداب حامل القرآن</div>
                        </a>
                        <a href="resources.php?resource=adhkar" class="resource-card">
                            <div class="resource-icon"><img src="assets/icons/target.svg" alt="" aria-hidden="true"></div>
                            <div class="resource-title">أذكار الصباح والمساء</div>
                        </a>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if ($subscription): ?>
            <div class="subscription-card active">
                <div class="subscription-header">
                    <h3>اشتراكك الحالي</h3>
                </div>
                <div class="subscription-content">
                    <div class="subscription-item">
                        <span class="subscription-label">الباقة:</span>
                        <span class="subscription-value"><?php echo htmlspecialchars($subscription['name_ar']); ?></span>
                    </div>
                    <div class="subscription-item">
                        <span class="subscription-label">ينتهي في:</span>
                        <span class="subscription-value"><?php echo date('Y-m-d', strtotime($subscription['end_date'])); ?></span>
                    </div>
                </div>
            </div>
            <?php elseif ($trial_days_remaining > 0): ?>
            <div class="subscription-card inactive" style="background: linear-gradient(135deg, #fff3cd 0%, #ffe69c 100%); border: 2px solid #ffc107;">
                <div class="subscription-header">
                    <h3 style="color: #856404;">فترة تجريبية</h3>
                </div>
                <div class="subscription-content">
                    <p class="subscription-message" style="color: #856404; font-weight: 600;">
                        <strong>متبقي <?php echo $trial_days_remaining; ?> يوم</strong> من فترة التجربة
                    </p>
                    <p style="color: #856404; margin-top: 0.5rem; font-size: 0.9rem;">
                        بعد انتهاء الفترة التجريبية، يجب الاشتراك في إحدى الباقات للمتابعة.
                    </p>
                    <a href="subscription.php" class="btn btn-primary" style="margin-top: 1rem; display: inline-block; text-decoration: none;">اشترك الآن</a>
                </div>
            </div>
            <?php else: ?>
            <div class="subscription-card inactive">
                <p class="subscription-message">
                    <strong>لا يوجد اشتراك نشط.</strong> 
                    <a href="subscription.php" class="subscription-link">اشترك الآن</a>
                </p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="assets/js/dashboard.js"></script>
</body>
</html>

