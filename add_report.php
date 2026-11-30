<?php
session_start();

include 'config/db.php';

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true || $_SESSION['user_role'] !== 'citizen') {
    header("location:login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

$success_msg = "";
$error_msg = "";

$titel_error = "";
$category_error = "";
$priority_error = "";
$description_error = "";
$location_desc_error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title = mysqli_real_escape_string($coon, $_POST['title']);
    $category = mysqli_real_escape_string($coon, $_POST['category']);
    $priority = mysqli_real_escape_string($coon, $_POST['priority']);
    $description = mysqli_real_escape_string($coon, $_POST['description']);
    $location_desc = mysqli_real_escape_string($coon, $_POST['location_desc']);

    $pattern_title = "/^[\p{Arabic}a-zA-Z0-9\s]{5,100}$/u";
    if (!preg_match($pattern_title, $title)) {
        $titel_error = "عنوان البلاغ يجب أن يحتوي على 5 أحرف على الأقل.";
    }

    if (empty($_POST['category'])) {
        $category_error = "يرجى اختيار تصنيف البلاغ.";
    }

    if (empty($_POST['priority'])) {
        $priority_error = "يرجى اختيار درجة الخطورة.";
    }

    $pattern_description = "/^[\p{Arabic}a-zA-Z0-9\s.,،:؛!?()-]{10,1000}$/u";
    if (!preg_match($pattern_description, $description)) {
        $description_error = "تفاصيل المشكلة يجب أن تحتوي على 10 أحرف على الأقل.";
    }

    $pattern_location_desc = "/^[\p{Arabic}a-zA-Z0-9\s\-]{5,150}$/u";
    if (!preg_match($pattern_location_desc, $location_desc)) {
        $location_desc_error = "موقع المشكلة يجب أن يحتوي على 5 أحرف على الأقل.";
    }

    if (empty($titel_error) && empty($category_error) && empty($priority_error) && empty($description_error) && empty($location_desc_error)) {

        $target_dir = "images";
        $image_path = "";
        if (isset($_FILES['report_image']) && $_FILES['report_image']['error'] == 0) {
            $target_dir = "uploads/";

            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }

            $file_name = time() . '_' . basename($_FILES["report_image"]["name"]);
            $target_file = $target_dir . $file_name;
            $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

            $allowed_types = array("jpg", "jpeg", "png", "gif");
            if (in_array($imageFileType, $allowed_types)) {
                if (move_uploaded_file($_FILES["report_image"]["tmp_name"], $target_file)) {
                    $image_path = $target_file;
                } else {
                    $error_msg = "حدث خطأ أثناء رفع الصورة.";
                }
            } else {
                $error_msg = "عذراً، فقط ملفات JPG, JPEG, PNG & GIF مسموح بها.";
            }
        }
        if (empty($error_msg)) {

            $check_citizen = $coon->query("SELECT id FROM citizens WHERE id = '$user_id' LIMIT 1");

            if (!$check_citizen || $check_citizen->num_rows == 0) {
                $coon->query("INSERT INTO citizens (id) VALUES ('$user_id')");
            }

            $sql = "INSERT INTO reports (citizen_id, title, category, priority, description, location, image, status, created_at) 
            VALUES ('$user_id', '$title', '$category', '$priority', '$description', '$location_desc', '$image_path', 'pending', NOW())";

            if ($coon->query($sql) === TRUE) {
                header("location:dashboard.php");
                exit();
            } else {
                $error_msg = "خطأ في تقديم البلاغ: " . $coon->error;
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
    <title>تقديم بلاغ جديد - بوابة الطوارئ</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background-color: #f8f9fa;
        }

        .navbar-custom {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
        }

        .form-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .btn-gradient {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            border: none;
            color: #fff;
            transition: all 0.3s ease;
        }

        .btn-gradient:hover {
            opacity: 0.9;
            color: #fff;
        }

        .error-feedback {
            color: #dc3545;
            font-size: 0.85rem;
            margin-top: 5px;
            display: block;
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="dashbord.php">
                <i class="fa-solid fa-city me-2"></i> بوابة المواطن الذكية
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php"><i class="fa-solid fa-house-user me-1"></i> الرئيسية</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="add_report.php"><i class="fa-solid fa-paper-plane me-1"></i> تقديم بلاغ جديد</a>
                    </li>
                </ul>
                <div class="d-flex align-items-center text-white">
                    <span class="me-3"><i class="fa-regular fa-circle-user fa-lg me-1"></i> مرحباً، <strong><?php echo htmlspecialchars($user_name); ?></strong></span>
                    <a href="logout.php" class="btn btn-outline-light btn-sm"><i class="fa-solid fa-right-from-bracket"></i> خروج</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mb-5" style="max-width: 800px;">

        <div class="row mb-4">
            <div class="col">
                <h2 class="fw-bold text-dark">تقديم بلاغ طوارئ جديد</h2>
                <p class="text-secondary">يرجى ملء النموذج أدناه بالتفاصيل الصحيحة لنتمكن من التعامل مع البلاغ بأسرع وقت ممكن.</p>
            </div>
        </div>

        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger d-flex align-items-center rounded-3 shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-triangle-exclamation fa-lg me-2"></i>
                <div><?php echo $error_msg; ?></div>
            </div>
        <?php endif; ?>

        <div class="card form-card p-4">
            <h5 class="fw-bold mb-4 text-dark border-bottom pb-3">
                <i class="fa-solid fa-file-invoice text-primary me-2"></i> تفاصيل البلاغ والموقع
            </h5>

            <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST" enctype="multipart/form-data">

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="title" class="form-label fw-bold">عنوان البلاغ <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?php echo !empty($titel_error) ? 'is-invalid' : ''; ?>" id="title" name="title" value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>" placeholder="مثال: تسرب مياه، حفرة خطيرة في الشارع" required>
                        <?php if (!empty($titel_error)): ?>
                            <span class="error-feedback"><i class="fa-solid fa-circle-exclamation me-1"></i> <?php echo $titel_error; ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="category" class="form-label fw-bold">تصنيف البلاغ <span class="text-danger">*</span></label>
                        <select class="form-select <?php echo !empty($category_error) ? 'is-invalid' : ''; ?>" id="category" name="category" required>
                            <option value="" disabled selected>اختر نوع المشكلة...</option>
                            <option value="Fire" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Fire') ? 'selected' : ''; ?>>حريق (Fire)</option>
                            <option value="Medical" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Medical') ? 'selected' : ''; ?>>طبي طارئ (Medical)</option>
                            <option value="Traffic Accident" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Traffic Accident') ? 'selected' : ''; ?>>حادث سير (Traffic Accident)</option>
                            <option value="Electricity" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Electricity') ? 'selected' : ''; ?>>كهرباء وطاقة (Electricity)</option>
                            <option value="Water Problem" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Water Problem') ? 'selected' : ''; ?>>مياه وصرف صحي (Water Problem)</option>
                            <option value="Security" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Security') ? 'selected' : ''; ?>>أمن وسلامة (Security)</option>
                        </select>
                        <?php if (!empty($category_error)): ?>
                            <span class="error-feedback"><i class="fa-solid fa-circle-exclamation me-1"></i> <?php echo $category_error; ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="priority" class="form-label fw-bold">درجة الخطورة <span class="text-danger">*</span></label>
                        <select class="form-select <?php echo !empty($priority_error) ? 'is-invalid' : ''; ?>" id="priority" name="priority" required>
                            <option value="" disabled selected>اختر درجة الأولوية...</option>
                            <option value="Low" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'Low') ? 'selected' : ''; ?>>منخفضة (Low)</option>
                            <option value="Medium" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'Medium') ? 'selected' : ''; ?>>متوسطة (Medium)</option>
                            <option value="High" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'High') ? 'selected' : ''; ?>>عالية / حرجة (High)</option>
                        </select>
                        <?php if (!empty($priority_error)): ?>
                            <span class="error-feedback"><i class="fa-solid fa-circle-exclamation me-1"></i> <?php echo $priority_error; ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="location_desc" class="form-label fw-bold">موقع المشكلة بالتفصيل <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?php echo !empty($location_desc_error) ? 'is-invalid' : ''; ?>" id="location_desc" name="location_desc" value="<?php echo isset($_POST['location_desc']) ? htmlspecialchars($_POST['location_desc']) : ''; ?>" placeholder="مثال: الشارع الرئيسي بجانب مسجد النبي داوود" required>
                        <?php if (!empty($location_desc_error)): ?>
                            <span class="error-feedback"><i class="fa-solid fa-circle-exclamation me-1"></i> <?php echo $location_desc_error; ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label fw-bold">تفاصيل المشكلة بالتفصيل <span class="text-danger">*</span></label>
                    <textarea class="form-control <?php echo !empty($description_error) ? 'is-invalid' : ''; ?>" id="description" name="description" rows="4" placeholder="يرجى كتابة تفاصيل واضحة لمساعدتنا على معالجة المشكلة بدقة..." required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    <?php if (!empty($description_error)): ?>
                        <span class="error-feedback"><i class="fa-solid fa-circle-exclamation me-1"></i> <?php echo $description_error; ?></span>
                    <?php endif; ?>
                </div>

                <div class="mb-4">
                    <label for="report_image" class="form-label fw-bold">إرفاق صورة توضيحية (اختياري)</label>
                    <input class="form-control" type="file" id="report_image" name="report_image" accept="image/*">
                    <div class="form-text">يرجى رفع صور من نوع (JPG, PNG, JPEG) لا تزيد عن 2 ميجابايت لتوضيح المشكلة بشكل أكبر.</div>
                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-between">
                    <a href="dashboard.php" class="btn btn-light px-4 rounded-pill"><i class="fa-solid fa-arrow-right me-1"></i> إلغاء ورجوع</a>
                    <button type="submit" class="btn btn-gradient px-5 rounded-pill shadow-sm"><i class="fa-solid fa-paper-plane me-1"></i> إرسال البلاغ الآن</button>
                </div>

            </form>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>