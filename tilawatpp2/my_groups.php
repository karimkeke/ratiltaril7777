<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

require_login();
$user = get_logged_in_user($pdo);

if (!$user || $user['user_type'] !== 'student') {
    redirect('dashboard.php');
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

// Get groups student is in
$stmt = $pdo->prepare("
    SELECT g.*, u.full_name as teacher_name, u.email as teacher_email, gm.joined_at
    FROM groups g
    JOIN group_members gm ON g.id = gm.group_id
    JOIN users u ON g.teacher_id = u.id
    WHERE gm.student_id = ?
    ORDER BY g.created_at DESC
");
$stmt->execute([$user['id']]);
$groups = $stmt->fetchAll();

// Get other students in each group
// Get students and stats for each group
foreach ($groups as &$group) {
    // Get all students in group with stats for leaderboard
    $stmt = $pdo->prepare("
        SELECT u.id, u.full_name, u.email,
               (SELECT COALESCE(SUM(memorized_verses), 0) FROM progress p WHERE p.student_id = u.id) as total_memorized
        FROM group_members gm
        JOIN users u ON gm.student_id = u.id
        WHERE gm.group_id = ?
        ORDER BY total_memorized DESC
    ");
    $stmt->execute([$group['id']]);
    $all_students = $stmt->fetchAll();
    
    // Calculate group stats
    $group['total_memorized'] = 0;
    $group['student_count'] = count($all_students);
    foreach ($all_students as $s) {
        $group['total_memorized'] += $s['total_memorized'];
    }
    
    // Leaderboard (top 3)
    $group['leaderboard'] = array_slice($all_students, 0, 3);
    
    // Other students (excluding current user)
    $group['other_students'] = array_filter($all_students, function($s) use ($user) {
        return $s['id'] != $user['id'];
    });
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مجموعاتي - رتل معي</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .groups-page {
            padding: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .group-card {
            background: var(--white);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .group-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--light-blue);
        }
        
        .group-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark-blue);
        }
        
        .group-description {
            color: #666;
            margin-bottom: 1rem;
        }
        
        .teacher-info {
            background: var(--cream-bg);
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        
        .teacher-info strong {
            color: var(--muted-blue);
        }
        
        .students-section {
            margin-top: 1rem;
        }
        
        .students-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 0.75rem;
            margin-top: 0.75rem;
        }
        
        .student-badge {
            background: var(--light-blue);
            color: var(--dark-blue);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            text-align: center;
            font-weight: 500;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #999;
        }
        
        .joined-date {
            color: #999;
            font-size: 0.9rem;
        }
        
        .group-stats-bar {
            display: flex;
            justify-content: space-around;
            background: var(--cream-bg);
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        
        .stat-box {
            text-align: center;
        }
        
        .stat-val {
            font-weight: bold;
            color: var(--dark-blue);
            font-size: 1.1rem;
        }
        
        .stat-lbl {
            font-size: 0.8rem;
            color: #666;
        }
        
        .leaderboard-mini {
            background: #fff;
            border: 1px solid #eee;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        
        .lb-row {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid #f5f5f5;
            font-size: 0.9rem;
        }
        
        .lb-row:last-child {
            border-bottom: none;
        }
        
        .rank-icon {
            margin-left: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <div class="header-left">
                <a href="dashboard.php" class="brand">
                    <img src="assets/logo.svg" alt="رتل معي" class="brand-logo">
                    <span class="brand-name">مجموعاتي</span>
                </a>
            </div>
            <div class="header-center">
                <nav class="header-nav">
                    <a href="dashboard.php" class="nav-link">الرئيسية</a>
                    <a href="recitation.php" class="nav-link">التلاوة</a>
                    <a href="progress.php" class="nav-link">التقدم</a>
                    <a href="my_groups.php" class="nav-link">مجموعاتي</a>
                    <a href="resources.php" class="nav-link">الموارد</a>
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
        
        <div class="groups-page">
            <?php if (count($groups) > 0): ?>
                <?php foreach ($groups as $group): ?>
                <div class="group-card">
                    <div class="group-header">
                        <div>
                            <h3 class="group-title"><?php echo htmlspecialchars($group['group_name']); ?></h3>
                            <?php if ($group['description']): ?>
                                <p class="group-description"><?php echo htmlspecialchars($group['description']); ?></p>
                            <?php endif; ?>
                        </div>
                        <span class="joined-date">
                            انضممت في: <?php echo date('Y-m-d', strtotime($group['joined_at'])); ?>
                        </span>
                    </div>
                    
                    <!-- Teacher Info -->
                    <div class="teacher-info">
                        <strong>المعلم:</strong> <?php echo htmlspecialchars($group['teacher_name']); ?>
                        <span style="color: #999; margin-right: 0.5rem;">
                            (<?php echo htmlspecialchars($group['teacher_email']); ?>)
                        </span>
                    </div>
                    
                    <!-- Stats Bar -->
                    <div class="group-stats-bar">
                        <div class="stat-box">
                            <div class="stat-val"><?php echo $group['student_count']; ?></div>
                            <div class="stat-lbl">الطلاب</div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-val"><?php echo $group['total_memorized']; ?></div>
                            <div class="stat-lbl">آية محفوظة (مجموع)</div>
                        </div>
                    </div>
                    
                    <!-- Leaderboard -->
                    <?php if (count($group['leaderboard']) > 0 && $group['leaderboard'][0]['total_memorized'] > 0): ?>
                    <div class="leaderboard-mini">
                        <h4 style="margin-bottom: 0.5rem; color: var(--dark-blue); font-size: 1rem;">🏆 المتصدرون</h4>
                        <?php foreach ($group['leaderboard'] as $idx => $student): ?>
                            <?php if ($student['total_memorized'] > 0): ?>
                            <div class="lb-row" <?php if($student['id'] == $user['id']) echo 'style="background-color: #e3f2fd; padding-right: 5px; padding-left: 5px; border-radius: 4px;"'; ?>>
                                <div>
                                    <span class="rank-icon">
                                        <?php 
                                        if ($idx == 0) echo '🥇';
                                        elseif ($idx == 1) echo '🥈';
                                        elseif ($idx == 2) echo '🥉';
                                        else echo $idx + 1 . '.';
                                        ?>
                                    </span>
                                    <span><?php echo htmlspecialchars($student['full_name']); ?></span>
                                    <?php if($student['id'] == $user['id']) echo '<span style="font-size: 0.8rem; color: var(--dark-blue);"> (أنت)</span>'; ?>
                                </div>
                                <span style="font-weight: bold;"><?php echo $student['total_memorized']; ?></span>
                            </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Other Students -->
                    <?php if (count($group['other_students']) > 0): ?>
                    <div class="students-section">
                        <h4 style="margin-bottom: 0.75rem; color: var(--muted-blue);">زملائي في هذه المجموعة:</h4>
                        <div class="students-list">
                            <?php foreach ($group['other_students'] as $student): ?>
                            <div class="student-badge">
                                <?php echo htmlspecialchars($student['full_name']); ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="students-section">
                        <p style="color: #999; text-align: center; padding: 1rem;">
                            أنت الطالب الوحيد في هذه المجموعة حالياً
                        </p>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <h2 style="color: var(--muted-blue); margin-bottom: 1rem;">لا توجد مجموعات</h2>
                    <p>لم يتم إضافتك إلى أي مجموعة بعد.</p>
                    <p style="margin-top: 0.5rem;">سيقوم المعلم بإضافتك إلى مجموعة قريباً.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script src="assets/js/dashboard.js"></script>
</body>
</html>

