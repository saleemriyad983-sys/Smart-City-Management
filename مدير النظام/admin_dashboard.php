<?php
session_start();
include 'config/db.php';

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true || $_SESSION['user_role'] !== 'admin') {
    header("location:login.php");
    exit();
}

$msg = "";
$msg_type = "";

// 1. إضافة تصنيف جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $cat_name = trim($_POST['category_name']);
    if (!empty($cat_name)) {
        $stmt = $coon->prepare("INSERT INTO categories (name) VALUES (?)");
        $stmt->bind_param("s", $cat_name);
        if ($stmt->execute()) {
            $msg = "تمت إضافة نوع البلاغ الجديد بنجاح!";
            $msg_type = "success";
        } else {
            $msg = "حدث خطأ أثناء إضافة النوع.";
            $msg_type = "danger";
        }
        $stmt->close();
    }
}

// 2. تعديل تصنيف موجود
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_category'])) {
    $cat_id = intval($_POST['category_id']);
    $cat_name = trim($_POST['category_name'] ?? '');
    if ($cat_id > 0 && $cat_name !== '') {
        $stmt = $coon->prepare("UPDATE categories SET name = ? WHERE id = ?");
        $stmt->bind_param("si", $cat_name, $cat_id);
        if ($stmt->execute()) {
            $msg = "تم تعديل اسم التصنيف رقم #{$cat_id} بنجاح!";
            $msg_type = "success";
        } else {
            $msg = "حدث خطأ أثناء تعديل التصنيف.";
            $msg_type = "danger";
        }
        $stmt->close();
    }
}

// 3. حذف تصنيف
if (isset($_GET['delete_cat'])) {
    $cat_id = intval($_GET['delete_cat']);
    $stmt = $coon->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->bind_param("i", $cat_id);
    if ($stmt->execute()) {
        $msg = "تم حذف تصنيف البلاغ بنجاح!";
        $msg_type = "warning";
    }
    $stmt->close();
}

// 4. إضافة مستخدم جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    if (!empty($fullname) && !empty($email) && !empty($_POST['password'])) {
        $stmt = $coon->prepare("INSERT INTO users (fullname, email, phone, password, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $fullname, $email, $phone, $password, $role);
        if ($stmt->execute()) {
            $msg = "تم إضافة حساب ({$role}) بنجاح!";
            $msg_type = "success";
        } else {
            $msg = "البريد الإلكتروني مُسجل مسبقاً أو حدث خطأ ببيانات الإدخال.";
            $msg_type = "danger";
        }
        $stmt->close();
    }
}

// 5. تعديل بيانات مستخدم موجود
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user'])) {
    $u_id = intval($_POST['user_id']);
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = trim($_POST['role'] ?? 'citizen');
    $new_password = $_POST['password'] ?? '';

    $allowed_roles = ['officer', 'supervisor', 'citizen', 'admin'];
    if (!in_array($role, $allowed_roles, true)) {
        $role = 'citizen';
    }

    if ($u_id > 0 && $fullname !== '' && $email !== '') {
        if (!empty(trim($new_password))) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $coon->prepare("UPDATE users SET fullname = ?, email = ?, phone = ?, role = ?, password = ? WHERE id = ?");
            $stmt->bind_param("sssssi", $fullname, $email, $phone, $role, $hashed_password, $u_id);
        } else {
            $stmt = $coon->prepare("UPDATE users SET fullname = ?, email = ?, phone = ?, role = ? WHERE id = ?");
            $stmt->bind_param("ssssi", $fullname, $email, $phone, $role, $u_id);
        }

        if ($stmt->execute()) {
            $msg = "تم تحديث بيانات المستخدم رقم #{$u_id} بنجاح!";
            $msg_type = "success";
        } else {
            $msg = "تعذر تحديث الحساب، قد يكون البريد الإلكتروني مستخدماً لحساب آخر.";
            $msg_type = "danger";
        }
        $stmt->close();
    } else {
        $msg = "يرجى إدخال الاسم والبريد الإلكتروني بشكل صحيح.";
        $msg_type = "warning";
    }
}

// 6. حذف مستخدم
if (isset($_GET['delete_user'])) {
    $u_id = intval($_GET['delete_user']);

    $stmt_reports = $coon->prepare("UPDATE reports SET officer_id = NULL WHERE officer_id = ?");
    $stmt_reports->bind_param("i", $u_id);
    $stmt_reports->execute();
    $stmt_reports->close();

    $stmt_comments = $coon->prepare("DELETE FROM report_comments WHERE user_id = ?");
    $stmt_comments->bind_param("i", $u_id);
    $stmt_comments->execute();
    $stmt_comments->close();

    $stmt = $coon->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $u_id);
    if ($stmt->execute()) {
        $msg = "تم حذف حساب المستخدم بنجاح!";
        $msg_type = "warning";
    } else {
        $msg = "عذراً، لم نتمكن من حذف هذا الحساب لوجود سجلاّت مرابطة به.";
        $msg_type = "danger";
    }
    $stmt->close();
}

// 7. تغيير صلاحية مستخدم
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_role'])) {
    $u_id = intval($_POST['user_id']);
    $new_role = $_POST['new_role'];
    $stmt = $coon->prepare("UPDATE users SET role = ? WHERE id = ?");
    $stmt->bind_param("si", $new_role, $u_id);
    if ($stmt->execute()) {
        $msg = "تم تحديث صلاحية المستخدم بنجاح!";
        $msg_type = "success";
    }
    $stmt->close();
}

$stat_total = $coon->query("SELECT COUNT(*) as count FROM reports")->fetch_assoc()['count'] ?? 0;
$stat_completed = $coon->query("SELECT COUNT(*) as count FROM reports WHERE status = 'completed'")->fetch_assoc()['count'] ?? 0;
$stat_users = $coon->query("SELECT COUNT(*) as count FROM users WHERE role = 'citizen'")->fetch_assoc()['count'] ?? 0;
$stat_officers = $coon->query("SELECT COUNT(*) as count FROM users WHERE role = 'officer'")->fetch_assoc()['count'] ?? 0;

$officers_perf = $coon->query("SELECT users.id, users.fullname, users.email, users.phone, COUNT(reports.id) as completed_count
                               FROM users
                               LEFT JOIN reports ON users.id = reports.officer_id AND reports.status = 'completed'
                               WHERE users.role = 'officer'
                               GROUP BY users.id");

$categories = $coon->query("SELECT * FROM categories ORDER BY id DESC");
$users_list = $coon->query("SELECT * FROM users ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مدير النظام (Administrator) - إدارة نظام الطوارئ</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Cairo', sans-serif; background-color: #f4f6f9; }
        .navbar-custom { background: linear-gradient(135deg, #0f2027 0%, #203a43 50%, #2c5364 100%); }
        .card-custom { border: none; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .nav-pills .nav-link.active { background-color: #2c5364; }
        .action-btns { display: flex; flex-wrap: wrap; gap: 5px; justify-content: center; }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#"><i class="fa-solid fa-user-gear me-2"></i> لوحة تحكم مدير النظام (Administrator)</a>
            <div class="d-flex align-items-center text-white">
                <span class="me-3"><i class="fa-solid fa-circle-user me-1"></i> مرحباً، المدير</span>
                <a href="logout.php" class="btn btn-danger btn-sm"><i class="fa-solid fa-right-from-bracket"></i> خروج</a>
            </div>
        </div>
    </nav>

    <div class="container mb-5">

        <?php if (!empty($msg)): ?>
            <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i> <?php echo htmlspecialchars($msg); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-3 mb-4 text-center">
            <div class="col-md-3">
                <div class="card card-custom p-3 border-start border-primary border-4 bg-white">
                    <div class="text-muted small fw-bold">إجمالي البلاغات</div>
                    <div class="fs-2 fw-bold text-primary my-1"><?php echo $stat_total; ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-custom p-3 border-start border-success border-4 bg-white">
                    <div class="text-muted small fw-bold">نسبة البلاغات المكتملة</div>
                    <div class="fs-2 fw-bold text-success my-1">
                        <?php echo ($stat_total > 0) ? round(($stat_completed / $stat_total) * 100) . '%' : '0%'; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-custom p-3 border-start border-info border-4 bg-white">
                    <div class="text-muted small fw-bold">عدد المواطنين المسجلين</div>
                    <div class="fs-2 fw-bold text-info my-1"><?php echo $stat_users; ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-custom p-3 border-start border-warning border-4 bg-white">
                    <div class="text-muted small fw-bold">موظفو الطوارئ</div>
                    <div class="fs-2 fw-bold text-warning my-1"><?php echo $stat_officers; ?></div>
                </div>
            </div>
        </div>

        <ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm" id="adminTabs" role="tablist">
            <li class="nav-item">
                <button class="nav-link active fw-bold" data-bs-toggle="pill" data-bs-target="#usersTab"><i class="fa-solid fa-users me-2"></i> إدارة المستخدمين والموظفين</button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-bold" data-bs-toggle="pill" data-bs-target="#categoriesTab"><i class="fa-solid fa-layer-group me-2"></i> إدارة أنواع البلاغات (Categories)</button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-bold" data-bs-toggle="pill" data-bs-target="#reportsTab"><i class="fa-solid fa-chart-line me-2"></i> التقارير وأداء الموظفين</button>
            </li>
        </ul>

        <div class="tab-content">

            <!-- تبويب المستخدمين -->
            <div class="tab-pane fade show active" id="usersTab">
                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="card card-custom p-4 bg-white">
                            <h5 class="fw-bold mb-3 border-bottom pb-2"><i class="fa-solid fa-user-plus text-primary me-2"></i> إضافة مستخدم / موظف</h5>
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label class="form-label small fw-bold">الاسم كامل:</label>
                                    <input type="text" name="fullname" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold">البريد الإلكتروني:</label>
                                    <input type="email" name="email" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold">رقم الهاتف:</label>
                                    <input type="text" name="phone" class="form-control">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold">كلمة المرور:</label>
                                    <input type="password" name="password" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold">نوع الحساب (الصلاحية):</label>
                                    <select name="role" class="form-select" required>
                                        <option value="officer">موظف طوارئ (Emergency Officer)</option>
                                        <option value="supervisor">مشرف عام (Supervisor)</option>
                                        <option value="citizen">مواطن (Citizen)</option>
                                        <option value="admin">مدير نظام (Admin)</option>
                                    </select>
                                </div>
                                <button type="submit" name="add_user" class="btn btn-primary w-100 fw-bold">حفظ الحساب</button>
                            </form>
                        </div>
                    </div>

                    <div class="col-md-8">
                        <div class="card card-custom p-4 bg-white">
                            <h5 class="fw-bold mb-3 border-bottom pb-2"><i class="fa-solid fa-users-gear text-secondary me-2"></i> قائمة كافة مستخدمي النظام</h5>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>الاسم</th>
                                            <th>البريد الإلكتروني</th>
                                            <th>الدور الحالي</th>
                                            <th>الإجراءات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($users_list && $users_list->num_rows > 0): ?>
                                            <?php while($u = $users_list->fetch_assoc()): ?>
                                                <?php $uid = (int)$u['id']; ?>
                                                <tr>
                                                    <td><?php echo $uid; ?></td>
                                                    <td><strong><?php echo htmlspecialchars($u['fullname']); ?></strong></td>
                                                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php echo ($u['role'] == 'admin') ? 'danger' : (($u['role'] == 'officer') ? 'warning text-dark' : 'info'); ?>">
                                                            <?php echo htmlspecialchars($u['role']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="action-btns">
                                                            <button type="button" class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#viewUserModal<?php echo $uid; ?>">
                                                                <i class="fa-solid fa-eye me-1"></i> عرض
                                                            </button>
                                                            <button type="button" class="btn btn-sm btn-warning text-dark" data-bs-toggle="modal" data-bs-target="#editUserModal<?php echo $uid; ?>">
                                                                <i class="fa-solid fa-pen-to-square me-1"></i> تعديل
                                                            </button>
                                                            <a href="admin_dashboard.php?delete_user=<?php echo $uid; ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل أنت متأكد من حذف هذا الحساب؟')">
                                                                <i class="fa-solid fa-trash me-1"></i> حذف
                                                            </a>
                                                        </div>

                                                        <!-- Modal عرض تفاصيل المستخدم -->
                                                        <div class="modal fade" id="viewUserModal<?php echo $uid; ?>" tabindex="-1">
                                                            <div class="modal-dialog">
                                                                <div class="modal-content">
                                                                    <div class="modal-header">
                                                                        <h5 class="modal-title fw-bold"><i class="fa-solid fa-id-card text-info me-2"></i> بيانات الحساب #<?php echo $uid; ?></h5>
                                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                                    </div>
                                                                    <div class="modal-body text-start">
                                                                        <p><strong>الاسم الكامل:</strong> <?php echo htmlspecialchars($u['fullname']); ?></p>
                                                                        <p><strong>البريد الإلكتروني:</strong> <?php echo htmlspecialchars($u['email']); ?></p>
                                                                        <p><strong>رقم الهاتف:</strong> <?php echo htmlspecialchars($u['phone'] ?? 'غير مسجل'); ?></p>
                                                                        <p class="mb-0"><strong>الدور / الصلاحية:</strong> <?php echo htmlspecialchars($u['role']); ?></p>
                                                                    </div>
                                                                    <div class="modal-footer">
                                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- Modal تعديل المستخدم -->
                                                        <div class="modal fade" id="editUserModal<?php echo $uid; ?>" tabindex="-1">
                                                            <div class="modal-dialog">
                                                                <div class="modal-content">
                                                                    <form method="POST" action="">
                                                                        <div class="modal-header">
                                                                            <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-pen text-warning me-2"></i> تعديل الحساب #<?php echo $uid; ?></h5>
                                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                                        </div>
                                                                        <div class="modal-body text-start">
                                                                            <input type="hidden" name="user_id" value="<?php echo $uid; ?>">
                                                                            <div class="mb-3">
                                                                                <label class="form-label small fw-bold">الاسم الكامل:</label>
                                                                                <input type="text" name="fullname" class="form-control" value="<?php echo htmlspecialchars($u['fullname']); ?>" required>
                                                                            </div>
                                                                            <div class="mb-3">
                                                                                <label class="form-label small fw-bold">البريد الإلكتروني:</label>
                                                                                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($u['email']); ?>" required>
                                                                            </div>
                                                                            <div class="mb-3">
                                                                                <label class="form-label small fw-bold">رقم الهاتف:</label>
                                                                                <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($u['phone'] ?? ''); ?>">
                                                                            </div>
                                                                            <div class="mb-3">
                                                                                <label class="form-label small fw-bold">الدور / الصلاحية:</label>
                                                                                <select name="role" class="form-select" required>
                                                                                    <option value="officer" <?php if($u['role']=='officer') echo 'selected'; ?>>موظف طوارئ (Emergency Officer)</option>
                                                                                    <option value="supervisor" <?php if($u['role']=='supervisor') echo 'selected'; ?>>مشرف عام (Supervisor)</option>
                                                                                    <option value="citizen" <?php if($u['role']=='citizen') echo 'selected'; ?>>مواطن (Citizen)</option>
                                                                                    <option value="admin" <?php if($u['role']=='admin') echo 'selected'; ?>>مدير نظام (Admin)</option>
                                                                                </select>
                                                                            </div>
                                                                            <div class="mb-0">
                                                                                <label class="form-label small fw-bold">كلمة مرور جديدة (اتركها فارغة للإبقاء على الحالية):</label>
                                                                                <input type="password" name="password" class="form-control" placeholder="••••••••">
                                                                            </div>
                                                                        </div>
                                                                        <div class="modal-footer">
                                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                                                            <button type="submit" name="edit_user" class="btn btn-warning text-dark fw-bold"><i class="fa-solid fa-floppy-disk me-1"></i> حفظ التعديلات</button>
                                                                        </div>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- تبويب التصنيفات -->
            <div class="tab-pane fade" id="categoriesTab">
                <div class="row g-4">
                    <div class="col-md-5">
                        <div class="card card-custom p-4 bg-white">
                            <h5 class="fw-bold mb-3 border-bottom pb-2"><i class="fa-solid fa-square-plus text-success me-2"></i> إضافة نوع بلاغ جديد</h5>
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label class="form-label small fw-bold">اسم النوع / التصنيف (مثال: Fire, Medical, Electricity):</label>
                                    <input type="text" name="category_name" class="form-control" placeholder="أدخل اسم التصنيف..." required>
                                </div>
                                <button type="submit" name="add_category" class="btn btn-success w-100 fw-bold">إضافة التصنيف</button>
                            </form>
                        </div>
                    </div>

                    <div class="col-md-7">
                        <div class="card card-custom p-4 bg-white">
                            <h5 class="fw-bold mb-3 border-bottom pb-2"><i class="fa-solid fa-list text-dark me-2"></i> التصنيفات المعتمدة حالياً</h5>
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>رقم</th>
                                        <th>اسم التصنيف</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($categories && $categories->num_rows > 0): ?>
                                        <?php while($cat = $categories->fetch_assoc()): ?>
                                            <?php $cid = (int)$cat['id']; ?>
                                            <tr>
                                                <td>#<?php echo $cid; ?></td>
                                                <td><strong><?php echo htmlspecialchars($cat['name']); ?></strong></td>
                                                <td>
                                                    <div class="action-btns">
                                                        <button type="button" class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#viewCatModal<?php echo $cid; ?>">
                                                            <i class="fa-solid fa-eye me-1"></i> عرض
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-warning text-dark" data-bs-toggle="modal" data-bs-target="#editCatModal<?php echo $cid; ?>">
                                                            <i class="fa-solid fa-pen-to-square me-1"></i> تعديل
                                                        </button>
                                                        <a href="admin_dashboard.php?delete_cat=<?php echo $cid; ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل أنت متأكد من حذف هذا التصنيف؟')">
                                                            <i class="fa-solid fa-trash me-1"></i> حذف
                                                        </a>
                                                    </div>

                                                    <!-- Modal عرض التصنيف -->
                                                    <div class="modal fade" id="viewCatModal<?php echo $cid; ?>" tabindex="-1">
                                                        <div class="modal-dialog">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-layer-group text-info me-2"></i> تفاصيل التصنيف #<?php echo $cid; ?></h5>
                                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                                </div>
                                                                <div class="modal-body text-start">
                                                                    <p class="mb-1"><strong>رقم التصنيف:</strong> #<?php echo $cid; ?></p>
                                                                    <p class="mb-0"><strong>اسم التصنيف:</strong> <?php echo htmlspecialchars($cat['name']); ?></p>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Modal تعديل التصنيف -->
                                                    <div class="modal fade" id="editCatModal<?php echo $cid; ?>" tabindex="-1">
                                                        <div class="modal-dialog">
                                                            <div class="modal-content">
                                                                <form method="POST" action="">
                                                                    <div class="modal-header">
                                                                        <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square text-warning me-2"></i> تعديل التصنيف #<?php echo $cid; ?></h5>
                                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                                    </div>
                                                                    <div class="modal-body text-start">
                                                                        <input type="hidden" name="category_id" value="<?php echo $cid; ?>">
                                                                        <label class="form-label small fw-bold">اسم التصنيف:</label>
                                                                        <input type="text" name="category_name" class="form-control" value="<?php echo htmlspecialchars($cat['name']); ?>" required>
                                                                    </div>
                                                                    <div class="modal-footer">
                                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                                                        <button type="submit" name="edit_category" class="btn btn-warning text-dark fw-bold"><i class="fa-solid fa-floppy-disk me-1"></i> حفظ التعديلات</button>
                                                                    </div>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="3" class="text-center text-muted">لا توجد تصنيفات مضافة حالياً.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- تبويب التقارير وأداء الموظفين -->
            <div class="tab-pane fade" id="reportsTab">
                <div class="card card-custom p-4 bg-white">
                    <h5 class="fw-bold mb-3 border-bottom pb-2"><i class="fa-solid fa-chart-column text-primary me-2"></i> تقارير أداء موظفي الطوارئ</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle text-center">
                            <thead class="table-light">
                                <tr>
                                    <th>اسم الموظف</th>
                                    <th>عدد البلاغات المكتملة والمحلولة</th>
                                    <th>تقييم الأداء التقريبي</th>
                                    <th>إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($officers_perf && $officers_perf->num_rows > 0): ?>
                                    <?php while($p = $officers_perf->fetch_assoc()): ?>
                                        <?php $pid = (int)$p['id']; ?>
                                        <tr>
                                            <td class="fw-bold"><?php echo htmlspecialchars($p['fullname']); ?></td>
                                            <td><span class="badge bg-success fs-6"><?php echo (int)$p['completed_count']; ?> بلاغ مكتمل</span></td>
                                            <td>
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo min(100, (int)$p['completed_count'] * 10); ?>%;">
                                                        <?php echo min(100, (int)$p['completed_count'] * 10); ?>%
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#perfModal<?php echo $pid; ?>">
                                                    <i class="fa-solid fa-eye me-1"></i> عرض التفاصيل
                                                </button>

                                                <div class="modal fade" id="perfModal<?php echo $pid; ?>" tabindex="-1">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title fw-bold"><i class="fa-solid fa-chart-line text-info me-2"></i> تقرير أداء: <?php echo htmlspecialchars($p['fullname']); ?></h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body text-start">
                                                                <p><strong>الموظف:</strong> <?php echo htmlspecialchars($p['fullname']); ?></p>
                                                                <p><strong>البريد الإلكتروني:</strong> <?php echo htmlspecialchars($p['email'] ?? 'غير متوفر'); ?></p>
                                                                <p><strong>رقم الهاتف:</strong> <?php echo htmlspecialchars($p['phone'] ?? 'غير متوفر'); ?></p>
                                                                <p><strong>البلاغات المكتملة:</strong> <?php echo (int)$p['completed_count']; ?></p>
                                                                <p class="mb-0"><strong>نسبة التقييم التقريبية:</strong> <?php echo min(100, (int)$p['completed_count'] * 10); ?>%</p>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="text-muted py-3">لا توجد بيانات متاحة لأداء الموظفين حالياً.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>