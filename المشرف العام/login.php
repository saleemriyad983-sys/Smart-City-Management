<?php
session_start();

include 'config/db.php';

$error_message = "";

// إذا كان المستخدم مسجل دخوله من قبل، نوجهه مباشرة للمكان الصحيح حسب دور الوظيفي
if (isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true) {
    $role = $_SESSION['user_role'] ?? 'citizen';
    if ($role === 'supervisor') {
        header("Location: supervisor_dashboard.php");
    } elseif ($role === 'officer') {
        header("Location: ../موظف الطوارئ/officer_dashboard.php");
    } elseif ($role === 'admin') {
        header("Location: ../مدير النظام/admin_dashboard.php");
    } else {
        header("Location: ../المواطن/dashboard.php");
    }
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (!empty($email) && !empty($password)) {

        $stmt = $coon->prepare("SELECT id, fullname, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();

            if (password_verify($password, $user['password']) || $password === $user['password']) {
                $_SESSION['user_logged_in'] = true;
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['fullname'];
                $_SESSION['user_role'] = $user['role'];

                // التوجيه الصحيح بناءً على الدور بعد نجاح تسجيل الدخول
                if ($user['role'] === 'supervisor') {
                    header("Location: supervisor_dashboard.php");
                } elseif ($user['role'] === 'officer') {
                    header("Location: ../موظف الطوارئ/officer_dashboard.php");
                } elseif ($user['role'] === 'admin') {
                    header("Location: ../مدير النظام/admin_dashboard.php");
                } else {
                    header("Location: ../المواطن/dashboard.php");
                }
                exit();
            } else {
                $error_message = "كلمة المرور غير صحيحة!";
            }
        } else {
            $error_message = "البريد الإلكتروني غير مسجل بالنظام!";
        }
        $stmt->close();
    } else {
        $error_message = "يرجى تعبئة كافة الحقول المطلوبة.";
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - نظام إدارة الطوارئ الذكي</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background: linear-gradient(135deg, #0f2027 0%, #203a43 50%, #2c5364 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-card {
            background-color: #ffffff;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            width: 100%;
            max-width: 450px;
        }

        .login-header {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
            padding: 30px 20px;
            text-align: center;
        }

        .btn-login {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            border: none;
            color: white;
            font-weight: bold;
            padding: 12px;
            border-radius: 10px;
        }

        .btn-login:hover {
            opacity: 0.95;
            color: white;
        }
    </style>
</head>

<body>

    <div class="container p-3">
        <div class="login-card mx-auto">
            <div class="login-header">
                <i class="fa-solid fa-shield-halved fa-3x mb-2"></i>
                <h4 class="fw-bold mb-1">نظام إدارة الطوارئ الذكي</h4>
                <p class="small mb-0 opacity-75">بوابة الدخول الموحدة للمستخدمين والكوادر</p>
            </div>

            <div class="p-4">
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show text-center" role="alert">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i> <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label fw-bold"><i class="fa-solid fa-envelope text-secondary me-1"></i> البريد الإلكتروني</label>
                        <input type="email" name="email" class="form-control form-control-lg fs-6" placeholder="مثال: super@gmail.com" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold"><i class="fa-solid fa-lock text-secondary me-1"></i> كلمة المرور</label>
                        <input type="password" name="password" class="form-control form-control-lg fs-6" placeholder="••••••••" required>
                    </div>

                    <button type="submit" name="login" class="btn btn-login w-100 fs-6 mb-3">
                        <i class="fa-solid fa-right-to-bracket me-2"></i> تسجيل الدخول
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>