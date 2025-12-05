<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

require_login();
$user = get_logged_in_user($pdo);

if (!$user || $user['user_type'] !== 'admin') {
    redirect('../login.php');
}

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $user_id = (int)($_POST['user_id'] ?? 0);
    
    if ($user_id > 0) {
        if ($action === 'toggle_active') {
            $stmt = $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
            $stmt->execute([$user_id]);
            $_SESSION['message'] = 'تم تحديث حالة المستخدم';
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND user_type != 'admin'");
            $stmt->execute([$user_id]);
            $_SESSION['message'] = 'تم حذف المستخدم';
        }
    }
    redirect('users.php');
}

// Get filter
$filter = $_GET['filter'] ?? 'all';
$where = "1=1";
if ($filter === 'students') {
    $where = "user_type = 'student'";
} elseif ($filter === 'teachers') {
    $where = "user_type = 'teacher'";
}

// Get all users
$stmt = $pdo->prepare("SELECT * FROM users WHERE $where ORDER BY created_at DESC");
$stmt->execute();
$users = $stmt->fetchAll();

$message = '';
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المستخدمين - رتل معي</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        .filter-buttons {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .filter-btn {
            padding: 0.75rem 1.5rem;
            border: 2px solid var(--muted-blue);
            background-color: var(--white);
            color: var(--muted-blue);
            border-radius: 10px;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .filter-btn:hover,
        .filter-btn.active {
            background-color: var(--muted-blue);
            color: var(--white);
        }
    </style>
</head>
<body>
    <div class="dashboard-header">
        <div class="header-left">
            <a href="index.php" class="brand">
                <img src="../assets/logo.svg" alt="رتل معي" class="brand-logo">
                <span class="brand-name">إدارة المستخدمين</span>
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
        <h1 style="margin-bottom: 2rem; color: var(--dark-blue);">إدارة المستخدمين</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <div class="filter-buttons">
            <a href="?filter=all" class="filter-btn <?php echo $filter === 'all' ? 'active' : ''; ?>">الكل</a>
            <a href="?filter=students" class="filter-btn <?php echo $filter === 'students' ? 'active' : ''; ?>">الطلاب</a>
            <a href="?filter=teachers" class="filter-btn <?php echo $filter === 'teachers' ? 'active' : ''; ?>">المعلمون</a>
        </div>
        
        <div class="card">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>الاسم</th>
                        <th>البريد الإلكتروني</th>
                        <th>النوع</th>
                        <th>الحالة</th>
                        <th>تاريخ التسجيل</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td>
                            <?php 
                            $types = ['student' => 'طالب', 'teacher' => 'معلم', 'admin' => 'مدير'];
                            echo $types[$u['user_type']] ?? $u['user_type'];
                            ?>
                        </td>
                        <td>
                            <span class="status-badge <?php echo $u['is_active'] ? 'status-approved' : 'status-pending'; ?>">
                                <?php echo $u['is_active'] ? 'نشط' : 'معطل'; ?>
                            </span>
                        </td>
                        <td><?php echo format_date($u['created_at']); ?></td>
                        <td>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                <input type="hidden" name="action" value="toggle_active">
                                <button type="submit" class="btn btn-outline" style="padding: 0.5rem 1rem; font-size: 0.85rem;">
                                    <?php echo $u['is_active'] ? 'تعطيل' : 'تفعيل'; ?>
                                </button>
                            </form>
                            <?php if ($u['user_type'] !== 'admin'): ?>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا المستخدم؟');">
                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 0.85rem; background-color: #dc3545;">
                                    حذف
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <script src="../assets/js/dashboard.js"></script>
</body>
</html>

