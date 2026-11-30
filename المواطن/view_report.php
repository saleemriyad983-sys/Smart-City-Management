<?php
session_start();
include 'config/db.php'; 

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true || $_SESSION['user_role'] !== 'citizen') {
    header("location:login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("location:dashboard.php");
    exit();
}

$report_id = intval($_GET['id']);


$sql_report = "SELECT * FROM reports WHERE id = '$report_id' AND citizen_id = '$user_id' LIMIT 1";
$res_report = $coon->query($sql_report);

if (!$res_report || $res_report->num_rows == 0) {
    header("location:dashboard.php");
    exit();
}

$report = $res_report->fetch_assoc();


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_comment'])) {
    $comment_text = mysqli_real_escape_string($coon, trim($_POST['comment_text']));
    if (!empty($comment_text)) {
        $sql_comment = "INSERT INTO report_comments (report_id, user_id, comment_text) VALUES ('$report_id', '$user_id', '$comment_text')";
        $coon->query($sql_comment);
        header("location:view_report.php?id=" . $report_id);
        exit();
    }
}


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_rating'])) {
    $rating = intval($_POST['rating']);
    $rating_feedback = mysqli_real_escape_string($coon, trim($_POST['rating_feedback']));
    
    if ($rating >= 1 && $rating <= 5) {
        $sql_rate = "UPDATE reports SET rating = '$rating', rating_feedback = '$rating_feedback' WHERE id = '$report_id' AND citizen_id = '$user_id'";
        $coon->query($sql_rate);
        header("location:view_report.php?id=" . $report_id . "&rate=success");
        exit();
    }
}


$sql_comments = "SELECT rc.*, u.fullname, u.role FROM report_comments rc JOIN users u ON rc.user_id = u.id WHERE rc.report_id = '$report_id' ORDER BY rc.id ASC";
$res_comments = $coon->query($sql_comments);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفاصيل البلاغ #<?php echo $report['id']; ?></title>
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
        .detail-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        .comment-bubble {
            border-radius: 15px;
            background-color: #f1f3f5;
            padding: 12px 18px;
            margin-bottom: 10px;
        }
        .comment-citizen {
            background-color: #e3fafc;
            border-right: 4px solid #0c8599;
        }
        .comment-officer {
            background-color: #ebfbee;
            border-right: 4px solid #2b8a3e;
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="dashbord.php">
                <i class="fa-solid fa-city me-2"></i> بوابة المواطن الذكية
            </a>
            <div class="d-flex align-items-center text-white">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm me-3"><i class="fa-solid fa-arrow-right"></i> العودة للرئيسية</a>
            </div>
        </div>
    </nav>

    <div class="container mb-5" style="max-width: 900px;">
        
        <?php if (isset($_GET['rate']) && $_GET['rate'] == 'success'): ?>
            <div class="alert alert-success d-flex align-items-center mb-4" role="alert">
                <i class="fa-solid fa-circle-check fa-lg me-2"></i>
                <div>شكرًا جزيلاً لك! تم تسجيل تقييمك ورأيك بنجاح لدعم تحسين خدمات المدينة الذكية.</div>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-md-7">
                <div class="card detail-card p-4 bg-white mb-4">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
                        <h4 class="fw-bold mb-0 text-dark">بلاغ رقم #<?php echo $report['id']; ?></h4>
                        <span>
                            <?php 
                            $status = $report['status'];
                            if ($status == 'pending') {
                                echo '<span class="badge bg-warning text-dark">قيد الانتظار</span>';
                            } elseif ($status == 'assigned') {
                                echo '<span class="badge bg-info">تم التكليف</span>';
                            } elseif ($status == 'processing') {
                                echo '<span class="badge bg-primary">قيد المعالجة</span>';
                            } elseif ($status == 'completed') {
                                echo '<span class="badge bg-success">تم الحل والإصلاح</span>';
                            } else {
                                echo '<span class="badge bg-danger">مرفوض</span>';
                            }
                            ?>
                        </span>
                    </div>

                    <h5 class="fw-bold text-primary mb-3"><?php echo htmlspecialchars($report['title']); ?></h5>
                    
                    <p class="text-secondary mb-4" style="line-height: 1.8;">
                        <strong>تفاصيل المشكلة:</strong><br>
                        <?php echo nl2br(htmlspecialchars($report['description'])); ?>
                    </p>

                    <div class="row g-2 mb-4 bg-light p-3 rounded-3 small">
                        <div class="col-6"><strong>التصنيف:</strong> <?php echo htmlspecialchars($report['category']); ?></div>
                        <div class="col-6"><strong>درجة الخطورة:</strong> <?php echo htmlspecialchars($report['priority']); ?></div>
                        <div class="col-12 mt-2"><strong>الموقع:</strong> <i class="fa-solid fa-location-dot text-danger"></i> <?php echo htmlspecialchars($report['location']); ?></div>
                        <div class="col-12 mt-2"><strong>تاريخ الإرسال:</strong> <?php echo date('Y/m/d - H:i', strtotime($report['created_at'])); ?></div>
                    </div>

                    <?php if (!empty($report['image'])): ?>
                        <div class="mb-4">
                            <strong class="d-block mb-2">الصورة المرفقة:</strong>
                            <img src="<?php echo $report['image']; ?>" class="img-fluid rounded-3 border w-100" style="max-height: 350px; object-fit: cover;" alt="صورة البلاغ">
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($report['admin_comment'])): ?>
                        <div class="alert alert-info border-0 rounded-3 p-3">
                            <h6 class="fw-bold"><i class="fa-solid fa-reply"></i> ملاحظة وتوجيهات البلدية:</h6>
                            <p class="mb-0 small"><?php echo htmlspecialchars($report['admin_comment']); ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($report['status'] == 'completed'): ?>
                    <div class="card detail-card p-4 bg-white">
                        <h5 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fa-solid fa-star text-warning"></i> تقييم سرعة الاستجابة والحل</h5>
                        
                        <?php if (empty($report['rating'])): ?>
                            <form action="view_report.php?id=<?php echo $report['id']; ?>" method="POST">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">التقييم العام للخدمة</label>
                                    <select class="form-select" name="rating" required>
                                        <option value="" disabled selected>اختر التقييم من 1 لـ 5 نجوم...</option>
                                        <option value="5">⭐⭐⭐⭐⭐ ممتاز وسريع جداً</option>
                                        <option value="4">⭐⭐⭐⭐ جيد جداً</option>
                                        <option value="3">⭐⭐⭐ متوسط الاستجابة</option>
                                        <option value="2">⭐⭐ مقبول</option>
                                        <option value="1">⭐ ضعيف وغير مرضٍ</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">اكتب ملاحظاتك عن الخدمة (اختياري)</label>
                                    <textarea class="form-control" name="rating_feedback" rows="3" placeholder="ملاحظاتك تساعدنا على تقديم الأفضل..."></textarea>
                                </div>
                                <button type="submit" name="submit_rating" class="btn btn-success w-100 rounded-pill py-2">إرسال التقييم</button>
                            </form>
                        <?php else: ?>
                            <div class="p-3 bg-light rounded-3 text-center">
                                <div class="fs-4 text-warning mb-2">
                                    <?php echo str_repeat('⭐', $report['rating']); ?>
                                </div>
                                <p class="mb-0 text-secondary"><?php echo !empty($report['rating_feedback']) ? htmlspecialchars($report['rating_feedback']) : 'تم التقييم بدون تعليقات إضافية.'; ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-md-5">
                <div class="card detail-card p-4 bg-white">
                    <h5 class="fw-bold mb-3 text-dark"><i class="fa-solid fa-comments text-primary me-1"></i> التحديثات والمناقشة</h5>
                    <p class="text-muted small">يمكنك إضافة تحديثات على البلاغ من هنا مثل "تم إخلاء المكان من المارة" أو معلومات تهم الفرق الميدانية.</p>
                    
                    <div class="comment-section mb-4" style="max-height: 400px; overflow-y: auto;">
                        <?php if ($res_comments && $res_comments->num_rows > 0): ?>
                            <?php while($comment = $res_comments->fetch_assoc()): ?>
                                <div class="comment-bubble <?php echo ($comment['role'] == 'citizen') ? 'comment-citizen' : 'comment-officer'; ?>">
                                    <div class="d-flex justify-content-between mb-1">
                                        <strong class="small"><?php echo htmlspecialchars($comment['fullname']); ?> (<?php echo ($comment['role'] == 'citizen') ? 'مواطن' : 'موظف طوارئ'; ?>)</strong>
                                        <span class="text-muted" style="font-size: 0.7rem;"><?php echo date('m/d H:i', strtotime($comment['created_at'])); ?></span>
                                    </div>
                                    <p class="mb-0 small" style="white-space: pre-line;"><?php echo htmlspecialchars($comment['comment_text']); ?></p>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-muted small text-center my-4">لا توجد أي تعليقات أو تحديثات إضافية على هذا البلاغ بعد.</p>
                        <?php endif; ?>
                    </div>

                    <form action="view_report.php?id=<?php echo $report['id']; ?>" method="POST">
                        <div class="mb-2">
                            <textarea class="form-control" name="comment_text" rows="3" placeholder="اكتب تحديثاً أو استفساراً جديداً..." required></textarea>
                        </div>
                        <button type="submit" name="submit_comment" class="btn btn-primary btn-sm rounded-pill w-100 py-2">
                            <i class="fa-solid fa-paper-plane me-1"></i> إرسال التحديث
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>