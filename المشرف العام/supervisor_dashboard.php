<?php
session_start();

include 'config/db.php';

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true || $_SESSION['user_role'] !== 'supervisor') {
    header("Location: login.php");
    exit();
}

$database_connection = $coon;

$user_id = $_SESSION['user_id'] ?? 0;
$user_name = $_SESSION['user_name'] ?? 'المشرف العام';

$msg = "";
$msg_type = "";

// 1. إسناد وتوجيه البلاغ لموظف
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_officer'])) {
    $report_id = intval($_POST['report_id']);
    $officer_id = intval($_POST['officer_id']);

    if ($report_id > 0 && $officer_id > 0) {
        $stmt = $database_connection->prepare("UPDATE reports SET officer_id = ?, status = 'assigned' WHERE id = ?");
        $stmt->bind_param("ii", $officer_id, $report_id);

        if ($stmt->execute()) {
            $msg = "تم إسناد وتوجيه البلاغ رقم #{$report_id} للموظف بنجاح.";
            $msg_type = "success";
        } else {
            $msg = "حدث خطأ أثناء توزيع البلاغ.";
            $msg_type = "danger";
        }
        $stmt->close();
    }
}

// 2. تعديل بيانات البلاغ
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_report'])) {
    $report_id = intval($_POST['report_id']);
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'عام');
    $location = trim($_POST['location'] ?? '');
    $status = trim($_POST['status'] ?? 'pending');
    $description = trim($_POST['description'] ?? '');

    $allowed_statuses = ['pending', 'assigned', 'processing', 'completed'];
    if (!in_array($status, $allowed_statuses, true)) {
        $status = 'pending';
    }

    if ($report_id > 0 && $title !== '') {
        $stmt = $database_connection->prepare(
            "UPDATE reports SET title = ?, category = ?, location = ?, status = ?, description = ? WHERE id = ?"
        );
        $stmt->bind_param("sssssi", $title, $category, $location, $status, $description, $report_id);

        if ($stmt->execute()) {
            $msg = "تم تحديث بيانات البلاغ رقم #{$report_id} بنجاح.";
            $msg_type = "success";
        } else {
            $msg = "حدث خطأ أثناء تعديل البلاغ.";
            $msg_type = "danger";
        }
        $stmt->close();
    } else {
        $msg = "يرجى إدخال عنوان صحيح للبلاغ قبل الحفظ.";
        $msg_type = "warning";
    }
}

// 3. حذف البلاغ
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_report'])) {
    $report_id = intval($_POST['report_id']);

    if ($report_id > 0) {
        $stmt = $database_connection->prepare("DELETE FROM reports WHERE id = ?");
        $stmt->bind_param("i", $report_id);

        if ($stmt->execute()) {
            $msg = "تم حذف البلاغ رقم #{$report_id} نهائياً.";
            $msg_type = "success";
        } else {
            $msg = "تعذر حذف البلاغ لوجود خطأ في قاعدة البيانات.";
            $msg_type = "danger";
        }
        $stmt->close();
    }
}

// الإحصائيات
$stat_total      = $database_connection->query("SELECT COUNT(*) as count FROM reports")->fetch_assoc()['count'] ?? 0;
$stat_pending    = $database_connection->query("SELECT COUNT(*) as count FROM reports WHERE status = 'pending'")->fetch_assoc()['count'] ?? 0;
$stat_processing = $database_connection->query("SELECT COUNT(*) as count FROM reports WHERE status IN ('assigned', 'processing')")->fetch_assoc()['count'] ?? 0;
$stat_completed  = $database_connection->query("SELECT COUNT(*) as count FROM reports WHERE status = 'completed'")->fetch_assoc()['count'] ?? 0;

// الفلاتر والبحث
$where_clauses = ["1=1"];

if (!empty($_GET['search'])) {
    $search = $database_connection->real_escape_string($_GET['search']);
    $where_clauses[] = "(reports.title LIKE '%$search%' OR reports.id LIKE '%$search%' OR reports.location LIKE '%$search%')";
}

if (!empty($_GET['status_filter'])) {
    $status_filter = $database_connection->real_escape_string($_GET['status_filter']);
    $where_clauses[] = "reports.status = '$status_filter'";
}

if (!empty($_GET['category_filter'])) {
    $category_filter = $database_connection->real_escape_string($_GET['category_filter']);
    $where_clauses[] = "reports.category = '$category_filter'";
}

$where_sql = implode(" AND ", $where_clauses);

$sql_reports = "SELECT reports.*,
                       users.fullname AS officer_name
                FROM reports
                LEFT JOIN users ON reports.officer_id = users.id
                WHERE $where_sql
                ORDER BY reports.id DESC";

$reports_result = $database_connection->query($sql_reports);

$officers_result = $database_connection->query("SELECT id, fullname FROM users WHERE role = 'officer'");
$officers_list = [];
if ($officers_result && $officers_result->num_rows > 0) {
    while ($off = $officers_result->fetch_assoc()) {
        $officers_list[] = $off;
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم المشرف العام - إدارة المتابعة والعمليات</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background-color: #f4f6f9;
        }
        .navbar-supervisor {
            background: linear-gradient(135deg, #0f2027 0%, #203a43 50%, #2c5364 100%);
        }
        .card-stat {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s ease;
        }
        .card-stat:hover {
            transform: translateY(-5px);
        }
        .report-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        .badge-pending { background-color: #ffc107; color: #000; }
        .badge-assigned { background-color: #17a2b8; color: #fff; }
        .badge-processing { background-color: #007bff; color: #fff; }
        .badge-completed { background-color: #28a745; color: #fff; }
        .action-btns {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark navbar-supervisor shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="supervisor_dashboard.php">
                <i class="fa-solid fa-user-gear me-2"></i> لوحة الإشراف والمتابعة المركزية
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="supervisor_dashboard.php"><i class="fa-solid fa-chart-pie me-1"></i> لوحة التحكم</a>
                    </li>
                </ul>
                <div class="d-flex align-items-center text-white">
                    <span class="me-3"><i class="fa-solid fa-user-shield me-1"></i> المشرف: <strong><?php echo htmlspecialchars($user_name); ?></strong></span>
                    <a href="logout.php" class="btn btn-outline-light btn-sm"><i class="fa-solid fa-right-from-bracket"></i> خروج</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mb-5">

        <div class="row align-items-center mb-4">
            <div class="col-md-10">
                <h2 class="fw-bold text-dark">مرحباً بك، أستاذ <?php echo htmlspecialchars($user_name); ?></h2>
                <p class="text-secondary">متابعة كافة البلاغات الواردة من المواطنين، وتوزيعها المباشر على كادر موظفي الطوارئ.</p>
            </div>
        </div>

        <?php if (!empty($msg)): ?>
            <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i> <?php echo htmlspecialchars($msg); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- الإحصائيات -->
        <div class="row g-3 mb-4 text-center">
            <div class="col-md-3">
                <div class="card card-stat bg-white p-3 border-start border-warning border-4">
                    <div class="text-muted small fw-bold text-uppercase">بلاغات تنتظر التوزيع</div>
                    <div class="fs-2 fw-bold text-warning my-2"><?php echo $stat_pending; ?></div>
                    <i class="fa-solid fa-hourglass-half text-warning fa-xl"></i>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stat bg-white p-3 border-start border-primary border-4">
                    <div class="text-muted small fw-bold text-uppercase">قيد المعالجة الميدانية</div>
                    <div class="fs-2 fw-bold text-primary my-2"><?php echo $stat_processing; ?></div>
                    <i class="fa-solid fa-spinner text-primary fa-xl"></i>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stat bg-white p-3 border-start border-success border-4">
                    <div class="text-muted small fw-bold text-uppercase">بلاغات تم إغلاقها</div>
                    <div class="fs-2 fw-bold text-success my-2"><?php echo $stat_completed; ?></div>
                    <i class="fa-solid fa-circle-check text-success fa-xl"></i>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stat bg-white p-3 border-start border-dark border-4">
                    <div class="text-muted small fw-bold text-uppercase">إجمالي البلاغات المسجلة</div>
                    <div class="fs-2 fw-bold text-dark my-2"><?php echo $stat_total; ?></div>
                    <i class="fa-solid fa-folder-open text-dark fa-xl"></i>
                </div>
            </div>
        </div>

        <!-- أشرطة البحث والفلترة -->
        <div class="card report-card p-3 mb-4">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="بحث بعنوان البلاغ، الكود، أو العنوان..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                </div>
                <div class="col-md-3">
                    <select name="status_filter" class="form-select">
                        <option value="">-- كافة الحالات --</option>
                        <option value="pending" <?php if(($_GET['status_filter']??'')=='pending') echo 'selected'; ?>>معلق (Pending)</option>
                        <option value="assigned" <?php if(($_GET['status_filter']??'')=='assigned') echo 'selected'; ?>>مُسند (Assigned)</option>
                        <option value="processing" <?php if(($_GET['status_filter']??'')=='processing') echo 'selected'; ?>>قيد المعالجة (Processing)</option>
                        <option value="completed" <?php if(($_GET['status_filter']??'')=='completed') echo 'selected'; ?>>مكتمل (Completed)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="category_filter" class="form-select">
                        <option value="">-- التصنيف --</option>
                        <option value="حريق" <?php if(($_GET['category_filter']??'')=='حريق') echo 'selected'; ?>>حريق</option>
                        <option value="إسعافي" <?php if(($_GET['category_filter']??'')=='إسعافي') echo 'selected'; ?>>إسعافي</option>
                        <option value="حادث سير" <?php if(($_GET['category_filter']??'')=='حادث سير') echo 'selected'; ?>>حادث سير</option>
                        <option value="كهرباء" <?php if(($_GET['category_filter']??'')=='كهرباء') echo 'selected'; ?>>كهرباء</option>
                        <option value="مياه" <?php if(($_GET['category_filter']??'')=='مياه') echo 'selected'; ?>>مياه</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-filter me-1"></i> فلترة</button>
                    <a href="supervisor_dashboard.php" class="btn btn-outline-secondary"><i class="fa-solid fa-rotate-right"></i></a>
                </div>
            </form>
        </div>

        <!-- جدول البلاغات والتوزيع والإجراءات -->
        <div class="card report-card p-4">
            <h5 class="fw-bold mb-4 text-dark border-bottom pb-2">
                <i class="fa-solid fa-list-check text-primary me-2"></i> قائمة بلاغات النظام وتعيين موظفي الطوارئ
            </h5>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>رقم البلاغ</th>
                            <th>العنوان والتصنيف</th>
                            <th>الموقع</th>
                            <th>الموظف المباشر</th>
                            <th>التاريخ</th>
                            <th>الحالة</th>
                            <th>إسناد وتوزيع</th>
                            <th>إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($reports_result && $reports_result->num_rows > 0): ?>
                            <?php while($row = $reports_result->fetch_assoc()): ?>
                                <?php $rid = (int)$row['id']; ?>
                                <tr>
                                    <td class="fw-bold">#<?php echo $rid; ?></td>
                                    <td>
                                        <div><strong><?php echo htmlspecialchars($row['title']); ?></strong></div>
                                        <small class="badge bg-secondary mt-1"><?php echo htmlspecialchars($row['category'] ?? 'عام'); ?></small>
                                    </td>
                                    <td><i class="fa-solid fa-location-dot text-danger me-1"></i> <?php echo htmlspecialchars($row['location'] ?? 'غير محدد'); ?></td>
                                    <td>
                                        <?php if (!empty($row['officer_name'])): ?>
                                            <span class="badge bg-light text-dark border"><i class="fa-solid fa-user-shield me-1"></i> <?php echo htmlspecialchars($row['officer_name']); ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark"><i class="fa-solid fa-user-xmark me-1"></i> لم يعين</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('Y/m/d H:i', strtotime($row['created_at'])); ?></td>
                                    <td>
                                        <?php
                                        $status = $row['status'];
                                        if ($status == 'pending') {
                                            echo '<span class="badge badge-pending"><i class="fa-solid fa-clock me-1"></i> تنتظر التوزيع</span>';
                                        } elseif ($status == 'assigned') {
                                            echo '<span class="badge badge-assigned"><i class="fa-solid fa-user-plus me-1"></i> تم الإسناد</span>';
                                        } elseif ($status == 'processing') {
                                            echo '<span class="badge badge-processing"><i class="fa-solid fa-spinner fa-spin-slow me-1"></i> جاري المعالجة</span>';
                                        } elseif ($status == 'completed') {
                                            echo '<span class="badge badge-completed"><i class="fa-solid fa-circle-check me-1"></i> مكتمل</span>';
                                        } else {
                                            echo '<span class="badge bg-dark">'.htmlspecialchars($status).'</span>';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#assignModal<?php echo $rid; ?>">
                                            <i class="fa-solid fa-user-gear me-1"></i> تحويل / تعيين
                                        </button>
                                    </td>
                                    <td>
                                        <div class="action-btns">
                                            <!-- زر عرض التفاصيل -->
                                            <button type="button" class="btn btn-sm btn-info text-white" title="عرض التفاصيل" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $rid; ?>">
                                                <i class="fa-solid fa-eye me-1"></i> عرض
                                            </button>

                                            <!-- زر تعديل -->
                                            <button type="button" class="btn btn-sm btn-warning text-dark" title="تعديل البلاغ" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $rid; ?>">
                                                <i class="fa-solid fa-pen-to-square me-1"></i> تعديل
                                            </button>

                                            <!-- زر حذف -->
                                            <button type="button" class="btn btn-sm btn-danger" title="حذف البلاغ" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $rid; ?>">
                                                <i class="fa-solid fa-trash me-1"></i> حذف
                                            </button>
                                        </div>

                                        <!-- Modal إسناد الموظف -->
                                        <div class="modal fade" id="assignModal<?php echo $rid; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <form method="POST" action="">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-gear me-2"></i> توجيه البلاغ #<?php echo $rid; ?></h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body text-start">
                                                            <input type="hidden" name="report_id" value="<?php echo $rid; ?>">
                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">اختر موظف الطوارئ المسؤول:</label>
                                                                <select name="officer_id" class="form-select" required>
                                                                    <option value="">-- اختر موظف من القائمة --</option>
                                                                    <?php foreach($officers_list as $officer): ?>
                                                                        <option value="<?php echo $officer['id']; ?>" <?php if($row['officer_id'] == $officer['id']) echo 'selected'; ?>>
                                                                            <?php echo htmlspecialchars($officer['fullname']); ?>
                                                                        </option>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                                            <button type="submit" name="assign_officer" class="btn btn-primary"><i class="fa-solid fa-paper-plane me-1"></i> إسناد البلاغ</button>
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
                                                        <p><strong>الموظف المسؤول:</strong> <?php echo htmlspecialchars($row['officer_name'] ?? 'لم يعين'); ?></p>
                                                        <p><strong>تاريخ الإنشاء:</strong> <?php echo date('Y/m/d H:i', strtotime($row['created_at'])); ?></p>
                                                        <hr>
                                                        <p class="fw-bold mb-1">الوصف والتفاصيل:</p>
                                                        <div class="p-3 bg-light rounded border">
                                                            <?php echo nl2br(htmlspecialchars($row['description'] ?? 'لا يوجد وصف إضافي مسجل لهذا البلاغ.')); ?>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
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
                                                                        <option value="pending" <?php if($status=='pending') echo 'selected'; ?>>معلق (Pending)</option>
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
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="fa-regular fa-folder-open fa-3x mb-3 text-secondary"></i>
                                    <p class="mb-0 fw-bold">لا توجد بلاغات مسجلة تطابق خيارات البحث الحالية.</p>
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