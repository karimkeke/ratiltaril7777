<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!is_logged_in()) {
    redirect('../login.php');
}

$user = get_logged_in_user($pdo);
if ($user['user_type'] !== 'teacher') {
    redirect('../dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recitation_id = (int)($_POST['recitation_id'] ?? 0);
    $feedback_text = sanitize_input($_POST['feedback_text'] ?? '');
    $rating = (int)($_POST['rating'] ?? 0);
    
    if ($recitation_id <= 0 || empty($feedback_text) || $rating < 1 || $rating > 5) {
        $_SESSION['error'] = 'جميع الحقول مطلوبة والتقييم يجب أن يكون بين 1 و 5';
        redirect('../recitation.php?id=' . $recitation_id . '&view=correction');
    }
    
    // Verify recitation belongs to this teacher
    $stmt = $pdo->prepare("SELECT id FROM recitations WHERE id = ? AND teacher_id = ?");
    $stmt->execute([$recitation_id, $user['id']]);
    if (!$stmt->fetch()) {
        $_SESSION['error'] = 'التلاوة غير موجودة أو لا تنتمي لك';
        redirect('../recitation.php?view=review');
    }
    
    try {
        // Insert correction
        $stmt = $pdo->prepare("
            INSERT INTO corrections (recitation_id, teacher_id, feedback_text, rating)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$recitation_id, $user['id'], $feedback_text, $rating]);
        
        // Update recitation status
        $stmt = $pdo->prepare("UPDATE recitations SET status = 'reviewed' WHERE id = ?");
        $stmt->execute([$recitation_id]);
        
        // Update student progress if approved
        if ($rating >= 4) {
            $stmt = $pdo->prepare("
                SELECT student_id, surah_name FROM recitations WHERE id = ?
            ");
            $stmt->execute([$recitation_id]);
            $recitation = $stmt->fetch();
            
            if ($recitation) {
                // Update or insert progress
                $stmt = $pdo->prepare("
                    INSERT INTO progress (student_id, surah_name, memorized_verses, total_verses)
                    VALUES (?, ?, 1, 1)
                    ON DUPLICATE KEY UPDATE 
                        memorized_verses = memorized_verses + 1,
                        last_updated = CURRENT_TIMESTAMP
                ");
                $stmt->execute([$recitation['student_id'], $recitation['surah_name']]);
            }
        }
        
        $_SESSION['success'] = 'تم إرسال التصحيح بنجاح';
        redirect('../recitation.php?view=review');
        
    } catch (Exception $e) {
        $_SESSION['error'] = 'حدث خطأ: ' . $e->getMessage();
        redirect('../recitation.php?id=' . $recitation_id . '&view=correction');
    }
} else {
    redirect('../dashboard.php');
}
?>

