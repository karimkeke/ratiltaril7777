<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

require_login();
$user = get_logged_in_user($pdo);

if (!$user || $user['user_type'] !== 'admin') {
    redirect('../login.php');
}

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE user_type = 'student'");
$total_students = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE user_type = 'teacher'");
$total_teachers = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM recitations");
$total_recitations = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM user_subscriptions WHERE status = 'active'");
$active_subscriptions = $stmt->fetch()['total'];

// Get recent users
$stmt = $pdo->query("
    SELECT * FROM users 
    ORDER BY created_at DESC 
    LIMIT 10
");
$recent_users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - الإدارة</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <div class="dashboard-header">
        <div class="header-left">
            <a href="index.php" class="brand">
                <img src="../assets/logo.svg" alt="رتل معي" class="brand-logo">
                <span class="brand-name">لوحة الإدارة</span>
            </a>
        </div>
        <div class="header-center">
            <nav class="header-nav">
                <a href="index.php" class="nav-link">الرئيسية</a>
                <a href="users.php" class="nav-link">المستخدمون</a>
                <a href="subscriptions.php" class="nav-link">الاشتراكات</a>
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
                    <a href="../dashboard.php" class="dropdown-item">العودة للوحة المستخدم</a>
                    <a href="../includes/auth.php?logout=1" class="dropdown-item logout-link">تسجيل الخروج</a>
                </div>
            </div>
            <a href="../includes/auth.php?logout=1" class="logout-btn" title="تسجيل الخروج" onclick="return confirm('هل أنت متأكد من تسجيل الخروج؟')" aria-label="تسجيل الخروج"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M19 21V3"/></svg></a>
        </div>
    </div>
    
    <div class="dashboard-container">
        <h1 style="margin-bottom: 2rem; color: var(--dark-blue);">لوحة التحكم الإدارية</h1>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $total_students; ?></div>
                <div class="stat-label">إجمالي الطلاب</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $total_teachers; ?></div>
                <div class="stat-label">إجمالي المعلمين</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $total_recitations; ?></div>
                <div class="stat-label">إجمالي التلاوات</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $active_subscriptions; ?></div>
                <div class="stat-label">اشتراكات نشطة</div>
            </div>
        </div>
        
        <div class="action-grid">
            <a href="users.php" class="action-card">
                <div class="action-icon">👥</div>
                <div class="action-title">إدارة المستخدمين</div>
            </a>
            <a href="subscriptions.php" class="action-card">
                <div class="action-icon">💳</div>
                <div class="action-title">إدارة الاشتراكات</div>
            </a>
        </div>
        
        <div class="card" style="margin-top: 2rem;">
            <h2 style="margin-bottom: 1rem; color: var(--dark-blue);">المستخدمون الجدد</h2>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>الاسم</th>
                        <th>البريد الإلكتروني</th>
                        <th>النوع</th>
                        <th>تاريخ التسجيل</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_users as $u): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td>
                            <?php 
                            $types = ['student' => 'طالب', 'teacher' => 'معلم', 'admin' => 'مدير'];
                            echo $types[$u['user_type']] ?? $u['user_type'];
                            ?>
                        </td>
                        <td><?php echo format_date($u['created_at']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <script src="../assets/js/dashboard.js"></script>
</body>
</html>
