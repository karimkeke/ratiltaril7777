<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'email' => sanitize_input($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? '',
        'full_name' => sanitize_input($_POST['full_name'] ?? ''),
        'user_type' => sanitize_input($_POST['user_type'] ?? 'student'),
        'phone' => sanitize_input($_POST['phone'] ?? ''),
        'gender' => sanitize_input($_POST['gender'] ?? ''),
        'quran_certificate' => $_FILES['quran_certificate'] ?? null
    ];
    
    $result = register_user($pdo, $data);
    
    if ($result['success']) {
        redirect('dashboard.php');
    } else {
        $error = $result['message'];
    }
}

// Redirect if already logged in
if (is_logged_in()) {
    redirect('dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>انشاء حساب - رتل معي</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background: linear-gradient(135deg, var(--cream-bg) 0%, var(--light-blue) 100%);
            position: relative;
            overflow: hidden;
        }
        
        .auth-container::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(127, 168, 215, 0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }
        
        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        .auth-card {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.9) 0%, rgba(255, 255, 255, 0.95) 100%);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15),
                        0 8px 24px rgba(0, 0, 0, 0.1),
                        inset 0 1px 0 rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(255, 255, 255, 0.6);
            overflow: hidden;
            max-width: 1000px;
            width: 100%;
            display: grid;
            grid-template-columns: 1fr 1fr;
            position: relative;
            z-index: 1;
            animation: fadeInUp 0.6s ease-out;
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
        
        .auth-illustration {
            background-image: url('https://images.unsplash.com/photo-1728484700528-837d6dd746f1?w=800&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1yZWxhdGVkfDQyfHx8ZW58MHx8fHx8');
            background-size: cover;
            background-position: center;
            padding: 3rem;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        
        .auth-illustration::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(0, 0, 0, 0.5) 0%, rgba(0, 0, 0, 0.3) 100%);
            z-index: 0;
        }
        
        .auth-illustration::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            animation: rotate 15s linear infinite;
        }
        
        .illustration-content {
            text-align: center;
            color: var(--white);
            position: relative;
            z-index: 1;
        }
        
        .illustration-content h2 {
            color: var(--white);
            font-size: 2.5rem;
            font-weight: 900;
            margin-bottom: 1rem;
            text-shadow: 0 4px 20px rgba(0, 0, 0, 0.4);
            letter-spacing: -0.02em;
        }
        
        .illustration-content p {
            color: var(--white);
            font-size: 1.3rem;
            text-shadow: 0 2px 12px rgba(0, 0, 0, 0.4);
            font-weight: 500;
        }
        
        .auth-form-section {
            padding: 3.5rem 3rem;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            position: relative;
            overflow-y: auto;
            max-height: 90vh;
        }
        
        .form-title {
            font-size: 2.5rem;
            font-weight: 900;
            background: linear-gradient(135deg, var(--dark-blue) 0%, var(--muted-blue) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.75rem;
            text-align: center;
            letter-spacing: -0.02em;
        }
        
        .form-subtitle {
            text-align: center;
            color: var(--text-light);
            margin-bottom: 2.5rem;
            font-size: 1.1rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.75rem;
            font-weight: 600;
            color: var(--dark-blue);
            font-size: 0.95rem;
        }
        
        .form-input,
        .form-select {
            width: 100%;
            padding: 1rem 1.25rem;
            border: 2px solid rgba(127, 168, 215, 0.2);
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            color: var(--text-dark);
        }
        
        .form-input:focus,
        .form-select:focus {
            outline: none;
            border-color: var(--muted-blue);
            box-shadow: 0 0 0 4px rgba(127, 168, 215, 0.1),
                        0 4px 12px rgba(127, 168, 215, 0.15);
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 1);
        }
        
        .radio-group {
            display: flex;
            gap: 1.5rem;
            margin-top: 0.75rem;
            flex-wrap: wrap;
        }
        
        .radio-option {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1.25rem;
            background: rgba(127, 168, 215, 0.08);
            border: 2px solid rgba(127, 168, 215, 0.2);
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .radio-option:hover {
            background: rgba(127, 168, 215, 0.12);
            border-color: rgba(127, 168, 215, 0.3);
            transform: translateY(-2px);
        }
        
        .radio-option input[type="radio"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        
        .radio-option input[type="radio"]:checked + label {
            font-weight: 700;
            color: var(--muted-blue);
        }
        
        .radio-option:has(input[type="radio"]:checked) {
            background: rgba(127, 168, 215, 0.15);
            border-color: var(--muted-blue);
            box-shadow: 0 4px 12px rgba(127, 168, 215, 0.2);
        }
        
        .radio-option label {
            margin: 0;
            color: var(--dark-blue);
            font-weight: 500;
            cursor: pointer;
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, var(--muted-blue) 0%, var(--dark-blue) 100%);
            color: var(--white);
            border: none;
            box-shadow: 0 8px 24px rgba(127, 168, 215, 0.4),
                        0 4px 12px rgba(127, 168, 215, 0.2);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-weight: 700;
        }
        
        .btn-secondary:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 32px rgba(127, 168, 215, 0.5),
                        0 6px 16px rgba(127, 168, 215, 0.3);
        }
        
        .alert {
            padding: 1rem 1.25rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            font-weight: 500;
            animation: slideDown 0.3s ease-out;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .text-center a {
            transition: all 0.3s ease;
            font-weight: 600;
        }
        
        .text-center a:hover {
            color: var(--muted-blue);
            transform: translateX(-3px);
        }
        
        small {
            color: var(--text-light);
        }
        
        @media (max-width: 768px) {
            .auth-card {
                grid-template-columns: 1fr;
            }
            
            .auth-illustration {
                display: none;
            }
            
            .auth-form-section {
                padding: 2.5rem 2rem;
                max-height: none;
            }
            
            .form-title {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-illustration">
                <div class="illustration-content">
                    <h2>رتل معي</h2>
                    <p style="font-size: 1.2rem;">انضم إلينا اليوم</p>
                </div>
            </div>
            <div class="auth-form-section">
                <h1 class="form-title">انشاء حساب جديد</h1>
                <p class="form-subtitle">املأ البيانات التالية للتسجيل</p>
                
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="form-group">
                        <label class="form-label" for="full_name">الاسم واللقب</label>
                        <input type="text" id="full_name" name="full_name" class="form-input" required 
                               placeholder="أدخل اسمك الكامل" value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="email">البريد الإلكتروني</label>
                        <input type="email" id="email" name="email" class="form-input" required 
                               placeholder="أدخل بريدك الإلكتروني" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="phone">رقم الهاتف</label>
                        <input type="tel" id="phone" name="phone" class="form-input" 
                               placeholder="أدخل رقم هاتفك" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="password">كلمة المرور</label>
                        <input type="password" id="password" name="password" class="form-input" required 
                               placeholder="أدخل كلمة المرور (6 أحرف على الأقل)" minlength="6">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="confirm_password">تأكيد كلمة المرور</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-input" required 
                               placeholder="أعد إدخال كلمة المرور" minlength="6">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">الصفة: معلم / طالب</label>
                        <div class="radio-group">
                            <div class="radio-option">
                                <input type="radio" id="user_type_student" name="user_type" value="student" 
                                       <?php echo (!isset($_POST['user_type']) || $_POST['user_type'] === 'student') ? 'checked' : ''; ?>>
                                <label for="user_type_student">طالب</label>
                            </div>
                            <div class="radio-option">
                                <input type="radio" id="user_type_teacher" name="user_type" value="teacher"
                                       <?php echo (isset($_POST['user_type']) && $_POST['user_type'] === 'teacher') ? 'checked' : ''; ?>>
                                <label for="user_type_teacher">معلم</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="gender">الجنس <span style="color: #ff6b6b;">*</span></label>
                        <select id="gender" name="gender" class="form-select" required>
                            <option value="">اختر الجنس</option>
                            <option value="male" <?php echo (isset($_POST['gender']) && $_POST['gender'] === 'male') ? 'selected' : ''; ?>>ذكر</option>
                            <option value="female" <?php echo (isset($_POST['gender']) && $_POST['gender'] === 'female') ? 'selected' : ''; ?>>أنثى</option>
                        </select>
                    </div>
                    
                    <div class="form-group" id="certificate-group" style="display: none;">
                        <label class="form-label" for="quran_certificate">شهادة القرآن الكريم <span style="color: #ff6b6b;">*</span></label>
                        <input type="file" id="quran_certificate" name="quran_certificate" class="form-input" 
                               accept="image/*,.pdf" 
                               style="padding: 0.75rem; background-color: var(--white);">
                        <small style="display: block; margin-top: 0.5rem;">
                            يُسمح برفع ملفات الصور (JPG, PNG, GIF) أو PDF. الحد الأقصى للحجم: 10 ميجابايت
                        </small>
                    </div>
                    
                    <button type="submit" class="btn btn-secondary btn-large" style="width: 100%;">انشاء الحساب</button>
                </form>
                
                <p class="text-center mt-3">
                    لديك حساب بالفعل؟ <a href="login.php" style="color: var(--muted-blue); text-decoration: none; font-weight: 600;">تسجيل الدخول</a>
                </p>
                
                <p class="text-center mt-2">
                    <a href="index.php" style="color: var(--text-light); text-decoration: none;">← العودة للصفحة الرئيسية</a>
                </p>
            </div>
        </div>
    </div>
    <script>
        // Show/hide certificate field based on user type
        document.addEventListener('DOMContentLoaded', function() {
            const userTypeRadios = document.querySelectorAll('input[name="user_type"]');
            const certificateGroup = document.getElementById('certificate-group');
            const certificateInput = document.getElementById('quran_certificate');
            
            function toggleCertificateField() {
                const selectedType = document.querySelector('input[name="user_type"]:checked');
                if (selectedType && selectedType.value === 'teacher') {
                    certificateGroup.style.display = 'block';
                    certificateInput.setAttribute('required', 'required');
                } else {
                    certificateGroup.style.display = 'none';
                    certificateInput.removeAttribute('required');
                }
            }
            
            // Check initial state
            toggleCertificateField();
            
            // Add event listeners
            userTypeRadios.forEach(radio => {
                radio.addEventListener('change', toggleCertificateField);
            });
        });
    </script>
</body>
</html>


