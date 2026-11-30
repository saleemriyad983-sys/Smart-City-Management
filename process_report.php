<?php
session_start();
include 'config/db.php';

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true || $_SESSION['user_role'] !== 'officer') {
    header("location:login.php");
    exit();
}

$user_id = $_SESSION['user_id'] ?? 0;
$report_id = intval($_GET['id'] ?? 0);

$msg = "";
$msg_type = "";

$stmt = $coon->prepare("SELECT * FROM reports WHERE id = ? AND officer_id = ?");
$stmt->bind_param("ii", $report_id, $user_id);
$stmt->execute();
$report = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$report) {
    die("<div style='text-align:center; padding:50px; font-family:Cairo;'><h3>عذراً! البلاغ غير موجود أو ليس لديك صلاحية الوصول إليه.</h3><a href='officer_dashboard.php'>العودة للوحة التحكم</a></div>");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_report'])) {
    $status = $_POST['status'];
    $comment = trim($_POST['comment']);

    if (in_array($status, ['processing', 'completed'])) {
        $stmt_u = $coon->prepare("UPDATE reports SET status = ? WHERE id = ?");
        $stmt_u->bind_param("si", $status, $report_id);
        
        if ($stmt_u->execute()) {
            if (!empty($comment)) {
                $stmt_c = $coon->prepare("INSERT INTO report_comments (report_id, user_id, comment) VALUES (?, ?, ?)");
                $stmt_c->bind_param("iis", $report_id, $user_id, $comment);
                $stmt_c->execute();
                $stmt_c->close();
            }
            $msg = "تم تحديث حالة البلاغ وإضافة الملاحظة بنجاح!";
            $msg_type = "success";
            $report['status'] = $status;
        } else {
            $msg = "حدث خطأ أثناء التحديث.";
            $msg_type = "danger";
        }
        $stmt_u->close();
    }
}

$comments_res = $coon->query("SELECT report_comments.*, users.fullname 
                              FROM report_comments 
                              LEFT JOIN users ON report_comments.user_id = users.id 
                              WHERE report_id = '$report_id' 
                              ORDER BY report_comments.id DESC");
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>معالجة البلاغ #<?php echo $report_id; ?> - إدارة الطوارئ</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Cairo', sans-serif; background-color: #f4f6f9; }
        .card-custom { border: none; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
    </style>
</head>

<body>

    <div class="container my-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold"><i class="fa-solid fa-sliders text-success me-2"></i> معالجة وتحديث البلاغ رقم #<?php echo $report_id; ?></h3>
            <a href="officer_dashboard.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-right me-1"></i> العودة للوحة التحكم</a>
        </div>

        <?php if (!empty($msg)): ?>
            <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show">
                <i class="fa-solid fa-circle-check me-2"></i> <?php echo $msg; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-md-7">
                <div class="card card-custom p-4 mb-4">
                    <h5 class="fw-bold border-bottom pb-2 mb-3 text-primary"><i class="fa-solid fa-circle-info me-2"></i> بيانات البلاغ المقدم</h5>
                    <div class="mb-3">
                        <label class="text-muted small">عنوان البلاغ:</label>
                        <h4 class="fw-bold"><?php echo htmlspecialchars($report['title']); ?></h4>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="text-muted small">التصنيف:</label>
                            <div><span class="badge bg-secondary"><?php echo htmlspecialchars($report['category'] ?? 'عام'); ?></span></div>
                        </div>
                        <div class="col-6">
                            <label class="text-muted small">الموقع / العنوان:</label>
                            <div><i class="fa-solid fa-location-dot text-danger me-1"></i> <?php echo htmlspecialchars($report['location'] ?? 'غير محدد'); ?></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted small">تفاصيل الوصف:</label>
                        <p class="p-3 bg-light rounded border"><?php echo nl2br(htmlspecialchars($report['description'] ?? 'لا يوجد وصف إضافي')); ?></p>
                    </div>
                </div>
                <div class="card card-custom p-4">
                    <h5 class="fw-bold border-bottom pb-2 mb-3 text-dark"><i class="fa-solid fa-comments me-2 text-warning"></i> سجل الملاحظات والتحديثات الميدانية</h5>
                    <?php if ($comments_res && $comments_res->num_rows > 0): ?>
                        <div class="list-group list-group-flush">
                            <?php while($c = $comments_res->fetch_assoc()): ?>
                                <div class="list-group-item px-0 border-bottom py-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <strong class="text-dark"><i class="fa-solid fa-user-shield text-secondary me-1"></i> <?php echo htmlspecialchars($c['fullname'] ?? 'الموظف المسؤول'); ?></strong>
                                        <small class="text-muted"><?php echo date('Y/m/d H:i', strtotime($c['created_at'])); ?></small>
                                    </div>
                                    <p class="mb-0 text-secondary"><?php echo nl2br(htmlspecialchars($c['comment'])); ?></p>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted mb-0">لا توجد ملاحظات سابقة مدونة على هذا البلاغ.</p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-5">
                <div class="card card-custom p-4">
                    <h5 class="fw-bold border-bottom pb-2 mb-3 text-success"><i class="fa-solid fa-pen-to-square me-2"></i> تحديث الحالة والإجراءات</h5>
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label fw-bold">اختر حالة البلاغ:</label>
                            <select name="status" class="form-select form-select-lg fs-6" required>
                                <option value="processing" <?php if($report['status'] == 'processing') echo 'selected'; ?>>قيد المعالجة (Processing)</option>
                                <option value="completed" <?php if($report['status'] == 'completed') echo 'selected'; ?>>مكتمل وتم الحل (Completed)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">إضافة ملاحظة ميدانية جديدة:</label>
                            <textarea name="comment" class="form-control" rows="4" placeholder="اكتب التفاصيل الميدانية للإجراء المتخذ..."></textarea>
                        </div>
                        <button type="submit" name="update_report" class="btn btn-success w-100 fw-bold py-2">
                            <i class="fa-solid fa-floppy-disk me-1"></i> حفظ وتحديث البلاغ
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>