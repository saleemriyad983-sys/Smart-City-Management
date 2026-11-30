<?php
session_start();

include 'config/db.php';

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = mysqli_real_escape_string($coon, $_POST['email']);
    $password = $_POST['password']; 

    if (!empty($email) && !empty($password)) {

        $sql = "SELECT * FROM users WHERE email = '$email' AND password = '$password' AND role = 'officer' LIMIT 1";
        $result = $coon->query($sql);

        if ($result && $result->num_rows > 0) {
            $user_data = $result->fetch_assoc();
            
            $_SESSION['user_logged_in'] = true;
            $_SESSION['user_id'] = $user_data['id'];
            $_SESSION['user_name'] = $user_data['fullname'] ?? $user_data['name']; 
            $_SESSION['user_role'] = $user_data['role'];

            // تم التحديث إلى الاسم الجديد
            header("location: officer_dashboard.php");
            exit();
        } else {
            $error_message = "البريد الإلكتروني أو كلمة المرور غير صحيحة، أو لا تملك صلاحية موظف طوارئ.";
        }
    } else {
        $error_message = "يرجى ملء جميع الحقول المطلوبة.";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل دخول - موظفي الطوارئ</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="./css/login.css">
</head>
<body>

<div class="login-card">
    <div class="login-header text-center py-4">
        <i class="fa-solid fa-user-shield fa-3x mb-2"></i>
        <h4 class="fw-bold mb-0">بوابة موظف الطوارئ الميداني</h4>
        <small>نظام إدارة الطوارئ والخدمات الذكية</small>
    </div>
    
    <div class="p-4">
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger d-flex align-items-center" role="alert">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                <div><?php echo $error_message; ?></div>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="mb-3">
                <label for="email" class="form-label fw-bold text-secondary">البريد الإلكتروني للموظف</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fa-solid fa-envelope text-muted"></i></span>
                    <input type="email" name="email" id="email" class="form-control" placeholder="name@example.com" required>
                </div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label fw-bold text-secondary">كلمة المرور</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fa-solid fa-lock text-muted"></i></span>
                    <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required>
                </div>
            </div>

            <button type="submit" class="btn btn-success w-100 py-2 rounded-pill fw-bold text-white shadow-sm" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); border:none;">
                <i class="fa-solid fa-right-to-bracket me-1"></i> تسجيل الدخول للوحة التحكم
            </button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>