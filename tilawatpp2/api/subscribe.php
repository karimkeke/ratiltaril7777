<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!is_logged_in()) {
    redirect('../login.php');
}

$user = get_logged_in_user($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subscription_id = (int)($_POST['subscription_id'] ?? 0);
    
    if ($subscription_id <= 0) {
        $_SESSION['subscription_message'] = 'معرف الاشتراك غير صحيح';
        redirect('../subscription.php');
    }
    
    // Get subscription package
    $stmt = $pdo->prepare("SELECT * FROM subscriptions WHERE id = ?");
    $stmt->execute([$subscription_id]);
    $package = $stmt->fetch();
    
    if (!$package) {
        $_SESSION['subscription_message'] = 'الباقة غير موجودة';
        redirect('../subscription.php');
    }
    
    try {
        // Cancel any existing active subscriptions
        $stmt = $pdo->prepare("
            UPDATE user_subscriptions 
            SET status = 'cancelled' 
            WHERE user_id = ? AND status = 'active'
        ");
        $stmt->execute([$user['id']]);
        
        // Calculate dates
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d', strtotime('+' . $package['duration_days'] . ' days'));
        
        // Create new subscription
        $stmt = $pdo->prepare("
            INSERT INTO user_subscriptions (user_id, subscription_id, start_date, end_date, status)
            VALUES (?, ?, ?, ?, 'active')
        ");
        $stmt->execute([
            $user['id'],
            $subscription_id,
            $start_date,
            $end_date
        ]);
        
        // Update user's subscription_id
        $stmt = $pdo->prepare("UPDATE users SET subscription_id = ? WHERE id = ?");
        $stmt->execute([$subscription_id, $user['id']]);
        
        $_SESSION['subscription_message'] = 'تم تفعيل الاشتراك بنجاح! سيتم تفعيله خلال 24 ساعة.';
        redirect('../subscription.php');
        
    } catch (Exception $e) {
        $_SESSION['subscription_message'] = 'حدث خطأ: ' . $e->getMessage();
        redirect('../subscription.php');
    }
} else {
    redirect('../subscription.php');
}
?>

