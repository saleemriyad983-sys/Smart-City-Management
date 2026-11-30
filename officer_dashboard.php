<?php
session_start();

include 'config/db.php';

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true || $_SESSION['user_role'] !== 'officer') {
    header("location:login.php");
    exit();
}

$database_connection = $coon;

$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'موظف الطوارئ';

$msg = "";
$msg_type = "";

// 1. التحديث السريع لحالة البلاغ وإضافة ملاحظة ميدانية
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_update_status'])) {
    $report_id = intval($_POST['report_id']);
    $new_status = $_POST['status'];
    $notes = trim($_POST['notes'] ?? '');

    if ($report_id > 0 && in_array($new_status, ['processing', 'completed'], true)) {
        $stmt = $database_connection->prepare("UPDATE reports SET status = ? WHERE id = ? AND officer_id = ?");
        $stmt->bind_param("sii", $new_status, $report_id, $user_id);

        if ($stmt->execute()) {
            if (!empty($notes)) {
                $stmt_comment = $database_connection->prepare("INSERT INTO report_comments (report_id, user_id, comment) VALUES (?, ?, ?)");
                $stmt_comment->bind_param("iis", $report_id, $user_id, $notes);
                $stmt_comment->execute();
                $stmt_comment->close();
            }
            $msg = "تم تحديث حالة البلاغ #{$report_id} بنجاح!";
            $msg_type = "success";
        } else {
            $msg = "حدث خطأ أثناء تحديث الحالة.";
            $msg_type = "danger";
        }
        $stmt->close();
    }
}

// 2. تعديل بيانات البلاغ المسند للموظف
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_report'])) {
    $report_id = intval($_POST['report_id']);
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'عام');
    $location = trim($_POST['location'] ?? '');
    $status = trim($_POST['status'] ?? 'processing');
    $description = trim($_POST['description'] ?? '');

    $allowed_statuses = ['assigned', 'processing', 'completed'];
    if (!in_array($status, $allowed_statuses, true)) {
        $status = 'processing';
    }

    if ($report_id > 0 && $title !== '') {
        $stmt = $database_connection->prepare(
            "UPDATE reports SET title = ?, category = ?, location = ?, status = ?, description = ? WHERE id = ? AND officer_id = ?"
        );
        $stmt->bind_param("sssssii", $title, $category, $location, $status, $description, $report_id, $user_id);

        if ($stmt->execute()) {
            $msg = "تم تعديل بيانات البلاغ #{$report_id} بنجاح!";
            $msg_type = "success";
        } else {
            $msg = "حدث خطأ أثناء تعديل البلاغ.";
            $msg_type = "danger";
        }
        $stmt->close();
    } else {
        $msg = "يرجى إدخال عنوان صحيح للبلاغ.";
        $msg_type = "warning";
    }
}

// 3. حذف بلاغ مسند للموظف
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_report'])) {
    $report_id = intval($_POST['report_id']);

    if ($report_id > 0) {
        $stmt_comments = $database_connection->prepare("DELETE FROM report_comments WHERE report_id = ?");
        $stmt_comments->bind_param("i", $report_id);
        $stmt_comments->execute();
        $stmt_comments->close();

        $stmt = $database_connection->prepare("DELETE FROM reports WHERE id = ? AND officer_id = ?");
        $stmt->bind_param("ii", $report_id, $user_id);

        if ($stmt->execute()) {
            $msg = "تم حذف البلاغ #{$report_id} بنجاح!";
            $msg_type = "success";
        } else {
            $msg = "حدث خطأ أثناء حذف البلاغ.";
            $msg_type = "danger";
        }
        $stmt->close();
    }
}

$stat_total = $database_connection->query("SELECT COUNT(*) as count FROM reports WHERE officer_id = '$user_id'")->fetch_assoc()['count'] ?? 0;
$stat_new = $database_connection->query("SELECT COUNT(*) as count FROM reports WHERE officer_id = '$user_id' AND status = 'assigned'")->fetch_assoc()['count'] ?? 0;
$stat_processing = $database_connection->query("SELECT COUNT(*) as count FROM reports WHERE officer_id = '$user_id' AND status = 'processing'")->fetch_assoc()['count'] ?? 0;
$stat_completed = $database_connection->query("SELECT COUNT(*) as count FROM reports WHERE officer_id = '$user_id' AND status = 'completed'")->fetch_assoc()['count'] ?? 0;

$sql = "SELECT * FROM reports WHERE officer_id = '$user_id' ORDER BY id DESC";
$result = $database_connection->query($sql);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم موظف الطوارئ - بوابة الاستجابة السريعة</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Cairo', sans-serif; background-color: #f4f6f9; }
        .navbar-custom { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
        .card-stat { border: none; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); transition: transform 0.3s ease; }
        .card-stat:hover { transform: translateY(-5px); }
        .report-card { border: none; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .badge-assigned { background-color: #17a2b8; color: #fff; }
        .badge-processing { background-color: #007bff; color: #fff; }
        .badge-completed { background-color: #28a745; color: #fff; }
        .action-btns { display: flex; flex-wrap: wrap; gap: 6px; }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="officer_dashboard.php">
                <i class="fa-solid fa-kit-medical me-2"></i> نظام إدارة الطوارئ الميداني
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="officer_dashboard.php"><i class="fa-solid fa-gauge-high me-1"></i> لوحة التحكم</a>
                    </li>
                </ul>
                <div class="d-flex align-items-center text-white">
                    <span class="me-3"><i class="fa-solid fa-user-shield me-1"></i> الموظف: <strong><?php echo htmlspecialchars($user_name); ?></strong></span>
                    <a href="logout.php" class="btn btn-outline-light btn-sm"><i class="fa-solid fa-right-from-bracket"></i> خروج</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mb-5">

        <div class="row align-items-center mb-4">
            <div class="col-md-10">
                <h2 class="fw-bold text-dark">مرحباً بك، كابتن <?php echo htmlspecialchars($user_name); ?></h2>
                <p class="text-secondary">استعرض البلاغات المسندة إليك، حدّث مجريات العمل الميداني، وقم بإعداد تقارير الإغلاق فور المعالجة.</p>
            </div>
        </div>

        <?php if (!empty($msg)): ?>
            <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i> <?php echo htmlspecialchars($msg); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-3 mb-4 text-center">
            <div class="col-md-3">
                <div class="card card-stat bg-white p-3 border-start border-info border-4">
                    <div class="text-muted small fw-bold text-uppercase">البلاغات المسندة حديثاً</div>
                    <div class="fs-2 fw-bold text-info my-2"><?php echo $stat_new; ?></div>
                    <i class="fa-solid fa-bell text-info fa-xl"></i>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stat bg-white p-3 border-start border-primary border-4">
                    <div class="text-muted small fw-bold text-uppercase">بلاغات قيد المعالجة حالياً</div>
                    <div class="fs-2 fw-bold text-primary my-2"><?php echo $stat_processing; ?></div>
                    <i class="fa-solid fa-person-digging text-primary fa-xl"></i>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stat bg-white p-3 border-start border-success border-4">
                    <div class="text-muted small fw-bold text-uppercase">بلاغات تم حلها واكتمالها</div>
                    <div class="fs-2 fw-bold text-success my-2"><?php echo $stat_completed; ?></div>
                    <i class="fa-solid fa-circle-check text-success fa-xl"></i>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stat bg-white p-3 border-start border-secondary border-4">
                    <div class="text-muted small fw-bold text-uppercase">إجمالي المهام المخصصة لك</div>
                    <div class="fs-2 fw-bold text-secondary my-2"><?php echo $stat_total; ?></div>
                    <i class="fa-solid fa-clipboard-list text-secondary fa-xl"></i>
                </div>
            </div>
        </div>

        <div class="card report-card p-4">
            <h5 class="fw-bold mb-4 text-dark border-bottom pb-2">
                <i class="fa-solid fa-bolt text-warning me-2"></i> قائمة بلاغات الطوارئ الجارية والمحولة إليك
            </h5>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>رقم البلاغ</th>
                            <th>عنوان البلاغ والتصنيف</th>
                            <th>الموقع / الحي</th>
                            <th>تاريخ التكليف</th>
                            <th>الحالة الحالية</th>
                            <th>إجراءات التحكم بالعمل</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && $result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                                <?php $rid = (int)$row['id']; ?>
                                <tr>
                                    <td class="fw-bold">#<?php echo $rid; ?></td>
                                    <td>
                                        <div><strong><?php echo htmlspecialchars($row['title']); ?></strong></div>
                                        <small class="badge bg-secondary mt-1"><?php echo htmlspecialchars($row['category'] ?? 'عام'); ?></small>
                                    </td>
                                    <td><i class="fa-solid fa-location-dot text-danger me-1"></i> <?php echo htmlspecialchars($row['location'] ?? 'محدد على الخريطة'); ?></td>
                                    <td><?php echo date('Y/m/d H:i', strtotime($row['created_at'])); ?></td>
                                    <td>
                                        <?php
                                        $status = $row['status'];
                                        if ($status == 'assigned') {
                                            echo '<span class="badge badge-assigned"><i class="fa-solid fa-user-plus me-1"></i> تم الإسناد (Assigned)</span>';
                                        } elseif ($status == 'processing') {
                                            echo '<span class="badge badge-processing"><i class="fa-solid fa-spinner fa-spin-slow me-1"></i> جاري العمل (Processing)</span>';
                                        } elseif ($status == 'completed') {
                                            echo '<span class="badge badge-completed"><i class="fa-solid fa-check-double me-1"></i> مكتمل (Completed)</span>';
                                        } else {
                                            echo '<span class="badge bg-dark">'.htmlspecialchars($status).'</span>';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <div class="action-btns">
                                            <!-- زر التحديث السريع -->
                                            <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#updateModal<?php echo $rid; ?>">
                                                <i class="fa-solid fa-sliders me-1"></i> تحديث السريع
                                            </button>

                                            <!-- زر عرض التفاصيل (نافذة سريعة + رابط صفحة المعالجة الكاملة) -->
                                            <button type="button" class="btn btn-sm btn-info text-white rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $rid; ?>">
                                                <i class="fa-solid fa-eye me-1"></i> عرض
                                            </button>
                                            <a href="process_report.php?id=<?php echo $rid; ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                                <i class="fa-solid fa-file-lines me-1"></i> صفحة البلاغ
                                            </a>

                                            <!-- زر تعديل -->
                                            <button type="button" class="btn btn-sm btn-warning text-dark rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $rid; ?>">
                                                <i class="fa-solid fa-pen-to-square me-1"></i> تعديل
                                            </button>

                                            <!-- زر حذف -->
                                            <button type="button" class="btn btn-sm btn-danger rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $rid; ?>">
                                                <i class="fa-solid fa-trash me-1"></i> حذف
                                            </button>
                                        </div>

                                        <!-- Modal التحديث السريع -->
                                        <div class="modal fade" id="updateModal<?php echo $rid; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <form method="POST" action="">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square me-2"></i> تحديث حالة البلاغ #<?php echo $rid; ?></h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body text-start">
                                                            <input type="hidden" name="report_id" value="<?php echo $rid; ?>">

                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">اختر الحالة الجديدة:</label>
                                                                <select name="status" class="form-select" required>
                                                                    <option value="processing" <?php if($row['status'] == 'processing') echo 'selected'; ?>>قيد المعالجة (Processing)</option>
                                                                    <option value="completed" <?php if($row['status'] == 'completed') echo 'selected'; ?>>مكتمل / تم الحل (Completed)</option>
                                                                </select>
                                                            </div>

                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">إضافة ملاحظة ميدانية (اختياري):</label>
                                                                <textarea name="notes" class="form-control" rows="3" placeholder="أدخل تفاصيل الإجراء المتخذ..."></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                                            <button type="submit" name="quick_update_status" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i> حفظ التحديث</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Modal عرض التفاصيل -->
                                        <div class="modal fade" id="viewModal<?php echo $rid; ?>" tabindex="-1">
                                            <div class="modal-dialog modal-lg">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title fw-bold"><i class="fa-solid fa-circle-info text-info me-2"></i> تفاصيل البلاغ #<?php echo $rid; ?></h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body text-start">
                                                        <p><strong>العنوان:</strong> <?php echo htmlspecialchars($row['title']); ?></p>
                                                        <p><strong>التصنيف:</strong> <?php echo htmlspecialchars($row['category'] ?? 'عام'); ?></p>
                                                        <p><strong>الموقع:</strong> <?php echo htmlspecialchars($row['location'] ?? 'غير محدد'); ?></p>
                                                        <p><strong>تاريخ التكليف:</strong> <?php echo date('Y/m/d H:i', strtotime($row['created_at'])); ?></p>
                                                        <hr>
                                                        <p class="fw-bold mb-1">الوصف والتفاصيل:</p>
                                                        <div class="p-3 bg-light rounded border">
                                                            <?php echo nl2br(htmlspecialchars($row['description'] ?? 'لا يوجد وصف إضافي مسجل لهذا البلاغ.')); ?>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <a href="process_report.php?id=<?php echo $rid; ?>" class="btn btn-outline-primary">فتح صفحة المعالجة الكاملة</a>
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Modal تعديل البلاغ -->
                                        <div class="modal fade" id="editModal<?php echo $rid; ?>" tabindex="-1">
                                            <div class="modal-dialog modal-lg">
                                                <div class="modal-content">
                                                    <form method="POST" action="">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square text-warning me-2"></i> تعديل البلاغ #<?php echo $rid; ?></h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body text-start">
                                                            <input type="hidden" name="report_id" value="<?php echo $rid; ?>">
                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">عنوان البلاغ</label>
                                                                <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($row['title']); ?>" required>
                                                            </div>
                                                            <div class="row g-3 mb-3">
                                                                <div class="col-md-6">
                                                                    <label class="form-label fw-bold">التصنيف</label>
                                                                    <select name="category" class="form-select">
                                                                        <?php
                                                                        $categories = ['عام', 'حريق', 'إسعافي', 'حادث سير', 'كهرباء', 'مياه'];
                                                                        $current_cat = $row['category'] ?? 'عام';
                                                                        foreach ($categories as $cat):
                                                                        ?>
                                                                            <option value="<?php echo htmlspecialchars($cat); ?>" <?php if ($current_cat === $cat) echo 'selected'; ?>>
                                                                                <?php echo htmlspecialchars($cat); ?>
                                                                            </option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <label class="form-label fw-bold">الحالة</label>
                                                                    <select name="status" class="form-select">
                                                                        <option value="assigned" <?php if($status=='assigned') echo 'selected'; ?>>مُسند (Assigned)</option>
                                                                        <option value="processing" <?php if($status=='processing') echo 'selected'; ?>>قيد المعالجة (Processing)</option>
                                                                        <option value="completed" <?php if($status=='completed') echo 'selected'; ?>>مكتمل (Completed)</option>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">الموقع</label>
                                                                <input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($row['location'] ?? ''); ?>">
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">الوصف</label>
                                                                <textarea name="description" rows="4" class="form-control"><?php echo htmlspecialchars($row['description'] ?? ''); ?></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                                            <button type="submit" name="edit_report" class="btn btn-warning text-dark fw-bold"><i class="fa-solid fa-floppy-disk me-1"></i> حفظ التعديلات</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Modal تأكيد الحذف -->
                                        <div class="modal fade" id="deleteModal<?php echo $rid; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <form method="POST" action="">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title fw-bold text-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i> تأكيد حذف البلاغ #<?php echo $rid; ?></h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body text-start">
                                                            <input type="hidden" name="report_id" value="<?php echo $rid; ?>">
                                                            <p class="mb-0">هل أنت متأكد من حذف البلاغ <strong>"<?php echo htmlspecialchars($row['title']); ?>"</strong>؟ لا يمكن التراجع عن هذا الإجراء.</p>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                                            <button type="submit" name="delete_report" class="btn btn-danger"><i class="fa-solid fa-trash me-1"></i> تأكيد الحذف</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>

                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="fa-regular fa-smile fa-3x mb-3 text-secondary"></i>
                                    <p class="mb-0 fw-bold">ممتاز! لا يوجد أي بلاغات طوارئ معلقة مسندة إليك حالياً.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>