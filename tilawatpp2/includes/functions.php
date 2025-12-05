<?php
// Helper functions

/**
 * Sanitize input data
 */
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Check if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current logged in user data
 */
function get_logged_in_user($pdo) {
    if (!is_logged_in()) {
        return null;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Check if user has specific role
 */
function has_role($user, $role) {
    return $user && $user['user_type'] === $role;
}

/**
 * Redirect to a page
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Format date in Arabic-friendly format
 */
function format_date($date) {
    return date('Y-m-d H:i', strtotime($date));
}

/**
 * Get Arabic month name
 */
function get_arabic_month($month) {
    $months = [
        1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
        5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
        9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'
    ];
    return $months[(int)$month] ?? $month;
}

/**
 * Validate email
 */
function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Generate random token
 */
function generate_token($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Get subscription status
 */
function get_subscription_status($pdo, $user_id) {
    $stmt = $pdo->prepare("
        SELECT us.*, s.name_ar, s.name 
        FROM user_subscriptions us
        JOIN subscriptions s ON us.subscription_id = s.id
        WHERE us.user_id = ? AND us.status = 'active' AND us.end_date >= CURDATE()
        ORDER BY us.end_date DESC
        LIMIT 1
    ");
    $stmt->execute([$user_id]);
    return $stmt->fetch();
}

/**
 * Check if user is in trial period
 */
function is_trial_active($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT trial_end_date FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user || !$user['trial_end_date']) {
        return false;
    }
    
    $trial_end = strtotime($user['trial_end_date']);
    $today = strtotime(date('Y-m-d'));
    
    return $trial_end >= $today;
}

/**
 * Check if user has active subscription or trial
 */
function has_active_access($pdo, $user_id) {
    // Check if user has active subscription
    $subscription = get_subscription_status($pdo, $user_id);
    if ($subscription) {
        return true;
    }
    
    // Check if user is in trial period
    return is_trial_active($pdo, $user_id);
}

/**
 * Get trial days remaining
 */
function get_trial_days_remaining($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT trial_end_date FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user || !$user['trial_end_date']) {
        return 0;
    }
    
    $trial_end = strtotime($user['trial_end_date']);
    $today = strtotime(date('Y-m-d'));
    $days_remaining = floor(($trial_end - $today) / (60 * 60 * 24));
    
    return max(0, $days_remaining);
}

/**
 * Check if audio file is valid
 */
function is_valid_audio_file($file) {
    $allowed_types = ['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/ogg', 'audio/webm'];
    $allowed_extensions = ['mp3', 'wav', 'ogg', 'webm'];
    
    $file_type = $file['type'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    return in_array($file_type, $allowed_types) && in_array($file_extension, $allowed_extensions);
}

/**
 * Upload audio file
 */
function upload_audio_file($file, $user_id) {
    if (!is_valid_audio_file($file)) {
        return ['success' => false, 'message' => 'صيغة الملف غير مدعومة'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'حجم الملف كبير جداً'];
    }
    
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = 'recitation_' . $user_id . '_' . time() . '_' . uniqid() . '.' . $extension;
    $filepath = UPLOAD_DIR . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'filename' => $filename, 'filepath' => $filepath];
    }
    
    return ['success' => false, 'message' => 'فشل رفع الملف'];
}

/**
 * Check if certificate file is valid
 */
function is_valid_certificate_file($file) {
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'application/pdf'];
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
    
    $file_type = $file['type'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    return in_array($file_type, $allowed_types) && in_array($file_extension, $allowed_extensions);
}

/**
 * Upload certificate file
 */
function upload_certificate_file($file, $user_id) {
    if (!is_valid_certificate_file($file)) {
        return ['success' => false, 'message' => 'صيغة الملف غير مدعومة. يُسمح فقط بملفات الصور (JPG, PNG, GIF) أو PDF'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'حجم الملف كبير جداً'];
    }
    
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = 'certificate_' . $user_id . '_' . time() . '_' . uniqid() . '.' . $extension;
    $filepath = UPLOAD_DIR . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'filename' => $filename, 'filepath' => $filepath];
    }
    
    return ['success' => false, 'message' => 'فشل رفع الملف'];
}

/**
 * Check if video file is valid
 */
function is_valid_video_file($file) {
    $allowed_types = ['video/mp4', 'video/webm', 'video/ogg', 'video/quicktime', 'video/x-msvideo'];
    $allowed_extensions = ['mp4', 'webm', 'ogg', 'mov', 'avi'];
    
    $file_type = $file['type'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    return in_array($file_type, $allowed_types) && in_array($file_extension, $allowed_extensions);
}

/**
 * Upload video file
 */
function upload_video_file($file, $user_id) {
    if (!is_valid_video_file($file)) {
        return ['success' => false, 'message' => 'صيغة الملف غير مدعومة'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'حجم الملف كبير جداً'];
    }
    
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = 'recitation_' . $user_id . '_' . time() . '_' . uniqid() . '.' . $extension;
    $filepath = UPLOAD_DIR . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'filename' => $filename, 'filepath' => $filepath];
    }
    
    return ['success' => false, 'message' => 'فشل رفع الملف'];
}

/**
 * Get Surah list (common Surahs)
 */
function get_surah_list() {
    return [
        'الفاتحة' => 'الفاتحة',
        'البقرة' => 'البقرة',
        'آل عمران' => 'آل عمران',
        'النساء' => 'النساء',
        'المائدة' => 'المائدة',
        'الأنعام' => 'الأنعام',
        'الأعراف' => 'الأعراف',
        'الأنفال' => 'الأنفال',
        'التوبة' => 'التوبة',
        'يونس' => 'يونس',
        'هود' => 'هود',
        'يوسف' => 'يوسف',
        'الرعد' => 'الرعد',
        'إبراهيم' => 'إبراهيم',
        'الحجر' => 'الحجر',
        'النحل' => 'النحل',
        'الإسراء' => 'الإسراء',
        'الكهف' => 'الكهف',
        'مريم' => 'مريم',
        'طه' => 'طه',
        'الأنبياء' => 'الأنبياء',
        'الحج' => 'الحج',
        'المؤمنون' => 'المؤمنون',
        'النور' => 'النور',
        'الفرقان' => 'الفرقان',
        'يس' => 'يس',
        'الصافات' => 'الصافات',
        'ص' => 'ص',
        'الزمر' => 'الزمر',
        'غافر' => 'غافر',
        'فصلت' => 'فصلت',
        'الشورى' => 'الشورى',
        'الزخرف' => 'الزخرف',
        'الدخان' => 'الدخان',
        'الجاثية' => 'الجاثية',
        'الأحقاف' => 'الأحقاف',
        'محمد' => 'محمد',
        'الفتح' => 'الفتح',
        'الحجرات' => 'الحجرات',
        'ق' => 'ق',
        'الذاريات' => 'الذاريات',
        'الطور' => 'الطور',
        'النجم' => 'النجم',
        'القمر' => 'القمر',
        'الرحمن' => 'الرحمن',
        'الواقعة' => 'الواقعة',
        'الحديد' => 'الحديد',
        'المجادلة' => 'المجادلة',
        'الحشر' => 'الحشر',
        'الممتحنة' => 'الممتحنة',
        'الصف' => 'الصف',
        'الجمعة' => 'الجمعة',
        'المنافقون' => 'المنافقون',
        'التغابن' => 'التغابن',
        'الطلاق' => 'الطلاق',
        'التحريم' => 'التحريم',
        'الملك' => 'الملك',
        'القلم' => 'القلم',
        'الحاقة' => 'الحاقة',
        'المعارج' => 'المعارج',
        'نوح' => 'نوح',
        'الجن' => 'الجن',
        'المزمل' => 'المزمل',
        'المدثر' => 'المدثر',
        'القيامة' => 'القيامة',
        'الإنسان' => 'الإنسان',
        'المرسلات' => 'المرسلات',
        'النبأ' => 'النبأ',
        'النازعات' => 'النازعات',
        'عبس' => 'عبس',
        'التكوير' => 'التكوير',
        'الانفطار' => 'الانفطار',
        'المطففين' => 'المطففين',
        'الانشقاق' => 'الانشقاق',
        'البروج' => 'البروج',
        'الطارق' => 'الطارق',
        'الأعلى' => 'الأعلى',
        'الغاشية' => 'الغاشية',
        'الفجر' => 'الفجر',
        'البلد' => 'البلد',
        'الشمس' => 'الشمس',
        'الليل' => 'الليل',
        'الضحى' => 'الضحى',
        'الشرح' => 'الشرح',
        'التين' => 'التين',
        'العلق' => 'العلق',
        'القدر' => 'القدر',
        'البينة' => 'البينة',
        'الزلزلة' => 'الزلزلة',
        'العاديات' => 'العاديات',
        'القارعة' => 'القارعة',
        'التكاثر' => 'التكاثر',
        'العصر' => 'العصر',
        'الهمزة' => 'الهمزة',
        'الفيل' => 'الفيل',
        'قريش' => 'قريش',
        'الماعون' => 'الماعون',
        'الكوثر' => 'الكوثر',
        'الكافرون' => 'الكافرون',
        'النصر' => 'النصر',
        'المسد' => 'المسد',
        'الإخلاص' => 'الإخلاص',
        'الفلق' => 'الفلق',
        'الناس' => 'الناس'
    ];
}
