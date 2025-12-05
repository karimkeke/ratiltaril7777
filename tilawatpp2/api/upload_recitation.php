<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'يجب تسجيل الدخول']);
    exit;
}

$user = get_logged_in_user($pdo);
if ($user['user_type'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'هذه الصفحة للطلاب فقط']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'طريقة الطلب غير صحيحة']);
    exit;
}

try {
    $surah_name = sanitize_input($_POST['surah_name'] ?? '');
    $ayah_range = sanitize_input($_POST['ayah_range'] ?? '');
    $teacher_id = !empty($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : null;
    
    if (empty($surah_name)) {
        echo json_encode(['success' => false, 'message' => 'اسم السورة مطلوب']);
        exit;
    }
    
    $audio_file_path = null;
    $video_file_path = null;
    
    // Handle video file upload
    if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
        $result = upload_video_file($_FILES['video_file'], $user['id']);
        if ($result['success']) {
            $video_file_path = $result['filename'];
        } else {
            echo json_encode(['success' => false, 'message' => $result['message']]);
            exit;
        }
    } elseif (isset($_POST['recorded_video']) && !empty($_POST['recorded_video'])) {
        // Handle recorded video (base64)
        $video_data = $_POST['recorded_video'];
        
        // Remove any data URL prefix (e.g. data:video/webm;codecs=vp8,opus;base64, ...)
        if (strpos($video_data, ',') !== false) {
            $parts = explode(',', $video_data, 2);
            $video_data = $parts[1];
        }

        $video_data = base64_decode($video_data);

        if ($video_data === false) {
            echo json_encode(['success' => false, 'message' => 'صيغة التسجيل غير صالحة']);
            exit;
        }
        
        $filename = 'recitation_' . $user['id'] . '_' . time() . '_' . uniqid() . '.webm';
        $filepath = UPLOAD_DIR . $filename;
        
        if (file_put_contents($filepath, $video_data)) {
            // Try to convert using FFmpeg
            if (defined('ENABLE_FFMPEG_CONVERSION') && ENABLE_FFMPEG_CONVERSION) {
                require_once '../includes/MediaProcessor.php';
                $processor = new MediaProcessor();
                
                if ($processor->isAvailable()) {
                    $outputFilename = 'recitation_' . $user['id'] . '_' . time() . '_' . uniqid() . '.mp4';
                    $result = $processor->convertVideoToMP4($filepath, $outputFilename);
                    
                    if ($result['success']) {
                        // Delete original WebM file
                        @unlink($filepath);
                        $video_file_path = $result['outputFilename'];
                    } else {
                        // Keep WebM file if conversion fails
                        error_log('FFmpeg video conversion failed: ' . $result['message']);
                        $video_file_path = $filename;
                    }
                } else {
                    // FFmpeg not available, keep WebM file
                    $video_file_path = $filename;
                }
            } else {
                $video_file_path = $filename;
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'فشل حفظ التسجيل']);
            exit;
        }
    }
    
    // Handle audio file upload (if no video was uploaded)
    if (!$video_file_path) {
        if (isset($_FILES['audio_file']) && $_FILES['audio_file']['error'] === UPLOAD_ERR_OK) {
            $result = upload_audio_file($_FILES['audio_file'], $user['id']);
            if ($result['success']) {
                $audio_file_path = $result['filename'];
            } else {
                echo json_encode(['success' => false, 'message' => $result['message']]);
                exit;
            }
        } elseif (isset($_POST['recorded_audio']) && !empty($_POST['recorded_audio'])) {
            // Handle recorded audio (base64)
            $audio_data = $_POST['recorded_audio'];
            
            // Remove any data URL prefix (e.g. data:audio/webm;codecs=opus;base64, ...)
            if (strpos($audio_data, ',') !== false) {
                $parts = explode(',', $audio_data, 2);
                $audio_data = $parts[1];
            }

            $audio_data = base64_decode($audio_data);

            if ($audio_data === false) {
                echo json_encode(['success' => false, 'message' => 'صيغة التسجيل غير صالحة']);
                exit;
            }
            
            $filename = 'recitation_' . $user['id'] . '_' . time() . '_' . uniqid() . '.webm';
            $filepath = UPLOAD_DIR . $filename;
            
            if (file_put_contents($filepath, $audio_data)) {
                // Try to convert using FFmpeg
                if (defined('ENABLE_FFMPEG_CONVERSION') && ENABLE_FFMPEG_CONVERSION) {
                    require_once '../includes/MediaProcessor.php';
                    $processor = new MediaProcessor();
                    
                    if ($processor->isAvailable()) {
                        $outputFilename = 'recitation_' . $user['id'] . '_' . time() . '_' . uniqid() . '.mp3';
                        $result = $processor->convertAudioToMP3($filepath, $outputFilename);
                        
                        if ($result['success']) {
                            // Delete original WebM file
                            @unlink($filepath);
                            $audio_file_path = $result['outputFilename'];
                        } else {
                            // Keep WebM file if conversion fails
                            error_log('FFmpeg audio conversion failed: ' . $result['message']);
                            $audio_file_path = $filename;
                        }
                    } else {
                        // FFmpeg not available, keep WebM file
                        $audio_file_path = $filename;
                    }
                } else {
                    $audio_file_path = $filename;
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'فشل حفظ التسجيل']);
                exit;
            }
        }
    }
    
    // Check if at least one file (audio or video) was provided
    if (!$audio_file_path && !$video_file_path) {
        echo json_encode(['success' => false, 'message' => 'يجب رفع ملف صوتي أو فيديو أو تسجيل تلاوة']);
        exit;
    }
    
    // Validate teacher if provided (must have same gender as student)
    if ($teacher_id) {
        $stmt = $pdo->prepare("SELECT id, gender FROM users WHERE id = ? AND user_type = 'teacher' AND is_active = 1");
        $stmt->execute([$teacher_id]);
        $teacher = $stmt->fetch();
        
        if (!$teacher) {
            $teacher_id = null;
        } else {
            // Check gender match: المعلمات يدرسن الطالبات فقط، والمعلمون يدرسون الذكور فقط
            if ($teacher['gender'] !== $user['gender']) {
                echo json_encode(['success' => false, 'message' => 'لا يمكن اختيار معلم من جنس مختلف. يجب اختيار معلم من نفس الجنس']);
                exit;
            }
        }
    }
    
    // Insert recitation
    $stmt = $pdo->prepare("
        INSERT INTO recitations (student_id, teacher_id, surah_name, ayah_range, audio_file_path, video_file_path, status)
        VALUES (?, ?, ?, ?, ?, ?, 'pending')
    ");
    
    $stmt->execute([
        $user['id'],
        $teacher_id,
        $surah_name,
        $ayah_range ?: null,
        $audio_file_path ?: null,
        $video_file_path ?: null
    ]);
    
    $recitation_id = $pdo->lastInsertId();
    
    echo json_encode([
        'success' => true,
        'message' => 'تم رفع التلاوة بنجاح',
        'recitation_id' => $recitation_id
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'حدث خطأ: ' . $e->getMessage()]);
}
?>

