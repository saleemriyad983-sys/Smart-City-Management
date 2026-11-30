<?php
session_start();
include 'config/db.php';

$error_msg = "";

// إذا كان المستخدم مسجل دخوله مسبقاً، نوجهه فوراً للوحة التحكم المناسبة لدوره
if (isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true) {
    $role = $_SESSION['user_role'] ?? 'admin';
    if ($role === 'admin') {
        header("Location: admin_dashboard.php");
    } elseif ($role === 'supervisor') {
        header("Location: ../المشرف العام/supervisor_dashboard.php");
    } elseif ($role === 'officer') {
        header("Location: ../موظف الطوارئ/officer_dashboard.php");
    } else {
        header("Location: ../المواطن/dashboard.php");
    }
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (!empty($email) && !empty($password)) {
        $stmt = $coon->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password']) || $password === $user['password']) {
                
                $_SESSION['user_logged_in'] = true;
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['fullname'] ?? $user['name'];
                $_SESSION['user_role'] = $user['role']; 

                // التوجيه بناءً على دور المستخدم مع ضبط مسارات المجلدات
                if ($user['role'] === 'admin') {
                    header("Location: admin_dashboard.php");
                } elseif ($user['role'] === 'supervisor') {
                    header("Location: ../المشرف العام/supervisor_dashboard.php");
                } elseif ($user['role'] === 'officer') {
                    header("Location: ../موظف الطوارئ/officer_dashboard.php");
                } else {
                    header("Location: ../المواطن/dashboard.php");
                }
                exit();
            } else {
                $error_msg = "كلمة المرور غير صحيحة!";
            }
        } else {
            $error_msg = "البريد الإلكتروني غير مسجل بالنظام!";
        }
        $stmt->close();
    } else {
        $error_msg = "يرجى تعبئة كافة الحقول المطلوبة.";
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background: linear-gradient(135deg, #0f2027 0%, #203a43 50%, #2c5364 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }

        .login-card {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
            overflow: hidden;
            width: 100%;
            max-width: 450px;
            border: none;
        }

        .login-header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: #ffffff;
            padding: 30px 20px;
            text-align: center;
        }

        .login-header i {
            font-size: 3rem;
            margin-bottom: 10px;
            color: #f1c40f;
        }

        .login-body {
            padding: 35px 30px;
        }

        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 1px solid #ced4da;
        }

        .form-control:focus {
            box-shadow: 0 0 10px rgba(30, 60, 114, 0.2);
            border-color: #1e3c72;
        }

        .btn-login {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 12px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 1.1rem;
            border: none;
            transition: all 0.3s ease;
        }

        .btn-login:hover {
            background: linear-gradient(135deg, #2a5298 0%, #1e3c72 100%);
            color: #fff;
            transform: translateY(-2px);
        }

        .input-group-text {
            background-color: #f8f9fa;
            border-radius: 10px;
        }

        .footer-links a {
            color: #1e3c72;
            text-decoration: none;
            font-weight: 600;
        }

        .footer-links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="login-header">
            <i class="fa-solid fa-shield-halved"></i>
            <h4 class="fw-bold mb-1">نظام إدارة الطوارئ</h4>
            <p class="small text-white-50 mb-0">بوابة تسجيل الدخول الموحدة</p>
        </div>

        <div class="login-body">
            
            <?php if (!empty($error_msg)): ?>
                <div class="alert alert-danger alert-dismissible fade show text-center" role="alert">
                    <i class="fa-solid fa-circle-exclamation me-1"></i> <?php echo $error_msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                
                <div class="mb-4">
                    <label class="form-label fw-bold text-secondary">البريد الإلكتروني</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-envelope text-muted"></i></span>
                        <input type="email" name="email" class="form-control" placeholder="name@example.com" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold text-secondary">كلمة المرور</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-lock text-muted"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                </div>

                <button type="submit" name="login" class="btn btn-login w-100 mb-3 shadow-sm">
                    <i class="fa-solid fa-right-to-bracket me-2"></i> تسجيل الدخول
                </button>

            </form>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>