<?php
session_start();
include 'config/db.php'; 

if (isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] == true) {
    header("location:dashboard.php");
    exit();
}

$email = "";
$password = "";
$email_error = "";
$password_error = "";
$error_message = "";
$register_success = "";

if (isset($_GET['register']) && $_GET['register'] == 'success') {
    $register_success = "تم إنشاء حسابك بنجاح! يمكنك الآن تسجيل الدخول باستخدام بياناتك.";
}

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email_error = "يرجى إدخال بريد إلكتروني صحيح.";
    }

    if (empty($password)) {
        $password_error = "يرجى إدخال كلمة المرور.";
    }

    if (empty($email_error) && empty($password_error)) {

        $secure_email = $coon->real_escape_string($email);
     
        $sql = "SELECT * FROM users WHERE email = '$secure_email' LIMIT 1";
        $result = $coon->query($sql);

        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();

            if (password_verify($password, $user['password']) || $password === $user['password']) {

                $_SESSION['user_logged_in'] = true;
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['fullname'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role']; 

                header("location:dashboard.php");
                exit();
            } else {
                $error_message = "كلمة المرور غير صحيحة!";
            }
        } else {
            $error_message = "البريد الإلكتروني غير مسجل بالسيستم!";
        }
    } else {
        $error_message = "يرجى تصحيح الأخطاء أدناه والمحاولة مجدداً.";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - بوابة المواطن</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background-color: #f4f7f6;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .auth-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            background-color: #fff;
            width: 100%;
        }
        .auth-header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            padding: 30px;
            text-align: center;
            color: #fff;
        }
        .btn-primary-custom {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            border: none;
            transition: all 0.3s ease;
        }
        .btn-primary-custom:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card auth-card">
                    <div class="auth-header text-center">
                        <i class="fa-solid fa-city fa-3x mb-3"></i>
                        <h3 class="fw-bold mb-1">بوابة المواطن</h3>
                        <p class="text-white-50 mb-0 small">نظام إدارة الطوارئ والخدمات الذكية للمدن</p>
                    </div>

                    <div class="card-body p-4 p-sm-5">
                        <h4 class="fw-bold text-center mb-4 text-dark">تسجيل الدخول</h4>

                        <?php if (!empty($register_success)): ?>
                            <div class="alert alert-success d-flex align-items-center mb-4" role="alert">
                                <i class="fa-solid fa-circle-check me-2"></i>
                                <div><?php echo htmlspecialchars($register_success); ?></div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($error_message)): ?>
                            <div class="alert alert-danger d-flex align-items-center mb-4" role="alert">
                                <i class="fa-solid fa-circle-exclamation me-2"></i>
                                <div><?php echo htmlspecialchars($error_message); ?></div>
                            </div>
                        <?php endif; ?>

                        <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']) ?>" method="post">
                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold text-secondary">البريد الإلكتروني</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i class="fa-regular fa-envelope text-muted"></i></span>
                                    <input type="email" name="email" class="form-control border-start-0" placeholder="yourname@domain.com" required value="<?php echo htmlspecialchars($email) ?>">
                                </div>
                                <?php if (!empty($email_error)): ?>
                                    <span class="text-danger small mt-1 d-block"><i class="fa-solid fa-circle-info me-1"></i> <?php echo htmlspecialchars($email_error) ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold text-secondary">كلمة المرور</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-lock text-muted"></i></span>
                                    <input type="password" name="password" class="form-control border-start-0" placeholder="••••••••" required value="<?php echo htmlspecialchars($password) ?>">
                                </div>
                                <?php if (!empty($password_error)): ?>
                                    <span class="text-danger small mt-1 d-block"><i class="fa-solid fa-circle-info me-1"></i> <?php echo htmlspecialchars($password_error) ?></span>
                                <?php endif; ?>
                            </div>

                            <button type="submit" class="btn btn-primary-custom w-100 py-2.5 text-white mb-3">دخول إلى لوحة التحكم</button>

                            <div class="text-center mt-4">
                                <span class="text-muted small">ليس لديك حساب مواطن؟</span>
                                <br>
                                <a href="register.php" class="text-primary fw-bold text-decoration-none small">إنشاء حساب جديد الآن</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>