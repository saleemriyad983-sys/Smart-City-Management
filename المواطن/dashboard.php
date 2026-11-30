<?php
session_start();

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true || $_SESSION['user_role'] !== 'citizen') {
    header("location:login.php");
    exit();
}

include 'config/db.php'; 

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];


$stat_total = $coon->query("SELECT COUNT(*) as count FROM reports WHERE citizen_id = '$user_id'")->fetch_assoc()['count'];
$stat_processing = $coon->query("SELECT COUNT(*) as count FROM reports WHERE citizen_id = '$user_id' AND status IN ('pending', 'assigned', 'processing')")->fetch_assoc()['count'];
$stat_completed = $coon->query("SELECT COUNT(*) as count FROM reports WHERE citizen_id = '$user_id' AND status = 'completed'")->fetch_assoc()['count'];


$sql = "SELECT * FROM reports WHERE citizen_id = '$user_id' ORDER BY id DESC";
$result = $coon->query($sql);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم المواطن - بوابة الطوارئ</title>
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
        .badge-rejected { background-color: #dc3545; color: #fff; }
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
                        <a class="nav-link active" href="dashboard.php"><i class="fa-solid fa-house-user me-1"></i> الرئيسية</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="add_report.php"><i class="fa-solid fa-paper-plane me-1"></i> تقديم بلاغ جديد</a>
                    </li>
                </ul>
                <div class="d-flex align-items-center text-white">
                    <span class="me-3"><i class="fa-regular fa-circle-user fa-lg me-1"></i> مرحباً، <strong><?php echo htmlspecialchars($user_name); ?></strong></span>
                    <a href="logout.php" class="btn btn-outline-light btn-sm"><i class="fa-solid fa-right-from-bracket"></i> خروج</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mb-5">
        
        <div class="row align-items-center mb-4">
            <div class="col-md-8">
                <h2 class="fw-bold text-dark">أهلاً بك في بوابة الخدمات الذكية</h2>
                <p class="text-secondary">تابع حالة بلاغاتك الطارئة وأرسل تحديثات مباشرة لفرق الصيانة في البلدية.</p>
            </div>
            <div class="col-md-4 text-md-end">
                <a href="add_report.php" class="btn btn-primary px-4 py-2.5 rounded-pill shadow-sm" style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); border: none;">
                    <i class="fa-solid fa-plus-circle me-1"></i> تقديم بلاغ طوارئ جديد
                </a>
            </div>
        </div>

        <div class="row g-3 mb-4 text-center">
            <div class="col-md-4">
                <div class="card card-stat bg-white p-3 border-start border-primary border-4">
                    <div class="text-muted small fw-bold text-uppercase">إجمالي البلاغات المرسلة</div>
                    <div class="fs-2 fw-bold text-primary my-2"><?php echo $stat_total; ?></div>
                    <i class="fa-solid fa-folder-open text-primary-50 fa-2x"></i>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-stat bg-white p-3 border-start border-warning border-4">
                    <div class="text-muted small fw-bold text-uppercase">بلاغات قيد المعالجة والمتابعة</div>
                    <div class="fs-2 fw-bold text-warning my-2"><?php echo $stat_processing; ?></div>
                    <i class="fa-solid fa-spinner text-warning-50 fa-2x fa-spin-slow"></i>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-stat bg-white p-3 border-start border-success border-4">
                    <div class="text-muted small fw-bold text-uppercase">البلاغات المكتملة والمحلولة</div>
                    <div class="fs-2 fw-bold text-success my-2"><?php echo $stat_completed; ?></div>
                    <i class="fa-solid fa-circle-check text-success-50 fa-2x"></i>
                </div>
            </div>
        </div>

        <div class="card report-card p-4">
            <h5 class="fw-bold mb-4 text-dark border-bottom pb-2"><i class="fa-solid fa-clock-rotate-left text-primary me-2"></i> أرشيف بلاغاتك وحالة المعالجة</h5>
            
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>رقم البلاغ</th>
                            <th>عنوان البلاغ</th>
                            <th>التصنيف</th>
                            <th>تاريخ الإرسال</th>
                            <th>حالة المعالجة</th>
                            <th>الإجراءات ومتابعة التفاصيل</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && $result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td class="fw-bold">#<?php echo $row['id']; ?></td>
                                    <td><?php echo htmlspecialchars($row['title']); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($row['category']); ?></span></td>
                                    <td><?php echo date('Y/m/d', strtotime($row['created_at'])); ?></td>
                                    <td>
                                        <?php 
                                        $status = $row['status'];
                                        if ($status == 'pending') {
                                            echo '<span class="badge badge-pending">قيد الانتظار (Pending)</span>';
                                        } elseif ($status == 'assigned') {
                                            echo '<span class="badge badge-assigned">تم التكليف (Assigned)</span>';
                                        } elseif ($status == 'processing') {
                                            echo '<span class="badge badge-processing">قيد المعالجة (Processing)</span>';
                                        } elseif ($status == 'completed') {
                                            echo '<span class="badge badge-completed">تم الحل (Completed)</span>';
                                        } else {
                                            echo '<span class="badge badge-rejected">مرفوض (Rejected)</span>';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <a href="view_report.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                            <i class="fa-solid fa-eye me-1"></i> التفاصيل والتحديثات
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="fa-regular fa-folder-open fa-3x mb-3 text-secondary"></i>
                                    <p class="mb-0">لا يوجد لديك أي بلاغات مرسلة حالياً. هل تود إرسال أول بلاغ؟</p>
                                    <a href="add_report.php" class="btn btn-sm btn-primary mt-3">اضغط هنا لإرسال بلاغ</a>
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