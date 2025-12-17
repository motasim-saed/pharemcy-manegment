<?php
// manageCat.php

// 1. يجب أن يكون session_start() هو أول سطر في أي ملف يستخدم الجلسات
session_start();

// 2. التحقق من تسجيل الدخول
if (!isset($_SESSION['userId'])) {
    header('location:login.php');
    exit(); // هام جداً: توقف عن تنفيذ الكود بعد إعادة التوجيه
}

// 3. ترتيب التضمين الصحيح للملفات الأساسية
// db.php أولاً لتهيئة الاتصال $con، ثم function.php
require 'assets/db.php';      // أولاً: اتصال قاعدة البيانات
require 'assets/function.php'; // ثانياً: ملف الدوال

// 4. جلب بيانات المستخدم من قاعدة البيانات وتخزينها في متغير $user
// هذا الكود ضروري جداً لتجنب أخطاء "Undefined variable $user"
$userId = $_SESSION['userId'];
$user = null; // تهيئة المتغير بقيمة null افتراضيا
$userQuery = $con->query("SELECT * FROM users WHERE id = '$userId'");
if ($userQuery && $userQuery->num_rows > 0) {
    $user = $userQuery->fetch_assoc(); // تخزين بيانات المستخدم في $user
} else {
    // إذا لم يتم العثور على المستخدم في قاعدة البيانات (حالة غير طبيعية)، قم بتسجيل الخروج
    header('location:logout.php');
    exit();
}

$notice = ""; // تهيئة متغير الملاحظة لرسائل التنبيه

// 5. معالجة إضافة تصنيف جديد بأمان (باستخدام Prepared Statements)
if (isset($_POST['safeIn'])) {
    $inName = $_POST['inName'];
    $filename = null; // تهيئة اسم الملف

    // معالجة تحميل الصورة
    if (isset($_FILES['inPic']) && $_FILES['inPic']['error'] == UPLOAD_ERR_OK) {
        $filename = basename($_FILES['inPic']['name']); // الحصول على اسم الملف فقط
        $targetDir = "photo/"; // المجلد الذي ستحفظ فيه الصور
        $targetFilePath = $targetDir . $filename;

        // التحقق من نوع الملف إذا أردت (اختياري)
        $imageFileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));
        $allowedTypes = array("jpg", "png", "jpeg", "gif");
        if (!in_array($imageFileType, $allowedTypes)) {
            $notice = "<div class='alert alert-danger'>عذراً، يسمح فقط بتحميل صور JPG, JPEG, PNG & GIF.</div>";
            $filename = null; // عدم استخدام اسم الملف إذا كان النوع غير مسموح به
        } else if (move_uploaded_file($_FILES["inPic"]["tmp_name"], $targetFilePath)) {
            // تم تحميل الملف بنجاح
        } else {
            $notice = "<div class='alert alert-danger'>حدث خطأ أثناء تحميل الملف.</div>";
            $filename = null; // عدم استخدام اسم الملف إذا فشل التحميل
        }
    } else if (isset($_FILES['inPic']) && $_FILES['inPic']['error'] != UPLOAD_ERR_NO_FILE) {
        // حدث خطأ في التحميل غير أنه لا يوجد ملف
        $notice = "<div class='alert alert-danger'>خطأ في تحميل الصورة: " . $_FILES['inPic']['error'] . "</div>";
    }

    // إذا لم يكن هناك خطأ في تحميل الصورة أو لم تكن هناك حاجة لصور
    if ($filename !== null || !isset($_FILES['inPic'])) { // يمكن أن يكون التصنيف بدون صورة إذا لم تكن مطلوبة
        // استخدام Prepared Statement لإدراج آمن
        $stmt = $con->prepare("INSERT INTO categories (name, pic) VALUES (?, ?)");
        if ($stmt) {
            $stmt->bind_param("ss", $inName, $filename); // 'ss' تعني: 2 strings

            if ($stmt->execute()) {
                $notice = "<div class='alert alert-success'>تم الإضافة بنجاح</div>";
                // لإعادة تحميل الصفحة وعرض التصنيف الجديد، يمكنك استخدام إعادة التوجيه
                header("location:manageCat.php?notice=added_successfully");
                exit();
            } else {
                $notice = "<div class='alert alert-danger'>خطأ في الإضافة: " . $stmt->error . "</div>";
                error_log("Error adding category: " . $stmt->error); // تسجيل الخطأ للمراجعة
            }
            $stmt->close();
        } else {
            $notice = "<div class='alert alert-danger'>خطأ في إعداد الاستعلام: " . $con->error . "</div>";
            error_log("Error preparing category insert statement: " . $con->error); // تسجيل الخطأ للمراجعة
        }
    } else if (empty($notice)) { // إذا لم يتم تعيين notice بسبب خطأ تحميل الملف
        $notice = "<div class='alert alert-danger'>الرجاء اختيار صورة للتصنيف.</div>";
    }
}

// معالجة رسالة 'notice' من إعادة التوجيه
if (isset($_GET['notice']) && $_GET['notice'] == 'added_successfully') {
    $notice = "<div class='alert alert-success'>تم الإضافة بنجاح</div>";
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title><?php echo siteTitle(); ?></title>
  <?php require "assets/autoloader.php" ?>
  <style type="text/css">
  <?php include 'css/customStyle.css'; ?>
  </style>
  <link rel="stylesheet" type="text/css" href="css/bootstrap.min.css">
  <link rel="stylesheet" type="text/css" href="font-awesome/css/font-awesome.min.css">
  <script src='js/jquery.js'></script>
  <script src='js/bootstrap.min.js'></script>
</head>
<body style="background: #ECF0F5;padding:0;margin:0">
<div class="dashboard" style="position: fixed;width: 18%;height: 100%;background:#222D32">
  <div style="background:#357CA5;padding: 14px 3px;color:white;font-size: 15pt;text-align: center;text-shadow: 1px 1px 11px black">
    <a href="index.php" style="color: white;text-decoration: none;"><?php echo strtoupper(siteName()); ?> </a>
  </div>
  <div class="flex" style="padding: 3px 7px;margin:5px 2px;">
    <div><img src="photo/<?php echo htmlspecialchars($user['pic']) ?>" class='img-circle' style='width: 77px;height: 66px'></div>
    <div style="color:lightgreen;font-size: 13pt;padding: 14px 7px;margin-left: 11px;"><?php echo htmlspecialchars(ucfirst($user['name'])); ?></div>
  </div>
  <div style="background: #1A2226;font-size: 10pt;padding: 11px;color: #79978F">القائمة</div>
  <div>
    <div style="background:#1E282C;color: white;padding: 13px 17px;border-left: 3px solid #3C8DBC;"><span><i class="fa fa-dashboard fa-fw"></i> لوحة التحكم</span></div>
    <div class="item">
      <ul class="nostyle zero">
        <a href="index.php"><li ><i class="fa fa-circle-o fa-fw"></i> الرئيسية</li></a>
        <a href="inventeries.php"><li><i class="fa fa-circle-o fa-fw"></i> الادوية</li></a>
       <a href="addnew.php"><li ><i class="fa fa-circle-o fa-fw"></i> اضافة دواء جديد</li></a>
        <a href="reports.php"><li><i class="fa fa-circle-o fa-fw"></i> الفواتير</li></a>
      </ul>
    </div>
  </div>
  <div style="background:#1E282C;color: white;padding: 13px 17px;border-left: 3px solid #3C8DBC;"><span><i class="fa fa-globe fa-fw"></i> اعدادات اخرى</span></div>
  <div class="item">
      <ul class="nostyle zero">
        <a href="sitesetting.php"><li><i class="fa fa-circle-o fa-fw"></i> اعدادات النظام</li></a>
       <a href="profile.php"><li><i class="fa fa-circle-o fa-fw"></i> الملف الشخصي</li></a>
        <a href="accountSetting.php"><li><i class="fa fa-circle-o fa-fw"></i> بيانات الحساب</li></a>
        <a href="logout.php"><li><i class="fa fa-circle-o fa-fw"></i> تسجيل الخروج</li></a>
      </ul>
    </div>
</div>
<div class="marginLeft" >
  <div style="color:white;background:#3C8DBC" >
    <div class="pull-right flex rightAccount" style="padding-right: 11px;padding: 7px;">
      <div><img src="photo/<?php echo htmlspecialchars($user['pic']) ?>" style='width: 41px;height: 33px;' class='img-circle'></div>
      <div style="padding: 8px"><?php echo htmlspecialchars(ucfirst($user['name'])) ?></div>
    </div>
    <div class="clear"></div>
  </div>
<div class="account" style="display: none;">
  <div style="background: #3C8DBC;padding: 22px;" class="center">
    <img src="photo/<?php echo htmlspecialchars($user['pic']) ?>" style='width: 100px;height: 100px; margin:auto;' class='img-circle img-thumbnail'>
    <br><br>
    <span style="font-size: 13pt;color:#CEE6F0"><?php echo htmlspecialchars($user['name']) ?></span><br>
    <span style="color: #CEE6F0;font-size: 10pt">عضو منذ:<?php echo htmlspecialchars($user['date']); ?></span>
  </div>
  <div style="padding: 11px;">
    <a href="profile.php"><button class="btn btn-default" style="border-radius:0">الملف الشخصي</button></a>
    <a href="logout.php"><button class="btn btn-default pull-right" style="border-radius: 0">تسجيل الخروج</button></a>
  </div>
</div>

  <div class="content2">
    <ol class="breadcrumb ">
        <li><a href="index.php"><i class="fa fa-dashboard"></i> الرئيسية</a></li>
        <li class="active">ادارة التصنيفات</li>
    </ol>
    <?php echo $notice; ?>
    <div>
      <span style="font-size: 16pt;color: #333333">التصنيفات </span>
      <button class="btn btn-primary btn-sm pull-right" data-toggle="modal" data-target="#addIn"><i class="fa fa-plus fa-fw"> </i>اضافة تصنيف جديد</button>
    </div>

  <?php
    // جلب التصنيفات
    $categories = $con->query("SELECT * FROM categories");
    $i = 0;
    ?>
    <br>
    <table class="table table-hover table-striped " style="width: 55%;margin: auto;">
      <tr>
        <th>التسلسل</th>
        <th>الاسم</th>
        <th>كمية الادوية</th>
        <th>تحرير</th>
      </tr>
    <?php
    if ($categories->num_rows > 0) {
        while ($row = $categories->fetch_assoc())
        {
            $i++;
            // جلب عدد الأدوية لكل تصنيف بأمان باستخدام Prepared Statement
            $stmt2 = $con->prepare("SELECT COUNT(*) AS qty FROM inventeries WHERE catId = ?");
            if ($stmt2) {
                $stmt2->bind_param("i", $row['id']); // 'i' تعني أن المتغير عدد صحيح
                $stmt2->execute();
                $array2 = $stmt2->get_result();
                $row2 = $array2->fetch_assoc();
                $itemCount = $row2['qty'];
                $stmt2->close();
            } else {
                $itemCount = 0; // في حالة وجود خطأ، تعيين العدد إلى 0
                error_log("Error preparing item count statement: " . $con->error);
            }
    ?>
        <tr>
          <td><?php echo $i ?></td>
          <td><?php echo htmlspecialchars($row['name']); ?></td>
          <td><?php echo $itemCount; ?></td>
          <td><a href="delete.php?category=<?php echo htmlspecialchars($row['id']) ?>"><button class="btn btn-xs btn-danger">حذف</button></a></td>
        </tr>
    <?php
        }
    } else {
        echo "<tr><td colspan='4' class='text-center'>لا توجد تصنيفات حاليًا.</td></tr>";
    }
    echo "</table>";
    ?>
  </div>
</div>

<div id="addIn" class="modal fade" role="dialog">
  <div class="modal-dialog">

    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">اضافة تصنيف جديد</h4>
      </div>
      <div class="modal-body">
        <form method="POST" enctype="multipart/form-data">
          <div style="width: 77%;margin: auto;">

            <div class="form-group">
              <label for="inName" class="col-form-label">الاسم</label>
              <input type="text" name="inName" class="form-control" id="inName" required>
            </div>
            <div class="form-group">
              <label for="inPic" class="col-form-label">الصورة</label>
              <input type="file" name="inPic" class="form-control" id="inPic" required>
            </div>
          </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">الغاء</button>
        <button type="submit" class="btn btn-primary" name="safeIn">اضافة </button>
      </div>
        </form>
    </div>
  </div>
</div>

</body>
</html>

<script type="text/javascript">
  $(document).ready(function(){$(".rightAccount").click(function(){$(".account").fadeToggle();});});
</script>