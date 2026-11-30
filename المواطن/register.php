<?php
session_start();
include 'config/db.php'; 

if (isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] == true) {
    header("location:dashboard.php");
    exit();
}

$fullname = "";
$email = "";
$phone = "";
$password = "";

$fullname_error = "";
$phone_error = "";
$email_error = "";
$password_error = "";
$error_msg = "";

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = trim($_POST['password']);

    $pattern_fullname = "/^[\x{0621}-\x{064A}\s]{3,100}$/u";
    if (!preg_match($pattern_fullname, $fullname)) {
        $fullname_error = "يرجى إدخال الاسم الثلاثي بالحروف العربية فقط وبدون أرقام أو رموز.";
    }

    $pattern_email = "/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/";
    if (!preg_match($pattern_email, $email)) {
        $email_error = "يرجى إدخال بريد إلكتروني صحيح.";
    }

    $pattern_phone = "/^(059|056)[0-9]{7}$/";
    if (!preg_match($pattern_phone, $phone)) {
        $phone_error = "يجب أن يبدأ رقم الهاتف بـ 059 أو 056 ويتكون من 10 أرقام تماماً.";
    }

    $pattern_password = "/^[0-9]{4,8}$/";
    if (!preg_match($pattern_password, $password)) {
        $password_error = "يجب أن تتكون كلمة المرور من أرقام فقط، ولا تقل عن 4 أرقام ولا تزيد عن 8.";
    }

    if (empty($fullname_error) && empty($email_error) && empty($phone_error) && empty($password_error)) {
        
        $secure_fullname = $coon->real_escape_string($fullname);
        $secure_email    = $coon->real_escape_string($email);
        $secure_phone    = $coon->real_escape_string($phone);
        
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $check_query = "SELECT id FROM users WHERE email = '$secure_email' OR phone = '$secure_phone' LIMIT 1";
        $check_result = $coon->query($check_query);

        if ($check_result && $check_result->num_rows > 0) {
            $error_msg = "البريد الإلكتروني أو رقم الهاتف مسجل مسبقاً في النظام!";
        } else {
            $sql = "INSERT INTO users (fullname, email, phone, password, role) 
                    VALUES ('$secure_fullname', '$secure_email', '$secure_phone', '$hashed_password', 'citizen')";

            if ($coon->query($sql) === TRUE) {
                header("location:login.php?register=success");
                exit();
            } else {
                $error_msg = "حدث خطأ أثناء إنشاء الحساب: " . $coon->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء حساب مواطن جديد - بوابة الطوارئ</title>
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

        .error-text {
            color: #dc3545;
            font-size: 0.8rem;
            margin-top: 5px;
            display: block;
            width: 100%;
        }
    </style>
</head>

<body>

    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card auth-card">
                    
                    <div class="auth-header">
                        <i class="fa-solid fa-user-plus fa-3x mb-3"></i>
                        <h3 class="fw-bold mb-1">بوابة المواطن</h3>
                        <p class="text-white-50 mb-0 small">إنشاء حساب مواطن جديد للاستفادة من الخدمات الذكية</p>
                    </div>

                    <div class="card-body p-4 p-sm-5">
                        <h4 class="fw-bold text-center mb-4 text-dark">تسجيل حساب جديد</h4>

                        <?php if (!empty($error_msg)): ?>
                            <div class="alert alert-danger d-flex align-items-center mb-4" role="alert">
                                <i class="fa-solid fa-circle-exclamation me-2"></i>
                                <div><?php echo htmlspecialchars($error_msg); ?></div>
                            </div>
                        <?php endif; ?>

                        <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']) ?>" method="POST" novalidate>

                            <div class="mb-3">
                                <label class="form-label fw-semibold text-secondary">الاسم الكامل</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i class="fa-regular fa-user text-muted"></i></span>
                                    <input type="text" name="fullname" class="form-control border-start-0 <?php echo !empty($fullname_error) ? 'is-invalid' : ''; ?>" placeholder="أدخل اسمك الثلاثي" required value="<?php echo htmlspecialchars($fullname); ?>">
                                </div>
                                <?php if (!empty($fullname_error)): ?>
                                    <span class="error-text"><i class="fa-solid fa-circle-info me-1"></i> <?php echo $fullname_error; ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold text-secondary">البريد الإلكتروني</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i class="fa-regular fa-envelope text-muted"></i></span>
                                    <input type="email" name="email" class="form-control border-start-0 <?php echo !empty($email_error) ? 'is-invalid' : ''; ?>" placeholder="yourname@domain.com" required value="<?php echo htmlspecialchars($email); ?>">
                                </div>
                                <?php if (!empty($email_error)): ?>
                                    <span class="error-text"><i class="fa-solid fa-circle-info me-1"></i> <?php echo $email_error; ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold text-secondary">رقم الهاتف</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-phone text-muted"></i></span>
                                    <input type="tel" name="phone" class="form-control border-start-0 <?php echo !empty($phone_error) ? 'is-invalid' : ''; ?>" placeholder="059XXXXXXX" required value="<?php echo htmlspecialchars($phone); ?>">
                                </div>
                                <?php if (!empty($phone_error)): ?>
                                    <span class="error-text"><i class="fa-solid fa-circle-info me-1"></i> <?php echo $phone_error; ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold text-secondary">كلمة المرور</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-lock text-muted"></i></span>
                                    <input type="password" name="password" class="form-control border-start-0 <?php echo !empty($password_error) ? 'is-invalid' : ''; ?>" placeholder="أرقام فقط (من 4 إلى 8)" required value="<?php echo htmlspecialchars($password); ?>">
                                </div>
                                <?php if (!empty($password_error)): ?>
                                    <span class="error-text"><i class="fa-solid fa-circle-info me-1"></i> <?php echo $password_error; ?></span>
                                <?php endif; ?>
                            </div>

                            <button type="submit" class="btn btn-primary-custom w-100 py-2.5 text-white mb-3">إنشاء الحساب وانطلاق</button>

                            <div class="text-center mt-4">
                                <span class="text-muted small">لديك حساب بالفعل؟</span>
                                <br>
                                <a href="login.php" class="text-primary fw-bold text-decoration-none small">تسجيل الدخول الآن</a>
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